<?php
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin('../frontend/auth/login.php', ['resident']);
$page = '../frontend/residents/submit-issue.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: $page");
    exit;
}

function back(string $code): void
{
    global $page;
    $_SESSION['old'] = [
        'category'    => $_POST['category'] ?? '',
        'title'       => $_POST['title'] ?? '',
        'description' => $_POST['description'] ?? '',
        'urgency'     => $_POST['urgency'] ?? 'normal',
        'room'        => $_POST['room'] ?? '',
    ];
    header("Location: $page?error=$code");
    exit;
}

if (!verifyCsrf()) {
    back('csrf');
}

$category    = trim($_POST['category'] ?? '');
$title       = trim($_POST['title'] ?? '');
$description = trim($_POST['description'] ?? '');
$urgency     = $_POST['urgency'] ?? 'normal';
$room        = trim($_POST['room'] ?? '');

if ($category === '' || $title === '' || $description === '' || $room === '') {
    back('empty');
}
if (!in_array($category, issueCategories(), true)) {
    back('category');
}
if (!in_array($urgency, ['low', 'normal', 'urgent'], true)) {
    back('urgency');
}
if (mb_strlen($title) > 100 || strlen($room) > 10) {
    back('length');
}

$photoPath = null;

if (!empty($_FILES['photo']['name'])) {
    $file = $_FILES['photo'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        back('photo');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        back('photo_size');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null) {
        back('photo_type');
    }

    $dir = __DIR__ . '/../uploads/issues';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        back('photo');
    }

    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], "$dir/$name")) {
        back('photo');
    }
    $photoPath = "uploads/issues/$name";
}

try {
    createIssue([
        'user_id'      => $user['id'],
        'residence_id' => $user['residence_id'],
        'room'         => $room,
        'category'     => $category,
        'title'        => $title,
        'description'  => $description,
        'photo_path'   => $photoPath,
        'urgency'      => $urgency,
    ]);
} catch (PDOException $e) {
    error_log('Create issue failed: ' . $e->getMessage());
    back('server');
}

header('Location: ../frontend/residents/issues.php?submitted=1');
exit;