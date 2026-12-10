<?php
declare(strict_types=1);

// Makes the two signing keys for your own update channel (Ed25519 + ECDSA P-256).
//   node /tmp/phpbin/run2.mjs -- <repo>/tools/staging/channel-keys.php [--dir=~/.config/bot_aicms] [--force]
//
// Ed25519 is the primary signature (needs sodium); ECDSA P-256 is the fallback for hostings whose PHP has
// no sodium (openssl only). Sites accept a package when EITHER signature checks, so both keys must be kept:
// losing one does not stop updates, losing both does.
//
// Writes, with mode 0600, outside the repository:
//   release-ed25519.key   base64 of the 64 secret bytes (bin/release.php --key)
//   release-p256.pem      ECDSA P-256 private key, PEM   (bin/release.php --p256-key)
//   trusted-keys.json     {"<id>": "<public>"} to hand to the sites (see the printed command)
// Prints the one command that makes a site trust them. Keep both files in a password manager.

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$opts = [];
foreach (array_slice($argv, 1) as $a) {
    if (str_starts_with($a, '--')) {
        [$k, $v] = array_pad(explode('=', substr($a, 2), 2), 2, '1');
        $opts[$k] = $v;
    }
}

$dir = rtrim((string)($opts['dir'] ?? (getenv('HOME') . '/.config/bot_aicms')), '/');
if (!is_dir($dir)) {
    // 0755, not 0700: the files inside are what must stay private, and a stricter directory is what makes
    // the PHP runtime fail with an unrelated "fopen: Permission denied" from openssl.
    if (!mkdir($dir, 0755, true)) {
        fwrite(STDERR, "Cannot create {$dir}\n");
        exit(1);
    }
}
if (!isset($opts['force']) && (is_file("{$dir}/release-ed25519.key") || (is_file("{$dir}/release-p256.pem") && (string)($opts['import-p256'] ?? '') === ''))) {
    fwrite(STDERR, "{$dir} already holds release keys. Overwriting them makes every published package uninstallable; add --force if that is really what you want.\n");
    exit(1);
}

$trusted = [];
// Some ZTS builds (the WASM runtime of this sandbox among them) let openssl read its config but not from a
// temporary file it makes on the way; pointing it at /dev/null keeps key generation working there.
if (getenv('OPENSSL_CONF') === '' && function_exists('openssl_pkey_new')) {
    @putenv('OPENSSL_CONF=/dev/null');
}

try {
    if (function_exists('sodium_crypto_sign_keypair')) {
        $ed = sodium_crypto_sign_keypair();
        $edSecret = base64_encode(sodium_crypto_sign_secretkey($ed));
        $trusted['bot_aicms-2026'] = base64_encode(sodium_crypto_sign_publickey($ed));
        file_put_contents("{$dir}/release-ed25519.key", $edSecret . "\n");
        chmod("{$dir}/release-ed25519.key", 0600);
    } else {
        if (!isset($trusted['bot_aicms-2026'])) {
            fwrite(STDERR, "Note: this PHP has no sodium, so there is no Ed25519 key. Packages are signed with ECDSA P-256\n"
                . "      alone (openssl); a site can still check them as long as its PHP has openssl, which is normal.\n"
                . "      To add the second signature later, make the Ed25519 key on a machine with php-sodium.\n\n");
        }
        // A P-256-only channel is a working channel; refusing here would leave the owner with nothing.
    }

    // A key made elsewhere is accepted as it is: some PHP builds (the WASM runtime among them) refuse to
    // create keys themselves while verifying them perfectly well.
    $import = (string)($opts['import-p256'] ?? '');
    if ($import !== '') {
        $p256 = @openssl_pkey_get_private((string)@file_get_contents($import));
    } else {
        $p256 = @openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
    }
    if ($p256 === false) {
        throw new RuntimeException('openssl could not make a P-256 key: ' . (string)openssl_error_string()
            . "\nMake one with the openssl program and pass it back:\n"
            . "  openssl ecparam -name prime256v1 -genkey -noout -out {$dir}/release-p256.pem\n"
            . "  php tools/staging/channel-keys.php --import-p256={$dir}/release-p256.pem");
    }
    $trusted['bot_aicms-2026-p256'] = (string)openssl_pkey_get_details($p256)['key'];
    if ($import === '') {
        if (!openssl_pkey_export($p256, $pem) || trim((string)$pem) === '') {
            throw new RuntimeException('openssl exported an empty key; make one with the openssl program and use --import-p256');
        }
        file_put_contents("{$dir}/release-p256.pem", $pem);
        chmod("{$dir}/release-p256.pem", 0600);
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
file_put_contents("{$dir}/trusted-keys.json", json_encode($trusted, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . "\n");
chmod("{$dir}/trusted-keys.json", 0600);

// Sanity check before the owner relies on these files: the keys must verify their own signature.
$message = "bot_aicms-release\n0.0.1\n" . str_repeat('a', 64) . "\n1\n";
openssl_sign($message, $sig, $p256, OPENSSL_ALGO_SHA256);
if (openssl_verify($message, $sig, $trusted['bot_aicms-2026-p256'], OPENSSL_ALGO_SHA256) !== 1) {
    fwrite(STDERR, "The new P-256 key does not verify its own signature\n");
    exit(1);
}
if (isset($ed)) {
    $okEd = sodium_crypto_sign_verify_detached(sodium_crypto_sign_detached($message, sodium_crypto_sign_secretkey($ed)), $message, sodium_crypto_sign_publickey($ed));
    if (!$okEd) {
        fwrite(STDERR, "The new Ed25519 key does not verify its own signature\n");
        exit(1);
    }
}

echo "Keys written to {$dir} (mode 0600). Copy both into a password manager and delete nothing on this machine until then.\n\n";
echo "1. Every site that updates from your channel trusts the public halves:\n";
echo "   php bin/config.php set updates.trusted_keys '" . json_encode($trusted, JSON_UNESCAPED_SLASHES) . "'\n\n";
echo "2. Build a release (tools/staging/make-release.php writes the package and release.json):\n";
$only = isset($ed) ? '' : ' --p256-only';
echo "   node tools/staging/run2.mjs -- tools/staging/make-release.php --version=1.15.0 --notes=\"...\" --p256-key={$dir}/release-p256.pem{$only}" . (isset($ed) ? " --key={$dir}/release-ed25519.key" : '') . "\n";
echo "3. Publish it next to the site and check the channel:\n";
echo "   node tools/staging/run2.mjs -- tools/staging/publish-update.php\n";
echo "   node tools/staging/run2.mjs -- tools/staging/verify-channel.php\n";
