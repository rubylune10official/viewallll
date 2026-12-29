<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_settings') {
        $res = admin_api('PUT', '/admin/settings', [
            'site_name' => trim($_POST['site_name'] ?? 'View Hub'),
            'site_tagline' => trim($_POST['site_tagline'] ?? ''),
            'videos_per_page' => (int)($_POST['videos_per_page'] ?? 12)
        ]);
        flash_set($res['success'] ? 'success' : 'error', $res['message'] ?: 'Settings updated.');
        redirect('admin/settings.php');
    }

    if ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if ($newPass !== $confirm) {
            flash_set('error', 'New password and confirmation do not match.');
        } else {
            $res = admin_api('PUT', '/admin/password', [
                'current_password' => $current,
                'new_password' => $newPass
            ]);
            flash_set($res['success'] ? 'success' : 'error', $res['message'] ?: 'Password update failed.');
        }
        redirect('admin/settings.php');
    }
}

$settingsRes = admin_api('GET', '/admin/settings');
$siteSettings = $settingsRes['data'] ?? [];

render_admin_header('Settings', 'settings');
?>

<div class="two-col-admin">
    <div class="card form-card">
        <h2>Website Settings</h2>
        <form method="POST" class="admin-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_settings">

            <div class="form-group">
                <label for="site_name">Website Name</label>
                <input type="text" id="site_name" name="site_name" required
                       value="<?= e($siteSettings['site_name'] ?? 'View Hub') ?>">
            </div>

            <div class="form-group">
                <label for="site_tagline">Website Tagline / Meta Description</label>
                <input type="text" id="site_tagline" name="site_tagline"
                       value="<?= e($siteSettings['site_tagline'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label for="videos_per_page">Videos Per Page (Pagination)</label>
                <input type="number" id="videos_per_page" name="videos_per_page" min="4" max="48"
                       value="<?= e($siteSettings['videos_per_page'] ?? '12') ?>">
            </div>

            <button type="submit" class="btn btn-primary">Save Settings</button>
        </form>
    </div>

    <div class="card form-card">
        <h2>Change Admin Password</h2>
        <form method="POST" class="admin-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_password">

            <div class="form-group">
                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>

            <div class="form-group">
                <label for="new_password">New Password (min 8 chars)</label>
                <input type="password" id="new_password" name="new_password" minlength="8" required>
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="8" required>
            </div>

            <button type="submit" class="btn btn-secondary">Update Password</button>
        </form>
    </div>
</div>

<?php render_admin_footer(); ?>