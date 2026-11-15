<?php

require_once __DIR__ . '/../../includes/functions.php';

$user = requireLogin('../auth/login.php', ['resident']);

$firstName = explode(' ', trim($user['name']))[0];
$room = $user['room'] ?? 'Not assigned';

try {
    $issues = getUserIssues((int) $user['id']);
} catch (Throwable $e) {
    error_log('Failed to retrieve resident issues: ' . $e->getMessage());
    $issues = [];
    $databaseError = true;
}

$approval = getResidentApproval((int) $user['id']);
$unread   = countUnreadNotifications((int) $user['id']);

$statusLabels = [
    'open'        => 'Open',
    'assigned'    => 'Assigned',
    'in_progress' => 'In progress',
    'resolved'    => 'Resolved',
];

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>My issues</title>
    <link rel="stylesheet" href="../../css/resident.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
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

        <h1>Hi <?= e($firstName) ?></h1>

        <p class="app-sub">
            Room <?= e((string) $room) ?> · Your reported problems
        </p>

        <?php if ($approval === 'approved'): ?>

            <a href="submit-issue.php" class="btn-primary report-cta">
                <span aria-hidden="true">+</span>
                Report a problem
            </a>

        <?php elseif ($approval === 'rejected'): ?>

            <p class="form-error" role="alert">
                Your request to join this residence was not approved.
                Please contact to your landlord.
            </p>

        <?php else: ?>

            <p class="notice notice-warn" role="status">
                Waiting for approval. Your landlord needs to approve your
                account before you can report problems.
            </p>

        <?php endif; ?>

        <?php if (isset($_GET['sent'])): ?>
            <p class="notice" role="status">
                Your report was sent to your landlord.
            </p>
        <?php endif; ?>

        <section class="issues-section">

            <h2>My reported issues</h2>

            <?php if (!empty($databaseError)): ?>

                <div class="empty-state">
                    <p>
                        We couldn't retrieve your reports right now.
                        Please try again later.
                    </p>
                </div>

            <?php elseif (empty($issues)): ?>

                <div class="empty-state">

                    <p>
                        You haven't reported anything yet.
                        When something breaks, tap Report a problem.
                    </p>

                </div>

            <?php else: ?>

                <ul class="issue-list">

                    <?php foreach ($issues as $issue): ?>

                        <?php
                        $status = $issue['status'];
                        $statusLabel = $statusLabels[$status] ?? 'Unknown';
                        ?>

                        <li class="issue-card">

                            <div class="issue-top">

                                <h3 class="issue-title">
                                    <a href="view-issue.php?id=<?= (int) $issue['id'] ?>"><?= e($issue['title']) ?></a>
                                </h3>

                                <span class="status status-<?= e($status) ?>">
                                    <?= e($statusLabel) ?>
                                </span>

                            </div>

                            <p class="issue-meta">

                                <?= e($issue['category']) ?>

                                <?php if (($issue['urgency'] ?? '') === 'urgent'): ?>
                                    · <strong>Urgent</strong>
                                <?php endif; ?>

                                ·

                                <?php if (
                                    $status === 'resolved' &&
                                    !empty($issue['resolved_at'])
                                ): ?>

                                    Resolved <?= e(timeAgo($issue['resolved_at'])) ?>

                                <?php else: ?>

                                    <?= e(timeAgo($issue['created_at'])) ?>

                                <?php endif; ?>

                            </p>


                            <?php if (!empty($issue['assigned_to'])): ?>

                                <p class="issue-meta">
                                    Assigned to <?= e($issue['assigned_to']) ?>
                                </p>

                            <?php endif; ?>


                            <?php if (!empty($issue['staff_note'])): ?>

                                <p class="issue-note">
                                    <strong>Staff update:</strong>
                                    <?= e($issue['staff_note']) ?>
                                </p>

                            <?php endif; ?>


                            <?php if ($status === 'resolved' && empty($issue['confirmed_at'])): ?>

                                <a href="view-issue.php?id=<?= (int) $issue['id'] ?>" class="confirm-prompt">
                                    <span>
                                        <strong>Is it really fixed?</strong>
                                        Confirm it, or reopen it if the problem is still there.
                                    </span>
                                    <span class="confirm-prompt-btn">Review</span>
                                </a>

                            <?php elseif ($status === 'resolved' && !empty($issue['confirmed_at'])): ?>

                                <p class="issue-meta">&#10003; You confirmed this was fixed</p>

                            <?php endif; ?>

                        </li>

                    <?php endforeach; ?>

                </ul>

            <?php endif; ?>

        </section>

    </main>

    <!-- Bottom navigation -->
    <nav class="bottom-nav" aria-label="Main">

        <a href="issues.php" class="active" aria-current="page">
            My issues
        </a>

        <a href="submit-issue.php">
            Report
        </a>

        <a href="reports.php">
            Alerts<?php if (!empty($unread)): ?> <span class="nav-badge"><?= (int) $unread ?></span><?php endif; ?>
        </a>

    </nav>

</body>

</html>