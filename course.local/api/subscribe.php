<?php
require_once __DIR__ . '/../includes/init.php';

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

if (!verifyCsrfSilent()) {
    http_response_code(400);
    echo json_encode(['error' => 'csrf']);
    exit;
}

$me = currentUser();
$action = $_POST['action'] ?? '';
$targetType = $_POST['target_type'] ?? '';
$targetId = (int)($_POST['target_id'] ?? 0);

if (!in_array($action, ['subscribe', 'unsubscribe'], true)
    || $targetType !== 'author'
    || !$targetId
) {
    echo json_encode(['error' => 'bad request']);
    exit;
}

if ($targetId === (int)$me['id']) {
    echo json_encode(['error' => 'self']);
    exit;
}

$stmt = $pdo->prepare('SELECT id FROM users WHERE id = ?');
$stmt->execute([$targetId]);
if (!$stmt->fetch()) {
    echo json_encode(['error' => 'not found']);
    exit;
}

if ($action === 'subscribe') {
    subscribeUser($me['id'], 'author', $targetId);
} else {
    unsubscribeUser($me['id'], 'author', $targetId);
}

$subscribed = isUserSubscribed($me['id'], 'author', $targetId);
$count = getSubscribersCount('author', $targetId);

echo json_encode([
    'ok' => true,
    'subscribed' => $subscribed,
    'subscribers_count' => $count,
]);