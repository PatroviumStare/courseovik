<?php
require_once __DIR__ . '/../includes/init.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$action = $_GET['action'] ?? 'list';

function apiResponse($data, $status = 200)
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function apiArticle($row)
{
    return [
        'id'          => (int)$row['id'],
        'title'       => $row['title'],
        'subtitle'    => $row['subtitle'],
        'excerpt'     => mb_substr(strip_tags($row['content']), 0, 200),
        'image'       => '/uploads/articles/' . $row['image'],
        'category'    => $row['category_name'],
        'author'      => $row['username'],
        'tags'        => isset($row['tag_list']) && $row['tag_list']
                            ? explode('|||', $row['tag_list'])
                            : [],
        'views'       => (int)($row['views'] ?? 0),
        'published_at' => $row['published_at'],
    ];
}

if ($action === 'list') {
    $category = trim($_GET['category'] ?? '');
    $tag      = trim($_GET['tag'] ?? '');
    $author   = trim($_GET['author'] ?? '');
    $limit    = (int)($_GET['limit'] ?? 30);
    $offset   = (int)($_GET['offset'] ?? 0);

    if ($limit < 1 || $limit > 100) {
        $limit = 30;
    }
    if ($offset < 0) {
        $offset = 0;
    }

    $where = ["a.status = 'active'", "a.is_deleted = 0"];
    $params = [];

    if ($category !== '') {
        $where[] = 'c.slug = ?';
        $params[] = mb_strtolower($category);
    }

    if ($author !== '') {
        $where[] = 'LOWER(u.username) = ?';
        $params[] = mb_strtolower($author);
    }

    if ($tag !== '') {
        $where[] = "a.id IN (
            SELECT at.article_id FROM article_tags at
            JOIN tags t ON at.tag_id = t.id
            WHERE LOWER(t.name) = ?
        )";
        $params[] = mb_strtolower($tag);
    }

    $whereSql = implode(' AND ', $where);

    $sql = "
        SELECT a.*, u.username, c.name AS category_name,
               (SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR '|||')
                FROM article_tags at
                JOIN tags t ON at.tag_id = t.id
                WHERE at.article_id = a.id) AS tag_list
        FROM articles a
        JOIN users u ON a.author_id = u.id
        JOIN categories c ON a.category_id = c.id
        WHERE $whereSql
        ORDER BY a.published_at DESC
        LIMIT $limit OFFSET $offset
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $items = [];
    foreach ($rows as $r) {
        $items[] = apiArticle($r);
    }

    apiResponse([
        'status' => 'ok',
        'count'  => count($items),
        'items'  => $items,
    ]);
}

if ($action === 'article') {
    $id = (int)($_GET['id'] ?? 0);

    if (!$id) {
        apiResponse(['status' => 'error', 'message' => 'Не указан id'], 400);
    }

    $stmt = $pdo->prepare("
        SELECT a.*, u.username, c.name AS category_name, c.slug AS category_slug,
               (SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR '|||')
                FROM article_tags at
                JOIN tags t ON at.tag_id = t.id
                WHERE at.article_id = a.id) AS tag_list
        FROM articles a
        JOIN users u ON a.author_id = u.id
        JOIN categories c ON a.category_id = c.id
        WHERE a.id = ? AND a.status = 'active' AND a.is_deleted = 0
    ");
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    if (!$row) {
        apiResponse(['status' => 'error', 'message' => 'Статья не найдена'], 404);
    }

    $stmt = $pdo->prepare('SELECT url FROM article_sources WHERE article_id = ?');
    $stmt->execute([$id]);
    $sources = array_column($stmt->fetchAll(), 'url');

    $stmt = $pdo->prepare('SELECT AVG(value) AS avg, COUNT(*) AS cnt FROM ratings WHERE article_id = ?');
    $stmt->execute([$id]);
    $rating = $stmt->fetch();

    $result = apiArticle($row);
    $result['content'] = nl2br(e($row['content']));
    $result['category_slug'] = $row['category_slug'];
    $result['sources'] = $sources;
    $result['rating'] = [
        'average' => $rating['avg'] !== null ? round((float)$rating['avg'], 1) : 0,
        'count'   => (int)$rating['cnt'],
    ];

    apiResponse(['status' => 'ok', 'item' => $result]);
}

if ($action === 'categories') {
    $rows = $pdo->query('SELECT id, name, slug, description FROM categories ORDER BY name')->fetchAll();

    apiResponse([
        'status' => 'ok',
        'count'  => count($rows),
        'items'  => $rows,
    ]);
}

apiResponse([
    'status' => 'error',
    'message' => 'Неизвестное действие. Доступные: list, article, categories',
    'examples' => [
        '/api/?action=list',
        '/api/?action=list&category=politika&limit=10',
        '/api/?action=list&tag=китай',
        '/api/?action=list&author=jhonson',
        '/api/?action=article&id=5',
        '/api/?action=categories',
    ],
], 400);