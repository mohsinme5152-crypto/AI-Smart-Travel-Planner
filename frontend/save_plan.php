<?php
require_once __DIR__ . '/_auth.php';
travel_require_auth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}
travel_require_csrf();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api_client.php';

$title = isset($_POST['title']) ? trim((string) $_POST['title']) : '';
$inputs = isset($_POST['payload']) ? json_decode((string) $_POST['payload'], true) : null;
$result = isset($_POST['result']) ? json_decode((string) $_POST['result'], true) : null;
$errors = array();

if ($title === '' || strlen($title) > 160) {
    $errors[] = 'Enter a plan title between 1 and 160 characters.';
}
if (!is_array($inputs) || !is_array($result)) {
    $errors[] = 'Trip details were missing or invalid. Generate the trip again before saving.';
}
if (!$errors) {
    $budget = isset($result['budget']) && is_array($result['budget']) ? $result['budget'] : array();
    $destination = isset($result['destination']) ? $result['destination'] : null;
    if (!is_array($destination) || empty($destination['name'])) {
        $errors[] = 'The trip result does not contain a valid destination.';
    }
    if (!isset($budget['total'], $budget['breakdown']) || !is_array($budget['breakdown'])) {
        $errors[] = 'The trip result does not contain a valid budget breakdown.';
    }
}

if (!$errors) {
    $savePayload = array(
        'title' => $title,
        'inputs' => $inputs,
        'destination' => $destination,
        'days' => isset($inputs['days']) ? (int) $inputs['days'] : 0,
        'travelers' => isset($inputs['travelers']) ? (int) $inputs['travelers'] : 0,
        'total_budget' => isset($inputs['total_budget']) ? (int) $inputs['total_budget'] : 0,
        'estimated_total' => (int) $budget['total'],
        'itinerary' => isset($result['itinerary']) && is_array($result['itinerary']) ? $result['itinerary'] : array(),
        'budget' => $budget,
    );
    $response = api_post('/plans', $savePayload);
    if (is_array($response) && isset($response['status']) && $response['status'] === 'saved') {
        $planId = isset($response['id']) ? filter_var($response['id'], FILTER_VALIDATE_INT) : false;
        if ($planId !== false && $planId > 0) {
            try {
                travel_record_user_plan($planId);
                header('Location: my_plans.php?msg=saved');
                exit;
            } catch (PDOException $error) {
                error_log('Travel planner could not assign saved plan to account: ' . $error->getMessage());
                $cleanup = api_delete('/plans/' . (int) $planId);
                $cleanupSucceeded = is_array($cleanup) && (
                    (isset($cleanup['status']) && $cleanup['status'] === 'deleted')
                    || (isset($cleanup['status_code']) && (int) $cleanup['status_code'] === 404)
                );
                if ($cleanupSucceeded) {
                    $errors[] = 'Your account storage is temporarily unavailable. The unlinked plan was discarded; please try again later.';
                } else {
                    error_log('Travel planner could not remove a plan that failed account assignment.');
                    $errors[] = 'The plan was saved by the planner service, but could not be linked to your account. Contact the project administrator before retrying.';
                }
            }
        } else {
            $errors[] = 'The planner service saved the trip but returned an invalid plan ID.';
        }
    }
    if (!$errors) {
        $errors[] = is_array($response) && isset($response['error'])
            ? (string) $response['error']
            : 'The plan could not be saved. Please try again.';
    }
}

$activePage = 'plans';
$pageTitle = 'Save Plan | AI Smart Travel Planner';
require __DIR__ . '/_header.php';
?>
<section class="page-intro"><h1>Plan could not be saved</h1></section>
<?php foreach ($errors as $error): ?>
  <div class="notice notice-error"><?php echo travel_html($error); ?></div>
<?php endforeach; ?>
<a class="btn btn-outline" href="index.php">Back to trip planner</a>
<?php require __DIR__ . '/_footer.php'; ?>
