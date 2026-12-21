<?php
require_once __DIR__ . '/../includes/init.php';

requireAuth();
$me = currentUser();
$chats = getChatList($me);

$pageTitle = 'Сообщения';
require_once __DIR__ . '/../includes/header.php';
?>
<h1 class="mb-4">Сообщения</h1>

<?php if (empty($chats)): ?>
    <div class="alert alert-info">
        У вас пока нет переписок. Начните диалог со страницы профиля пользователя.
    </div>
<?php else: ?>
    <div class="list-group">
        <?php foreach ($chats as $chat): ?>
            <?php
            $partner = $chat['partner'];
            if (!$partner) {
                continue;
            }

            $isSupportUser = $chat['is_support'] && (int)$chat['partner_id'] === (int)getServiceUserId();
            $displayName = $isSupportUser ? getServiceDisplayName() : $partner['username'];
            ?>
            <a href="/messages/chat/?with=<?= (int)$chat['partner_id'] ?>"
               class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                <div class="author-avatar">
                    <?php if (!$isSupportUser && $partner['avatar']): ?>
                        <img src="/uploads/avatars/<?= e($partner['avatar']) ?>" alt="">
                    <?php else: ?>
                        <span class="avatar-initials">
                            <?= e(mb_strtoupper(mb_substr($displayName, 0, 1))) ?>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="flex-grow-1">
                    <div class="fw-semibold"><?= e($displayName) ?></div>
                    <?php if ($chat['last_message']): ?>
                        <div class="small text-muted text-truncate" style="max-width: 400px;">
                            <?= e(mb_substr($chat['last_message']['text'], 0, 80)) ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="text-end">
                    <?php if ($chat['last_message']): ?>
                        <div class="small text-muted">
                            <?= formatDate($chat['last_message']['created_at']) ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($chat['unread'] > 0): ?>
                        <span class="badge bg-danger"><?= (int)$chat['unread'] ?></span>
                    <?php endif; ?>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>