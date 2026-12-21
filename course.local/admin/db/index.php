<?php
require_once __DIR__ . '/../../includes/init.php';

requireRole('admin');

$errors = [];
$success = [];
$searchResult = null;
$tables = adminListTables();

$addTable = $_GET['add_table'] ?? '';
if ($addTable !== '' && !in_array($addTable, $tables, true)) {
    $addTable = '';
}
$addColumns = $addTable !== '' ? adminListColumns($addTable) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'add_row') {
        $table = $_POST['table'] ?? '';
        $values = $_POST['values'] ?? [];

        if (!is_array($values)) {
            $values = [];
        }

        $err = adminInsertRow($table, $values);
        if ($err) {
            $errors[] = $err;
        } else {
            $success[] = 'Строка добавлена в таблицу «' . e($table) . '»';
        }
    }

    if ($action === 'create_table') {
        $sql = $_POST['sql'] ?? '';
        $err = adminCreateTable($sql);
        if ($err) {
            $errors[] = $err;
        } else {
            $success[] = 'Таблица создана';
            $tables = adminListTables();
        }
    }

    if ($action === 'search') {
        $query = trim($_POST['query'] ?? '');
        if (preg_match('/^([a-zA-Z0-9_]+)\s*;\s*([a-zA-Z0-9_]+)\s*:\s*(.*)$/', $query, $m)) {
            $searchResult = adminSearchTable($m[1], $m[2], $m[3]);
        } else {
            $errors[] = 'Формат запроса: table;column:value';
        }
    }
}

$pageTitle = 'База данных';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="mb-0">База данных</h1>
    <a href="/admin/" class="btn btn-outline-secondary">← В админку</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $err): ?>
            <div><?= $err ?></div>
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

<div class="card mb-4">
    <div class="card-body">
        <h5 class="card-title">Добавить строку в таблицу</h5>
        <form method="get" class="row g-2 mb-3">
            <div class="col-md-8">
                <select name="add_table" class="form-select">
                    <option value="">— выберите таблицу —</option>
                    <?php foreach ($tables as $t): ?>
                        <option value="<?= e($t) ?>" <?= $addTable === $t ? 'selected' : '' ?>>
                            <?= e($t) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-outline-primary w-100">Показать поля</button>
            </div>
        </form>

        <?php if ($addTable !== '' && !empty($addColumns)): ?>
            <form method="post">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="add_row">
                <input type="hidden" name="table" value="<?= e($addTable) ?>">

                <?php foreach ($addColumns as $col): ?>
                    <?php
                    if (stripos($col['Extra'], 'auto_increment') !== false) {
                        continue;
                    }
                    ?>
                    <div class="mb-2">
                        <label class="form-label small">
                            <code><?= e($col['Field']) ?></code>
                            <span class="text-muted"><?= e($col['Type']) ?></span>
                            <?php if ($col['Null'] === 'NO' && $col['Default'] === null): ?>
                                <span class="text-danger">*</span>
                            <?php endif; ?>
                        </label>
                        <input type="text"
                               name="values[<?= e($col['Field']) ?>]"
                               class="form-control form-control-sm"
                               value="">
                    </div>
                <?php endforeach; ?>

                <button type="submit" class="btn btn-primary mt-2">Добавить</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="card mb-4">
    <div class="card-body">
        <h5 class="card-title">Поиск по таблице</h5>
        <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="search">

            <div class="input-group">
                <input type="text" name="query" class="form-control"
                       placeholder="table;column:value, например users;username:john"
                       value="<?= e($_POST['query'] ?? '') ?>" required>
                <button type="submit" class="btn btn-primary">Найти</button>
            </div>
            <div class="form-text">
                Формат: <code>имя_таблицы;имя_столбца:значение</code>. Поиск через LIKE %значение%.
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <h5 class="card-title">Создать таблицу</h5>
        <form method="post">
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create_table">

            <textarea name="sql" rows="6" class="form-control font-monospace"
                      placeholder="CREATE TABLE IF NOT EXISTS my_table (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
)" required></textarea>
            <div class="form-text">
                Только <code>CREATE TABLE</code>. Разрешена одна команда, без <code>;</code> в середине.
            </div>
            <button type="submit" class="btn btn-primary mt-2">Создать</button>
        </form>
    </div>
</div>

<?php if (is_array($searchResult) && isset($searchResult['error'])): ?>
    <div class="alert alert-danger mt-3"><?= e($searchResult['error']) ?></div>
<?php endif; ?>

<?php if (is_array($searchResult) && isset($searchResult['rows'])): ?>
    <div class="modal fade" id="searchResultModal" tabindex="-1">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Результат поиска</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <?php if (empty($searchResult['rows'])): ?>
                        <div class="text-muted">Ничего не найдено.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-striped">
                                <thead>
                                <tr>
                                    <?php foreach ($searchResult['columns'] as $c): ?>
                                        <th><?= e($c) ?></th>
                                    <?php endforeach; ?>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($searchResult['rows'] as $row): ?>
                                    <tr>
                                        <?php foreach ($searchResult['columns'] as $c): ?>
                                            <td><?= e($row[$c] ?? '') ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="text-muted small">
                            Найдено: <?= count($searchResult['rows']) ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Закрыть</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var modalEl = document.getElementById('searchResultModal');
            if (modalEl) {
                new bootstrap.Modal(modalEl).show();
            }
        });
    </script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>