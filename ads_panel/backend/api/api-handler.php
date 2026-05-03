<?php
// ── Session: needed to securely identify the logged-in member ──
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../config.php';

$action = $_GET['action'] ?? '';

// Request parsing: multipart/form-data (FormData with file uploads) uses $_POST/$_FILES;
// all other calls (JSON body) use the existing getRequest() helper.
$request = getRequest();
$method  = $request['method'];

$isMultipart = isset($_SERVER['CONTENT_TYPE']) &&
               str_contains($_SERVER['CONTENT_TYPE'], 'multipart/form-data');

if ($method === 'GET') {
    $data = array_merge($_GET, $request['data'] ?? []);
} elseif ($isMultipart) {
    // FormData request — fields arrive in $_POST, files in $_FILES
    $data = $_POST;
} else {
    $data = $request['data'] ?? $_GET;
}

// ── Security: for member-facing actions always use the session member_id
// This prevents clients from spoofing another member's ID in the request body
if (in_array($action, ['submit-vote', 'poll-vote', 'member-status'])) {
    $session_member_id = intval($_SESSION['member_id'] ?? 0);
    if (!$session_member_id) {
        response(false, 'Not authenticated. Please log in.', null, 401);
    }
    $data['member_id'] = $session_member_id;
}

switch ($action) {
    case 'elections':
        if ($method === 'GET') {
            getElections($conn_voting);
        } elseif ($method === 'POST') {
            createElection($conn_voting, $data);
        } elseif ($method === 'PUT') {
            updateElection($conn_voting, $data);
        } elseif ($method === 'DELETE') {
            deleteElection($conn_voting, $data);
        }
        break;

    case 'participation':
        if ($method === 'GET') {
            getParticipation($conn_voting, $conn_member, $data);
        }
        break;

    case 'candidates':
        if ($method === 'GET') {
            getCandidates($conn_voting, $data);
        } elseif ($method === 'POST') {
            createCandidate($conn_voting, $data);
        } elseif ($method === 'PUT') {
            updateCandidate($conn_voting, $data);
        } elseif ($method === 'DELETE') {
            deleteCandidate($conn_voting, $data);
        }
        break;

    case 'polls':
        if ($method === 'GET') {
            getPolls($conn_voting, $data);
        } elseif ($method === 'POST') {
            createPoll($conn_voting, $data);
        } elseif ($method === 'PUT') {
            updatePoll($conn_voting, $data);
        } elseif ($method === 'DELETE') {
            deletePoll($conn_voting, $data);
        }
        break;

    case 'voting-status':
        if ($method === 'GET') {
            getVotingStatus($conn_voting, $conn_member, $data);
        } elseif ($method === 'POST') {
            updateVotingStatus($conn_voting, $data);
        }
        break;

    case 'results':
        if ($method === 'GET') {
            getResults($conn_voting, $data);
        } elseif ($method === 'POST') {
            updateVoteCounts($conn_voting, $data);
        }
        break;

    // ── Member voting actions ──────────────────────────────────
    case 'submit-vote':
        if ($method === 'POST') {
            submitVote($conn_voting, $conn_member, $data);
        }
        break;

    case 'poll-vote':
        if ($method === 'POST') {
            submitPollVote($conn_voting, $conn_member, $data);
        }
        break;

    case 'member-status':
        if ($method === 'GET') {
            getMemberStatus($conn_voting, $conn_member, $data);
        }
        break;

    // ── Admin: full participation detail for a given member ──
    case 'member-detail':
        if ($method === 'GET') {
            getMemberDetail($conn_voting, $conn_member, $data);
        }
        break;

    // ── Admin: distinct member count who answered at least one poll ──
    case 'poll-unique-voters':
        if ($method === 'GET') {
            $r = $conn_voting->query(
                "SELECT COUNT(DISTINCT member_id) AS unique_voters FROM member_poll_responses"
            );
            $uv = $r ? (int)$r->fetch_assoc()['unique_voters'] : 0;
            response(true, '', ['unique_voters' => $uv]);
        }
        break;

    default:
        response(false, 'Invalid action', null, 400);
}

// ─────────────────────────────────────────────────
// ELECTIONS FUNCTIONS
// ─────────────────────────────────────────────────

function getElections($conn) {
    $result = $conn->query("SELECT * FROM elections ORDER BY created_at DESC");
    $elections = [];
    while ($row = $result->fetch_assoc()) {
        $positions_result = $conn->query("SELECT DISTINCT position FROM candidates WHERE election_id = " . $row['id']);
        $positions = [];
        while ($pos = $positions_result->fetch_assoc()) {
            $positions[] = $pos['position'];
        }
        $row['positions'] = $positions;
        $elections[] = $row;
    }
    response(true, '', $elections);
}

