<?php
// includes/admin-layout.php
// Expected variables: $pageTitle (string), $activeMenu (string)

$settings = get_site_settings();
$siteName = $settings['site_name'] ?? 'View Hub';
$adminUser = $_SESSION['admin_user']['username'] ?? 'Admin';
$flash = flash_get();

function render_admin_header(string $pageTitle, string $activeMenu): void
{
    global $siteName, $adminUser, $flash;
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e($siteName) ?> Admin</title>
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-brand">
            <a href="<?= e(url('admin/dashboard.php')) ?>" class="brand-link">
                <span class="brand-icon">▶</span>
                <span><?= e($siteName) ?></span>
            </a>
            <span class="brand-badge">ADMIN</span>
        </div>

        <nav class="sidebar-nav" aria-label="Admin Navigation">
            <a href="<?= e(url('admin/dashboard.php')) ?>" class="nav-item <?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon">📊</span> Dashboard
            </a>
            <a href="<?= e(url('admin/creators.php')) ?>" class="nav-item <?= $activeMenu === 'creators' ? 'active' : '' ?>">
                <span class="nav-icon">👤</span> Creators
            </a>
            <a href="<?= e(url('admin/videos.php')) ?>" class="nav-item <?= $activeMenu === 'videos' ? 'active' : '' ?>">
                <span class="nav-icon">🎬</span> Videos
            </a>
            <a href="<?= e(url('admin/categories.php')) ?>" class="nav-item <?= $activeMenu === 'categories' ? 'active' : '' ?>">
                <span class="nav-icon">🗂️</span> Categories
            </a>
            <a href="<?= e(url('admin/settings.php')) ?>" class="nav-item <?= $activeMenu === 'settings' ? 'active' : '' ?>">
                <span class="nav-icon">⚙️</span> Settings
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="<?= e(url('index.php')) ?>" target="_blank" class="nav-item">
                <span class="nav-icon">🌐</span> View Website
            </a>
            <a href="<?= e(url('admin/logout.php')) ?>" class="nav-item nav-logout">
                <span class="nav-icon">🚪</span> Logout
            </a>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <div class="topbar-left">
                <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle menu">☰</button>
                <h1 class="page-heading"><?= e($pageTitle) ?></h1>
            </div>
            <div class="topbar-right">
                <span class="admin-pill">Signed in as <strong><?= e($adminUser) ?></strong></span>
            </div>
        </header>

        <main class="admin-content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['type']) ?>">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>
    <?php
}

function render_admin_footer(): void
{
    ?>
        </main>
    </div>
</div>
<script src="<?= e(url('assets/js/admin.js')) ?>"></script>
</body>
</html>
    <?php
}