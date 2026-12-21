<?php
require_once __DIR__ . '/../includes/init.php';

requireRole(['moderator', 'admin']);

$me = currentUser();
$errors = [];
$success = [];
$prefill = trim($_GET['ban'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'block') {
        $username      = trim($_POST['username'] ?? '');
        $blockType     = $_POST['block_type'] ?? '';
        $durationDays  = (int)($_POST['duration'] ?? 0);
        $reason        = trim($_POST['reason'] ?? '');
        $keepArticles  = !empty($_POST['keep_articles']) ? 1 : 0;
        $keepComments  = !empty($_POST['keep_comments']) ? 1 : 0;

        if (!in_array($blockType, ['full', 'publish_only'], true)) {
            $errors[] = 'Выберите тип блокировки';
        }
        if (!in_array($durationDays, [1, 7, 30, 0], true)) {
            $errors[] = 'Некорректная длительность';
        }
        if (mb_strlen($reason) < 3) {
            $errors[] = 'Укажите причину';
        }

        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? AND role != "service" LIMIT 1');
        $stmt->execute([$username]);
        $target = $stmt->fetch();

        if (!$target) {
            $errors[] = 'Пользователь не найден';
        } elseif ((int)$target['id'] === (int)$me['id']) {
            $errors[] = 'Нельзя заблокировать самого себя';
        } elseif (getActiveBlock($target['id'])) {
            $errors[] = 'Пользователь уже заблокирован';
        }

        if (!$errors) {
            blockUser(
                (int)$target['id'],
                $blockType,
                $durationDays,
                $reason,
                $keepArticles,
                $keepComments,
                (int)$me['id']
            );

            $durationText = $durationDays === 0 ? 'бессрочно' : ($durationDays . ' дн.');
            $typeText = $blockType === 'full' ? 'полная блокировка аккаунта' : 'ограничение публикаций';

            sendNotification(
                (int)$target['id'],
                'Ваш аккаунт заблокирован. Тип: ' . $typeText . '. Срок: ' . $durationText
                . '. Причина: ' . $reason,
                (int)$me['id']
            );

            $success[] = 'Пользователь «' . $target['username'] . '» заблокирован';
            $prefill = '';
        }
    }

    if ($action === 'unblock') {
        $userId = (int)($_POST['user_id'] ?? 0);
        if ($userId > 0) {
            $stmt = $pdo->prepare('SELECT username FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            $username = $stmt->fetchColumn();

            unblockUser($userId);

            if ($username) {
                sendNotification(
                    $userId,
                    'Ваш аккаунт разблокирован. Доступ восстановлен.',
                    (int)$me['id']
                );
                $success[] = 'Пользователь «' . $username . '» разблокирован';
            }
        }
    }
}

$blocks = getActiveBlocks();

$pageTitle = 'Заблокированные пользователи';
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="mb-4">Заблокированные пользователи</h1>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if ($success): ?>
    <div class="alert alert-success">
        <?php foreach ($success as $msg): ?>
            <div><?= e($msg) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-body">
        <h5 class="card-title">Заблокировать пользователя</h5>
        <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="block">

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Имя пользователя</label>
                    <input type="text" name="username" class="form-control"
                           value="<?= e($_POST['username'] ?? $prefill) ?>" required>
                    <div class="form-text">Имя пользователя (username), не логин</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Тип блокировки</label>
                    <select name="block_type" class="form-select" required>
                        <option value="full" <?= ($_POST['block_type'] ?? '') === 'full' ? 'selected' : '' ?>>
                            Полная блокировка аккаунта
                        </option>
                        <option value="publish_only" <?= ($_POST['block_type'] ?? '') === 'publish_only' ? 'selected' : '' ?>>
                            Ограничение только на публикацию
                        </option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Длительность</label>
                    <select name="duration" class="form-select">
                        <option value="1">1 день</option>
                        <option value="7">7 дней</option>
                        <option value="30">30 дней</option>
                        <option value="0">Бессрочно</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Причина</label>
                    <input type="text" name="reason" class="form-control"
                           value="<?= e($_POST['reason'] ?? '') ?>" required>
                </div>

                <div class="col-12">
                    <div class="form-check form-check-inline">
                        <input type="checkbox" name="keep_articles" value="1" id="keepArticles"
                               class="form-check-input"
                               <?= !empty($_POST['keep_articles']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="keepArticles">
                            Сохранить статьи пользователя (только для полной блокировки)
                        </label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input type="checkbox" name="keep_comments" value="1" id="keepComments"
                               class="form-check-input"
                               <?= !empty($_POST['keep_comments']) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="keepComments">
                            Сохранить комментарии пользователя (только для полной блокировки)
                        </label>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-danger mt-3">Заблокировать</button>
        </form>
    </div>
</div>

<h2 class="mb-3">Активные блокировки</h2>

<?php if (empty($blocks)): ?>
    <div class="alert alert-info">Нет активных блокировок.</div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
            <tr>
                <th>Пользователь</th>
                <th>Тип</th>
                <th>Причина</th>
                <th>Длительность</th>
                <th>Заблокировал</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($blocks as $b): ?>
                <tr>
                    <td>
                        <a href="/profile/?id=<?= (int)$b['user_id'] ?>">
                            <?= e($b['username']) ?>
                        </a>
                        <br><small class="text-muted">@<?= e($b['login']) ?></small>
                    </td>
                    <td>
                        <?php if ($b['block_type'] === 'full'): ?>
                            <span class="badge bg-danger">Полная</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark">Публикация</span>
                        <?php endif; ?>
                    </td>
                    <td><?= e($b['reason']) ?></td>
                    <td>
                        <?php if ($b['expires_at']): ?>
                            до <?= formatDate($b['expires_at']) ?>
                        <?php else: ?>
                            бессрочно
                        <?php endif; ?>
                    </td>
                    <td>
                        <?= e($b['blocked_by_username']) ?>
                        <br><small class="text-muted"><?= formatDate($b['created_at']) ?></small>
                    </td>
                    <td class="text-end">
                        <form method="post" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="unblock">
                            <input type="hidden" name="user_id" value="<?= (int)$b['user_id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-success">
                                Разблокировать
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>