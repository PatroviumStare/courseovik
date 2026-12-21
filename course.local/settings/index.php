<?php
require_once __DIR__ . '/../includes/init.php';

requireAuth();
$user = currentUser();
$errors = [];
$success = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'profile') {
        $username = trim($_POST['username'] ?? '');
        $bio = trim($_POST['bio'] ?? '');

        if (mb_strlen($username) < 2 || mb_strlen($username) > 50) {
            $errors[] = 'Имя пользователя: 2–50 символов';
        } elseif ($username !== $user['username']) {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id != ?');
            $stmt->execute([$username, $user['id']]);
            if ($stmt->fetch()) {
                $errors[] = 'Такое имя пользователя занято';
            }
        }

        $avatarName = $user['avatar'];

        if (!empty($_FILES['avatar']['name'])) {
            $file = $_FILES['avatar'];
            $allowed = ['image/jpeg', 'image/png', 'image/webp'];

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Ошибка загрузки аватара';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Аватар больше 2 МБ';
            } elseif (!in_array($file['type'], $allowed, true)) {
                $errors[] = 'Допустимы JPEG, PNG, WebP';
            } else {
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $newName = uniqid('ava_') . '.' . $ext;
                move_uploaded_file(
                    $file['tmp_name'],
                    $_SERVER['DOCUMENT_ROOT'] . '/uploads/avatars/' . $newName
                );
                $avatarName = $newName;
            }
        }

        if (!$errors) {
            $pdo->prepare('UPDATE users SET username = ?, bio = ?, avatar = ? WHERE id = ?')
                ->execute([$username, $bio, $avatarName, $user['id']]);
            $success[] = 'Профиль обновлён';
        }
    }

    if ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['new_password_confirm'] ?? '';

        if (!password_verify($current, $user['password_hash'])) {
            $errors[] = 'Неверный текущий пароль';
        }
        if (mb_strlen($new) < 6) {
            $errors[] = 'Новый пароль — не менее 6 символов';
        }
        if ($new !== $confirm) {
            $errors[] = 'Пароли не совпадают';
        }

        if (!$errors) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([$hash, $user['id']]);
            $success[] = 'Пароль изменён';
        }
    }

        if ($action === 'recommendations') {
        $cats = $_POST['categories'] ?? [];
        if (!is_array($cats)) {
            $cats = [];
        }
        $cats = array_filter(array_map('intval', $cats));
        saveUserRecommendationCategories($user['id'], $cats);
        $success[] = 'Категории рекомендаций сохранены';
    }

    if ($action === 'delete') {
        $password = $_POST['delete_password'] ?? '';

        if (!password_verify($password, $user['password_hash'])) {
            $errors[] = 'Неверный пароль';
        } else {
            $pdo->prepare('UPDATE comments SET is_deleted = 1 WHERE user_id = ?')->execute([$user['id']]);
            $pdo->prepare('UPDATE articles SET is_deleted = 1, status = "removed" WHERE author_id = ?')
                ->execute([$user['id']]);
            $pdo->prepare('UPDATE users SET password_hash = "deleted", email = CONCAT("deleted_", id, "_", email) WHERE id = ?')
                ->execute([$user['id']]);

            $_SESSION = [];
            session_destroy();
            redirect('/home/');
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$user['id']]);
        $user = $stmt->fetch();
    }
}

$pageTitle = 'Настройки';
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="mb-4">Настройки</h1>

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

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Профиль</h5>
                <form method="post" enctype="multipart/form-data">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="profile">

                    <div class="mb-3">
                        <label class="form-label">Имя пользователя</label>
                        <input type="text" name="username" class="form-control" required
                            value="<?= e($user['username']) ?>">
                        <div class="form-text">Видно всем. Логин (<?= e($user['login']) ?>) изменить нельзя.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">О себе</label>
                        <textarea name="bio" rows="4" class="form-control"><?= e($user['bio'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Аватар</label>
                        <input type="file" name="avatar" class="form-control" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">До 2 МБ, JPEG/PNG/WebP</div>
                        <?php if ($user['avatar']): ?>
                            <img src="/uploads/avatars/<?= e($user['avatar']) ?>" class="img-fluid mt-2 rounded-circle"
                                style="width: 80px; height: 80px; object-fit: cover;">
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary">Сохранить</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title">Смена пароля</h5>
                <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="password">

                    <div class="mb-3">
                        <label class="form-label">Текущий пароль</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Новый пароль</label>
                        <input type="password" name="new_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Подтверждение</label>
                        <input type="password" name="new_password_confirm" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-primary">Изменить пароль</button>
                </form>
            </div>
        </div>

        <div class="card border-danger">
            <div class="card-body">
                <h5 class="card-title text-danger">Удаление аккаунта</h5>
                <p class="small text-muted">
                    Все ваши публикации и комментарии будут помечены как удалённые.
                    Действие необратимо.
                </p>
                <form method="post" id="deleteAccountForm">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="delete">

                    <div class="mb-3">
                        <label class="form-label">Подтвердите паролем</label>
                        <input type="password" name="delete_password" class="form-control" required>
                    </div>

                    <button type="submit" class="btn btn-danger">Удалить аккаунт</button>
                </form>
            </div>
        </div>
    </div>
            <div class="col-12">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title">Настройки рекомендаций</h5>
                <p class="small text-muted">
                    Отметьте категории и теги — статьи с ними попадут во вкладку «Рекомендации»
                    ленты. Публикации авторов, на которых вы подписаны, отображаются
                    во вкладке «Подписки» и здесь не учитываются.
                </p>

                <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="recommendations">

                    <?php
                    $recCats = getUserRecommendationCategories($user['id']);
                    $allCats = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
                    ?>

                    <h6 class="mt-3 mb-2">Категории</h6>
                    <?php if (empty($allCats)): ?>
                        <div class="text-muted small">Категорий пока нет.</div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($allCats as $cat): ?>
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input type="checkbox"
                                               class="form-check-input"
                                               name="categories[]"
                                               id="rec_cat_<?= (int)$cat['id'] ?>"
                                               value="<?= (int)$cat['id'] ?>"
                                               <?= in_array((int)$cat['id'], $recCats, true) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="rec_cat_<?= (int)$cat['id'] ?>">
                                            <?= e($cat['name']) ?>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-primary mt-3">Сохранить категории</button>
                </form>

                <hr>

                <h6 class="mt-3 mb-2">Теги</h6>

                <div id="recTagsContainer" data-csrf="<?= e(csrfToken()) ?>"></div>

                <form id="recTagsAddForm" class="mt-3">
                    <label class="form-label small">Добавить теги</label>
                    <div class="input-group">
                        <input type="text" name="tags_input" class="form-control"
                               placeholder="#политика #китай #экономика" required>
                        <button type="submit" class="btn btn-primary">Добавить</button>
                    </div>
                    <div class="form-text">
                        Введите теги через пробел, каждый начинается с <code>#</code>.
                        Если тега нет в базе — он будет создан автоматически.
                    </div>
                </form>

                <?php
                $recTagsForJs = getUserRecommendationTags($user['id']);
                ?>
                <script id="recTagsData" type="application/json"><?= json_encode($recTagsForJs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
            </div>
        </div>
    </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>