<?php
// view-hub/includes/footer.php
$siteName = $siteName ?? 'View Hub';
$jsVer = @filemtime(dirname(__DIR__) . '/assets/js/main.js') ?: '2';
?>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <div class="footer-brand">
            <a href="<?= e(url('')) ?>" class="site-logo">
                <span class="logo-mark" aria-hidden="true">▶</span>
                <span class="logo-text"><?= e($siteName) ?></span>
            </a>
            <p class="footer-tagline"><?= e($defaultDesc ?? 'Curated Creator Videos & Channels') ?></p>
        </div>

        <nav class="footer-links" aria-label="Footer Navigation">
            <a href="<?= e(url('')) ?>">Home</a>
            <a href="<?= e(url('creators')) ?>">Creators</a>
            <a href="<?= e(url('categories')) ?>">Categories</a>
            <a href="<?= e(url('search')) ?>">Search</a>
        </nav>

        <p class="footer-copy">&copy; <?= date('Y') ?> <?= e($siteName) ?>. All rights reserved.</p>
    </div>
</footer>

<script src="<?= e(url('assets/js/main.js?v=' . $jsVer)) ?>"></script>
</body>
</html>
