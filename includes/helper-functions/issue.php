<?php
declare(strict_types=1);

// ---- Issues ----

const ISSUE_PHOTO_DIR = __DIR__ . '/../../uploads/issues/';
const ISSUE_PHOTO_URL = 'uploads/issues/';
const ISSUE_PHOTO_MAX = 5 * 1024 * 1024;

// Allowed issue categories
function issueCategories(): array
{
    return ['Plumbing', 'Electrical', 'Wi-Fi', 'Furniture', 'Cleaning', 'Other'];
}

// Allowed urgency values
function issueUrgencies(): array
{
    return ['normal', 'urgent'];
}

// Validate and save an optional photo
function saveIssuePhoto(array $file): array
{
    $code = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($code === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'path' => null];
    }
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE || ($file['size'] ?? 0) > ISSUE_PHOTO_MAX) {
        return ['success' => false, 'error' => 'photo_size'];
    }
    if ($code !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'error' => 'photo_upload'];
    }

    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $ext   = $types[(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'])] ?? null;
    if ($ext === null) {
        return ['success' => false, 'error' => 'photo_type'];
    }

    if (!is_dir(ISSUE_PHOTO_DIR) && !mkdir(ISSUE_PHOTO_DIR, 0755, true)) {
        error_log('Cannot create ' . ISSUE_PHOTO_DIR);
        return ['success' => false, 'error' => 'server'];
    }

    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], ISSUE_PHOTO_DIR . $name)) {
        return ['success' => false, 'error' => 'photo_upload'];
    }

    return ['success' => true, 'path' => ISSUE_PHOTO_URL . $name];
}

// Resident reports a problem
function submitIssue(array $user, array $post, array $file = []): array
{
    $fail = fn (string $code): array => ['success' => false, 'error' => $code];

    if (($user['role'] ?? '') !== 'resident' || empty($user['residence_id'])) {
        return $fail('not_resident');
    }

    if (REQUIRE_RESIDENT_APPROVAL) {
        $stmt = getDB()->prepare('SELECT approval_status FROM users WHERE id = ?');
        $stmt->execute([(int) $user['id']]);
        if ($stmt->fetchColumn() !== 'approved') {
            return $fail('not_approved');
        }
    }

    $category    = (string) ($post['category'] ?? '');
    $title       = trim((string) ($post['title'] ?? ''));
    $description = trim((string) ($post['description'] ?? ''));
    $urgency     = !empty($post['urgent']) ? 'urgent' : 'normal';

    if ($title === '' || $description === '') {
        return $fail('empty');
    }
    if (!in_array($category, issueCategories(), true)) {
        return $fail('category');
    }
    if (mb_strlen($title) > 100) {
        return $fail('title');
    }
    if (mb_strlen($description) < 10 || mb_strlen($description) > 2000) {
        return $fail('description');
    }

    $photo = saveIssuePhoto($file);
    if (!$photo['success']) {
        return $photo;
    }

    try {
        $issueId = createIssue([
            'user_id'      => (int) $user['id'],
            'residence_id' => (int) $user['residence_id'],
            'room'         => (string) ($user['room'] ?? ''),
            'category'     => $category,
            'title'        => $title,
            'description'  => $description,
            'photo_path'   => $photo['path'],
            'urgency'      => $urgency,
        ]);

        logIssueEvent($issueId, (int) $user['id'], 'reported', 'open', null);

        // Send it to a caretaker who handles this category (if there is one)
        autoAssignIssue($issueId, (int) $user['residence_id'], $category);

        notifyResidenceLandlords(
            (int) $user['residence_id'],
            'issue_new',
            ($urgency === 'urgent' ? 'Urgent issue: ' : 'New issue: ') . $title,
            'Room ' . ($user['room'] ?? '') . ' · ' . $category,
            'landlord/issue.php?id=' . $issueId,
            $issueId
        );
    } catch (PDOException $e) {
        error_log('Create issue failed: ' . $e->getMessage());
        return $fail('server');
    }

    return ['success' => true];
}

// Friendly message for each error code
function issueErrorMessage(string $code): string
{
    return [
        'csrf'         => 'Your session expired. Please try again.',
        'not_resident' => 'Only residents can report problems.',
        'not_approved' => 'Your landlord has not approved your account yet.',
        'empty'        => 'Please fill in the title and description.',
        'category'     => 'Choose a category.',
        'title'        => 'Keep the title under 100 characters.',
        'description'  => 'Describe the problem in 10 to 2000 characters.',
        'photo_size'   => 'The photo must be under 5 MB.',
        'photo_type'   => 'The photo must be a JPG, PNG or WebP image.',
        'photo_upload' => 'The photo could not be uploaded. Try again.',
    ][$code] ?? 'Something went wrong. Please try again.';
}

// Insert the issue and return its id
function createIssue(array $issue): int
{
    $db   = getDB();
    $stmt = $db->prepare(
        'INSERT INTO issues (user_id, residence_id, room, category, title, description, photo_path, urgency)
         VALUES (:user_id, :residence_id, :room, :category, :title, :description, :photo_path, :urgency)'
    );
    $stmt->execute($issue);

    return (int) $db->lastInsertId();
}

