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