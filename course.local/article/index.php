<?php
require_once __DIR__ . '/../includes/init.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if (!$id) {
    http_response_code(404);
    include $_SERVER['DOCUMENT_ROOT'] . '/404.php';
    exit;
}

$stmt = $pdo->prepare("
    SELECT a.*, u.username, u.avatar, c.name AS category_name
    FROM articles a
    JOIN users u ON a.author_id = u.id
    JOIN categories c ON a.category_id = c.id
    WHERE a.id = ? AND a.is_deleted = 0
");
$stmt->execute([$id]);
$article = $stmt->fetch();

if (!$article) {
    http_response_code(404);
    include $_SERVER['DOCUMENT_ROOT'] . '/404.php';
    exit;
}

$user = currentUser();
$canView = $article['status'] === 'active'
    || ($user && ($user['id'] == $article['author_id'] || hasRole(['admin', 'moderator'])));

if (!$canView) {
    http_response_code(404);
    include $_SERVER['DOCUMENT_ROOT'] . '/404.php';
    exit;
}

if ($article['status'] === 'active') {
    $pdo->prepare('UPDATE articles SET views = views + 1 WHERE id = ?')->execute([$id]);
    if ($user) {
        $pdo->prepare('INSERT INTO article_views (article_id, user_id) VALUES (?, ?)')
            ->execute([$id, $user['id']]);
    }
}

$stmt = $pdo->prepare('SELECT url FROM article_sources WHERE article_id = ?');
$stmt->execute([$id]);
$sources = array_column($stmt->fetchAll(), 'url');

$stmt = $pdo->prepare(
    'SELECT t.name FROM article_tags at
     JOIN tags t ON at.tag_id = t.id
     WHERE at.article_id = ?'
);
$stmt->execute([$id]);
$tagNames = array_column($stmt->fetchAll(), 'name');

$stmt = $pdo->prepare('SELECT AVG(value) AS avg, COUNT(*) AS cnt FROM ratings WHERE article_id = ?');
$stmt->execute([$id]);
$ratingInfo = $stmt->fetch();

$userRating = null;
if ($user) {
    $stmt = $pdo->prepare('SELECT value FROM ratings WHERE article_id = ? AND user_id = ?');
    $stmt->execute([$id, $user['id']]);
    $val = $stmt->fetchColumn();
    $userRating = $val !== false ? (float) $val : null;
}

$isSubscribed = false;
if ($user && $user['id'] != $article['author_id']) {
    $stmt = $pdo->prepare(
        'SELECT id FROM subscriptions
         WHERE subscriber_id = ? AND target_type = "author" AND target_id = ?'
    );
    $stmt->execute([$user['id'], $article['author_id']]);
    $isSubscribed = (bool) $stmt->fetch();
}

$hasActiveReport = false;
if ($user) {
    $hasActiveReport = userHasActiveReport($id, $user['id']);
}

$cSort = $_GET['csort'] ?? 'date';
$cOrder = $cSort === 'likes'
    ? 'likes DESC, c.created_at DESC'
    : 'c.created_at DESC';

$stmt = $pdo->prepare("
    SELECT c.*, u.username, u.avatar,
           (SELECT COUNT(*) FROM comment_likes WHERE comment_id = c.id) AS likes,
           (SELECT COUNT(*) FROM comment_likes WHERE comment_id = c.id AND user_id = ?) AS user_liked
    FROM comments c
    JOIN users u ON c.user_id = u.id
    WHERE c.article_id = ? AND c.is_deleted = 0
    ORDER BY $cOrder
");
$stmt->execute([$user['id'] ?? 0, $id]);
$comments = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'comment' && $user) {
        $text = trim($_POST['text'] ?? '');
        if (mb_strlen($text) >= 2) {
            $pdo->prepare('INSERT INTO comments (article_id, user_id, text) VALUES (?, ?, ?)')
                ->execute([$id, $user['id'], $text]);
        }
        redirect('/article/?id=' . $id);
    }

    if ($action === 'rate' && $user) {
        $value = (float) ($_POST['value'] ?? 0);
        if ($value >= 1 && $value <= 5) {
            $pdo->prepare(
                'INSERT INTO ratings (article_id, user_id, value)
                 VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE value = VALUES(value)'
            )->execute([$id, $user['id'], $value]);
        }
        redirect('/article/?id=' . $id);
    }

    if ($action === 'subscribe' && $user) {
        if ($isSubscribed) {
            $pdo->prepare(
                'DELETE FROM subscriptions
                 WHERE subscriber_id = ? AND target_type = "author" AND target_id = ?'
            )->execute([$user['id'], $article['author_id']]);
        } else {
            $pdo->prepare(
                'INSERT IGNORE INTO subscriptions (subscriber_id, target_type, target_id)
                 VALUES (?, "author", ?)'
            )->execute([$user['id'], $article['author_id']]);
        }
        redirect('/article/?id=' . $id);
    }

    if ($action === 'report' && $user) {
        $reason = trim($_POST['reason'] ?? '');
        if (mb_strlen($reason) >= 5) {
            if (userHasActiveReport($id, $user['id'])) {
                redirect('/article/?id=' . $id . '&already_reported=1');
            }
            $pdo->prepare('INSERT INTO reports (article_id, user_id, reason) VALUES (?, ?, ?)')
                ->execute([$id, $user['id'], $reason]);
        }
        redirect('/article/?id=' . $id . '&reported=1');
    }

    if ($action === 'like_comment' && $user) {
        $commentId = (int) ($_POST['comment_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT 1 FROM comment_likes WHERE comment_id = ? AND user_id = ?');
        $stmt->execute([$commentId, $user['id']]);
        if ($stmt->fetch()) {
            $pdo->prepare('DELETE FROM comment_likes WHERE comment_id = ? AND user_id = ?')
                ->execute([$commentId, $user['id']]);
        } else {
            $pdo->prepare('INSERT IGNORE INTO comment_likes (comment_id, user_id) VALUES (?, ?)')
                ->execute([$commentId, $user['id']]);
        }
        redirect('/article/?id=' . $id);
    }
}

$relatedArticles = getRelatedArticles($id, $tagNames, 4);

$pageTitle = $article['title'];
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($_GET['already_reported'])): ?>
    <div class="alert alert-info">Вы уже отправили жалобу на эту статью. Она будет рассмотрена модератором.</div>
