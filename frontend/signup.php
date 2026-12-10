<?php
require_once __DIR__ . '/_auth.php';
travel_start_secure_session();

if (travel_is_authenticated() && empty($_SESSION['travel_recovery_code_once'])) {
    header('Location: index.php');
    exit;
}

$pageTitle = 'Create account | AI Smart Travel Planner';
$authAlternateHref = 'login.php';
$authAlternateLabel = 'Sign in';
$email = '';
$errors = array();
$recoveryCode = '';
$createdRecoveryCode = isset($_SESSION['travel_recovery_code_once'])
    ? (string) $_SESSION['travel_recovery_code_once']
    : '';
unset($_SESSION['travel_recovery_code_once']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    travel_require_csrf();
    $email = strtolower(trim(isset($_POST['email']) ? (string) $_POST['email'] : ''));
    $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
    $confirmation = isset($_POST['password_confirmation']) ? (string) $_POST['password_confirmation'] : '';

    try {
        if (travel_auth_rate_limited('signup', $email)) {
            $errors[] = 'Too many account requests. Try again in about an hour.';
        } else {
            travel_record_auth_attempt('signup', $email);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
                $errors[] = 'Enter a valid email address.';
            }
            $errors = array_merge($errors, travel_password_errors($password));
            if ($password !== $confirmation) {
                $errors[] = 'The password confirmation does not match.';
            }

            if (!$errors) {
                $db = travel_auth_db();
                $exists = $db->prepare('SELECT 1 FROM users WHERE email = ?');
                $exists->execute(array($email));
                if ($exists->fetchColumn()) {
                    $errors[] = 'An account could not be created with that email. If you already registered, sign in instead.';
                } else {
                    $recoveryCode = travel_make_recovery_code();
                    $insert = $db->prepare(
                        'INSERT INTO users (email, password_hash, recovery_hash) VALUES (?, ?, ?)'
                    );
                    $insert->execute(array(
                        $email,
                        travel_hash_password($password),
                        travel_hash_password($recoveryCode),
                    ));
                    travel_login_user($db->lastInsertId(), $email);
                    $_SESSION['travel_recovery_code_once'] = $recoveryCode;
                    header('Location: signup.php?created=1');
                    exit;
                }
            }
        }
    } catch (PDOException $error) {
        error_log('Travel planner account creation failed: ' . $error->getMessage());
        $errors[] = 'Account creation is temporarily unavailable. Please try again later.';
    }
}
require __DIR__ . '/_auth_header.php';
?>
<section class="auth-card auth-card-wide">
  <?php if ($createdRecoveryCode !== ''): ?>
    <span class="auth-eyebrow">Account ready</span>
    <h1>Save your recovery key</h1>
    <p class="auth-intro">This one-time key is needed if you forget your password. It will not be shown again.</p>
    <div class="recovery-panel">
      <strong>Your private recovery key</strong>
      <code class="recovery-code"><?php echo travel_html($createdRecoveryCode); ?></code>
      <p class="recovery-warning">Copy it to a safe place now. Anyone with this key and your email can reset your password.</p>
    </div>
    <a class="btn" href="index.php">I saved my key — continue</a>
  <?php else: ?>
    <span class="auth-eyebrow">Start planning</span>
    <h1>Create your account</h1>
    <p class="auth-intro">Your account keeps your saved trip plans separate from other travelers.</p>
    <?php if ($errors): ?>
      <div class="notice notice-error auth-alert" role="alert">
        <strong>Please check the following:</strong>
        <ul><?php foreach ($errors as $error): ?><li><?php echo travel_html($error); ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>
    <form class="auth-form" method="post" action="signup.php">
      <input type="hidden" name="csrf_token" value="<?php echo travel_html(travel_csrf_token()); ?>">
      <div class="field">
        <label for="email">Email address</label>
        <input id="email" name="email" type="email" autocomplete="email" maxlength="254" value="<?php echo travel_html($email); ?>" required>
      </div>
      <div class="field">
        <label for="password">Create a strong password</label>
        <div class="password-field">
          <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
          <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-pressed="false" aria-label="Show password">Show</button>
        </div>
        <small class="auth-help">At least 12 characters with uppercase, lowercase, a number, and a symbol. Maximum 72 bytes.</small>
      </div>
      <div class="field">
        <label for="password_confirmation">Confirm password</label>
        <div class="password-field">
          <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
          <button class="password-toggle" type="button" data-password-toggle aria-controls="password_confirmation" aria-pressed="false" aria-label="Show password">Show</button>
        </div>
      </div>
      <button class="btn" type="submit">Create account</button>
      <div class="auth-links"><span>Already registered?</span><a href="login.php">Sign in</a></div>
    </form>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/_auth_footer.php'; ?>
