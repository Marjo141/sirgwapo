<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_student();

$userId = (int)$_SESSION['user_id'];
$fullName = format_user_name((string)($_SESSION['full_name'] ?? 'Student'));
$page_title = 'Student Dashboard';

$countSql = "
    SELECT
        COUNT(*) AS total,
        SUM(status = 'Pending') AS pending,
        SUM(status = 'Processing') AS processing,
        SUM(status = 'Ready for Release') AS ready,
        SUM(status = 'Released') AS released
    FROM document_requests
    WHERE user_id = ?
";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute([$userId]);
$counts = $countStmt->fetch(PDO::FETCH_ASSOC) ?: [];

$total = (int)($counts['total'] ?? 0);
$pending = (int)($counts['pending'] ?? 0);
$processing = (int)($counts['processing'] ?? 0);
$ready = (int)($counts['ready'] ?? 0);
$released = (int)($counts['released'] ?? 0);

$recentSql = "
    SELECT dr.request_number, dr.request_date, dr.status, dt.document_name
    FROM document_requests dr
    JOIN document_types dt ON dr.document_type_id = dt.document_type_id
    WHERE dr.user_id = ?
    ORDER BY dr.created_at DESC
    LIMIT 5
";
$recentStmt = $pdo->prepare($recentSql);
$recentStmt->execute([$userId]);
$recentRequests = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/../includes/header.php';
?>

<div class="dashboard-page">
    <section class="dashboard-welcome">
        <div class="welcome-content">
            <span class="welcome-label">STUDENT DASHBOARD</span>
            <h1>Welcome back, <?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>.</h1>
            <p>Review your document requests and their current status.</p>
        </div>
    </section>

    <section class="dashboard-cards" aria-label="Request totals">
        <div class="dashboard-card dashboard-card-total">
            <div class="dashboard-card-heading">
                <h4>Total Requests</h4>
                <svg class="dashboard-card-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 3h9l4 4v14H8z"></path><path d="M17 3v5h4M5 7H3v14h13"></path><path d="M11 12h6M11 16h6"></path></svg>
            </div>
            <h2><?= $total ?></h2>
        </div>
        <div class="dashboard-card dashboard-card-pending">
            <div class="dashboard-card-heading">
                <h4>Pending</h4>
                <svg class="dashboard-card-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>
            </div>
            <h2><?= $pending ?></h2>
        </div>
        <div class="dashboard-card dashboard-card-processing">
            <div class="dashboard-card-heading">
                <h4>Processing</h4>
                <svg class="dashboard-card-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M12 3v3M12 18v3M4.2 4.2l2.1 2.1m11.4 11.4 2.1 2.1M3 12h3m12 0h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"></path><circle cx="12" cy="12" r="5"></circle></svg>
            </div>
            <h2><?= $processing ?></h2>
        </div>
        <div class="dashboard-card dashboard-card-ready">
            <div class="dashboard-card-heading">
                <h4>Ready for Release</h4>
                <svg class="dashboard-card-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"></circle><path d="m8 12 2.5 2.5L16.5 9"></path></svg>
            </div>
            <h2><?= $ready ?></h2>
        </div>
        <div class="dashboard-card dashboard-card-released">
            <div class="dashboard-card-heading">
                <h4>Released</h4>
                <svg class="dashboard-card-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M5 3h10l4 4v14H5z"></path><path d="M15 3v5h4m-10 6 2.5 2.5L16 10"></path></svg>
            </div>
            <h2><?= $released ?></h2>
        </div>
    </section>

    <section class="dashboard-main-grid">
        <div class="dashboard-panel">
            <div class="panel-header">
                <h3>Recent Requests</h3>
                <a href="my_requests.php" class="panel-link">View all requests</a>
            </div>
            <div class="table-responsive">
                <table class="dashboard-table">
                    <thead>
                        <tr><th scope="col">Request Number</th><th scope="col">Document</th><th scope="col">Date Submitted</th><th scope="col">Status</th></tr>
                    </thead>
                    <tbody>
                    <?php if (empty($recentRequests)): ?>
                        <tr><td colspan="4" class="empty-table">You have no document requests yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentRequests as $request): ?>
                            <?php
                            $statusClass = [
                                'Pending' => 'status-pending',
                                'Processing' => 'status-processing',
                                'Ready for Release' => 'status-ready',
                                'Released' => 'status-released'
                            ][$request['status'] ?? ''] ?? 'status-unknown';
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($request['request_number'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($request['document_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($request['request_date'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="status <?= $statusClass ?>"><?= htmlspecialchars((string)($request['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="dashboard-panel">
            <div class="panel-header"><h3>Quick Actions</h3></div>
            <div class="quick-action-content">
                <a href="request_document.php" class="quick-action-button">
                    <span><strong>Request a Document</strong><small>Submit a new request to the Registrar.</small></span>
                    <span class="quick-arrow" aria-hidden="true">&rarr;</span>
                </a>
                <a href="my_requests.php" class="quick-secondary-action">Track my requests</a>
            </div>
        </div>
    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
