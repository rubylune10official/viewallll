<?php
// view-hub/video.php

require_once __DIR__ . '/includes/api.php';

$slug = trim($_GET['slug'] ?? '');
if ($slug === '') {
    require __DIR__ . '/404.php';
    exit;
}

$res = api_request('GET', '/videos/' . rawurlencode($slug));
if (!$res['success'] || empty($res['data']['video'])) {
    require __DIR__ . '/404.php';
    exit;
}

$video = $res['data']['video'];
$moreFromCreator = $res['data']['more_from_creator'] ?? [];
$relatedVideos = $res['data']['related_videos'] ?? [];

$activeNav = '';
$pageTitle = $video['title'];
$metaDescription = !empty($video['description'])
    ? mb_strimwidth($video['description'], 0, 155, '...')
    : 'Watch ' . $video['title'] . ' by ' . $video['creator_name'] . ' on View Hub.';
$ogImage = $video['thumbnail'];
$ogType = 'video.other';

// Page-specific ad scripts (output in header.php and footer.php)
$extraHeadScripts = '<script data-cfasync="false" src="https://sufae.com/1/cd365681a8f8fb60d70107174e16eb36"></script>';
$extraFooterScripts = '<script data-cfasync="false" src="https://carwheelcn.com/14/0a2aa8e9ab0f7c1a3cf99ce34b0361df"></script>';

require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="watch-layout">
        <div class="watch-primary">
            <!-- Responsive Video Player -->
            <div class="player-wrapper">
                <?php if (!empty($video['is_direct_video'])): ?>
                    <video controls playsinline preload="metadata" poster="<?= e(media_url($video['thumbnail'])) ?>" class="video-player-element">
                        <source src="<?= e($video['embed_url']) ?>">
                        Your browser does not support HTML5 video playback.
                    </video>
                <?php else: ?>
                    <iframe
                        src="<?= e($video['embed_url']) ?>"
                        title="<?= e($video['title']) ?>"
                        loading="lazy"
                        width="100%"
                        height="100%"
                        allow="accelerometer; gyroscope; autoplay; encrypted-media; picture-in-picture; fullscreen;"
                        allowfullscreen
                        class="video-iframe">
                    </iframe>
                <?php endif; ?>
            </div>

            <div class="watch-details">
                <div class="watch-badges">
                    <a href="<?= e(url('category/' . $video['category_slug'])) ?>" class="category-pill">
                        <?= e($video['category_name']) ?>
                    </a>
                    <span class="watch-date">Published <?= e(format_date($video['created_at'])) ?></span>
                </div>

                <h1 class="watch-title"><?= e($video['title']) ?></h1>

                <div class="watch-creator-bar">
                    <a href="<?= e(url('creator/' . $video['creator_slug'])) ?>" class="watch-creator-info">
                        <img src="<?= e(media_url($video['creator_avatar'])) ?>"
                             alt="<?= e($video['creator_name']) ?>"
                             class="creator-avatar-sm">
                        <div>
                            <strong><?= e($video['creator_name']) ?></strong>
                            <span>View Creator Channel</span>
                        </div>
                    </a>
                    <a href="<?= e(url('creator/' . $video['creator_slug'])) ?>" class="btn btn-outline btn-sm">
                        All Videos
                    </a>
                </div>

                <?php if (!empty($video['description'])): ?>
                    <div class="watch-description">
                        <h2>Description</h2>
                        <p><?= nl2br(e($video['description'])) ?></p>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($moreFromCreator)): ?>
                <section class="section-block">
                    <div class="section-header">
                        <h2>More from <?= e($video['creator_name']) ?></h2>
                        <a href="<?= e(url('creator/' . $video['creator_slug'])) ?>" class="section-link">View Profile →</a>
                    </div>
                    <div class="videos-grid videos-grid-compact">
                        <?php foreach ($moreFromCreator as $mv): ?>
                            <?php render_video_card($mv); ?>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>

        <aside class="watch-sidebar">
            <div class="sidebar-box">
                <h2 class="sidebar-title">Related in <?= e($video['category_name']) ?></h2>
                <?php if (empty($relatedVideos)): ?>
                    <p class="empty-msg">No other videos in this category yet.</p>
                <?php else: ?>
                    <div class="related-list">
                        <?php foreach ($relatedVideos as $rv): ?>
                            <a href="<?= e(url('video/' . $rv['slug'])) ?>" class="related-item">
                                <img src="<?= e(media_url($rv['thumbnail'])) ?>" alt="<?= e($rv['title']) ?>" loading="lazy" class="related-thumb">
                                <div class="related-meta">
                                    <h3><?= e($rv['title']) ?></h3>
                                    <span><?= e($rv['creator_name']) ?></span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </aside>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
