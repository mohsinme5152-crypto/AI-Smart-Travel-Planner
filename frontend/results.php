<?php
require_once __DIR__ . '/_auth.php';
travel_require_auth('planner');

$activePage = 'plan';
$pageTitle = 'Your Trip Plan | AI Smart Travel Planner';
$errors = array();
$planResult = null;
$posted = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($posted) {
    travel_require_csrf();
}
$allowedInterests = array('nature', 'history', 'food', 'family', 'adventure', 'city sightseeing');
$allowedStyles = array('budget', 'balanced', 'family-friendly');
$allowedTransport = array('bus', 'train', 'own car', 'undecided');
$region = isset($_POST['region']) ? trim((string) $_POST['region']) : '';
$days = filter_var(isset($_POST['days']) ? $_POST['days'] : null, FILTER_VALIDATE_INT);
$travelers = filter_var(isset($_POST['travelers']) ? $_POST['travelers'] : null, FILTER_VALIDATE_INT);
$totalBudget = filter_var(isset($_POST['total_budget']) ? $_POST['total_budget'] : null, FILTER_VALIDATE_INT);
$submittedInterests = isset($_POST['interests']) && is_array($_POST['interests']) ? $_POST['interests'] : array();
$interests = array_values(array_intersect($allowedInterests, array_map('strval', $submittedInterests)));
$travelStyle = isset($_POST['travel_style']) ? (string) $_POST['travel_style'] : '';
$transport = isset($_POST['transport']) ? (string) $_POST['transport'] : '';

if ($posted) {
    if ($region === '') {
        $errors[] = 'Please select a destination or region.';
    }
    if ($days === false || $days < 1 || $days > 14) {
        $errors[] = 'Trip duration must be between 1 and 14 days.';
    }
    if ($travelers === false || $travelers < 1 || $travelers > 20) {
        $errors[] = 'Traveler count must be between 1 and 20.';
    }
    if ($totalBudget === false || $totalBudget <= 0 || $totalBudget > 10000000) {
        $errors[] = 'Please enter a total budget between Rs. 1 and Rs. 10,000,000.';
    }
    if (!in_array($travelStyle, $allowedStyles, true)) {
        $errors[] = 'Please choose a valid travel style.';
    }
    if (!in_array($transport, $allowedTransport, true)) {
        $errors[] = 'Please choose a valid transport preference.';
    }

    if (!$errors) {
        $payload = array(
            'region' => $region,
            'days' => (int) $days,
            'travelers' => (int) $travelers,
            'total_budget' => (int) $totalBudget,
            'interests' => $interests,
            'travel_style' => $travelStyle,
            'transport' => $transport,
        );

        if (is_file(__DIR__ . '/config.php')) {
            require_once __DIR__ . '/config.php';
        }
        if (is_file(__DIR__ . '/api_client.php')) {
            require_once __DIR__ . '/api_client.php';
        }
        if (!function_exists('api_post')) {
            $errors[] = 'API client is unavailable. Restore frontend/api_client.php and frontend/config.php to connect to the planner API.';
        } else {
            try {
                $response = api_post('/plan', $payload);
                if (!is_array($response)) {
                    $errors[] = 'The planner API returned an invalid response.';
                } elseif (isset($response['error']) || isset($response['detail'])) {
                    $errors[] = isset($response['error']) ? (string) $response['error'] : (string) $response['detail'];
                } elseif (!isset($response['destination'], $response['budget'], $response['itinerary'])) {
                    $errors[] = 'The planner API response is missing trip details.';
                } else {
                    $planResult = $response;
                }
            } catch (Throwable $error) {
                error_log('Travel plan generation failed: ' . $error->getMessage());
                $errors[] = 'Trip planning is temporarily unavailable. Please try again later.';
            }
        }
    }
}
require __DIR__ . '/_header.php';

if (!$posted) {
    echo '<div class="notice notice-error">Submit the trip form to generate a plan.</div>';
} elseif ($errors) {
    foreach ($errors as $error) {
        echo '<div class="notice notice-error">' . travel_html($error) . '</div>';
    }
}

if (is_array($planResult)):
    $destination = is_array($planResult['destination']) ? $planResult['destination'] : array('name' => (string) $planResult['destination']);
    $inputs = isset($planResult['inputs']) && is_array($planResult['inputs']) ? $planResult['inputs'] : $payload;
    $budget = $planResult['budget'];
    $breakdown = isset($budget['breakdown']) && is_array($budget['breakdown']) ? $budget['breakdown'] : array();
    $itinerary = is_array($planResult['itinerary']) ? $planResult['itinerary'] : array();
    $displayName = isset($destination['name']) ? $destination['name'] : 'Suggested destination';
    $total = isset($budget['total']) ? (float) $budget['total'] : 0;
    $perPerson = isset($budget['per_person']) ? (float) $budget['per_person'] : 0;
    $remaining = isset($budget['budget_remaining']) ? (float) $budget['budget_remaining'] : 0;
    require_once __DIR__ . '/weather_client.php';
    $weather = travel_fetch_current_weather($displayName);
    $province = isset($destination['province']) ? (string) $destination['province'] : 'Pakistan';
    $mapQuery = $displayName . ', ' . $province . ', Pakistan';
    $mapUrl = 'https://www.google.com/maps/search/?' . http_build_query(array(
        'api' => 1,
        'query' => $mapQuery,
    ), '', '&', PHP_QUERY_RFC3986);
    $mapEmbedUrl = 'https://maps.google.com/maps?' . http_build_query(array(
        'q' => $mapQuery,
        'output' => 'embed',
    ), '', '&', PHP_QUERY_RFC3986);
    $formatMoney = function ($amount) {
        return function_exists('format_pkr') ? format_pkr($amount) : 'Rs. ' . number_format((float) $amount);
    };
