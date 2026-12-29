<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-layout.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
    $file = make_curl_file($_FILES['profile_picture'] ?? []);

    if ($name === '') {
        $error = 'Creator name is required.';
    } elseif (!$file) {
        $error = 'Profile picture (JPG, PNG, or WEBP) is required.';
    } else {
        $res = admin_api('POST', '/admin/creators', [
            'name' => $name,
            'bio' => $bio,
            'status' => $status,
            'profile_picture' => $file
        ], true);

        if ($res['success']) {
            flash_set('success', 'Creator "' . $name . '" created successfully.');
            redirect('admin/creators.php');
        } else {
            $error = $res['message'] ?: 'Failed to create creator.';
        }
    }
}

render_admin_header('Add Creator', 'creators');
?>

<div class="page-toolbar">
    <a href="<?= e(url('admin/creators.php')) ?>" class="btn btn-outline">← Back to Creators</a>
</div>

<div class="card form-card">
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="admin-form">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="name">Creator Name <span class="req">*</span></label>
            <input type="text" id="name" name="name" required value="<?= e($_POST['name'] ?? '') ?>" placeholder="e.g. Alex Rivera">
        </div>

        <div class="form-group">
            <label for="profile_picture">Profile Picture <span class="req">*</span></label>
            <input type="file" id="profile_picture" name="profile_picture" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required data-preview="avatarPreview">
            <small class="form-hint">Allowed formats: JPG, JPEG, PNG, WEBP (max 5MB).</small>
            <div class="preview-box">
                <img id="avatarPreview" src="" alt="Preview" class="avatar-lg hidden">
            </div>
        </div>

        <div class="form-group">
            <label for="bio">Bio / Description</label>
            <textarea id="bio" name="bio" rows="4" placeholder="Short biography about this creator..."><?= e($_POST['bio'] ?? '') ?></textarea>
        </div>

        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="active" <?= ($_POST['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                <option value="inactive" <?= ($_POST['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Create Creator</button>
            <a href="<?= e(url('admin/creators.php')) ?>" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<?php render_admin_footer(); ?>