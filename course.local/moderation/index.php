<?php
require_once __DIR__ . '/../includes/init.php';

requireRole(['moderator', 'admin']);

$filters = [
    'category_id' => isset($_GET['category']) ? (int)$_GET['category'] : 0,
    'sort'        => $_GET['sort'] ?? 'newest',
    'username'    => trim($_GET['username'] ?? ''),
];

$showAllPending = !empty($_GET['all_pending']);
$showAllReports = !empty($_GET['all_reports']);

$pendingLimit  = $showAllPending ? 100 : 8;
$pendingOffset = $showAllPending ? 0 : 0;
$reportsLimit  = $showAllReports ? 100 : 8;

$pending = getPendingArticles($pendingLimit, $pendingOffset, $filters);
$pendingTotal = countPendingArticles($filters);
$reports = getNewReports($reportsLimit, 0);
$reportsTotal = countNewReports();
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();

$pageTitle = 'Модерация';
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="mb-4">Панель модератора</h1>

<section class="mb-5">
    <div class="d-flex align-items-center mb-3">
        <h2 class="mb-0">На модерации</h2>
        <span class="badge bg-warning text-dark ms-2"><?= $pendingTotal ?></span>
    </div>

    <form method="get" class="row g-2 mb-3">
        <div class="col-md-3">
            <select name="category" class="form-select">
                <option value="0">Все категории</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>"
                        <?= $filters['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <input type="text" name="username" class="form-control"
                   placeholder="Автор (username)"
                   value="<?= e($filters['username']) ?>">
        </div>
        <div class="col-md-3">
            <select name="sort" class="form-select">
                <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Сначала новые</option>
                <option value="oldest" <?= $filters['sort'] === 'oldest' ? 'selected' : '' ?>>Сначала старые</option>
            </select>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary w-100">Применить</button>
        </div>
    </form>

    <?php if (empty($pending)): ?>
        <div class="alert alert-info">Нет публикаций на модерации.</div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
            <?php foreach ($pending as $art): ?>
                <div class="col">
                    <div class="card h-100">
                        <img src="/uploads/articles/<?= e($art['image']) ?>"
                             class="card-img-top article-card-thumb" alt="">
                        <div class="card-body d-flex flex-column">
                            <span class="badge bg-secondary align-self-start mb-2">
                                <?= e($art['category_name']) ?>
                            </span>
                            <h6 class="card-title"><?= e($art['title']) ?></h6>
                            <div class="small text-muted mb-2">
                                Автор: <strong><?= e($art['username']) ?></strong><br>
                                <span class="text-muted">@<?= e($art['login']) ?></span><br>
                                <?= formatDate($art['created_at']) ?>
                            </div>
                            <a href="/moderation/article/?id=<?= (int)$art['id'] ?>"
                               class="btn btn-sm btn-primary mt-auto">
                                Открыть
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($pendingTotal > $pendingLimit): ?>
            <div class="text-center mt-3">
                <a href="/moderation/?all_pending=1<?= $filters['category_id'] ? '&category=' . $filters['category_id'] : '' ?><?= $filters['username'] !== '' ? '&username=' . urlencode($filters['username']) : '' ?>"
                   class="btn btn-outline-primary">
                    Показать все (<?= $pendingTotal ?>)
                </a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<section>
    <div class="d-flex align-items-center mb-3">
        <h2 class="mb-0" id="reports">Жалобы</h2>
        <span class="badge bg-danger ms-2"><?= $reportsTotal ?></span>
    </div>

    <?php if (empty($reports)): ?>
        <div class="alert alert-info">Нет активных жалоб.</div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3">
            <?php foreach ($reports as $report): ?>
                <?php
                $count = (int)$report['report_count'];
                $badgeClass = $count > 1 ? 'bg-danger' : 'bg-warning text-dark';
                $word = $count === 1 ? 'жалоба' : 'жалоб';
                ?>
                <div class="col">
                    <div class="card h-100">
                        <img src="/uploads/articles/<?= e($report['article_image']) ?>"
                             class="card-img-top article-card-thumb" alt="">
                        <div class="card-body d-flex flex-column">
                            <span class="badge <?= $badgeClass ?> align-self-start mb-2">
                                <?= $count ?> <?= $word ?>
                            </span>
                            <h6 class="card-title"><?= e($report['article_title']) ?></h6>
                            <div class="small text-muted mb-2">
                                Автор: <?= e($report['author_username']) ?><br>
                                Последняя жалоба: <?= formatDate($report['last_report_at']) ?>
                            </div>
                            <a href="/moderation/article/?id=<?= (int)$report['article_id'] ?>"
                               class="btn btn-sm btn-primary mt-auto">
                                Разобрать
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($reportsTotal > $reportsLimit): ?>
            <div class="text-center mt-3">
                <a href="/moderation/?all_reports=1" class="btn btn-outline-primary">
                    Показать все (<?= $reportsTotal ?>)
                </a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>