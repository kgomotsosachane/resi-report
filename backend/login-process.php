
<?php

require_once __DIR__ . '/../includes/functions.php';

$page = '../frontend/auth/login.php';

function back(string $code): void
{
    global $page;

    header("Location: $page?error=$code");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $page");
    exit;
}

if (!isset($_POST['login_submit'])) {
    back('invalid');
}

if (!verifyCsrf()) {
    back('csrf');
}

$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    back('empty');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    back('invalid');
}

try {

    $result = loginUser($email, $password);

    if (!$result['success']) {
        back('invalid');
    }

    switch ($result['role']) {

        case 'resident':
            header('Location: ../frontend/residents/issues.php');
            exit;

        case 'student_rep':
            header('Location: ../frontend/representatives/dashboard.php');
            exit;

        case 'admin':
            header('Location: ../frontend/admin/dashboard.php');
            exit;

        default:
            logoutUser();
            header('Location: ../frontend/auth/login.php?error=invalid');
            exit;
    }
    
} catch (Throwable $e) {

    error_log($e->getMessage());

    back('invalid');
}
