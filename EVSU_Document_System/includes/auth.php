
<?php

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

function require_login() {

    if (!isset($_SESSION["user_id"])) {
        header("Location: ../login.php");
        exit;
    }
}

function require_registrar() {

    require_login();

    if (($_SESSION["role"] ?? '') !== "registrar") {
        header("Location: ../index.php");
        exit;
    }
}

function require_student() {

    require_login();

    if (($_SESSION["role"] ?? '') !== "student") {
        header("Location: ../index.php");
        exit;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function post_string(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? $value : '';
}

function text_length(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function normalize_name_part(string $value): string
{
    $value = trim($value);
    return preg_replace('/\s+/u', ' ', $value) ?? $value;
}

function split_user_name(string $fullName): array
{
    $fullName = normalize_name_part($fullName);
    if (strpos($fullName, ',') === false) {
        return [
            'family_name' => '',
            'first_name' => $fullName,
            'middle_name' => ''
        ];
    }

    [$familyName, $givenNames] = array_map('trim', explode(',', $fullName, 2));
    $givenParts = preg_split('/\s+/', $givenNames, -1, PREG_SPLIT_NO_EMPTY) ?: [];

    return [
        'family_name' => normalize_name_part($familyName),
        'first_name' => $givenParts[0] ?? '',
        'middle_name' => implode(' ', array_slice($givenParts, 1))
    ];
}

function format_user_name(string $fullName): string
{
    $parts = split_user_name($fullName);
    $familyName = $parts['family_name'];
    $firstName = $parts['first_name'];

    // Legacy records without a comma are ambiguous; preserve them instead of guessing a surname.
    if ($familyName === '' || $firstName === '') {
        return normalize_name_part($fullName);
    }

    $formatted = $familyName . ', ' . $firstName;
    $middleName = trim($parts['middle_name'], ". \t\n\r\0\x0B");
    if ($middleName !== '') {
        $initial = function_exists('mb_substr')
            ? mb_substr($middleName, 0, 1, 'UTF-8')
            : substr($middleName, 0, 1);
        $formatted .= ' ' . $initial . '.';
    }

    return $formatted;
}

function format_user_family_name(string $fullName): string
{
    $parts = split_user_name($fullName);
    return $parts['family_name'] !== ''
        ? $parts['family_name']
        : normalize_name_part($fullName);
}

function build_formatted_user_name(string $familyName, string $firstName, string $middleName = ''): string
{
    $familyName = normalize_name_part($familyName);
    $firstName = normalize_name_part($firstName);
    $middleName = normalize_name_part($middleName);

    $formatted = $familyName . ', ' . $firstName;
    if ($middleName !== '') {
        $initial = function_exists('mb_substr')
            ? mb_substr($middleName, 0, 1, 'UTF-8')
            : substr($middleName, 0, 1);
        $formatted .= ' ' . $initial . '.';
    }

    return $formatted;
}
?>
