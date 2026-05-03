<?php
// api/announcements_api.php
// Handles: GET / POST / PUT / PATCH / DELETE announcements
// Requires admin session for write operations.

require_once __DIR__ . '/helpers.php';

$method = $_SERVER['REQUEST_METHOD'];

// GET is read-only — no admin required (public announcements)
if ($method === 'GET') {
    $stmt = $pdo->query("
        SELECT id, title, preview, content, type, icon, audience, is_pinned,
               DATE_FORMAT(created_at, '%b %d, %Y · %h:%i %p') AS date,
               UNIX_TIMESTAMP(created_at) * 1000 AS ts
        FROM   announcement
        WHERE  is_active = 1
        ORDER  BY is_pinned DESC, created_at DESC
    ");
    echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
    exit;
}

// All write operations require admin
require_admin();

// POST: create
if ($method === 'POST') {
    $required = ['title', 'preview', 'content', 'type', 'audience'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Field '$field' is required."]);
            exit;
        }
    }

    $stmt = $pdo->prepare("
        INSERT INTO announcement (title, preview, content, type, icon, audience, is_pinned, is_active)
        VALUES (:title, :preview, :content, :type, :icon, :audience, :is_pinned, 1)
    ");
    $stmt->execute([
        ':title'     => $data['title'],
        ':preview'   => $data['preview'],
        ':content'   => $data['content'],
        ':type'      => $data['type'],
        ':icon'      => $data['icon']      ?? 'fas fa-bullhorn',
        ':audience'  => $data['audience'],
        ':is_pinned' => !empty($data['is_pinned']) ? 1 : 0,
    ]);

    $id   = $pdo->lastInsertId();
    $stmt = $pdo->prepare("
        SELECT id, title, preview, content, type, icon, audience, is_pinned,
               DATE_FORMAT(created_at, '%b %d, %Y · %h:%i %p') AS date,
               UNIX_TIMESTAMP(created_at) * 1000 AS ts
        FROM   announcement WHERE id = ?
    ");
    $stmt->execute([$id]);
    echo json_encode(['success' => true, 'data' => $stmt->fetch()]);
    exit;
}

// PUT: update
if ($method === 'PUT') {
    if (empty($data['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID is required.']);
        exit;
    }
    $stmt = $pdo->prepare("
        UPDATE announcement
        SET title     = :title,
            preview   = :preview,
            content   = :content,
            type      = :type,
            icon      = :icon,
            audience  = :audience,
            is_pinned = :is_pinned
        WHERE id = :id AND is_active = 1
    ");
    $stmt->execute([
        ':title'     => $data['title'],
        ':preview'   => $data['preview'],
        ':content'   => $data['content'],
        ':type'      => $data['type'],
        ':icon'      => $data['icon']     ?? 'fas fa-bullhorn',
        ':audience'  => $data['audience'],
        ':is_pinned' => !empty($data['is_pinned']) ? 1 : 0,
        ':id'        => $data['id'],
    ]);
    echo json_encode(['success' => true, 'message' => 'Updated.']);
    exit;
}

// PATCH: toggle pin
if ($method === 'PATCH') {
    if (empty($data['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID is required.']);
        exit;
    }
    $pdo->prepare("UPDATE announcement SET is_pinned = 1 - is_pinned WHERE id = :id AND is_active = 1")
        ->execute([':id' => $data['id']]);
    $stmt = $pdo->prepare("SELECT is_pinned FROM announcement WHERE id = ?");
    $stmt->execute([$data['id']]);
    $row = $stmt->fetch();
    echo json_encode(['success' => true, 'is_pinned' => (int)$row['is_pinned']]);
    exit;
}

// DELETE: soft-delete
if ($method === 'DELETE') {
    $id = $data['id'] ?? ($_GET['id'] ?? null);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID is required.']);
        exit;
    }
    $pdo->prepare("UPDATE announcement SET is_active = 0 WHERE id = ?")->execute([$id]);
    echo json_encode(['success' => true, 'message' => 'Deleted.']);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed.']);