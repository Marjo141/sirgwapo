
<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

require_registrar();

$page_title = "Manage Requests";

$searchInput = $_GET['search'] ?? '';
$statusInput = $_GET['status'] ?? '';
$search = is_string($searchInput) ? trim($searchInput) : '';
$status_filter = is_string($statusInput) ? $statusInput : '';

$allowed_statuses = [
    'Pending',
    'Processing',
    'Ready for Release',
    'Released'
];

if (!in_array($status_filter, $allowed_statuses, true)) {
    $status_filter = '';
}

// Build query
$sql = "SELECT
            dr.request_id,
            dr.request_number,
            u.full_name,
            u.student_id,
            dt.document_name,
            dr.purpose,
            dr.request_date,
            dr.status,
            dr.release_date
        FROM document_requests dr
        JOIN users u
          ON dr.user_id = u.user_id
        JOIN document_types dt
          ON dr.document_type_id = dt.document_type_id
        WHERE 1 = 1";

$params = [];

if ($search !== '') {
    $sql .= " AND (
                dr.request_number LIKE ?
                OR u.full_name LIKE ?
                OR u.student_id LIKE ?
              )";

    $keyword = "%" . $search . "%";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

if (in_array($status_filter, $allowed_statuses, true)) {
    $sql .= " AND dr.status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY dr.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

require_once "../includes/header.php";
?>

<?php
$flashKey = $_GET['updated'] ?? ($_GET['error'] ?? '');
$flashKey = is_string($flashKey) ? $flashKey : '';
$messages = [
    'updated' => ['success', 'Request status updated.'],
    'invalid' => ['error', 'The request or status was invalid.'],
    'notfound' => ['error', 'That request could not be found.'],
    'updatefailed' => ['error', 'The status could not be saved. Please try again.'],
    'conflict' => ['error', 'Another registrar updated this request first. Review its latest status and try again.'],
    'csrf' => ['error', 'Your session expired. Refresh the page and try again.']
];
if (isset($messages[$flashKey])):
    [$flashType, $flashMessage] = $messages[$flashKey];
?>
<div class="alert alert-<?= $flashType ?>" role="status">
    <?= htmlspecialchars($flashMessage, ENT_QUOTES, 'UTF-8') ?>
</div>
<?php endif; ?>

<div class="card">

    <h3>Manage Document Requests</h3>

    <!-- Search and filter -->
    <form method="GET" class="search-form">

        <div class="form-group">
            <label for="search">Search Request</label>

            <input
                type="text"
                name="search"
                id="search"
                placeholder="Request number, student name, or ID"
                value="<?= htmlspecialchars($search) ?>"
            >
        </div>

        <div class="form-group">
            <label for="status">Filter Status</label>

            <select name="status" id="status">

                <option value="">All Statuses</option>

                <?php foreach ($allowed_statuses as $status): ?>

                    <option
                        value="<?= htmlspecialchars($status) ?>"
                        <?= $status_filter === $status ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($status) ?>
                    </option>

                <?php endforeach; ?>

            </select>
        </div>

        <button type="submit" class="btn">
            Search
        </button>

        <a href="requests.php" class="btn btn-gold">
            Clear
        </a>

    </form>

</div>

<div class="card">

    <h3>Request Records</h3>

    <div class="table-container">
        <table>

            <thead>
                <tr>
                    <th>Request Number</th>
                    <th>Student</th>
                    <th>Document</th>
                    <th>Purpose</th>
                    <th>Request Date</th>
                    <th>Status</th>
                    <th>Update Status</th>
                </tr>
            </thead>

            <tbody>

            <?php if (empty($requests)): ?>

                <tr>
                    <td colspan="7">No requests found.</td>
                </tr>

            <?php else: ?>

                <?php foreach ($requests as $request): ?>

                    <?php
                    $requestStatusClass = [
                        'Pending' => 'status-pending',
                        'Processing' => 'status-processing',
                        'Ready for Release' => 'status-ready',
                        'Released' => 'status-released'
                    ][$request['status']] ?? '';
                    ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars($request['request_number']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(format_user_name((string)$request['full_name']), ENT_QUOTES, 'UTF-8') ?>
                            <br>
                            <small>
                                <?= htmlspecialchars($request['student_id'] ?? '') ?>
                            </small>
                        </td>

                        <td>
                            <?= htmlspecialchars($request['document_name']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($request['purpose']) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($request['request_date']) ?>
                        </td>

                        <td>
                            <span class="status <?= $requestStatusClass ?>">
                                <?= htmlspecialchars($request['status'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>

                        <td>

                            <form method="POST" action="update_status.php">

                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                                <input
                                    type="hidden"
                                    name="request_id"
                                    value="<?= (int)$request['request_id'] ?>"
                                >

                                <input type="hidden" name="current_status" value="<?= htmlspecialchars($request['status'], ENT_QUOTES, 'UTF-8') ?>">

                                <select name="status" required>

                                    <?php foreach ($allowed_statuses as $status): ?>

                                        <option
                                            value="<?= htmlspecialchars($status) ?>"
                                            <?= $request['status'] === $status ? 'selected' : '' ?>
                                        >
                                            <?= htmlspecialchars($status) ?>
                                        </option>

                                    <?php endforeach; ?>

                                </select>

                                <button type="submit" class="btn btn-small">
                                    Update
                                </button>

                            </form>

                        </td>

                    </tr>

                <?php endforeach; ?>

            <?php endif; ?>

            </tbody>

        </table>
    </div>

</div>

<?php require_once "../includes/footer.php"; ?>
