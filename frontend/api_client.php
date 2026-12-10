<?php

function api_request($method, $path, $payload = null)
{
    if (!function_exists('curl_init')) {
        return array('error' => 'The PHP cURL extension is not enabled.');
    }
    if (!defined('TRAVEL_API_BASE_URL')) {
        return array('error' => 'API base URL is not configured.');
    }

    $url = TRAVEL_API_BASE_URL . '/' . ltrim((string) $path, '/');
    $curl = curl_init($url);
    if ($curl === false) {
        return array('error' => 'Could not initialize the API connection.');
    }

    $options = array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => strtoupper((string) $method),
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => defined('TRAVEL_API_TIMEOUT') ? TRAVEL_API_TIMEOUT : 10,
        CURLOPT_HTTPHEADER => array('Accept: application/json', 'Content-Type: application/json'),
    );
    if (defined('TRAVEL_API_TOKEN') && TRAVEL_API_TOKEN !== '') {
        $options[CURLOPT_HTTPHEADER][] = 'Authorization: Bearer ' . TRAVEL_API_TOKEN;
    }
    if ($payload !== null) {
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            curl_close($curl);
            return array('error' => 'Request data could not be encoded as JSON.');
        }
        $options[CURLOPT_POSTFIELDS] = $json;
    }
    curl_setopt_array($curl, $options);
    $body = curl_exec($curl);
    $curlError = curl_error($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($body === false) {
        error_log('Travel API request failed: ' . $curlError);
        return array('error' => 'Could not reach the travel API. Please try again later.');
    }

    $decoded = json_decode($body, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return array(
            'error' => 'The travel API returned invalid JSON.',
            'status_code' => $status,
        );
    }
    if ($status < 200 || $status >= 300) {
        $message = is_array($decoded)
            ? (isset($decoded['detail']) ? $decoded['detail'] : (isset($decoded['error']) ? $decoded['error'] : 'API request failed.'))
            : 'API request failed.';
        return array('error' => (string) $message, 'status_code' => $status);
    }
    return $decoded;
}

function api_get($path)
{
    return api_request('GET', $path);
}

function api_post($path, $payload)
{
    return api_request('POST', $path, $payload);
}

function api_put($path, $payload)
{
    return api_request('PUT', $path, $payload);
}

function api_delete($path)
{
    return api_request('DELETE', $path);
}

function format_pkr($amount)
{
    return 'Rs. ' . number_format((float) $amount, 0);
}
