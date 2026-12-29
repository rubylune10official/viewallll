<?php
// view-hub/index.php

require_once __DIR__ . '/includes/api.php';

$settings = get_site_settings();
$perPage = max(4, (int)($settings['videos_per_page'] ?? 12));
$page = max(1, (int)($_GET['page'] ?? 1));

$featuredRes = api_request('GET', '/videos?featured=1&limit=4');
$creatorsRes = api_request('GET', '/creators');
$categoriesRes = api_request('GET', '/categories');
$latestRes = api_request('GET', '/videos?page=' . $page . '&limit=' . $perPage);

$featuredVideos = $featuredRes['data']['videos'] ?? [];
$creators = $creatorsRes['data'] ?? [];
$categories = $categoriesRes['data'] ?? [];
$latestVideos = $latestRes['data']['videos'] ?? [];
$pagination = $latestRes['data']['pagination'] ?? ['page' => 1, 'total_pages' => 1];

$heroVideo = $featuredVideos[0] ?? ($latestVideos[0] ?? null);
$secondaryFeatured = array_slice($featuredVideos, 1, 3);

$activeNav = 'home';
$pageTitle = '';
$ogImage = $heroVideo['thumbnail'] ?? '';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <!-- A. Featured Videos -->
    <?php if ($heroVideo): ?>
        <section class="section-block featured-section">
            <div class="hero-featured">
                <a href="<?= e(url('video/' . $heroVideo['slug'])) ?>" class="hero-media">
                    <img src="<?= e(media_url($heroVideo['thumbnail'])) ?>"
                         alt="<?= e($heroVideo['title']) ?>"
                         class="hero-thumb">
                    <span class="hero-play">▶ Watch Now</span>
                </a>
                <div class="hero-info">
                    <span class="eyebrow-badge">Featured Video</span>
                    <h1 class="hero-title">
                        <a href="<?= e(url('video/' . $heroVideo['slug'])) ?>"><?= e($heroVideo['title']) ?></a>
                    </h1>
                    <div class="hero-creator">
                        <a href="<?= e(url('creator/' . $heroVideo['creator_slug'])) ?>" class="creator-chip">
                            <img src="<?= e(media_url($heroVideo['creator_avatar'])) ?>" alt="<?= e($heroVideo['creator_name']) ?>" class="creator-avatar-xs">
                            <span><?= e($heroVideo['creator_name']) ?></span>
                        </a>
                        <a href="<?= e(url('category/' . $heroVideo['category_slug'])) ?>" class="category-pill">
                            <?= e($heroVideo['category_name']) ?>
                        </a>
                    </div>
                    <?php if (!empty($heroVideo['description'])): ?>
                        <p class="hero-desc"><?= e(mb_strimwidth($heroVideo['description'], 0, 180, '...')) ?></p>
                    <?php endif; ?>
                    <div class="hero-cta">
                        <a href="<?= e(url('video/' . $heroVideo['slug'])) ?>" class="btn btn-primary">▶ Watch Now</a>
                        <a href="<?= e(url('creator/' . $heroVideo['creator_slug'])) ?>" class="btn btn-outline">Creator Profile</a>
                    </div>
                </div>
            </div>

            <?php if (!empty($secondaryFeatured)): ?>
                <div class="featured-subgrid">
                    <?php foreach ($secondaryFeatured as $fv): ?>
                        <?php render_video_card($fv); ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>

    <!-- B. Creator Profiles -->
    <section class="section-block">
        <div class="section-header">
            <h2>Creator Profiles</h2>
            <a href="<?= e(url('creators')) ?>" class="section-link">All Creators →</a>
        </div>
        <?php if (empty($creators)): ?>
            <div class="empty-panel">
                <p>No active creators available yet.</p>
            </div>
        <?php else: ?>
            <div class="creators-grid mobile-carousel">
                <?php foreach ($creators as $creator): ?>
                    <?php render_creator_card($creator); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- C. Categories -->
    <section class="section-block">
        <div class="section-header">
            <h2>Browse Categories</h2>
            <a href="<?= e(url('categories')) ?>" class="section-link">All Categories →</a>
        </div>
        <?php if (empty($categories)): ?>
            <div class="empty-panel">
                <p>No active categories available yet.</p>
            </div>
        <?php else: ?>
            <div class="categories-grid mobile-carousel">
                <?php foreach ($categories as $category): ?>
                    <?php render_category_card($category); ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- D. Latest Videos -->
    <section class="section-block">
        <div class="section-header">
            <h2>Latest Videos</h2>
        </div>
        <?php if (empty($latestVideos)): ?>
            <div class="empty-panel">
                <p>No published videos available yet.</p>
            </div>
        <?php else: ?>
            <div class="videos-grid">
                <?php foreach ($latestVideos as $video): ?>
                    <?php render_video_card($video); ?>
                <?php endforeach; ?>
            </div>
            <?php render_pagination((int)$pagination['page'], (int)$pagination['total_pages'], ''); ?>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
