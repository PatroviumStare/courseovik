<?php
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function isLoggedIn()
{
    return isset($_SESSION['user_id']);
}

function currentUser()
{
    global $pdo;
    static $cached = null;

    if (!isLoggedIn()) {
        return null;
    }

    if ($cached === null) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $cached = $stmt->fetch() ?: false;
    }

    return $cached ?: null;
}

function hasRole($roles)
{
    $user = currentUser();
    if (!$user) {
        return false;
    }

    if (is_array($roles)) {
        return in_array($user['role'], $roles, true);
    }

    return $user['role'] === $roles;
}

function requireRole($roles)
{
    $user = currentUser();

    if (!$user || !hasRole($roles)) {
        http_response_code(404);
        include $_SERVER['DOCUMENT_ROOT'] . '/404.php';
        exit;
    }
}

function requireAuth()
{
    if (!isLoggedIn()) {
        redirect('/login/');
    }
}

function getActiveBlock($userId)
{
    global $pdo;
    $stmt = $pdo->prepare(
        'SELECT * FROM user_blocks
         WHERE user_id = ?
           AND is_active = 1
           AND (expires_at IS NULL OR expires_at > NOW())
         ORDER BY id DESC
         LIMIT 1'
    );
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

function isFullyBlocked($userId)
{
    $block = getActiveBlock($userId);
    return $block !== null && $block['block_type'] === 'full';
}

function isPublishBlocked($userId)
{
    $block = getActiveBlock($userId);
    return $block !== null;
}

function canPublish()
{
    $user = currentUser();
    if (!$user) {
        return false;
    }
    return !isPublishBlocked($user['id']);
}

function generateSlug($string)
{
    $string = mb_strtolower($string, 'UTF-8');
    $string = preg_replace('/[^a-zа-я0-9\s-]/u', '', $string);
    $string = preg_replace('/\s+/', '-', $string);
    return trim($string, '-');
}

function parseSearchQuery($query)
{
    $result = [
        'text' => [],
        'tags' => [],
        'authors' => [],
        'dates' => [],
    ];

    $tokens = preg_split('/[\s\+]+/u', trim($query));

    foreach ($tokens as $token) {
        if ($token === '') {
            continue;
        }

        if (preg_match('/^#(.+)$/u', $token, $m)) {
            $result['tags'][] = mb_strtolower($m[1], 'UTF-8');
        } elseif (preg_match('/^@(.+)$/u', $token, $m)) {
            $result['authors'][] = mb_strtolower($m[1], 'UTF-8');
        } elseif (preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $token)) {
            $result['dates'][] = $token;
        } else {
            $result['text'][] = $token;
        }
    }

    return $result;
}

function formatDate($datetime)
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    return date('d.m.y H:i', $ts);
}

function getServiceDisplayName()
{
    global $pdo;
    static $name = null;

    if ($name === null) {
        $stmt = $pdo->query('SELECT display_name FROM service_account WHERE id = 1');
        $row = $stmt->fetch();
        $name = $row ? $row['display_name'] : 'Служба Поддержки';
    }

    return $name;
}

function getSliderArticles()
{
    global $pdo;

    $premium = $pdo->query("
        SELECT a.*, u.username, c.name AS category_name
        FROM articles a
        JOIN users u ON a.author_id = u.id
        JOIN categories c ON a.category_id = c.id
        WHERE a.status = 'active' AND a.is_deleted = 0 AND a.is_premium = 1
        ORDER BY a.published_at DESC
        LIMIT 2
    ")->fetchAll();

    $excludeIds = array_column($premium, 'id');
    $placeholders = '';
    if ($excludeIds) {
        $placeholders = 'AND a.id NOT IN (' . implode(',', array_fill(0, count($excludeIds), '?')) . ')';
    }

    $need = 8 - count($premium);
    $sql = "
        SELECT a.*, u.username, c.name AS category_name
        FROM articles a
        JOIN users u ON a.author_id = u.id
        JOIN categories c ON a.category_id = c.id
        WHERE a.status = 'active' AND a.is_deleted = 0
          AND a.published_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
          $placeholders
        ORDER BY a.views DESC
        LIMIT $need
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($excludeIds);
    $popular = $stmt->fetchAll();

    return array_merge($premium, $popular);
}

function buildActiveWhere($filters, &$params)
{
    $where = ["a.status = 'active'", "a.is_deleted = 0"];
    $params = [];

    if (!empty($filters['include_cats'])) {
        $ph = implode(',', array_fill(0, count($filters['include_cats']), '?'));
        $where[] = "a.category_id IN ($ph)";
        $params = array_merge($params, $filters['include_cats']);
    }

    if (!empty($filters['exclude_cats'])) {
        $ph = implode(',', array_fill(0, count($filters['exclude_cats']), '?'));
        $where[] = "a.category_id NOT IN ($ph)";
        $params = array_merge($params, $filters['exclude_cats']);
    }

    if (!empty($filters['time'])) {
        $map = ['24h' => '24 HOUR', '7d' => '7 DAY', '30d' => '30 DAY'];
        if (isset($map[$filters['time']])) {
            $where[] = "a.published_at >= DATE_SUB(NOW(), INTERVAL " . $map[$filters['time']] . ")";
        }
    }

    return implode(' AND ', $where);
}

function getActiveArticles($filters, $limit = 12, $offset = 0)
{
    global $pdo;

    $params = [];
    $whereSql = buildActiveWhere($filters, $params);

    $orderBy = 'a.published_at DESC';
    if (($filters['sort'] ?? 'date') === 'popular') {
        $orderBy = 'a.views DESC, a.published_at DESC';
    } elseif (($filters['sort'] ?? 'date') === 'rating') {
        $orderBy = '(SELECT AVG(value) FROM ratings WHERE article_id = a.id) DESC, a.published_at DESC';
    }

    $sql = "
        SELECT a.*, u.username, u.avatar, c.name AS category_name,
               (SELECT AVG(value) FROM ratings WHERE article_id = a.id) AS avg_rating,
               (SELECT COUNT(*) FROM ratings WHERE article_id = a.id) AS rating_count,
               (SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR '|||')
                  FROM article_tags at
                  JOIN tags t ON at.tag_id = t.id
                 WHERE at.article_id = a.id) AS tag_list
        FROM articles a
        JOIN users u ON a.author_id = u.id
        JOIN categories c ON a.category_id = c.id
        WHERE $whereSql
        ORDER BY $orderBy
        LIMIT $limit OFFSET $offset
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function countActiveArticles($filters)
{
    global $pdo;

    $params = [];
    $whereSql = buildActiveWhere($filters, $params);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM articles a WHERE $whereSql");
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function getRelatedArticles($articleId, $tagNames, $limit = 4)
{
    global $pdo;

    if (empty($tagNames)) {
        return [];
    }

    $ph = implode(',', array_fill(0, count($tagNames), '?'));
    $sql = "
        SELECT a.*, u.username, c.name AS category_name,
               COUNT(DISTINCT at.tag_id) AS common_tags
        FROM articles a
        JOIN article_tags at ON a.id = at.article_id
        JOIN tags t ON at.tag_id = t.id
        JOIN users u ON a.author_id = u.id
        JOIN categories c ON a.category_id = c.id
        WHERE a.id != ?
          AND a.status = 'active'
          AND a.is_deleted = 0
          AND t.name IN ($ph)
        GROUP BY a.id
        ORDER BY common_tags DESC, a.views DESC
        LIMIT $limit
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$articleId], $tagNames));
    return $stmt->fetchAll();
}

