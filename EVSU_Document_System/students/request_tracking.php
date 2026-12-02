<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

require_student();

$page_title = 'Request Tracking';
$userId = (int)$_SESSION['user_id'];
$requestId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$request = null;

if ($requestId && $requestId > 0) {
    $stmt = $pdo->prepare(
        "SELECT dr.request_id, dr.request_number, dr.purpose, dr.request_date,
                dr.status, dr.release_date, dt.document_name
         FROM document_requests dr
         JOIN document_types dt ON dt.document_type_id = dr.document_type_id
         WHERE dr.request_id = ? AND dr.user_id = ?
         LIMIT 1"
    );
    $stmt->execute([(int)$requestId, $userId]);
    $request = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

if (!$request) {
    http_response_code(404);
}

require_once "../includes/header.php";
?>

<div class="request-tracking-page">
    <p class="profile-breadcrumb">
        <a href="my_requests.php">My Requests</a>
        <span aria-hidden="true">&gt;</span>
        <span aria-current="page">Request Tracking</span>
    </p>

    <?php if (!$request): ?>
        <section class="card">
            <h3>Request not found</h3>
            <p>This request could not be found in your account.</p>
            <a href="my_requests.php" class="btn btn-gold">Back to My Requests</a>
        </section>
    <?php else: ?>
        <?php
        $statusClass = [
            'Pending' => 'status-pending',
            'Processing' => 'status-processing',
            'Ready for Release' => 'status-ready',
            'Released' => 'status-released'
        ][$request['status'] ?? ''] ?? 'status-unknown';
        $requestStatus = (string)$request['status'];
        $requestNumber = (string)$request['request_number'];
        ?>
        <section class="card request-tracking-card">
            <div class="request-tracking-heading">
                <div>
                    <h3>Track Document Request</h3>
                    <p><?= htmlspecialchars($requestNumber, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <span class="status <?= $statusClass ?>"><?= htmlspecialchars($requestStatus, ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <dl class="request-tracking-details">
                <div>
                    <dt>Document</dt>
                    <dd><?= htmlspecialchars($request['document_name'], ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt>Date Submitted</dt>
                    <dd><?= htmlspecialchars($request['request_date'], ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt>Purpose</dt>
                    <dd><?= htmlspecialchars($request['purpose'], ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt>Release Date</dt>
                    <dd><?= htmlspecialchars($request['release_date'] ?? 'Not yet released', ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
            </dl>

            <h4 class="request-tracking-progress-title">Request Progress</h4>
            <?php require __DIR__ . '/../includes/request_progress.php'; ?>
            <p class="request-list-refresh-note">This page checks for status updates automatically every 30 seconds.</p>
            <a href="my_requests.php" class="btn btn-gold">Back to My Requests</a>
        </section>
        <script>window.setTimeout(() => window.location.reload(), 30000);</script>
    <?php endif; ?>
</div>

<?php require_once "../includes/footer.php"; ?>
