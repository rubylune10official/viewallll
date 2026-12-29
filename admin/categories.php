<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-layout.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'create') {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($name === '') {
            $error = 'Category name is required.';
        } else {
            $payload = ['name' => $name, 'description' => $description, 'status' => $status];
            $thumb = make_curl_file($_FILES['thumbnail'] ?? []);
            if ($thumb) $payload['thumbnail'] = $thumb;

            $res = admin_api('POST', '/admin/categories', $payload, true);
            if ($res['success']) {
                flash_set('success', 'Category "' . $name . '" created.');
                redirect('admin/categories.php');
            } else {
                $error = $res['message'] ?: 'Failed to create category.';
            }
        }
    }

    if ($action === 'update' && $id > 0) {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

        if ($name === '') {
            $error = 'Category name cannot be empty.';
        } else {
            $payload = [
                'name' => $name,
                'description' => $description,
                'status' => $status
            ];
            if (isset($_POST['remove_thumbnail'])) {
                $payload['remove_thumbnail'] = '1';
            }
            $thumb = make_curl_file($_FILES['thumbnail'] ?? []);
            if ($thumb) $payload['thumbnail'] = $thumb;

            $res = admin_api('PUT', '/admin/categories/' . $id, $payload, true);
            if ($res['success']) {
                flash_set('success', 'Category updated successfully.');
                redirect('admin/categories.php');
            } else {
                $error = $res['message'] ?: 'Failed to update category.';
            }
        }
    }

    if ($action === 'toggle_status' && $id > 0) {
        $newStatus = ($_POST['new_status'] ?? '') === 'inactive' ? 'inactive' : 'active';
        $res = admin_api('PUT', '/admin/categories/' . $id, ['status' => $newStatus], true);
        flash_set($res['success'] ? 'success' : 'error', $res['message'] ?: 'Status updated.');
        redirect('admin/categories.php');
    }

    if ($action === 'delete' && $id > 0) {
        $res = admin_api('DELETE', '/admin/categories/' . $id);
        flash_set($res['success'] ? 'success' : 'error', $res['message'] ?: 'Operation finished.');
        redirect('admin/categories.php');
    }
}

$categories = admin_api('GET', '/admin/categories')['data'] ?? [];
$editId = (int)($_GET['edit'] ?? 0);
$viewId = (int)($_GET['view'] ?? 0);

$editingCategory = null;
if ($editId > 0) {
    $editRes = admin_api('GET', '/admin/categories/' . $editId);
    $editingCategory = $editRes['data']['category'] ?? null;
}

$viewingData = null;
if ($viewId > 0) {
    $viewRes = admin_api('GET', '/admin/categories/' . $viewId);
    $viewingData = $viewRes['data'] ?? null;
}

render_admin_header('Categories', 'categories');
?>