function splitTags($tagList)
{
    if (empty($tagList)) {
        return [];
    }
    return array_filter(explode('|||', $tagList));
}

function renderStarsDisplay($avg)
{
    $avg = (float) $avg;
    $html = '<div class="rating-display">';
    for ($i = 1; $i <= 5; $i++) {
        if ($avg >= $i) {
            $html .= '<span class="star-full">★</span>';
        } elseif ($avg >= $i - 0.5) {
            $html .= '<span class="star-half">★</span>';
        } else {
            $html .= '<span class="star-empty">★</span>';
        }
    }
    $html .= '</div>';
    return $html;
}

function getServiceUserId()
{
    global $pdo;
    static $id = null;

    if ($id === null) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'service' LIMIT 1");
        $stmt->execute();
        $id = (int) $stmt->fetchColumn();
    }

    return $id;
}

function sendNotification($recipientId, $text, $senderId = null)
{
    global $pdo;

    if ($senderId === null) {
        $senderId = getServiceUserId();
    }

    $stmt = $pdo->prepare(
        'INSERT INTO messages (sender_id, receiver_id, text, is_service) VALUES (?, ?, ?, 1)'
    );
    $stmt->execute([$senderId, $recipientId, $text]);
}

function getPendingArticles($limit = 8, $offset = 0, $filters = [])
{
    global $pdo;

    $where = ["a.status = 'pending'", "a.is_deleted = 0"];
    $params = [];

    if (!empty($filters['category_id'])) {
        $where[] = 'a.category_id = ?';
        $params[] = (int) $filters['category_id'];
    }

    if (!empty($filters['username'])) {
        $where[] = 'LOWER(u.username) LIKE ?';
        $params[] = '%' . mb_strtolower($filters['username']) . '%';
    }

    $orderBy = $filters['sort'] === 'oldest'
        ? 'a.created_at ASC'
        : 'a.created_at DESC';

    $whereSql = implode(' AND ', $where);

    $sql = "
        SELECT a.*, u.username, u.login, c.name AS category_name,
               (SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR '|||')
                FROM article_tags at
                JOIN tags t ON at.tag_id = t.id
                WHERE at.article_id = a.id) AS tag_list
        FROM articles a
        JOIN users u ON a.author_id = u.id
        JOIN categories c ON a.category_id = c.id
        WHERE $whereSql
        ORDER BY $orderBy
        LIMIT $limit OFFSET $offset
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function countPendingArticles($filters = [])
{
    global $pdo;

    $where = ["a.status = 'pending'", "a.is_deleted = 0"];
    $params = [];

    if (!empty($filters['category_id'])) {
        $where[] = 'a.category_id = ?';
        $params[] = (int) $filters['category_id'];
    }

    if (!empty($filters['username'])) {
        $where[] = 'LOWER(u.username) LIKE ?';
        $params[] = '%' . mb_strtolower($filters['username']) . '%';
    }

    $whereSql = implode(' AND ', $where);

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM articles a JOIN users u ON a.author_id = u.id WHERE $whereSql"
    );
    $stmt->execute($params);

    return (int) $stmt->fetchColumn();
}

function getNewReports($limit = 8, $offset = 0)
{
    global $pdo;

    $sql = "
        SELECT r.article_id,
               COUNT(*) AS report_count,
               MAX(r.created_at) AS last_report_at,
               a.title AS article_title,
               a.image AS article_image,
               a.status AS article_status,
               au.username AS author_username
        FROM reports r
        JOIN articles a ON r.article_id = a.id
        JOIN users au ON a.author_id = au.id
        WHERE r.status = 'new'
        GROUP BY r.article_id
        ORDER BY report_count DESC, last_report_at DESC
        LIMIT $limit OFFSET $offset
    ";

    return $pdo->query($sql)->fetchAll();
}

