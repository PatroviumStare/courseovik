<?php
require_once __DIR__ . '/../includes/init.php';

requireAuth();

if (!canPublish()) {
    redirect('/home/');
}

$user = currentUser();

$articleId = null;
if (isset($_POST['article_id'])) {
    $articleId = (int) $_POST['article_id'];
} elseif (isset($_GET['id'])) {
    $articleId = (int) $_GET['id'];
} else {
    $articleId = 0;
}

$article = null;
$sources = [];
$articleTags = [];

if ($articleId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM articles WHERE id = ? AND is_deleted = 0');
    $stmt->execute([$articleId]);
    $article = $stmt->fetch();

    if (!$article) {
        http_response_code(404);
        include $_SERVER['DOCUMENT_ROOT'] . '/404.php';
        exit;
    }

    $canEdit = ($article['author_id'] == $user['id']) || hasRole(['admin', 'moderator']);
    if (!$canEdit) {
        http_response_code(404);
        include $_SERVER['DOCUMENT_ROOT'] . '/404.php';
        exit;
    }

    if (!hasRole(['admin', 'moderator'])) {
        if (!in_array($article['status'], ['draft', 'removed'])) {
            redirect('/home/');
        }
        if ($article['cannot_resubmit']) {
            http_response_code(404);
            include $_SERVER['DOCUMENT_ROOT'] . '/404.php';
            exit;
        }
    }

    $stmt = $pdo->prepare('SELECT url FROM article_sources WHERE article_id = ?');
    $stmt->execute([$articleId]);
    $sources = array_column($stmt->fetchAll(), 'url');

    $stmt = $pdo->prepare(
        'SELECT t.name FROM article_tags at
         JOIN tags t ON at.tag_id = t.id
         WHERE at.article_id = ?'
    );
    $stmt->execute([$articleId]);
    $articleTags = array_column($stmt->fetchAll(), 'name');
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $title = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $sourcesText = trim($_POST['sources'] ?? '');
    $tagsText = trim($_POST['tags'] ?? '');
    $action = $_POST['action'] ?? 'draft';

    if (mb_strlen($title) < 5) {
        $errors[] = 'Заголовок должен быть не короче 5 символов';
    }
    if (mb_strlen($content) < 20) {
        $errors[] = 'Содержание слишком короткое';
    }
    if (!$categoryId) {
        $errors[] = 'Выберите категорию';
    }

    $tagsArray = [];
    if ($tagsText !== '') {
        $tagsArray = array_filter(array_map('trim', explode(',', $tagsText)));
        $tagsArray = array_unique(array_map('mb_strtolower', $tagsArray));
        if (count($tagsArray) > 12) {
            $errors[] = 'Максимум 12 тегов';
        }
    }

    $imageName = $article['image'] ?? null;

    if (!empty($_FILES['image']['name'])) {
        $file = $_FILES['image'];
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Ошибка загрузки изображения';
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $errors[] = 'Изображение больше 5 МБ';
        } elseif (!in_array($file['type'], $allowed, true)) {
            $errors[] = 'Допустимы только JPEG, PNG, WebP';
        } else {
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $newName = uniqid('art_') . '.' . $ext;
            move_uploaded_file($file['tmp_name'], $_SERVER['DOCUMENT_ROOT'] . '/uploads/articles/' . $newName);
            $imageName = $newName;
        }
    }

    if (!$imageName) {
        $errors[] = 'Загрузите основное изображение';
    }

    if (!$errors) {
        $adminSave = ($action === 'admin_save' && hasRole('admin') && $articleId > 0);

        if ($adminSave) {
            $pdo->prepare(
                'UPDATE articles
             SET title = ?, subtitle = ?, content = ?, category_id = ?, image = ?
             WHERE id = ?'
            )->execute([$title, $subtitle, $content, $categoryId, $imageName, $articleId]);
        } else {
            $isPublisher = hasRole('publisher');
            $status = $action === 'submit'
                ? ($isPublisher ? 'active' : 'pending')
                : 'draft';

            if ($articleId > 0) {
                $pdo->prepare(
                    'UPDATE articles
                 SET title = ?, subtitle = ?, content = ?, category_id = ?, image = ?,
                     status = ?, rejection_reason = NULL, cannot_resubmit = 0
                 WHERE id = ?'
                )->execute([$title, $subtitle, $content, $categoryId, $imageName, $status, $articleId]);
            } else {
                $publishedAt = $status === 'active' ? date('Y-m-d H:i:s') : null;
                $pdo->prepare(
                    'INSERT INTO articles
                 (author_id, category_id, title, subtitle, content, image, status, published_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
                )->execute([
                            $user['id'],
                            $categoryId,
                            $title,
                            $subtitle,
                            $content,
                            $imageName,
                            $status,
                            $publishedAt,
                        ]);
                $articleId = (int) $pdo->lastInsertId();
            }
        }

        $pdo->prepare('DELETE FROM article_sources WHERE article_id = ?')->execute([$articleId]);
        if ($sourcesText !== '') {
            $lines = array_filter(array_map('trim', explode("\n", $sourcesText)));
            $ins = $pdo->prepare('INSERT INTO article_sources (article_id, url) VALUES (?, ?)');
            foreach ($lines as $url) {
                if (filter_var($url, FILTER_VALIDATE_URL)) {
                    $ins->execute([$articleId, $url]);
                }
            }
        }

        $pdo->prepare('DELETE FROM article_tags WHERE article_id = ?')->execute([$articleId]);
        foreach ($tagsArray as $tagName) {
            $slug = generateSlug($tagName);
            $stmt = $pdo->prepare('SELECT id FROM tags WHERE name = ?');
            $stmt->execute([$tagName]);
            $tagId = $stmt->fetchColumn();

            if (!$tagId) {
                $stmt = $pdo->prepare('INSERT INTO tags (name, slug) VALUES (?, ?)');
                $stmt->execute([$tagName, $slug]);
                $tagId = (int) $pdo->lastInsertId();
            }

            $pdo->prepare('INSERT IGNORE INTO article_tags (article_id, tag_id) VALUES (?, ?)')
                ->execute([$articleId, $tagId]);
        }

        if ($adminSave) {
            redirect('/admin/articles/');
        }

        if ($action === 'submit') {
            if ($status === 'active') {
                redirect('/article/?id=' . $articleId);
            }
            redirect('/profile/?id=' . $user['id']);
        }

        redirect('/editor/?id=' . $articleId . '&saved=1');
    }
}

