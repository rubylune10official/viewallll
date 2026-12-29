<?php
require_once __DIR__ . '/../includes/auth.php';

if (is_admin_logged_in()) {
    redirect('admin/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $res = api_request('POST', '/admin/login', [
            'username' => $username,
            'password' => $password
        ]);

        if ($res['success'] && !empty($res['data']['token'])) {
            session_regenerate_id(true);
            $_SESSION['admin_token'] = $res['data']['token'];
            $_SESSION['admin_user'] = $res['data']['admin'];
            flash_set('success', 'Welcome back, ' . $res['data']['admin']['username'] . '!');
            redirect('admin/dashboard.php');
        } else {
            $error = $res['message'] ?: 'Invalid credentials.';
        }
    }
}

$settings = get_site_settings();
$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login — <?= e($settings['site_name'] ?? 'View Hub') ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body class="login-page">
    <div class="login-card">
        <div class="login-header">
            <div class="login-logo">▶</div>
            <h1><?= e($settings['site_name'] ?? 'View Hub') ?></h1>
            <p>Admin Control Panel</p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="" class="admin-form">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required autofocus autocomplete="username"
                       value="<?= e($_POST['username'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required autocomplete="current-password">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </form>

        <div class="login-footer">
            <a href="<?= e(url('index.php')) ?>">← Back to Public Website</a>
        </div>
    </div>
</body>
</html>