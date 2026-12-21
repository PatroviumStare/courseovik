<?php
require_once __DIR__ . '/../includes/init.php';

$me = currentUser();
$tab = $_GET['tab'] ?? 'all';
if (!in_array($tab, ['all', 'rec', 'subs'], true)) {
    $tab = 'all';
}

$perPage = 20;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$subscribedAuthors = $me ? getSubscribedAuthors($me['id']) : [];

$include = [];
$exclude = [];
$categories = [];

if ($tab === 'all') {
    $include = !empty($_GET['cat_include'])
        ? array_map('intval', explode(',', $_GET['cat_include']))
        : [];
    $exclude = !empty($_GET['cat_exclude'])
        ? array_map('intval', explode(',', $_GET['cat_exclude']))
        : [];

    $filters = [
        'include_cats' => $include,
        'exclude_cats' => $exclude,
        'time'         => $_GET['time'] ?? '',
        'sort'         => $_GET['sort'] ?? 'date',
    ];

    $total = countActiveArticles($filters);
    $pages = max(1, (int)ceil($total / $perPage));
    $articles = getActiveArticles($filters, $perPage, $offset);
    $categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
} elseif ($tab === 'rec') {
    if (!$me) {
        $total = 0;
        $pages = 1;
        $articles = [];
    } else {
        $total = countRecommendedArticles($me['id']);
        $pages = max(1, (int)ceil($total / $perPage));
        $articles = getRecommendedArticles($me['id'], $perPage, $offset);
    }
} else {
    if (!$me) {
        $total = 0;
        $pages = 1;
        $articles = [];
    } else {
        $total = countSubscriptionFeedArticles($me['id']);
        $pages = max(1, (int)ceil($total / $perPage));
        $articles = getSubscriptionFeedArticles($me['id'], $perPage, $offset);
    }
}