$drafts = getUserDrafts($user['id']);
$draftsJson = [];
foreach ($drafts as $d) {
    $draftsJson[(string) $d['id']] = [
        'title' => (string) ($d['title'] ?? ''),
        'subtitle' => (string) ($d['subtitle'] ?? ''),
        'content' => (string) ($d['content'] ?? ''),
        'category_id' => (string) ($d['category_id'] ?? ''),
        'image' => (string) ($d['image'] ?? ''),
        'tags' => (string) ($d['tags'] ?? ''),
        'sources' => (string) ($d['sources'] ?? ''),
    ];
}

$pageTitle = $articleId ? 'Редактирование' : 'Новая публикация';
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="mb-4"><?= $articleId ? 'Редактирование' : 'Новая публикация' ?></h1>

<?php if (!empty($_GET['saved'])): ?>
    <div class="alert alert-success">Черновик сохранён.</div>
<?php endif; ?>

<?php if ($article && $article['status'] === 'removed' && !empty($article['rejection_reason'])): ?>
    <div class="alert alert-warning">
        <strong>Публикация снята.</strong> Причина: <?= e($article['rejection_reason']) ?>
    </div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $err): ?>
            <div><?= e($err) ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
    <?= csrfField() ?>
    <input type="hidden" name="article_id" id="articleIdField" value="<?= (int) $articleId ?>">

    <div class="row">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-body">
                    <label class="form-label">Черновики</label>
                    <select id="draftSelect" class="form-select">
                        <option value="">— Не выбрано —</option>
                        <option value="new">— Новый черновик —</option>
                        <?php foreach ($drafts as $d): ?>
                            <option value="<?= (int) $d['id'] ?>" <?= (int) $articleId === (int) $d['id'] ? 'selected' : '' ?>>
                                <?= e($d['title'] ?: 'Без названия') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">
                        Выбор черновика заполнит поля ниже. Не забудьте нажать «Сохранить как черновик».
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Заголовок</label>
                <input type="text" name="title" class="form-control" required
                    value="<?= e($_POST['title'] ?? $article['title'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Подзаголовок</label>
                <input type="text" name="subtitle" class="form-control"
                    value="<?= e($_POST['subtitle'] ?? $article['subtitle'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Содержание</label>
                <textarea name="content" rows="14" class="form-control"
                    required><?= e($_POST['content'] ?? $article['content'] ?? '') ?></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">Источники (по одной ссылке в строке)</label>
                <textarea name="sources" rows="4"
                    class="form-control"><?= e($_POST['sources'] ?? implode("\n", $sources)) ?></textarea>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="mb-3">
                <label class="form-label">Категория</label>
                <select name="category_id" class="form-select" required>
                    <option value="">— выберите —</option>
                    <?php foreach ($categories as $cat): ?>
                        <?php $sel = ($_POST['category_id'] ?? $article['category_id'] ?? 0) == $cat['id']; ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= $sel ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">Теги (через запятую, до 12)</label>
                <input type="text" name="tags" class="form-control"
                    value="<?= e($_POST['tags'] ?? implode(', ', $articleTags)) ?>"
                    placeholder="китай, экономика, санкции">
            </div>

            <div class="mb-3">
                <label class="form-label">Основное изображение</label>
                <input type="file" name="image" id="imageInput" class="form-control"
                    accept="image/jpeg,image/png,image/webp" <?= !$article ? 'required' : '' ?>>
                <div class="form-text">JPEG / PNG / WebP, до 5 МБ</div>
                <img id="imagePreview" src="<?= $article ? '/uploads/articles/' . e($article['image']) : '' ?>"
                    class="img-fluid mt-2 <?= $article ? '' : 'd-none' ?>" style="max-height: 220px;">
            </div>

            <hr>
            <div class="d-grid gap-2">
                <?php if (hasRole('admin') && $articleId > 0): ?>
                    <button type="submit" name="action" value="admin_save" class="btn btn-primary">
                        Сохранить (статус не меняется)
                    </button>
                <?php else: ?>
                    <button type="submit" name="action" value="submit" class="btn btn-primary">
                        <?= hasRole('publisher') ? 'Опубликовать' : 'Отправить на модерацию' ?>
                    </button>
                    <button type="submit" name="action" value="draft" class="btn btn-outline-secondary">
                        Сохранить как черновик
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</form>

<script id="draftsData"
    type="application/json"><?= json_encode($draftsJson, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>