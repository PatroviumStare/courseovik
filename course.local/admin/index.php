<?php
require_once __DIR__ . '/../includes/init.php';

requireRole('admin');

$stats = adminStats();

$pageTitle = 'Админ-панель';
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="mb-4">Админ-панель</h1>

<div class="row row-cols-2 row-cols-md-4 g-3 mb-4">
    <div class="col">
        <div class="card text-center h-100">
            <div class="card-body">
                <div class="display-5"><?= $stats['users'] ?></div>
                <div class="text-muted">Пользователей</div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card text-center h-100">
            <div class="card-body">
                <div class="display-5"><?= $stats['articles'] ?></div>
                <div class="text-muted">Публикаций</div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card text-center h-100">
            <div class="card-body">
                <div class="display-5"><?= $stats['staff'] ?></div>
                <div class="text-muted">Админов и модераторов</div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card text-center h-100">
            <div class="card-body">
                <div class="display-5 text-warning"><?= $stats['pending'] ?></div>
                <div class="text-muted">На модерации</div>
            </div>
        </div>
    </div>
    <div class="col">
        <a href="/blocked" class="text-decoration-none text-reset">
            <div class="card text-center h-100">
                <div class="card-body">
                    <div class="display-5 text-danger">
                        <?= $stats['blocked'] ?>
                    </div>
                    <div class="text-muted">Заблокировано</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col">
        <a href="/moderation/?id=reports" class="text-decoration-none text-reset">
            <div class="card text-center h-100">
                <div class="card-body">
                    <div class="display-5 text-danger">
                        <?= $stats['reports'] ?>
                    </div>
                    <div class="text-muted">Активных жалоб (статей)</div>
                </div>
            </div>
        </a>
    </div>
    <div class="col">
        <div class="card text-center h-100">
            <div class="card-body">
                <div class="display-5 text-success"><?= $stats['active'] ?></div>
                <div class="text-muted">Активных статей</div>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="card text-center h-100">
            <div class="card-body">
                <div class="display-5 text-secondary"><?= $stats['removed'] ?></div>
                <div class="text-muted">Снятых статей</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-4">
        <a href="/admin/users/" class="card text-decoration-none h-100">
            <div class="card-body">
                <h5 class="card-title">Пользователи</h5>
                <p class="card-text text-muted mb-0">
                    Смена ролей, блокировка, разблокировка, ссылки на профили.
                </p>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="/admin/articles/" class="card text-decoration-none h-100">
            <div class="card-body">
                <h5 class="card-title">Статьи</h5>
                <p class="card-text text-muted mb-0">
                    Просмотр и редактирование публикаций всех статусов.
                </p>
            </div>
        </a>
    </div>
    <div class="col-md-4">
        <a href="/admin/db/" class="card text-decoration-none h-100">
            <div class="card-body">
                <h5 class="card-title">База данных</h5>
                <p class="card-text text-muted mb-0">
                    Добавление строк, создание таблиц, поиск по значениям.
                </p>
            </div>
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>