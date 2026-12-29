<?php
// view-hub/category.php

require_once __DIR__ . '/includes/api.php';

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') {
    require __DIR__ . '/404.php';
    exit;
}

$settings = get_site_settings();
$perPage = max(4, (int)($settings['videos_per_page'] ?? 12));
$page = max(1, (int)($_GET['page'] ?? 1));

$res = api_request('GET', '/categories/' . rawurlencode($slug) . '?page=' . $page . '&limit=' . $perPage);
if (!$res['success'] || empty($res['data']['category'])) {
    require __DIR__ . '/404.php';
    exit;
}

$category = $res['data']['category'];
$videos = $res['data']['videos'] ?? [];
$pagination = $res['data']['pagination'] ?? ['page' => 1, 'total_pages' => 1];

$activeNav = 'categories';
$pageTitle = $category['name'];
$metaDescription = !empty($category['description'])
    ? mb_strimwidth($category['description'], 0, 155, '...')
    : 'Watch ' . $category['name'] . ' videos on View Hub.';
$ogImage = $category['thumbnail'] ?? '';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <a href="<?= e(url('')) ?>">Home</a>
        <span>/</span>
        <a href="<?= e(url('categories')) ?>">Categories</a>
        <span>/</span>
        <span><?= e($category['name']) ?></span>
    </nav>

    <section class="category-banner">
        <?php if (!empty($category['thumbnail'])): ?>
            <img src="<?= e(media_url($category['thumbnail'])) ?>" alt="<?= e($category['name']) ?>" class="category-banner-thumb">
        <?php endif; ?>
        <div>
            <span class="eyebrow-badge">Category</span>
            <h1><?= e($category['name']) ?></h1>
            <p class="profile-stats">
                <strong><?= (int)$category['video_count'] ?></strong>
                Published <?= (int)$category['video_count'] === 1 ? 'Video' : 'Videos' ?>
            </p>
            <?php if (!empty($category['description'])): ?>
                <p class="profile-bio"><?= nl2br(e($category['description'])) ?></p>
            <?php endif; ?>
        </div>
    </section>

    <section class="section-block">
        <?php if (empty($videos)): ?>
            <div class="empty-panel">
                <p>No published videos in this category yet.</p>
                <a href="<?= e(url('categories')) ?>" class="btn btn-outline">Browse Categories</a>
            </div>
        <?php else: ?>
            <div class="videos-grid">
                <?php foreach ($videos as $video): ?>
                    <?php render_video_card($video); ?>
                <?php endforeach; ?>
            </div>
            <?php render_pagination((int)$pagination['page'], (int)$pagination['total_pages'], 'category/' . $category['slug']); ?>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
