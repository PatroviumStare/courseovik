<?php
require_once __DIR__ . '/../includes/init.php';

$filters = [
    'include_cats' => [],
    'exclude_cats' => [],
    'time'         => '',
    'sort'         => 'date',
];

$perPage = 12;
$articles = getActiveArticles($filters, $perPage, 0);

$sliderArticles = getSliderArticles();

$pageTitle = 'Главная';
$mainClass = 'main-wide';
require_once __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($sliderArticles)): ?>
<section id="hero" class="hero-bg py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-12 col-lg-6 mb-4 mb-lg-0">
                <h1 class="display-5 fw-bold mb-3">Новостной портал</h1>
                <p class="lead mb-4">
                    Свежие публикации, аналитика и обзоры. Следите за актуальными событиями,
                    читайте статьи сообщества и обсуждайте материалы вместе с другими читателями.
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="/feed/" class="btn btn-light">Лента новостей</a>
                    <a href="/search/" class="btn btn-outline-light">Поиск</a>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <div id="mainSlider" class="carousel slide" data-bs-ride="carousel">
                    <div class="carousel-indicators">
                        <?php foreach ($sliderArticles as $i => $art): ?>
                            <button type="button" data-bs-target="#mainSlider"
                                    data-bs-slide-to="<?= $i ?>"
                                    <?= $i === 0 ? 'class="active"' : '' ?>></button>
                        <?php endforeach; ?>
                    </div>
                    <div class="carousel-inner rounded-3">
                        <?php foreach ($sliderArticles as $i => $art): ?>
                            <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                                <a href="/article/?id=<?= (int)$art['id'] ?>" class="text-decoration-none article-title-link">
                                    <div class="slider-item">
                                        <img src="/uploads/articles/<?= e($art['image']) ?>" alt="">
                                        <div class="slider-caption">
                                            <?php if ($art['is_premium']): ?>
                                                <span class="badge bg-warning text-light mb-2">Премиум</span>
                                            <?php endif; ?>
                                            <span class="badge bg-secondary mb-2"><?= e($art['category_name']) ?></span>
                                            <h3 class="text-white mb-0"><?= e($art['title']) ?></h3>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button class="carousel-control-prev" type="button" data-bs-target="#mainSlider" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon"></span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#mainSlider" data-bs-slide="next">
                        <span class="carousel-control-next-icon"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<div class="news-content">
    <h2 class="mb-4">Последние публикации</h2>

    <?php if (empty($articles)): ?>
        <div class="alert alert-info">Публикаций не найдено.</div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-md-2 g-4">
            <?php foreach ($articles as $art): ?>
                <?php
                $tags = splitTags($art['tag_list']);
                $visibleTags = array_slice($tags, 0, 5);
                $hiddenTags = array_slice($tags, 5);
                ?>
                <div class="col">
                    <div class="card article-card article-card-horizontal h-100">
                        <div class="row g-0 h-100">
                            <div class="col-12 col-md-5 article-card-image-wrap">
                                <a href="/article/?id=<?= (int)$art['id'] ?>">
                                    <img src="/uploads/articles/<?= e($art['image']) ?>"
                                         alt="<?= e($art['title']) ?>">
                                </a>
                            </div>
                            <div class="col-12 col-md-7">
                                <div class="card-body d-flex flex-column h-100">
                                    <span class="badge bg-secondary align-self-start mb-2">
                                        <?= e($art['category_name']) ?>
                                    </span>
                                    <h5 class="card-title">
                                        <a href="/article/?id=<?= (int)$art['id'] ?>"
                                           class="text-decoration-none">
                                            <?= e($art['title']) ?>
                                        </a>
                                    </h5>
                                    <p class="card-text small text-muted article-card-excerpt">
                                        <?= e(mb_substr(strip_tags($art['content']), 0, 160)) ?>…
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
                                            👁 <?= (int)$art['views'] ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-4">
            <a href="/feed/" class="btn btn-primary btn-lg">Лента новостей →</a>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>