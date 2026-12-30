<?php
// view-hub/rss.php

require_once __DIR__ . '/includes/api.php';

header('Content-Type: application/rss+xml; charset=utf-8');
header('Cache-Control: public, max-age=300');

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$scheme = $isHttps ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'viewhub.online';
$origin = $scheme . '://' . $host;

$absUrl = function (string $path) use ($origin): string {
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return $origin . url($path);
};

$absMedia = function (?string $path) use ($origin): string {
    $m = media_url($path);
    if (preg_match('#^https?://#i', $m)) {
        return $m;
    }
    return $origin . $m;
};

$xmlEscape = function (?string $str): string {
    return htmlspecialchars((string)($str ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
};

$cdataSafe = function (string $html): string {
    return str_replace(']]>', ']]]]><![CDATA[>', $html);
};

$mimeFromPath = function (?string $path): string {
    $ext = strtolower(pathinfo((string)$path, PATHINFO_EXTENSION));
    if ($ext === 'png') return 'image/png';
    if ($ext === 'webp') return 'image/webp';
    return 'image/jpeg';
};

$settings = get_site_settings();
$siteName = $settings['site_name'] ?? 'View Hub';
$siteTagline = $settings['site_tagline'] ?? 'Curated Creator Videos & Channels';

// Optional filters: ?creator=slug or ?category=slug
$creatorSlug = trim($_GET['creator'] ?? '');
$categorySlug = trim($_GET['category'] ?? '');

$videos = [];
$page = 1;

if ($creatorSlug !== '') {
    do {
        $res = api_request('GET', '/creators/' . rawurlencode($creatorSlug) . '?page=' . $page . '&limit=48');
        $batch = $res['data']['videos'] ?? [];
        $totalPages = (int)($res['data']['pagination']['total_pages'] ?? 1);
        $videos = array_merge($videos, $batch);
        $page++;
    } while ($page <= $totalPages && $page <= 50);
} elseif ($categorySlug !== '') {
    do {
        $res = api_request('GET', '/categories/' . rawurlencode($categorySlug) . '?page=' . $page . '&limit=48');
        $batch = $res['data']['videos'] ?? [];
        $totalPages = (int)($res['data']['pagination']['total_pages'] ?? 1);
        $videos = array_merge($videos, $batch);
        $page++;
    } while ($page <= $totalPages && $page <= 50);
} else {
    do {
        $res = api_request('GET', '/videos?page=' . $page . '&limit=50');
        $batch = $res['data']['videos'] ?? [];
        $totalPages = (int)($res['data']['pagination']['total_pages'] ?? 1);
        $videos = array_merge($videos, $batch);
        $page++;
    } while ($page <= $totalPages && $page <= 50);
}

$feedSelfUrl = $origin . ($_SERVER['REQUEST_URI'] ?? '/rss.xml');
$lastBuildDate = !empty($videos[0]['created_at'])
    ? gmdate(DATE_RSS, strtotime($videos[0]['created_at']) ?: time())
    : gmdate(DATE_RSS);

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0"
     xmlns:atom="http://www.w3.org/2005/Atom"
     xmlns:media="http://search.yahoo.com/mrss/"
     xmlns:dc="http://purl.org/dc/elements/1.1/">
  <channel>
    <title><?= $xmlEscape($siteName) ?></title>
    <link><?= $xmlEscape($absUrl('')) ?></link>
    <description><?= $xmlEscape($siteTagline) ?></description>
    <language>en</language>
    <lastBuildDate><?= $xmlEscape($lastBuildDate) ?></lastBuildDate>
    <atom:link href="<?= $xmlEscape($feedSelfUrl) ?>" rel="self" type="application/rss+xml" />
<?php foreach ($videos as $v):
    $videoLink = $absUrl('video/' . $v['slug']);
    $imageUrl = $absMedia($v['thumbnail'] ?? '');
    $imageMime = $mimeFromPath($v['thumbnail'] ?? '');
    $pubDate = !empty($v['created_at'])
        ? gmdate(DATE_RSS, strtotime($v['created_at']) ?: time())
        : gmdate(DATE_RSS);
    $descHtml = '<p><img src="' . htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($v['title'], ENT_QUOTES, 'UTF-8') . '" /></p>';
    if (!empty($v['description'])) {
        $descHtml .= '<p>' . nl2br(htmlspecialchars($v['description'], ENT_QUOTES, 'UTF-8')) . '</p>';
    }
?>
    <item>
      <title><?= $xmlEscape($v['title']) ?></title>
      <link><?= $xmlEscape($videoLink) ?></link>
      <guid isPermaLink="true"><?= $xmlEscape($videoLink) ?></guid>
      <pubDate><?= $xmlEscape($pubDate) ?></pubDate>
      <dc:creator><?= $xmlEscape($v['creator_name'] ?? '') ?></dc:creator>
      <category><?= $xmlEscape($v['category_name'] ?? '') ?></category>
      <description><![CDATA[<?= $cdataSafe($descHtml) ?>]]></description>
      <enclosure url="<?= $xmlEscape($imageUrl) ?>" length="0" type="<?= $xmlEscape($imageMime) ?>" />
      <media:content url="<?= $xmlEscape($imageUrl) ?>" medium="image" type="<?= $xmlEscape($imageMime) ?>" />
      <media:thumbnail url="<?= $xmlEscape($imageUrl) ?>" />
    </item>
<?php endforeach; ?>
  </channel>
</rss>
