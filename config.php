<?php
declare(strict_types=1);

function envOrDefault(string $key, string $default): string
{
    $value = getenv($key);
    return $value === false || $value === '' ? $default : $value;
}

define('DB_HOST', envOrDefault('DB_HOST', '127.0.0.1'));
define('DB_PORT', envOrDefault('DB_PORT', '3306'));
define('DB_NAME', envOrDefault('DB_NAME', 'conferenceDB'));
define('DB_USER', envOrDefault('DB_USER', 'root'));
define('DB_PASS', envOrDefault('DB_PASS', 'rootpass'));
