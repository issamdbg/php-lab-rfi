<?php
declare(strict_types=1);

/**
 * Aurora Portal — Aegis Lab 01 (Remote File Inclusion)
 *
 * Shared bootstrap: constants, error handling and small libraries.
 * No external dependencies, no Composer required.
 *
 * The bootstrap runs before any widget is included. That is why the lab flag
 * path is available as the FLAG_PATH constant to every included template —
 * including a remote file fetched by the vulnerable widget loader.
 */

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

define('APP_ROOT', dirname(__DIR__));
define('STORAGE_DIR', APP_ROOT . '/storage');
define('FLAG_PATH', STORAGE_DIR . '/flag.txt');

define('LAB_SLUG', 'rfi');
define('LAB_CODE', '01');
define('LAB_NAME', 'Remote File Inclusion');
define('LAB_DIFFICULTY', 'Easy');
define('LAB_PORT', 8081);
define('LAB_REPO', 'https://github.com/issamdbg/php-lab-rfi');

if (!is_dir(STORAGE_DIR)) {
    mkdir(STORAGE_DIR, 0775, true);
}

require_once __DIR__ . '/Flag.php';
require_once __DIR__ . '/layout.php';
