<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

require_registrar();

$historyIdInput = $_GET['id'] ?? '';
$historyId = is_string($historyIdInput) && ctype_digit($historyIdInput) ? (int)$historyIdInput : 0;
$reportHistory = null;
$reportGeneratedAt = null;
$error = '';
$requests = [];

if ($historyId > 0) {
    $historyStmt = $pdo->prepare(
        'SELECT report_id, start_date, end_date, status_filter, record_count, generated_at
         FROM report_history WHERE report_id = ? LIMIT 1'
    );
    $historyStmt->execute([$historyId]);
    $reportHistory = $historyStmt->fetch() ?: null;
    if (!$reportHistory) {
        http_response_code(404);
        $error = 'This saved report could not be found in report history.';
    } else {
        $start_date = (string)$reportHistory['start_date'];
        $end_date = (string)$reportHistory['end_date'];
        $status_filter = (string)($reportHistory['status_filter'] ?? '');
        $reportGeneratedAt = (string)$reportHistory['generated_at'];
        $itemsStmt = $pdo->prepare(
            'SELECT request_number, student_id, student_name AS full_name,
                    document_name, request_date, status, release_date
             FROM report_history_items
             WHERE report_id = ?
             ORDER BY row_number ASC'
        );
        $itemsStmt->execute([$historyId]);
        $requests = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
    }
} else {
    $startInput = $_GET['start_date'] ?? '';
    $endInput = $_GET['end_date'] ?? '';
    $statusInput = $_GET['status'] ?? '';
    if (!is_string($startInput) || !is_string($endInput)) {
        header("Location: reports.php");
        exit;
    }

    $start_date = $startInput;
    $end_date = $endInput;
    $status_filter = is_string($statusInput) ? $statusInput : '';
    $allowed_statuses = ['Pending', 'Processing', 'Ready for Release', 'Released'];
    if (!in_array($status_filter, $allowed_statuses, true)) {
        $status_filter = '';
    }

    $validStartFormat = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $start_date) === 1;
    $validEndFormat = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $end_date) === 1;
    $date_start = $validStartFormat ? DateTime::createFromFormat('!Y-m-d', $start_date) : false;
    $date_end = $validEndFormat ? DateTime::createFromFormat('!Y-m-d', $end_date) : false;

    if (
        !$date_start || !$date_end ||
        $date_start->format('Y-m-d') !== $start_date ||
        $date_end->format('Y-m-d') !== $end_date ||
        $start_date > $end_date
    ) {
        $error = "Invalid report date range. Return to Reports and generate it again.";
    } else {
    $sql = "
        SELECT
            dr.request_number,
            u.student_id,
            u.full_name,
            dt.document_name,
            dr.request_date,
            dr.status,
            dr.release_date
        FROM document_requests dr
        JOIN users u ON dr.user_id = u.user_id
        JOIN document_types dt ON dr.document_type_id = dt.document_type_id
        WHERE dr.request_date BETWEEN ? AND ?
    ";
    $params = [$start_date, $end_date];

    if ($status_filter !== '') {
        $sql .= " AND dr.status = ?";
        $params[] = $status_filter;
    }

    $sql .= " ORDER BY dr.request_date DESC, dr.request_id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
        $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$page_title = "Report Preview";
require_once "../includes/header.php";
?>

<div class="report-actions no-print">
    <a href="reports.php" class="btn btn-gold">Back to Report History</a>
    <?php if ($error === ''): ?>
        <button type="button" class="btn" onclick="window.print()">Print Report</button>
    <?php endif; ?>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert">
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php else: ?>
    <div class="card report-area">
        <div class="report-heading">
            <img src="../assets/images/evsu-logo.png" alt="EVSU seal" class="report-logo">
            <h2>Eastern Visayas State University</h2>
            <h3>Student Document Request Report</h3>
            <p>
                Report period: <?= htmlspecialchars($start_date, ENT_QUOTES, 'UTF-8') ?>
                to <?= htmlspecialchars($end_date, ENT_QUOTES, 'UTF-8') ?>
            </p>
            <?php if ($status_filter !== ''): ?>
                <p>Request status: <?= htmlspecialchars($status_filter, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if ($reportGeneratedAt !== null): ?>
                <p>Saved on: <?= htmlspecialchars(date('F j, Y g:i A', strtotime($reportGeneratedAt)), ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
        </div>

        <p class="report-record-count">
            Records found: <strong><?= count($requests) ?></strong>
        </p>

        <div class="table-container">
            <table class="report-table">
                <caption>Student document request records</caption>
                <thead>
                    <tr>
                        <th scope="col">No.</th>
                        <th scope="col">Request Number</th>
                        <th scope="col">Student ID</th>
                        <th scope="col">Student Name</th>
                        <th scope="col">Document Requested</th>
                        <th scope="col">Date Submitted</th>
                        <th scope="col">Current Status</th>
                        <th scope="col">Date Released</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr>
                            <td colspan="8">No records found for this period.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($requests as $index => $request): ?>
                            <?php
                            $reportStatusClass = [
                                'Pending' => 'pending',
                                'Processing' => 'processing',
                                'Ready for Release' => 'ready',
                                'Released' => 'released'
                            ][$request['status'] ?? ''] ?? 'unknown';
                            ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= htmlspecialchars($request['request_number'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($request['student_id'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars(format_user_name((string)$request['full_name']), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($request['document_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($request['request_date'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><span class="report-status report-status-<?= $reportStatusClass ?>"><?= htmlspecialchars((string)($request['status'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td><?= htmlspecialchars($request['release_date'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once "../includes/footer.php"; ?>
