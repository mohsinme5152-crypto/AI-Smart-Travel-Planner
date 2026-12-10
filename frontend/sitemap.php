<?php
$baseUrl = getenv('TRAVEL_PUBLIC_BASE_URL');
if (
    $baseUrl === false
    || !preg_match('~^https://[a-z0-9.-]+(?::[0-9]+)?$~i', rtrim($baseUrl, '/'))
) {
    http_response_code(503);
    header('Retry-After: 60');
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Set TRAVEL_PUBLIC_BASE_URL to the deployed HTTPS origin to enable the sitemap.';
    exit;
}

$baseUrl = rtrim($baseUrl, '/');
$urls = array(
    $baseUrl . '/index.php',
    $baseUrl . '/destinations.php',
    $baseUrl . '/about.php',
);
header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <?php foreach ($urls as $url): ?>
    <url><loc><?php echo htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8'); ?></loc></url>
  <?php endforeach; ?>
</urlset>
