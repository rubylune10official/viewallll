<?php
// view-hub/creators.php

require_once __DIR__ . '/includes/api.php';

$res = api_request('GET', '/creators');
$creators = $res['data'] ?? [];

$activeNav = 'creators';
$pageTitle = 'Creators';
$metaDescription = 'Explore all active video creators on View Hub.';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <a href="<?= e(url('')) ?>">Home</a>
        <span>/</span>
        <span>Creators</span>
    </nav>

    <div class="page-banner">
        <h1>Creators</h1>
        <p>Discover channels and watch videos from our featured creators.</p>
    </div>

    <?php if (empty($creators)): ?>
        <div class="empty-panel">
            <p>No creators have been published yet.</p>
            <a href="<?= e(url('')) ?>" class="btn btn-outline">Back to Home</a>
        </div>
    <?php else: ?>
        <div class="creators-grid">
            <?php foreach ($creators as $creator): ?>
                <?php render_creator_card($creator); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
