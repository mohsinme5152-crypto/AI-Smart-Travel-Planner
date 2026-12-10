<?php

if (!function_exists('travel_html')) {
    function travel_html($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

function travel_start_secure_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $forwardedHttps = isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
        && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https';
    $directHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
    header('Cache-Control: no-store, private');
    header('Referrer-Policy: no-referrer');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(array(
        'lifetime' => 0,
        'path' => '/',
        'secure' => $forwardedHttps || $directHttps,
        'httponly' => true,
        'samesite' => 'Strict',
    ));
    session_start();
}

function travel_auth_db()
{
    static $db = null;
    if ($db instanceof PDO) {
        return $db;
    }

    $path = getenv('TRAVEL_AUTH_DB');
    if ($path === false || trim($path) === '') {
        $path = 'C:\\xampp\\private\\travel_planner_auth.sqlite';
    }
    $directory = dirname($path);
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('The private account-data directory could not be created.');
    }

    $db = new PDO('sqlite:' . $path, null, null, array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 5,
    ));
    $db->exec('PRAGMA foreign_keys = ON');
    $db->exec('PRAGMA busy_timeout = 5000');
    $db->exec(
        'CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT NOT NULL UNIQUE COLLATE NOCASE,
            password_hash TEXT NOT NULL,
            recovery_hash TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );
    $db->exec(
        'CREATE TABLE IF NOT EXISTS user_plans (
            api_plan_id INTEGER PRIMARY KEY,
            user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );
    $db->exec('CREATE INDEX IF NOT EXISTS idx_user_plans_user_id ON user_plans(user_id)');
    $db->exec(
        'CREATE TABLE IF NOT EXISTS auth_attempts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            action TEXT NOT NULL,
            email_hash TEXT NOT NULL,
            ip_hash TEXT NOT NULL,
            attempted_at INTEGER NOT NULL
        )'
    );
    $db->exec('CREATE INDEX IF NOT EXISTS idx_auth_attempts_lookup ON auth_attempts(action, attempted_at)');
    return $db;
}

function travel_password_options()
{
    return PASSWORD_DEFAULT === PASSWORD_BCRYPT ? array('cost' => 12) : array();
}

function travel_hash_password($password)
{
    return password_hash($password, PASSWORD_DEFAULT, travel_password_options());
}

function travel_dummy_password_hash()
{
    return '$2y$12$992tdXghAy4cPz2aJG9M3OQwvnsLwqgLcPvk7lcCZhrPnKJ5Egmo.';
}

function travel_password_errors($password)
{
    $errors = array();
    if (strlen($password) < 12) {
        $errors[] = 'Use at least 12 characters.';
    }
    if (strlen($password) > 72) {
        $errors[] = 'Use no more than 72 bytes.';
    }
    if (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Include a lowercase letter.';
    }
    if (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Include an uppercase letter.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Include a number.';
    }
    if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
        $errors[] = 'Include a symbol.';
    }
    return $errors;
}

function travel_make_recovery_code()
{
    return strtoupper(bin2hex(random_bytes(16)));
}

function travel_client_ip_hash()
{
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
    $trustedProxySetting = getenv('TRAVEL_TRUSTED_PROXY_IPS');
    $trustedProxyIps = $trustedProxySetting === false
        ? array()
        : array_filter(array_map('trim', explode(',', $trustedProxySetting)));
    if (
        in_array($ip, $trustedProxyIps, true)
        && isset($_SERVER['HTTP_CF_CONNECTING_IP'])
    ) {
        $ip = (string) $_SERVER['HTTP_CF_CONNECTING_IP'];
    }
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        $ip = 'unknown';
    }
    return hash('sha256', $ip);
}

function travel_auth_email_hash($email)
{
    return hash('sha256', strtolower(trim((string) $email)));
}

function travel_auth_rate_limited($action, $email = '')
{
    $db = travel_auth_db();
    $now = time();
    $db->prepare('DELETE FROM auth_attempts WHERE attempted_at < ?')
        ->execute(array($now - 86400));
    $window = $action === 'signup' ? 3600 : 900;
    $query = $db->prepare(
        'SELECT COUNT(*) FROM auth_attempts
         WHERE action = ? AND attempted_at >= ? AND ip_hash = ?'
    );
    $query->execute(array($action, $now - $window, travel_client_ip_hash()));
    $byIp = (int) $query->fetchColumn();
    if ($action === 'signup') {
        return $byIp >= 10;
    }

    $query = $db->prepare(
        'SELECT COUNT(*) FROM auth_attempts
         WHERE action = ? AND attempted_at >= ? AND email_hash = ?'
    );
    $query->execute(array($action, $now - $window, travel_auth_email_hash($email)));
    return $byIp >= 10 || (int) $query->fetchColumn() >= 5;
}

