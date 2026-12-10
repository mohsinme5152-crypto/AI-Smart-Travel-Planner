<?php
$activePage = 'about';
$pageTitle = 'About | AI Smart Travel Planner';
$pageDescription = 'Learn about the student-built, Pakistan-focused AI Smart Travel Planner prototype and its rule-based recommendations, itinerary, and indicative estimates.';
$pageCanonicalPath = 'about.php';
$pageRobots = 'index,follow';
$pageSchema = array(
    '@context' => 'https://schema.org',
    '@type' => 'SoftwareApplication',
    'name' => 'AI Smart Travel Planner',
    'applicationCategory' => 'TravelApplication',
    'operatingSystem' => 'Web',
    'description' => $pageDescription,
);
require __DIR__ . '/_header.php';
?>
<section class="page-intro page-intro-about">
  <h1>About this project</h1>
  <p>A student-built travel planning prototype focused on practical, budget-aware trip ideas.</p>
  <span class="hero-illustration" aria-hidden="true">🧭</span>
</section>

<section class="card about-card about-project">
  <h2>About the project</h2>
  <p>AI Smart Travel Planner is a university Agile MVP demonstrating how specialized planning components can work together to recommend destinations, estimate costs, and create day-wise itineraries.</p>
  <p>The prototype focuses on Pakistan destinations and indicative PKR costs. It is a planning aid, not a travel provider or booking service.</p>
</section>

<section class="card about-card about-disclaimer">
  <h2>Important disclaimer</h2>
  <ul class="check-list">
    <li>No ticket or accommodation booking is provided.</li>
    <li>No payments are accepted.</li>
    <li>No live prices or inventory are provided.</li>
    <li>All cost estimates are indicative and may be outdated.</li>
    <li>Verify current fares, accommodation, weather, and local advisories before travel.</li>
  </ul>
</section>

<section class="card about-card about-team">
  <h2>Project team</h2>
  <ul class="team-list">
    <li>Ubaid Bashir</li>
    <li>M. Mohsin</li>
    <li>Ali Hassan</li>
  </ul>
</section>
<?php require __DIR__ . '/_footer.php'; ?>
