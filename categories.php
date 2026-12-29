<?php
// view-hub/categories.php

require_once __DIR__ . '/includes/api.php';

$res = api_request('GET', '/categories');
$categories = $res['data'] ?? [];

$activeNav = 'categories';
$pageTitle = 'Categories';
$metaDescription = 'Browse all video categories on View Hub.';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <a href="<?= e(url('')) ?>">Home</a>
        <span>/</span>
        <span>Categories</span>
    </nav>

    <div class="page-banner">
        <h1>Categories</h1>
        <p>Explore videos organized by topic and genre.</p>
    </div>

    <?php if (empty($categories)): ?>
        <div class="empty-panel">
            <p>No active categories available yet.</p>
            <a href="<?= e(url('')) ?>" class="btn btn-outline">Back to Home</a>
        </div>
    <?php else: ?>
        <div class="categories-grid">
            <?php foreach ($categories as $category): ?>
                <?php render_category_card($category); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
