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