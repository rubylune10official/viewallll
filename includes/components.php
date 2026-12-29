<?php
// view-hub/includes/components.php

function render_video_card(array $v): void
{
    ?>
    <article class="video-card">
        <a href="<?= e(url('video/' . $v['slug'])) ?>" class="video-thumb-wrap">
            <img src="<?= e(media_url($v['thumbnail'])) ?>"
                 alt="<?= e($v['title']) ?>"
                 loading="lazy"
                 class="video-thumb">
            <span class="play-badge" aria-hidden="true">▶</span>
        </a>
        <div class="video-card-body">
            <a href="<?= e(url('creator/' . $v['creator_slug'])) ?>" class="video-creator-avatar-link" title="<?= e($v['creator_name']) ?>">
                <img src="<?= e(media_url($v['creator_avatar'])) ?>"
                     alt="<?= e($v['creator_name']) ?>"
                     loading="lazy"
                     class="creator-avatar-xs">
            </a>
            <div class="video-card-meta">
                <h3 class="video-card-title">
                    <a href="<?= e(url('video/' . $v['slug'])) ?>"><?= e($v['title']) ?></a>
                </h3>
                <div class="video-card-sub">
                    <a href="<?= e(url('creator/' . $v['creator_slug'])) ?>" class="creator-link"><?= e($v['creator_name']) ?></a>
                    <span class="dot">•</span>
                    <a href="<?= e(url('category/' . $v['category_slug'])) ?>" class="category-pill"><?= e($v['category_name']) ?></a>
                </div>
            </div>
        </div>
    </article>
    <?php
}

function render_creator_card(array $c): void
{
    $count = (int)($c['video_count'] ?? 0);
    ?>
    <article class="creator-card">
        <a href="<?= e(url('creator/' . $c['slug'])) ?>" class="creator-card-top">
            <img src="<?= e(media_url($c['profile_picture'])) ?>"
                 alt="<?= e($c['name']) ?>"
                 loading="lazy"
                 class="creator-avatar-md">
            <h3 class="creator-card-name"><?= e($c['name']) ?></h3>
            <span class="creator-card-count"><?= $count ?> Published <?= $count === 1 ? 'Video' : 'Videos' ?></span>
        </a>
        <a href="<?= e(url('creator/' . $c['slug'])) ?>" class="btn btn-outline btn-sm btn-block">View Profile</a>
    </article>
    <?php
}

function render_category_card(array $cat): void
{
    $count = (int)($cat['video_count'] ?? 0);
    ?>
    <a href="<?= e(url('category/' . $cat['slug'])) ?>" class="category-card">
        <?php if (!empty($cat['thumbnail'])): ?>
            <img src="<?= e(media_url($cat['thumbnail'])) ?>"
                 alt="<?= e($cat['name']) ?>"
                 loading="lazy"
                 class="category-card-bg">
        <?php endif; ?>
        <div class="category-card-overlay">
            <h3 class="category-card-name"><?= e($cat['name']) ?></h3>
            <span class="category-card-count"><?= $count ?> <?= $count === 1 ? 'Video' : 'Videos' ?></span>
        </div>
    </a>
    <?php
}

function render_pagination(int $currentPage, int $totalPages, string $basePath): void
{
    if ($totalPages <= 1) return;
    $sep = strpos($basePath, '?') !== false ? '&' : '?';
    ?>
    <nav class="pagination" aria-label="Pagination">
        <?php if ($currentPage > 1): ?>
            <a href="<?= e(url($basePath . $sep . 'page=' . ($currentPage - 1))) ?>" class="page-btn">← Previous</a>
        <?php endif; ?>

        <span class="page-info">Page <?= $currentPage ?> of <?= $totalPages ?></span>

        <?php if ($currentPage < $totalPages): ?>
            <a href="<?= e(url($basePath . $sep . 'page=' . ($currentPage + 1))) ?>" class="page-btn">Next →</a>
        <?php endif; ?>
    </nav>
    <?php
}
