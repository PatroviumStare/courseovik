<?php
require_once __DIR__ . '/../includes/init.php';

if (isLoggedIn()) {
    redirect('/home/');
}

$errors = [];
$pageTitle = 'Регистрация';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $username        = trim($_POST['username'] ?? '');
    $login           = trim($_POST['login'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $password        = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if (mb_strlen($username) < 2 || mb_strlen($username) > 50) {
        $errors[] = 'Имя пользователя должно содержать от 2 до 50 символов';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{3,50}$/', $login)) {
        $errors[] = 'Логин: 3-50 символов, латиница, цифры, подчёркивание';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Некорректный email';
    }
    if (mb_strlen($password) < 6) {
        $errors[] = 'Пароль должен быть не менее 6 символов';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'Пароли не совпадают';
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'SELECT id FROM users WHERE username = ? OR login = ? OR email = ? LIMIT 1'
        );
        $stmt->execute([$username, $login, $email]);

        if ($stmt->fetch()) {
            $errors[] = 'Пользователь с таким именем, логином или email уже существует';
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO users (username, login, email, password_hash) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$username, $login, $email, $hash]);
        $_SESSION['user_id'] = (int)$pdo->lastInsertId();
        redirect('/home/');
    }
}

require_once __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6">
        <h1 class="mb-4">Регистрация</h1>
        <?php if ($errors): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $err): ?>
                    <div><?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form method="post" id="registerForm">
            <?= csrfField() ?>
            <div class="mb-3">
                <label class="form-label">Имя пользователя (видно всем)</label>
                <input type="text" name="username" class="form-control"
                       value="<?= e($_POST['username'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Логин (для входа, скрыт от других)</label>
                <input type="text" name="login" class="form-control"
                       value="<?= e($_POST['login'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control"
                       value="<?= e($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Пароль</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Подтверждение пароля</label>
                <input type="password" name="password_confirm" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">Зарегистрироваться</button>
            <a href="/login/" class="btn btn-link">Уже есть аккаунт?</a>
        </form>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>