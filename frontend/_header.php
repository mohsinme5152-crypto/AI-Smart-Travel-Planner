<?php
require_once __DIR__ . '/_auth.php';
travel_start_secure_session();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
$forwardedHttps = isset($_SERVER['HTTP_X_FORWARDED_PROTO'])
    && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https';
$directHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
if ($forwardedHttps || $directHttps) {
    header('Strict-Transport-Security: max-age=31536000');
}

$activePage = isset($activePage) ? $activePage : 'plan';
$pageTitle = isset($pageTitle) ? $pageTitle : 'AI Smart Travel Planner';
$pageDescription = isset($pageDescription)
    ? $pageDescription
    : 'A Pakistan-focused student travel planner with rule-based suggestions and indicative cost estimates.';
$pageRobots = isset($pageRobots) ? $pageRobots : 'noindex,nofollow';
$pageCanonicalPath = isset($pageCanonicalPath) ? $pageCanonicalPath : '';
$isAuthenticated = isset($_COOKIE[session_name()]) && travel_is_authenticated();
$publicBaseUrl = getenv('TRAVEL_PUBLIC_BASE_URL');
$canonicalUrl = '';
if (
    $pageCanonicalPath !== ''
    && $publicBaseUrl !== false
    && preg_match('~^https://[a-z0-9.-]+(?::[0-9]+)?$~i', rtrim($publicBaseUrl, '/'))
) {
    $canonicalUrl = rtrim($publicBaseUrl, '/') . '/' . ltrim($pageCanonicalPath, '/');
}
$navItems = array(
    'plan' => array('label' => 'Plan a Trip', 'href' => $isAuthenticated ? 'index.php' : 'login.php?reason=planner', 'icon' => '✈'),
    'destinations' => array('label' => 'Destinations', 'href' => 'destinations.php', 'icon' => '📍'),
    'plans' => array('label' => 'My Plans', 'href' => 'my_plans.php', 'icon' => '🗂️'),
    'about' => array('label' => 'About', 'href' => 'about.php', 'icon' => 'ℹ️'),
);
if (!function_exists('travel_html')) {
    function travel_html($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#17365D">
  <meta name="description" content="<?php echo travel_html($pageDescription); ?>">
  <meta name="robots" content="<?php echo travel_html($pageRobots); ?>">
  <title><?php echo travel_html($pageTitle); ?></title>
  <?php if ($canonicalUrl !== ''): ?><link rel="canonical" href="<?php echo travel_html($canonicalUrl); ?>"><?php endif; ?>
  <meta property="og:type" content="website">
  <meta property="og:title" content="<?php echo travel_html($pageTitle); ?>">
  <meta property="og:description" content="<?php echo travel_html($pageDescription); ?>">
  <?php if ($canonicalUrl !== ''): ?><meta property="og:url" content="<?php echo travel_html($canonicalUrl); ?>"><?php endif; ?>
  <link rel="stylesheet" href="assets/style.css">
  <?php if (isset($pageSchema) && is_array($pageSchema)): ?>
    <script type="application/ld+json"><?php echo json_encode($pageSchema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
  <?php endif; ?>
</head>
<body>
<div class="app-layout">
  <aside class="site-sidebar" aria-label="Application sidebar">
    <a class="brand" href="index.php" aria-label="AI Smart Travel Planner home">
      <span class="brand-mark" aria-hidden="true">✈</span>
      <span class="brand-copy"><strong>AI Smart</strong><small>Travel Planner</small></span>
    </a>
    <nav class="site-nav" aria-label="Main navigation">
      <?php foreach ($navItems as $key => $item): ?>
        <a
          class="nav-link<?php echo $activePage === $key ? ' is-active' : ''; ?>"
          href="<?php echo travel_html($item['href']); ?>"
          <?php echo $activePage === $key ? 'aria-current="page"' : ''; ?>
        ><span class="nav-link-icon" aria-hidden="true"><?php echo travel_html($item['icon']); ?></span><span><?php echo travel_html($item['label']); ?></span></a>
      <?php endforeach; ?>
    </nav>
    <p class="sidebar-note">Pakistan-focused<br>Indicative estimates only</p>
    <div class="sidebar-discovery" aria-hidden="true">
      <span class="sidebar-discovery-label">Explore Pakistan<br>with smart planning</span>
      <span class="sidebar-globe"></span>
      <span class="sidebar-flight">✈</span>
    </div>
    <?php if ($isAuthenticated): ?>
      <div class="sidebar-account">
        <div class="sidebar-user">
          <span class="sidebar-avatar" aria-hidden="true"><?php echo travel_html(strtoupper(substr(isset($_SESSION['travel_user_email']) ? (string) $_SESSION['travel_user_email'] : 'S', 0, 1))); ?></span>
          <span class="sidebar-account-email"><?php echo travel_html(isset($_SESSION['travel_user_email']) ? $_SESSION['travel_user_email'] : 'Signed in'); ?></span>
        </div>
        <form method="post" action="logout.php">
          <input type="hidden" name="csrf_token" value="<?php echo travel_html(travel_csrf_token()); ?>">
          <button class="sidebar-logout" type="submit">Sign out</button>
        </form>
      </div>
    <?php else: ?>
      <div class="sidebar-account sidebar-guest">
        <a class="btn" href="signup.php">Create account</a>
        <a class="btn btn-outline" href="login.php">Sign in</a>
      </div>
    <?php endif; ?>
  </aside>
  <div class="app-main">
    <main>
