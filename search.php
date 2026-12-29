<?php
// view-hub/search.php

require_once __DIR__ . '/includes/api.php';

$q = trim($_GET['q'] ?? '');
$results = ['videos' => [], 'creators' => [], 'categories' => []];

if ($q !== '') {
    $res = api_request('GET', '/search?q=' . rawurlencode($q));
    if ($res['success'] && is_array($res['data'])) {
        $results = $res['data'];
    }
}

$videos = $results['videos'] ?? [];
$creators = $results['creators'] ?? [];
$categories = $results['categories'] ?? [];
$totalFound = count($videos) + count($creators) + count($categories);

$activeNav = '';
$pageTitle = $q !== '' ? 'Search: ' . $q : 'Search';
$metaDescription = 'Search videos, creators, and categories on View Hub.';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <a href="<?= e(url('')) ?>">Home</a>
        <span>/</span>
        <span>Search</span>
    </nav>

    <div class="page-banner">
        <h1>Search</h1>
        <form action="<?= e(url('search')) ?>" method="GET" class="search-page-form">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search video titles, creator names, or categories..." aria-label="Search query" autofocus>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>
        <?php if ($q !== ''): ?>
            <p class="search-summary">
                Showing <strong><?= $totalFound ?></strong> result(s) for "<strong><?= e($q) ?></strong>"
            </p>
        <?php endif; ?>
    </div>

    <?php if ($q === ''): ?>
        <div class="empty-panel">
            <p>Enter a keyword above to search videos, creators, and categories.</p>
        </div>
    <?php elseif ($totalFound === 0): ?>
        <div class="empty-panel">
            <p>No matching videos, creators, or categories found for "<?= e($q) ?>".</p>
            <a href="<?= e(url('')) ?>" class="btn btn-outline">Back to Home</a>
        </div>
    <?php else: ?>
        <?php if (!empty($creators)): ?>
            <section class="section-block">
                <div class="section-header"><h2>Matching Creators (<?= count($creators) ?>)</h2></div>
                <div class="creators-grid">
                    <?php foreach ($creators as $c): ?>
                        <?php render_creator_card($c); ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($categories)): ?>
            <section class="section-block">
                <div class="section-header"><h2>Matching Categories (<?= count($categories) ?>)</h2></div>
                <div class="categories-grid">
                    <?php foreach ($categories as $cat): ?>
                        <?php render_category_card($cat); ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <?php if (!empty($videos)): ?>
            <section class="section-block">
                <div class="section-header"><h2>Matching Videos (<?= count($videos) ?>)</h2></div>
                <div class="videos-grid">
                    <?php foreach ($videos as $v): ?>
                        <?php render_video_card($v); ?>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
