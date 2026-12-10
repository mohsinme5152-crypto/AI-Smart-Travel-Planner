<?php
require_once __DIR__ . '/_auth.php';
$isSignedIn = isset($_COOKIE[session_name()]) && travel_is_authenticated();
$activePage = 'plan';
$pageTitle = $isSignedIn
    ? 'Plan a Trip | AI Smart Travel Planner'
    : 'AI Smart Travel Planner | Plan Pakistan Trips on a Budget';
$pageDescription = 'Explore Pakistan destinations and generate rule-based trip suggestions, itineraries, and indicative PKR cost estimates.';
$pageRobots = $isSignedIn ? 'noindex,nofollow' : 'index,follow';
$pageCanonicalPath = $isSignedIn ? '' : 'index.php';
require __DIR__ . '/_header.php';

if (!$isSignedIn):
?>
<section class="page-intro page-intro-plan">
  <h1>Plan a practical Pakistan trip around your budget</h1>
  <p>Explore curated destinations, compare trip ideas, and build a day-wise itinerary with indicative PKR estimates from transparent planning rules.</p>
  <span class="hero-illustration" aria-hidden="true">✈️</span>
  <div class="action-row">
    <a class="btn" href="signup.php">Create an account to plan</a>
    <a class="btn btn-outline" href="destinations.php">Explore destinations</a>
  </div>
</section>
<div class="grid-2">
  <section class="card">
    <h2>Explore Pakistan</h2>
    <p>Browse mountain valleys, historic cities, and family-friendly destinations across Pakistan.</p>
    <a class="btn btn-outline" href="destinations.php">Browse destinations</a>
  </section>
  <section class="card">
    <h2>Indicative planning, not booking</h2>
    <p>Get a suggested itinerary and a budget breakdown for transport, accommodation, food, local transport, and activities. Costs are estimates, not live fares or quotes.</p>
    <a class="btn" href="login.php?reason=planner">Sign in to plan</a>
  </section>
</div>
<?php
require __DIR__ . '/_footer.php';
exit;
endif;

$regions = array(
    'Any destination' => 'Any destination',
    'Murree' => 'Murree',
    'Naran / Kaghan' => 'Naran / Kaghan',
    'Hunza' => 'Hunza',
    'Skardu' => 'Skardu',
    'Swat' => 'Swat',
    'Lahore' => 'Lahore',
    'Islamabad' => 'Islamabad',
    'Karachi' => 'Karachi',
    'Multan' => 'Multan',
    'Peshawar' => 'Peshawar',
);
$interests = array(
    'nature' => 'Nature',
    'history' => 'History',
    'food' => 'Food',
    'family' => 'Family',
    'adventure' => 'Adventure',
    'city sightseeing' => 'City sightseeing',
);
$requestedDestination = isset($_GET['destination']) && is_string($_GET['destination'])
    ? trim($_GET['destination'])
    : '';
$selectedRegion = isset($regions[$requestedDestination])
    ? $requestedDestination
    : 'Any destination';
?>
<section class="page-intro page-intro-plan">
  <h1>Plan a practical trip around your budget</h1>
  <p>Share your travel preferences to receive a Pakistan-focused destination suggestion, itinerary, and indicative PKR estimate.</p>
  <span class="hero-illustration" aria-hidden="true">✈️</span>
</section>

<section class="card">
  <h2 class="section-title"><span class="section-icon" aria-hidden="true">✦</span>Trip details</h2>
  <form method="post" action="results.php">
    <input type="hidden" name="csrf_token" value="<?php echo travel_html(travel_csrf_token()); ?>">
    <div class="form-grid">
      <div>
        <div class="field">
          <label for="region">Preferred destination or region</label>
          <select id="region" name="region" required>
            <?php foreach ($regions as $value => $label): ?>
              <option value="<?php echo travel_html($value); ?>"<?php echo $selectedRegion === $value ? ' selected' : ''; ?>><?php echo travel_html($label); ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="days">Trip duration (days)</label>
          <input id="days" name="days" type="number" min="1" max="14" value="3" required>
        </div>
        <div class="field">
          <label for="travelers">Number of travelers</label>
          <input id="travelers" name="travelers" type="number" min="1" max="20" value="2" required>
        </div>
        <div class="field">
          <label for="total_budget">Total budget (PKR)</label>
          <input id="total_budget" name="total_budget" type="number" min="500" max="10000000" step="500" value="50000" required>
        </div>
      </div>
      <div>
        <fieldset class="field-set">
          <legend class="field-label">Interests</legend>
          <div class="choice-grid">
            <?php foreach ($interests as $value => $label): ?>
              <label class="choice">
                <input type="checkbox" name="interests[]" value="<?php echo travel_html($value); ?>">
                <span><?php echo travel_html($label); ?></span>
              </label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <div class="field">
          <label for="travel_style">Travel style</label>
          <select id="travel_style" name="travel_style" required>
            <option value="budget">Budget-friendly</option>
            <option value="balanced" selected>Balanced</option>
            <option value="family-friendly">Family-friendly</option>
          </select>
        </div>
        <div class="field">
          <label for="transport">Transport preference</label>
          <select id="transport" name="transport" required>
            <option value="bus">Bus</option>
            <option value="train">Train</option>
            <option value="own car">Own car</option>
            <option value="undecided" selected>Undecided</option>
          </select>
        </div>
      </div>
    </div>
    <button class="btn" type="submit">Generate My Trip Plan</button>
  </form>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
