<?php
// frontend/residents/view-issue.php -- one of the resident's issues: details, history,
// and "Is it fixed?" (confirm or reopen). Handles its own buttons, no other file needed.

require_once __DIR__ . '/../../includes/functions.php';

$user = requireLogin('../auth/login.php', ['resident']);

$issueId = (int) ($_GET['id'] ?? $_POST['issue_id'] ?? 0);
$issue   = getUserIssue($issueId, (int) $user['id']);   // null if it is not this resident's issue

if (!$issue) {
    header('Location: issues.php');
    exit;
}

$error = null;

/* ---------- Confirm / reopen (POST, then redirect) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf()) {

        $error = 'Your session expired. Please try again.';

    } else {

        $action = (string) ($_POST['action'] ?? '');

        try {
            if ($action === 'confirm' && confirmIssueFixed($issueId, (int) $user['id'])) {
                header('Location: view-issue.php?id=' . $issueId . '&done=confirm');
                exit;
            }

            if ($action === 'reopen' && reopenIssue($issueId, (int) $user['id'], (string) ($_POST['note'] ?? ''))) {
                header('Location: view-issue.php?id=' . $issueId . '&done=reopen');
                exit;
            }

            $error = 'That could not be done. The issue may already be confirmed or reopened.';

        } catch (Throwable $e) {
            error_log('Confirm/reopen failed: ' . $e->getMessage());
            $error = 'Something went wrong.' . (APP_DEBUG ? ' ' . $e->getMessage() : ' Please try again.');
        }
    }
}

$history = getIssueHistory($issueId);
$unread  = countUnreadNotifications((int) $user['id']);

$statusLabels = [
    'open'        => 'Open',
    'assigned'    => 'Assigned',
    'in_progress' => 'In progress',
    'resolved'    => 'Resolved',
];

$needsConfirm = $issue['status'] === 'resolved' && empty($issue['confirmed_at']);

$doneMessages = [
    'confirm' => 'Thank you. Your landlord has been told the problem is fixed.',
    'reopen'  => 'Your landlord has been told it is not fixed yet.',
];
$done = $doneMessages[$_GET['done'] ?? ''] ?? null;

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title> ResiReport</title>
    <link rel="stylesheet" href="../../css/resident.css">
</head>

<body>

    <header class="app-header">

        <a href="issues.php" class="logo">
            <img src="../../images/logo.jpg" alt="ResiReport">
        </a>

        <a href="../../backend/logout.php" class="logout">
            Logout
        </a>

    </header>

    <main class="app-main">

        <a href="issues.php" class="back-link">&larr; My issues</a>

        <div class="vi-head">
            <h1><?= e($issue['title']) ?></h1>
            <span class="status status-<?= e($issue['status']) ?>">
                <?= e($statusLabels[$issue['status']] ?? 'Unknown') ?>
            </span>
        </div>

        <p class="app-sub">
            <?= e($issue['category']) ?> · Room <?= e((string) $issue['room']) ?> ·
            Reported <?= e(timeAgo($issue['created_at'])) ?>
        </p>

        <?php if ($done): ?>
            <p class="notice" role="status"><?= e($done) ?></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="form-error" role="alert"><?= e($error) ?></p>
        <?php endif; ?>

        <?php if ($needsConfirm): ?>

            <section class="vi-confirm">

                <h2>Is it fixed?</h2>
                <p>Your landlord marked this as resolved. Please tell us if the problem is really sorted.</p>

                <form method="post">
                    <?= csrfField() ?>
                    <input type="hidden" name="issue_id" value="<?= (int) $issue['id'] ?>">
                    <input type="hidden" name="action" value="confirm">
                    <button type="submit" class="btn-primary">Yes, it is fixed</button>
                </form>

                <details class="reopen">
                    <summary>No, it is still broken</summary>

                    <form method="post">
                        <?= csrfField() ?>
                        <input type="hidden" name="issue_id" value="<?= (int) $issue['id'] ?>">
                        <input type="hidden" name="action" value="reopen">

                        <label for="note" class="reopen-label">What is still wrong? (optional)</label>
                        <textarea id="note" name="note" rows="3" maxlength="500"
                            placeholder="e.g. The Wi-Fi still drops every evening"></textarea>

                        <button type="submit" class="btn-reopen">Reopen this problem</button>
                    </form>
                </details>

            </section>

        <?php elseif ($issue['status'] === 'resolved'): ?>

            <p class="notice">&#10003; You confirmed this was fixed <?= e(timeAgo($issue['confirmed_at'])) ?>.</p>

        <?php endif; ?>


        <!-- Details -->
        <section class="vi-card">

            <h2>What you reported</h2>

            <p><?= nl2br(e($issue['description'])) ?></p>

            <?php if (!empty($issue['photo_path'])): ?>
                <p><img src="../../<?= e($issue['photo_path']) ?>" alt="Photo of the problem" class="issue-photo"></p>
            <?php endif; ?>

            <dl class="vi-facts">
                <dt>Priority</dt>
                <dd><?= $issue['urgency'] === 'urgent' ? 'Urgent' : 'Normal' ?></dd>

                <dt>Assigned to</dt>
                <dd><?= !empty($issue['assigned_to']) ? e($issue['assigned_to']) : 'Not assigned yet' ?></dd>
            </dl>

            <?php if (!empty($issue['staff_note'])): ?>
                <p class="vi-note"><strong>Staff update:</strong> <?= e($issue['staff_note']) ?></p>
            <?php endif; ?>

        </section>


        <!-- History -->
        <section class="vi-card">

            <h2>History</h2>

            <ol class="timeline">
                <?php if (!$history): ?>
                    <li>
                        <strong>Reported</strong>
                        <small><?= e(timeAgo($issue['created_at'])) ?></small>
                    </li>
                <?php else: foreach ($history as $h): ?>
                    <li>
                        <strong><?= e(describeIssueEvent($h)) ?></strong>
                        <small>
                            <?= e(timeAgo($h['created_at'])) ?>
                            <?php if ($h['note'] && $h['kind'] !== 'assigned'): ?> · <?= e($h['note']) ?><?php endif; ?>
                        </small>
                    </li>
                <?php endforeach; endif; ?>
            </ol>

        </section>

    </main>

    <nav class="bottom-nav" aria-label="Main">

        <a href="issues.php" class="active" aria-current="page">My issues</a>

        <a href="submit-issue.php">Report</a>

        <a href="alerts.php">
            Alerts<?php if (!empty($unread)): ?> <span class="nav-badge"><?= (int) $unread ?></span><?php endif; ?>
        </a>

    </nav>

</body>

</html>