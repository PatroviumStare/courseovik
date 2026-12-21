<?php
require_once __DIR__ . '/../../includes/init.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'unauthorized']);
    exit;
}

$me = currentUser();
$isMod = hasRole(['moderator', 'admin']);
$serviceId = getServiceUserId();
$partnerId = (int)($_GET['with'] ?? 0);
$sinceId = (int)($_GET['since'] ?? 0);
$markRead = !empty($_GET['mark_read']);

if (!$partnerId || ($isMod && $partnerId == $serviceId)) {
    echo json_encode(['messages' => []]);
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$partnerId]);
$partner = $stmt->fetch();

if (!$partner) {
    echo json_encode(['messages' => []]);
    exit;
}

$partnerIsMod = in_array($partner['role'], ['moderator', 'admin']);

if (!$isMod && $partnerIsMod) {
    echo json_encode(['messages' => []]);
    exit;
}

$isSupport = false;
if ($partnerId == $serviceId) {
    $isSupport = true;
} elseif ($isMod && in_array($partner['role'], ['user', 'publisher'])) {
    $isSupport = true;
}

if (isPublishBlocked($partnerId) && !$isSupport) {
    echo json_encode(['messages' => []]);
    exit;
}

if (isPublishBlocked($me['id']) && !$isSupport) {
    echo json_encode(['messages' => []]);
    exit;
}

$messages = getChatMessages($me, $partnerId, $isSupport, $sinceId);

if ($markRead && !empty($messages)) {
    markChatRead($me, $partnerId, $isSupport);
}

$result = [];
foreach ($messages as $msg) {
    $isOwn = ((int)$msg['sender_id'] === (int)$me['id']);
    $displayName = $msg['sender_username'];

    if (!$isOwn && $isSupport && !$isMod) {
        if (in_array($msg['sender_role'], ['moderator', 'admin']) || (int)$msg['is_service'] === 1) {
            $displayName = getServiceDisplayName();
        }
    }

    $result[] = [
        'id'          => (int)$msg['id'],
        'own'         => $isOwn,
        'sender_name' => $displayName,
        'text_html'   => renderMessageText($msg['text'], (int)$msg['is_service'] === 1),
        'created_at'  => formatDate($msg['created_at']),
    ];
}

echo json_encode(['messages' => $result], JSON_UNESCAPED_UNICODE);