<?php endif; ?>

<?php if (!empty($_GET['reported'])): ?>
    <div class="alert alert-success">Жалоба отправлена модераторам.</div>
<?php endif; ?>

<?php if ($article['status'] !== 'active'): ?>
    <div class="alert alert-warning">
        Статус публикации: <strong><?= e($article['status']) ?></strong>
        <?php if ($article['status'] === 'removed' && $article['rejection_reason']): ?>
            <div>Причина: <?= e($article['rejection_reason']) ?></div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-body d-flex flex-wrap align-items-center gap-3">
        <div class="author-avatar">
            <?php if ($article['avatar']): ?>
                <img src="/uploads/avatars/<?= e($article['avatar']) ?>" alt="">
            <?php else: ?>
                <span class="avatar-initials">
                    <?= e(mb_strtoupper(mb_substr($article['username'], 0, 1))) ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="flex-grow-1">
            <a href="/profile/?id=<?= (int) $article['author_id'] ?>" class="fw-semibold text-decoration-none">
                <?= e($article['username']) ?>
            </a>
            <div class="small text-muted">
                <?= formatDate($article['published_at'] ?? $article['created_at']) ?>
            </div>
        </div>
        <?php if ($user && $user['id'] != $article['author_id']): ?>
            <form method="post" class="m-0">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="subscribe">
                <button type="submit" class="btn btn-sm <?= $isSubscribed ? 'btn-outline-secondary' : 'btn-primary' ?>">
                    <?= $isSubscribed ? 'Отписаться' : 'Отслеживать' ?>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>

<article class="card mb-4">
    <img src="/uploads/articles/<?= e($article['image']) ?>" class="card-img-top article-image" alt="">
    <div class="card-body">
        <?php if ($article['is_premium']): ?>
            <span class="badge bg-warning text-dark mb-2">Премиум</span>
        <?php endif; ?>
        <h1 class="mb-2"><?= e($article['title']) ?></h1>
        <?php if ($article['subtitle']): ?>
            <p class="lead text-muted"><?= e($article['subtitle']) ?></p>
        <?php endif; ?>

        <div class="article-content my-4">
            <?= nl2br(e($article['content'])) ?>
        </div>

        <?php if ($sources): ?>
            <div class="mb-3">
                <strong>Источники:</strong>
                <ul class="mb-0">
                    <?php foreach ($sources as $src): ?>
                        <li><a href="<?= e($src) ?>" target="_blank" rel="noopener"><?= e($src) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <span class="badge bg-secondary"><?= e($article['category_name']) ?></span>
            <?php foreach ($tagNames as $tag): ?>
                <span class="badge bg-light text-dark border">#<?= e($tag) ?></span>
            <?php endforeach; ?>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-3 border-top pt-3">
            <div class="rating-display-wrap">
                <?= renderStarsDisplay($ratingInfo['avg'] ?? 0) ?>
                <span class="small text-muted">
                    <?= number_format((float) ($ratingInfo['avg'] ?? 0), 1) ?>
                    (<?= (int) $ratingInfo['cnt'] ?>)
                </span>
            </div>

            <?php if ($user): ?>
                <form method="post" class="d-flex align-items-center gap-2 m-0" id="ratingForm">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="rate">
                    <input type="hidden" name="value" id="ratingValue" value="<?= e($userRating ?? '') ?>">
                    <div class="rating-input" data-current="<?= $userRating ?? 0 ?>">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <span class="star" data-value="<?= $i ?>">★</span>
                        <?php endfor; ?>
                    </div>
                </form>
            <?php endif; ?>

            <?php if ($user && !$hasActiveReport): ?>
                <button type="button" class="btn btn-sm btn-outline-danger ms-auto" data-bs-toggle="modal"
                    data-bs-target="#reportModal">
                    Отправить жалобу
                </button>
            <?php elseif ($user && $hasActiveReport): ?>
                <span class="text-muted small ms-auto">Жалоба уже отправлена</span>
            <?php endif; ?>
        </div>
    </div>
