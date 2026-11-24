<?php
require_once __DIR__ . '/../includes/functions.php';

$page = '../frontend/auth/forgot-password.php';
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $page");
    exit;
}

if (!verifyCsrf()) {
    header("Location: $page?error=csrf");
    exit;
}

$email = strtolower(trim((string) ($_POST['email'] ?? '')));

if ($email === '') {
    header("Location: $page?error=empty");
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: $page?error=email");
    exit;
}

try {
    $reset = createPasswordReset($email);

    // No active account with this email
    if ($reset === null) {
        header("Location: $page?error=not_found");
        exit;
    }

    if (!sendPasswordResetEmail($reset)) {
        header("Location: $page?error=mail");
        exit;
    }
    
} catch (Throwable $e) {
    error_log('Forgot password failed: ' . $e->getMessage());
    header("Location: $page?error=server");
    exit;
}

header("Location: $page?sent=1");
exit;
