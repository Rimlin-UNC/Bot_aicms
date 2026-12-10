<?php
declare(strict_types=1);

// Publishes a built release to the branch GitHub Pages serves, so sites can update from the public channel.
//   node /tmp/phpbin/run2.mjs -- <repo>/tools/staging/publish-update.php [--dist=<repo>/dist] [--site=<repo>/site]
//
// Layout on the published branch (the Pages root):
//   release.json                     newest version, relative package name
//   bot_aicms-<version>.json.gz      the package
//   releases/<version>/…             every earlier package and its release.json, so a site that missed a
//                                    version can still reach it by an explicit address
//   index.html                       the marketing site, untouched
//
// The file lives in <site>/release.json, which is also the address sites are given in «Система»:
//   https://rimlin-unc.github.io/Bot_aicms/release.json
//
// This script only writes files; the commit is the caller's (the export is part of the same commit).

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$ROOT = '/home/user/Bot_aicms';
$opts = [];
foreach (array_slice($argv, 1) as $a) {
    if (str_starts_with($a, '--')) {
        [$k, $v] = array_pad(explode('=', substr($a, 2), 2), 2, '1');
        $opts[$k] = $v;
    }
}
$dist = rtrim((string)($opts['dist'] ?? "{$ROOT}/dist"), '/');
$site = rtrim((string)($opts['site'] ?? "{$ROOT}/site"), '/');
$base = rtrim((string)($opts['base'] ?? 'https://rimlin-unc.github.io/Bot_aicms'), '/');

$releaseFile = "{$dist}/release.json";
if (!is_file($releaseFile)) {
    fwrite(STDERR, "No {$releaseFile}: run tools/staging/make-release.php first\n");
    exit(1);
}
$release = json_decode((string)file_get_contents($releaseFile), true);
$version = is_array($release) ? (string)($release['version'] ?? '') : '';
$package = "bot_aicms-{$version}.json.gz";
if (preg_match('/^\d+\.\d+\.\d+$/', $version) !== 1 || !is_file("{$dist}/{$package}")) {
    fwrite(STDERR, "{$releaseFile} names no package that exists in {$dist}\n");
    exit(1);
}

// Copy first, so a halfway failure never leaves the channel pointing at a package that is not there.
@mkdir("{$site}/releases/{$version}", 0755, true);
if (!copy("{$dist}/{$package}", "{$site}/releases/{$version}/{$package}") || !copy($releaseFile, "{$site}/releases/{$version}/release.json")) {
    fwrite(STDERR, "Cannot write into {$site}\n");
    exit(1);
}
if (!copy("{$dist}/{$package}", "{$site}/{$package}")) {
    fwrite(STDERR, "Cannot write {$site}/{$package}\n");
    exit(1);
}
copy($releaseFile, "{$site}/release.json");

// release.json is read by the update check; GitHub Pages serves it as application/json by extension.
printf("Channel %s: %s (%d KB), archive in releases/%s/\n", $base, $version, intdiv((int)$release['size'], 1024), $version);
printf("Sites check: %s/release.json\n", $base);