</article>

<?php if (!empty($relatedArticles)): ?>
    <h3 class="mb-3">Похожие статьи</h3>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 mb-4">
        <?php foreach ($relatedArticles as $rel): ?>
            <div class="col">
                <div class="card h-100 article-card">
                    <a href="/article/?id=<?= (int) $rel['id'] ?>">
                        <img src="/uploads/articles/<?= e($rel['image']) ?>" class="card-img-top" alt="">
                    </a>
                    <div class="card-body">
                        <span class="badge bg-secondary mb-2"><?= e($rel['category_name']) ?></span>
                        <h6 class="card-title">
                            <a href="/article/?id=<?= (int) $rel['id'] ?>" class="text-decoration-none text-dark">
                                <?= e($rel['title']) ?>
                            </a>
                        </h6>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<section class="mb-4">
    <h3>Комментарии (<?= count($comments) ?>)</h3>

    <div class="mb-3">
        <a href="/article/?id=<?= $id ?>&csort=date"
            class="btn btn-sm <?= $cSort === 'date' ? 'btn-secondary' : 'btn-outline-secondary' ?>">По дате</a>
        <a href="/article/?id=<?= $id ?>&csort=likes"
            class="btn btn-sm <?= $cSort === 'likes' ? 'btn-secondary' : 'btn-outline-secondary' ?>">По лайкам</a>
    </div>

    <?php if ($user): ?>
        <form method="post" class="mb-4">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="comment">
            <textarea name="text" rows="3" class="form-control mb-2" placeholder="Ваш комментарий..." required></textarea>
            <button type="submit" class="btn btn-primary">Отправить</button>
        </form>
    <?php else: ?>
        <div class="alert alert-light border">Чтобы оставить комментарий, <a href="/login/">войдите</a>.</div>
    <?php endif; ?>

    <?php if (empty($comments)): ?>
        <div class="text-muted">Комментариев пока нет.</div>
    <?php else: ?>
        <?php foreach ($comments as $comment): ?>
            <div class="card mb-2">
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-1">
                        <a href="/profile/?id=<?= (int) $comment['user_id'] ?>" class="fw-semibold text-decoration-none">
                            <?= e($comment['username']) ?>
                        </a>
                        <span class="small text-muted">
                            <?= formatDate($comment['created_at']) ?>
                        </span>
                    </div>
                    <div><?= nl2br(e($comment['text'])) ?></div>
                    <div class="mt-2">
                        <?php if ($user): ?>
                            <form method="post" class="d-inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="action" value="like_comment">
                                <input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">
                                <button type="submit"
                                    class="btn btn-sm btn-link p-0 <?= $comment['user_liked'] ? 'text-danger' : 'text-muted' ?>">
                                    ♥ <?= (int) $comment['likes'] ?>
                                </button>
                            </form>
                        <?php else: ?>
                            <span class="small text-muted">♥ <?= (int) $comment['likes'] ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php if ($user && !$hasActiveReport): ?>
        <div class="modal fade" id="reportModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="post">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="report">
                        <div class="modal-header">
                            <h5 class="modal-title">Жалоба на публикацию</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label">Опишите причину жалобы</label>
                            <textarea name="reason" rows="4" class="form-control" required></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Отмена</button>
                            <button type="submit" class="btn btn-danger">Отправить</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
<?php endif; ?>


<?php require_once __DIR__ . '/../includes/footer.php'; ?>