<?php if ($viewingData && !empty($viewingData['category'])): ?>
    <div class="card mb-20">
        <div class="card-header">
            <h2>Videos in "<?= e($viewingData['category']['name']) ?>" (<?= count($viewingData['videos']) ?>)</h2>
            <a href="<?= e(url('admin/categories.php')) ?>" class="btn btn-sm btn-outline">Close</a>
        </div>
        <?php if (empty($viewingData['videos'])): ?>
            <p class="empty-note">No videos assigned to this category yet.</p>
        <?php else: ?>
            <div class="mini-list">
                <?php foreach ($viewingData['videos'] as $v): ?>
                    <div class="mini-row">
                        <img src="<?= e(media_url($v['thumbnail'])) ?>" alt="<?= e($v['title']) ?>" class="thumb-sm">
                        <div class="mini-info">
                            <strong><?= e($v['title']) ?></strong>
                            <span>By <?= e($v['creator_name']) ?> · <?= e(format_date($v['created_at'])) ?></span>
                        </div>
                        <span class="badge badge-<?= e($v['status']) ?>"><?= e(ucfirst($v['status'])) ?></span>
                        <a href="<?= e(url('admin/edit-video.php?id=' . (int)$v['id'])) ?>" class="btn btn-sm btn-outline">Edit</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="two-col-admin">
    <div class="card form-card">
        <h2><?= $editingCategory ? 'Edit Category' : 'Add Category' ?></h2>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="admin-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="<?= $editingCategory ? 'update' : 'create' ?>">
            <?php if ($editingCategory): ?>
                <input type="hidden" name="id" value="<?= (int)$editingCategory['id'] ?>">
            <?php endif; ?>

            <div class="form-group">
                <label for="name">Category Name <span class="req">*</span></label>
                <input type="text" id="name" name="name" required
                       value="<?= e($editingCategory['name'] ?? ($_POST['name'] ?? '')) ?>"
                       placeholder="e.g. Gaming, Education, Travel">
            </div>

            <div class="form-group">
                <label for="thumbnail">Category Thumbnail (optional)</label>
                <input type="file" id="thumbnail" name="thumbnail" accept=".jpg,.jpeg,.png,.webp" data-preview="catThumbPreview">
                <?php $curThumb = $editingCategory['thumbnail'] ?? ''; ?>
                <div class="preview-box">
                    <img id="catThumbPreview"
                         src="<?= $curThumb ? e(media_url($curThumb)) : '' ?>"
                         alt="Category thumbnail"
                         class="thumb-lg <?= $curThumb ? '' : 'hidden' ?>">
                </div>
                <?php if ($curThumb): ?>
                    <label class="checkbox-label mt-8">
                        <input type="checkbox" name="remove_thumbnail" value="1">
                        <span>Remove existing thumbnail</span>
                    </label>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="description">Category Description</label>
                <textarea id="description" name="description" rows="3" placeholder="Optional description..."><?= e($editingCategory['description'] ?? ($_POST['description'] ?? '')) ?></textarea>
            </div>

            <div class="form-group">
                <label for="status">Status</label>
                <?php $curStatus = $editingCategory['status'] ?? ($_POST['status'] ?? 'active'); ?>
                <select id="status" name="status">
                    <option value="active" <?= $curStatus === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="inactive" <?= $curStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                </select>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $editingCategory ? 'Update Category' : 'Create Category' ?></button>
                <?php if ($editingCategory): ?>
                    <a href="<?= e(url('admin/categories.php')) ?>" class="btn btn-outline">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="card table-card">
        <div class="card-header">
            <h2>All Categories (<?= count($categories) ?>)</h2>
        </div>

        <?php if (empty($categories)): ?>
            <p class="empty-note">No categories created yet.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Category</th>
                            <th>Videos</th>
                            <th>Status</th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $cat): ?>
                            <tr>
                                <td>
                                    <div class="cell-media">
                                        <?php if (!empty($cat['thumbnail'])): ?>
                                            <img src="<?= e(media_url($cat['thumbnail'])) ?>" alt="<?= e($cat['name']) ?>" class="thumb-sm">
                                        <?php endif; ?>
                                        <div>
                                            <strong><?= e($cat['name']) ?></strong>
                                            <small class="text-muted">/category/<?= e($cat['slug']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= (int)$cat['published_videos'] ?> published / <?= (int)$cat['total_videos'] ?> total</td>
                                <td><span class="badge badge-<?= e($cat['status']) ?>"><?= e(ucfirst($cat['status'])) ?></span></td>
                                <td class="text-right">
                                    <div class="row-actions">
                                        <a href="<?= e(url('admin/categories.php?view=' . (int)$cat['id'])) ?>" class="btn btn-sm btn-outline">Videos</a>
                                        <a href="<?= e(url('admin/categories.php?edit=' . (int)$cat['id'])) ?>" class="btn btn-sm btn-outline">Edit</a>

                                        <form method="POST" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                                            <input type="hidden" name="new_status" value="<?= $cat['status'] === 'active' ? 'inactive' : 'active' ?>">
                                            <button type="submit" class="btn btn-sm btn-secondary">
                                                <?= $cat['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
                                            </button>
                                        </form>

                                        <form method="POST" class="inline-form"
                                              data-confirm="Delete category '<?= e($cat['name']) ?>'? Categories with videos cannot be deleted until videos are reassigned.">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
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
</div>

<?php render_admin_footer(); ?>