<?php
require_once __DIR__ . '/../../includes/init.php';

requireRole('admin');

$status = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

if (!in_array($status, ['', 'draft', 'pending', 'active', 'removed'], true)) {
    $status = '';
}

$articles = adminGetArticles($status, $search);

$pageTitle = 'Статьи';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="mb-0">Статьи</h1>
    <a href="/admin/" class="btn btn-outline-secondary">← В админку</a>
</div>

<form method="get" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="status" class="form-select">
            <option value="">Все статусы</option>
            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Активные</option>
            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>На модерации</option>
            <option value="removed" <?= $status === 'removed' ? 'selected' : '' ?>>Снятые</option>
            <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Черновики</option>
        </select>
    </div>
    <div class="col-md-6">
        <input type="search" name="search" class="form-control"
               placeholder="заголовок или автор"
               value="<?= e($search) ?>">
    </div>
    <div class="col-md-3">
        <button type="submit" class="btn btn-primary w-100">Применить</button>
    </div>
</form>

<?php if (empty($articles)): ?>
    <div class="alert alert-info">Статей не найдено.</div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
            <tr>
                <th>ID</th>
                <th>Заголовок</th>
                <th>Автор</th>
                <th>Категория</th>
                <th>Статус</th>
                <th>Премиум</th>
                <th>Просмотры</th>
                <th>Опубликовано</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($articles as $a): ?>
                <tr>
                    <td><?= (int)$a['id'] ?></td>
                    <td>
                        <a href="/article/?id=<?= (int)$a['id'] ?>" target="_blank">
                            <?= e(mb_substr($a['title'], 0, 60)) ?>
                        </a>
                    </td>
                    <td>
                        <a href="/profile/?id=<?= (int)$a['author_id'] ?>">
                            <?= e($a['username']) ?>
                        </a>
                    </td>
                    <td><?= e($a['category_name']) ?></td>
                    <td>
                        <?php
                        $badge = [
                            'active'  => 'bg-success',
                            'pending' => 'bg-warning text-dark',
                            'draft'   => 'bg-secondary',
                            'removed' => 'bg-danger',
                        ][$a['status']] ?? 'bg-secondary';
                        ?>
                        <span class="badge <?= $badge ?>"><?= e($a['status']) ?></span>
                    </td>
                    <td><?= $a['is_premium'] ? 'Да' : '—' ?></td>
                    <td><?= (int)$a['views'] ?></td>
                    <td class="small">
                        <?= $a['published_at'] ? formatDate($a['published_at']) : '—' ?>
                    </td>
                    <td class="text-end">
                        <a href="/editor/?id=<?= (int)$a['id'] ?>"
                           class="btn btn-sm btn-outline-primary">
                            Редактировать
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>