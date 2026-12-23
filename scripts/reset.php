<?php
declare(strict_types=1);

/**
 * Rotate the per-instance flag.
 *
 * Usage: php scripts/reset.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

require dirname(__DIR__) . '/src/bootstrap.php';

$flag = Flag::rotate();

echo "Aegis Lab " . LAB_CODE . " (" . LAB_NAME . ") — flag rotated\n";
echo "New flag: {$flag}\n";
