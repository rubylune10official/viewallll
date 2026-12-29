<?php
$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

if (preg_match('#^/(database|includes|node_modules)(/|$)#', $uri) ||
    preg_match('#^/(\.env|package\.json|package-lock\.json|server\.js|database\.js)$#', $uri)) {
    http_response_code(403);
    exit('Forbidden');
}

$filePath = __DIR__ . $uri;
if ($uri !== '/' && is_file($filePath)) {
    return false;
}

if ($uri === '/sitemap.xml') { require __DIR__ . '/sitemap.php'; exit; }
if (preg_match('#^/admin/?$#', $uri)) { header('Location: /admin/dashboard.php'); exit; }
if (preg_match('#^/creators/?$#', $uri)) { require __DIR__ . '/creators.php'; exit; }
if (preg_match('#^/creator/([^/]+)/?$#', $uri, $m)) { $_GET['slug'] = $m[1]; require __DIR__ . '/creator.php'; exit; }
if (preg_match('#^/categories/?$#', $uri)) { require __DIR__ . '/categories.php'; exit; }
if (preg_match('#^/category/([^/]+)/?$#', $uri, $m)) { $_GET['slug'] = $m[1]; require __DIR__ . '/category.php'; exit; }
if (preg_match('#^/video/([^/]+)/?$#', $uri, $m)) { $_GET['slug'] = $m[1]; require __DIR__ . '/video.php'; exit; }
if (preg_match('#^/search/?$#', $uri)) { require __DIR__ . '/search.php'; exit; }
if ($uri === '/' || $uri === '/index.php') { require __DIR__ . '/index.php'; exit; }

require __DIR__ . '/404.php';