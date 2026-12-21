<?php
require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/rss+xml; charset=utf-8');

$stmt = $pdo->query("
    SELECT a.id, a.title, a.subtitle, a.content, a.published_at, a.created_at,
           u.username, c.name AS category_name
    FROM articles a
    JOIN users u ON a.author_id = u.id
    JOIN categories c ON a.category_id = c.id
    WHERE a.status = 'active' AND a.is_deleted = 0
    ORDER BY a.published_at DESC
    LIMIT 30
");
$articles = $stmt->fetchAll();

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$baseUrl = $scheme . '://' . $host;

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>Новостной портал</title>
        <link><?= e($baseUrl) ?>/home/</link>
        <description>Последние публикации новостного портала</description>
        <language>ru</language>
        <lastBuildDate><?= date(DATE_RSS) ?></lastBuildDate>
        <atom:link href="<?= e($baseUrl) ?>/rss/" rel="self" type="application/rss+xml"/>
        <?php foreach ($articles as $art): ?>
            <?php
            $link = $baseUrl . '/article/?id=' . (int)$art['id'];
            $pubDate = date(DATE_RSS, strtotime($art['published_at'] ?? $art['created_at']));
            $description = $art['subtitle'] ?: mb_substr(strip_tags($art['content']), 0, 300);
            ?>
            <item>
                <title><?= e($art['title']) ?></title>
                <link><?= e($link) ?></link>
                <guid isPermaLink="true"><?= e($link) ?></guid>
                <pubDate><?= e($pubDate) ?></pubDate>
                <category><?= e($art['category_name']) ?></category>
                <author>noreply@<?= e($host) ?> (<?= e($art['username']) ?>)</author>
                <description><?= e($description) ?></description>
            </item>
        <?php endforeach; ?>
    </channel>
</rss>