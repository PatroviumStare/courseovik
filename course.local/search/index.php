<?php
require_once __DIR__ . '/../includes/init.php';

$q = trim($_GET['q'] ?? '');
$parsed = parseSearchQuery($q);

$where = ["a.status = 'active'", "a.is_deleted = 0"];
$params = [];

if (!empty($parsed['tags'])) {
    $ph = implode(',', array_fill(0, count($parsed['tags']), '?'));
    $where[] = "a.id IN (
        SELECT at.article_id FROM article_tags at
        JOIN tags t ON at.tag_id = t.id
        WHERE LOWER(t.name) IN ($ph)
    )";
    $params = array_merge($params, $parsed['tags']);
}

if (!empty($parsed['authors'])) {
    $ph = implode(',', array_fill(0, count($parsed['authors']), '?'));
    $where[] = "LOWER(u.username) IN ($ph)";
    $params = array_merge($params, $parsed['authors']);
}

foreach ($parsed['dates'] as $date) {
    $ts = DateTime::createFromFormat('d.m.Y', $date);
    if ($ts) {
        $where[] = "DATE(a.published_at) = ?";
        $params[] = $ts->format('Y-m-d');
    }
}

foreach ($parsed['text'] as $token) {
    $where[] = "(LOWER(a.title) LIKE ? OR LOWER(c.name) LIKE ? OR LOWER(a.content) LIKE ?)";
    $like = '%' . mb_strtolower($token) . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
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
    LIMIT 30
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$articles = $stmt->fetchAll();

$pageTitle = 'Поиск';
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="mb-3">Поиск</h1>

<form method="get" class="mb-4">
    <div class="input-group">
        <input type="search" name="q" class="form-control"
               placeholder="#тег @автор дд.мм.гггг политика"
               value="<?= e($q) ?>">
        <button class="btn btn-primary" type="submit">Найти</button>
    </div>
    <div class="form-text">
        Синтаксис: <code>#тег</code>, <code>@автор</code>, <code>дд.мм.гггг</code>,
        название категории или слово из текста. Условия объединяются через пробел или <code>+</code>.
    </div>
</form>

<?php if ($q === ''): ?>
    <div class="text-muted">Введите поисковый запрос.</div>
<?php elseif (empty($articles)): ?>
    <div class="alert alert-info">Ничего не найдено.</div>
<?php else: ?>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
        <?php foreach ($articles as $art): ?>
            <?php $tags = splitTags($art['tag_list']); ?>
            <div class="col">
                <div class="card article-card h-100">
                    <a href="/article/?id=<?= (int)$art['id'] ?>">
                        <img src="/uploads/articles/<?= e($art['image']) ?>" class="card-img-top" alt="">
                    </a>
                    <div class="card-body d-flex flex-column">
                        <span class="badge bg-secondary align-self-start mb-2">
                            <?= e($art['category_name']) ?>
                        </span>
                        <h5 class="card-title">
                            <a href="/article/?id=<?= (int)$art['id'] ?>"
                               class="text-decoration-none text-dark">
                                <?= e($art['title']) ?>
                            </a>
                        </h5>
                        <p class="card-text small text-muted">
                            <?= e(mb_substr(strip_tags($art['content']), 0, 140)) ?>…
                        </p>
                        <div class="mt-auto">
                            <a href="/profile/?id=<?= (int)$art['author_id'] ?>"
                               class="small text-decoration-none">
                                <?= e($art['username']) ?>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>