function createElection($conn, $data) {
    $name            = $conn->real_escape_string($data['name']           ?? '');
    $start_date      = $conn->real_escape_string($data['start_date']     ?? '');
    $end_date        = $conn->real_escape_string($data['end_date']       ?? '');
    $start_time      = $conn->real_escape_string($data['start_time']     ?? '00:00:00');
    $end_time        = $conn->real_escape_string($data['end_time']       ?? '23:59:00');
    $status          = $conn->real_escape_string($data['status']         ?? 'draft');
    $points_per_vote = intval($data['points_per_vote']                   ?? 5);
    $description     = $conn->real_escape_string($data['description']    ?? '');

    if (!$name || !$start_date || !$end_date) {
        response(false, 'Missing required fields', null, 400);
    }

    $stmt = $conn->prepare(
        "INSERT INTO elections (name, start_date, end_date, start_time, end_time, status, points_per_vote, description)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param("ssssssis", $name, $start_date, $end_date, $start_time, $end_time, $status, $points_per_vote, $description);
    if ($stmt->execute()) {
        response(true, 'Election created successfully', ['id' => $stmt->insert_id]);
    } else {
        response(false, 'Failed to create election', null, 500);
    }
}

function updateElection($conn, $data) {
    $id = intval($data['id'] ?? 0);
    if (!$id) {
        response(false, 'Election ID is required', null, 400);
    }

    // Status-only shortcut (used by setStatus quick-toggle button)
    if (isset($data['status']) && count($data) <= 2) {
        $status = $conn->real_escape_string($data['status']);
        $stmt = $conn->prepare("UPDATE elections SET status = ? WHERE id = ?");
        $stmt->bind_param("si", $status, $id);
        if ($stmt->execute()) {
            response(true, 'Election updated successfully');
        } else {
            response(false, 'Failed to update election', null, 500);
        }
        return;
    }

    $name            = $conn->real_escape_string($data['name']           ?? '');
    $start_date      = $conn->real_escape_string($data['start_date']     ?? '');
    $end_date        = $conn->real_escape_string($data['end_date']       ?? '');
    $start_time      = $conn->real_escape_string($data['start_time']     ?? '00:00:00');
    $end_time        = $conn->real_escape_string($data['end_time']       ?? '23:59:00');
    $status          = $conn->real_escape_string($data['status']         ?? 'draft');
    $points_per_vote = intval($data['points_per_vote']                   ?? 5);
    $description     = $conn->real_escape_string($data['description']    ?? '');

    $stmt = $conn->prepare(
        "UPDATE elections
         SET name = ?, start_date = ?, end_date = ?, start_time = ?, end_time = ?,
             status = ?, points_per_vote = ?, description = ?
         WHERE id = ?"
    );
    $stmt->bind_param("ssssssisi",
        $name, $start_date, $end_date, $start_time, $end_time,
        $status, $points_per_vote, $description, $id
    );
    if ($stmt->execute()) {
        response(true, 'Election updated successfully');
    } else {
        response(false, 'Failed to update election: ' . $conn->error, null, 500);
    }
}

function deleteElection($conn, $data) {
    $id = intval($data['id'] ?? 0);
    if (!$id) response(false, 'Election ID is required', null, 400);

    $stmt = $conn->prepare("DELETE FROM elections WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        response(true, 'Election deleted successfully');
    } else {
        response(false, 'Failed to delete election', null, 500);
    }
}

function getParticipation($conn_voting, $conn_member, $data) {
    $election_id = intval($data['election_id'] ?? 0);

    $total_res = $conn_member->query("SELECT COUNT(*) AS total FROM members WHERE status = 'active'");
    $total     = $total_res->fetch_assoc()['total'] ?? 0;

    if ($election_id) {
        $voted_res = $conn_voting->query(
            "SELECT COUNT(*) AS voted FROM member_votes WHERE election_id = $election_id AND voted = 1"
        );
    } else {
        $voted_res = $conn_voting->query(
            "SELECT COUNT(DISTINCT member_id) AS voted FROM member_votes WHERE voted = 1"
        );
    }

    $voted = $voted_res->fetch_assoc()['voted'] ?? 0;
    $pct   = $total > 0 ? round(($voted / $total) * 100) : 0;

    response(true, '', [
        'total_members' => $total,
        'voted'         => $voted,
        'not_voted'     => $total - $voted,
        'percentage'    => $pct
    ]);
}

// ─────────────────────────────────────────────────
// CANDIDATES FUNCTIONS
// ─────────────────────────────────────────────────

function getCandidates($conn, $data) {
    $election_id = intval($data['election_id'] ?? 0);
    if ($election_id) {
        $result = $conn->query("SELECT * FROM candidates WHERE election_id = $election_id ORDER BY position, name");
    } else {
        $result = $conn->query("SELECT * FROM candidates ORDER BY election_id, position, name");
    }
    $candidates = [];
    while ($row = $result->fetch_assoc()) {
        $candidates[] = $row;
    }
    response(true, '', $candidates);
}

/**
 * Validates and saves an uploaded candidate photo.
 * Returns the relative path string on success, or calls response() on failure.
 *
 * @param array       $file      Entry from $_FILES (e.g. $_FILES['photo'])
 * @param string|null $oldPhoto  Existing photo path to delete on success
 * @return string                Relative path saved to DB  (e.g. "uploads/candidates/123.jpg")
 */
function handleCandidatePhotoUpload(array $file, ?string $oldPhoto = null): string {
    $allowedMime = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $maxBytes    = 5 * 1024 * 1024; // 5 MB

    if ($file['error'] !== UPLOAD_ERR_OK) {
        response(false, 'Photo upload failed (code ' . $file['error'] . ')', null, 400);
    }
    if ($file['size'] > $maxBytes) {
        response(false, 'Photo must be under 5 MB', null, 400);
    }

    // Verify MIME type from actual file content, not the client-supplied value
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!in_array($mimeType, $allowedMime, true)) {
        response(false, 'Invalid file type. Allowed: JPEG, PNG, GIF, WebP', null, 400);
    }

    $ext     = match ($mimeType) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
        default      => 'jpg',
    };

    $uploadDir = __DIR__ . '/uploads/candidates/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $filename = uniqid('cand_', true) . '.' . $ext;
    $destPath = $uploadDir . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        response(false, 'Could not save photo. Check server upload permissions.', null, 500);
    }

    // Delete old file now that the new one is safely in place
    if ($oldPhoto) {
        $oldFull = __DIR__ . '/' . ltrim($oldPhoto, '/');
        if (is_file($oldFull)) {
            @unlink($oldFull);
        }
    }

    return 'uploads/candidates/' . $filename;
}

