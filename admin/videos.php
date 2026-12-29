<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($action === 'toggle_status' && $id > 0) {
        $newStatus = ($_POST['new_status'] ?? '') === 'published' ? 'published' : 'draft';
        $res = admin_api('PUT', '/admin/videos/' . $id, ['status' => $newStatus], true);
        flash_set($res['success'] ? 'success' : 'error', $res['message'] ?: 'Status updated.');
        redirect('admin/videos.php');
    }

    if ($action === 'delete' && $id > 0) {
        $res = admin_api('DELETE', '/admin/videos/' . $id);
        flash_set($res['success'] ? 'success' : 'error', $res['message'] ?: 'Video deleted.');
        redirect('admin/videos.php');
    }
}

$q = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';
$creatorFilter = (int)($_GET['creator_id'] ?? 0);
$categoryFilter = (int)($_GET['category_id'] ?? 0);

$queryParams = array_filter([
    'q' => $q,
    'status' => $statusFilter,
    'creator_id' => $creatorFilter ?: null,
    'category_id' => $categoryFilter ?: null
]);
$queryStr = $queryParams ? '?' . http_build_query($queryParams) : '';

$videosRes = admin_api('GET', '/admin/videos' . $queryStr);
$creatorsRes = admin_api('GET', '/admin/creators');
$categoriesRes = admin_api('GET', '/admin/categories');

$videos = $videosRes['data'] ?? [];
$creators = $creatorsRes['data'] ?? [];
$categories = $categoriesRes['data'] ?? [];

render_admin_header('Videos', 'videos');
?>

<div class="page-toolbar">
    <p class="toolbar-desc">Manage Bunny.net video links, thumbnails, creators, and publishing status.</p>
    <a href="<?= e(url('admin/add-video.php')) ?>" class="btn btn-primary">+ Add Video</a>
</div>

<div class="card filter-card">
    <form method="GET" class="filter-bar">
        <input type="text" name="q" placeholder="Search video title, creator, category..." value="<?= e($q) ?>">

        <select name="status">
            <option value="">All Statuses</option>
            <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>Published</option>
            <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draft</option>
        </select>

        <select name="creator_id">
            <option value="">All Creators</option>
            <?php foreach ($creators as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $creatorFilter === (int)$c['id'] ? 'selected' : '' ?>>
                    <?= e($c['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="category_id">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int)$cat['id'] ?>" <?= $categoryFilter === (int)$cat['id'] ? 'selected' : '' ?>>
                    <?= e($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-secondary">Filter</button>
        <?php if ($q || $statusFilter || $creatorFilter || $categoryFilter): ?>
            <a href="<?= e(url('admin/videos.php')) ?>" class="btn btn-outline">Reset</a>
        <?php endif; ?>
    </form>
</div>

<div class="card table-card">
    <?php if (empty($videos)): ?>
        <div class="empty-state">
            <p>No videos match your criteria.</p>
            <a href="<?= e(url('admin/add-video.php')) ?>" class="btn btn-primary">Add New Video</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Video</th>
                        <th>Creator</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($videos as $v): ?>
                        <tr>
                            <td>
                                <div class="cell-media">
                                    <img src="<?= e(media_url($v['thumbnail'])) ?>" alt="<?= e($v['title']) ?>" class="thumb-sm">
                                    <div>
                                        <strong><?= e($v['title']) ?></strong>
                                        <?php if (!empty($v['is_featured'])): ?>
                                            <span class="badge badge-featured">Featured</span>
                                        <?php endif; ?>
                                        <small class="text-muted line-clamp-1"><?= e($v['bunny_video_url']) ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($v['creator_name']) ?></td>
                            <td><?= e($v['category_name']) ?></td>
                            <td><span class="badge badge-<?= e($v['status']) ?>"><?= e(ucfirst($v['status'])) ?></span></td>
                            <td><?= e(format_date($v['created_at'])) ?></td>
                            <td class="text-right">
                                <div class="row-actions">
                                    <a href="<?= e(url('admin/edit-video.php?id=' . (int)$v['id'])) ?>" class="btn btn-sm btn-outline">Edit</a>

                                    <form method="POST" class="inline-form">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_status">
                                        <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                                        <input type="hidden" name="new_status" value="<?= $v['status'] === 'published' ? 'draft' : 'published' ?>">
                                        <button type="submit" class="btn btn-sm btn-secondary">
                                            <?= $v['status'] === 'published' ? 'Unpublish' : 'Publish' ?>
                                        </button>
                                    </form>

                                    <form method="POST" class="inline-form"
                                          data-confirm="Permanently delete video '<?= e($v['title']) ?>'?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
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