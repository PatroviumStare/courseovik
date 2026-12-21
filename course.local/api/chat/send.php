<?php
require_once __DIR__ . '/../../includes/init.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'method not allowed']);
    exit;
}

$me = currentUser();
$isMod = hasRole(['moderator', 'admin']);
$serviceId = getServiceUserId();

$partnerId = (int)($_POST['with'] ?? 0);
$text = trim($_POST['text'] ?? '');

if (!$partnerId || $text === '') {
    echo json_encode(['error' => 'bad request']);
    exit;
}

if (!verifyCsrfSilent()) {
    http_response_code(400);
    echo json_encode(['error' => 'csrf']);
    exit;
}

if ($isMod && $partnerId == $serviceId) {
    echo json_encode(['error' => 'bad request']);
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$partnerId]);
$partner = $stmt->fetch();

if (!$partner) {
    echo json_encode(['error' => 'not found']);
    exit;
}

$partnerIsMod = in_array($partner['role'], ['moderator', 'admin']);

if (!$isMod && $partnerIsMod) {
    echo json_encode(['error' => 'forbidden']);
    exit;
}

$isSupport = ($partnerId == $serviceId)
    || ($isMod && in_array($partner['role'], ['user', 'publisher']));

if (isPublishBlocked($partnerId) && !$isSupport) {
    echo json_encode(['error' => 'blocked']);
    exit;
}

if (isPublishBlocked($me['id']) && !$isSupport) {
    echo json_encode(['error' => 'blocked']);
    exit;
}

$isService = ($isMod && !$partnerIsMod && $partnerId != $serviceId) ? 1 : 0;

$pdo->prepare(
    'INSERT INTO messages (sender_id, receiver_id, text, is_service) VALUES (?, ?, ?, ?)'
)->execute([$me['id'], $partnerId, $text, $isService]);

$newId = (int)$pdo->lastInsertId();

echo json_encode([
    'ok'         => true,
    'id'         => $newId,
    'text_html'  => renderMessageText($text, $isService === 1),
    'created_at' => formatDate(date('Y-m-d H:i:s')),
], JSON_UNESCAPED_UNICODE);