<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

require_student();

$userId = (int)$_SESSION['user_id'];
$page_title = "My Requests";
$pageInput = $_GET['page'] ?? '1';
$page = is_string($pageInput) && ctype_digit($pageInput) ? max(1, (int)$pageInput) : 1;
$pageSize = 10;

$countStmt = $pdo->prepare('SELECT COUNT(*) FROM document_requests WHERE user_id = ?');
$countStmt->execute([$userId]);
$totalRequests = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRequests / $pageSize));
$page = min($page, $totalPages);
$offset = ($page - 1) * $pageSize;

// Scope every row to the authenticated student; pagination keeps the list manageable.
$stmt = $pdo->prepare(
    "SELECT dr.request_id,
            dr.request_number,
            dt.document_name,
            dr.purpose,
            dr.request_date,
            dr.status,
            dr.release_date
     FROM document_requests dr
     JOIN document_types dt ON dr.document_type_id = dt.document_type_id
     WHERE dr.user_id = :user_id
     ORDER BY dr.created_at DESC, dr.request_id DESC
     LIMIT :page_size OFFSET :page_offset"
);
$stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
$stmt->bindValue(':page_size', $pageSize, PDO::PARAM_INT);
$stmt->bindValue(':page_offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once "../includes/header.php";
?>

<section class="card student-requests-card">
    <div class="request-list-heading">
        <div>
            <h3>My Document Requests</h3>
            <p>View each request and follow its current progress.</p>
        </div>
        <a href="request_document.php" class="btn btn-gold">+ New Request</a>
    </div>

    <div class="table-container">
        <table class="student-requests-table">
            <thead>
                <tr>
                    <th scope="col">Request Number</th>
                    <th scope="col">Document</th>
                    <th scope="col">Request Date</th>
                    <th scope="col">Status</th>
                    <th scope="col">Tracking</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($requests)): ?>
                    <tr><td colspan="5" class="empty-table">You have no document requests.</td></tr>
                <?php else: ?>
                    <?php foreach ($requests as $request): ?>
                        <?php
                        $statusClass = [
                            'Pending' => 'status-pending',
                            'Processing' => 'status-processing',
                            'Ready for Release' => 'status-ready',
                            'Released' => 'status-released'
                        ][$request['status'] ?? ''] ?? 'status-unknown';
                        $trackingUrl = 'request_tracking.php?id=' . (int)$request['request_id'];
                        $progressId = 'request-progress-' . (int)$request['request_id'];
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($request['request_number'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($request['document_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($request['request_date'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><span class="status <?= $statusClass ?>"><?= htmlspecialchars((string)$request['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><a class="btn btn-small" href="<?= htmlspecialchars($trackingUrl, ENT_QUOTES, 'UTF-8') ?>">Track</a></td>
                        </tr>
                        <tr class="request-progress-row">
                            <td colspan="5">
                                <details class="request-progress-details" id="<?= $progressId ?>">
                                    <summary>Progress for <?= htmlspecialchars($request['request_number'], ENT_QUOTES, 'UTF-8') ?></summary>
                                    <div class="request-progress-widget">
                                        <?php
                                        $requestStatus = (string)$request['status'];
                                        $requestNumber = (string)$request['request_number'];
                                        require __DIR__ . '/../includes/request_progress.php';
                                        ?>
                                    </div>
                                </details>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <?php
        $firstPage = max(1, $page - 2);
        $lastPage = min($totalPages, $page + 2);
        ?>
        <nav class="request-pagination" aria-label="Request list pages">
            <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>" class="request-page-link">Previous</a><?php endif; ?>
            <?php for ($pageNumber = $firstPage; $pageNumber <= $lastPage; $pageNumber++): ?>
                <a href="?page=<?= $pageNumber ?>" class="request-page-link <?= $pageNumber === $page ? 'is-current' : '' ?>" <?= $pageNumber === $page ? 'aria-current="page"' : '' ?>><?= $pageNumber ?></a>
            <?php endfor; ?>
            <?php if ($page < $totalPages): ?><a href="?page=<?= $page + 1 ?>" class="request-page-link">Next</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>

<script>
(() => {
    const storageKey = 'evsu-open-request-progress';
    try {
        const openIds = JSON.parse(sessionStorage.getItem(storageKey) || '[]');
        openIds.forEach((id) => {
            const details = document.getElementById(id);
            if (details) details.open = true;
        });
        sessionStorage.removeItem(storageKey);
    } catch (error) {
        // The tracker remains usable when browser storage is unavailable.
    }

    window.setTimeout(() => {
        try {
            const openIds = Array.from(document.querySelectorAll('.request-progress-details[open]'))
                .map((details) => details.id);
            sessionStorage.setItem(storageKey, JSON.stringify(openIds));
        } catch (error) {
            // Reloading still works without preserving expanded rows.
        }
        window.location.reload();
    }, 30000);
})();
</script>
<?php require_once "../includes/footer.php"; ?>
