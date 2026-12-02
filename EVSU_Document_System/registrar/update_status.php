<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

require_registrar();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: requests.php", true, 303);
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    header("Location: requests.php?error=csrf", true, 303);
    exit;
}

$requestIdInput = post_string('request_id');
$requestId = ctype_digit($requestIdInput) ? (int)$requestIdInput : 0;
$status = post_string('status');
$expectedStatus = post_string('current_status');
$allowedStatuses = ['Pending', 'Processing', 'Ready for Release', 'Released'];

if (
    $requestId <= 0 ||
    !in_array($status, $allowedStatuses, true) ||
    !in_array($expectedStatus, $allowedStatuses, true)
) {
    header("Location: requests.php?error=invalid", true, 303);
    exit;
}

try {
    // Compare against the status the registrar loaded so stale forms cannot overwrite newer updates.
    $update = $pdo->prepare(
        "UPDATE document_requests
         SET status = ?,
             release_date = CASE
                 WHEN ? = 'Released' THEN COALESCE(release_date, CURDATE())
                 ELSE NULL
             END,
             processed_by = ?
         WHERE request_id = ? AND status = ?"
    );
    $update->execute([
        $status,
        $status,
        (int)$_SESSION['user_id'],
        $requestId,
        $expectedStatus
    ]);

    if ($update->rowCount() > 0) {
        header("Location: requests.php?updated=1", true, 303);
        exit;
    }

    $currentStmt = $pdo->prepare('SELECT status FROM document_requests WHERE request_id = ? LIMIT 1');
    $currentStmt->execute([$requestId]);
    $currentStatus = $currentStmt->fetchColumn();
    if ($currentStatus === false) {
        header("Location: requests.php?error=notfound", true, 303);
    } elseif ($currentStatus === $status) {
        // Treat a repeated identical update as successful and harmless.
        header("Location: requests.php?updated=1", true, 303);
    } else {
        header("Location: requests.php?error=conflict", true, 303);
    }
    exit;
} catch (PDOException $e) {
    error_log('Request status update failed: ' . $e->getMessage());
    header("Location: requests.php?error=updatefailed", true, 303);
    exit;
}
