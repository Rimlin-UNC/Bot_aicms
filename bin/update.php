<?php
declare(strict_types=1);

// Core updates from the command line, the same as «Обновить» in «Система».
//   php bin/update.php              check the source (updates.url) and say whether a newer core is out
//   php bin/update.php --install    download, verify the signature and install it
//   php bin/update.php --install=<пакет>   install from files already on the server: bot_aicms-X.Y.Z.json.gz
//          with the signed release.json of the same release lying next to it (no download happens)
//   php bin/update.php --install[=<пакет>] --no-backup   the same without the copy of the database (when it cannot be made)
//   --trusted=<trusted-keys.json>   one-time extra keys to check the signature with, for a package signed with
//          a key this site does not know yet (the file format is {"key_id": "public key"} like core/release-keys.json)
//   php bin/update.php --rollback   put back the files saved before the last update (the database stays as it is)
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require __DIR__ . '/../core/bootstrap.php';

use Bot_aicms\{Config, Updater, Updates};

$args = array_slice($argv, 1);
try {
    if (in_array('--rollback', $args, true)) {
        $done = Updater::rollback();
        echo "Files of Bot_aicms {$done['version']} are back ({$done['files']}).\n";
        exit(0);
    }
    $trusted = '';
    $local = '';
    foreach ($args as $arg) {
        if (str_starts_with($arg, '--trusted=')) {
            $trusted = substr($arg, strlen('--trusted='));
        }
        if (str_starts_with($arg, '--install=')) {
            $local = substr($arg, strlen('--install='));
        }
    }
    if ($trusted !== '') {
        $keys = json_decode((string)@file_get_contents($trusted), true);
        if (!is_array($keys) || $keys === []) {
            throw new RuntimeException("{$trusted}: файл с ключами не читается, нужен формат core/release-keys.json");
        }
        Config::set('updates.trusted_keys', $keys + (array)Config::get('updates.trusted_keys', []));
    }
    if ($local !== '') {
        if (!is_file($local)) {
            throw new RuntimeException("Нет файла пакета: {$local}");
        }
        $done = Updater::installLocal($local, 'cli', !in_array('--no-backup', $args, true));
        echo "Updated {$done['from']} -> {$done['to']}, {$done['files']} files from " . basename($local) . ". Saved: {$done['rollback']}\n";
        exit(0);
    }
    if (Updates::sourceUrl() === '') {
        throw new RuntimeException('updates.url is empty: php bin/config.php set updates.url https://.../release.json');
    }
    $state = Updates::check();
    if ($state['error'] !== '') {
        throw new RuntimeException($state['error']);
    }
    $newer = Updates::available();
    echo 'Installed: ' . Updates::version() . ', latest: ' . ($state['latest']['version'] ?? '?') . "\n";
    if ($newer === null || !in_array('--install', $args, true)) {
        echo $newer === null ? "Up to date.\n" : "Run with --install to update.\n";
        exit(0);
    }
    $done = Updater::install(null, 'cli', !in_array('--no-backup', $args, true));
    echo "Updated {$done['from']} -> {$done['to']}, {$done['files']} files. Saved: {$done['rollback']}\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
