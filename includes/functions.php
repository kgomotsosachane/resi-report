<?php
declare(strict_types=1);

// Timezone for dates and timeAgo()
const APP_TIMEZONE = 'Africa/Johannesburg';

// Show technical errors on screen 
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

// ---- Helper files ----

require_once __DIR__ . '/helper-functions/helper.php';
require_once __DIR__ . '/helper-functions/security.php';
require_once __DIR__ . '/helper-functions/auth.php';
require_once __DIR__ . '/helper-functions/issue-history.php';
require_once __DIR__ . '/helper-functions/notification.php';
require_once __DIR__ . '/helper-functions/residence.php';
require_once __DIR__ . '/helper-functions/resident.php';
require_once __DIR__ . '/helper-functions/registration.php';
require_once __DIR__ . '/helper-functions/issue.php';
require_once __DIR__ . '/helper-functions/issue-search.php';
require_once __DIR__ . '/helper-functions/issue-confirmation.php';
require_once __DIR__ . '/helper-functions/contact.php';
require_once __DIR__ . '/helper-functions/caretakers.php';
require_once __DIR__ . '/helper-functions/password-reset.php';