function countNewReports()
{
    global $pdo;
    return (int) $pdo->query("SELECT COUNT(DISTINCT article_id) FROM reports WHERE status = 'new'")->fetchColumn();
}

function getUserArticles($userId, $limit = 20)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT a.*, c.name AS category_name,
               (SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR '|||')
                FROM article_tags at
                JOIN tags t ON at.tag_id = t.id
                WHERE at.article_id = a.id) AS tag_list
        FROM articles a
        JOIN categories c ON a.category_id = c.id
        WHERE a.author_id = ? AND a.is_deleted = 0 AND a.status = 'active'
        ORDER BY a.published_at DESC
        LIMIT $limit
    ");
    $stmt->execute([$userId]);

    return $stmt->fetchAll();
}

function getUserOwnArticles($userId, $limit = 50)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT a.*, c.name AS category_name
        FROM articles a
        JOIN categories c ON a.category_id = c.id
        WHERE a.author_id = ? AND a.is_deleted = 0 AND a.status != 'draft'
        ORDER BY a.updated_at DESC
        LIMIT $limit
    ");
    $stmt->execute([$userId]);

    return $stmt->fetchAll();
}

function getUserComments($userId, $limit = 20)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT c.*, a.title AS article_title, a.id AS article_id
        FROM comments c
        JOIN articles a ON c.article_id = a.id
        WHERE c.user_id = ? AND c.is_deleted = 0 AND a.is_deleted = 0
        ORDER BY c.created_at DESC
        LIMIT $limit
    ");
    $stmt->execute([$userId]);

    return $stmt->fetchAll();
}

function getUserDrafts($userId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT a.id, a.title, a.subtitle, a.content, a.category_id, a.image,
               (SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR ', ')
                FROM article_tags at
                JOIN tags t ON at.tag_id = t.id
                WHERE at.article_id = a.id) AS tags,
               (SELECT GROUP_CONCAT(s.url SEPARATOR '\\n')
                FROM article_sources s
                WHERE s.article_id = a.id) AS sources
        FROM articles a
        WHERE a.author_id = ? AND a.status = 'draft' AND a.is_deleted = 0
        ORDER BY a.updated_at DESC
        LIMIT 100
    ");
    $stmt->execute([$userId]);

    return $stmt->fetchAll();
}

function userHasActiveReport($articleId, $userId)
{
    global $pdo;

    $stmt = $pdo->prepare(
        "SELECT id FROM reports WHERE article_id = ? AND user_id = ? AND status = 'new' LIMIT 1"
    );
    $stmt->execute([$articleId, $userId]);

    return (bool) $stmt->fetch();
}

