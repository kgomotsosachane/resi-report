<?php
require_once __DIR__ . '/../includes/functions.php';

$page = '../frontend/auth/login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $page");
    exit;
}

$as = ($_POST['role'] ?? '') === 'landlord' ? 'landlord' : 'resident';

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
            $dest = $result['role'] === 'resident'
                ? '../frontend/residents/issues.php'
                : '../frontend/landlord/dashboard.php';

            header("Location: $dest");
            exit;
        }

        back($result['error'] ?? 'invalid', $as);
    }

    back('invalid', $as);
}

header("Location: $page");
exit;