function travel_record_auth_attempt($action, $email)
{
    travel_auth_db()->prepare(
        'INSERT INTO auth_attempts (action, email_hash, ip_hash, attempted_at)
         VALUES (?, ?, ?, ?)'
    )->execute(array(
        $action,
        travel_auth_email_hash($email),
        travel_client_ip_hash(),
        time(),
    ));
}

function travel_clear_auth_attempts($action, $email)
{
    travel_auth_db()->prepare('DELETE FROM auth_attempts WHERE action = ? AND email_hash = ?')
        ->execute(array($action, travel_auth_email_hash($email)));
}

function travel_csrf_token()
{
    travel_start_secure_session();
    if (!isset($_SESSION['travel_csrf_token'])) {
        $_SESSION['travel_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['travel_csrf_token'];
}

function travel_require_csrf()
{
    travel_start_secure_session();
    $expected = isset($_SESSION['travel_csrf_token']) ? (string) $_SESSION['travel_csrf_token'] : '';
    $submitted = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
    if ($expected === '' || $submitted === '' || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Request rejected: security token is missing or invalid.';
        exit;
    }
}

function travel_login_user($userId, $email)
{
    travel_start_secure_session();
    session_regenerate_id(true);
    $_SESSION['travel_user_id'] = (int) $userId;
    $_SESSION['travel_user_email'] = (string) $email;
    $_SESSION['travel_csrf_token'] = bin2hex(random_bytes(32));
    unset($_SESSION['travel_password_reset_user_id'], $_SESSION['travel_password_reset_expires']);
}

function travel_is_authenticated()
{
    travel_start_secure_session();
    return isset($_SESSION['travel_user_id']) && (int) $_SESSION['travel_user_id'] > 0;
}

function travel_require_auth($reason = '')
{
    if (!travel_is_authenticated()) {
        $loginUrl = in_array($reason, array('planner', 'plans'), true)
            ? 'login.php?reason=' . $reason
            : 'login.php';
        header('Location: ' . $loginUrl);
        exit;
    }
    header('Cache-Control: no-store, private');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Content-Type-Options: nosniff');
}

function travel_current_user_id()
{
    return travel_is_authenticated() ? (int) $_SESSION['travel_user_id'] : 0;
}

function travel_logout_user()
{
    travel_start_secure_session();
    $_SESSION = array();
    $parameters = session_get_cookie_params();
    setcookie(session_name(), '', array(
        'expires' => time() - 42000,
        'path' => $parameters['path'],
        'domain' => $parameters['domain'],
        'secure' => $parameters['secure'],
        'httponly' => $parameters['httponly'],
        'samesite' => 'Strict',
    ));
    session_destroy();
}

function travel_record_user_plan($planId)
{
    $userId = travel_current_user_id();
    if ($userId < 1 || (int) $planId < 1) {
        throw new InvalidArgumentException('A signed-in account and valid plan ID are required.');
    }
    travel_auth_db()->prepare('INSERT INTO user_plans (api_plan_id, user_id) VALUES (?, ?)')
        ->execute(array((int) $planId, $userId));
}

function travel_user_plan_ids()
{
    $query = travel_auth_db()->prepare('SELECT api_plan_id FROM user_plans WHERE user_id = ?');
    $query->execute(array(travel_current_user_id()));
    return array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN));
}

function travel_user_owns_plan($planId)
{
    $query = travel_auth_db()->prepare(
        'SELECT 1 FROM user_plans WHERE api_plan_id = ? AND user_id = ?'
    );
    $query->execute(array((int) $planId, travel_current_user_id()));
    return $query->fetchColumn() !== false;
}

function travel_remove_user_plan($planId)
{
    travel_auth_db()->prepare('DELETE FROM user_plans WHERE api_plan_id = ? AND user_id = ?')
        ->execute(array((int) $planId, travel_current_user_id()));
}

function travel_start_password_reset($userId)
{
    travel_start_secure_session();
    session_regenerate_id(true);
    $_SESSION['travel_password_reset_user_id'] = (int) $userId;
    $_SESSION['travel_password_reset_expires'] = time() + 600;
    $_SESSION['travel_csrf_token'] = bin2hex(random_bytes(32));
}

function travel_password_reset_user_id()
{
    travel_start_secure_session();
    if (
        empty($_SESSION['travel_password_reset_user_id'])
        || empty($_SESSION['travel_password_reset_expires'])
        || (int) $_SESSION['travel_password_reset_expires'] < time()
    ) {
        unset($_SESSION['travel_password_reset_user_id'], $_SESSION['travel_password_reset_expires']);
        return 0;
    }
    return (int) $_SESSION['travel_password_reset_user_id'];
}

function travel_complete_password_reset($userId, $passwordHash, $recoveryHash)
{
    travel_auth_db()->prepare(
        'UPDATE users SET password_hash = ?, recovery_hash = ? WHERE id = ?'
    )->execute(array($passwordHash, $recoveryHash, (int) $userId));
}
