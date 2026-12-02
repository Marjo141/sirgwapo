
<?php
$role = $_SESSION["role"] ?? "";
$isRegistrar = ($role === "registrar");
$currentPage = basename($_SERVER["SCRIPT_NAME"] ?? "");
?>

<aside class="sidebar" id="sidebar">

    <button class="sidebar-close" type="button" onclick="closeSidebar()" aria-label="Close navigation">&times;</button>

    <div class="logo">
        <img src="../assets/images/evsu-logo.png" alt="Eastern Visayas State University seal">
        <strong>EVSU</strong>
        <small>Document System</small>
    </div>

    <nav class="sidebar-nav" aria-label="Main navigation">
    <?php if ($isRegistrar): ?>

        <a href="../registrar/dashboard.php" class="sidebar-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
            <svg class="sidebar-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            <span>Dashboard</span>
        </a>

        <a href="../registrar/requests.php" class="sidebar-link <?= $currentPage === 'requests.php' ? 'active' : '' ?>">
            <svg class="sidebar-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3.5h7l5 5V20a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 5 20V5a1.5 1.5 0 0 1 2-1.5Z"/><path d="M14 3.5V9h5"/></svg>
            <span>Document Requests</span>
        </a>

        <a href="../registrar/reports.php" class="sidebar-link <?= in_array($currentPage, ['reports.php', 'report_view.php'], true) ? 'active' : '' ?>">
            <svg class="sidebar-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="1.5"/><path d="M9 4.5h6M8.5 10h7M8.5 14h7M8.5 18h4"/><path d="M9 3h6v3H9z"/></svg>
            <span>Release Reports</span>
        </a>

    <?php else: ?>

        <a href="../students/dashboard.php" class="sidebar-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
            <svg class="sidebar-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            <span>Dashboard</span>
        </a>

        <a href="../students/request_document.php" class="sidebar-link <?= $currentPage === 'request_document.php' ? 'active' : '' ?>">
            <svg class="sidebar-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 3.5h7l5 5V20a1.5 1.5 0 0 1-1.5 1.5h-11A1.5 1.5 0 0 1 5 20V5a1.5 1.5 0 0 1 2-1.5Z"/><path d="M14 3.5V9h5"/></svg>
            <span>Submit Request</span>
        </a>

        <a href="../students/my_requests.php" class="sidebar-link <?= in_array($currentPage, ['my_requests.php', 'request_tracking.php'], true) ? 'active' : '' ?>">
            <svg class="sidebar-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="4" width="14" height="17" rx="1.5"/><path d="M9 4.5h6M8.5 10h7M8.5 14h7M8.5 18h4"/><path d="M9 3h6v3H9z"/></svg>
            <span>My Requests</span>
        </a>

    <?php endif; ?>

    <a href="../account/profile.php" class="sidebar-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>">
        <svg class="sidebar-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="7.5" r="4"/><path d="M4 21v-1.5A5.5 5.5 0 0 1 9.5 14h5a5.5 5.5 0 0 1 5.5 5.5V21z"/></svg>
        <span>Profile</span>
    </a>
    </nav>

    <form method="POST" action="../logout.php" class="logout-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit" class="logout">
            <svg class="sidebar-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M10 4H5.5A1.5 1.5 0 0 0 4 5.5v13A1.5 1.5 0 0 0 5.5 20H10"/><path d="M14 8l4 4-4 4M8 12h10"/></svg>
            <span>Logout</span>
        </button>
    </form>

</aside>
