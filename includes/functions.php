<?php
declare(strict_types=1);

// Timezone for dates and timeAgo()
const APP_TIMEZONE = 'Africa/Johannesburg';

// Show technical errors on screen (set to false before going live)
const APP_DEBUG = true;

// Also email each notification
const NOTIFY_BY_EMAIL = false;

// New residents wait for landlord approval
const REQUIRE_RESIDENT_APPROVAL = true;

date_default_timezone_set(APP_TIMEZONE);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';


// ---- Helpers ----

if (!function_exists('e')) {
    // Escape text for safe HTML output
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

// Turn a date into "5 minutes ago"
function timeAgo(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    $units = [
        [31536000, 'year'], [2592000, 'month'], [604800, 'week'],
        [86400, 'day'], [3600, 'hour'], [60, 'minute'],
    ];

    foreach ($units as [$seconds, $name]) {
        if ($diff >= $seconds) {
            $n = (int) floor($diff / $seconds);
            return $n . ' ' . $name . ($n > 1 ? 's' : '') . ' ago';
        }
    }
    return 'just now';
}


// ---- Security ----

// Get or create the CSRF token
function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Hidden input to put in forms
function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

// Check the submitted CSRF token
function verifyCsrf(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

// ---- Login ----

// The logged-in user, or null
function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

// Redirect to login if not allowed on this page
function requireLogin(string $loginUrl, array $roles = []): array
{
    $user = currentUser();

    if ($user === null || ($roles && !in_array($user['role'], $roles, true))) {
        header("Location: $loginUrl");
        exit;
    }

    if (!empty($user['must_change'])) {
        header('Location: ' . str_replace('login.php', 'change-password.php', $loginUrl));
        exit;
    }

    return $user;
}

// Resident, landlord or caretaker
function loginGroup(string $role): string
{
    return match ($role) {
        'landlord', 'admin' => 'landlord',
        'caretaker'         => 'caretaker',
        default             => 'resident',
    };
}

// Landing page for each role
function roleHome(string $role, string $toFrontend): string
{
    return $toFrontend . match (loginGroup($role)) {
        'landlord'  => 'landlord/dashboard.php',
        'caretaker' => 'caretaker/issues.php',
        default     => 'residents/issues.php',
    };
}

// Check credentials and start the session
function loginUser(string $email, string $password, ?string $as = null): array
{
    $stmt = getDB()->prepare(
        'SELECT id, full_name, email, password_hash, role, residence_id, room, is_active, must_change_password
         FROM users WHERE email = ? LIMIT 1'
    );
    $stmt->execute([strtolower($email)]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'error' => 'invalid'];
    }

    if (!(int) $user['is_active']) {
        return ['success' => false, 'error' => 'inactive'];
    }

    $group = loginGroup($user['role']);
    if ($as !== null && $group !== $as) {
        return ['success' => false, 'error' => 'is_' . $group];
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'           => (int) $user['id'],
        'name'         => $user['full_name'],
        'email'        => $user['email'],
        'role'         => $user['role'],
        'residence_id' => $user['residence_id'],
        'room'         => $user['room'],
        'must_change'  => (bool) $user['must_change_password'],
    ];

    return ['success' => true, 'role' => $user['role']];
}

// Save a new password
function changePassword(int $userId, string $newPassword): void
{
    $stmt = getDB()->prepare('UPDATE users SET password_hash = ?, must_change_password = 0 WHERE id = ?');
    $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);

    if (isset($_SESSION['user']) && (int) $_SESSION['user']['id'] === $userId) {
        $_SESSION['user']['must_change'] = false;
    }
}

// ---- History ----

// Add a line to the issue history
function logIssueEvent(int $issueId, ?int $authorId, string $kind, ?string $status = null, ?string $note = null): void
{
    try {
        $note = $note !== null ? trim($note) : '';
        getDB()->prepare(
            'INSERT INTO issue_updates (issue_id, author_id, kind, status, note) VALUES (?, ?, ?, ?, ?)'
        )->execute([$issueId, $authorId, $kind, $status, $note !== '' ? mb_substr($note, 0, 500) : null]);
    } catch (Throwable $e) {
        error_log('logIssueEvent failed (run database/features.sql?): ' . $e->getMessage());
    }
}

