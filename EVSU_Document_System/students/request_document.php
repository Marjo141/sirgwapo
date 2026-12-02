<?php
require_once "../config/database.php";
require_once "../includes/auth.php";

require_student();

$userId = (int)$_SESSION['user_id'];
$page_title = "Request Document";
$error = '';
$success = (string)($_SESSION['request_flash'] ?? '');
unset($_SESSION['request_flash']);
$selectedDocumentType = '';
$purpose = '';

if (empty($_SESSION['request_submission_token'])) {
    $_SESSION['request_submission_token'] = bin2hex(random_bytes(32));
}

try {
    $documentStmt = $pdo->query(
        "SELECT document_type_id, document_name
         FROM document_types
         WHERE is_active = 1
         ORDER BY document_name"
    );
    $documentTypes = $documentStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Document type list failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to load document types right now. Please try again later.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedDocumentType = post_string('document_type_id');
    $purpose = trim(post_string('purpose'));
    $submissionToken = post_string('submission_token');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please refresh the page and try again.';
    } elseif (!preg_match('/^[a-f0-9]{64}$/D', $submissionToken)) {
        $error = 'This request form is invalid. Please refresh the page and try again.';
    } else {
        try {
            // If the browser retried a completed submission, return the original request.
            $existingStmt = $pdo->prepare(
                'SELECT request_number FROM document_requests
                 WHERE submission_token = ? AND user_id = ? LIMIT 1'
            );
            $existingStmt->execute([$submissionToken, $userId]);
            $existingRequestNumber = $existingStmt->fetchColumn();

            if (is_string($existingRequestNumber)) {
                $_SESSION['request_flash'] = 'Request submitted successfully. Your request number is ' . $existingRequestNumber . '.';
                header('Location: request_document.php', true, 303);
                exit;
            }

            $activeToken = $_SESSION['request_submission_token'] ?? '';
            if (!is_string($activeToken) || !hash_equals($activeToken, $submissionToken)) {
                $error = 'This request form has already been used or expired. Refresh the page before submitting again.';
            } else {
                $documentTypeId = ctype_digit($selectedDocumentType) ? (int)$selectedDocumentType : 0;
                if ($documentTypeId <= 0 || $purpose === '') {
                    $error = 'Please complete all required fields.';
                } elseif (text_length($purpose) > 2000) {
                    $error = 'Please keep the purpose within 2,000 characters.';
                } else {
                    $pdo->beginTransaction();

                    // Lock and recheck the type so it cannot be deactivated between validation and insert.
                    $typeCheck = $pdo->prepare(
                        'SELECT document_type_id FROM document_types
                         WHERE document_type_id = ? AND is_active = 1 FOR UPDATE'
                    );
                    $typeCheck->execute([$documentTypeId]);
                    if (!$typeCheck->fetchColumn()) {
                        $pdo->rollBack();
                        $error = 'That document type is no longer available. Please choose another.';
                    } else {
                        // Unique random placeholder avoids collisions before the auto-increment ID is known.
                        $temporaryNumber = 'TMP-' . bin2hex(random_bytes(12));
                        $insert = $pdo->prepare(
                            "INSERT INTO document_requests
                                (request_number, submission_token, user_id, document_type_id,
                                 purpose, request_date, status)
                             VALUES (?, ?, ?, ?, ?, CURDATE(), 'Pending')"
                        );
                        $insert->execute([
                            $temporaryNumber,
                            $submissionToken,
                            $userId,
                            $documentTypeId,
                            $purpose
                        ]);

                        $requestId = (int)$pdo->lastInsertId();
                        $requestNumber = 'REQ-' . date('Y') . '-' . str_pad((string)$requestId, 6, '0', STR_PAD_LEFT);
                        $update = $pdo->prepare(
                            'UPDATE document_requests
                             SET request_number = ?
                             WHERE request_id = ? AND user_id = ?'
                        );
                        $update->execute([$requestNumber, $requestId, $userId]);
                        if ($update->rowCount() !== 1) {
                            throw new RuntimeException('The newly created request could not be finalized.');
                        }

                        $pdo->commit();
                        $_SESSION['request_submission_token'] = bin2hex(random_bytes(32));
                        $_SESSION['request_flash'] = 'Request submitted successfully. Your request number is ' . $requestNumber . '.';
                        header('Location: request_document.php', true, 303);
                        exit;
                    }
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            // A concurrent retry may have won the unique-token insert. Reuse its result.
            if ($e->getCode() === '23000') {
                $existingStmt = $pdo->prepare(
                    'SELECT request_number FROM document_requests
                     WHERE submission_token = ? AND user_id = ? LIMIT 1'
                );
                $existingStmt->execute([$submissionToken, $userId]);
                $existingRequestNumber = $existingStmt->fetchColumn();
                if (is_string($existingRequestNumber)) {
                    $_SESSION['request_submission_token'] = bin2hex(random_bytes(32));
                    $_SESSION['request_flash'] = 'Request submitted successfully. Your request number is ' . $existingRequestNumber . '.';
                    header('Location: request_document.php', true, 303);
                    exit;
                }
            }

            error_log('Document request submission failed: ' . $e->getMessage());
            $error = 'Your request could not be processed. Please try again.';
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Document request finalization failed: ' . $e->getMessage());
            $error = 'Your request could not be processed. Please try again.';
        }
    }
}

require_once "../includes/header.php";
?>

<div class="card request-form-card">
    <h3>Submit Document Request</h3>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success" role="status"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="POST" id="document-request-form" class="document-request-form" onsubmit="const button = this.querySelector('button[type=submit]'); if (button) button.disabled = true;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="submission_token" value="<?= htmlspecialchars((string)$_SESSION['request_submission_token'], ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group">
            <label for="document_type_id">Document Type</label>
            <select name="document_type_id" id="document_type_id" required>
                <option value="">-- Select Document --</option>
                <?php foreach ($documentTypes as $document): ?>
                    <option value="<?= (int)$document['document_type_id'] ?>" <?= $selectedDocumentType === (string)$document['document_type_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($document['document_name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="purpose">Purpose of Request</label>
            <textarea name="purpose" id="purpose" maxlength="2000" placeholder="Enter the purpose of your request..." required><?= htmlspecialchars($purpose, ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <button type="submit" class="btn">Submit Request</button>
        <a href="my_requests.php" class="btn btn-gold">View My Requests</a>
    </form>
</div>

<?php require_once "../includes/footer.php"; ?>
