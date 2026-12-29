<?php
// view-hub/404.php

http_response_code(404);
require_once __DIR__ . '/includes/api.php';

$pageTitle = '404 Not Found';
$metaDescription = 'The requested creator, category, or video could not be found.';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <section class="not-found-box">
        <span class="not-found-code">404</span>
        <h1>Page Not Found</h1>
        <p>The video, creator, or category you are looking for does not exist or is no longer available.</p>
        <div class="not-found-actions">
            <a href="<?= e(url('')) ?>" class="btn btn-primary">Go to Homepage</a>
            <a href="<?= e(url('creators')) ?>" class="btn btn-outline">Browse Creators</a>
            <a href="<?= e(url('categories')) ?>" class="btn btn-outline">Browse Categories</a>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>