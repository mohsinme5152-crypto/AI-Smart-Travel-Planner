<?php
require_once __DIR__ . '/_auth.php';
travel_start_secure_session();

if (travel_is_authenticated()) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Recover account | AI Smart Travel Planner';
$authAlternateHref = 'login.php';
$authAlternateLabel = 'Sign in';
$submitted = false;
$serviceError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    travel_require_csrf();
    $submitted = true;
    $email = strtolower(trim(isset($_POST['email']) ? (string) $_POST['email'] : ''));
    $recoveryCode = strtoupper(trim(isset($_POST['recovery_code']) ? (string) $_POST['recovery_code'] : ''));

    try {
        if (!travel_auth_rate_limited('recovery', $email)) {
            $query = travel_auth_db()->prepare(
                'SELECT id, email, recovery_hash FROM users WHERE email = ?'
            );
            $query->execute(array($email));
            $user = $query->fetch();
            if ($user && $recoveryCode !== '' && password_verify($recoveryCode, $user['recovery_hash'])) {
                travel_clear_auth_attempts('recovery', $email);
                travel_start_password_reset($user['id']);
                header('Location: reset_password.php');
                exit;
            }
            travel_record_auth_attempt('recovery', $email);
        }
    } catch (PDOException $error) {
        error_log('Travel planner account recovery failed: ' . $error->getMessage());
        $serviceError = 'Recovery is temporarily unavailable. Please try again later.';
    }
}
require __DIR__ . '/_auth_header.php';
?>
<section class="auth-card">
  <span class="auth-eyebrow">Account recovery</span>
  <h1>Forgot your password?</h1>
  <p class="auth-intro">Use the one-time recovery key shown when you created your account. This local app does not send recovery emails.</p>
  <?php if ($submitted): ?>
    <div class="notice<?php echo $serviceError !== '' ? ' notice-error' : ''; ?> auth-alert" role="status">
      <?php echo travel_html($serviceError !== '' ? $serviceError : 'If the email and recovery key match, you can continue to reset your password. Otherwise, check the details and try again.'); ?>
    </div>
  <?php endif; ?>
  <form class="auth-form" method="post" action="forgot_password.php">
    <input type="hidden" name="csrf_token" value="<?php echo travel_html(travel_csrf_token()); ?>">
    <div class="field">
      <label for="email">Email address</label>
      <input id="email" name="email" type="email" autocomplete="username" maxlength="254" required>
    </div>
    <div class="field">
      <label for="recovery_code">One-time recovery key</label>
      <input id="recovery_code" name="recovery_code" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="64" required>
    </div>
    <button class="btn" type="submit">Continue securely</button>
    <div class="auth-links"><a href="login.php">Back to sign in</a><a href="signup.php">Create an account</a></div>
  </form>
</section>
<?php require __DIR__ . '/_auth_footer.php'; ?>
