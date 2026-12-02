
<?php
require_once "config/database.php";
require_once "includes/auth.php";

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $error = "Your session expired. Please try again.";

} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {

    $studentId = trim(post_string('student_id'));
    $familyName = normalize_name_part(post_string('family_name'));
    $firstName = normalize_name_part(post_string('first_name'));
    $middleName = normalize_name_part(post_string('middle_name'));
    $fullName = build_formatted_user_name($familyName, $firstName, $middleName);
    $email = trim(post_string('email'));
    $password = post_string('password');
    $confirmPassword = post_string('confirm_password');

    if (
        $studentId === "" ||
        $familyName === "" ||
        $firstName === "" ||
        $email === "" ||
        $password === "" ||
        $confirmPassword === ""
    ) {
        $error = "Please complete all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } elseif (text_length($password) < 8) {
        $error = "Password must be at least 8 characters.";

    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match.";

    } elseif (text_length($studentId) > 30 || text_length($familyName) > 100 || text_length($firstName) > 100 || text_length($middleName) > 100 || text_length($fullName) > 150 || text_length($email) > 150) {
        $error = "Please keep the Student ID, name, and email within the allowed lengths.";

    } else {
        try {
            $check = $pdo->prepare(
                "SELECT user_id FROM users
                 WHERE student_id = ? OR email = ?"
            );
            $check->execute([$studentId, $email]);

            if ($check->fetch()) {
                $error = "Student ID or email is already registered.";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    "INSERT INTO users
                    (student_id, full_name, email, password, role)
                    VALUES (?, ?, ?, ?, 'student')"
                );
                $stmt->execute([$studentId, $fullName, $email, $hashedPassword]);
                header("Location: login.php?registered=1");
                exit;
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $error = "Student ID or email is already registered.";
            } else {
                error_log('Student registration failed: ' . $e->getMessage());
                $error = "Unable to create the account right now. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student Registration | EVSU</title>
<link rel="stylesheet" href="assets/css/style.css?v=2">

</head>

<body class="auth-page register-page">

<div class="auth-container register-box">

    <div class="auth-brand">
        <img src="assets/images/evsu-logo.png" alt="Eastern Visayas State University seal">
        <span>EVSU</span>
    </div>
    <h2>Student Registration</h2>

    <p class="subtitle">
        Create your EVSU document request account.
    </p>

    <form method="POST" class="registration-form">

        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group">
            <label for="student_id">Student ID</label>
            <input type="text" name="student_id" id="student_id" maxlength="30" autocomplete="username" placeholder="ex. 2024-30407" required>
        </div>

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
            <label for="password">Password (at least 8 characters)</label>
            <input type="password" name="password" id="password" minlength="8" autocomplete="new-password" required>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <input type="password" name="confirm_password" id="confirm_password" minlength="8" autocomplete="new-password" required>
        </div>

        <button type="submit">Create Account</button>

    </form>

    <?php if ($error !== ""): ?>
        <div class="alert alert-error" role="alert">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="login-link">
        Already have an account?
        <a href="login.php">Login</a>
    </div>

</div>

<script src="assets/js/script.js"></script>

</body>
</html>
