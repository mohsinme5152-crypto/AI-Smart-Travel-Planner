<?php
require_once __DIR__ . '/_auth.php';
travel_require_auth('plans');

$activePage = 'plans';
$pageTitle = 'My Plans | AI Smart Travel Planner';
$plans = array();
$errorMessage = '';
$message = isset($_GET['msg']) ? (string) $_GET['msg'] : '';
if (is_file(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}
if (is_file(__DIR__ . '/api_client.php')) {
    require_once __DIR__ . '/api_client.php';
}
if (function_exists('api_get')) {
    try {
        $response = api_get('/plans');
        if (is_array($response) && isset($response['error'])) {
            $errorMessage = (string) $response['error'];
        } elseif (is_array($response)) {
            $plans = isset($response['data']) && is_array($response['data']) ? $response['data'] : $response;
            $ownedIds = array_flip(travel_user_plan_ids());
            $plans = array_values(array_filter($plans, function ($plan) use ($ownedIds) {
                return is_array($plan) && isset($plan['id']) && isset($ownedIds[(int) $plan['id']]);
            }));
        } else {
            $errorMessage = 'The saved plans API returned an invalid response.';
        }
    } catch (PDOException $error) {
        error_log('Travel planner account plans could not be loaded: ' . $error->getMessage());
        $errorMessage = 'Your saved plans could not be loaded because account storage is unavailable.';
    }
} else {
    $errorMessage = 'API client is unavailable. Restore frontend/api_client.php and frontend/config.php to load saved plans.';
}
require __DIR__ . '/_header.php';
?>
<section class="page-intro page-intro-plans">
  <h1>My Plans</h1>
  <p>Review and manage trips saved for this project.</p>
  <span class="hero-illustration" aria-hidden="true">🧳</span>
</section>

<?php if ($message !== ''): ?>
  <?php $isError = in_array(strtolower($message), array('error', 'failed'), true); ?>
  <?php
  $messages = array(
      'saved' => 'Your plan was saved successfully.',
      'deleted' => 'Your plan was deleted.',
      'error' => 'The requested plan action could not be completed.',
      'failed' => 'The requested plan action could not be completed.',
  );
  $messageText = isset($messages[strtolower($message)]) ? $messages[strtolower($message)] : 'Plan action completed.';
  ?>
  <div class="notice<?php echo $isError ? ' notice-error' : ''; ?>"><?php echo travel_html($messageText); ?></div>
<?php endif; ?>
<?php if ($errorMessage !== ''): ?>
  <div class="notice notice-error"><?php echo travel_html($errorMessage); ?></div>
<?php elseif (!$plans): ?>
  <div class="card empty-state">
    <h2>No saved trips yet</h2>
    <p>Create your first trip plan and save it here for later.</p>
    <a class="btn" href="index.php">Plan a Trip</a>
  </div>
<?php else: ?>
  <section class="card">
    <div class="plans-card-head">
      <h2 class="section-title"><span class="section-icon" aria-hidden="true">▣</span>My Travel Plans</h2>
      <a class="btn" href="index.php">+ New Plan</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr><th>Title</th><th>Date</th><th>Destination</th><th>Days</th><th>Total</th><th>Action</th></tr>
        </thead>
        <tbody>
          <?php foreach ($plans as $plan): ?>
            <?php if (!is_array($plan) || !isset($plan['id'])) { continue; } ?>
            <?php $estimatedTotal = isset($plan['estimated_total']) ? $plan['estimated_total'] : 0; ?>
            <tr>
              <td><?php echo travel_html(isset($plan['title']) ? $plan['title'] : 'Untitled plan'); ?></td>
              <td><?php echo travel_html(isset($plan['created_date']) ? $plan['created_date'] : '—'); ?></td>
              <td><?php echo travel_html(isset($plan['destination']) ? $plan['destination'] : '—'); ?></td>
              <td><?php echo (int) (isset($plan['days']) ? $plan['days'] : 0); ?></td>
              <td><?php echo travel_html(function_exists('format_pkr') ? format_pkr($estimatedTotal) : 'Rs. ' . number_format((float) $estimatedTotal)); ?></td>
              <td>
                <form method="post" action="delete_plan.php" onsubmit="return confirm('Delete this saved plan?');">
                  <input type="hidden" name="id" value="<?php echo (int) $plan['id']; ?>">
                  <input type="hidden" name="csrf_token" value="<?php echo travel_html(travel_csrf_token()); ?>">
                  <button class="btn btn-danger" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>
<?php require __DIR__ . '/_footer.php'; ?>
