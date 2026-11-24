<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';

$page = '../frontend/auth/change-password.php';
$user = currentUser();

if ($user === null) {
    header('Location: ../frontend/auth/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $page");
    exit;
}

function back(string $page, string $code): void
{
    header("Location: $page?error=$code");
    exit;
}

if (!verifyCsrf()) {
    back($page, 'csrf');
}

$password = (string) ($_POST['password'] ?? '');
$confirm  = (string) ($_POST['confirm_password'] ?? '');

if (strlen($password) < 8) {
    back($page, 'short');
}

if ($password !== $confirm) {
    back($page, 'mismatch');
}

try {
    // The new password must differ from the current (temporary) one
    $stmt = getDB()->prepare('SELECT password_hash FROM users WHERE id = ?');
    $stmt->execute([(int) $user['id']]);
    if (password_verify($password, (string) $stmt->fetchColumn())) {
        back($page, 'same');
    }

    changePassword((int) $user['id'], $password);
        sendEmail(
        $user['email'],
        'Your ResiReport password was changed',
        "Hi {$user['name']},\n\nYour password was just changed. If this was not you, please contact your landlord straight away."
    );
} catch (Throwable $e) {
    error_log('change-password: ' . $e->getMessage());
    back($page, 'server');
}

// Tell them the password changed (the change still works if this fails)
sendEmail(
    $user['email'],
    'Your ResiReport password was changed',
    "Hi {$user['name']},\n\n"
    . "Your password was just changed.\n\n"
    . 'Please login with new password.'
);

// Log them out so they sign in with the new password
$group = loginGroup($user['role']);
unset($_SESSION['user']);
session_regenerate_id(true);

header("Location: ../frontend/auth/login.php?reset=1&role=$group");
exit;