<?php
require_once __DIR__ . '/../includes/init.php';

if (isLoggedIn()) {
    redirect('/home/');
}

$errors = [];
$pageTitle = 'Вход';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $errors[] = 'Заполните все поля';
    } else {
        $stmt = $pdo->prepare(
            'SELECT * FROM users WHERE login = ? OR email = ? LIMIT 1'
        );
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Неверный логин или пароль';
        } else {
            $block = getActiveBlock($user['id']);

            if ($block && $block['block_type'] === 'full') {
                $errors[] = 'Аккаунт заблокирован. Причина: ' . $block['reason'];
            } else {
                $_SESSION['user_id'] = (int)$user['id'];
                redirect('/home/');
            }
        }
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-5">
        <h1 class="mb-4">Вход</h1>
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $err): ?>
                    <div><?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form method="post">
            <?= csrfField() ?>
            <div class="mb-3">
                <label class="form-label">Логин или Email</label>
                <input type="text" name="identifier" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Пароль</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Войти</button>
            <a href="/register/" class="btn btn-link">Нет аккаунта?</a>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>