function createCandidate($conn, $data) {
    $election_id = intval($data['election_id'] ?? 0);
    $name        = $conn->real_escape_string($data['name']     ?? '');
    $initials    = $conn->real_escape_string($data['initials'] ?? '');
    $position    = $conn->real_escape_string($data['position'] ?? '');
    $color       = $conn->real_escape_string($data['color']    ?? '');
    $platform    = $conn->real_escape_string($data['platform'] ?? '');

    if (!$election_id || !$name || !$initials || !$position) {
        response(false, 'Missing required fields', null, 400);
    }

    // Insert the row first so we have an ID, then attach the photo
    $stmt = $conn->prepare(
        "INSERT INTO candidates (election_id, name, initials, position, color, platform, votes)
         VALUES (?, ?, ?, ?, ?, ?, 0)"
    );
    $stmt->bind_param("isssss", $election_id, $name, $initials, $position, $color, $platform);
    if (!$stmt->execute()) {
        response(false, 'Failed to add candidate: ' . $conn->error, null, 500);
    }
    $newId = $stmt->insert_id;

    // Handle optional photo upload
    $photoPath = null;
    if (!empty($_FILES['photo']['name'])) {
        $photoPath = handleCandidatePhotoUpload($_FILES['photo']);
        $escaped   = $conn->real_escape_string($photoPath);
        $conn->query("UPDATE candidates SET photo = '$escaped' WHERE id = $newId");
    }

    response(true, 'Candidate added successfully', [
        'id'    => $newId,
        'photo' => $photoPath,
    ]);
}

function updateCandidate($conn, $data) {
    $id       = intval($data['id']       ?? 0);
    $name     = $conn->real_escape_string($data['name']     ?? '');
    $initials = $conn->real_escape_string($data['initials'] ?? '');
    $position = $conn->real_escape_string($data['position'] ?? '');
    $color    = $conn->real_escape_string($data['color']    ?? '');
    $platform = $conn->real_escape_string($data['platform'] ?? '');

    if (!$id) response(false, 'Candidate ID is required', null, 400);

    // Handle optional photo replacement
    if (!empty($_FILES['photo']['name'])) {
        // Fetch existing photo path so we can delete the old file
        $existing = $conn->query("SELECT photo FROM candidates WHERE id = $id")->fetch_assoc();
        $oldPhoto = $existing['photo'] ?? null;

        $photoPath = handleCandidatePhotoUpload($_FILES['photo'], $oldPhoto);
        $escaped   = $conn->real_escape_string($photoPath);

        $stmt = $conn->prepare(
            "UPDATE candidates
             SET name = ?, initials = ?, position = ?, color = ?, platform = ?, photo = ?
             WHERE id = ?"
        );
        $stmt->bind_param("ssssssi", $name, $initials, $position, $color, $platform, $escaped, $id);
    } else {
        // No new photo — leave the existing photo column untouched
        $stmt = $conn->prepare(
            "UPDATE candidates
             SET name = ?, initials = ?, position = ?, color = ?, platform = ?
             WHERE id = ?"
        );
        $stmt->bind_param("sssssi", $name, $initials, $position, $color, $platform, $id);
    }

    if ($stmt->execute()) {
        response(true, 'Candidate updated successfully');
    } else {
        response(false, 'Failed to update candidate: ' . $conn->error, null, 500);
    }
}

function deleteCandidate($conn, $data) {
    $id = intval($data['id'] ?? 0);
    if (!$id) response(false, 'Candidate ID is required', null, 400);

    // Delete the photo file from disk before removing the DB row
    $existing = $conn->query("SELECT photo FROM candidates WHERE id = $id")->fetch_assoc();
    if ($existing && !empty($existing['photo'])) {
        $filePath = __DIR__ . '/' . ltrim($existing['photo'], '/');
        if (is_file($filePath)) {
            @unlink($filePath);
        }
    }

    $stmt = $conn->prepare("DELETE FROM candidates WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        response(true, 'Candidate deleted successfully');
    } else {
        response(false, 'Failed to delete candidate', null, 500);
    }
}

