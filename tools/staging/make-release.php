<?php
declare(strict_types=1);

// Builds the update package for the «Обновить» button and the public update channel on GitHub Pages.
//   node /tmp/phpbin/run2.mjs -- <repo>/tools/staging/make-release.php --version=1.15.0 \
//        --notes="что нового" --key=<ed25519 secret, base64> --key-id=<id> \
//        --p256-key=<ECDSA P-256 private key, PEM> --p256-key-id=<id> [--p256-only] [--base=<checkout>]
//        [--trusted=<trusted-keys.json of your own channel>]
//
// --p256-only signs with ECDSA alone. Use it when this PHP has no sodium (then no Ed25519 signature can be
// made at all) and when the sites you update are known to have openssl — every normal PHP build has it.
// Without the flag both signatures are required, because sodium-only hostings exist (Debian's php-sodium
// without php-openssl is rare but real).
//
// What it writes:
//   <out>/bot_aicms-<version>.json.gz   the package Updater::install() downloads (format 1, base64 files)
//   <out>/release.json                  the file sites compare their version with
//   <out>/channel/release.json          the same release with an absolute https "package" address
//
// Both signatures go into every release. The algorithms differ in what they need: Ed25519 needs sodium,
// ECDSA P-256 needs openssl, and Updater accepts one good signature, so a hosting without sodium still
// updates. The private keys are NOT in this repository (~/.config/bot_aicms, see tools/staging/README.md);
// the script refuses to run without them and checks each public half against core/release-keys.json.

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require '/home/user/Bot_aicms/core/bootstrap.php';

use Bot_aicms\{Config, Updater};

$ROOT = '/home/user/Bot_aicms';

$opts = [];
foreach (array_slice($argv, 1) as $a) {
    if (str_starts_with($a, '--')) {
        [$k, $v] = array_pad(explode('=', substr($a, 2), 2), 2, '1');
        $opts[$k] = $v;
    }
}

/**
 * The files a package carries: everything Updater::allowedPath() accepts, minus what a site owns
 * (pages, settings, uploads, cache, its own themes and modules).
 *
 * @return array<string,string>
 */
function collect(string $root): array
{
    $out = [];
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($it as $file) {
        if (!$file->isFile()) {
            continue;
        }
        $path = substr($file->getPathname(), strlen($root) + 1);
        foreach (['.git/', 'site/', 'data/', 'dist/', 'assets/cache/', 'assets/uploads/', 'modules/', 'tests/', 'tools/', 'docs/'] as $skip) {
            if (str_starts_with($path, $skip)) {
                continue 2;
            }
        }
        if (!Updater::allowedPath($path) || basename($path) === '.DS_Store') {
            continue;
        }
        $out[$path] = (string)file_get_contents($file->getPathname());
    }
    ksort($out);
    return $out;
}