// History of an issue, oldest first
function getIssueHistory(int $issueId): array
{
    try {
        $stmt = getDB()->prepare(
            'SELECT h.kind, h.status, h.note, h.created_at, u.full_name, u.role
             FROM issue_updates h
             LEFT JOIN users u ON u.id = h.author_id
             WHERE h.issue_id = ?
             ORDER BY h.created_at, h.id'
        );
        $stmt->execute([$issueId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        error_log('getIssueHistory failed (run database/features.sql?): ' . $e->getMessage());
        return [];
    }
}

// One sentence for a history row
function describeIssueEvent(array $event): string
{
    $labels = ['open' => 'open', 'assigned' => 'assigned', 'in_progress' => 'in progress', 'resolved' => 'resolved'];

    return match ($event['kind']) {
        'reported'  => 'Reported' . (!empty($event['full_name']) ? ' by ' . $event['full_name'] : ''),
        'assigned'  => !empty($event['note']) ? 'Assigned to ' . $event['note'] : 'Unassigned',
        'status'    => 'Marked ' . ($labels[$event['status'] ?? ''] ?? (string) $event['status']),
        'confirmed' => 'Resident confirmed it is fixed',
        'reopened'  => 'Resident reopened the issue',
        default     => 'Update',
    };
}


// ---- Notifications ----

// Save a notification for one user
function addNotification(int $userId, string $type, string $title, string $body = '', ?string $link = null, ?int $issueId = null): void
{
    try {
        getDB()->prepare(
            'INSERT INTO notifications (user_id, issue_id, type, title, body, link) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $userId,
            $issueId,
            $type,
            mb_substr($title, 0, 150),
            $body !== '' ? mb_substr($body, 0, 300) : null,
            $link,
        ]);

        if (NOTIFY_BY_EMAIL) {
            $stmt = getDB()->prepare('SELECT email FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            $email = (string) $stmt->fetchColumn();
            if ($email !== '') {
                @mail($email, 'ResiReport: ' . $title, $body . "\n\nOpen ResiReport to see the details.", 'From: no-reply@resireport.local');
            }
        }
    } catch (Throwable $e) {
        error_log('addNotification failed (run database/features.sql?): ' . $e->getMessage());
    }
}

// Notify every landlord of a residence
function notifyResidenceLandlords(int $residenceId, string $type, string $title, string $body = '', ?string $link = null, ?int $issueId = null): void
{
    try {
        $stmt = getDB()->prepare('SELECT id FROM users WHERE residence_id = ? AND role IN ("landlord", "admin")');
        $stmt->execute([$residenceId]);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $landlordId) {
            addNotification((int) $landlordId, $type, $title, $body, $link, $issueId);
        }
    } catch (Throwable $e) {
        error_log('notifyResidenceLandlords failed: ' . $e->getMessage());
    }
}

// Number of unread notifications
function countUnreadNotifications(int $userId): int
{
    try {
        $stmt = getDB()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}

// Latest notifications for a user
function getNotifications(int $userId, int $limit = 30): array
{
    try {
        $stmt = getDB()->prepare(
            'SELECT id, type, title, body, link, is_read, created_at
             FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

// Mark all as read
function markNotificationsRead(int $userId): void
{
    try {
        getDB()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0')->execute([$userId]);
    } catch (Throwable $e) {
        error_log('markNotificationsRead failed: ' . $e->getMessage());
    }
}

// ---- Residences ----

// Residences for the sign-up dropdown
function fetchResidences(): array
{
    return getDB()->query('SELECT id, name FROM residences ORDER BY name')->fetchAll();
}

// The landlord's residence and resident count
function getLandlordResidence(int $userId): ?array
{
    $stmt = getDB()->prepare(
        'SELECT r.id, r.name, r.address, r.city, r.total_rooms,
                (SELECT COUNT(*) FROM users u WHERE u.residence_id = r.id AND u.role = "resident") AS resident_count
         FROM residences r WHERE r.owner_id = ? LIMIT 1'
    );
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}


// ---- Residents ----

// All residents with their issue counts
function getResidenceResidents(int $residenceId): array
{
    $stmt = getDB()->prepare(
        'SELECT u.id, u.full_name, u.email, u.room, u.created_at,
                COUNT(i.id) AS total_issues,
                COALESCE(SUM(i.status <> "resolved"), 0) AS open_issues
         FROM users u
         LEFT JOIN issues i ON i.user_id = u.id
         WHERE u.residence_id = ? AND u.role = "resident"
         GROUP BY u.id, u.full_name, u.email, u.room, u.created_at
         ORDER BY LENGTH(u.room), u.room, u.full_name'
    );
    $stmt->execute([$residenceId]);
    return $stmt->fetchAll();
}

// Approve or reject a resident
function setResidentApproval(int $residentId, int $residenceId, string $status): bool
{
    if (!in_array($status, ['approved', 'rejected'], true)) {
        return false;
    }
    $stmt = getDB()->prepare(
        'UPDATE users SET approval_status = ?
         WHERE id = ? AND residence_id = ? AND role = "resident"'
    );
    $stmt->execute([$status, $residentId, $residenceId]);
    return $stmt->rowCount() > 0;
}

// Is the room already used by another resident?
function roomIsTaken(int $residenceId, string $room, ?int $exceptUserId = null): bool
{
    $sql = 'SELECT 1 FROM users WHERE residence_id = ? AND role = "resident" AND room = ?';
    $params = [$residenceId, $room];

    if (REQUIRE_RESIDENT_APPROVAL) {
        $sql .= ' AND approval_status <> "rejected"';
    }
    if ($exceptUserId !== null) {
        $sql .= ' AND id <> ?';
        $params[] = $exceptUserId;
    }

    $stmt = getDB()->prepare($sql . ' LIMIT 1');
    $stmt->execute($params);
    return (bool) $stmt->fetchColumn();
}

// A resident's approval status
function getResidentApproval(int $userId): string
{
    if (!REQUIRE_RESIDENT_APPROVAL) {
        return 'approved';
    }
    $stmt = getDB()->prepare('SELECT approval_status FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    return (string) ($stmt->fetchColumn() ?: 'pending');
}

// Resident counts for the tabs
function countResidentsByStatus(int $residenceId): array
{
    $counts = ['pending' => 0, 'approved' => 0, 'rejected' => 0];
    $stmt = getDB()->prepare(
        'SELECT approval_status, COUNT(*) FROM users
         WHERE residence_id = ? AND role = "resident" GROUP BY approval_status'
    );
    $stmt->execute([$residenceId]);
    foreach ($stmt->fetchAll(PDO::FETCH_KEY_PAIR) as $status => $n) {
        if (isset($counts[$status])) {
            $counts[$status] = (int) $n;
        }
    }
    return $counts;
}

// Block letters in use (room M3 = block M)
function residenceBlocks(int $residenceId): array
{
    $stmt = getDB()->prepare('SELECT DISTINCT room FROM users WHERE residence_id = ? AND role = "resident" AND room IS NOT NULL');
    $stmt->execute([$residenceId]);

    $blocks = [];
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $room) {
        if (preg_match('/^[A-Z]+/i', (string) $room, $m)) {
            $blocks[strtoupper($m[0])] = true;
        }
    }
    ksort($blocks);
    return array_keys($blocks);
}

// Residents on a tab, with search and block filter
function findResidents(int $residenceId, string $status, string $search = '', string $block = ''): array
{
    $sql = 'SELECT u.id, u.full_name, u.email, u.room, u.created_at, u.approval_status,
                   (SELECT COUNT(*) FROM issues i WHERE i.user_id = u.id) AS total_issues,
                   (SELECT COUNT(*) FROM issues i WHERE i.user_id = u.id AND i.status <> "resolved") AS open_issues,
                   EXISTS(SELECT 1 FROM users o
                           WHERE o.residence_id = u.residence_id AND o.role = "resident"
                             AND o.id <> u.id AND o.room = u.room
                             AND o.approval_status = "approved") AS room_taken
            FROM users u
            WHERE u.residence_id = :rid AND u.role = "resident" AND u.approval_status = :status';
    $params = ['rid' => $residenceId, 'status' => $status];

    if ($search !== '') {
        $like = '%' . addcslashes($search, '%_\\') . '%';
        $sql .= ' AND (u.full_name LIKE :q1 OR u.room LIKE :q2 OR u.email LIKE :q3)';
        $params += ['q1' => $like, 'q2' => $like, 'q3' => $like];
    }
    if ($block !== '') {
        $sql .= ' AND u.room LIKE :block';
        $params['block'] = addcslashes($block, '%_\\') . '%';
    }

    $sql .= $status === 'pending'
        ? ' ORDER BY u.created_at ASC'
        : ' ORDER BY LENGTH(u.room), u.room, u.full_name';

    $stmt = getDB()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Total, approved, active and free rooms
function residenceCapacity(int $residenceId): array
{
    $stmt = getDB()->prepare(
        'SELECT r.total_rooms,
                (SELECT COUNT(*) FROM users u WHERE u.residence_id = r.id AND u.role = "resident"
                    AND u.approval_status = "approved") AS approved,
                (SELECT COUNT(*) FROM users u WHERE u.residence_id = r.id AND u.role = "resident"
                    AND u.approval_status <> "rejected") AS active
         FROM residences r WHERE r.id = ?'
    );
    $stmt->execute([$residenceId]);
    $row = $stmt->fetch() ?: ['total_rooms' => 0, 'approved' => 0, 'active' => 0];

    return [
        'total'    => (int) $row['total_rooms'],
        'approved' => (int) $row['approved'],
        'active'   => (int) $row['active'],
        'free'     => max(0, (int) $row['total_rooms'] - (int) $row['approved']),
    ];
}

// Are all rooms taken or pending?
function residenceIsFull(int $residenceId): bool
{
    $c = residenceCapacity($residenceId);
    return $c['total'] > 0 && $c['active'] >= $c['total'];
}

// Approve or reject, checking room and capacity
function reviewResident(int $residentId, int $residenceId, string $decision): string
{
    if (!in_array($decision, ['approve', 'reject'], true)) {
        return 'invalid';
    }

    $db = getDB();
    $db->beginTransaction();

    try {
        $lock = $db->prepare('SELECT total_rooms FROM residences WHERE id = ? FOR UPDATE');
        $lock->execute([$residenceId]);
        $totalRooms = (int) $lock->fetchColumn();

        $stmt = $db->prepare('SELECT room FROM users WHERE id = ? AND residence_id = ? AND role = "resident" LIMIT 1');
        $stmt->execute([$residentId, $residenceId]);
        $resident = $stmt->fetch();

        if (!$resident) {
            $db->rollBack();
            return 'not_found';
        }

        if ($decision === 'approve') {
            $clash = $db->prepare(
                'SELECT 1 FROM users
                 WHERE residence_id = ? AND role = "resident" AND approval_status = "approved"
                   AND room = ? AND id <> ? LIMIT 1'
            );
            $clash->execute([$residenceId, $resident['room'], $residentId]);
            if ($clash->fetchColumn()) {
                $db->rollBack();
                return 'room_taken';
            }

            $count = $db->prepare(
                'SELECT COUNT(*) FROM users
                 WHERE residence_id = ? AND role = "resident" AND approval_status = "approved" AND id <> ?'
            );
            $count->execute([$residenceId, $residentId]);
            if ($totalRooms > 0 && (int) $count->fetchColumn() >= $totalRooms) {
                $db->rollBack();
                return 'residence_full';
            }
        }

        $status = $decision === 'approve' ? 'approved' : 'rejected';
        $db->prepare('UPDATE users SET approval_status = ? WHERE id = ? AND residence_id = ? AND role = "resident"')
           ->execute([$status, $residentId, $residenceId]);

        $db->commit();

        addNotification(
            $residentId,
            'account',
            $status === 'approved' ? 'Your account was approved' : 'Your request was not approved',
            $status === 'approved' ? 'You can now report problems.' : 'Please contact your landlord.',
            'residents/issues.php'
        );

        return $status;
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $e;
    }
}


// ---- Registration ----

// Sign up a resident
function registerUser(array $data): array
{
    $name     = trim((string) ($data['fullname'] ?? ''));
    $email    = strtolower(trim((string) ($data['email'] ?? '')));
    $password = (string) ($data['password'] ?? '');
    $role     = (string) ($data['role'] ?? '');
    $room     = trim((string) ($data['room'] ?? ''));
    $resId    = (int) ($data['residence'] ?? 0);

    if ($name === '' || $email === '' || $password === '') {
        return ['success' => false, 'error' => 'empty'];
    }
    if (mb_strlen($name) > 100) {
        return ['success' => false, 'error' => 'name'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'email'];
    }
    if (strlen($password) < 8) {
        return ['success' => false, 'error' => 'password'];
    }
    if (!in_array($role, ['resident', 'landlord'], true)) {
        return ['success' => false, 'error' => 'role'];
    }

    $db = getDB();

    $check = $db->prepare('SELECT id FROM residences WHERE id = ?');
    $check->execute([$resId]);
    if (!$check->fetch()) {
        return ['success' => false, 'error' => 'residence'];
    }

    if ($role === 'resident') {
        $room = strtoupper((string) preg_replace('/\s+/', '', $room));
        if ($room === '' || strlen($room) > 10) {
            return ['success' => false, 'error' => 'room'];
        }
        if (residenceIsFull($resId)) {
            return ['success' => false, 'error' => 'residence_full'];
        }
        if (roomIsTaken($resId, $room)) {
            return ['success' => false, 'error' => 'room_taken'];
        }
    } else {
        $room = null;
    }

    $exists = $db->prepare('SELECT id FROM users WHERE email = ?');
    $exists->execute([$email]);
    if ($exists->fetch()) {
        return ['success' => false, 'error' => 'exists'];
    }

    $columns = ['full_name', 'email', 'password_hash', 'role', 'residence_id', 'room'];
    $values  = [$name, $email, password_hash($password, PASSWORD_DEFAULT), $role, $resId, $room];

    if (REQUIRE_RESIDENT_APPROVAL && $role === 'resident') {
        $columns[] = 'approval_status';
        $values[]  = 'pending';
    }

    try {
        $insert = $db->prepare(
            'INSERT INTO users (' . implode(', ', $columns) . ')
             VALUES (' . implode(', ', array_fill(0, count($columns), '?')) . ')'
        );
        $insert->execute($values);

        if ($role === 'resident' && REQUIRE_RESIDENT_APPROVAL) {
            notifyResidenceLandlords(
                $resId,
                'resident_new',
                'New resident request: ' . $name,
                'Room ' . $room . ' is waiting for your approval.',
                'landlord/residents.php?tab=pending'
            );
        }
    } catch (PDOException $e) {
        error_log('Register failed: ' . $e->getMessage());
        if ($e->getCode() === '23000') {
            $code = str_contains($e->getMessage(), 'uq_residence_room') ? 'room_taken' : 'exists';
            return ['success' => false, 'error' => $code];
        }
        return ['success' => false, 'error' => 'server'];
    }

    return ['success' => true];
}

// Sign up a landlord and create their residence
function registerLandlord(array $d): array
{
    $name     = trim((string) ($d['fullname'] ?? ''));
    $email    = strtolower(trim((string) ($d['email'] ?? '')));
    $phone    = trim((string) ($d['phone'] ?? ''));
    $password = (string) ($d['password'] ?? '');
    $property = trim((string) ($d['property_name'] ?? ''));
    $address  = trim((string) ($d['address'] ?? ''));
    $city     = trim((string) ($d['city'] ?? ''));
    $rooms    = (int) ($d['total_rooms'] ?? 0);
    $terms    = !empty($d['terms']);

    $fail = fn (string $code): array => ['success' => false, 'error' => $code];

    if ($name === '' || $email === '' || $phone === '' || $password === ''
        || $property === '' || $address === '' || $city === '') {
        return $fail('empty');
    }
    if (mb_strlen($name) > 100) {
        return $fail('name');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $fail('email');
    }
    $digits = preg_replace('/\D/', '', $phone);
    if (!preg_match('/^[0-9+\s()-]{9,20}$/', $phone) || strlen($digits) < 9 || strlen($digits) > 15) {
        return $fail('phone');
    }
    if (strlen($password) < 8) {
        return $fail('password');
    }
    if (mb_strlen($property) > 100) {
        return $fail('property');
    }
    if (mb_strlen($address) > 255) {
        return $fail('address');
    }
    if (mb_strlen($city) > 100) {
        return $fail('city');
    }
    if ($rooms < 1 || $rooms > 2000) {
        return $fail('rooms');
    }
    if (!$terms) {
        return $fail('terms');
    }

    $db = getDB();

    $exists = $db->prepare('SELECT id FROM users WHERE email = ?');
    $exists->execute([$email]);
    if ($exists->fetch()) {
        return $fail('exists');
    }

    try {
        $db->beginTransaction();

        $db->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, role)
             VALUES (?, ?, ?, ?, "landlord")'
        )->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
        $userId = (int) $db->lastInsertId();

        $db->prepare(
            'INSERT INTO residences (name, address, city, total_rooms, owner_id)
             VALUES (?, ?, ?, ?, ?)'
        )->execute([$property, $address, $city, $rooms, $userId]);
        $residenceId = (int) $db->lastInsertId();

        $db->prepare('UPDATE users SET residence_id = ? WHERE id = ?')
           ->execute([$residenceId, $userId]);

        $db->commit();
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Landlord register failed: ' . $e->getMessage());
        return $fail($e->getCode() === '23000' ? 'exists' : 'server');
    }

    return ['success' => true];
}

// ---- Issues ----

const ISSUE_PHOTO_DIR = __DIR__ . '/../uploads/issues/';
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

// Old way: assign by typed name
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


// ---- Landlord Issue Search / Filters ----

// Build the WHERE clause for issue filters
function issueFilterSql(int $residenceId, array $f, array &$params): string
{
    $where  = 'i.residence_id = :rid';
    $params = ['rid' => $residenceId];

    $q = trim((string) ($f['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $where .= ' AND (i.title LIKE :q1 OR i.description LIKE :q2 OR i.room LIKE :q3
                         OR i.category LIKE :q4 OR u.full_name LIKE :q5)';
        $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'q5' => $like];
    }

    $status = (string) ($f['status'] ?? '');
    if (in_array($status, ['open', 'assigned', 'in_progress', 'resolved'], true)) {
        $where .= ' AND i.status = :status';
        $params['status'] = $status;
    }

    $priority = (string) ($f['priority'] ?? '');
    if (in_array($priority, issueUrgencies(), true)) {
        $where .= ' AND i.urgency = :urgency';
        $params['urgency'] = $priority;
    }

    $assigned = trim((string) ($f['assigned'] ?? ''));
    if ($assigned === 'unassigned') {
        $where .= ' AND i.assigned_user_id IS NULL AND (i.assigned_to IS NULL OR i.assigned_to = "")';
    } elseif ($assigned !== '') {
        $where .= ' AND (c.full_name = :assigned1 OR (i.assigned_user_id IS NULL AND i.assigned_to = :assigned2))';
        $params['assigned1'] = $assigned;
        $params['assigned2'] = $assigned;
    }

    return $where;
}

// Search and filter issues
function searchResidenceIssues(int $residenceId, array $filters = [], int $limit = 200): array
{
    $params = [];
    $where  = issueFilterSql($residenceId, $filters, $params);

    $stmt = getDB()->prepare(
        'SELECT i.id, i.title, i.category, i.room, i.urgency, i.status,
                COALESCE(c.full_name, i.assigned_to) AS assigned_to,
                i.created_at, i.resolved_at, u.full_name
         FROM issues i
         JOIN users u ON u.id = i.user_id
         LEFT JOIN users c ON c.id = i.assigned_user_id
         WHERE ' . $where . '
         ORDER BY i.status = "resolved", i.urgency = "urgent" DESC, i.created_at DESC
         LIMIT ' . (int) $limit
    );
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Count issues for the same filters
function countResidenceIssues(int $residenceId, array $filters = []): int
{
    $params = [];
    $where  = issueFilterSql($residenceId, $filters, $params);

    $stmt = getDB()->prepare(
        'SELECT COUNT(*) FROM issues i
         JOIN users u ON u.id = i.user_id
         LEFT JOIN users c ON c.id = i.assigned_user_id
         WHERE ' . $where
    );
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

// Names for the "Assigned to" filter
function getResidenceAssignees(int $residenceId): array
{
    $stmt = getDB()->prepare(
        'SELECT DISTINCT COALESCE(c.full_name, i.assigned_to) AS assignee
         FROM issues i
         LEFT JOIN users c ON c.id = i.assigned_user_id
         WHERE i.residence_id = ?
           AND (i.assigned_user_id IS NOT NULL OR (i.assigned_to IS NOT NULL AND i.assigned_to <> ""))
         ORDER BY assignee'
    );
    $stmt->execute([$residenceId]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// ---- Confirm The Fix ----

// One of the resident's own issues
function getUserIssue(int $issueId, int $userId): ?array
{
    $stmt = getDB()->prepare(
        'SELECT i.*, c.full_name AS caretaker_name
         FROM issues i
         LEFT JOIN users c ON c.id = i.assigned_user_id
         WHERE i.id = ? AND i.user_id = ? LIMIT 1'
    );
    $stmt->execute([$issueId, $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    if (!empty($row['caretaker_name'])) {
        $row['assigned_to'] = $row['caretaker_name'];
    }
    return $row;
}

// Resident confirms the fix
function confirmIssueFixed(int $issueId, int $userId): bool
{
    $issue = getUserIssue($issueId, $userId);
    if (!$issue || $issue['status'] !== 'resolved' || !empty($issue['confirmed_at'])) {
        return false;
    }

    getDB()->prepare('UPDATE issues SET confirmed_at = NOW() WHERE id = ? AND user_id = ?')
           ->execute([$issueId, $userId]);

    logIssueEvent($issueId, $userId, 'confirmed', 'resolved', null);
    notifyResidenceLandlords(
        (int) $issue['residence_id'],
        'issue_confirmed',
        'Fix confirmed: ' . $issue['title'],
        'Room ' . $issue['room'] . ' confirmed the problem is sorted.',
        'landlord/issue.php?id=' . $issueId,
        $issueId
    );
    return true;
}

// Resident says it is still broken
function reopenIssue(int $issueId, int $userId, string $note = ''): bool
{
    $issue = getUserIssue($issueId, $userId);
    if (!$issue || $issue['status'] !== 'resolved' || !empty($issue['confirmed_at'])) {
        return false;
    }

    $note = mb_substr(trim($note), 0, 500);

    getDB()->prepare(
        'UPDATE issues SET status = "open", resolved_at = NULL, confirmed_at = NULL WHERE id = ? AND user_id = ?'
    )->execute([$issueId, $userId]);

    logIssueEvent($issueId, $userId, 'reopened', 'open', $note);
    notifyResidenceLandlords(
        (int) $issue['residence_id'],
        'issue_reopened',
        'Reopened: ' . $issue['title'],
        'Room ' . $issue['room'] . ' says it is not fixed' . ($note !== '' ? ': ' . $note : '.'),
        'landlord/issue.php?id=' . $issueId,
        $issueId
    );
    return true;
}

// ---- Caretakers ----

// Name of a residence
function getResidenceName(int $residenceId): string
{
    $stmt = getDB()->prepare('SELECT name FROM residences WHERE id = ?');
    $stmt->execute([$residenceId]);
    return (string) ($stmt->fetchColumn() ?: '');
}

// Random temporary password
function generateTempPassword(int $length = 10): string
{
    $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
    $max      = strlen($alphabet) - 1;
    $out      = '';
    for ($i = 0; $i < $length; $i++) {
        $out .= $alphabet[random_int(0, $max)];
    }
    return $out;
}

// Caretakers with their open job counts
function getCaretakers(int $residenceId, bool $activeOnly = false): array
{
    $stmt = getDB()->prepare(
        'SELECT u.id, u.full_name AS name, u.email, u.phone, u.is_active, u.created_at,
                COUNT(i.id) AS open_jobs
         FROM users u
         LEFT JOIN issues i ON i.assigned_user_id = u.id AND i.status <> "resolved"
         WHERE u.residence_id = ? AND u.role = "caretaker"' . ($activeOnly ? ' AND u.is_active = 1' : '') . '
         GROUP BY u.id, u.full_name, u.email, u.phone, u.is_active, u.created_at
         ORDER BY u.is_active DESC, u.full_name'
    );
    $stmt->execute([$residenceId]);

    return array_map(fn ($r) => [
        'id'        => (int) $r['id'],
        'name'      => $r['name'],
        'email'     => $r['email'],
        'phone'     => (string) ($r['phone'] ?? ''),
        'active'    => (bool) $r['is_active'],
        'open_jobs' => (int) $r['open_jobs'],
        'created'   => date('j M Y', strtotime($r['created_at'])),
    ], $stmt->fetchAll());
}

// Create a caretaker login
function createCaretaker(int $residenceId, array $d): array
{
    $name  = trim((string) ($d['name'] ?? ''));
    $email = strtolower(trim((string) ($d['email'] ?? '')));
    $phone = trim((string) ($d['phone'] ?? ''));

    $fail = fn (string $code): array => ['success' => false, 'error' => $code];

    if ($name === '' || $email === '') {
        return $fail('empty');
    }
    if (mb_strlen($name) > 100) {
        return $fail('name');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $fail('email');
    }
    if ($phone !== '') {
        $digits = preg_replace('/\D/', '', $phone);
        if (!preg_match('/^[0-9+\s()-]{9,20}$/', $phone) || strlen($digits) < 9 || strlen($digits) > 15) {
            return $fail('phone');
        }
    }

    $db = getDB();
    $exists = $db->prepare('SELECT id FROM users WHERE email = ?');
    $exists->execute([$email]);
    if ($exists->fetch()) {
        return $fail('exists');
    }

    $temp = generateTempPassword();

    try {
        $db->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, role, residence_id, must_change_password)
             VALUES (?, ?, ?, ?, "caretaker", ?, 1)'
        )->execute([$name, $email, $phone !== '' ? $phone : null, password_hash($temp, PASSWORD_DEFAULT), $residenceId]);
    } catch (PDOException $e) {
        error_log('Create caretaker failed: ' . $e->getMessage());
        return $fail($e->getCode() === '23000' ? 'exists' : 'server');
    }

    return ['success' => true, 'name' => $name, 'email' => $email, 'password' => $temp];
}

// New temporary password for a caretaker
function resetCaretakerPassword(int $caretakerId, int $residenceId): ?string
{
    $temp = generateTempPassword();
    $stmt = getDB()->prepare(
        'UPDATE users SET password_hash = ?, must_change_password = 1
         WHERE id = ? AND residence_id = ? AND role = "caretaker"'
    );
    $stmt->execute([password_hash($temp, PASSWORD_DEFAULT), $caretakerId, $residenceId]);
    return $stmt->rowCount() > 0 ? $temp : null;
}

// Switch a caretaker on or off
function setCaretakerActive(int $caretakerId, int $residenceId, bool $active): bool
{
    $stmt = getDB()->prepare(
        'UPDATE users SET is_active = ? WHERE id = ? AND residence_id = ? AND role = "caretaker"'
    );
    $stmt->execute([$active ? 1 : 0, $caretakerId, $residenceId]);
    return $stmt->rowCount() > 0;
}

// Assign an issue to a caretaker (0 = unassign)
function assignIssueToCaretaker(int $issueId, int $residenceId, int $caretakerId, ?int $byUserId = null): bool
{
    $db = getDB();

    $find = $db->prepare('SELECT user_id, title, assigned_user_id, assigned_to FROM issues WHERE id = ? AND residence_id = ? LIMIT 1');
    $find->execute([$issueId, $residenceId]);
    $issue = $find->fetch();
    if (!$issue) {
        return false;
    }

    $typedName = trim((string) ($issue['assigned_to'] ?? ''));
    if ((int) ($issue['assigned_user_id'] ?? 0) === $caretakerId && ($caretakerId > 0 || $typedName === '')) {
        return true;
    }

    $caretaker = null;
    if ($caretakerId > 0) {
        $check = $db->prepare(
            'SELECT id, full_name FROM users WHERE id = ? AND residence_id = ? AND role = "caretaker" AND is_active = 1'
        );
        $check->execute([$caretakerId, $residenceId]);
        $caretaker = $check->fetch();
        if (!$caretaker) {
            return false;
        }
    }

    $stmt = $db->prepare(
        'UPDATE issues
         SET assigned_user_id = :cid,
             assigned_to = NULL,
             status = CASE
                 WHEN :set1 = 1 AND status = "open"     THEN "assigned"
                 WHEN :set2 = 0 AND status = "assigned" THEN "open"
                 ELSE status END
         WHERE id = :id AND residence_id = :rid'
    );
    $stmt->execute([
        'cid'  => $caretakerId > 0 ? $caretakerId : null,
        'set1' => $caretakerId > 0 ? 1 : 0,
        'set2' => $caretakerId > 0 ? 1 : 0,
        'id'   => $issueId,
        'rid'  => $residenceId,
    ]);

    if ($caretaker) {
        logIssueEvent($issueId, $byUserId, 'assigned', null, $caretaker['full_name']);
        addNotification(
            (int) $issue['user_id'],
            'issue_update',
            'Your issue was assigned',
            $issue['title'] . ' is now with ' . $caretaker['full_name'] . '.',
            'residents/view-issue.php?id=' . $issueId,
            $issueId
        );
        addNotification(
            (int) $caretaker['id'],
            'issue_update',
            'New job: ' . $issue['title'],
            'Open your jobs to see the details.',
            'caretaker/issues.php',
            $issueId
        );
    } else {
        logIssueEvent($issueId, $byUserId, 'assigned', null, null);
    }

    return true;
}

// A caretaker's jobs
function getCaretakerIssues(int $caretakerId): array
{
    $stmt = getDB()->prepare(
        'SELECT i.id, i.title, i.description, i.category, i.room, i.location, i.urgency, i.status,
                i.staff_note, i.photo_path, i.created_at, u.full_name AS resident_name
         FROM issues i
         JOIN users u ON u.id = i.user_id
         WHERE i.assigned_user_id = ?
         ORDER BY i.status = "resolved", i.urgency = "urgent" DESC, i.created_at DESC'
    );
    $stmt->execute([$caretakerId]);
    return $stmt->fetchAll();
}

// Caretaker updates the status of a job
function updateCaretakerIssue(int $issueId, int $caretakerId, string $status, string $note): bool
{
    if (!in_array($status, ['assigned', 'in_progress', 'resolved'], true)) {
        return false;
    }

    $find = getDB()->prepare('SELECT residence_id, title, room FROM issues WHERE id = ? AND assigned_user_id = ? LIMIT 1');
    $find->execute([$issueId, $caretakerId]);
    $issue = $find->fetch();
    if (!$issue) {
        return false;
    }

    $note = mb_substr(trim($note), 0, 255);

    if (!updateIssueStatus($issueId, (int) $issue['residence_id'], $status, $note, $caretakerId)) {
        return false;
    }

    notifyResidenceLandlords(
        (int) $issue['residence_id'],
        'issue_update',
        ($status === 'resolved' ? 'Resolved by caretaker: ' : 'Caretaker update: ') . $issue['title'],
        'Room ' . $issue['room'] . ($note !== '' ? ': ' . $note : ''),
        'landlord/issue.php?id=' . $issueId,
        $issueId
    );
    return true;
}

// Save a contact form message
function saveContactMessage(string $name, string $email, string $subject, string $message): array
{
    $name    = trim($name);
    $email   = trim($email);
    $subject = trim($subject);
    $message = trim($message);

    if ($name === '' || $email === '' || $message === '') {
        return ['success' => false, 'message' => 'Please fill in all fields.'];
    }

    if (mb_strlen($name) > 100) {
        return ['success' => false, 'message' => 'Name must be 100 characters or fewer.'];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
        return ['success' => false, 'message' => 'Please enter a valid email address.'];
    }

    if (mb_strlen($subject) > 150) {
        return ['success' => false, 'message' => 'Subject must be 150 characters or fewer.'];
    }

    if (mb_strlen($message) < 10 || mb_strlen($message) > 1000) {
        return ['success' => false, 'message' => 'Message must be between 10 and 1000 characters.'];
    }

    try {
        getDB()->prepare('INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)')
               ->execute([$name, $email, $subject, $message]);
    } catch (PDOException $e) {
        error_log('Contact insert failed: ' . $e->getMessage());
        return ['success' => false, 'message' => 'Sorry, we couldn\'t send your message. Please try again.'];
    }

    return ['success' => true, 'message' => 'Message sent.'];
}