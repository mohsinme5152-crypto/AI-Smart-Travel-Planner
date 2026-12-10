<?php
require_once __DIR__ . '/_auth.php';
travel_require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
travel_require_csrf();
travel_logout_user();
header('Location: login.php?logged_out=1');
exit;
