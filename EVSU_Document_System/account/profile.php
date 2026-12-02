<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

require_login();

$userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
if (!$userId || $userId < 1) {
    http_response_code(403);
    exit('Your session is invalid. Please sign in again.');
}

$pageTitle = 'Manage Profile';
$profileError = '';
$profileSuccess = '';
$passwordError = '';
$passwordSuccess = '';
$requestError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $requestError = 'Your session expired. Please refresh the page and try again.';
    } else {
        $action = post_string('action');

        if ($action === 'update_profile') {
            $familyName = normalize_name_part(post_string('family_name'));
            $firstName = normalize_name_part(post_string('first_name'));
            $middleName = normalize_name_part(post_string('middle_name'));
            $fullName = build_formatted_user_name($familyName, $firstName, $middleName);
            $email = trim(post_string('email'));

            if ($familyName === '' || $firstName === '' || $email === '') {
                $profileError = 'Please enter your family name, first name, and email address.';
            } elseif (text_length($familyName) > 100 || text_length($firstName) > 100 || text_length($middleName) > 100 || text_length($fullName) > 150 || text_length($email) > 150) {
                $profileError = 'Your name and email address exceed the allowed length.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $profileError = 'Please enter a valid email address.';
            } else {
                try {
                    $currentProfileStmt = $pdo->prepare(
                        'SELECT full_name, email FROM users WHERE user_id = ? LIMIT 1'
                    );
                    $currentProfileStmt->execute([$userId]);
                    $currentProfile = $currentProfileStmt->fetch(PDO::FETCH_ASSOC);
                    if (!$currentProfile) {
                        $profileError = 'The account could not be found. Please sign in again.';
                    } else {
                        $emailCheck = $pdo->prepare(
                            'SELECT user_id FROM users WHERE email = ? AND user_id <> ? LIMIT 1'
                        );
                        $emailCheck->execute([$email, $userId]);

                        if ($emailCheck->fetch()) {
                            $profileError = 'That email address is already in use. Please use another email.';
                        } else {
                            $updateProfile = $pdo->prepare(
                                'UPDATE users SET full_name = ?, email = ?
                                 WHERE user_id = ? AND full_name = ? AND email <=> ?'
                            );
                            $updateProfile->execute([
                                $fullName,
                                $email,
                                $userId,
                                $currentProfile['full_name'],
                                $currentProfile['email']
                            ]);
                            if ($updateProfile->rowCount() === 0 &&
                                ($fullName !== $currentProfile['full_name'] || $email !== $currentProfile['email'])) {
                                $profileError = 'Your profile changed in another session. Reload the page and review the latest information.';
                            } else {
                                $_SESSION['full_name'] = $fullName;
                                $profileSuccess = 'Your profile has been updated successfully.';
                            }
                        }
                    }
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        $profileError = 'That email address is already in use. Please use another email.';
                    } else {
                        error_log('Profile update failed: ' . $e->getMessage());
                        $profileError = 'We could not update your profile right now. Please try again.';
                    }
                }
            }
        } elseif ($action === 'change_password') {
            $currentPassword = post_string('current_password');
            $newPassword = post_string('new_password');
            $confirmPassword = post_string('confirm_password');

            if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
                $passwordError = 'Please complete all password fields.';
            } elseif (text_length($newPassword) < 8) {
                $passwordError = 'Your new password must be at least 8 characters.';
            } elseif (text_length($newPassword) > 1024 || text_length($currentPassword) > 1024) {
                $passwordError = 'The password is too long. Please use a shorter password.';
            } elseif ($newPassword !== $confirmPassword) {
                $passwordError = 'The new password and confirmation do not match.';
            } else {
                try {
                    $passwordQuery = $pdo->prepare('SELECT password FROM users WHERE user_id = ? LIMIT 1');
                    $passwordQuery->execute([$userId]);
                    $passwordHash = $passwordQuery->fetchColumn();

                    if (!is_string($passwordHash) || !password_verify($currentPassword, $passwordHash)) {
                        $passwordError = 'The current password is incorrect.';
                    } elseif (password_verify($newPassword, $passwordHash)) {
                        $passwordError = 'Choose a new password that differs from your current password.';
                    } else {
                        $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                        $updatePassword = $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ? AND password = ?');
                        $updatePassword->execute([$newPasswordHash, $userId, $passwordHash]);
                        if ($updatePassword->rowCount() !== 1) {
                            $passwordError = 'Your password changed in another session. Sign in again and retry.';
                        } else {
                            session_regenerate_id(true);
                            $passwordSuccess = 'Your password has been changed successfully.';
                        }
                    }
                } catch (PDOException $e) {
                    error_log('Password change failed: ' . $e->getMessage());
                    $passwordError = 'We could not change your password right now. Please try again.';
                }
            }
        } else {
            $requestError = 'That profile action is not available.';
        }
    }
}

