<?php
declare(strict_types=1);

if (defined('BOT_AICMS_BOOTED')) {
    return;
}
define('BOT_AICMS_BOOTED', true);
if (!headers_sent()) {
    header_remove('X-Powered-By');
}

defined('BOT_AICMS_ROOT') || define('BOT_AICMS_ROOT', dirname(__DIR__));
defined('BOT_AICMS_DATA') || define('BOT_AICMS_DATA', getenv('BOT_AICMS_DATA_DIR') ?: BOT_AICMS_ROOT . '/data');
defined('BOT_AICMS_CACHE') || define('BOT_AICMS_CACHE', getenv('BOT_AICMS_CACHE_DIR') ?: BOT_AICMS_ROOT . '/assets/cache');
defined('BOT_AICMS_MODULES') || define('BOT_AICMS_MODULES', getenv('BOT_AICMS_MODULES_DIR') ?: BOT_AICMS_ROOT . '/modules');
defined('BOT_AICMS_UPLOADS') || define('BOT_AICMS_UPLOADS', getenv('BOT_AICMS_UPLOADS_DIR') ?: BOT_AICMS_ROOT . '/assets/uploads');

require __DIR__ . '/Exceptions.php';
require __DIR__ . '/helpers.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'Bot_aicms\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

if (PHP_SAPI === 'cli') {
    // Command-line tools print a short message instead of a stack trace.
    set_exception_handler(static function (Throwable $e): void {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
        exit(1);
    });
}