try {
    $version = (string)($opts['version'] ?? '');
    if (preg_match('/^\d{1,4}\.\d{1,4}\.\d{1,4}$/', $version) !== 1) {
        throw new RuntimeException('--version=x.y.z is required');
    }
    $notes = trim((string)($opts['notes'] ?? ''));
    if ($notes === '') {
        throw new RuntimeException('--notes="что нового" is required: «Система» shows it before the update');
    }

    // Keys this channel trusts besides the shipped ones: the same merge Config does on a site.
    if ((string)($opts['trusted'] ?? '') !== '') {
        $extra = json_decode((string)@file_get_contents((string)$opts['trusted']), true);
        if (!is_array($extra) || $extra === []) {
            throw new RuntimeException('--trusted=<trusted-keys.json> holds no keys');
        }
        Config::set('updates.trusted_keys', $extra);
    }

    // Ed25519 has no way back from a public key, so its secret bytes must be handed in as a file.
    $p256Only = isset($opts['p256-only']);
    $secret = null;
    $keyId = (string)($opts['key-id'] ?? 'bot_aicms-2026');
    if (!$p256Only) {
        $need = defined('SODIUM_CRYPTO_SIGN_SECRETKEYBYTES') ? (int)constant('SODIUM_CRYPTO_SIGN_SECRETKEYBYTES') : 64;
        $secret = base64_decode(trim((string)@file_get_contents((string)($opts['key'] ?? ''))), true);
        if ($secret === false || strlen($secret) !== $need) {
            throw new RuntimeException('--key=<ed25519 secret key file> is required (or --p256-only, see tools/staging/README.md)');
        }
        if (!function_exists('sodium_crypto_sign_detached')) {
            throw new RuntimeException('This PHP has no sodium: sign with --p256-only, or build the release where php-sodium is installed');
        }
        if (base64_encode(sodium_crypto_sign_publickey_from_secretkey($secret)) !== (string)(Updater::trustedKeys()[$keyId] ?? '')) {
            throw new RuntimeException("The public half of --key is not core/release-keys.json[\"{$keyId}\"]");
        }
    }

    $p256KeyId = (string)($opts['p256-key-id'] ?? 'bot_aicms-2026-p256');
    $p256 = @openssl_pkey_get_private((string)@file_get_contents((string)($opts['p256-key'] ?? '')));
    if ($p256 === false) {
        throw new RuntimeException('--p256-key=<ECDSA P-256 private key, PEM> is required');
    }
    if (trim((string)openssl_pkey_get_details($p256)['key']) !== trim((string)(Updater::trustedKeys()[$p256KeyId] ?? ''))) {
        throw new RuntimeException("The public half of --p256-key is not core/release-keys.json[\"{$p256KeyId}\"]");
    }

    $base = rtrim((string)($opts['base'] ?? $ROOT), '/');
    $release = ['version' => $version, 'date' => gmdate('Y-m-d'), 'notes' => mb_substr($notes, 0, 2000), 'url' => (string)($opts['url'] ?? '')];
    // Written before collecting: the package must carry its own version inside core/release.json.
    file_put_contents("{$base}/core/release.json", json_encode($release, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n");

    $files = collect($base);
    $package = Updater::pack($files, $version);

    $out = rtrim((string)($opts['out'] ?? "{$ROOT}/dist"), '/');
    if (!is_dir($out) && !mkdir($out, 0755, true)) {
        throw new RuntimeException("Cannot create {$out}");
    }
    $name = "bot_aicms-{$version}.json.gz";
    file_put_contents("{$out}/{$name}", $package);

    $release['package'] = $name;
    $release['sha256'] = hash('sha256', $package);
    $release['size'] = strlen($package);
    $message = Updater::signedMessage($release);
    if (!openssl_sign($message, $ecdsa, $p256, OPENSSL_ALGO_SHA256)) {
        throw new RuntimeException('openssl_sign failed');
    }
    $release['signatures'] = [['alg' => 'ecdsa-p256-sha256', 'key_id' => $p256KeyId, 'sig' => base64_encode($ecdsa)]];
    if ($secret !== null) {
        // Older cores read the single "signature" field and nothing else.
        $release['signature'] = ['alg' => 'ed25519', 'key_id' => $keyId, 'sig' => base64_encode(sodium_crypto_sign_detached($message, $secret))];
        $release['signatures'][] = $release['signature'];
    }
    $algs = $secret !== null ? Updater::ALGS : ['ecdsa-p256-sha256'];
    file_put_contents("{$out}/release.json", json_encode($release, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n");

    // Whatever the hosting has, one of the two must verify; and the package must unpack to its own files.
    foreach ($algs as $alg) {
        if (Updater::verifyRelease($release, [$alg]) !== null) {
            throw new RuntimeException("The {$alg} signature does not verify: sites would refuse this package");
        }
    }
    if ((Updater::unpack($package, $version)['core/release.json'] ?? '') !== $files['core/release.json']) {
        throw new RuntimeException('The package does not unpack to the files it was built from');
    }

    printf("Bot_aicms %s: %d files, %d KB, signed %s\n  %s\n  %s\n", $version, count($files), intdiv(strlen($package), 1024), implode(' + ', $algs), "{$out}/{$name}", "{$out}/release.json");
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
