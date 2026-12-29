<?php
// view-hub/creator.php

require_once __DIR__ . '/includes/api.php';

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') {
    require __DIR__ . '/404.php';
    exit;
}

$settings = get_site_settings();
$perPage = max(4, (int)($settings['videos_per_page'] ?? 12));
$page = max(1, (int)($_GET['page'] ?? 1));

$res = api_request('GET', '/creators/' . rawurlencode($slug) . '?page=' . $page . '&limit=' . $perPage);
if (!$res['success'] || empty($res['data']['creator'])) {
    require __DIR__ . '/404.php';
    exit;
}

$creator = $res['data']['creator'];
$videos = $res['data']['videos'] ?? [];
$pagination = $res['data']['pagination'] ?? ['page' => 1, 'total_pages' => 1];

$activeNav = 'creators';
$pageTitle = $creator['name'];
$metaDescription = !empty($creator['bio'])
    ? mb_strimwidth($creator['bio'], 0, 155, '...')
    : 'Watch videos by ' . $creator['name'] . ' on View Hub.';
$ogImage = $creator['profile_picture'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <a href="<?= e(url('')) ?>">Home</a>
        <span>/</span>
        <a href="<?= e(url('creators')) ?>">Creators</a>
        <span>/</span>
        <span><?= e($creator['name']) ?></span>
    </nav>

    <section class="profile-header">
        <img src="<?= e(media_url($creator['profile_picture'])) ?>"
             alt="<?= e($creator['name']) ?>"
             class="profile-avatar">
        <div class="profile-meta">
            <span class="eyebrow-badge">Creator Profile</span>
            <h1><?= e($creator['name']) ?></h1>
            <p class="profile-stats">
                <strong><?= (int)$creator['video_count'] ?></strong>
                Published <?= (int)$creator['video_count'] === 1 ? 'Video' : 'Videos' ?>
            </p>
            <?php if (!empty($creator['bio'])): ?>
                <p class="profile-bio"><?= nl2br(e($creator['bio'])) ?></p>
            <?php endif; ?>
        </div>
    </section>

    <section class="section-block">
        <div class="section-header">
            <h2>Videos by <?= e($creator['name']) ?></h2>
        </div>

        <?php if (empty($videos)): ?>
            <div class="empty-panel">
                <p>No published videos for this creator yet.</p>
                <a href="<?= e(url('creators')) ?>" class="btn btn-outline">Browse Creators</a>
            </div>
        <?php else: ?>
            <div class="videos-grid">
                <?php foreach ($videos as $video): ?>
                    <?php render_video_card($video); ?>
                <?php endforeach; ?>
            </div>
            <?php render_pagination((int)$pagination['page'], (int)$pagination['total_pages'], 'creator/' . $creator['slug']); ?>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
