<?php
// view-hub/sitemap.php

require_once __DIR__ . '/includes/api.php';

header('Content-Type: application/xml; charset=utf-8');

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$absUrl = function (string $path) use ($scheme, $host): string {
    return $scheme . '://' . $host . url($path);
};

$xmlEscape = function (string $str): string {
    return htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
};

$urls = [
    ['loc' => $absUrl(''), 'priority' => '1.0', 'changefreq' => 'daily'],
    ['loc' => $absUrl('creators'), 'priority' => '0.8', 'changefreq' => 'weekly'],
    ['loc' => $absUrl('categories'), 'priority' => '0.8', 'changefreq' => 'weekly']
];

// Active creators
$creatorsRes = api_request('GET', '/creators');
if ($creatorsRes['success'] && is_array($creatorsRes['data'])) {
    foreach ($creatorsRes['data'] as $c) {
        $urls[] = [
            'loc' => $absUrl('creator/' . $c['slug']),
            'priority' => '0.8',
            'changefreq' => 'weekly'
        ];
    }
}

// Active categories
$categoriesRes = api_request('GET', '/categories');
if ($categoriesRes['success'] && is_array($categoriesRes['data'])) {
    foreach ($categoriesRes['data'] as $cat) {
        $urls[] = [
            'loc' => $absUrl('category/' . $cat['slug']),
            'priority' => '0.8',
            'changefreq' => 'weekly'
        ];
    }
}

// Published videos (paginate through all pages)
$page = 1;
do {
    $videosRes = api_request('GET', '/videos?page=' . $page . '&limit=50');
    $videos = $videosRes['data']['videos'] ?? [];
    $totalPages = (int)($videosRes['data']['pagination']['total_pages'] ?? 1);

    foreach ($videos as $v) {
        $entry = [
            'loc' => $absUrl('video/' . $v['slug']),
            'priority' => '0.9',
            'changefreq' => 'monthly'
        ];
        if (!empty($v['created_at'])) {
            $ts = strtotime($v['created_at']);
            if ($ts) {
                $entry['lastmod'] = date('Y-m-d', $ts);
            }
        }
        $urls[] = $entry;
    }
    $page++;
} while ($page <= $totalPages && $page <= 100);

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $u): ?>
  <url>
    <loc><?= $xmlEscape($u['loc']) ?></loc>
<?php if (!empty($u['lastmod'])): ?>
    <lastmod><?= $xmlEscape($u['lastmod']) ?></lastmod>
<?php endif; ?>
    <changefreq><?= $xmlEscape($u['changefreq']) ?></changefreq>
    <priority><?= $xmlEscape($u['priority']) ?></priority>
  </url>
<?php endforeach; ?>
</urlset>