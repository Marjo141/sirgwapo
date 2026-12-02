<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

require_registrar();

$page_title = "Release Reports";
$allowedStatuses = ['Pending', 'Processing', 'Ready for Release', 'Released'];
$error = '';
$reportGenerated = ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['generate']));
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$statusFilter = $_GET['status'] ?? '';
$startDate = is_string($startDate) ? trim($startDate) : '';
$endDate = is_string($endDate) ? trim($endDate) : '';
$statusFilter = is_string($statusFilter) ? $statusFilter : '';
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

if ($reportGenerated) {
    $validStart = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $startDate) === 1;
    $validEnd = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $endDate) === 1;
    $dateStart = $validStart ? DateTime::createFromFormat('!Y-m-d', $startDate) : false;
    $dateEnd = $validEnd ? DateTime::createFromFormat('!Y-m-d', $endDate) : false;

    if (
        !$dateStart || !$dateEnd ||
        $dateStart->format('Y-m-d') !== $startDate ||
        $dateEnd->format('Y-m-d') !== $endDate ||
        $startDate > $endDate
    ) {
        $error = 'Please select a valid report date range.';
    } else {
        try {
            $sql = "SELECT dr.request_number, u.student_id, u.full_name AS student_name,
                           dt.document_name, dr.request_date, dr.status, dr.release_date
                    FROM document_requests dr
                    JOIN users u ON dr.user_id = u.user_id
                    JOIN document_types dt ON dr.document_type_id = dt.document_type_id
                    WHERE dr.request_date BETWEEN ? AND ?";
            $params = [$startDate, $endDate];
            if ($statusFilter !== '') {
                $sql .= " AND dr.status = ?";
                $params[] = $statusFilter;
            }
            $sql .= " ORDER BY dr.request_date DESC, dr.request_id DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $reportRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $pdo->beginTransaction();
            $insertReport = $pdo->prepare(
                'INSERT INTO report_history
                    (generated_by, generated_by_name, start_date, end_date, status_filter, record_count)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $insertReport->execute([
                (int)$_SESSION['user_id'],
                (string)($_SESSION['full_name'] ?? 'Registrar'),
                $startDate,
                $endDate,
                $statusFilter !== '' ? $statusFilter : null,
                count($reportRows)
            ]);
            $reportId = (int)$pdo->lastInsertId();

            if ($reportRows !== []) {
                $insertItem = $pdo->prepare(
                    'INSERT INTO report_history_items
                        (report_id, row_number, request_number, student_id, student_name,
                         document_name, request_date, status, release_date)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                foreach ($reportRows as $index => $row) {
                    $insertItem->execute([
                        $reportId,
                        $index + 1,
                        $row['request_number'],
                        $row['student_id'],
                        $row['student_name'],
                        $row['document_name'],
                        $row['request_date'],
                        $row['status'],
                        $row['release_date']
                    ]);
                }
            }

            $pdo->commit();
            header('Location: reports.php?generated=' . $reportId);
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Report history save failed: ' . $e->getMessage());
            $error = 'The report could not be saved to history. Please try again.';
        }
    }
}

$generatedIdInput = $_GET['generated'] ?? '';
$generatedId = is_string($generatedIdInput) && ctype_digit($generatedIdInput)
    ? (int)$generatedIdInput
    : 0;
$generatedReport = null;
if ($generatedId > 0) {
    $generatedStmt = $pdo->prepare(
        'SELECT report_id, start_date, end_date, status_filter, record_count
         FROM report_history WHERE report_id = ? LIMIT 1'
    );
    $generatedStmt->execute([$generatedId]);
    $generatedReport = $generatedStmt->fetch() ?: null;
    if ($generatedReport) {
        $startDate = (string)$generatedReport['start_date'];
        $endDate = (string)$generatedReport['end_date'];
        $statusFilter = (string)($generatedReport['status_filter'] ?? '');
    }
}

$historyPageInput = $_GET['history_page'] ?? '1';
$historyPage = is_string($historyPageInput) && ctype_digit($historyPageInput)
    ? max(1, (int)$historyPageInput)
    : 1;
$historyPageSize = 15;
$historyCount = (int)$pdo->query('SELECT COUNT(*) FROM report_history')->fetchColumn();
$historyPageCount = max(1, (int)ceil($historyCount / $historyPageSize));
$historyPage = min($historyPage, $historyPageCount);
$historyOffset = ($historyPage - 1) * $historyPageSize;
$historyStmt = $pdo->query(
    'SELECT report_id, generated_by_name, start_date, end_date, status_filter,
            record_count, generated_at
     FROM report_history
     ORDER BY generated_at DESC, report_id DESC
     LIMIT ' . $historyPageSize . ' OFFSET ' . $historyOffset
);
$reportHistory = $historyStmt->fetchAll(PDO::FETCH_ASSOC);

require_once "../includes/header.php";
?>

<section class="card no-print report-filter">
    <h3>Generate Request Report</h3>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="GET">
        <div class="search-form">
            <div class="form-group">
                <label for="start_date">Start Date</label>
                <input type="date" name="start_date" id="start_date" value="<?= htmlspecialchars($startDate, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="form-group">
                <label for="end_date">End Date</label>
                <input type="date" name="end_date" id="end_date" value="<?= htmlspecialchars($endDate, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select name="status" id="status">
                    <option value="">All Statuses</option>
                    <?php foreach ($allowedStatuses as $status): ?>
                        <option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= $statusFilter === $status ? 'selected' : '' ?>><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" name="generate" value="1" class="btn">Generate</button>
        </div>
    </form>
</section>

<?php if ($generatedReport): ?>
    <section class="card report-ready no-print">
        <div class="report-ready-details">
            <h3>Report saved</h3>
            <p>
                <?= htmlspecialchars($generatedReport['start_date'], ENT_QUOTES, 'UTF-8') ?> to
                <?= htmlspecialchars($generatedReport['end_date'], ENT_QUOTES, 'UTF-8') ?>
                <?php if (!empty($generatedReport['status_filter'])): ?>
                    <span class="report-ready-status"><?= htmlspecialchars($generatedReport['status_filter'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </p>
            <span class="report-ready-count"><?= (int)$generatedReport['record_count'] ?> <?= (int)$generatedReport['record_count'] === 1 ? 'record' : 'records' ?> saved</span>
        </div>
        <a class="btn" href="report_view.php?id=<?= (int)$generatedReport['report_id'] ?>">View Report</a>
    </section>
<?php elseif ($generatedId > 0): ?>
    <div class="alert alert-error no-print" role="alert">That saved report was not found in history.</div>
<?php endif; ?>

<section class="card report-history no-print">
    <div class="panel-header">
        <div>
            <h3>Report History</h3>
            <p class="report-history-description">Saved report snapshots remain available to view and print.</p>
        </div>
        <span class="report-history-total"><?= $historyCount ?> <?= $historyCount === 1 ? 'report' : 'reports' ?></span>
    </div>

    <?php if ($reportHistory === []): ?>
        <p class="empty-table">No reports have been generated yet.</p>
    <?php else: ?>
        <div class="table-container">
            <table class="report-history-table">
                <thead>
                    <tr>
                        <th scope="col">Generated</th>
                        <th scope="col">Report Period</th>
                        <th scope="col">Status Filter</th>
                        <th scope="col">Records</th>
                        <th scope="col">Generated By</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reportHistory as $history): ?>
                        <tr>
                            <td><?= htmlspecialchars(date('M j, Y g:i A', strtotime($history['generated_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($history['start_date'], ENT_QUOTES, 'UTF-8') ?> to <?= htmlspecialchars($history['end_date'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($history['status_filter'] ?: 'All statuses', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int)$history['record_count'] ?></td>
                            <td><?= htmlspecialchars(format_user_name((string)$history['generated_by_name']), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><a class="btn btn-small" href="report_view.php?id=<?= (int)$history['report_id'] ?>">View / Print</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($historyPageCount > 1): ?>
            <nav class="report-history-pagination" aria-label="Report history pages">
                <?php if ($historyPage > 1): ?><a class="btn btn-small btn-gold" href="?history_page=<?= $historyPage - 1 ?>">Previous</a><?php endif; ?>
                <span>Page <?= $historyPage ?> of <?= $historyPageCount ?></span>
                <?php if ($historyPage < $historyPageCount): ?><a class="btn btn-small btn-gold" href="?history_page=<?= $historyPage + 1 ?>">Next</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require_once "../includes/footer.php"; ?>
