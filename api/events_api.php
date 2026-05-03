<?php
// ============================================================
//  api/events_api.php
//  Methods: GET, POST, PUT, PATCH, DELETE
//  Requires Admin login.
// ============================================================

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/../api/db.php';

require_admin();

// ── Events DB (member_events) — shared factory from api/db.php ──
try {
    $pdo_ev = pdo_events();
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Events database connection failed.']);
    exit;
}

// ── Detect method (supports _method override for FormData) ─────
$isFormData = str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data');
$method     = $_SERVER['REQUEST_METHOD'];

if ($isFormData) {
    $input  = $_POST;
    $method = strtoupper($_POST['_method'] ?? 'POST');
} else {
    $input = json_decode(file_get_contents('php://input'), true) ?? [];
}

// autoUpdateStatuses() lives in api/helpers.php — included above.

// ── Image upload helper ────────────────────────────────────────
function handleImageUpload(array $input): string {
    if (!empty($_FILES['image_upload']['tmp_name'])) {
        $file    = $_FILES['image_upload'];
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime    = mime_content_type($file['tmp_name']);

        if (!isset($allowed[$mime])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Only JPG, PNG, or WebP images allowed.']);
            exit;
        }
        if ($file['size'] > 2 * 1024 * 1024) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Image must be under 2MB.']);
            exit;
        }

        // Store in three panels so all can serve the image
        $memberUploadDir = __DIR__ . '/../member_panel/assets2/image/';
        $adminUploadDir  = __DIR__ . '/../ads_panel/assets/image/';
        $publicUploadDir = __DIR__ . '/../assets/image/';              

        if (!is_dir($memberUploadDir)) mkdir($memberUploadDir, 0755, true);
        if (!is_dir($adminUploadDir))  mkdir($adminUploadDir,  0755, true);
        if (!is_dir($publicUploadDir)) mkdir($publicUploadDir, 0755, true); 

        $filename = 'event_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];

        move_uploaded_file($file['tmp_name'], $memberUploadDir . $filename);
        copy($memberUploadDir . $filename, $adminUploadDir  . $filename);
        copy($memberUploadDir . $filename, $publicUploadDir . $filename); 

        return 'assets2/image/' . $filename;
    }

    return trim($input['image'] ?? '');
}

// ── Resolve status from dates ──────────────────────────────────
function resolveStatus(string $inputStatus, ?string $startDate, ?string $endDate): string {
    if ($inputStatus === 'cancelled') return 'cancelled';

    $startDate = $startDate ?: null;
    $endDate   = $endDate   ?: null;

    if ($startDate) {
        $today        = date('Y-m-d');
        $effectiveEnd = $endDate ?? $startDate;

        if ($effectiveEnd < $today) return 'completed';
        if ($startDate <= $today)   return 'ongoing';
        return 'upcoming';
    }

    return $inputStatus ?: 'upcoming';
}

// ── GET ────────────────────────────────────────────────────────
if ($method === 'GET') {
    autoUpdateStatuses($pdo_ev);

    if (!empty($_GET['id'])) {
        $id   = (int)$_GET['id'];
        $stmt = $pdo_ev->prepare("SELECT * FROM events WHERE id = ?");
        $stmt->execute([$id]);
        $event = $stmt->fetch();

        if (!$event) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Event not found.']);
            exit;
        }

        $hStmt = $pdo_ev->prepare("SELECT highlight FROM event_highlights WHERE event_id = ? ORDER BY sort_order ASC");
        $hStmt->execute([$id]);
        $event['highlights'] = array_column($hStmt->fetchAll(), 'highlight');

        echo json_encode(['success' => true, 'data' => $event]);
        exit;
    }

    $stmt   = $pdo_ev->query("
        SELECT e.*, COUNT(DISTINCT r.id) AS registered_count
        FROM events e
        LEFT JOIN registrations r ON r.event_id = e.id
        GROUP BY e.id
        ORDER BY e.id ASC
    ");
    $events = $stmt->fetchAll();

    $total     = count($events);
    $upcoming  = count(array_filter($events, fn($e) => $e['status'] === 'upcoming'));
    $completed = count(array_filter($events, fn($e) => $e['status'] === 'completed'));
    $totalRegs = array_sum(array_column($events, 'registered_count'));

    echo json_encode([
        'success' => true,
        'data'    => $events,
        'stats'   => ['total' => $total, 'upcoming' => $upcoming, 'completed' => $completed, 'total_regs' => $totalRegs],
    ]);
    exit;
}