function getChatList($me)
{
    global $pdo;

    $serviceId = getServiceUserId();
    $isMod = in_array($me['role'], ['moderator', 'admin']);
    $chats = [];

    $stmt = $pdo->prepare("
        SELECT
            CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END AS partner_id,
            MAX(created_at) AS last_at
        FROM messages
        WHERE (sender_id = ? OR receiver_id = ?)
          AND is_service = 0
          AND is_hidden = 0
          AND sender_id != ?
          AND receiver_id != ?
        GROUP BY partner_id
    ");
    $stmt->execute([$me['id'], $me['id'], $me['id'], $serviceId, $serviceId]);
    foreach ($stmt->fetchAll() as $row) {
        $chats[] = [
            'partner_id' => (int) $row['partner_id'],
            'is_support' => false,
            'last_at' => $row['last_at'],
        ];
    }

    if ($isMod) {
        $stmt = $pdo->prepare("
            SELECT partner_id, MAX(last_at) AS last_at
            FROM (
                SELECT sender_id AS partner_id, created_at AS last_at
                FROM messages
                WHERE receiver_id = ? AND is_hidden = 0
                UNION ALL
                SELECT receiver_id AS partner_id, created_at AS last_at
                FROM messages
                WHERE is_service = 1 AND is_hidden = 0
            ) t
            WHERE partner_id != ? AND partner_id != ?
            GROUP BY partner_id
        ");
        $stmt->execute([$serviceId, $serviceId, $me['id']]);
        foreach ($stmt->fetchAll() as $row) {
            $chats[] = [
                'partner_id' => (int) $row['partner_id'],
                'is_support' => true,
                'last_at' => $row['last_at'],
            ];
        }
    } else {
        $stmt = $pdo->prepare("
            SELECT MAX(created_at) AS last_at
            FROM messages
            WHERE ((sender_id = ? AND receiver_id = ?)
                   OR (receiver_id = ? AND is_service = 1))
              AND is_hidden = 0
        ");
        $stmt->execute([$me['id'], $serviceId, $me['id']]);
        $row = $stmt->fetch();
        if ($row && $row['last_at']) {
            $chats[] = [
                'partner_id' => $serviceId,
                'is_support' => true,
                'last_at' => $row['last_at'],
            ];
        }
    }

    $viewerBlocked = isPublishBlocked($me['id']);
    $filtered = [];

    foreach ($chats as $chat) {
        if ($viewerBlocked && !($chat['is_support'] && $chat['partner_id'] == $serviceId)) {
            continue;
        }
        if (!$chat['is_support'] && isPublishBlocked($chat['partner_id']) && $chat['partner_id'] != $serviceId) {
            continue;
        }
        $filtered[] = $chat;
    }

    usort($filtered, fn($a, $b) => strcmp($b['last_at'], $a['last_at']));

    foreach ($filtered as &$chat) {
        $stmt = $pdo->prepare('SELECT id, username, avatar, role FROM users WHERE id = ?');
        $stmt->execute([$chat['partner_id']]);
        $chat['partner'] = $stmt->fetch() ?: null;
        $chat['last_message'] = getLastMessage($me, $chat['partner_id'], $chat['is_support']);
        $chat['unread'] = getUnreadCount($me, $chat['partner_id'], $chat['is_support']);
    }

    return $filtered;
}

function getLastMessage($me, $partnerId, $isSupport)
{
    global $pdo;

    $serviceId = getServiceUserId();
    $isMod = in_array($me['role'], ['moderator', 'admin']);

    if ($isSupport && $partnerId == $serviceId) {
        $stmt = $pdo->prepare("
            SELECT text, created_at, sender_id FROM messages
            WHERE (sender_id = ? AND receiver_id = ?)
               OR (receiver_id = ? AND is_service = 1)
            ORDER BY created_at DESC LIMIT 1
        ");
        $stmt->execute([$me['id'], $serviceId, $me['id']]);
    } elseif ($isSupport && $isMod) {
        $stmt = $pdo->prepare("
            SELECT text, created_at, sender_id FROM messages
            WHERE (sender_id = ? AND receiver_id = ?)
               OR (receiver_id = ? AND is_service = 1)
            ORDER BY created_at DESC LIMIT 1
        ");
        $stmt->execute([$partnerId, $serviceId, $partnerId]);
    } else {
        $stmt = $pdo->prepare("
            SELECT text, created_at, sender_id FROM messages
            WHERE is_service = 0
              AND ((sender_id = ? AND receiver_id = ?)
                   OR (sender_id = ? AND receiver_id = ?))
            ORDER BY created_at DESC LIMIT 1
        ");
        $stmt->execute([$me['id'], $partnerId, $partnerId, $me['id']]);
    }

    return $stmt->fetch() ?: null;
}

function getUnreadCount($me, $partnerId, $isSupport)
{
    global $pdo;

    $serviceId = getServiceUserId();
    $isMod = in_array($me['role'], ['moderator', 'admin']);

    if ($isSupport && $partnerId == $serviceId) {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_service = 1 AND is_read = 0"
        );
        $stmt->execute([$me['id']]);
    } elseif ($isSupport && $isMod) {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM messages WHERE sender_id = ? AND receiver_id = ? AND is_read = 0"
        );
        $stmt->execute([$partnerId, $serviceId]);
    } else {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM messages
             WHERE sender_id = ? AND receiver_id = ? AND is_service = 0 AND is_read = 0"
        );
        $stmt->execute([$partnerId, $me['id']]);
    }

    return (int) $stmt->fetchColumn();
}

function getChatMessages($me, $partnerId, $isSupport, $sinceId = 0)
{
    global $pdo;

    $serviceId = getServiceUserId();
    $isMod = in_array($me['role'], ['moderator', 'admin']);
    $idClause = $sinceId > 0 ? 'AND m.id > ?' : '';

    if ($isSupport && $partnerId == $serviceId) {
        $sql = "
            SELECT m.*, su.username AS sender_username, su.role AS sender_role
            FROM messages m
            JOIN users su ON m.sender_id = su.id
            WHERE ((m.sender_id = ? AND m.receiver_id = ?)
                   OR (m.receiver_id = ? AND m.is_service = 1))
            $idClause
            ORDER BY m.created_at ASC
        ";
        $params = [$me['id'], $serviceId, $me['id']];
        if ($sinceId > 0)
            $params[] = $sinceId;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    } elseif ($isSupport && $isMod) {
        $sql = "
            SELECT m.*, su.username AS sender_username, su.role AS sender_role
            FROM messages m
            JOIN users su ON m.sender_id = su.id
            WHERE ((m.sender_id = ? AND m.receiver_id = ?)
                   OR (m.receiver_id = ? AND m.is_service = 1))
            $idClause
            ORDER BY m.created_at ASC
        ";
        $params = [$partnerId, $serviceId, $partnerId];
        if ($sinceId > 0)
            $params[] = $sinceId;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    } else {
        $sql = "
            SELECT m.*, su.username AS sender_username, su.role AS sender_role
            FROM messages m
            JOIN users su ON m.sender_id = su.id
            WHERE m.is_service = 0
              AND ((m.sender_id = ? AND m.receiver_id = ?)
                   OR (m.sender_id = ? AND m.receiver_id = ?))
            $idClause
            ORDER BY m.created_at ASC
        ";
        $params = [$me['id'], $partnerId, $partnerId, $me['id']];
        if ($sinceId > 0)
            $params[] = $sinceId;
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }

    return $stmt->fetchAll();
}

function markChatRead($me, $partnerId, $isSupport)
{
    global $pdo;

    $serviceId = getServiceUserId();
    $isMod = in_array($me['role'], ['moderator', 'admin']);

    if ($isSupport && $partnerId == $serviceId) {
        $pdo->prepare(
            "UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND is_service = 1 AND is_read = 0"
        )->execute([$me['id']]);
    } elseif ($isSupport && $isMod) {
        $pdo->prepare(
            "UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0"
        )->execute([$partnerId, $serviceId]);
    } else {
        $pdo->prepare(
            "UPDATE messages SET is_read = 1
             WHERE sender_id = ? AND receiver_id = ? AND is_service = 0 AND is_read = 0"
        )->execute([$partnerId, $me['id']]);
    }
}

function getTotalUnread($me)
{
    $total = 0;
    foreach (getChatList($me) as $chat) {
        $total += $chat['unread'];
    }
    return $total;
}

function articleLinkMarker($articleId, $title, $urlPrefix = '/editor/?id=')
{
    return '{{link|' . $urlPrefix . (int) $articleId . '|«' . $title . '»}}';
}

function renderMessageText($text, $isService)
{
    $safe = e($text);

    if ($isService) {
        $safe = preg_replace_callback(
            '/\{\{link\|([^|]+)\|([^}]+)\}\}/u',
            function ($m) {
                if (!preg_match('/^\/[a-zA-Z0-9_\-.\/?=&;%]+$/', $m[1])) {
                    return $m[2];
                }
                return '<a href="' . $m[1] . '">' . $m[2] . '</a>';
            },
            $safe
        );
    }

    return nl2br($safe);
}

function blockUser($userId, $blockType, $durationDays, $reason, $keepArticles, $keepComments, $blockedBy)
{
    global $pdo;

    $expiresAt = null;
    if ($durationDays > 0) {
        $expiresAt = date('Y-m-d H:i:s', strtotime('+' . (int) $durationDays . ' days'));
    }

    $pdo->prepare('UPDATE user_blocks SET is_active = 0 WHERE user_id = ? AND is_active = 1')
        ->execute([$userId]);

    $pdo->prepare(
        'INSERT INTO user_blocks
            (user_id, block_type, expires_at, reason, keep_articles, keep_comments, blocked_by)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([
                $userId,
                $blockType,
                $expiresAt,
                $reason,
                $keepArticles ? 1 : 0,
                $keepComments ? 1 : 0,
                $blockedBy,
            ]);

    if ($blockType === 'full') {
        if (!$keepArticles) {
            $pdo->prepare('UPDATE articles SET is_deleted = 1 WHERE author_id = ?')
                ->execute([$userId]);
        }
        if (!$keepComments) {
            $pdo->prepare('UPDATE comments SET is_deleted = 1 WHERE user_id = ?')
                ->execute([$userId]);
        }
    }
}

function unblockUser($userId)
{
    global $pdo;
    $pdo->prepare('UPDATE user_blocks SET is_active = 0 WHERE user_id = ? AND is_active = 1')
        ->execute([$userId]);
}

function getActiveBlocks($limit = 100)
{
    global $pdo;

    $sql = "
        SELECT b.*, u.username, u.login, u.role,
               bu.username AS blocked_by_username
        FROM user_blocks b
        JOIN users u ON b.user_id = u.id
        JOIN users bu ON b.blocked_by = bu.id
        WHERE b.is_active = 1
          AND (b.expires_at IS NULL OR b.expires_at > NOW())
        ORDER BY b.created_at DESC
        LIMIT $limit
    ";

    return $pdo->query($sql)->fetchAll();
}

function adminStats()
{
    global $pdo;

    return [
        'users'      => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role != 'service'")->fetchColumn(),
        'articles'   => (int)$pdo->query("SELECT COUNT(*) FROM articles WHERE is_deleted = 0")->fetchColumn(),
        'staff'      => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role IN ('admin','moderator')")->fetchColumn(),
        'pending'    => (int)$pdo->query("SELECT COUNT(*) FROM articles WHERE status = 'pending' AND is_deleted = 0")->fetchColumn(),
        'blocked'    => (int)$pdo->query("SELECT COUNT(*) FROM user_blocks WHERE is_active = 1 AND (expires_at IS NULL OR expires_at > NOW())")->fetchColumn(),
        'reports'    => countNewReports(),
        'active'     => (int)$pdo->query("SELECT COUNT(*) FROM articles WHERE status = 'active' AND is_deleted = 0")->fetchColumn(),
        'removed'    => (int)$pdo->query("SELECT COUNT(*) FROM articles WHERE status = 'removed' AND is_deleted = 0")->fetchColumn(),
    ];
}

function adminGetUsers($search = '', $sort = '')
{
    global $pdo;

    $sql = "
        SELECT u.*,
               (SELECT block_type FROM user_blocks
                 WHERE user_id = u.id AND is_active = 1
                   AND (expires_at IS NULL OR expires_at > NOW())
                 ORDER BY id DESC LIMIT 1) AS active_block,
               (SELECT COUNT(*) FROM articles WHERE author_id = u.id AND is_deleted = 0) AS articles_count
        FROM users u
        WHERE u.role != 'service'
    ";

    $params = [];
    if ($search !== '') {
        $sql .= ' AND (LOWER(u.username) LIKE ? OR LOWER(u.login) LIKE ? OR LOWER(u.email) LIKE ?)';
        $like = '%' . mb_strtolower($search) . '%';
        $params = [$like, $like, $like];
    }

    switch ($sort) {
        case 'id_asc':
            $sql .= ' ORDER BY u.id ASC';
            break;
        case 'id_desc':
            $sql .= ' ORDER BY u.id DESC';
            break;
        case 'username_asc':
            $sql .= " ORDER BY
                CASE
                    WHEN u.username REGEXP '^[a-zA-Z]' THEN 2
                    WHEN u.username REGEXP '^[а-яА-ЯёЁ]' THEN 3
                    ELSE 1
                END ASC,
                u.username ASC";
            break;
        case 'username_desc':
            $sql .= " ORDER BY
                CASE
                    WHEN u.username REGEXP '^[a-zA-Z]' THEN 2
                    WHEN u.username REGEXP '^[а-яА-ЯёЁ]' THEN 3
                    ELSE 1
                END DESC,
                u.username DESC";
            break;
        case 'role_admin_first':
            $sql .= " ORDER BY CASE u.role
                WHEN 'admin' THEN 1
                WHEN 'moderator' THEN 2
                WHEN 'publisher' THEN 3
                WHEN 'user' THEN 4
                ELSE 5 END ASC, u.id DESC";
            break;
        case 'role_user_first':
            $sql .= " ORDER BY CASE u.role
                WHEN 'user' THEN 1
                WHEN 'publisher' THEN 2
                WHEN 'moderator' THEN 3
                WHEN 'admin' THEN 4
                ELSE 5 END ASC, u.id DESC";
            break;
        case 'articles_desc':
            $sql .= ' ORDER BY articles_count DESC, u.id DESC';
            break;
        case 'articles_asc':
            $sql .= ' ORDER BY articles_count ASC, u.id DESC';
            break;
        case 'registered_desc':
            $sql .= ' ORDER BY u.created_at DESC';
            break;
        case 'registered_asc':
            $sql .= ' ORDER BY u.created_at ASC';
            break;
        default:
            $sql .= ' ORDER BY u.id DESC';
    }

    $sql .= ' LIMIT 200';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function adminGetArticles($status = '', $search = '')
{
    global $pdo;

    $where = ['a.is_deleted = 0'];
    $params = [];

    if (in_array($status, ['draft', 'pending', 'active', 'removed'], true)) {
        $where[] = 'a.status = ?';
        $params[] = $status;
    }

    if ($search !== '') {
        $where[] = '(LOWER(a.title) LIKE ? OR LOWER(u.username) LIKE ?)';
        $like = '%' . mb_strtolower($search) . '%';
        $params[] = $like;
        $params[] = $like;
    }

    $whereSql = implode(' AND ', $where);

    $sql = "
        SELECT a.*, u.username, c.name AS category_name
        FROM articles a
        JOIN users u ON a.author_id = u.id
        JOIN categories c ON a.category_id = c.id
        WHERE $whereSql
        ORDER BY a.created_at DESC
        LIMIT 200
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function adminListTables()
{
    global $pdo;

    $rows = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    return $rows;
}

function adminListColumns($table)
{
    global $pdo;

    $tables = adminListTables();
    if (!in_array($table, $tables, true)) {
        return [];
    }

    $safe = str_replace('`', '', $table);
    return $pdo->query('SHOW COLUMNS FROM `' . $safe . '`')->fetchAll();
}

function adminSearchTable($table, $column, $value)
{
    global $pdo;

    $tables = adminListTables();
    if (!in_array($table, $tables, true)) {
        return ['error' => 'Таблица не найдена'];
    }

    $columns = array_column(adminListColumns($table), 'Field');
    if (!in_array($column, $columns, true)) {
        return ['error' => 'Столбец не найден'];
    }

    $safeTable = str_replace('`', '', $table);
    $safeColumn = str_replace('`', '', $column);

    $sql = 'SELECT * FROM `' . $safeTable . '` WHERE `' . $safeColumn . '` LIKE ? LIMIT 100';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['%' . $value . '%']);

    return ['rows' => $stmt->fetchAll(), 'columns' => $columns];
}

function adminInsertRow($table, $values)
{
    global $pdo;

    $tables = adminListTables();
    if (!in_array($table, $tables, true)) {
        return 'Таблица не найдена';
    }

    $columnsInfo = adminListColumns($table);
    $allowedCols = [];
    $autoCol = null;

    foreach ($columnsInfo as $col) {
        if (stripos($col['Extra'], 'auto_increment') !== false) {
            $autoCol = $col['Field'];
            continue;
        }
        $allowedCols[] = $col['Field'];
    }

    $cols = [];
    $vals = [];
    $placeholders = [];

    foreach ($allowedCols as $col) {
        if (!array_key_exists($col, $values)) {
            continue;
        }
        $v = $values[$col];
        $cols[] = '`' . str_replace('`', '', $col) . '`';
        $placeholders[] = '?';
        $vals[] = ($v === '' ? null : $v);
    }

    if (empty($cols)) {
        return 'Нет данных для вставки';
    }

    $safeTable = str_replace('`', '', $table);
    $sql = 'INSERT INTO `' . $safeTable . '` (' . implode(',', $cols) . ') VALUES (' . implode(',', $placeholders) . ')';

    try {
        $pdo->prepare($sql)->execute($vals);
    } catch (PDOException $e) {
        return 'Ошибка: ' . $e->getMessage();
    }

    return null;
}

function adminCreateTable($sql)
{
    global $pdo;

    $sql = trim($sql);
    if ($sql === '') {
        return 'Пустой SQL-запрос';
    }

    if (substr($sql, -1) === ';') {
        $sql = rtrim($sql, ';');
    }

    if (strpos($sql, ';') !== false) {
        return 'Разрешена только одна команда без внутренних ;';
    }

    if (!preg_match('/^\s*CREATE\s+TABLE\b/i', $sql)) {
        return 'Разрешена только команда CREATE TABLE';
    }

    if (preg_match('/\b(DROP|DELETE|TRUNCATE|ALTER|GRANT)\b/i', $sql)) {
        return 'Запрещённые ключевые слова в запросе';
    }

    try {
        $pdo->exec($sql);
    } catch (PDOException $e) {
        return 'Ошибка: ' . $e->getMessage();
    }

    return null;
}

function adminUserSortSpecs()
{
    return [
        'id' => [
            'label'  => 'ID',
            'cycle'  => ['id_asc', 'id_desc'],
            'arrows' => ['id_asc' => '↑', 'id_desc' => '↓'],
        ],
        'username' => [
            'label'  => 'Username',
            'cycle'  => ['username_asc', 'username_desc'],
            'arrows' => ['username_asc' => '↑', 'username_desc' => '↓'],
        ],
        'role' => [
            'label'  => 'Роль',
            'cycle'  => ['role_admin_first', 'role_user_first'],
            'arrows' => ['role_admin_first' => '↑', 'role_user_first' => '↓'],
        ],
        'articles' => [
            'label'  => 'Статьи',
            'cycle'  => ['articles_desc', 'articles_asc'],
            'arrows' => ['articles_desc' => '↓', 'articles_asc' => '↑'],
        ],
        'registered' => [
            'label'  => 'Регистрация',
            'cycle'  => ['registered_desc', 'registered_asc'],
            'arrows' => ['registered_desc' => '↓', 'registered_asc' => '↑'],
        ],
    ];
}

function adminUserSortHeader($columnKey, $currentSort, $search)
{
    $specs = adminUserSortSpecs();
    $spec = $specs[$columnKey];
    $cycle = $spec['cycle'];
    $arrows = $spec['arrows'];

    if (in_array($currentSort, $cycle, true)) {
        $idx = array_search($currentSort, $cycle, true);
        $nextIdx = ($idx + 1) % count($cycle);
        $next = $cycle[$nextIdx];
        $arrow = $arrows[$currentSort];
        $active = true;
    } else {
        $next = $cycle[0];
        $arrow = '⇅';
        $active = false;
    }

    $params = ['sort' => $next];
    if ($search !== '') {
        $params['search'] = $search;
    }
    $url = '/admin/users/?' . http_build_query($params);

    $linkClass = $active
        ? 'text-decoration-none text-primary d-inline-flex align-items-center gap-1'
        : 'text-decoration-none text-reset d-inline-flex align-items-center gap-1';

    $title = $active
        ? 'Сортировка активна. Нажмите для смены'
        : 'Нажмите для сортировки';

    return '<a href="' . e($url) . '" class="' . $linkClass . '" title="' . e($title) . '">'
        . e($spec['label'])
        . ' <span class="role-sort-arrow">' . $arrow . '</span>'
        . '</a>';
}

function isUserSubscribed($subscriberId, $targetType, $targetId)
{
    global $pdo;

    $stmt = $pdo->prepare(
        'SELECT 1 FROM subscriptions WHERE subscriber_id = ? AND target_type = ? AND target_id = ? LIMIT 1'
    );
    $stmt->execute([$subscriberId, $targetType, $targetId]);

    return (bool)$stmt->fetch();
}

function getSubscribersCount($targetType, $targetId)
{
    global $pdo;

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM subscriptions WHERE target_type = ? AND target_id = ?'
    );
    $stmt->execute([$targetType, $targetId]);

    return (int)$stmt->fetchColumn();
}

function subscribeUser($subscriberId, $targetType, $targetId)
{
    global $pdo;

    $pdo->prepare(
        'INSERT IGNORE INTO subscriptions (subscriber_id, target_type, target_id) VALUES (?, ?, ?)'
    )->execute([$subscriberId, $targetType, $targetId]);
}

function unsubscribeUser($subscriberId, $targetType, $targetId)
{
    global $pdo;

    $pdo->prepare(
        'DELETE FROM subscriptions WHERE subscriber_id = ? AND target_type = ? AND target_id = ?'
    )->execute([$subscriberId, $targetType, $targetId]);
}

function getUserRecommendationTags($userId)
{
    global $pdo;

    $stmt = $pdo->prepare('
        SELECT t.id, t.name
        FROM user_recommendation_tags urt
        JOIN tags t ON urt.tag_id = t.id
        WHERE urt.user_id = ?
        ORDER BY t.name ASC
    ');
    $stmt->execute([$userId]);

    return $stmt->fetchAll();
}

function saveUserRecommendationTags($userId, $tagIds)
{
    global $pdo;

    $pdo->prepare('DELETE FROM user_recommendation_tags WHERE user_id = ?')->execute([$userId]);

    if (empty($tagIds)) {
        return;
    }

    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO user_recommendation_tags (user_id, tag_id) VALUES (?, ?)'
    );
    foreach ($tagIds as $tid) {
        $tid = (int)$tid;
        if ($tid > 0) {
            $stmt->execute([$userId, $tid]);
        }
    }
}

function getSubscribedAuthors($userId, $limit = 50)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT u.id, u.username, u.avatar,
               (SELECT COUNT(*) FROM articles
                 WHERE author_id = u.id AND status = 'active' AND is_deleted = 0) AS articles_count,
               (SELECT COUNT(*) FROM subscriptions
                 WHERE target_type = 'author' AND target_id = u.id) AS subscribers_count
        FROM subscriptions s
        JOIN users u ON s.target_id = u.id
        WHERE s.subscriber_id = ? AND s.target_type = 'author'
        ORDER BY u.username ASC
        LIMIT $limit
    ");
    $stmt->execute([$userId]);

    return $stmt->fetchAll();
}

function getRecommendedArticles($userId, $limit = 12, $offset = 0)
{
    global $pdo;

    $sql = "
        SELECT a.*, u.username, u.avatar, c.name AS category_name,
               (SELECT AVG(value) FROM ratings WHERE article_id = a.id) AS avg_rating,
               (SELECT COUNT(*) FROM ratings WHERE article_id = a.id) AS rating_count,
               (SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR '|||')
                  FROM article_tags at
                  JOIN tags t ON at.tag_id = t.id
                 WHERE at.article_id = a.id) AS tag_list
        FROM articles a
        JOIN users u ON a.author_id = u.id
        JOIN categories c ON a.category_id = c.id
        WHERE a.status = 'active' AND a.is_deleted = 0
          AND a.author_id NOT IN (
              SELECT target_id FROM subscriptions
               WHERE subscriber_id = ? AND target_type = 'author'
          )
          AND (
              a.category_id IN (
                  SELECT category_id FROM user_recommendation_categories
                   WHERE user_id = ?
              )
              OR EXISTS (
                  SELECT 1 FROM article_tags at2
                  JOIN user_recommendation_tags urt ON at2.tag_id = urt.tag_id
                  WHERE at2.article_id = a.id AND urt.user_id = ?
              )
          )
        ORDER BY a.published_at DESC
        LIMIT $limit OFFSET $offset
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, $userId, $userId]);

    return $stmt->fetchAll();
}