// ─────────────────────────────────────────────────
// POLLS FUNCTIONS
// ─────────────────────────────────────────────────

function getPolls($conn, $data) {
    $status = $data['status'] ?? '';
    if ($status && in_array($status, ['draft', 'active', 'archived'])) {
        $status = $conn->real_escape_string($status);
        $result = $conn->query("SELECT * FROM polls WHERE status = '$status' ORDER BY created_at DESC");
    } else {
        $result = $conn->query("SELECT * FROM polls ORDER BY created_at DESC");
    }
    $polls = [];
    while ($row = $result->fetch_assoc()) {
        $options_result = $conn->query("SELECT * FROM poll_options WHERE poll_id = " . $row['id']);
        $options = [];
        while ($opt = $options_result->fetch_assoc()) {
            $options[] = $opt;
        }
        $row['options'] = $options;
        $polls[] = $row;
    }
    response(true, '', $polls);
}

function createPoll($conn, $data) {
    $question = $conn->real_escape_string($data['question'] ?? '');
    $status   = $conn->real_escape_string($data['status']   ?? 'draft');
    $points   = intval($data['points'] ?? 2);
    $options  = $data['options'] ?? [];

    if (!$question || empty($options)) {
        response(false, 'Missing required fields', null, 400);
    }

    $stmt = $conn->prepare("INSERT INTO polls (question, status, points_per_vote) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $question, $status, $points);
    if ($stmt->execute()) {
        $poll_id = $stmt->insert_id;
        foreach ($options as $opt) {
            $text  = $conn->real_escape_string($opt['text']  ?? '');
            $color = $conn->real_escape_string($opt['color'] ?? '#000000');
            if ($text) {
                $opt_stmt = $conn->prepare("INSERT INTO poll_options (poll_id, text, color, votes) VALUES (?, ?, ?, 0)");
                $opt_stmt->bind_param("iss", $poll_id, $text, $color);
                $opt_stmt->execute();
            }
        }
        response(true, 'Poll created successfully', ['id' => $poll_id]);
    } else {
        response(false, 'Failed to create poll', null, 500);
    }
}

function updatePoll($conn, $data) {
    $id       = intval($data['id']       ?? 0);
    $question = $conn->real_escape_string($data['question'] ?? '');
    $status   = $conn->real_escape_string($data['status']   ?? 'draft');
    $points   = intval($data['points']   ?? 2);
    $options  = $data['options'] ?? [];

    if (!$id) response(false, 'Poll ID is required', null, 400);

    $stmt = $conn->prepare("UPDATE polls SET question = ?, status = ?, points_per_vote = ? WHERE id = ?");
    $stmt->bind_param("ssii", $question, $status, $points, $id);
    if ($stmt->execute()) {
        $conn->query("DELETE FROM poll_options WHERE poll_id = $id");
        foreach ($options as $opt) {
            $text  = $conn->real_escape_string($opt['text']  ?? '');
            $color = $conn->real_escape_string($opt['color'] ?? '#000000');
            $votes = intval($opt['votes'] ?? 0);
            if ($text) {
                $opt_stmt = $conn->prepare("INSERT INTO poll_options (poll_id, text, color, votes) VALUES (?, ?, ?, ?)");
                $opt_stmt->bind_param("issi", $id, $text, $color, $votes);
                $opt_stmt->execute();
            }
        }
        response(true, 'Poll updated successfully');
    } else {
        response(false, 'Failed to update poll', null, 500);
    }
}

function deletePoll($conn, $data) {
    $id = intval($data['id'] ?? 0);
    if (!$id) response(false, 'Poll ID is required', null, 400);

    $stmt = $conn->prepare("DELETE FROM polls WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        response(true, 'Poll deleted successfully');
    } else {
        response(false, 'Failed to delete poll', null, 500);
    }
}

// ─────────────────────────────────────────────────
// VOTING STATUS FUNCTIONS
// ─────────────────────────────────────────────────

// Fix 2: Two-step cross-DB approach instead of a JOIN that requires
// special MySQL cross-database privileges (not available by default in XAMPP)
function getVotingStatus($conn_voting, $conn_member, $data) {
    $election_id  = intval($data['election_id']  ?? 0);
    $voted_filter = $data['voted_filter'] ?? '';

    // Step 1: fetch active members from member DB
    $members_result = $conn_member->query(
        "SELECT id, full_name, email FROM members WHERE status = 'active' ORDER BY full_name ASC"
    );
    $members = [];
    while ($row = $members_result->fetch_assoc()) {
        $members[$row['id']] = [
            'member_id'      => $row['id'],
            'full_name'      => $row['full_name'],
            'email'          => $row['email'],
            'voted'          => 0,
            'voted_at'       => null,
            'polls_answered' => 0,
            'points_earned'  => 0,
        ];
    }

    // Step 2: overlay voting data from voting DB
    $vote_q = "SELECT member_id, voted, voted_at, polls_answered FROM member_votes";
    $where  = $election_id ? ["election_id = $election_id"] : [];
    if (!empty($where)) $vote_q .= " WHERE " . implode(' AND ', $where);

    $vote_result = $conn_voting->query($vote_q);
    while ($vrow = $vote_result->fetch_assoc()) {
        $mid = $vrow['member_id'];
        if (isset($members[$mid])) {
            $members[$mid]['voted']          = $vrow['voted'];
            $members[$mid]['voted_at']       = $vrow['voted_at'];
            $members[$mid]['polls_answered'] = $vrow['polls_answered'];
        }
    }

    // Step 3: overlay points_earned from synctax_voting DB
    $ids = implode(',', array_keys($members));
    if ($ids) {
        $pts_result = $conn_voting->query(
            "SELECT member_id, SUM(points) AS earned
             FROM voting_points_history
             WHERE member_id IN ($ids)
             GROUP BY member_id"
        );
        while ($pts_result && $prow = $pts_result->fetch_assoc()) {
            $mid = $prow['member_id'];
            if (isset($members[$mid])) {
                $members[$mid]['points_earned'] = (int)$prow['earned'];
            }
        }
    }

    $list = array_values($members);

    // Apply voted/pending filter
    if ($voted_filter === 'voted') {
        $list = array_values(array_filter($list, fn($m) => $m['voted'] == 1));
    } elseif ($voted_filter === 'pending') {
        $list = array_values(array_filter($list, fn($m) => $m['voted'] != 1));
    }

    response(true, '', $list);
}

function updateVotingStatus($conn, $data) {
    $member_id   = intval($data['member_id']   ?? 0);
    $election_id = intval($data['election_id'] ?? 0);
    $voted       = intval($data['voted']       ?? 0);

    if (!$member_id || !$election_id) {
        response(false, 'Missing required fields', null, 400);
    }

    $voted_at = $voted ? date('Y-m-d H:i:s') : null;

    $stmt = $conn->prepare("INSERT INTO member_votes (member_id, election_id, voted, voted_at) VALUES (?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE voted = ?, voted_at = ?");
    $stmt->bind_param("iiiiss", $member_id, $election_id, $voted, $voted_at, $voted, $voted_at);
    if ($stmt->execute()) {
        response(true, 'Voting status updated successfully');
    } else {
        response(false, 'Failed to update voting status', null, 500);
    }
}

// ─────────────────────────────────────────────────
// RESULTS FUNCTIONS
// ─────────────────────────────────────────────────

function getResults($conn, $data) {
    $election_id = intval($data['election_id'] ?? 0);
    if (!$election_id) response(false, 'Election ID is required', null, 400);

    $election = $conn->query("SELECT * FROM elections WHERE id = $election_id")->fetch_assoc();
    if (!$election) response(false, 'Election not found', null, 404);

    $candidates_result = $conn->query(
        "SELECT * FROM candidates WHERE election_id = $election_id ORDER BY position, name"
    );
    $candidates = [];
    while ($row = $candidates_result->fetch_assoc()) {
        $candidates[] = $row;
    }

    response(true, '', [
        'election'    => $election,
        'candidates'  => $candidates,
        'total_votes' => array_sum(array_column($candidates, 'votes'))
    ]);
}

function updateVoteCounts($conn, $data) {
    $candidates = $data['candidates'] ?? [];
    if (empty($candidates)) response(false, 'No candidates provided', null, 400);

    foreach ($candidates as $cand) {
        $id    = intval($cand['id']    ?? 0);
        $votes = intval($cand['votes'] ?? 0);
        if ($id) {
            $stmt = $conn->prepare("UPDATE candidates SET votes = ? WHERE id = ?");
            $stmt->bind_param("ii", $votes, $id);
            $stmt->execute();
        }
    }
    response(true, 'Vote counts updated successfully');
}

// ─────────────────────────────────────────────────
// MEMBER VOTING FUNCTIONS
// ─────────────────────────────────────────────────

function getMemberStatus($conn_voting, $conn_member, $data) {
    $member_id   = intval($data['member_id']   ?? 0);
    $election_id = intval($data['election_id'] ?? 0);
    if (!$member_id) response(false, 'Not authenticated', null, 401);

    $result = [
        'member_id'               => $member_id,
        'has_voted'               => false,
        'voted_at'                => null,
        'polls_answered'          => 0,
        'answered_polls'          => [],
        'voted_elections'         => [],   // map of election_id => true for all elections voted in
        'total_points'            => 0,
        'election_points_earned'  => 0,
        'poll_points_earned'      => 0,
    ];

    // ── Resolve election_id: if not supplied, find the current open election (Watch #1 fix)
    if (!$election_id) {
        $open = $conn_voting->query(
            "SELECT id FROM elections WHERE status = 'open' ORDER BY created_at DESC LIMIT 1"
        );
        if ($open && $orow = $open->fetch_assoc()) {
            $election_id = (int)$orow['id'];
        }
    }
    $result['resolved_election_id'] = $election_id;

    // ── Voted status scoped to the resolved open election only
    if ($election_id) {
        $r = $conn_voting->query(
            "SELECT voted, voted_at, polls_answered FROM member_votes
             WHERE member_id = $member_id AND election_id = $election_id"
        );
        if ($r && $row = $r->fetch_assoc()) {
            $result['has_voted']      = (bool)$row['voted'];
            $result['voted_at']       = $row['voted_at'];
            $result['polls_answered'] = (int)$row['polls_answered'];
        }
    }

    // ── All polls this member has answered (across all time)
    $pr = $conn_voting->query("SELECT poll_id FROM member_poll_responses WHERE member_id = $member_id");
    while ($pr && $prow = $pr->fetch_assoc()) {
        $result['answered_polls'][] = (int)$prow['poll_id'];
    }

    // ── All elections this member has voted in (across all elections)
    $ve = $conn_voting->query(
        "SELECT election_id FROM member_votes WHERE member_id = $member_id AND voted = 1"
    );
    while ($ve && $verow = $ve->fetch_assoc()) {
        $result['voted_elections'][(int)$verow['election_id']] = true;
    }

    // ── Voting-only points from synctax_voting DB
    $pts_row = $conn_voting->query(
        "SELECT total_points FROM voting_points WHERE member_id = $member_id"
    );
    if ($pts_row && $prow = $pts_row->fetch_assoc()) {
        $result['total_points'] = (int)$prow['total_points'];
    }

    // ── Break points down by category (Election Vote / Poll Vote)
    $hist = $conn_voting->query(
        "SELECT category, SUM(points) AS subtotal
         FROM voting_points_history
         WHERE member_id = $member_id
         GROUP BY category"
    );
    while ($hist && $hrow = $hist->fetch_assoc()) {
        if ($hrow['category'] === 'Election Vote') {
            $result['election_points_earned'] = (int)$hrow['subtotal'];
        } elseif ($hrow['category'] === 'Poll Vote') {
            $result['poll_points_earned'] = (int)$hrow['subtotal'];
        }
    }

    response(true, '', $result);
}

function submitVote($conn_voting, $conn_member, $data) {
    $member_id   = intval($data['member_id']   ?? 0);
    $election_id = intval($data['election_id'] ?? 0);
    $votes       = $data['votes'] ?? []; // [{position:'president', candidate_id:1}, ...]

    if (!$member_id || !$election_id || empty($votes)) {
        response(false, 'Missing required fields', null, 400);
        return;
    }

    // 1. Check election status is 'open'
    $elec = $conn_voting->query(
        "SELECT * FROM elections WHERE id = $election_id AND status = 'open'"
    )->fetch_assoc();

    if (!$elec) {
        response(false, 'This election is not open for voting', null, 403);
        return;
    }

    // 2. Check current datetime is within start_date+start_time → end_date+end_time
    $now      = new DateTime();
    $start_dt = new DateTime($elec['start_date'] . ' ' . ($elec['start_time'] ?? '00:00:00'));
    $end_dt   = new DateTime($elec['end_date']   . ' ' . ($elec['end_time']   ?? '23:59:00'));

    if ($now < $start_dt) {
        response(false, 'Voting has not started yet', null, 403);
        return;
    }
    if ($now > $end_dt) {
        response(false, 'Voting period has ended', null, 403);
        return;
    }

    // 3. Check member is active in member DB
    $mem = $conn_member->query(
        "SELECT id FROM members WHERE id = $member_id AND status = 'active'"
    )->fetch_assoc();
    if (!$mem) {
        response(false, 'Member not found or inactive', null, 403);
        return;
    }

    // 4. Check member hasn't already voted (409 if duplicate)
    $existing = $conn_voting->query(
        "SELECT voted FROM member_votes WHERE member_id = $member_id AND election_id = $election_id"
    )->fetch_assoc();
    if ($existing && $existing['voted']) {
        response(false, 'You have already voted in this election', null, 409);
        return;
    }

    // 5. Validate all candidate IDs belong to this election before starting transaction
    foreach ($votes as $v) {
        $cid = intval($v['candidate_id'] ?? 0);
        if (!$cid) continue;
        $check = $conn_voting->query(
            "SELECT id FROM candidates WHERE id = $cid AND election_id = $election_id"
        )->fetch_assoc();
        if (!$check) {
            response(false, "Invalid candidate selection. Please go back and try again.", null, 400);
            return;
        }
    }

    // 6. Atomically increment candidate vote counts + mark member as voted
    $conn_voting->begin_transaction();
    try {
        // Disable FK checks — member_votes.member_id → members.id lives in a separate DB
        $conn_voting->query("SET FOREIGN_KEY_CHECKS = 0");

        foreach ($votes as $v) {
            $cid = intval($v['candidate_id'] ?? 0);
            if (!$cid) continue;
            $upd = $conn_voting->prepare(
                "UPDATE candidates SET votes = votes + 1
                 WHERE id = ? AND election_id = ?"
            );
            $upd->bind_param("ii", $cid, $election_id);
            $upd->execute();
        }

        // 7. Mark member_votes.voted = 1 with timestamp
        $voted_at = date('Y-m-d H:i:s');
        $ins = $conn_voting->prepare(
            "INSERT INTO member_votes (member_id, election_id, voted, voted_at)
             VALUES (?, ?, 1, ?)
             ON DUPLICATE KEY UPDATE voted = 1, voted_at = ?"
        );
        $ins->bind_param("iiss", $member_id, $election_id, $voted_at, $voted_at);
        $ins->execute();

        $conn_voting->query("SET FOREIGN_KEY_CHECKS = 1");
        $conn_voting->commit();

        // 8. Award points into synctax_voting DB (independent of shared member DB)
        $points        = intval($elec['points_per_vote'] ?? 5);
        $points_warned = false;
        if ($points > 0) {
            try {
                $pts_stmt = $conn_voting->prepare(
                    "INSERT INTO voting_points (member_id, total_points)
                     VALUES (?, ?)
                     ON DUPLICATE KEY UPDATE total_points = total_points + ?"
                );
                if (!$pts_stmt) throw new Exception('prepare voting_points: ' . $conn_voting->error);
                $pts_stmt->bind_param("iii", $member_id, $points, $points);
                if (!$pts_stmt->execute()) throw new Exception('execute voting_points: ' . $pts_stmt->error);

                $reason   = "Voted in election #$election_id";
                $log_stmt = $conn_voting->prepare(
                    "INSERT INTO voting_points_history (member_id, points, category, reason)
                     VALUES (?, ?, 'Election Vote', ?)"
                );
                if (!$log_stmt) throw new Exception('prepare voting_points_history: ' . $conn_voting->error);
                $log_stmt->bind_param("iis", $member_id, $points, $reason);
                if (!$log_stmt->execute()) throw new Exception('execute voting_points_history: ' . $log_stmt->error);
            } catch (Exception $pe) {
                // Vote was recorded; only points failed — warn but don't block.
                error_log("submitVote points error (member $member_id): " . $pe->getMessage());
                $points_warned = true;
            }
        }

        $msg = $points_warned
            ? 'Vote submitted, but points could not be awarded. Please contact an admin.'
            : 'Vote submitted successfully';
        response(true, $msg, ['points_awarded' => $points_warned ? 0 : $points]);
    } catch (Exception $e) {
        $conn_voting->query("SET FOREIGN_KEY_CHECKS = 1"); // always restore on error
        $conn_voting->rollback();
        response(false, 'Failed to submit vote: ' . $e->getMessage(), null, 500);
    }
}

function submitPollVote($conn_voting, $conn_member, $data) {
    $member_id   = intval($data['member_id']   ?? 0);
    $poll_id     = intval($data['poll_id']     ?? 0);
    $option_id   = intval($data['option_id']   ?? 0);
    $election_id = intval($data['election_id'] ?? 0);
    if (!$member_id || !$poll_id || !$option_id) response(false, 'Missing required fields', null, 400);

    // Verify member exists in the member database before inserting
    // Guard against query failure so a silent null doesn't bypass the check (Watch #3)
    $mem_res = $conn_member->query("SELECT id FROM members WHERE id = $member_id AND status = 'active'");
    if (!$mem_res) {
        response(false, 'Could not verify member status. Please try again.', null, 500);
    }
    $mem = $mem_res->fetch_assoc();
    if (!$mem) response(false, 'Member not found or inactive', null, 403);

    $existing = $conn_voting->query(
        "SELECT id FROM member_poll_responses WHERE member_id = $member_id AND poll_id = $poll_id"
    )->fetch_assoc();
    if ($existing) response(false, 'You have already answered this poll', null, 409);

    $poll = $conn_voting->query("SELECT status, points_per_vote FROM polls WHERE id = $poll_id")->fetch_assoc();
    if (!$poll || $poll['status'] !== 'active') response(false, 'This poll is not active', null, 403);

    $conn_voting->begin_transaction();
    try {
        // Disable FK checks — member_poll_responses.member_id and member_votes.member_id
        // both reference members.id which lives in a separate DB
        $conn_voting->query("SET FOREIGN_KEY_CHECKS = 0");

        $stmt = $conn_voting->prepare("INSERT INTO member_poll_responses (member_id, poll_id, option_id) VALUES (?, ?, ?)");
        if (!$stmt) throw new Exception('prepare poll_responses: ' . $conn_voting->error);
        $stmt->bind_param("iii", $member_id, $poll_id, $option_id);
        if (!$stmt->execute()) throw new Exception('execute poll_responses: ' . $stmt->error);

        $conn_voting->query("UPDATE poll_options SET votes = votes + 1 WHERE id = $option_id");

        if ($election_id) {
            $conn_voting->query(
                "INSERT INTO member_votes (member_id, election_id, polls_answered) VALUES ($member_id, $election_id, 1)
                 ON DUPLICATE KEY UPDATE polls_answered = polls_answered + 1"
            );
        }

        $conn_voting->query("SET FOREIGN_KEY_CHECKS = 1");
        $conn_voting->commit();

        // Award poll points into synctax_voting DB (independent of shared member DB)
        $pts           = intval($poll['points_per_vote']);
        $points_warned = false;
        if ($pts > 0) {
            try {
                $pts_ok = $conn_voting->query(
                    "INSERT INTO voting_points (member_id, total_points) VALUES ($member_id, $pts)
                     ON DUPLICATE KEY UPDATE total_points = total_points + $pts"
                );
                if (!$pts_ok) throw new Exception('voting_points: ' . $conn_voting->error);

                $log_ok = $conn_voting->query(
                    "INSERT INTO voting_points_history (member_id, points, category, reason)
                     VALUES ($member_id, $pts, 'Poll Vote', 'Voted on poll #$poll_id')"
                );
                if (!$log_ok) throw new Exception('voting_points_history: ' . $conn_voting->error);
            } catch (Exception $pe) {
                error_log("submitPollVote points error (member $member_id): " . $pe->getMessage());
                $points_warned = true;
            }
        }

        $msg = $points_warned
            ? 'Poll vote recorded, but points could not be awarded. Please contact an admin.'
            : 'Poll vote submitted';
        response(true, $msg, ['points_earned' => $points_warned ? 0 : $pts]);
    } catch (Exception $e) {
        $conn_voting->query("SET FOREIGN_KEY_CHECKS = 1"); // always restore on error
        $conn_voting->rollback();
        response(false, 'Failed to submit poll vote: ' . $e->getMessage(), null, 500);
    }
}

// ─────────────────────────────────────────────────
// MEMBER DETAIL (Admin view — full participation)
// Returns: member info, all elections with voted status,
//          all polls with the option the member chose.
// ─────────────────────────────────────────────────

function getMemberDetail($conn_voting, $conn_member, $data) {
    $member_id = intval($data['member_id'] ?? 0);
    if (!$member_id) {
        response(false, 'Member ID required', null, 400);
        return;
    }

    // ── 1. Basic member info ──
    $mem = $conn_member->query(
        "SELECT id, full_name, email, status FROM members WHERE id = $member_id"
    )->fetch_assoc();
    if (!$mem) {
        response(false, 'Member not found', null, 404);
        return;
    }

    // ── 2. Voting points from synctax_voting DB
    $pts_row = $conn_voting->query(
        "SELECT total_points FROM voting_points WHERE member_id = $member_id"
    )->fetch_assoc();
    $mem['total_points'] = intval($pts_row['total_points'] ?? 0);

    $hist = $conn_voting->query(
        "SELECT category, SUM(points) AS subtotal
         FROM voting_points_history WHERE member_id = $member_id GROUP BY category"
    );
    $mem['election_points_earned'] = 0;
    $mem['poll_points_earned']     = 0;
    while ($hist && $hrow = $hist->fetch_assoc()) {
        if ($hrow['category'] === 'Election Vote') {
            $mem['election_points_earned'] = (int)$hrow['subtotal'];
        } elseif ($hrow['category'] === 'Poll Vote') {
            $mem['poll_points_earned'] = (int)$hrow['subtotal'];
        }
    }

    // ── 3. Election participation ──
    $elections_res = $conn_voting->query("SELECT * FROM elections ORDER BY created_at DESC");
    $election_participation = [];
    while ($elec = $elections_res->fetch_assoc()) {
        $eid = $elec['id'];
        $mv = $conn_voting->query(
            "SELECT voted, voted_at FROM member_votes
             WHERE member_id = $member_id AND election_id = $eid"
        )->fetch_assoc();

        $election_participation[] = [
            'election_id'     => $eid,
            'election_name'   => $elec['name'],
            'election_status' => $elec['status'],
            'start_date'      => $elec['start_date'],
            'end_date'        => $elec['end_date'],
            'points_per_vote' => intval($elec['points_per_vote'] ?? 5),
            'voted'           => $mv ? (bool)$mv['voted'] : false,
            'voted_at'        => $mv['voted_at'] ?? null,
        ];
    }

    // ── 4. Poll participation ──
    $polls_res = $conn_voting->query("SELECT * FROM polls ORDER BY created_at DESC");
    $poll_participation = [];
    while ($poll = $polls_res->fetch_assoc()) {
        $pid = $poll['id'];
        $resp = $conn_voting->query(
            "SELECT po.id AS option_id, po.text AS option_text, po.color AS option_color,
                    mpr.created_at AS answered_at
             FROM member_poll_responses mpr
             JOIN poll_options po ON po.id = mpr.option_id
             WHERE mpr.member_id = $member_id AND mpr.poll_id = $pid"
        )->fetch_assoc();

        $poll_participation[] = [
            'poll_id'         => $pid,
            'question'        => $poll['question'],
            'poll_status'     => $poll['status'],
            'points_per_vote' => intval($poll['points_per_vote'] ?? 2),
            'answered'        => $resp ? true : false,
            'chosen_option'   => $resp ? [
                'id'          => $resp['option_id'],
                'text'        => $resp['option_text'],
                'color'       => $resp['option_color'],
                'answered_at' => $resp['answered_at'],
            ] : null,
        ];
    }

    response(true, '', [
        'member'                  => $mem,
        'election_participation'  => $election_participation,
        'poll_participation'      => $poll_participation,
    ]);
}
?>