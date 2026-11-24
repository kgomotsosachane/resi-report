<?php

require_once __DIR__ . '/../includes/functions.php';

$page = '../frontend/pages/contact.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $page");
    exit;
}

$result = saveContactMessage(
    $_POST['name'] ?? '',
    $_POST['email'] ?? '',
    $_POST['subject'] ?? '',
    $_POST['message'] ?? ''
);

if (!$result['success']) {
    header("Location: $page?error=" . urlencode($result['message']) . "#contact-form");
    exit;
}

header("Location: $page?success=sent#contact-form");
exit;