try {
    $profileQuery = $pdo->prepare(
        'SELECT user_id, student_id, full_name, email, role, created_at
         FROM users
         WHERE user_id = ?
         LIMIT 1'
    );
    $profileQuery->execute([$userId]);
    $profile = $profileQuery->fetch();
} catch (PDOException $e) {
    error_log('Profile retrieval failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to load your profile right now. Please try again later.');
}

if (!$profile || !in_array($profile['role'], ['student', 'registrar'], true)) {
    http_response_code(404);
    exit('The account associated with this session could not be found.');
}

$_SESSION['full_name'] = $profile['full_name'];
$_SESSION['role'] = $profile['role'];

$editNameParts = split_user_name((string)$profile['full_name']);
$editEmail = (string)$profile['email'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $requestError === '' && post_string('action') === 'update_profile') {
    $editNameParts = [
        'family_name' => normalize_name_part(post_string('family_name')),
        'first_name' => normalize_name_part(post_string('first_name')),
        'middle_name' => normalize_name_part(post_string('middle_name'))
    ];
    $editEmail = trim(post_string('email'));
}

$roleLabel = $profile['role'] === 'registrar' ? 'Administrator (Registrar)' : 'Student';
$createdTimestamp = strtotime((string)$profile['created_at']);
$memberSince = $createdTimestamp === false ? 'Not available' : date('F Y', $createdTimestamp);
$displayName = format_user_name((string)$profile['full_name']);
$profileNameParts = split_user_name((string)$profile['full_name']);
$initialParts = array_filter([$profileNameParts['first_name'], $profileNameParts['family_name']]);
$profileInitials = '';
foreach ($initialParts as $part) {
    $profileInitials .= function_exists('mb_substr') ? mb_substr($part, 0, 1, 'UTF-8') : substr($part, 0, 1);
}
$profileInitials = strtoupper($profileInitials ?: 'U');
$homeHref = $profile['role'] === 'registrar' ? '../registrar/dashboard.php' : '../students/dashboard.php';
$editSettingsOpen = $profileError !== '' || $profileSuccess !== '';
$passwordSettingsOpen = $passwordError !== '' || $passwordSuccess !== '';

require_once __DIR__ . '/../includes/header.php';
?>

