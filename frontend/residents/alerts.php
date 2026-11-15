<?php

require_once __DIR__ . '/../../includes/functions.php';

$user = requireLogin('../auth/login.php', ['resident']);

$alerts = getNotifications((int) $user['id'], 40);
markNotificationsRead((int) $user['id']);
$unread = 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1, viewport-fit=cover">

    <title>Alerts</title>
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

        <h1>Alerts</h1>

        <p class="app-sub">Updates about your problems and your account</p>

        <?php if (!$alerts): ?>

            <div class="empty-state">
                <p>No alerts yet. When your landlord updates a problem, you will see it here.</p>
            </div>

        <?php else: ?>

            <ul class="alert-list">
                <?php foreach ($alerts as $a): ?>
                    <li class="alert-item <?= $a['is_read'] ? '' : 'unread' ?>">
                        <?php if ($a['link']): ?>
                            <a href="../<?= e($a['link']) ?>">
                            <?php endif; ?>
                            <strong><?= e($a['title']) ?></strong>
                            <?php if ($a['body']): ?><span><?= e($a['body']) ?></span><?php endif; ?>
                            <small><?= e(timeAgo($a['created_at'])) ?></small>
                            <?php if ($a['link']): ?>
                            </a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>

        <?php endif; ?>

    </main>

    <nav class="bottom-nav" aria-label="Main">

        <a href="issues.php">My issues</a>

        <a href="submit-issue.php">Report</a>

        <a href="reports.php" class="active" aria-current="page">Alerts</a>

    </nav>

</body>

</html>