function countRecommendedArticles($userId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM articles a
        WHERE a.status = 'active' AND a.is_deleted = 0
          AND a.author_id NOT IN (
              SELECT target_id FROM subscriptions
               WHERE subscriber_id = ? AND target_type = 'author'
          )
          AND (
              a.category_id IN (
                  SELECT category_id FROM user_recommendation_categories
                   WHERE user_id = ?
              )
              OR EXISTS (
                  SELECT 1 FROM article_tags at2
                  JOIN user_recommendation_tags urt ON at2.tag_id = urt.tag_id
                  WHERE at2.article_id = a.id AND urt.user_id = ?
              )
          )
    ");
    $stmt->execute([$userId, $userId, $userId]);

    return (int)$stmt->fetchColumn();
}

function getSubscriptionFeedArticles($userId, $limit = 12, $offset = 0)
{
    global $pdo;

    $sql = "
        SELECT a.*, u.username, u.avatar, c.name AS category_name,
               (SELECT AVG(value) FROM ratings WHERE article_id = a.id) AS avg_rating,
               (SELECT COUNT(*) FROM ratings WHERE article_id = a.id) AS rating_count,
               (SELECT GROUP_CONCAT(t.name ORDER BY t.name SEPARATOR '|||')
                  FROM article_tags at
                  JOIN tags t ON at.tag_id = t.id
                 WHERE at.article_id = a.id) AS tag_list
        FROM articles a
        JOIN users u ON a.author_id = u.id
        JOIN categories c ON a.category_id = c.id
        WHERE a.status = 'active' AND a.is_deleted = 0
          AND a.author_id IN (
              SELECT target_id FROM subscriptions
               WHERE subscriber_id = ? AND target_type = 'author'
          )
        ORDER BY a.published_at DESC
        LIMIT $limit OFFSET $offset
    ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);

    return $stmt->fetchAll();
}

