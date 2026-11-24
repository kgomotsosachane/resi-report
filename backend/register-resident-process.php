<?php
require_once __DIR__ . '/../includes/functions.php';

$page = '../frontend/auth/register-resident.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $page");
    exit;
}

function back(string $code): void
{
    global $page;
    $_SESSION['old'] = [
        'fullname'  => $_POST['fullname'] ?? '',
        'email'     => $_POST['email'] ?? '',
        'residence' => $_POST['residence'] ?? '',
        'room'      => $_POST['room'] ?? '',
    ];
    header("Location: $page?error=$code");
    exit;
}

if (isset($_POST['register_submit'])) {
    if (!verifyCsrf()) {
        back('csrf');
    }

    $_POST['role'] = 'resident';
    $result = registerUser($_POST);

    if (!$result['success']) {
        back($result['error']);
    }

    header('Location: ../frontend/auth/login.php?registered=1');
    exit;
}

header("Location: $page");
exit;