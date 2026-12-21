<?php
require_once __DIR__ . '/../../includes/init.php';

requireAuth();
$me = currentUser();
$isMod = hasRole(['moderator', 'admin']);
$serviceId = getServiceUserId();
$partnerId = (int)($_GET['with'] ?? 0);

if (!$partnerId) {
    redirect('/messages/');
}

if ($isMod && $partnerId == $serviceId) {
    redirect('/messages/');
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$partnerId]);
$partner = $stmt->fetch();

if (!$partner) {
    http_response_code(404);
    include $_SERVER['DOCUMENT_ROOT'] . '/404.php';
    exit;
}

$partnerIsMod = in_array($partner['role'], ['moderator', 'admin']);

if (!$isMod && $partnerIsMod) {
    redirect('/messages/chat/?with=' . $serviceId);
}

$isSupport = false;
if ($partnerId == $serviceId) {
    $isSupport = true;
} elseif ($isMod && in_array($partner['role'], ['user', 'publisher'])) {
    $isSupport = true;
}

if (isPublishBlocked($partnerId) && !$isSupport) {
    redirect('/messages/');
}

if (isPublishBlocked($me['id']) && !$isSupport) {
    redirect('/messages/');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $text = trim($_POST['text'] ?? '');
    if (mb_strlen($text) >= 1) {
        $isService = 0;

        if ($isMod && !$partnerIsMod && $partnerId != $serviceId) {
            $isService = 1;
        }

        $pdo->prepare(
            'INSERT INTO messages (sender_id, receiver_id, text, is_service) VALUES (?, ?, ?, ?)'
        )->execute([$me['id'], $partnerId, $text, $isService]);
    }

    redirect('/messages/chat/?with=' . $partnerId);
}

markChatRead($me, $partnerId, $isSupport);

$messages = getChatMessages($me, $partnerId, $isSupport);

$isSupportUser = $isSupport && $partnerId == $serviceId;
$displayPartnerName = $isSupportUser ? getServiceDisplayName() : $partner['username'];

$pageTitle = 'Чат с ' . $displayPartnerName;
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex align-items-center gap-3 mb-3">
    <a href="/messages/" class="btn btn-sm btn-outline-secondary">← К списку</a>
    <h1 class="mb-0"><?= e($displayPartnerName) ?></h1>
</div>

<?php
$lastMsgId = 0;
if (!empty($messages)) {
    $lastMsgId = (int)end($messages)['id'];
}
?>
<div class="chat-container" id="chatContainer"
     data-partner="<?= (int)$partnerId ?>"
     data-since="<?= $lastMsgId ?>">
    <?php if (empty($messages)): ?>
        <div class="text-center text-muted my-auto chat-empty">Сообщений пока нет.</div>
    <?php else: ?>
        <?php foreach ($messages as $msg): ?>
            <?php
            $isOwn = ((int)$msg['sender_id'] === (int)$me['id']);
            $displayName = $msg['sender_username'];

            if (!$isOwn && $isSupport && !$isMod) {
                if (in_array($msg['sender_role'], ['moderator', 'admin']) || (int)$msg['is_service'] === 1) {
                    $displayName = getServiceDisplayName();
                }
            }
            ?>
            <div class="chat-message <?= $isOwn ? 'own' : 'other' ?>"
                 data-message-id="<?= (int)$msg['id'] ?>">
                <?php if (!$isOwn): ?>
                    <div class="sender-name"><?= e($displayName) ?></div>
                <?php endif; ?>
                <div><?= renderMessageText($msg['text'], (int)$msg['is_service'] === 1) ?></div>
                <div class="message-time"><?= formatDate($msg['created_at']) ?></div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<form method="post" class="mt-3" id="chatForm" data-partner="<?= (int)$partnerId ?>">
    <?= csrfField() ?>
    <input type="hidden" name="with" value="<?= (int)$partnerId ?>">
    <div class="input-group">
        <textarea name="text" id="chatText" rows="2" class="form-control"
                  placeholder="Ваше сообщение..." required></textarea>
        <button type="submit" class="btn btn-primary">Отправить</button>
    </div>
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>