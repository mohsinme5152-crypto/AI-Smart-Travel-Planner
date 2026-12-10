<?php
require_once __DIR__ . '/_auth.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, private');

function travel_chat_respond($status, $payload)
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    travel_chat_respond(405, array('error' => 'Only POST requests are supported.'));
}

travel_start_secure_session();

$rawBody = file_get_contents('php://input');
if ($rawBody === false || strlen($rawBody) > 4096) {
    travel_chat_respond(413, array('error' => 'The chat request is too large.'));
}
$data = json_decode($rawBody, true);
if (!is_array($data)) {
    travel_chat_respond(400, array('error' => 'The chat request is invalid.'));
}

$expectedToken = isset($_SESSION['travel_csrf_token']) ? (string) $_SESSION['travel_csrf_token'] : '';
$submittedToken = isset($data['csrf_token']) ? (string) $data['csrf_token'] : '';
if (
    $expectedToken === ''
    || $submittedToken === ''
    || !hash_equals($expectedToken, $submittedToken)
) {
    travel_chat_respond(403, array('error' => 'Request rejected: security token is missing or invalid.'));
}

$message = isset($data['message']) && is_string($data['message'])
    ? trim($data['message'])
    : '';
if ($message === '' || mb_strlen($message, 'UTF-8') > 500) {
    travel_chat_respond(422, array('error' => 'Please enter a question of up to 500 characters.'));
}

$now = time();
$window = 300;
$limit = 20;
if (!isset($_SESSION['travel_chat_times']) || !is_array($_SESSION['travel_chat_times'])) {
    $_SESSION['travel_chat_times'] = array();
}
$recentTimes = array();
foreach ($_SESSION['travel_chat_times'] as $timestamp) {
    if (is_int($timestamp) && $timestamp > $now - $window) {
        $recentTimes[] = $timestamp;
    }
}
if (count($recentTimes) >= $limit) {
    travel_chat_respond(429, array(
        'error' => 'Too many chat messages. Please wait a few minutes and try again.',
    ));
}
$recentTimes[] = $now;
$_SESSION['travel_chat_times'] = $recentTimes;

$context = array();
if (isset($data['context']) && is_array($data['context'])) {
    $submittedContext = $data['context'];
    if (isset($submittedContext['destination']) && is_string($submittedContext['destination'])) {
        $context['destination'] = mb_substr(trim($submittedContext['destination']), 0, 100, 'UTF-8');
    }
    foreach (array('days', 'travelers', 'total_budget') as $numberKey) {
        if (isset($submittedContext[$numberKey]) && is_numeric($submittedContext[$numberKey])) {
            $context[$numberKey] = (int) $submittedContext[$numberKey];
        }
    }
    foreach (array('travel_style', 'transport', 'page') as $textKey) {
        if (isset($submittedContext[$textKey]) && is_string($submittedContext[$textKey])) {
            $context[$textKey] = mb_substr(trim($submittedContext[$textKey]), 0, 40, 'UTF-8');
        }
    }
    if (isset($submittedContext['interests']) && is_array($submittedContext['interests'])) {
        $allowedInterests = array('nature', 'history', 'food', 'family', 'adventure', 'city sightseeing');
        $context['interests'] = array_values(array_intersect(
            $allowedInterests,
            array_map('strval', $submittedContext['interests'])
        ));
    }
}

if (is_file(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}
if (is_file(__DIR__ . '/api_client.php')) {
    require_once __DIR__ . '/api_client.php';
}
if (!function_exists('api_post')) {
    travel_chat_respond(503, array(
        'error' => 'The travel assistant is not available. Restore frontend/api_client.php and frontend/config.php.',
    ));
}

$response = api_post('/chat', array(
    'message' => $message,
    // Cast so an empty PHP array is encoded as a JSON object, not a list.
    'context' => (object) $context,
));
if (!is_array($response) || isset($response['error']) || isset($response['detail'])) {
    error_log('Travel chatbot request failed: ' . (is_array($response) && isset($response['error'])
        ? (string) $response['error']
        : 'invalid response'));
    travel_chat_respond(502, array(
        'error' => 'The travel assistant is temporarily unavailable. Please try again.',
    ));
}
if (!isset($response['reply']) || !is_string($response['reply'])) {
    travel_chat_respond(502, array('error' => 'The travel assistant returned an invalid reply.'));
}

$suggestions = array();
if (isset($response['suggestions']) && is_array($response['suggestions'])) {
    foreach (array_slice($response['suggestions'], 0, 4) as $suggestion) {
        if (is_string($suggestion) && trim($suggestion) !== '') {
            $suggestions[] = mb_substr(trim($suggestion), 0, 80, 'UTF-8');
        }
    }
}

travel_chat_respond(200, array(
    'intent' => isset($response['intent']) && is_string($response['intent'])
        ? $response['intent']
        : 'answer',
    'reply' => $response['reply'],
    'suggestions' => $suggestions,
));
