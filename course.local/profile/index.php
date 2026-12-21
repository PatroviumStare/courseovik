<?php
require_once __DIR__ . '/../includes/init.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$viewer = currentUser();
$serviceId = getServiceUserId();

if (!$id && $viewer) {
    $id = (int) $viewer['id'];
}

if (!$id) {
    redirect('/login/');
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$id]);
$profile = $stmt->fetch();

if (!$profile) {
    http_response_code(404);
    include $_SERVER['DOCUMENT_ROOT'] . '/404.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $viewer) {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    if (
        ($action === 'subscribe' || $action === 'unsubscribe')
        && (int) $viewer['id'] !== (int) $profile['id']
    ) {
        if ($action === 'subscribe') {
            subscribeUser($viewer['id'], 'author', $profile['id']);
        } else {
            unsubscribeUser($viewer['id'], 'author', $profile['id']);
        }
        redirect('/profile/?id=' . $profile['id']);
    }
}

$isOwner = $viewer && (int) $viewer['id'] === (int) $profile['id'];

$isSubscribed = false;
if ($viewer && (int) $viewer['id'] !== (int) $profile['id']) {
    $isSubscribed = isUserSubscribed($viewer['id'], 'author', $profile['id']);
}

$canSeeHidden = $isOwner || hasRole(['moderator', 'admin']);

$activeTab = $_GET['tab'] ?? 'articles';

$articles = $isOwner ? getUserOwnArticles($id) : getUserArticles($id);
$comments = getUserComments($id);

$pageTitle = $profile['username'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="card mb-4">
    <div class="card-body d-flex flex-wrap gap-3 align-items-center">
        <div class="author-avatar author-avatar-lg">
            <?php if ($profile['avatar']): ?>
                <img src="/uploads/avatars/<?= e($profile['avatar']) ?>" alt="">
            <?php else: ?>
                <span class="avatar-initials">
                    <?= e(mb_strtoupper(mb_substr($profile['username'], 0, 1))) ?>
                </span>
            <?php endif; ?>
        </div>
        <div class="flex-grow-1">
            <h1 class="mb-1"><?= e($profile['username']) ?></h1>
            <div class="text-muted small">
                На сайте с <?= formatDate($profile['created_at']) ?>
                <?php if ($canSeeHidden && in_array($profile['role'], ['moderator', 'admin'])): ?>
                    · <span class="badge bg-info text-dark"><?= e($profile['role']) ?></span>
                <?php elseif ($profile['role'] === 'publisher'): ?>
                    · <span class="badge bg-success" title="Публикации без модерации">Издание</span>
                <?php endif; ?>
            </div>
            <?php if ($profile['bio']): ?>
                <div class="mt-2"><?= nl2br(e($profile['bio'])) ?></div>
            <?php endif; ?>
        </div>
        <?php if ($isOwner): ?>
            <a href="/settings/" class="btn btn-outline-secondary">Настройки</a>
        <?php elseif ($viewer): ?>
            <?php
            $viewerIsMod = in_array($viewer['role'], ['moderator', 'admin']);
            $profileIsMod = in_array($profile['role'], ['moderator', 'admin']);
            if (!$viewerIsMod && $profileIsMod) {
                $messageLink = '/messages/chat/?with=' . $serviceId;
            } else {
                $messageLink = '/messages/chat/?with=' . (int) $profile['id'];
            }
            ?>
            <form method="post" class="d-inline">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="<?= $isSubscribed ? 'unsubscribe' : 'subscribe' ?>">
                <button type="submit" class="btn <?= $isSubscribed ? 'btn-outline-secondary' : 'btn-primary' ?>">
                    <?= $isSubscribed ? 'Отписаться' : 'Отслеживать' ?>
                </button>
            </form>
            <a href="<?= e($messageLink) ?>" class="btn btn-outline-primary">
                Написать сообщение
            </a>
            <?php if (
                in_array($viewer['role'], ['moderator', 'admin'])
                && !in_array($profile['role'], ['service', 'admin'])
                && !getActiveBlock($profile['id'])
            ): ?>
                <a href="/blocked/?ban=<?= urlencode($profile['username']) ?>" class="btn btn-outline-danger">
                    Заблокировать
                </a>
            <?php endif; ?>

        <?php endif; ?>
    </div>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?= $activeTab === 'articles' ? 'active' : '' ?>"
            href="/profile/?id=<?= $id ?>&tab=articles">
            Публикации (<?= count($articles) ?>)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $activeTab === 'comments' ? 'active' : '' ?>"
            href="/profile/?id=<?= $id ?>&tab=comments">
            Комментарии (<?= count($comments) ?>)
        </a>
    </li>
</ul>

<?php if ($activeTab === 'articles'): ?>
    <?php if (empty($articles)): ?>
        <div class="alert alert-info">Публикаций нет.</div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-4">
            <?php foreach ($articles as $art): ?>
                <div class="col">
                    <div class="card h-100">
                        <a href="/article/?id=<?= (int) $art['id'] ?>">
                            <img src="/uploads/articles/<?= e($art['image']) ?>" class="card-img-top article-card-thumb" alt="">
                        </a>
                        <div class="card-body d-flex flex-column">
                            <span class="badge bg-secondary align-self-start mb-2">
                                <?= e($art['category_name']) ?>
                            </span>
                            <h6 class="card-title">
                                <a href="/article/?id=<?= (int) $art['id'] ?>" class="text-decoration-none text-dark">
                                    <?= e($art['title']) ?>
                                </a>
                            </h6>
                            <?php if ($isOwner && $art['status'] !== 'active'): ?>
                                <span
                                    class="badge bg-<?= $art['status'] === 'pending' ? 'warning text-dark' : ($art['status'] === 'draft' ? 'secondary' : 'danger') ?> mb-2">
                                    <?= e($art['status']) ?>
                                </span>
                                <?php if ($art['status'] === 'removed' && $art['rejection_reason']): ?>
                                    <div class="small text-danger mb-2">
                                        <?= e(mb_substr($art['rejection_reason'], 0, 100)) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($art['status'] === 'removed' && !$art['cannot_resubmit']): ?>
                                    <a href="/editor/?id=<?= (int) $art['id'] ?>" class="btn btn-sm btn-outline-primary">
                                        Редактировать
                                    </a>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="small text-muted mt-auto">
                                    👁 <?= (int) $art['views'] ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php else: ?>
    <?php if (empty($comments)): ?>
        <div class="alert alert-info">Комментариев нет.</div>
    <?php else: ?>
        <?php foreach ($comments as $comment): ?>
            <div class="card mb-2">
                <div class="card-body">
                    <div class="small text-muted mb-2">
                        К статье:
                        <a href="/article/?id=<?= (int) $comment['article_id'] ?>">
                            <?= e($comment['article_title']) ?>
                        </a>
                        · <?= formatDate($comment['created_at']) ?>
                    </div>
                    <div><?= nl2br(e($comment['text'])) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>