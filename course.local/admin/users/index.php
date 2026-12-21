<?php
require_once __DIR__ . '/../../includes/init.php';

requireRole('admin');

$me = currentUser();
$errors = [];
$success = [];
$search = trim($_GET['search'] ?? '');
$sort   = $_GET['sort'] ?? '';

if ($sort === '' && !empty($_GET['role_sort'])) {
    $sort = $_GET['role_sort'] === 'admin_first' ? 'role_admin_first' : 'role_user_first';
}

$validSorts = [
    '', 'id_asc', 'id_desc',
    'username_asc', 'username_desc',
    'role_admin_first', 'role_user_first',
    'articles_desc', 'articles_asc',
    'registered_desc', 'registered_asc',
];
if (!in_array($sort, $validSorts, true)) {
    $sort = '';
}

$validRoles = ['user', 'publisher', 'moderator', 'admin'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'change_role') {
        $userId = (int)($_POST['user_id'] ?? 0);
        $newRole = $_POST['role'] ?? '';

        if (!in_array($newRole, $validRoles, true)) {
            $errors[] = 'Некорректная роль';
        } elseif ($userId === (int)$me['id']) {
            $errors[] = 'Нельзя менять роль самому себе';
        } else {
            $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            $target = $stmt->fetch();

            if (!$target) {
                $errors[] = 'Пользователь не найден';
            } elseif ($target['role'] === 'service') {
                $errors[] = 'Нельзя менять роль служебного аккаунта';
            } else {
                $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')
                    ->execute([$newRole, $userId]);
                $success[] = 'Роль пользователя «' . $target['username'] . '» изменена на ' . $newRole;

                if ($target['role'] !== $newRole) {
                    sendNotification(
                        $userId,
                        'Ваша роль на сайте изменена: ' . $newRole,
                        (int)$me['id']
                    );
                }
            }
        }
    }

    if ($action === 'unblock') {
        $userId = (int)($_POST['user_id'] ?? 0);
        if ($userId > 0) {
            unblockUser($userId);

            $stmt = $pdo->prepare('SELECT username FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            $username = $stmt->fetchColumn();

            if ($username) {
                sendNotification($userId, 'Ваш аккаунт разблокирован. Доступ восстановлен.', (int)$me['id']);
                $success[] = 'Пользователь «' . $username . '» разблокирован';
            }
        }
    }
}

$users = adminGetUsers($search, $sort);

$pageTitle = 'Пользователи';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="mb-0">Пользователи</h1>
    <a href="/admin/" class="btn btn-outline-secondary">← В админку</a>
</div>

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

<form method="get" class="row g-2 mb-3">
    <div class="col-md-9">
        <input type="search" name="search" class="form-control"
               placeholder="username, login или email"
               value="<?= e($search) ?>">
    </div>
    <div class="col-md-3">
        <div class="btn-group w-100">
            <button type="submit" class="btn btn-primary">Найти</button>
            <?php if ($search !== '' || $sort !== ''): ?>
                <a href="/admin/users/" class="btn btn-outline-secondary">Сброс</a>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($sort !== ''): ?>
        <input type="hidden" name="sort" value="<?= e($sort) ?>">
    <?php endif; ?>
</form>

<div class="table-responsive">
    <table class="table table-striped align-middle">
        <thead>
        <tr>
            <th><?= adminUserSortHeader('id', $sort, $search) ?></th>
            <th><?= adminUserSortHeader('username', $sort, $search) ?></th>
            <th>Login</th>
            <th>Email</th>
            <th><?= adminUserSortHeader('role', $sort, $search) ?></th>
            <th><?= adminUserSortHeader('articles', $sort, $search) ?></th>
            <th>Блокировка</th>
            <th><?= adminUserSortHeader('registered', $sort, $search) ?></th>
            <th></th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?= (int)$u['id'] ?></td>
                <td>
                    <a href="/profile/?id=<?= (int)$u['id'] ?>">
                        <?= e($u['username']) ?>
                    </a>
                </td>
                <td><code><?= e($u['login']) ?></code></td>
                <td class="small"><?= e($u['email']) ?></td>
                <td>
                    <?php if ((int)$u['id'] === (int)$me['id']): ?>
                        <span class="badge bg-secondary"><?= e($u['role']) ?> (вы)</span>
                    <?php else: ?>
                        <form method="post" class="d-flex gap-1">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="change_role">
                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                            <select name="role" class="form-select form-select-sm">
                                <?php foreach ($validRoles as $r): ?>
                                    <option value="<?= e($r) ?>"
                                        <?= $u['role'] === $r ? 'selected' : '' ?>>
                                        <?= e($r) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary">OK</button>
                        </form>
                    <?php endif; ?>
                </td>
                <td><?= (int)$u['articles_count'] ?></td>
                <td>
                    <?php if ($u['active_block'] === 'full'): ?>
                        <span class="badge bg-danger">Полная</span>
                    <?php elseif ($u['active_block'] === 'publish_only'): ?>
                        <span class="badge bg-warning text-dark">Публикация</span>
                    <?php else: ?>
                        <span class="text-muted">—</span>
                    <?php endif; ?>
                </td>
                <td class="small"><?= formatDate($u['created_at']) ?></td>
                <td class="text-end">
                    <?php if ($u['active_block']): ?>
                        <form method="post" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="unblock">
                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-success">
                                Разблокировать
                            </button>
                        </form>
                    <?php elseif ((int)$u['id'] !== (int)$me['id']): ?>
                        <a href="/blocked/?ban=<?= urlencode($u['username']) ?>"
                           class="btn btn-sm btn-outline-danger">
                            Заблокировать
                        </a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>