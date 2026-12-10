<?php
$configuredApiUrl = getenv('TRAVEL_API_BASE_URL');
if ($configuredApiUrl === false || trim($configuredApiUrl) === '') {
    $configuredApiUrl = 'http://127.0.0.1:8000';
}

if (!defined('TRAVEL_API_BASE_URL')) {
    define('TRAVEL_API_BASE_URL', rtrim($configuredApiUrl, '/'));
}
$configuredApiToken = getenv('TRAVEL_API_TOKEN');
if ($configuredApiToken === false) {
    $configuredApiToken = '';
}
if (!defined('TRAVEL_API_TOKEN')) {
    define('TRAVEL_API_TOKEN', trim($configuredApiToken));
}
if (!defined('TRAVEL_API_TIMEOUT')) {
    $configuredApiTimeout = getenv('TRAVEL_API_TIMEOUT');
    $configuredApiTimeout = $configuredApiTimeout === false
        ? false
        : filter_var($configuredApiTimeout, FILTER_VALIDATE_INT);
    define(
        'TRAVEL_API_TIMEOUT',
        $configuredApiTimeout !== false && $configuredApiTimeout >= 1 && $configuredApiTimeout <= 60
            ? $configuredApiTimeout
            : 10
    );
}