function countSubscriptionFeedArticles($userId)
{
    global $pdo;

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM articles a
        WHERE a.status = 'active' AND a.is_deleted = 0
          AND a.author_id IN (
              SELECT target_id FROM subscriptions
               WHERE subscriber_id = ? AND target_type = 'author'
          )
    ");
    $stmt->execute([$userId]);

    return (int)$stmt->fetchColumn();
}

function getUserRecommendationCategories($userId)
{
    global $pdo;

    $stmt = $pdo->prepare('SELECT category_id FROM user_recommendation_categories WHERE user_id = ?');
    $stmt->execute([$userId]);

    return array_map('intval', array_column($stmt->fetchAll(), 'category_id'));
}

function saveUserRecommendationCategories($userId, $categoryIds)
{
    global $pdo;

    $pdo->prepare('DELETE FROM user_recommendation_categories WHERE user_id = ?')
        ->execute([$userId]);

    if (empty($categoryIds)) {
        return;
    }

    $stmt = $pdo->prepare(
        'INSERT IGNORE INTO user_recommendation_categories (user_id, category_id) VALUES (?, ?)'
    );
    foreach ($categoryIds as $cid) {
        $cid = (int)$cid;
        if ($cid > 0) {
            $stmt->execute([$userId, $cid]);
        }
    }
}

