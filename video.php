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

$embedUrl = $video['embed_url'] ?? '';
$ext = strtolower(pathinfo((string)(parse_url($embedUrl, PHP_URL_PATH) ?? ''), PATHINFO_EXTENSION));
$mimeMap = [
    'mp4'  => 'video/mp4',
    'm4v'  => 'video/mp4',
    'webm' => 'video/webm',
    'ogg'  => 'video/ogg',
    'ogv'  => 'video/ogg',
    'm3u8' => 'application/x-mpegURL',
];
$videoMime = $mimeMap[$ext] ?? '';

$activeNav = '';
$pageTitle = $video['title'];
$metaDescription = !empty($video['description'])
    ? mb_strimwidth($video['description'], 0, 155, '...')
    : 'Watch ' . $video['title'] . ' by ' . $video['creator_name'] . ' on View Hub.';
$ogImage = $video['thumbnail'];
$ogType = 'video.other';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <a href="<?= e(url('')) ?>">Home</a>
        <span>/</span>
        <a href="<?= e(url('category/' . $video['category_slug'])) ?>"><?= e($video['category_name']) ?></a>
        <span>/</span>
        <span><?= e(mb_strimwidth($video['title'], 0, 50, '...')) ?></span>
    </nav>

    <div class="watch-layout" id="watchLayout">
        <div class="watch-primary">
            <!-- Responsive Cross-Device Video Player -->
            <div class="player-wrapper">
                <?php if (!empty($video['is_direct_video'])): ?>
                    <video
                        id="html5VideoPlayer"
                        data-src="<?= e($embedUrl) ?>"
                        controls
                        playsinline
                        webkit-playsinline
                        preload="metadata"
                        poster="<?= e(media_url($video['thumbnail'])) ?>"
                        class="video-player-element">
                        <?php if ($ext !== 'm3u8'): ?>
                            <source src="<?= e($embedUrl) ?>"<?= $videoMime ? ' type="' . e($videoMime) . '"' : '' ?>>
                        <?php endif; ?>
                        Your browser does not support HTML5 video playback.
                    </video>
                    <div id="playerErrorOverlay" class="player-error-overlay" hidden>
                        <p>This video could not be loaded on your connection or browser.</p>
                        <button type="button" id="playerRetryBtn" class="btn btn-primary btn-sm">Retry Playback</button>
                    </div>
                <?php else: ?>
                    <iframe
                        src="<?= e($embedUrl) ?>"
                        title="<?= e($video['title']) ?>"
                        width="100%"
                        height="100%"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"
                        allowfullscreen
                        webkitallowfullscreen
                        mozallowfullscreen
                        class="video-iframe">
                    </iframe>
                <?php endif; ?>
            </div>

            <div class="watch-details">
                <div class="watch-top-row">
                    <div class="watch-badges">
                        <a href="<?= e(url('category/' . $video['category_slug'])) ?>" class="category-pill">
                            <?= e($video['category_name']) ?>
                        </a>
                        <span class="watch-date">Published <?= e(format_date($video['created_at'])) ?></span>
                    </div>

                    <div class="watch-actions">
                        <button type="button"
                                id="shareVideoBtn"
                                data-title="<?= e($video['title']) ?>"
                                class="btn btn-outline btn-sm">
                            Share
                        </button>
                        <button type="button"
                                id="theaterToggleBtn"
                                aria-pressed="false"
                                class="btn btn-outline btn-sm theater-btn">
                            Theater Mode
                        </button>
                    </div>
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
                        <div id="watchDescContent" class="watch-description-content">
                            <?= nl2br(e($video['description'])) ?>
                        </div>
                        <button type="button" id="descToggleBtn" class="desc-toggle-btn" aria-expanded="false" hidden>
                            Show more
                        </button>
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
                                <div class="related-thumb-wrap">
                                    <img src="<?= e(media_url($rv['thumbnail'])) ?>" alt="<?= e($rv['title']) ?>" loading="lazy" class="related-thumb">
                                </div>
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