// A resident's own issues
function getUserIssues(int $userId): array
{
    $stmt = getDB()->prepare(
        'SELECT i.id, i.title, i.category, i.urgency, i.status, i.staff_note,
                COALESCE(c.full_name, i.assigned_to) AS assigned_to,
                i.created_at, i.resolved_at, i.confirmed_at
         FROM issues i
         LEFT JOIN users c ON c.id = i.assigned_user_id
         WHERE i.user_id = ? ORDER BY i.created_at DESC'
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

// All issues in a residence
function getResidenceIssues(int $residenceId): array
{
    $stmt = getDB()->prepare(
        'SELECT i.id, i.user_id, i.title, i.description, i.category, i.room, i.urgency, i.status,
                i.staff_note, i.photo_path, i.created_at, i.resolved_at, u.full_name
         FROM issues i
         JOIN users u ON u.id = i.user_id
         WHERE i.residence_id = ?
         ORDER BY i.status = "resolved", i.urgency = "urgent" DESC, i.created_at DESC'
    );
    $stmt->execute([$residenceId]);
    return $stmt->fetchAll();
}

// One issue for the landlord page
function getResidenceIssue(int $issueId, int $residenceId): ?array
{
    $stmt = getDB()->prepare(
        'SELECT i.*, u.full_name, u.email,
                COALESCE(c.full_name, i.assigned_to) AS assigned_name
         FROM issues i
         JOIN users u ON u.id = i.user_id
         LEFT JOIN users c ON c.id = i.assigned_user_id
         WHERE i.id = ? AND i.residence_id = ? LIMIT 1'
    );
    $stmt->execute([$issueId, $residenceId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['assigned_to'] = $row['assigned_name'];
    return $row;
}

// Change status and notify the resident
function updateIssueStatus(int $issueId, int $residenceId, string $status, string $note, ?int $byUserId = null): bool
{
    if (!in_array($status, ['open', 'assigned', 'in_progress', 'resolved'], true)) {
        return false;
    }

    $db   = getDB();
    $find = $db->prepare('SELECT user_id, title, status FROM issues WHERE id = ? AND residence_id = ? LIMIT 1');
    $find->execute([$issueId, $residenceId]);
    $issue = $find->fetch();
    if (!$issue) {
        return false;
    }

    $stmt = $db->prepare(
        'UPDATE issues
         SET status = :status,
             staff_note = :note,
             resolved_at = IF(:resolved = 1, NOW(), NULL),
             confirmed_at = IF(:resolved2 = 1, confirmed_at, NULL)
         WHERE id = :id AND residence_id = :rid'
    );
    $stmt->execute([
        'status'    => $status,
        'note'      => $note !== '' ? $note : null,
        'resolved'  => $status === 'resolved' ? 1 : 0,
        'resolved2' => $status === 'resolved' ? 1 : 0,
        'id'        => $issueId,
        'rid'       => $residenceId,
    ]);

    logIssueEvent($issueId, $byUserId, 'status', $status, $note);

    if ($issue['status'] !== $status || $note !== '') {
        $titles = [
            'open'        => 'Your issue is open again',
            'assigned'    => 'Your issue was assigned',
            'in_progress' => 'Work has started on your issue',
            'resolved'    => 'Your issue was marked resolved. Please confirm it is fixed.',
        ];
        addNotification(
            (int) $issue['user_id'],
            'issue_update',
            $titles[$status],
            $issue['title'] . ($note !== '' ? ': ' . $note : ''),
            'residents/view-issue.php?id=' . $issueId,
            $issueId
        );
    }

    return true;
}

// Older way: assign by typing a name (use assignIssueToCaretaker instead)
function assignIssue(int $issueId, int $residenceId, string $assignedTo, ?int $byUserId = null): void
{
    $assignedTo = mb_substr(trim($assignedTo), 0, 100);

    $db   = getDB();
    $find = $db->prepare('SELECT user_id, title FROM issues WHERE id = ? AND residence_id = ? LIMIT 1');
    $find->execute([$issueId, $residenceId]);
    $issue = $find->fetch();

    $stmt = $db->prepare(
        'UPDATE issues
         SET assigned_to = :who,
             status = IF(:who_set = 1 AND status = "open", "assigned", status)
         WHERE id = :id AND residence_id = :rid'
    );
    $stmt->execute([
        'who'     => $assignedTo !== '' ? $assignedTo : null,
        'who_set' => $assignedTo !== '' ? 1 : 0,
        'id'      => $issueId,
        'rid'     => $residenceId,
    ]);

    if ($issue && $assignedTo !== '') {
        logIssueEvent($issueId, $byUserId, 'assigned', null, $assignedTo);
        addNotification(
            (int) $issue['user_id'],
            'issue_update',
            'Your issue was assigned',
            $issue['title'] . ' is now with ' . $assignedTo . '.',
            'residents/view-issue.php?id=' . $issueId,
            $issueId
        );
    }
}