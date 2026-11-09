
<?php

require_once __DIR__ . '/../includes/functions.php';

$page = '../frontend/auth/register.php';

function back(string $code): void
{
    global $page;

    $_SESSION['old'] = [
        'fullname' => $_POST['fullname'] ?? '',
        'email' => $_POST['email'] ?? '',
        'role' => $_POST['role'] ?? 'resident',
        'residence' => $_POST['residence'] ?? '',
        'room' => $_POST['room'] ?? ''
    ];

    header("Location: $page?error=$code");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $page");
    exit;
}

if (!isset($_POST['register_submit'])) {
    header("Location: $page");
    exit;
}

if (!verifyCsrf()) {
    back('csrf');
}

try {

    $result = registerUser($_POST);

    if (!$result['success']) {
        back($result['error']);
    }

    unset($_SESSION['old']);

    header('Location: ../frontend/auth/login.php?registered=1');
    exit;

} catch (Throwable $e) {

    error_log($e->getMessage());

    back('server');
}
