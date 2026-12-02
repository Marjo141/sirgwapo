
<?php
require_once "config/database.php";
require_once "includes/auth.php";

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = "";
$registered = isset($_GET['registered']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token($_POST['csrf_token'] ?? null)) {
    $error = "Your session expired. Please try again.";

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim(post_string('email'));
    $password = post_string('password');

    if ($email === '' || $password === '') {
        $error = "Please enter your email and password.";

    } else {
        $stmt = $pdo->prepare(
            "SELECT user_id, full_name, email, password, role
             FROM users
             WHERE email = ?
             LIMIT 1"
        );

        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {

            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];

            header("Location: index.php");
            exit;

        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EVSU Document System - Login</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="auth-page login-page">

<main class="login-layout">
    <section class="login-visual" aria-label="Eastern Visayas State University campus">
        <img class="campus-photo" src="assets/images/evsu-campus-wide.jpg" alt="Eastern Visayas State University campus building">
        <div class="visual-shade" aria-hidden="true"></div>

        <div class="login-brand">
            <img src="assets/images/evsu-logo.png" alt="Eastern Visayas State University seal">
            <span class="brand-divider" aria-hidden="true"></span>
            <div class="brand-copy">
                <h1>EVSU</h1>
                <p>Document System</p>
                <span>Fast. Secure. Convenient.</span>
            </div>
        </div>

        <div class="campus-caption">
            <strong>EASTERN VISAYAS STATE UNIVERSITY</strong>
            <span>Ormoc Campus</span>
        </div>
    </section>

    <section class="login-panel" aria-labelledby="login-title">
        <div class="login-card">
            <div class="login-card-seal">
                <img src="assets/images/evsu-logo.png" alt="EVSU seal">
            </div>

            <p class="login-eyebrow">STUDENT &amp; STAFF PORTAL</p>
            <h2 id="login-title">Welcome Back!</h2>
            <p class="login-intro">Sign in to access the document system.</p>

            <?php if ($registered): ?>
                <div class="alert alert-success" role="status">
                    Registration successful. You may now sign in.
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">
                    <label for="email">
                        <svg class="label-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m4 7 8 6 8-6"></path></svg>
                        Email Address
                    </label>
                    <div class="login-input-wrap">
                        <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="8" r="3.2"></circle>
                            <path d="M5.5 20c.5-3.5 2.7-5.3 6.5-5.3s6 1.8 6.5 5.3"></path>
                        </svg>
                        <input type="email" name="email" id="email" autocomplete="email" placeholder="name@example.com" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">
                        <svg class="label-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3"></path></svg>
                        Password
                    </label>
                    <div class="login-input-wrap">
                        <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="5" y="10" width="14" height="11" rx="2"></rect>
                            <path d="M8 10V7a4 4 0 0 1 8 0v3"></path>
                        </svg>
                        <input type="password" name="password" id="password" autocomplete="current-password" placeholder="Enter your password" required>
                        <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" onclick="togglePasswordVisibility()">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"></path>
                                <circle cx="12" cy="12" r="2.5"></circle>
                                <path class="eye-slash" d="m4 4 16 16"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="login-submit">Sign In</button>
            </form>

            <div class="login-divider"><span>or</span></div>

            <a href="register.php" class="register-link">
                <svg class="register-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="8" r="3"></circle><path d="M3.5 20c.4-3.2 2.2-5 5.5-5 2.1 0 3.6.7 4.5 2"></path><path d="M19 8v7M15.5 11.5h7"></path></svg>
                Create a Student Account
            </a>

            <p class="login-help"><span class="help-icon" aria-hidden="true">?</span> Need help? Contact the Registrar's Office.</p>
        </div>
        <footer class="login-panel-footer">EVSU | Student Document Services</footer>
    </section>
</main>

<script src="assets/js/script.js"></script>

</body>
</html>
