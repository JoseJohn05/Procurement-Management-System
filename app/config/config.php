<?php
declare(strict_types=1);

/**
 * Boots configuration. Local overrides live in config.local.php (git-ignored).
 */
$defaults = require __DIR__ . '/config.example.php';
$localFile = __DIR__ . '/config.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    $defaults = array_replace_recursive($defaults, $local);
}

return $defaults;
