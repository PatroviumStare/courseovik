<?php
require_once __DIR__ . '/init.php';
$headerUser = currentUser();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' — ' : '' ?>Новостной портал</title>
    <script>
        (function () {
            try {
                var t = localStorage.getItem('theme');
                if (t !== 'dark' && t !== 'light') {
                    t = 'light';
                }
                document.documentElement.setAttribute('data-bs-theme', t);
            } catch (e) {
                document.documentElement.setAttribute('data-bs-theme', 'light');
            }
        })();
    </script>
    <link rel="stylesheet" href="/assets/css/bootstrap.css">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg site-navbar">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="/home/">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28"
                     viewBox="0 0 32 32" fill="none" aria-hidden="true">
                    <circle cx="16" cy="16" r="14" stroke="currentColor" stroke-width="2"/>
                    <text x="16" y="21" text-anchor="middle" fill="currentColor"
                          font-family="Arial, Helvetica, sans-serif"
                          font-size="15" font-weight="700">N</text>
                </svg>
                <span>Новостной портал</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <form class="d-flex me-auto ms-3" action="/search/" method="get">
                    <input class="form-control me-2" type="search" name="q"
                           placeholder="Поиск: #тег @автор дд.мм.гггг"
                           value="<?= e($_GET['q'] ?? '') ?>">
                    <button class="btn btn-light" type="submit">Найти</button>
                </form>
                <ul class="navbar-nav">
                    <li class="nav-item"><a class="nav-link" href="/feed/">Лента</a></li>
                    <?php if ($headerUser): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="/messages/">
                                Сообщения
                                <?php
                                $headerUnread = getTotalUnread($headerUser);
                                if ($headerUnread > 0):
                                    ?>
                                    <span class="badge bg-danger"><?= $headerUnread ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <?php if (canPublish()): ?>
                            <li class="nav-item"><a class="nav-link" href="/editor/">Создать</a></li>
                        <?php endif; ?>
                        <?php if (hasRole(['moderator', 'admin'])): ?>
                            <li class="nav-item"><a class="nav-link" href="/moderation/">Модерация</a></li>
                            <li class="nav-item"><a class="nav-link" href="/blocked/">Блокировки</a></li>
                        <?php endif; ?>
                        <?php if (hasRole('admin')): ?>
                            <li class="nav-item"><a class="nav-link" href="/admin/">Админка</a></li>
                        <?php endif; ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                                <?= e($headerUser['username']) ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="/profile/?id=<?= (int) $headerUser['id'] ?>">Профиль</a></li>
                                <li><a class="dropdown-item" href="/settings/">Настройки</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="/logout/">Выйти</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="/login/">Войти</a></li>
                        <li class="nav-item"><a class="nav-link" href="/register/">Регистрация</a></li>
                    <?php endif; ?>
                    <li class="nav-item">
                        <button type="button" class="nav-link theme-toggle" id="themeToggle"
                                aria-label="Переключить тему" title="Переключить тему">
                            <svg class="theme-icon theme-icon-moon" xmlns="http://www.w3.org/2000/svg"
                                 width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z"/>
                            </svg>
                            <svg class="theme-icon theme-icon-sun" xmlns="http://www.w3.org/2000/svg"
                                 width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="12" r="5" fill="currentColor"/>
                                <path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"
                                      stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <main class="container my-4<?= isset($mainClass) ? ' ' . e($mainClass) : '' ?>">