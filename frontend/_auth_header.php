<?php
require_once __DIR__ . '/_auth.php';
travel_start_secure_session();
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');

$pageTitle = isset($pageTitle) ? $pageTitle : 'Account | AI Smart Travel Planner';
$authAlternateHref = isset($authAlternateHref) ? $authAlternateHref : 'login.php';
$authAlternateLabel = isset($authAlternateLabel) ? $authAlternateLabel : 'Sign in';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#17365D">
  <meta name="robots" content="noindex,nofollow">
  <title><?php echo travel_html($pageTitle); ?></title>
  <link rel="stylesheet" href="assets/style.css">
  <script src="assets/auth.js" defer></script>
</head>
<body class="auth-screen">
<header class="auth-topbar">
  <a class="brand" href="index.php" aria-label="AI Smart Travel Planner home">
    <span class="brand-mark" aria-hidden="true">✈</span>
    <span>AI Smart Travel Planner</span>
  </a>
  <nav class="auth-nav" aria-label="Main navigation">
    <a href="index.php">Home</a>
    <a href="destinations.php">Destinations</a>
    <a href="about.php">About</a>
  </nav>
  <a class="auth-topbar-link" href="<?php echo travel_html($authAlternateHref); ?>"><?php echo travel_html($authAlternateLabel); ?></a>
</header>
<main class="auth-main">
