<?php

function travel_weather_coordinates($destinationName)
{
    $places = array(
        'murree' => array(33.9062, 73.3903),
        'naran / kaghan' => array(34.9060, 73.6500),
        'hunza' => array(36.3093, 74.6484),
        'skardu' => array(35.2971, 75.6333),
        'swat' => array(35.2227, 72.4258),
        'lahore' => array(31.5204, 74.3587),
        'islamabad' => array(33.6844, 73.0479),
        'karachi' => array(24.8607, 67.0011),
        'multan' => array(30.1575, 71.5249),
        'peshawar' => array(34.0151, 71.5249),
    );
    $key = strtolower(trim((string) $destinationName));
    return isset($places[$key]) ? $places[$key] : null;
}

function travel_weather_condition($code)
{
    $conditions = array(
        0 => 'Clear sky',
        1 => 'Mainly clear',
        2 => 'Partly cloudy',
        3 => 'Overcast',
        45 => 'Fog',
        48 => 'Depositing rime fog',
        51 => 'Light drizzle',
        53 => 'Drizzle',
        55 => 'Heavy drizzle',
        56 => 'Freezing drizzle',
        57 => 'Heavy freezing drizzle',
        61 => 'Light rain',
        63 => 'Rain',
        65 => 'Heavy rain',
        66 => 'Freezing rain',
        67 => 'Heavy freezing rain',
        71 => 'Light snow',
        73 => 'Snow',
        75 => 'Heavy snow',
        77 => 'Snow grains',
        80 => 'Light rain showers',
        81 => 'Rain showers',
        82 => 'Heavy rain showers',
        85 => 'Light snow showers',
        86 => 'Heavy snow showers',
        95 => 'Thunderstorm',
        96 => 'Thunderstorm with hail',
        99 => 'Heavy thunderstorm with hail',
    );
    $weatherCode = (int) $code;
    return isset($conditions[$weatherCode]) ? $conditions[$weatherCode] : 'Current conditions';
}

function travel_fetch_current_weather($destinationName)
{
    $coordinates = travel_weather_coordinates($destinationName);
    if ($coordinates === null) {
        return array('error' => 'Live weather is not available for this destination yet.');
    }

    $cacheKey = strtolower(trim((string) $destinationName));
    if (
        isset($_SESSION['travel_weather_cache'][$cacheKey])
        && isset($_SESSION['travel_weather_cache'][$cacheKey]['cached_at'])
        && $_SESSION['travel_weather_cache'][$cacheKey]['cached_at'] > time() - 600
    ) {
        return $_SESSION['travel_weather_cache'][$cacheKey]['weather'];
    }

    if (!function_exists('curl_init')) {
        return array('error' => 'Live weather is unavailable because PHP cURL is disabled.');
    }

    $query = http_build_query(array(
        'latitude' => $coordinates[0],
        'longitude' => $coordinates[1],
        'current' => 'temperature_2m,relative_humidity_2m,apparent_temperature,is_day,precipitation,weather_code,wind_speed_10m',
        'timezone' => 'auto',
        'forecast_days' => 1,
    ), '', '&', PHP_QUERY_RFC3986);
    $handle = curl_init('https://api.open-meteo.com/v1/forecast?' . $query);
    if ($handle === false) {
        return array('error' => 'Live weather could not be requested right now.');
    }

    curl_setopt_array($handle, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 6,
        CURLOPT_HTTPHEADER => array('Accept: application/json'),
        CURLOPT_USERAGENT => 'AI-Smart-Travel-Planner/1.0',
    ));
    $response = curl_exec($handle);
    $curlError = curl_error($handle);
    $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
    curl_close($handle);

    if ($response === false || $status !== 200) {
        error_log('Open-Meteo request failed: ' . ($curlError !== '' ? $curlError : 'HTTP ' . $status));
        return array('error' => 'Live weather could not be reached. Please try again later.');
    }

    $decoded = json_decode($response, true);
    $current = is_array($decoded) && isset($decoded['current']) && is_array($decoded['current'])
        ? $decoded['current']
        : array();
    $requiredFields = array(
        'temperature_2m',
        'apparent_temperature',
        'relative_humidity_2m',
        'precipitation',
        'wind_speed_10m',
        'weather_code',
        'time',
    );
    foreach ($requiredFields as $field) {
        if (!isset($current[$field]) || ($field !== 'time' && !is_numeric($current[$field]))) {
            error_log('Open-Meteo response omitted a required current-weather field.');
            return array('error' => 'The weather service returned incomplete data.');
        }
    }

    $weather = array(
        'temperature' => (float) $current['temperature_2m'],
        'apparent_temperature' => (float) $current['apparent_temperature'],
        'humidity' => (int) $current['relative_humidity_2m'],
        'precipitation' => (float) $current['precipitation'],
        'wind_speed' => (float) $current['wind_speed_10m'],
        'condition' => travel_weather_condition($current['weather_code']),
        'updated_at' => (string) $current['time'],
    );
    $_SESSION['travel_weather_cache'][$cacheKey] = array(
        'cached_at' => time(),
        'weather' => $weather,
    );
    return $weather;
}
