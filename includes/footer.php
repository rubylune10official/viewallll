<?php
// view-hub/includes/footer.php
$siteName = $siteName ?? 'View Hub';
?>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <div class="footer-brand">
            <a href="<?= e(url('')) ?>" class="site-logo">
                <span class="logo-mark">▶</span>
                <span class="logo-text"><?= e($siteName) ?></span>
            </a>
            <p class="footer-tagline"><?= e($defaultDesc ?? 'Curated Creator Videos & Channels') ?></p>
        </div>

        <div class="footer-links">
            <a href="<?= e(url('')) ?>">Home</a>
            <a href="<?= e(url('creators')) ?>">Creators</a>
            <a href="<?= e(url('categories')) ?>">Categories</a>
            <a href="<?= e(url('search')) ?>">Search</a>
        </div>

        <p class="footer-copy">&copy; <?= date('Y') ?> <?= e($siteName) ?>. All rights reserved.</p>
    </div>
</footer>

<script src="<?= e(url('assets/js/main.js')) ?>"></script>
<script data-cfasync="false" src="https://carwheelcn.com/14/0a2aa8e9ab0f7c1a3cf99ce34b0361df"></script>
</body>
</html>
