<?php
require_once __DIR__ . '/_auth.php';
travel_start_secure_session();

if (travel_is_authenticated()) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Sign in | AI Smart Travel Planner';
$authAlternateHref = 'signup.php';
$authAlternateLabel = 'Create account';
$email = '';
$errorMessage = '';
$loginReason = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? (isset($_POST['reason']) && is_string($_POST['reason']) ? $_POST['reason'] : '')
    : (isset($_GET['reason']) && is_string($_GET['reason']) ? $_GET['reason'] : '');
$loginReason = in_array($loginReason, array('planner', 'plans'), true) ? $loginReason : '';
$destination = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? (isset($_POST['destination']) && is_string($_POST['destination']) ? trim($_POST['destination']) : '')
    : (isset($_GET['destination']) && is_string($_GET['destination']) ? trim($_GET['destination']) : '');
if (strlen($destination) > 100) {
    $destination = '';
}
$notice = isset($_GET['logged_out']) ? 'You have been signed out.' : '';
if ($loginReason === 'planner') {
    $notice = 'Please sign in to plan a trip.';
} elseif ($loginReason === 'plans') {
    $notice = 'Please sign in to view your plans.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    travel_require_csrf();
    $email = strtolower(trim(isset($_POST['email']) ? (string) $_POST['email'] : ''));
    $password = isset($_POST['password']) ? (string) $_POST['password'] : '';

    try {
        if (travel_auth_rate_limited('login', $email)) {
            $errorMessage = 'Too many sign-in attempts. Wait 15 minutes and try again.';
        } else {
            $query = travel_auth_db()->prepare('SELECT id, email, password_hash FROM users WHERE email = ?');
            $query->execute(array($email));
            $user = $query->fetch();
            $dummyHash = travel_dummy_password_hash();
            $passwordMatches = password_verify(
                $password,
                $user ? $user['password_hash'] : $dummyHash
            );

            if ($user && $passwordMatches) {
                travel_clear_auth_attempts('login', $email);
                travel_login_user($user['id'], $user['email']);
                $redirectUrl = 'index.php';
                if ($destination !== '') {
                    $redirectUrl .= '?' . http_build_query(
                        array('destination' => $destination),
                        '',
                        '&',
                        PHP_QUERY_RFC3986
                    );
                }
                header('Location: ' . $redirectUrl);
                exit;
            }

            travel_record_auth_attempt('login', $email);
            $errorMessage = 'Email or password is incorrect.';
        }
    } catch (PDOException $error) {
        error_log('Travel planner sign-in failed: ' . $error->getMessage());
        $errorMessage = 'Sign-in is temporarily unavailable. Please try again later.';
    }
}
require __DIR__ . '/_auth_header.php';
?>
<section class="auth-card">
  <span class="auth-eyebrow">Welcome back</span>
  <h1>Sign in to your planner</h1>
  <p class="auth-intro">Pick up where you left off and keep your saved trips together.</p>
  <?php if ($notice !== ''): ?><div class="notice auth-alert"><?php echo travel_html($notice); ?></div><?php endif; ?>
  <?php if ($errorMessage !== ''): ?><div class="notice notice-error auth-alert" role="alert"><?php echo travel_html($errorMessage); ?></div><?php endif; ?>
  <form class="auth-form" method="post" action="login.php">
    <input type="hidden" name="csrf_token" value="<?php echo travel_html(travel_csrf_token()); ?>">
    <input type="hidden" name="reason" value="<?php echo travel_html($loginReason); ?>">
    <input type="hidden" name="destination" value="<?php echo travel_html($destination); ?>">
    <div class="field">
      <label for="email">Email address</label>
      <input id="email" name="email" type="email" autocomplete="username" maxlength="254" value="<?php echo travel_html($email); ?>" required>
    </div>
    <div class="field">
      <label for="password">Password</label>
      <div class="password-field">
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-pressed="false" aria-label="Show password">Show</button>
      </div>
    </div>
    <button class="btn" type="submit">Sign in</button>
    <div class="auth-links">
      <a href="forgot_password.php">Forgot password?</a>
      <a href="signup.php">Create an account</a>
    </div>
  </form>
</section>
<?php require __DIR__ . '/_auth_footer.php'; ?>
