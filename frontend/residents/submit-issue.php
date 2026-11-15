<?php

require_once __DIR__ . '/../../includes/functions.php';

$user = requireLogin('../auth/login.php', ['resident']);

$firstName = explode(' ', trim($user['name']))[0];
$room = $user['room'] ?? 'Not assigned';

/* ---------- Only approved residents may report ---------- */

$approval = getResidentApproval((int) $user['id']);
$unread   = countUnreadNotifications((int) $user['id']);

/* ---------- Handle the form ---------- */

$error = null;
$old   = [];

if ($approval === 'approved' && $_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verifyCsrf()) {

        $error = 'csrf';
    } else {

        $result = submitIssue($user, $_POST, $_FILES['photo'] ?? []);

        if ($result['success']) {
            header('Location: issues.php?sent=1');
            exit;
        }

        $error = $result['error'];
        $old   = $_POST;   
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1, viewport-fit=cover">

    <title>Report a problem</title>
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

        <h1>Report a problem</h1>

        <p class="app-sub">
            Room <?= e((string) $room) ?> · Your landlord will see this straight away
        </p>

        <?php if ($approval !== 'approved'): ?>

            <p class="notice notice-warn" role="status">
                <?php if ($approval === 'rejected'): ?>
                    Your request to join this residence was not approved. Please speak to your landlord.
                <?php else: ?>
                    Your landlord needs to approve your account before you can report problems. Check back soon.
                <?php endif; ?>
            </p>

        <?php else: ?>

            <?php if ($error): ?>
                <p class="form-error" role="alert">
                    <?= e(issueErrorMessage($error)) ?>
                </p>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" class="report-form" novalidate>

                <?= csrfField() ?>

                <div class="field">
                    <label for="category">Category</label>
                    <select id="category" name="category" required>
                        <option value="">Choose…</option>
                        <?php foreach (issueCategories() as $category): ?>
                            <option value="<?= e($category) ?>"
                                <?= ($old['category'] ?? '') === $category ? 'selected' : '' ?>>
                                <?= e($category) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="title">What is wrong?</label>
                    <input type="text" id="title" name="title" maxlength="100" placeholder="e.g. Leaking tap" value="<?= e($old['title'] ?? '') ?>" required>
                </div>

                <div class="field">
                    <label for="description">Describe the problem</label>
                    <textarea id="description" name="description"  rows="4" maxlength="2000" placeholder="Where is it and what is happening?" required><?= e($old['description'] ?? '') ?></textarea>
                </div>

                <div class="field">
                    <label for="photo">Photo (optional)</label>
                    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
                </div>

                <label class="check">
                    <input type="checkbox" name="urgent" value="1"  <?= !empty($old['urgent']) ? 'checked' : '' ?>>
                     This is urgent (safety, power or water)
                </label>

                <button type="submit" class="btn-primary">
                    Send report
                </button>

            </form>

        <?php endif; ?>

    </main>

    <!-- Bottom navigation -->
    <nav class="bottom-nav" aria-label="Main">

        <a href="issues.php">
            My issues
        </a>

        <a href="submit-issue.php"
            class="active"
            aria-current="page">
            Report
        </a>

        <a href="reports.php">
            Alerts<?php if (!empty($unread)): ?> <span class="nav-badge"><?= (int) $unread ?></span><?php endif; ?>
        </a>

    </nav>

</body>

</html>