$pageTitle = 'Лента новостей';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="news-layout">
    <?php if ($tab === 'all'): ?>
        <button type="button" class="sidebar-toggle" id="sidebarToggle" title="Скрыть/показать фильтры">
            <span class="sidebar-toggle-arrow">◀</span>
        </button>

        <aside class="filters-sidebar" id="filtersSidebar">
            <div class="sidebar-categories">
                <div class="dropdown">
                    <button type="button" class="btn btn-outline-secondary w-100 dropdown-toggle"
                            data-bs-toggle="dropdown" data-bs-auto-close="outside">
                        Категории
                    </button>
                    <div class="dropdown-menu p-3" style="min-width: 260px;">
                        <div class="form-text mb-2 small">Клик: выкл → включить → исключить → выкл</div>
                        <?php foreach ($categories as $cat): ?>
                            <?php
                            $state = 'off';
                            if (in_array((int)$cat['id'], $include, true)) $state = 'include';
                            elseif (in_array((int)$cat['id'], $exclude, true)) $state = 'exclude';
                            $stateClass = '';
                            if ($state === 'include') $stateClass = 'is-include';
                            elseif ($state === 'exclude') $stateClass = 'is-exclude';
                            ?>
                            <div class="form-check mb-1">
                                <input type="checkbox" class="form-check-input category-filter <?= $stateClass ?>"
                                       id="cat<?= (int)$cat['id'] ?>"
                                       data-id="<?= (int)$cat['id'] ?>"
                                       data-state="<?= $state ?>"
                                       <?= $state !== 'off' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="cat<?= (int)$cat['id'] ?>">
                                    <?= e($cat['name']) ?>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="sidebar-content">
                <form method="get" id="filterForm">
                    <input type="hidden" name="tab" value="all">
                    <input type="hidden" name="cat_include" id="catInclude" value="<?= e($_GET['cat_include'] ?? '') ?>">
                    <input type="hidden" name="cat_exclude" id="catExclude" value="<?= e($_GET['cat_exclude'] ?? '') ?>">

                    <div class="mb-3">
                        <label class="form-label small text-uppercase text-muted">Период</label>
                        <div class="btn-group-vertical w-100" role="group">
                            <input type="radio" class="btn-check" name="time" id="tAll" value=""
                                   <?= ($_GET['time'] ?? '') === '' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-secondary" for="tAll">Всё время</label>

                            <input type="radio" class="btn-check" name="time" id="t24h" value="24h"
                                   <?= ($_GET['time'] ?? '') === '24h' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-secondary" for="t24h">24 часа</label>

                            <input type="radio" class="btn-check" name="time" id="t7d" value="7d"
                                   <?= ($_GET['time'] ?? '') === '7d' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-secondary" for="t7d">7 дней</label>

                            <input type="radio" class="btn-check" name="time" id="t30d" value="30d"
                                   <?= ($_GET['time'] ?? '') === '30d' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-secondary" for="t30d">30 дней</label>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-uppercase text-muted">Сортировка</label>
                        <select name="sort" class="form-select">
                            <option value="date" <?= ($_GET['sort'] ?? 'date') === 'date' ? 'selected' : '' ?>>По дате</option>
                            <option value="popular" <?= ($_GET['sort'] ?? '') === 'popular' ? 'selected' : '' ?>>По популярности</option>
                            <option value="rating" <?= ($_GET['sort'] ?? '') === 'rating' ? 'selected' : '' ?>>По рейтингу</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Применить</button>
                </form>
            </div>
        </aside>
    <?php endif; ?>

    <div class="news-content">
        <ul class="nav nav-tabs mb-3 justify-content-center">
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'all' ? 'active' : '' ?>"
                   href="/feed/?tab=all">Общие</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'rec' ? 'active' : '' ?>"
                   href="/feed/?tab=rec">Рекомендации</a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tab === 'subs' ? 'active' : '' ?>"
                   href="/feed/?tab=subs">Подписки</a>
            </li>
        </ul>

        <div class="d-flex justify-content-end mb-3">
            <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-outline-secondary active" data-view="list" title="Список">
                    ☰ Список
                </button>
                <button type="button" class="btn btn-outline-secondary" data-view="grid" title="Ячейки">
                    ⊞ Ячейки
                </button>
            </div>
        </div>

        <?php if ($tab === 'rec' && !$me): ?>
            <div class="alert alert-info">
                <a href="/login/">Войдите</a> или <a href="/register/">зарегистрируйтесь</a>,
                чтобы получать персональные рекомендации.
            </div>
        <?php elseif ($tab === 'subs' && !$me): ?>
            <div class="alert alert-info">
                <a href="/login/">Войдите</a> или <a href="/register/">зарегистрируйтесь</a>,
                чтобы видеть публикации авторов, на которых вы подписаны.
            </div>
        <?php elseif (empty($articles)): ?>
            <?php if ($tab === 'rec'): ?>
                <div class="alert alert-info">
                    Пока нет рекомендаций. <a href="/settings/">Настройте категории и теги</a>
                    в настройках.
                </div>
            <?php elseif ($tab === 'subs'): ?>
                <div class="alert alert-info">
                    Вы пока ни на кого не подписаны. Откройте <a href="/feed/?tab=all">общую ленту</a>
                    и подпишитесь на интересных авторов.
                </div>
            <?php else: ?>
                <div class="alert alert-info">Публикаций не найдено.</div>
            <?php endif; ?>
        <?php else: ?>
            <div class="feed-container" data-view="list">
                <?php foreach ($articles as $art): ?>
                    <?php
                    $tags = splitTags($art['tag_list']);
                    $visibleTags = array_slice($tags, 0, 5);
                    $hiddenTags = array_slice($tags, 5);
                    ?>

                    <div class="feed-item feed-item-list">
                        <div class="card article-card article-card-horizontal h-100">
                            <div class="row g-0 h-100">
                                <div class="col-12 col-md-4 article-card-image-wrap">
                                    <a href="/article/?id=<?= (int)$art['id'] ?>">
                                        <img src="/uploads/articles/<?= e($art['image']) ?>"
                                             alt="<?= e($art['title']) ?>">
                                    </a>
                                </div>
                                <div class="col-12 col-md-8">
                                    <div class="card-body d-flex flex-column h-100">
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <span class="badge bg-secondary"><?= e($art['category_name']) ?></span>
                                            <?php if (!empty($art['is_premium'])): ?>
                                                <span class="badge bg-warning">Премиум</span>
                                            <?php endif; ?>
                                        </div>
                                        <h4 class="card-title">
                                            <a href="/article/?id=<?= (int)$art['id'] ?>"
                                               class="text-decoration-none article-title-link">
                                                <?= e($art['title']) ?>
                                            </a>
                                        </h4>
                                        <p class="card-text small text-muted article-card-excerpt">
                                            <?= e(mb_substr(strip_tags($art['content']), 0, 220)) ?>…
                                        </p>

                                        <div class="tags-container mt-1 mb-2">
                                            <?php foreach ($visibleTags as $tag): ?>
                                                <span class="badge bg-light border tag-item">#<?= e($tag) ?></span>
                                            <?php endforeach; ?>
                                            <?php foreach ($hiddenTags as $tag): ?>
                                                <span class="badge bg-light border tag-item tag-hidden d-none">#<?= e($tag) ?></span>
                                            <?php endforeach; ?>
                                            <?php if (!empty($hiddenTags)): ?>
                                                <button type="button" class="btn btn-sm btn-link p-0 tag-expand-btn">
                                                    ▼ ещё
                                                </button>
                                            <?php endif; ?>
                                        </div>

                                        <div class="mt-auto d-flex justify-content-between align-items-center">
                                            <a href="/profile/?id=<?= (int)$art['author_id'] ?>"
                                               class="small text-decoration-none">
                                                <?= e($art['username']) ?>
                                            </a>
                                            <span class="small text-muted">
                                                <?= formatDate($art['published_at']) ?>
                                                · 👁 <?= (int)$art['views'] ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="feed-item feed-item-grid">
                        <div class="card article-card h-100">
                            <a href="/article/?id=<?= (int)$art['id'] ?>">
                                <img src="/uploads/articles/<?= e($art['image']) ?>"
                                     class="card-img-top" alt="<?= e($art['title']) ?>">
                            </a>
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="badge bg-secondary"><?= e($art['category_name']) ?></span>
                                    <?php if (!empty($art['is_premium'])): ?>
                                        <span class="badge bg-warning">Премиум</span>
                                    <?php endif; ?>
                                </div>
                                <h5 class="card-title">
                                    <a href="/article/?id=<?= (int)$art['id'] ?>"
                                       class="text-decoration-none article-title-link">
                                        <?= e($art['title']) ?>
                                    </a>
                                </h5>
                                <p class="card-text small text-muted article-card-excerpt">
                                    <?= e(mb_substr(strip_tags($art['content']), 0, 140)) ?>…
                                </p>
                                <div class="mt-auto d-flex justify-content-between align-items-center">
                                    <a href="/profile/?id=<?= (int)$art['author_id'] ?>"
                                       class="small text-decoration-none">
                                        <?= e($art['username']) ?>
                                    </a>
                                    <span class="small text-muted">👁 <?= (int)$art['views'] ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($pages > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php
                        $base = $_GET;
                        for ($p = 1; $p <= $pages; $p++):
                            $base['page'] = $p;
                            $url = '/feed/?' . http_build_query($base);
                        ?>
                            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                <a class="page-link" href="<?= e($url) ?>"><?= $p ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <?php if ($me && !empty($subscribedAuthors)): ?>
        <aside class="authors-sidebar">
            <h6 class="text-uppercase text-muted small mb-2">Подписки</h6>
            <ul class="list-unstyled mb-0">
                <?php foreach ($subscribedAuthors as $author): ?>
                    <li class="mb-2 author-item" data-author-id="<?= (int)$author['id'] ?>">
                        <a href="/profile/?id=<?= (int)$author['id'] ?>"
                           class="d-flex align-items-center gap-2 text-decoration-none">
                            <div class="author-avatar author-avatar-sm">
                                <?php if ($author['avatar']): ?>
                                    <img src="/uploads/avatars/<?= e($author['avatar']) ?>" alt="">
                                <?php else: ?>
                                    <span class="avatar-initials">
                                        <?= e(mb_strtoupper(mb_substr($author['username'], 0, 1))) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="min-w-0 flex-grow-1">
                                <div class="text-truncate small fw-semibold"><?= e($author['username']) ?></div>
                                <div class="text-muted tiny">
                                    <span class="subscribers-count"><?= (int)$author['subscribers_count'] ?></span> подп.
                                </div>
                            </div>
                        </a>
                        <button type="button"
                                class="btn btn-sm btn-outline-secondary w-100 mt-1 subscribe-toggle-btn"
                                data-author-id="<?= (int)$author['id'] ?>"
                                data-subscribed="1"
                                data-csrf="<?= e(csrfToken()) ?>">
                            Отписаться
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
        </aside>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>