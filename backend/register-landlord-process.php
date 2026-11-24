<?php
require_once __DIR__ . '/../includes/functions.php';

$page = '../frontend/auth/register-landlord.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $page");
    exit;
}

function back(string $code): void
{
    global $page;
    $_SESSION['old'] = [
        'fullname'      => $_POST['fullname'] ?? '',
        'email'         => $_POST['email'] ?? '',
        'phone'         => $_POST['phone'] ?? '',
        'property_name' => $_POST['property_name'] ?? '',
        'address'       => $_POST['address'] ?? '',
        'city'          => $_POST['city'] ?? '',
        'total_rooms'   => $_POST['total_rooms'] ?? '',
    ];
    header("Location: $page?error=$code");
    exit;
}

if (isset($_POST['landlord_submit'])) {
    if (!verifyCsrf()) {
        back('csrf');
    }

    $result = registerLandlord($_POST);

    if (!$result['success']) {
        back($result['error']);
    }

    header('Location: ../frontend/auth/login.php?registered=landlord');
    exit;
}

header("Location: $page");
exit;