function parseTagInput($input)
{
    $input = trim($input);
    if ($input === '') {
        return [];
    }

    $parts = preg_split('/\s+/u', $input);
    $names = [];

    foreach ($parts as $p) {
        $p = ltrim($p, '#');
        $p = trim($p);
        if ($p === '') {
            continue;
        }
        $names[] = mb_strtolower($p, 'UTF-8');
    }

    return array_values(array_unique($names));
}

function addUserRecommendationTags($userId, $names)
{
    global $pdo;

    $added = 0;

    foreach ($names as $name) {
        $name = trim(mb_strtolower($name, 'UTF-8'));
        if ($name === '' || mb_strlen($name) > 100) {
            continue;
        }

        $stmt = $pdo->prepare('SELECT id FROM tags WHERE LOWER(name) = ?');
        $stmt->execute([$name]);
        $tagId = $stmt->fetchColumn();

        if (!$tagId) {
            $slug = generateSlug($name);
            if ($slug === '') {
                $slug = 'tag-' . substr(md5($name), 0, 8);
            }

            $baseSlug = $slug;
            $i = 1;
            while (true) {
                $stmt = $pdo->prepare('SELECT id FROM tags WHERE slug = ?');
                $stmt->execute([$slug]);
                if (!$stmt->fetchColumn()) {
                    break;
                }
                $i++;
                $slug = $baseSlug . '-' . $i;
            }

            $stmt = $pdo->prepare('INSERT INTO tags (name, slug) VALUES (?, ?)');
            $stmt->execute([$name, $slug]);
            $tagId = (int)$pdo->lastInsertId();
        }

        $stmt = $pdo->prepare(
            'INSERT IGNORE INTO user_recommendation_tags (user_id, tag_id) VALUES (?, ?)'
        );
        $stmt->execute([$userId, $tagId]);
        if ($stmt->rowCount() > 0) {
            $added++;
        }
    }

    return $added;
}

function removeUserRecommendationTag($userId, $tagId)
{
    global $pdo;

    $pdo->prepare('DELETE FROM user_recommendation_tags WHERE user_id = ? AND tag_id = ?')
        ->execute([$userId, $tagId]);
}