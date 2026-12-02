
<?php
require_once "config/database.php";
require_once "includes/auth.php";

// Serialize first-registrar setup so two simultaneous setup requests cannot both pass the count check.
$setupLockName = 'evsu_document_system_registrar_setup';
$setupLockStmt = $pdo->query("SELECT GET_LOCK('evsu_document_system_registrar_setup', 10)");
if ((int)$setupLockStmt->fetchColumn() !== 1) {
    http_response_code(503);
    exit('Registrar setup is busy. Please try again shortly.');
}

$stmt = $pdo->query(
    "SELECT COUNT(*) FROM users WHERE role = 'registrar'"
);

$registrar_count = (int)$stmt->fetchColumn();

if ($registrar_count > 0) {
    $pdo->query("SELECT RELEASE_LOCK('evsu_document_system_registrar_setup')");
    die("Registrar account already exists. Setup is disabled.");
}

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $error = "Your session expired. Please try again.";

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $family_name = normalize_name_part(post_string('family_name'));
    $first_name = normalize_name_part(post_string('first_name'));
    $middle_name = normalize_name_part(post_string('middle_name'));
    $full_name = build_formatted_user_name($family_name, $first_name, $middle_name);
    $email = trim(post_string('email'));
    $password = post_string('password');
    $confirm_password = post_string('confirm_password');

    if (
        $family_name === '' ||
        $first_name === '' ||
        $email === '' ||
        $password === ''
    ) {
        $error = "Please complete all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } elseif (text_length($family_name) > 100 || text_length($first_name) > 100 || text_length($middle_name) > 100 || text_length($full_name) > 150 || text_length($email) > 150) {
        $error = "Please keep your name and email within the allowed lengths.";

    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match.";

    } elseif (text_length($password) < 8) {
        $error = "Password must be at least 8 characters.";

    } else {
        try {
            $check = $pdo->prepare(
                "SELECT user_id FROM users WHERE email = ?"
            );

            $check->execute([$email]);

            if ($check->fetch()) {
                $error = "Email address is already registered.";

            } else {
                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare(
                    "INSERT INTO users
                    (student_id, full_name, email, password, role)
                    VALUES (NULL, ?, ?, ?, 'registrar')"
                );

                $stmt->execute([
                    $full_name,
                    $email,
                    $hashed_password
                ]);

                $success = "Registrar account created successfully.";
            }

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = "That email address is already registered.";
            } else {
                error_log('Registrar setup failed: ' . $e->getMessage());
                $error = "Failed to create account.";
            }
        }
    }
}

$pdo->query("SELECT RELEASE_LOCK('evsu_document_system_registrar_setup')");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Registrar Account</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page">

<div class="auth-container">

    <div class="auth-brand">
        <img src="assets/images/evsu-logo.png" alt="Eastern Visayas State University seal">
        <span>EVSU</span>
    </div>
    <h2>Setup Registrar Account</h2>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
        </div>

        <a href="login.php" class="btn">
            Go to Login
        </a>

    <?php else: ?>

        <form method="POST">

            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">
                <label for="family_name">Family Name</label>
                <input type="text" name="family_name" id="family_name" maxlength="100" autocomplete="family-name" required>
            </div>

            <div class="form-group">
                <label for="first_name">First Name</label>
                <input type="text" name="first_name" id="first_name" maxlength="100" autocomplete="given-name" required>
            </div>

            <div class="form-group">
                <label for="middle_name">Middle Name (optional)</label>
                <input type="text" name="middle_name" id="middle_name" maxlength="100" autocomplete="additional-name">
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" name="email" id="email" maxlength="150" autocomplete="email" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" name="password" id="password" minlength="8" autocomplete="new-password" required>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" name="confirm_password" id="confirm_password" minlength="8" autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn">
                Create Registrar Account
            </button>

        </form>

    <?php endif; ?>

</div>

<script src="assets/js/script.js"></script>

</body>
</html>
