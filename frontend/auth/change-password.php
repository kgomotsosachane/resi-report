<?php
require_once __DIR__ . '/../../includes/functions.php';

$user = currentUser();
if ($user === null) {
    header('Location: login.php');
    exit;
}

$messages = [
    'csrf'     => 'Your session expired. Please try again.',
    'short'    => 'Your password must be at least 8 characters.',
    'mismatch' => 'The two passwords do not match.',
    'same'     => 'Choose a different password from the temporary one.',
    'server'   => 'Something went wrong on our side. Please try again.',
];

$error = $messages[$_GET['error'] ?? ''] ?? '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ResiReport</title>
    <link rel="stylesheet" href="../../css/auth.css">
</head>

<body>
    <main class="cp-container">
        <section class="cp-card">
            <h1>Choose a new password</h1>
            <p>Hi <?= e(explode(' ', trim($user['name']))[0]) ?>, you are using a temporary password. Choose your own to continue.</p>

            <?php if ($error): ?>
                <div class="error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form class="cp-form" method="post" action="../../backend/change-password-process.php">
                <?= csrfField() ?>

                <label for="password">New password</label>
                <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" required>
                <p class="hint">At least 8 characters.</p>

                <label for="confirm">Confirm new password</label>
                <input type="password" id="confirm" name="confirm_password" minlength="8" autocomplete="new-password" required>

                <button type="submit">Save password</button>
            </form>
        </section>
    </main>
</body>

</html>