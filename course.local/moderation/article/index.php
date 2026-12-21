<?php
require_once __DIR__ . '/../../includes/init.php';

requireRole(['moderator', 'admin']);

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if (!$id) {
    http_response_code(404);
    include $_SERVER['DOCUMENT_ROOT'] . '/404.php';
    exit;
}

$stmt = $pdo->prepare("
    SELECT a.*, u.username, u.login, u.role AS author_role, c.name AS category_name
    FROM articles a
    JOIN users u ON a.author_id = u.id
    JOIN categories c ON a.category_id = c.id
    WHERE a.id = ?
");
$stmt->execute([$id]);
$article = $stmt->fetch();

if (!$article) {
    http_response_code(404);
    include $_SERVER['DOCUMENT_ROOT'] . '/404.php';
    exit;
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

$stmt = $pdo->prepare(
    'SELECT r.*, u.username AS reporter_username
     FROM reports r
     JOIN users u ON r.user_id = u.id
     WHERE r.article_id = ? AND r.status = "new"
     ORDER BY r.created_at DESC'
);
$stmt->execute([$id]);
$reports = $stmt->fetchAll();

$me = currentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action = $_POST['action'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    if ($action === 'approve') {
    $pdo->prepare(
        "UPDATE articles
         SET status = 'active', rejection_reason = NULL, cannot_resubmit = 0,
             moderated_at = NOW(), moderated_by = ?,
             published_at = COALESCE(published_at, NOW())
         WHERE id = ?"
    )->execute([$me['id'], $id]);

    $link = articleLinkMarker($article['id'], $article['title'], '/article/?id=');
    sendNotification(
        $article['author_id'],
        'Ваша публикация ' . $link . ' одобрена и опубликована.',
        $me['id']
    );

    redirect('/moderation/');
}

    if ($action === 'reject') {
    if (mb_strlen($reason) < 3) {
        $errors[] = 'Укажите причину отклонения';
    } else {
        $ban = !empty($_POST['cannot_resubmit']) ? 1 : 0;

        if ($ban) {
            if (!empty($article['image'])) {
                @unlink($_SERVER['DOCUMENT_ROOT'] . '/uploads/articles/' . $article['image']);
            }
            $pdo->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]);

            $msg = 'Ваша публикация «' . $article['title'] . '» отклонена. Причина: ' . $reason
                 . ' Повторная отправка этой публикации запрещена.';
            sendNotification($article['author_id'], $msg, $me['id']);
        } else {
            $pdo->prepare(
                "UPDATE articles
                 SET status = 'removed', rejection_reason = ?, cannot_resubmit = 0,
                     moderated_at = NOW(), moderated_by = ?
                 WHERE id = ?"
            )->execute([$reason, $me['id'], $id]);

            $pdo->prepare("UPDATE reports SET status = 'resolved', resolved_by = ?, resolved_at = NOW() WHERE article_id = ? AND status = 'new'")
                ->execute([$me['id'], $id]);

            $link = articleLinkMarker($article['id'], $article['title']);
            $msg = 'Ваша публикация ' . $link . ' отклонена. Причина: ' . $reason;
            sendNotification($article['author_id'], $msg, $me['id']);
        }

        redirect('/moderation/');
    }
}

    if ($action === 'remove_active') {
    if (mb_strlen($reason) < 3) {
        $errors[] = 'Укажите причину снятия';
    } else {
        $ban = !empty($_POST['cannot_resubmit']) ? 1 : 0;

        if ($ban) {
            if (!empty($article['image'])) {
                @unlink($_SERVER['DOCUMENT_ROOT'] . '/uploads/articles/' . $article['image']);
            }
            $pdo->prepare('DELETE FROM articles WHERE id = ?')->execute([$id]);

            $msg = 'Ваша публикация «' . $article['title'] . '» снята с публикации. Причина: ' . $reason
                 . ' Повторная отправка запрещена.';
            sendNotification($article['author_id'], $msg, $me['id']);
        } else {
            $pdo->prepare(
                "UPDATE articles
                 SET status = 'removed', rejection_reason = ?, cannot_resubmit = 0,
                     moderated_at = NOW(), moderated_by = ?
                 WHERE id = ?"
            )->execute([$reason, $me['id'], $id]);

            $pdo->prepare("UPDATE reports SET status = 'resolved', resolved_by = ?, resolved_at = NOW() WHERE article_id = ? AND status = 'new'")
                ->execute([$me['id'], $id]);

            $link = articleLinkMarker($article['id'], $article['title']);
            $msg = 'Ваша публикация ' . $link . ' снята с публикации. Причина: ' . $reason;
            sendNotification($article['author_id'], $msg, $me['id']);
        }

        redirect('/moderation/');
    }
}

    if ($action === 'make_premium') {
        $pdo->prepare('UPDATE articles SET is_premium = 1 - is_premium WHERE id = ?')->execute([$id]);
        redirect('/moderation/article/?id=' . $id);
    }
}

