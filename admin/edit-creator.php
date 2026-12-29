<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-layout.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    redirect('admin/creators.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($name === '') {
        $error = 'Creator name is required.';
    } else {
        $payload = [
            'name' => $name,
            'bio' => $bio,
            'status' => $status
        ];

        $file = make_curl_file($_FILES['profile_picture'] ?? []);
        if ($file) {
            $payload['profile_picture'] = $file;
        }

        $res = admin_api('PUT', '/admin/creators/' . $id, $payload, true);
        if ($res['success']) {
            flash_set('success', 'Creator updated successfully.');
            redirect('admin/edit-creator.php?id=' . $id);
        } else {
            $error = $res['message'] ?: 'Failed to update creator.';
        }
    }
}

$res = admin_api('GET', '/admin/creators/' . $id);
if (!$res['success'] || empty($res['data']['creator'])) {
    flash_set('error', 'Creator not found.');
    redirect('admin/creators.php');
}

$creator = $res['data']['creator'];
$videos = $res['data']['videos'] ?? [];

render_admin_header('Edit Creator: ' . $creator['name'], 'creators');
?>

<div class="page-toolbar">
    <a href="<?= e(url('admin/creators.php')) ?>" class="btn btn-outline">← Back to Creators</a>
    <?php if ($creator['status'] === 'active'): ?>
        <a href="<?= e(url('creator/' . $creator['slug'])) ?>" target="_blank" class="btn btn-secondary">View Public Profile</a>
    <?php endif; ?>
</div>

<div class="two-col-admin">
    <div class="card form-card">
        <h2>Profile Details</h2>
        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="admin-form">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="name">Creator Name <span class="req">*</span></label>
                <input type="text" id="name" name="name" required value="<?= e($_POST['name'] ?? $creator['name']) ?>">
            </div>

            <div class="form-group">
                <label for="profile_picture">Change Profile Picture (optional)</label>
                <input type="file" id="profile_picture" name="profile_picture" accept=".jpg,.jpeg,.png,.webp" data-preview="avatarPreview">
                <div class="preview-box">
                    <img id="avatarPreview" src="<?= e(media_url($creator['profile_picture'])) ?>" alt="<?= e($creator['name']) ?>" class="avatar-lg">
                </div>
            </div>

            <div class="form-group">
                <label for="bio">Bio / Description</label>
                <textarea id="bio" name="bio" rows="4"><?= e($_POST['bio'] ?? $creator['bio']) ?></textarea>
            </div>

            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status">
                    <?php $curStatus = $_POST['status'] ?? $creator['status']; ?>
                    <option value="active" <?= $curStatus === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $curStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>

            <button type="submit" class="btn btn-primary">Save Changes</button>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Assigned Videos (<?= count($videos) ?>)</h2>
            <a href="<?= e(url('admin/add-video.php?creator_id=' . (int)$creator['id'])) ?>" class="btn btn-sm btn-primary">+ Add Video</a>
        </div>

        <?php if (empty($videos)): ?>
            <p class="empty-note">No videos assigned to this creator yet.</p>
        <?php else: ?>
            <div class="mini-list">
                <?php foreach ($videos as $v): ?>
                    <div class="mini-row">
                        <img src="<?= e(media_url($v['thumbnail'])) ?>" alt="<?= e($v['title']) ?>" class="thumb-sm">
                        <div class="mini-info">
                            <strong><?= e($v['title']) ?></strong>
                            <span><?= e($v['category_name']) ?> · <?= e(format_date($v['created_at'])) ?></span>
                        </div>
                        <span class="badge badge-<?= e($v['status']) ?>"><?= e(ucfirst($v['status'])) ?></span>
                        <a href="<?= e(url('admin/edit-video.php?id=' . (int)$v['id'])) ?>" class="btn btn-sm btn-outline">Edit</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php render_admin_footer(); ?>