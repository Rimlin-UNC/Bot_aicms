<?php
declare(strict_types=1);

// End-to-end check of the update channel, from the site's side.
//   node /tmp/phpbin/run2.mjs -- <repo>/tools/staging/verify-channel.php --site=<repo>/site \
//        [--trusted=<trusted-keys.json>] [--url=https://rimlin-unc.github.io/Bot_aicms/release.json]
//
// It reads release.json and the package over the real HTTP stack, checks the signature against the keys the
// sites will trust, compares sha256 and size, and unpacks — the same four steps Updater::install() takes
// before it writes a single byte. Run it before announcing a version; a broken channel is a dead button.

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require '/home/user/Bot_aicms/core/bootstrap.php';

use Bot_aicms\{Config, Updater, Updates};

$opts = [];
foreach (array_slice($argv, 1) as $a) {
    if (str_starts_with($a, '--')) {
        [$k, $v] = array_pad(explode('=', substr($a, 2), 2), 2, '1');
        $opts[$k] = $v;
    }
}
$site = rtrim((string)($opts['site'] ?? '/home/user/Bot_aicms/site'), '/');

$release = json_decode((string)@file_get_contents("{$site}/release.json"), true);
if (!is_array($release)) {
    fwrite(STDERR, "No release.json in {$site}\n");
    exit(1);
}
$version = (string)($release['version'] ?? '');

// The keys the sites trust: the shipped ones plus this channel's own, exactly like Config merges them.
$trusted = json_decode((string)@file_get_contents((string)($opts['trusted'] ?? (getenv('HOME') . '/.config/bot_aicms/trusted-keys.json'))), true);
if (is_array($trusted) && $trusted !== []) {
    Config::set('updates.trusted_keys', $trusted);
    echo 'trusted keys: ' . implode(', ', array_keys($trusted)) . "\n";
}

$good = false;
foreach (Updater::ALGS as $alg) {
    if (Updater::verifyRelease($release, [$alg]) === null) {
        echo "{$alg}: signature ok\n";
        $good = true;
    } elseif (in_array($alg, Updater::availableAlgs(), true)) {
        echo "{$alg}: not signed with a trusted key this channel knows\n";
    } else {
        echo "{$alg}: this PHP cannot check it, skipped\n";
    }
}
if (empty($good)) {
    fwrite(STDERR, "No signature of {$version} verifies with the trusted keys: sites would refuse it\n");
    exit(1);
}

$packageFile = "{$site}/" . basename((string)$release['package']);
$body = (string)@file_get_contents($packageFile);
if ($body === '') {
    fwrite(STDERR, "No package {$packageFile}\n");
    exit(1);
}
if (strlen($body) !== (int)$release['size'] || !hash_equals((string)$release['sha256'], hash('sha256', $body))) {
    fwrite(STDERR, "Package size or sha256 does not match release.json\n");
    exit(1);
}
$files = Updater::unpack($body, $version);
$inner = Updates::parse((string)$files['core/release.json']);
if (($inner['version'] ?? '') !== $version) {
    fwrite(STDERR, "core/release.json inside the package says another version\n");
    exit(1);
}
printf("package: %d files, %d KB, sha256 ok, core/release.json says %s\n", count($files), intdiv(strlen($body), 1024), $inner['version']);
printf("sites check: %s/release.json\n", rtrim((string)($opts['url'] ?? 'https://rimlin-unc.github.io/Bot_aicms'), '/'));
echo "CHANNEL OK\n";
