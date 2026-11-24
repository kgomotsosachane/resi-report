<?php
require_once __DIR__ . '/../includes/functions.php';

$user = requireLogin('../frontend/auth/login.php', ['resident']);

$issueId = (int) ($_POST['issue_id'] ?? 0);
$action  = (string) ($_POST['action'] ?? '');
$result  = 'failed';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCsrf()) {
    try {
        if ($action === 'confirm' && confirmIssueFixed($issueId, (int) $user['id'])) {
            $result = 'confirm';
        } elseif ($action === 'reopen' && reopenIssue($issueId, (int) $user['id'], (string) ($_POST['note'] ?? ''))) {
            $result = 'reopen';
        }
    } catch (Throwable $e) {
        error_log('confirm-issue failed: ' . $e->getMessage());
    }
}

header('Location: ../frontend/residents/view-issue.php?id=' . $issueId . '&done=' . $result);
exit;