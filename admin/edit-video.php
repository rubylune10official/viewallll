<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-layout.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    redirect('admin/videos.php');
}

$creators = admin_api('GET', '/admin/creators')['data'] ?? [];
$categories = admin_api('GET', '/admin/categories')['data'] ?? [];

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $title = trim($_POST['title'] ?? '');
    $bunnyUrl = trim($_POST['bunny_video_url'] ?? '');
    $creatorId = (int)($_POST['creator_id'] ?? 0);
    $categoryId = (int)($_POST['category_id'] ?? 0);
    $description = trim($_POST['description'] ?? '');
    $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
    $isFeatured = isset($_POST['is_featured']) ? '1' : '0';
    $thumbUrl = trim($_POST['thumbnail_url'] ?? '');

    if ($title === '' || $bunnyUrl === '' || $creatorId <= 0 || $categoryId <= 0) {
        $error = 'Title, Video URL, Creator, and Category are required.';
    } else {
        $payload = [
            'title' => $title,
            'bunny_video_url' => $bunnyUrl,
            'creator_id' => $creatorId,
            'category_id' => $categoryId,
            'description' => $description,
            'status' => $status,
            'is_featured' => $isFeatured,
            'thumbnail_url' => $thumbUrl
        ];

        $thumbFile = make_curl_file($_FILES['thumbnail'] ?? []);
        if ($thumbFile) {
            $payload['thumbnail'] = $thumbFile;
        }

        $res = admin_api('PUT', '/admin/videos/' . $id, $payload, true);
        if ($res['success']) {
            flash_set('success', 'Video updated successfully.');
            redirect('admin/edit-video.php?id=' . $id);
        } else {
            $error = $res['message'] ?: 'Failed to update video.';
        }
    }
}

$videoRes = admin_api('GET', '/admin/videos/' . $id);
if (!$videoRes['success'] || empty($videoRes['data'])) {
    flash_set('error', 'Video not found.');
    redirect('admin/videos.php');
}
$video = $videoRes['data'];

$existingThumbUrl = preg_match('#^https?://#i', $video['thumbnail'] ?? '') ? $video['thumbnail'] : '';

render_admin_header('Edit Video', 'videos');
?>

<div class="page-toolbar">
    <a href="<?= e(url('admin/videos.php')) ?>" class="btn btn-outline">← Back to Videos</a>
    <?php if ($video['status'] === 'published'): ?>
        <a href="<?= e(url('video/' . $video['slug'])) ?>" target="_blank" class="btn btn-secondary">Watch on Website</a>
    <?php endif; ?>
</div>

<div class="card form-card">
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="admin-form">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="title">Video Title <span class="req">*</span></label>
            <input type="text" id="title" name="title" required value="<?= e($_POST['title'] ?? $video['title']) ?>">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="creator_id">Creator <span class="req">*</span></label>
                <select id="creator_id" name="creator_id" required>
                    <?php $selCreator = (int)($_POST['creator_id'] ?? $video['creator_id']); ?>
                    <?php foreach ($creators as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= $selCreator === (int)$c['id'] ? 'selected' : '' ?>>
                            <?= e($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="category_id">Category <span class="req">*</span></label>
                <select id="category_id" name="category_id" required>
                    <?php $selCategory = (int)($_POST['category_id'] ?? $video['category_id']); ?>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= $selCategory === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="bunny_video_url">Video Embed / Stream URL <span class="req">*</span></label>
            <input type="text" id="bunny_video_url" name="bunny_video_url" required
                   value="<?= e($_POST['bunny_video_url'] ?? $video['bunny_video_url']) ?>">
            <small class="form-hint">Supports Bunny.net Stream URLs, third-party embed URLs, direct .mp4 links, or full &lt;iframe&gt; embed codes.</small>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="thumbnail">Replace Thumbnail File (optional)</label>
                <input type="file" id="thumbnail" name="thumbnail" accept=".jpg,.jpeg,.png,.webp" data-preview="thumbPreview">
            </div>

            <div class="form-group">
                <label for="thumbnail_url">OR Thumbnail Image Link (URL)</label>
                <input type="url" id="thumbnail_url" name="thumbnail_url"
                       value="<?= e($_POST['thumbnail_url'] ?? $existingThumbUrl) ?>"
                       placeholder="https://example.com/thumb.jpg"
                       data-url-preview="thumbPreview">
            </div>
        </div>

        <div class="preview-box">
            <img id="thumbPreview" src="<?= e(media_url($video['thumbnail'])) ?>" alt="<?= e($video['title']) ?>" class="thumb-lg">
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="4"><?= e($_POST['description'] ?? $video['description']) ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="status">Publish Status</label>
                <?php $selStatus = $_POST['status'] ?? $video['status']; ?>
                <select id="status" name="status">
                    <option value="published" <?= $selStatus === 'published' ? 'selected' : '' ?>>Published</option>
                    <option value="draft" <?= $selStatus === 'draft' ? 'selected' : '' ?>>Draft</option>
                </select>
            </div>

            <div class="form-group checkbox-group">
                <?php $isFeat = $_SERVER['REQUEST_METHOD'] === 'POST' ? isset($_POST['is_featured']) : !empty($video['is_featured']); ?>
                <label class="checkbox-label">
                    <input type="checkbox" name="is_featured" value="1" <?= $isFeat ? 'checked' : '' ?>>
                    <span>Mark as Featured Video</span>
                </label>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Video Changes</button>
            <a href="<?= e(url('admin/videos.php')) ?>" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<?php render_admin_footer(); ?>
