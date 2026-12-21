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

if ($action === 'remove') {
    $tagId = (int)($_POST['tag_id'] ?? 0);
    if ($tagId > 0) {
        removeUserRecommendationTag($me['id'], $tagId);
    }
    echo json_encode(['ok' => true, 'tags' => getUserRecommendationTags($me['id'])]);
    exit;
}

if ($action === 'add') {
    $input = $_POST['tags_input'] ?? '';
    $names = parseTagInput($input);
    $added = addUserRecommendationTags($me['id'], $names);
    echo json_encode([
        'ok'    => true,
        'added' => $added,
        'tags'  => getUserRecommendationTags($me['id']),
    ]);
    exit;
}

echo json_encode(['error' => 'unknown action']);