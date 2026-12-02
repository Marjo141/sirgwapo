
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $page_title ?? $pageTitle ?? "Dashboard";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> | EVSU Document System</title>

<link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<div class="app">

    <?php require_once __DIR__ . "/sidebar.php"; ?>

    <div class="sidebar-backdrop" id="sidebar-backdrop" onclick="closeSidebar()" aria-hidden="true"></div>

    <main class="main">

        <header class="topbar">

            <div class="topbar-left">
                <button class="menu-btn" type="button" onclick="toggleSidebar()" aria-label="Open navigation" aria-controls="sidebar" aria-expanded="false">&#9776;</button>
                <h2><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h2>
            </div>

            <a href="../account/profile.php" class="user-info" aria-label="View and manage your profile">
                <span class="user-avatar" aria-hidden="true">
                    <svg viewBox="0 0 24 24" focusable="false">
                        <circle cx="12" cy="8" r="3.25"></circle>
                        <path d="M5.5 20c.5-3.5 2.7-5.3 6.5-5.3s6 1.8 6.5 5.3"></path>
                    </svg>
                </span>
                <span class="user-name">
                    <?= htmlspecialchars(format_user_family_name((string)($_SESSION["full_name"] ?? "User")), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </a>

        </header>

        <div class="content">