<div class="profile-page">
    <?php if ($requestError !== ''): ?>
        <div class="alert alert-error" role="alert"><?= htmlspecialchars($requestError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <nav class="profile-breadcrumb" aria-label="Breadcrumb">
        <a href="<?= htmlspecialchars($homeHref, ENT_QUOTES, 'UTF-8') ?>">Home</a>
        <span aria-hidden="true">&gt;</span>
        <span aria-current="page">Profile</span>
    </nav>

    <div class="profile-overview-grid">
        <section class="card profile-summary" aria-labelledby="profile-summary-title">
            <span class="profile-avatar" aria-hidden="true"><?= htmlspecialchars($profileInitials, ENT_QUOTES, 'UTF-8') ?></span>
            <h3 id="profile-summary-title"><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></h3>
            <p class="profile-role"><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></p>
            <div class="profile-account-status">
                <span>Account Status</span>
                <span class="profile-status-badge">Active session</span>
            </div>
            <button type="button" class="btn" onclick="openProfileSetting('edit-profile-settings')">Edit Profile</button>
        </section>

        <section class="card profile-information" aria-labelledby="personal-information-title">
            <h3 id="personal-information-title">Personal Information</h3>
            <dl class="profile-details">
                <div>
                    <dt>Full Name</dt>
                    <dd><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <?php if ($profile['role'] === 'student'): ?>
                    <div>
                        <dt>Student ID</dt>
                        <dd><?= htmlspecialchars((string)($profile['student_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?: 'Not available' ?></dd>
                    </div>
                <?php endif; ?>
                <div>
                    <dt>Email Address</dt>
                    <dd><?= htmlspecialchars((string)$profile['email'], ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt>Account Role</dt>
                    <dd><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt>Member Since</dt>
                    <dd><?= htmlspecialchars($memberSince, ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
            </dl>
        </section>
    </div>

    <section class="card profile-settings" aria-labelledby="account-settings-title">
        <div class="profile-settings-heading">
            <h3 id="account-settings-title">Account Settings</h3>
            <p>Manage your personal information and password.</p>
        </div>

        <details class="profile-setting" id="edit-profile-settings" <?= $editSettingsOpen ? 'open' : '' ?>>
            <summary>Edit Personal Information</summary>
            <div class="profile-setting-content">
                <p class="profile-setting-description">Update the name and email address associated with your account. Names are displayed as Family Name, First Name Middle Initial.</p>
                <?php if ($editNameParts['family_name'] === ''): ?>
                    <p class="profile-setting-description">Your saved name does not include a family name. Enter it here to complete the display format; your current saved name is preserved until you save changes.</p>
                <?php endif; ?>
                <?php if ($profileSuccess !== ''): ?>
                    <div class="alert alert-success" role="status"><?= htmlspecialchars($profileSuccess, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <?php if ($profileError !== ''): ?>
                    <div class="alert alert-error" role="alert"><?= htmlspecialchars($profileError, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <form method="POST" class="profile-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="update_profile">

                    <div class="form-group">
                        <label for="profile_family_name">Family Name</label>
                        <input type="text" name="family_name" id="profile_family_name" maxlength="100" autocomplete="family-name" value="<?= htmlspecialchars($editNameParts['family_name'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="profile_first_name">First Name</label>
                        <input type="text" name="first_name" id="profile_first_name" maxlength="100" autocomplete="given-name" value="<?= htmlspecialchars($editNameParts['first_name'], ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="profile_middle_name">Middle Name (optional)</label>
                        <input type="text" name="middle_name" id="profile_middle_name" maxlength="100" autocomplete="additional-name" value="<?= htmlspecialchars($editNameParts['middle_name'], ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div class="form-group">
                        <label for="profile_email">Email Address</label>
                        <input type="email" name="email" id="profile_email" maxlength="150" autocomplete="email" value="<?= htmlspecialchars($editEmail, ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <button type="submit" class="btn">Save Profile</button>
                </form>
            </div>
        </details>

        <details class="profile-setting" id="change-password-settings" <?= $passwordSettingsOpen ? 'open' : '' ?>>
            <summary>Change Password</summary>
            <div class="profile-setting-content">
                <p class="profile-setting-description">Enter your current password before choosing a new one.</p>
                <?php if ($passwordSuccess !== ''): ?>
                    <div class="alert alert-success" role="status"><?= htmlspecialchars($passwordSuccess, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <?php if ($passwordError !== ''): ?>
                    <div class="alert alert-error" role="alert"><?= htmlspecialchars($passwordError, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <form method="POST" class="profile-form profile-password-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="change_password">

                    <div class="form-group profile-password-current">
                        <label for="current_password">Current Password</label>
                        <input type="password" name="current_password" id="current_password" autocomplete="current-password" required>
                    </div>
                    <div class="profile-password-grid">
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" name="new_password" id="new_password" minlength="8" autocomplete="new-password" required>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" name="confirm_password" id="confirm_password" minlength="8" autocomplete="new-password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn">Save New Password</button>
                </form>
            </div>
        </details>
    </section>
</div>

<script>
function openProfileSetting(settingId) {
    const setting = document.getElementById(settingId);
    if (!setting) return;
    setting.open = true;
    setting.scrollIntoView({ block: 'start' });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