?>
<section class="page-intro page-intro-results">
  <h1>Your trip overview</h1>
  <p>Generated from your trip details and local planning data.</p>
  <span class="hero-illustration" aria-hidden="true">🗺️</span>
</section>

<section class="card">
  <h2><?php echo travel_html($displayName); ?></h2>
  <p class="muted">
    <?php echo (int) (isset($inputs['days']) ? $inputs['days'] : $days); ?> days ·
    <?php echo (int) (isset($inputs['travelers']) ? $inputs['travelers'] : $travelers); ?> traveler(s) ·
    <?php echo travel_html(isset($inputs['travel_style']) ? $inputs['travel_style'] : $travelStyle); ?>
  </p>
  <?php if (!empty($planResult['alternatives']) && is_array($planResult['alternatives'])): ?>
    <p><strong>Other suggestions:</strong>
      <?php
      $alternativeNames = array();
      foreach ($planResult['alternatives'] as $alternative) {
          $alternativeNames[] = is_array($alternative) && isset($alternative['name']) ? $alternative['name'] : (string) $alternative;
      }
      echo travel_html(implode(', ', $alternativeNames));
      ?>
    </p>
  <?php endif; ?>
</section>

<div class="grid-2 destination-tools">
  <section class="card weather-card">
    <div class="weather-card-heading">
      <div>
        <span class="tool-eyebrow">Current conditions</span>
        <h2><?php echo travel_html($displayName); ?> weather</h2>
      </div>
      <?php if (!isset($weather['error'])): ?>
        <strong class="weather-temperature"><?php echo number_format($weather['temperature'], 1); ?>°</strong>
      <?php endif; ?>
    </div>
    <?php if (isset($weather['error'])): ?>
      <p class="weather-unavailable"><?php echo travel_html($weather['error']); ?></p>
    <?php else: ?>
      <p class="weather-condition"><?php echo travel_html($weather['condition']); ?></p>
      <div class="weather-details">
        <span>Feels like <strong><?php echo number_format($weather['apparent_temperature'], 1); ?>°C</strong></span>
        <span>Humidity <strong><?php echo (int) $weather['humidity']; ?>%</strong></span>
        <span>Wind <strong><?php echo number_format($weather['wind_speed'], 1); ?> km/h</strong></span>
        <span>Precipitation <strong><?php echo number_format($weather['precipitation'], 1); ?> mm</strong></span>
      </div>
      <p class="weather-updated">Updated <?php echo travel_html($weather['updated_at']); ?> · Open-Meteo</p>
    <?php endif; ?>
    <p class="weather-disclaimer">Weather can change; check local forecasts and travel conditions before departure.</p>
  </section>

  <section class="card map-card">
    <div class="map-card-heading">
      <div>
        <span class="tool-eyebrow">Explore the area</span>
        <h2><?php echo travel_html($displayName); ?> on the map</h2>
      </div>
      <a class="btn btn-outline map-open-link" href="<?php echo travel_html($mapUrl); ?>" target="_blank" rel="noopener noreferrer">Open Google Maps</a>
    </div>
    <iframe
      class="map-embed"
      title="Google Map showing <?php echo travel_html($mapQuery); ?>"
      src="<?php echo travel_html($mapEmbedUrl); ?>"
      loading="lazy"
      referrerpolicy="no-referrer"
      allowfullscreen
    ></iframe>
  </section>
</div>

<section class="card">
  <h2>Budget summary</h2>
  <div class="metric-grid">
    <div class="metric"><span class="metric-label">Estimated total</span><strong class="metric-value"><?php echo travel_html($formatMoney($total)); ?></strong></div>
    <div class="metric"><span class="metric-label">Estimated per person</span><strong class="metric-value"><?php echo travel_html($formatMoney($perPerson)); ?></strong></div>
    <div class="metric">
      <span class="metric-label">Budget status</span>
      <strong class="metric-value">
        <?php echo !empty($budget['over_budget']) ? travel_html($formatMoney(abs($remaining)) . ' over budget') : travel_html($formatMoney($remaining) . ' remaining'); ?>
      </strong>
    </div>
  </div>
  <p class="disclaimer">
    <?php echo travel_html(isset($budget['disclaimer']) ? $budget['disclaimer'] : 'Costs are indicative estimates, not live fares or quotes. Verify current transport, accommodation, and activity prices before travel.'); ?>
  </p>
