<?php
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin('../frontend/auth/login.php', ['caretaker']);
$page = '../frontend/caretaker/issues.php';

function back(string $page, string $code): void
{
    header('Location: ' . $page . '?done=' . urlencode($code));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf()) {
    back($page, 'invalid');
}

$issueId = (int) ($_POST['id'] ?? 0);
$status  = (string) ($_POST['status'] ?? '');
$note    = (string) ($_POST['note'] ?? '');

if ($issueId <= 0) {
    back($page, 'invalid');
}

try {
    $ok = updateCaretakerIssue($issueId, (int) $user['id'], $status, $note);
    back($page, $ok ? 'updated' : 'invalid');
} catch (Throwable $e) {
    error_log('caretaker-job-update: ' . $e->getMessage());
    back($page, 'server');
}

?>