// ── POST: create ───────────────────────────────────────────────
if ($method === 'POST') {
    $required = ['title', 'category', 'date_label', 'location', 'capacity', 'points_reward'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => "Field '$field' is required."]);
            exit;
        }
    }

    $imagePath = handleImageUpload($input);
    $startDate = !empty($input['start_date']) ? $input['start_date'] : null;
    $endDate   = !empty($input['end_date'])   ? $input['end_date']   : null;
    $status    = resolveStatus(trim($input['status'] ?? 'upcoming'), $startDate, $endDate);

    try {
        $pdo_ev->beginTransaction();

        $stmt = $pdo_ev->prepare("
            INSERT INTO events
                (title, category, description, date_label, time_label,
                 location, organizer, capacity, points_reward, image, status,
                 start_date, end_date, end_time)
            VALUES
                (:title, :category, :description, :date_label, :time_label,
                 :location, :organizer, :capacity, :points_reward, :image, :status,
                 :start_date, :end_date, :end_time)
        ");
        $stmt->execute([
            ':title'         => trim($input['title']),
            ':category'      => trim($input['category']),
            ':description'   => trim($input['description']   ?? ''),
            ':date_label'    => trim($input['date_label']),
            ':time_label'    => trim($input['time_label']    ?? 'TBA'),
            ':location'      => trim($input['location']),
            ':organizer'     => trim($input['organizer']     ?? 'Synctax Society'),
            ':capacity'      => (int)$input['capacity'],
            ':points_reward' => (int)$input['points_reward'],
            ':image'         => $imagePath,
            ':status'        => $status,
            ':start_date'    => $startDate,
            ':end_date'      => $endDate,
            ':end_time'      => !empty($input['end_time']) ? $input['end_time'] : null,
        ]);

        $newId = $pdo_ev->lastInsertId();

        if (!empty($input['highlights']) && is_array($input['highlights'])) {
            $hStmt = $pdo_ev->prepare("INSERT INTO event_highlights (event_id, highlight, sort_order) VALUES (?, ?, ?)");
            foreach ($input['highlights'] as $i => $h) {
                if (trim($h)) $hStmt->execute([$newId, trim($h), $i + 1]);
            }
        }

        $pdo_ev->commit();

        $stmt = $pdo_ev->prepare("SELECT * FROM events WHERE id = ?");
        $stmt->execute([$newId]);
        echo json_encode(['success' => true, 'message' => 'Event created.', 'data' => $stmt->fetch()]);

    } catch (PDOException $e) {
        $pdo_ev->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to create event.']);
    }
    exit;
}

// ── PUT: update ────────────────────────────────────────────────
if ($method === 'PUT') {
    if (empty($input['id'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Event ID is required.']);
        exit;
    }

    $imagePath = handleImageUpload($input);
    $startDate = !empty($input['start_date']) ? $input['start_date'] : null;
    $endDate   = !empty($input['end_date'])   ? $input['end_date']   : null;
    $status    = resolveStatus(trim($input['status'] ?? 'upcoming'), $startDate, $endDate);

    try {
        $pdo_ev->beginTransaction();

        $stmt = $pdo_ev->prepare("
            UPDATE events SET
                title         = :title,
                category      = :category,
                description   = :description,
                date_label    = :date_label,
                time_label    = :time_label,
                location      = :location,
                organizer     = :organizer,
                capacity      = :capacity,
                points_reward = :points_reward,
                image         = :image,
                status        = :status,
                start_date    = :start_date,
                end_date      = :end_date,
                end_time      = :end_time
            WHERE id = :id
        ");
        $stmt->execute([
            ':title'         => trim($input['title']),
            ':category'      => trim($input['category']),
            ':description'   => trim($input['description']   ?? ''),
            ':date_label'    => trim($input['date_label']),
            ':time_label'    => trim($input['time_label']    ?? 'TBA'),
            ':location'      => trim($input['location']),
            ':organizer'     => trim($input['organizer']     ?? 'Synctax Society'),
            ':capacity'      => (int)$input['capacity'],
            ':points_reward' => (int)$input['points_reward'],
            ':image'         => $imagePath,
            ':status'        => $status,
            ':start_date'    => $startDate,
            ':end_date'      => $endDate,
            ':end_time'      => !empty($input['end_time']) ? $input['end_time'] : null,
            ':id'            => (int)$input['id'],
        ]);

        if (isset($input['highlights']) && is_array($input['highlights'])) {
            $pdo_ev->prepare("DELETE FROM event_highlights WHERE event_id = ?")->execute([$input['id']]);
            $hStmt = $pdo_ev->prepare("INSERT INTO event_highlights (event_id, highlight, sort_order) VALUES (?, ?, ?)");
            foreach ($input['highlights'] as $i => $h) {
                if (trim($h)) $hStmt->execute([$input['id'], trim($h), $i + 1]);
            }
        }

        $pdo_ev->commit();
        echo json_encode(['success' => true, 'message' => 'Event updated.', 'status' => $status]);

    } catch (PDOException $e) {
        $pdo_ev->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to update event.']);
    }
    exit;
}

// ── PATCH: cancel only ─────────────────────────────────────────
// Upcoming/ongoing/completed are managed automatically by autoUpdateStatuses().
// The only manual override allowed is cancelling an event.
if ($method === 'PATCH') {
    if (empty($input['id']) || empty($input['status'])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID and status are required.']);
        exit;
    }

    if ($input['status'] !== 'cancelled') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Only "cancelled" may be set manually. Other statuses are managed automatically.']);
        exit;
    }

    $stmt = $pdo_ev->prepare("UPDATE events SET status = 'cancelled' WHERE id = ?");
    $stmt->execute([(int)$input['id']]);
    echo json_encode(['success' => true, 'message' => 'Event cancelled.']);
    exit;
}

// ── DELETE ─────────────────────────────────────────────────────
if ($method === 'DELETE') {
    $id = (int)($input['id'] ?? $_GET['id'] ?? 0);
    if (!$id) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Event ID is required.']);
        exit;
    }

    try {
        $pdo_ev->beginTransaction();
        $pdo_ev->prepare("DELETE FROM event_highlights WHERE event_id = ?")->execute([$id]);
        $pdo_ev->prepare("DELETE FROM registrations WHERE event_id = ?")->execute([$id]);
        $pdo_ev->prepare("DELETE FROM events WHERE id = ?")->execute([$id]);
        $pdo_ev->commit();
        echo json_encode(['success' => true, 'message' => 'Event deleted.']);

    } catch (PDOException $e) {
        $pdo_ev->rollBack();
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to delete event.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