$pageTitle = 'Модерация публикации';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="mb-0">Публикация #<?= (int) $article['id'] ?></h1>
    <a href="/moderation/" class="btn btn-outline-secondary">← К списку</a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <img src="/uploads/articles/<?= e($article['image']) ?>" class="card-img-top article-image" alt="">
            <div class="card-body">
                <h2><?= e($article['title']) ?></h2>
                <?php if ($article['subtitle']): ?>
                    <p class="lead text-muted"><?= e($article['subtitle']) ?></p>
                <?php endif; ?>

                <div class="article-content my-3">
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

                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-secondary"><?= e($article['category_name']) ?></span>
                    <?php foreach ($tagNames as $tag): ?>
                        <span class="badge bg-light text-dark border">#<?= e($tag) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="card-title">Информация</h5>
                <dl class="row mb-0">
                    <dt class="col-5">Статус</dt>
                    <dd class="col-7">
                        <span
                            class="badge bg-<?= $article['status'] === 'active' ? 'success' : ($article['status'] === 'pending' ? 'warning text-dark' : 'secondary') ?>">
                            <?= e($article['status']) ?>
                        </span>
                    </dd>
                    <dt class="col-5">Автор</dt>
                    <dd class="col-7">
                        <a href="/profile/?id=<?= (int) $article['author_id'] ?>">
                            <?= e($article['username']) ?>
                        </a>
                        <br><small class="text-muted">@<?= e($article['login']) ?></small>
                    </dd>
                    <dt class="col-5">Роль автора</dt>
                    <dd class="col-7"><?= e($article['author_role']) ?></dd>
                    <dt class="col-5">Создано</dt>
                    <dd class="col-7"><?= formatDate($article['created_at']) ?></dd>
                    <?php if ($article['published_at']): ?>
                        <dt class="col-5">Опубликовано</dt>
                        <dd class="col-7"><?= formatDate($article['published_at']) ?></dd>
                    <?php endif; ?>
                    <dt class="col-5">Премиум</dt>
                    <dd class="col-7"><?= $article['is_premium'] ? 'Да' : 'Нет' ?></dd>
                </dl>
                <form method="post" class="mt-3">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="make_premium">
                    <button type="submit" class="btn btn-sm btn-outline-warning w-100">
                        <?= $article['is_premium'] ? 'Снять премиум' : 'Сделать премиум' ?>
                    </button>
                </form>
            </div>
        </div>

        <?php if ($article['rejection_reason']): ?>
            <div class="alert alert-warning">
                <strong>Причина предыдущего отклонения:</strong>
                <?= nl2br(e($article['rejection_reason'])) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($reports)): ?>
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Жалобы (<?= count($reports) ?>)</h5>
                    <?php foreach ($reports as $report): ?>
                        <div class="border rounded p-2 mb-2">
                            <div class="small text-muted mb-1">
                                от <strong><?= e($report['reporter_username']) ?></strong>
                                · <?= formatDate($report['created_at']) ?>
                            </div>
                            <div class="small"><?= nl2br(e($report['reason'])) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($article['status'] === 'pending'): ?>
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Действия</h5>

                    <form method="post" class="mb-3">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="approve">
                        <button type="submit" class="btn btn-success w-100">Принять</button>
                    </form>

                    <form method="post">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="reject">
                        <label class="form-label">Причина отклонения</label>
                        <textarea name="reason" rows="3" class="form-control mb-2" required></textarea>
                        <div class="form-check mb-2">
                            <input type="checkbox" name="cannot_resubmit" value="1" id="banPending"
                                class="form-check-input">
                            <label class="form-check-label" for="banPending">
                                Запретить повторную отправку
                            </label>
                        </div>
                        <button type="submit" class="btn btn-danger w-100">Отклонить</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($article['status'] === 'active'): ?>
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Снять с публикации</h5>
                    <form method="post">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="remove_active">
                        <label class="form-label">Причина снятия</label>
                        <textarea name="reason" rows="3" class="form-control mb-2" required></textarea>
                        <div class="form-check mb-2">
                            <input type="checkbox" name="cannot_resubmit" value="1" id="banActive" class="form-check-input">
                            <label class="form-check-label" for="banActive">
                                Запретить повторную публикацию
                            </label>
                        </div>
                        <button type="submit" class="btn btn-warning w-100">Снять</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($article['status'] === 'removed'): ?>
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="card-title">Восстановить</h5>
                    <form method="post">
                        <?= csrfField() ?>
                        <input type="hidden" name="action" value="approve">
                        <button type="submit" class="btn btn-success w-100">Вернуть в активные</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>