</section>

<div class="grid-2">
  <section class="card">
    <h2>Day-wise itinerary</h2>
    <?php if (!$itinerary): ?>
      <p class="muted">No itinerary details were returned.</p>
    <?php else: ?>
      <?php foreach ($itinerary as $index => $day): ?>
        <?php $day = is_array($day) ? $day : array(); ?>
        <article class="itinerary-day">
          <h3><?php echo travel_html(isset($day['day']) ? $day['day'] : 'Day ' . ($index + 1)); ?></h3>
          <p><strong>Morning:</strong> <?php echo travel_html(isset($day['morning']) ? $day['morning'] : '—'); ?></p>
          <p><strong>Afternoon:</strong> <?php echo travel_html(isset($day['afternoon']) ? $day['afternoon'] : '—'); ?></p>
          <p><strong>Evening:</strong> <?php echo travel_html(isset($day['evening']) ? $day['evening'] : '—'); ?></p>
          <?php if (!empty($day['notes'])): ?><p class="muted"><strong>Note:</strong> <?php echo travel_html($day['notes']); ?></p><?php endif; ?>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2>Indicative cost breakdown</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Category</th><th>Estimated cost</th></tr></thead>
        <tbody>
          <?php
          $categoryLabels = array(
              'transport' => 'Transport',
              'accommodation' => 'Accommodation',
              'food' => 'Food',
              'local_transport' => 'Local transport',
              'activities' => 'Activities',
          );
          foreach ($categoryLabels as $key => $label):
          ?>
            <tr><td><?php echo travel_html($label); ?></td><td><?php echo travel_html($formatMoney(isset($breakdown[$key]) ? $breakdown[$key] : 0)); ?></td></tr>
          <?php endforeach; ?>
          <tr><th>Estimated total</th><th><?php echo travel_html($formatMoney($total)); ?></th></tr>
        </tbody>
      </table>
    </div>
  </section>
</div>

<div class="action-row">
  <a class="btn btn-outline" href="index.php">Edit Inputs</a>
  <form method="post" action="save_plan.php">
    <input type="hidden" name="title" value="<?php echo travel_html('Trip to ' . $displayName); ?>">
    <input type="hidden" name="csrf_token" value="<?php echo travel_html(travel_csrf_token()); ?>">
    <input type="hidden" name="payload" value="<?php echo travel_html(json_encode($inputs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?>">
    <input type="hidden" name="result" value="<?php echo travel_html(json_encode($planResult, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?>">
    <button class="btn" type="submit">Save Plan</button>
  </form>
  <form method="post" action="results.php">
    <input type="hidden" name="csrf_token" value="<?php echo travel_html(travel_csrf_token()); ?>">
    <input type="hidden" name="region" value="<?php echo travel_html(isset($inputs['region']) ? $inputs['region'] : $region); ?>">
    <input type="hidden" name="days" value="<?php echo (int) (isset($inputs['days']) ? $inputs['days'] : $days); ?>">
    <input type="hidden" name="travelers" value="<?php echo (int) (isset($inputs['travelers']) ? $inputs['travelers'] : $travelers); ?>">
    <input type="hidden" name="total_budget" value="<?php echo (int) (isset($inputs['total_budget']) ? $inputs['total_budget'] : $totalBudget); ?>">
    <?php foreach ((isset($inputs['interests']) && is_array($inputs['interests']) ? $inputs['interests'] : $interests) as $interest): ?>
      <input type="hidden" name="interests[]" value="<?php echo travel_html($interest); ?>">
    <?php endforeach; ?>
    <input type="hidden" name="travel_style" value="<?php echo travel_html(isset($inputs['travel_style']) ? $inputs['travel_style'] : $travelStyle); ?>">
    <input type="hidden" name="transport" value="<?php echo travel_html(isset($inputs['transport']) ? $inputs['transport'] : $transport); ?>">
    <button class="btn btn-outline" type="submit">Regenerate</button>
  </form>
</div>
<?php endif; ?>
<?php
if (isset($inputs) && is_array($inputs) && isset($displayName)):
    $chatbotContext = array(
        'destination' => $displayName,
        'days' => isset($inputs['days']) ? (int) $inputs['days'] : null,
        'travelers' => isset($inputs['travelers']) ? (int) $inputs['travelers'] : null,
        'total_budget' => isset($inputs['total_budget']) ? (int) $inputs['total_budget'] : null,
        'travel_style' => isset($inputs['travel_style']) ? (string) $inputs['travel_style'] : '',
        'transport' => isset($inputs['transport']) ? (string) $inputs['transport'] : '',
        'interests' => isset($inputs['interests']) && is_array($inputs['interests']) ? $inputs['interests'] : array(),
        'page' => 'results',
    );
endif;
require __DIR__ . '/_footer.php';
?>
