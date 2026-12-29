<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin-layout.php';

$res = admin_api('GET', '/admin/dashboard');
$stats = $res['data']['stats'] ?? [
    'total_creators' => 0,
    'total_videos' => 0,
    'total_categories' => 0,
    'published_videos' => 0,
    'draft_videos' => 0
];
$recentCreators = $res['data']['recent_creators'] ?? [];
$recentVideos = $res['data']['recent_videos'] ?? [];

render_admin_header('Dashboard', 'dashboard');
?>

<section class="stats-grid">
    <div class="stat-card">
        <span class="stat-label">Total Creators</span>
        <strong class="stat-value"><?= (int)$stats['total_creators'] ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">Total Videos</span>
        <strong class="stat-value"><?= (int)$stats['total_videos'] ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label">Total Categories</span>
        <strong class="stat-value"><?= (int)$stats['total_categories'] ?></strong>
    </div>
    <div class="stat-card stat-success">
        <span class="stat-label">Published Videos</span>
        <strong class="stat-value"><?= (int)$stats['published_videos'] ?></strong>
    </div>
    <div class="stat-card stat-warning">
        <span class="stat-label">Draft Videos</span>
        <strong class="stat-value"><?= (int)$stats['draft_videos'] ?></strong>
    </div>
</section>

<section class="quick-actions card">
    <h2>Quick Actions</h2>
    <div class="action-buttons">
        <a href="<?= e(url('admin/add-video.php')) ?>" class="btn btn-primary">+ Add Video</a>
        <a href="<?= e(url('admin/add-creator.php')) ?>" class="btn btn-secondary">+ Add Creator</a>
        <a href="<?= e(url('admin/categories.php')) ?>" class="btn btn-secondary">+ Manage Categories</a>
        <a href="<?= e(url('index.php')) ?>" target="_blank" class="btn btn-outline">Open Public Site</a>
    </div>
</section>

<section class="dashboard-columns">
    <div class="card">
        <div class="card-header">
            <h2>Recently Added Creators</h2>
            <a href="<?= e(url('admin/creators.php')) ?>" class="link-subtle">View All</a>
        </div>
        <?php if (empty($recentCreators)): ?>
            <p class="empty-note">No creators yet. <a href="<?= e(url('admin/add-creator.php')) ?>">Add your first creator</a>.</p>
        <?php else: ?>
            <div class="mini-list">
                <?php foreach ($recentCreators as $creator): ?>
                    <div class="mini-row">
                        <img src="<?= e(media_url($creator['profile_picture'])) ?>" alt="<?= e($creator['name']) ?>" class="avatar-sm">
                        <div class="mini-info">
                            <strong><?= e($creator['name']) ?></strong>
                            <span><?= (int)$creator['video_count'] ?> video(s) · <?= e(ucfirst($creator['status'])) ?></span>
                        </div>
                        <a href="<?= e(url('admin/edit-creator.php?id=' . (int)$creator['id'])) ?>" class="btn btn-sm btn-outline">Edit</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Recently Uploaded Videos</h2>
            <a href="<?= e(url('admin/videos.php')) ?>" class="link-subtle">View All</a>
        </div>
        <?php if (empty($recentVideos)): ?>
            <p class="empty-note">No videos yet. <a href="<?= e(url('admin/add-video.php')) ?>">Add your first video</a>.</p>
        <?php else: ?>
            <div class="mini-list">
                <?php foreach ($recentVideos as $video): ?>
                    <div class="mini-row">
                        <img src="<?= e(media_url($video['thumbnail'])) ?>" alt="<?= e($video['title']) ?>" class="thumb-sm">
                        <div class="mini-info">
                            <strong><?= e($video['title']) ?></strong>
                            <span><?= e($video['creator_name']) ?> · <?= e($video['category_name']) ?></span>
                        </div>
                        <span class="badge badge-<?= e($video['status']) ?>"><?= e(ucfirst($video['status'])) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php render_admin_footer(); ?>