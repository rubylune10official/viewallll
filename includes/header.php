<?php
// view-hub/includes/header.php

require_once __DIR__ . '/api.php';
require_once __DIR__ . '/components.php';

$siteSettings = get_site_settings();
$siteName = $siteSettings['site_name'] ?? 'View Hub';
$defaultDesc = $siteSettings['site_tagline'] ?? 'Curated Creator Videos & Channels';

$metaTitle = !empty($pageTitle) ? ($pageTitle . ' — ' . $siteName) : ($siteName . ' — ' . $defaultDesc);
$metaDesc = !empty($metaDescription) ? $metaDescription : $defaultDesc;
$activeNav = $activeNav ?? '';
$searchQuery = trim($_GET['q'] ?? '');

// Build absolute URL for Open Graph
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$currentUrl = $scheme . '://' . $host . ($_SERVER['REQUEST_URI'] ?? '/');
$ogImageUrl = !empty($ogImage) ? ($scheme . '://' . $host . media_url($ogImage)) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($metaTitle) ?></title>
    <meta name="description" content="<?= e($metaDesc) ?>">
    <link rel="canonical" href="<?= e($currentUrl) ?>">

    <!-- Open Graph -->
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:title" content="<?= e($metaTitle) ?>">
    <meta property="og:description" content="<?= e($metaDesc) ?>">
    <meta property="og:type" content="<?= e($ogType ?? 'website') ?>">
    <meta property="og:url" content="<?= e($currentUrl) ?>">
    <?php if ($ogImageUrl): ?>
        <meta property="og:image" content="<?= e($ogImageUrl) ?>">
    <?php endif; ?>

    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <script data-cfasync="false" src="https://sufae.com/1/cd365681a8f8fb60d70107174e16eb36"></script>
    <?php if (!empty($extraHeadScripts)) echo $extraHeadScripts . "\n"; ?>
    
</head>
<body>
    <script data-cfasync="false" src="https://carwheelcn.com/14/0a2aa8e9ab0f7c1a3cf99ce34b0361df"></script>
<header class="site-header">
    <div class="container header-inner">
        <a href="<?= e(url('')) ?>" class="site-logo">
            <span class="logo-mark">▶</span>
            <span class="logo-text"><?= e($siteName) ?></span>
        </a>

        <nav class="main-nav" id="mainNav" aria-label="Primary Navigation">
            <a href="<?= e(url('')) ?>" class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>">Home</a>
            <a href="<?= e(url('creators')) ?>" class="nav-link <?= $activeNav === 'creators' ? 'active' : '' ?>">Creators</a>
            <a href="<?= e(url('categories')) ?>" class="nav-link <?= $activeNav === 'categories' ? 'active' : '' ?>">Categories</a>
        </nav>

        <div class="header-actions">
            <form action="<?= e(url('search')) ?>" method="GET" class="header-search" role="search">
                <input type="search" name="q" value="<?= e($searchQuery) ?>"
                       placeholder="Search videos, creators, categories..."
                       aria-label="Search">
                <button type="submit" aria-label="Search" class="search-btn">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </button>
            </form>

            <button type="button" class="mobile-toggle" id="mobileNavToggle" aria-label="Toggle Menu" aria-expanded="false">
                ☰
            </button>
        </div>
    </div>

    <div class="mobile-drawer" id="mobileDrawer">
        <form action="<?= e(url('search')) ?>" method="GET" class="mobile-search" role="search">
            <input type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="Search videos, creators...">
            <button type="submit" class="btn btn-primary btn-sm">Go</button>
        </form>
        <a href="<?= e(url('')) ?>" class="drawer-link <?= $activeNav === 'home' ? 'active' : '' ?>">Home</a>
        <a href="<?= e(url('creators')) ?>" class="drawer-link <?= $activeNav === 'creators' ? 'active' : '' ?>">Creators</a>
        <a href="<?= e(url('categories')) ?>" class="drawer-link <?= $activeNav === 'categories' ? 'active' : '' ?>">Categories</a>
    </div>
</header>

<main class="site-main">
