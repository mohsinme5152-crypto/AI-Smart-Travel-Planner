<?php
$activePage = 'destinations';
$pageTitle = 'Destinations | AI Smart Travel Planner';
$pageDescription = 'Explore curated Pakistan travel destinations, interests, suggested trip lengths, and indicative budget tiers.';
$pageCanonicalPath = 'destinations.php';
$destinations = array();
$errorMessage = '';
if (is_file(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}
if (is_file(__DIR__ . '/api_client.php')) {
    require_once __DIR__ . '/api_client.php';
}
if (function_exists('api_get')) {
    try {
        $response = api_get('/destinations');
        if (is_array($response) && isset($response['error'])) {
            $errorMessage = (string) $response['error'];
        } elseif (is_array($response)) {
            $destinations = isset($response['data']) && is_array($response['data']) ? $response['data'] : $response;
        } else {
            $errorMessage = 'The destinations API returned an invalid response.';
        }
    } catch (Throwable $error) {
        error_log('Travel destinations could not be loaded: ' . $error->getMessage());
        $errorMessage = 'Destinations are temporarily unavailable. Please try again later.';
    }
} else {
    $errorMessage = 'API client is unavailable. Restore frontend/api_client.php and frontend/config.php to load destinations.';
}
$landmarkPhotos = array(
    'murree' => array(
        'file' => 'murree.jpg',
        'landmark' => 'Holy Trinity Church & Murree Hills',
        'alt' => 'Holy Trinity Church framed by Murree hills at sunset',
        'credit' => 'Usamashahid433',
        'license' => 'CC BY-SA 4.0',
        'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        'source' => 'https://commons.wikimedia.org/wiki/File:Sunset_in_hills_-_Holy_Trinity_Church,_Murree.jpg',
    ),
    'naran' => array(
        'file' => 'naran.jpg',
        'landmark' => 'Lake Saiful Malook',
        'alt' => 'Snow-covered mountains reflected in Lake Saiful Malook',
        'credit' => 'Muzaffar Bukhari',
        'license' => 'FAL',
        'license_url' => 'https://artlibre.org/licence/lal/en/',
        'source' => 'https://commons.wikimedia.org/wiki/File:Lake_SaifulMalook.jpeg',
    ),
    'hunza' => array(
        'file' => 'hunza.jpg',
        'landmark' => 'Baltit Fort',
        'alt' => 'Historic Baltit Fort in Hunza beneath a blue sky',
        'credit' => 'MuhammadUsama25',
        'license' => 'CC BY-SA 4.0',
        'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        'source' => 'https://commons.wikimedia.org/wiki/File:Baltit_fort,_Hunza_Valley.jpg',
    ),
    'skardu' => array(
        'file' => 'skardu.jpg',
        'landmark' => 'Lower Kachura Lake (Shangrila)',
        'alt' => 'Shangrila resort beside Lower Kachura Lake in Skardu',
        'credit' => 'Hasanijaz',
        'license' => 'CC BY-SA 4.0',
        'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        'source' => 'https://commons.wikimedia.org/wiki/File:Shangrila,_Lower_Kachura_Lake.jpg',
    ),
    'swat' => array(
        'file' => 'swat.jpg',
        'landmark' => 'Malam Jabba',
        'alt' => 'Snow-covered slopes and mountain village at Malam Jabba',
        'credit' => 'Mehlab Jameel',
        'license' => 'CC BY-SA 4.0',
        'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        'source' => 'https://commons.wikimedia.org/wiki/File:Malam_Jaba,_Swat,_Pakistan.JPG',
    ),
    'lahore' => array(
        'file' => 'lahore.jpg',
        'landmark' => 'Badshahi Mosque',
        'alt' => 'Red sandstone Badshahi Mosque in Lahore',
        'credit' => 'Romero Maia',
        'license' => 'CC BY-SA 4.0',
        'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        'source' => 'https://commons.wikimedia.org/wiki/File:Badshahi_Mosque_front_picture.jpg',
    ),
    'islamabad' => array(
        'file' => 'islamabad.jpg',
        'landmark' => 'Faisal Mosque',
        'alt' => 'Faisal Mosque at dusk against the Margalla Hills',
        'credit' => 'Ali Mujtaba',
        'license' => 'CC BY-SA 4.0',
        'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
        'source' => 'https://commons.wikimedia.org/wiki/File:Ali_Mujtaba_WLM2017_FAISAL_MOSQUE_019.jpg',
    ),
    'karachi' => array(
        'file' => 'karachi.jpg',
        'landmark' => 'Mazar-e-Quaid',
        'alt' => 'White marble Mazar-e-Quaid mausoleum in Karachi',
        'credit' => 'A.Savin',
        'license' => 'FAL',
        'license_url' => 'https://artlibre.org/licence/lal/en/',
        'source' => 'https://commons.wikimedia.org/wiki/File:PK_Karachi_asv2020-02_img52_Mazar-e-Quaid.jpg',
    ),
    'multan' => array(
        'file' => 'multan.jpg',
        'landmark' => 'Tomb of Shah Rukn-e-Alam',
        'alt' => 'Historic blue-tiled Tomb of Shah Rukn-e-Alam in Multan',
        'credit' => 'ZainShahid117',
        'license' => 'CC BY-SA 3.0',
        'license_url' => 'https://creativecommons.org/licenses/by-sa/3.0/',
        'source' => 'https://commons.wikimedia.org/wiki/File:Tomb_of_Shah_Rukn-e-Alam_2014-07-31.jpg',
    ),
    'peshawar' => array(
        'file' => 'peshawar.jpg',
        'landmark' => 'Mahabat Khan Mosque',
        'alt' => 'White courtyard and minarets of Mahabat Khan Mosque in Peshawar',
        'credit' => 'US Embassy Pakistan',
        'license' => 'Public domain',
        'license_url' => 'https://commons.wikimedia.org/wiki/Commons:Licensing',
        'source' => 'https://commons.wikimedia.org/wiki/File:MKmosque.jpg',
    ),
);
$searchQuery = isset($_GET['q']) && is_string($_GET['q']) ? substr(trim($_GET['q']), 0, 100) : '';
$pageRobots = $searchQuery === '' ? 'index,follow' : 'noindex,follow';
if ($searchQuery !== '' && $destinations) {
    $destinations = array_values(array_filter($destinations, function ($destination) use ($searchQuery, $landmarkPhotos) {
        if (!is_array($destination)) {
            return false;
        }
        $name = isset($destination['name']) ? (string) $destination['name'] : '';
        $content = $name . ' ' .
            (isset($destination['province']) ? (string) $destination['province'] : '') . ' ' .
            (isset($destination['description']) ? (string) $destination['description'] : '') . ' ' .
            (isset($destination['interest_tags']) && is_array($destination['interest_tags']) ? implode(' ', $destination['interest_tags']) : '');
        foreach ($landmarkPhotos as $place => $photo) {
            if (stripos($name, $place) !== false) {
                $content .= ' ' . $photo['landmark'];
                break;
            }
        }
        return stripos($content, $searchQuery) !== false;
    }));
}
require __DIR__ . '/_header.php';
?>
<section class="page-intro page-intro-destinations">
  <h1>Explore destinations</h1>
  <p>Browse curated places and find a destination that fits your interests and travel plans.</p>
  <span class="hero-illustration" aria-hidden="true">✈️</span>
</section>

<form class="destination-search" method="get" action="destinations.php" role="search">
  <div class="destination-search-field">
    <span aria-hidden="true">⌕</span>
    <label class="visually-hidden" for="destination-search">Search destinations and landmarks</label>
    <input id="destination-search" name="q" type="search" value="<?php echo travel_html($searchQuery); ?>" placeholder="Search destinations...">
  </div>
  <button class="btn" type="submit">Search</button>
</form>
<?php if ($searchQuery !== '' && $errorMessage === ''): ?>
  <p class="destination-result-count"><?php echo count($destinations); ?> destination<?php echo count($destinations) === 1 ? '' : 's'; ?> found for “<?php echo travel_html($searchQuery); ?>”</p>
<?php endif; ?>

<?php if ($errorMessage !== ''): ?>
  <div class="notice notice-error"><?php echo travel_html($errorMessage); ?></div>
<?php elseif (!$destinations): ?>
  <div class="empty-state"><h2><?php echo $searchQuery === '' ? 'No destinations available' : 'No matching destinations'; ?></h2><p><?php echo $searchQuery === '' ? 'There are no destination records to display right now.' : 'Try a destination, province, interest, or famous landmark name.'; ?></p></div>
<?php else: ?>
  <div class="grid-2">
    <?php foreach ($destinations as $destination): ?>
      <?php if (!is_array($destination)) { continue; } ?>
      <?php
      $destinationName = isset($destination['name']) ? (string) $destination['name'] : 'Destination';
      $destinationProvince = isset($destination['province']) ? (string) $destination['province'] : 'Pakistan';
      $destinationMinDays = max(1, (int) (isset($destination['min_days']) ? $destination['min_days'] : 1));
      $destinationMaxDays = max($destinationMinDays, (int) (isset($destination['max_days']) ? $destination['max_days'] : $destinationMinDays));
      $baseCostPerDay = isset($destination['base_cost_per_day']) && is_numeric($destination['base_cost_per_day'])
          ? (int) $destination['base_cost_per_day']
          : 0;
      $destinationPlanUrl = ($isAuthenticated ? 'index.php?' : 'login.php?reason=planner&')
          . http_build_query(
              array('destination' => $destinationName),
              '',
              '&',
              PHP_QUERY_RFC3986
          );
      $destinationPhoto = null;
      $destinationScenes = array(
          'murree' => '🌲',
          'naran' => '🏞️',
          'kaghan' => '🏞️',
          'hunza' => '🏔️',
          'skardu' => '🏔️',
          'swat' => '🌿',
          'lahore' => '🕌',
          'islamabad' => '🏛️',
          'karachi' => '🌊',
          'multan' => '🌅',
          'peshawar' => '🏰',
      );
      $destinationScene = '🧭';
      foreach ($destinationScenes as $place => $scene) {
          if (stripos($destinationName, $place) !== false) {
              $destinationScene = $scene;
              break;
          }
      }
      foreach ($landmarkPhotos as $place => $photo) {
          if (stripos($destinationName, $place) !== false) {
              $destinationPhoto = $photo;
              break;
          }
      }
      $destinationMapUrl = 'https://www.google.com/maps/search/?' . http_build_query(array(
          'api' => 1,
          'query' => $destinationName . ', ' . $destinationProvince . ', Pakistan',
      ), '', '&', PHP_QUERY_RFC3986);
      ?>
      <article class="card destination-card">
        <?php if ($destinationPhoto !== null): ?>
          <figure class="destination-photo">
            <img src="assets/destinations/<?php echo travel_html($destinationPhoto['file']); ?>" alt="<?php echo travel_html($destinationPhoto['alt']); ?>" loading="lazy" decoding="async">
            <figcaption class="destination-landmark-label"><?php echo travel_html($destinationPhoto['landmark']); ?></figcaption>
          </figure>
        <?php else: ?>
          <div class="destination-art" aria-hidden="true"><span><?php echo travel_html($destinationScene); ?></span></div>
        <?php endif; ?>
        <div class="destination-content">
          <span class="destination-kicker">Explore Pakistan</span>
          <h2><?php echo travel_html($destinationName); ?></h2>
          <p class="destination-location"><?php echo travel_html($destinationProvince); ?></p>
          <p class="destination-description"><?php echo travel_html(isset($destination['description']) ? $destination['description'] : ''); ?></p>
          <?php if ($destinationPhoto !== null): ?>
            <p class="destination-photo-credit"><a href="<?php echo travel_html($destinationPhoto['source']); ?>" target="_blank" rel="noopener noreferrer">Photo: <?php echo travel_html($destinationPhoto['credit']); ?></a> · <a href="<?php echo travel_html($destinationPhoto['license_url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo travel_html($destinationPhoto['license']); ?></a></p>
          <?php endif; ?>
          <p>
            <span class="badge"><?php echo $destinationMinDays; ?>–<?php echo $destinationMaxDays; ?> days</span>
            <span class="badge"><?php echo travel_html(isset($destination['budget_tier']) ? ucfirst($destination['budget_tier']) : 'Budget info unavailable'); ?></span>
          </p>
          <?php if ($baseCostPerDay > 0): ?>
            <p class="destination-estimate">Base estimate: Rs. <?php echo number_format($baseCostPerDay * $destinationMinDays); ?>–<?php echo number_format($baseCostPerDay * $destinationMaxDays); ?> per person for <?php echo $destinationMinDays; ?>–<?php echo $destinationMaxDays; ?> days; excludes intercity transport.</p>
          <?php endif; ?>
          <?php if (!empty($destination['interest_tags']) && is_array($destination['interest_tags'])): ?>
            <div class="tag-list" aria-label="Interests">
              <?php foreach ($destination['interest_tags'] as $tag): ?><span class="tag"><?php echo travel_html($tag); ?></span><?php endforeach; ?>
            </div>
          <?php endif; ?>
          <div class="destination-actions">
            <a class="btn" href="<?php echo travel_html($destinationPlanUrl); ?>">Plan this trip</a>
            <a class="btn btn-outline destination-map-link" href="<?php echo travel_html($destinationMapUrl); ?>" target="_blank" rel="noopener noreferrer">View on Google Maps</a>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/_footer.php'; ?>
