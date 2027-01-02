<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-layout.php';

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
    $status = ($_POST['status'] ?? 'published') === 'published' ? 'published' : 'draft';
    $isFeatured = isset($_POST['is_featured']) ? '1' : '0';
    $thumbFile = make_curl_file($_FILES['thumbnail'] ?? []);
    $thumbUrl = trim($_POST['thumbnail_url'] ?? '');

    if ($title === '') {
        $error = 'Video title is required.';
    } elseif (!$thumbFile && $thumbUrl === '') {
        $error = 'Please upload a thumbnail image or paste a thumbnail image URL.';
    } elseif ($bunnyUrl === '') {
        $error = 'Video embed or stream URL is required.';
    } elseif ($creatorId <= 0) {
        $error = 'Please select a creator.';
    } elseif ($categoryId <= 0) {
        $error = 'Please select a category.';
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
        if ($thumbFile) {
            $payload['thumbnail'] = $thumbFile;
        }

        $res = admin_api('POST', '/admin/videos', $payload, true);

        if ($res['success']) {
            flash_set('success', 'Video "' . $title . '" added successfully.');
            redirect('admin/videos.php');
        } else {
            $error = $res['message'] ?: 'Failed to add video.';
        }
    }
}

$preselectedCreator = (int)($_POST['creator_id'] ?? ($_GET['creator_id'] ?? 0));
$preselectedCategory = (int)($_POST['category_id'] ?? ($_GET['category_id'] ?? 0));

render_admin_header('Add Video', 'videos');
?>

<div class="page-toolbar">
    <a href="<?= e(url('admin/videos.php')) ?>" class="btn btn-outline">← Back to Videos</a>
</div>

<?php if (empty($creators) || empty($categories)): ?>
    <div class="alert alert-error">
        Before adding a video, ensure you have created at least one
        <a href="<?= e(url('admin/add-creator.php')) ?>">Creator</a> and one
        <a href="<?= e(url('admin/categories.php')) ?>">Category</a>.
    </div>
<?php endif; ?>

<div class="card form-card">
    <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="admin-form">
        <?= csrf_field() ?>

        <div class="form-group">
            <label for="title">Video Title <span class="req">*</span></label>
            <input type="text" id="title" name="title" required value="<?= e($_POST['title'] ?? '') ?>" placeholder="Enter video title">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="creator_id">Select Creator <span class="req">*</span></label>
                <select id="creator_id" name="creator_id" required>
                    <option value="">-- Choose Creator --</option>
                    <?php foreach ($creators as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= $preselectedCreator === (int)$c['id'] ? 'selected' : '' ?>>
                            <?= e($c['name']) ?> (<?= e(ucfirst($c['status'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="category_id">Category <span class="req">*</span></label>
                <select id="category_id" name="category_id" required>
                    <option value="">-- Choose Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= $preselectedCategory === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?> (<?= e(ucfirst($cat['status'])) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="bunny_video_url">Video Embed / Stream URL <span class="req">*</span></label>
            <input type="text" id="bunny_video_url" name="bunny_video_url" required
                   value="<?= e($_POST['bunny_video_url'] ?? '') ?>"
                   placeholder="https://iframe.mediadelivery.net/embed/... or https://www.eporner.com/embed/...">
            <small class="form-hint">Supports Bunny.net Stream URLs, third-party embed URLs, direct .mp4 links, or full &lt;iframe&gt; embed codes.</small>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="thumbnail">Upload Thumbnail Image</label>
                <input type="file" id="thumbnail" name="thumbnail" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-preview="thumbPreview">
                <small class="form-hint">JPG, PNG, or WEBP (max 5MB).</small>
            </div>

            <div class="form-group">
                <label for="thumbnail_url">OR Thumbnail Image Link (URL)</label>
                <input type="url" id="thumbnail_url" name="thumbnail_url"
                       value="<?= e($_POST['thumbnail_url'] ?? '') ?>"
                       placeholder="https://example.com/thumb.jpg"
                       data-url-preview="thumbPreview">
                <small class="form-hint">Paste an image URL instead of uploading a file.</small>
            </div>
        </div>

        <div class="preview-box">
            <img id="thumbPreview"
                 src="<?= !empty($_POST['thumbnail_url']) ? e($_POST['thumbnail_url']) : '' ?>"
                 alt="Thumbnail preview"
                 class="thumb-lg <?= !empty($_POST['thumbnail_url']) ? '' : 'hidden' ?>">
        </div>

        <div class="form-group">
            <label for="description">Video Description</label>
            <textarea id="description" name="description" rows="4" placeholder="Optional description shown on the watch page..."><?= e($_POST['description'] ?? '') ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="status">Publish Status</label>
                <select id="status" name="status">
                    <option value="published" <?= ($_POST['status'] ?? 'published') === 'published' ? 'selected' : '' ?>>Published</option>
                    <option value="draft" <?= ($_POST['status'] ?? '') === 'draft' ? 'selected' : '' ?>>Draft</option>
                </select>
            </div>

            <div class="form-group checkbox-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="is_featured" value="1" <?= isset($_POST['is_featured']) ? 'checked' : '' ?>>
                    <span>Mark as Featured Video (homepage showcase)</span>
                </label>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Publish / Save Video</button>
            <a href="<?= e(url('admin/videos.php')) ?>" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<?php render_admin_footer(); ?>
