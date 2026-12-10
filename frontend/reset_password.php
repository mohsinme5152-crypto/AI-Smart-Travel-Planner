<?php
require_once __DIR__ . '/_auth.php';
travel_start_secure_session();

$pageTitle = 'Reset password | AI Smart Travel Planner';
$authAlternateHref = 'login.php';
$authAlternateLabel = 'Sign in';
$resetUserId = travel_password_reset_user_id();
$newRecoveryCode = isset($_SESSION['travel_recovery_code_once'])
    ? (string) $_SESSION['travel_recovery_code_once']
    : '';
unset($_SESSION['travel_recovery_code_once']);
$errors = array();
$email = '';

if ($newRecoveryCode === '' && $resetUserId < 1) {
    header('Location: forgot_password.php');
    exit;
}

if ($resetUserId > 0) {
    try {
        $query = travel_auth_db()->prepare('SELECT email FROM users WHERE id = ?');
        $query->execute(array($resetUserId));
        $email = (string) $query->fetchColumn();
        if ($email === '') {
            header('Location: forgot_password.php');
            exit;
        }
    } catch (PDOException $error) {
        error_log('Travel planner password reset lookup failed: ' . $error->getMessage());
        $errors[] = 'Password reset is temporarily unavailable. Please try again later.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $resetUserId > 0 && !$errors) {
    travel_require_csrf();
    $password = isset($_POST['password']) ? (string) $_POST['password'] : '';
    $confirmation = isset($_POST['password_confirmation']) ? (string) $_POST['password_confirmation'] : '';
    $errors = travel_password_errors($password);
    if ($password !== $confirmation) {
        $errors[] = 'The password confirmation does not match.';
    }

    if (!$errors) {
        try {
            $newRecoveryCode = travel_make_recovery_code();
            $db = travel_auth_db();
            $db->beginTransaction();
            travel_complete_password_reset(
                $resetUserId,
                travel_hash_password($password),
                travel_hash_password($newRecoveryCode)
            );
            $db->commit();
            travel_login_user($resetUserId, $email);
            $_SESSION['travel_recovery_code_once'] = $newRecoveryCode;
            header('Location: reset_password.php?changed=1');
            exit;
        } catch (PDOException $error) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Travel planner password update failed: ' . $error->getMessage());
            $errors[] = 'Password reset is temporarily unavailable. Please try again later.';
        }
    }
}
require __DIR__ . '/_auth_header.php';
?>
<section class="auth-card auth-card-wide">
  <?php if ($newRecoveryCode !== ''): ?>
    <span class="auth-eyebrow">Password updated</span>
    <h1>Save your new recovery key</h1>
    <p class="auth-intro">Your password has been changed. Your previous recovery key has been replaced.</p>
    <div class="recovery-panel">
      <strong>Your new one-time recovery key</strong>
      <code class="recovery-code"><?php echo travel_html($newRecoveryCode); ?></code>
      <p class="recovery-warning">Save this key somewhere safe. It will not be shown again.</p>
    </div>
    <a class="btn" href="index.php">Continue to your planner</a>
  <?php else: ?>
    <span class="auth-eyebrow">Secure reset</span>
    <h1>Choose a new password</h1>
    <p class="auth-intro">Resetting account: <?php echo travel_html($email); ?>. This recovery step expires in 10 minutes.</p>
    <?php if ($errors): ?>
      <div class="notice notice-error auth-alert" role="alert">
        <strong>Please check the following:</strong>
        <ul><?php foreach ($errors as $error): ?><li><?php echo travel_html($error); ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>
    <form class="auth-form" method="post" action="reset_password.php">
      <input type="hidden" name="csrf_token" value="<?php echo travel_html(travel_csrf_token()); ?>">
      <div class="field">
        <label for="password">New password</label>
        <div class="password-field">
          <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
          <button class="password-toggle" type="button" data-password-toggle aria-controls="password" aria-pressed="false" aria-label="Show password">Show</button>
        </div>
        <small class="auth-help">At least 12 characters with uppercase, lowercase, a number, and a symbol. Maximum 72 bytes.</small>
      </div>
      <div class="field">
        <label for="password_confirmation">Confirm new password</label>
        <div class="password-field">
          <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
          <button class="password-toggle" type="button" data-password-toggle aria-controls="password_confirmation" aria-pressed="false" aria-label="Show password">Show</button>
        </div>
      </div>
      <button class="btn" type="submit">Save new password</button>
    </form>
  <?php endif; ?>
</section>
<?php require __DIR__ . '/_auth_footer.php'; ?>
