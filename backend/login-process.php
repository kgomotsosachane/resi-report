<?php
require_once __DIR__ . '/../includes/functions.php';

$page = '../frontend/auth/login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $page");
    exit;
}

$as = (string) ($_POST['role'] ?? '');
if (!in_array($as, ['resident', 'landlord', 'caretaker'], true)) {
    $as = 'resident';
}

function back(string $code, string $as): void
{
    global $page;
    header("Location: $page?error=$code&role=$as");
    exit;
}

if (isset($_POST['login_submit'])) {
    if (!verifyCsrf()) {
        back('csrf', $as);
    }

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        back('empty', $as);
    }

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $result = loginUser($email, $password, $as);

        if ($result['success']) {
            if (!empty($_SESSION['user']['must_change'])) {
                header('Location: ../frontend/auth/change-password.php');
                exit;
            }

            header('Location: ' . roleHome($result['role'], '../frontend/'));
            exit;
        }
    }

    back('invalid', $as);
}

header("Location: $page");
exit;
