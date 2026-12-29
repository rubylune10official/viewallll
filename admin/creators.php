<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'toggle_status' && $id > 0) {
        $newStatus = ($_POST['new_status'] ?? '') === 'inactive' ? 'inactive' : 'active';
        $res = admin_api('PUT', '/admin/creators/' . $id, ['status' => $newStatus], true);
        flash_set($res['success'] ? 'success' : 'error', $res['message'] ?: 'Status updated.');
        redirect('admin/creators.php');
    }

    if ($action === 'delete' && $id > 0) {
        $res = admin_api('DELETE', '/admin/creators/' . $id);
        flash_set($res['success'] ? 'success' : 'error', $res['message'] ?: 'Operation finished.');
        redirect('admin/creators.php');
    }
}

$res = admin_api('GET', '/admin/creators');
$creators = $res['data'] ?? [];

render_admin_header('Creators', 'creators');
?>

<div class="page-toolbar">
    <p class="toolbar-desc">Manage creator profiles. Active creators appear on the public website.</p>
    <a href="<?= e(url('admin/add-creator.php')) ?>" class="btn btn-primary">+ Add Creator</a>
</div>

<div class="card table-card">
    <?php if (empty($creators)): ?>
        <div class="empty-state">
            <p>No creators found. Start by adding 2–3 creator profiles.</p>
            <a href="<?= e(url('admin/add-creator.php')) ?>" class="btn btn-primary">Create First Creator</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Creator</th>
                        <th>Slug</th>
                        <th>Videos</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($creators as $c): ?>
                        <tr>
                            <td>
                                <div class="cell-media">
                                    <img src="<?= e(media_url($c['profile_picture'])) ?>" alt="<?= e($c['name']) ?>" class="avatar-sm">
                                    <div>
                                        <strong><?= e($c['name']) ?></strong>
                                        <?php if (!empty($c['bio'])): ?>
                                            <small class="text-muted line-clamp-1"><?= e($c['bio']) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><code>/creator/<?= e($c['slug']) ?></code></td>
                            <td>
                                <strong><?= (int)$c['published_videos'] ?></strong> published
                                <small class="text-muted">(<?= (int)$c['total_videos'] ?> total)</small>
                            </td>
                            <td>
                                <span class="badge badge-<?= e($c['status']) ?>"><?= e(ucfirst($c['status'])) ?></span>
                            </td>
                            <td><?= e(format_date($c['created_at'])) ?></td>
                            <td class="text-right">
                                <div class="row-actions">
                                    <a href="<?= e(url('admin/edit-creator.php?id=' . (int)$c['id'])) ?>" class="btn btn-sm btn-outline">Edit & Videos</a>

                                    <form method="POST" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                        <input type="hidden" name="new_status" value="<?= $c['status'] === 'active' ? 'inactive' : 'active' ?>">
                                        <button type="submit" class="btn btn-sm btn-secondary">
                                            <?= $c['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                        </button>
                                    </form>

                                    <form method="POST" class="inline-form"
                                          data-confirm="Delete creator '<?= e($c['name']) ?>'? Note: Creators with assigned videos cannot be deleted until videos are reassigned.">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php render_admin_footer(); ?>