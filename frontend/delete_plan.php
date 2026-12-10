<?php
require_once __DIR__ . '/_auth.php';
travel_require_auth();
travel_require_csrf();

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/api_client.php';

$planId = isset($_POST['id']) ? filter_var($_POST['id'], FILTER_VALIDATE_INT) : false;
if ($planId === false || $planId < 1) {
    header('Location: my_plans.php?msg=error');
    exit;
}
try {
    if (!travel_user_owns_plan($planId)) {
        header('Location: my_plans.php?msg=error');
        exit;
    }
} catch (PDOException $error) {
    error_log('Travel planner could not verify plan ownership: ' . $error->getMessage());
    header('Location: my_plans.php?msg=error');
    exit;
}

$response = api_delete('/plans/' . (int) $planId);
if (is_array($response) && isset($response['status']) && $response['status'] === 'deleted') {
    try {
        travel_remove_user_plan($planId);
    } catch (PDOException $error) {
        error_log('Travel planner could not remove plan ownership record: ' . $error->getMessage());
        header('Location: my_plans.php?msg=error');
        exit;
    }
    header('Location: my_plans.php?msg=deleted');
    exit;
}
header('Location: my_plans.php?msg=error');
exit;
