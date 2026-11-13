<?php
require_once __DIR__ . '/../../includes/functions.php';

$user = currentUser();
if ($user) {
    header('Location: ' . ($user['role'] === 'resident' ? '../residents/issues.php' : '../admin.php/dashboard.php'));
    exit;
}

$messages = [
    'empty'   => 'Enter your email and password.',
    'invalid' => 'Incorrect email or password.',
    'csrf'    => 'Your session expired. Please try again.',
    'is_landlord' => 'That email belongs to a landlord account. Choose Landlord to log in.',
    'is_resident' => 'That email belongs to a resident account. Choose Resident to log in.',
];

$selectedRole = ($_GET['role'] ?? '') === 'landlord' ? 'landlord' : 'resident';
$error  = $messages[$_GET['error'] ?? ''] ?? '';
$notice = match ($_GET['registered'] ?? '') {
    'landlord' => 'Your landlord account is ready. Log in to manage your residence.',
    '1'        => 'Account created. Log in to continue.',
    default    => '',
};
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../css/auth.css">
</head>

<body>
    <header class="auth-header">
        <a href="../../index.php" class="logo">
            <img src="../../images/logo.jpg" alt="ResiReport">
        </a>
    </header>

    <main class="auth-main">
        <h1>Welcome back</h1>
        <p class="auth-sub">Log in to report or track maintenance issues.</p>

        <div class="auth-card">
            <form class="auth-form" action="../../backend/login-process.php" method="post" novalidate>
                <?= csrfField() ?>

                <?php if ($error): ?>
                    <p class="alert alert-error" role="alert"><?= e($error) ?></p>
                <?php endif; ?>
                <?php if ($notice): ?>
                    <p class="alert alert-success" role="status"><?= e($notice) ?></p>
                <?php endif; ?>

                <fieldset class="field">
                    <legend>I am a</legend>
                    <div class="role-toggle">
                        <input type="radio" id="role-resident" name="role" value="resident" <?= $selectedRole === 'resident' ? 'checked' : '' ?>>
                        <label for="role-resident">Resident</label>

                        <input type="radio" id="role-landlord" name="role" value="landlord" <?= $selectedRole === 'landlord' ? 'checked' : '' ?>>
                        <label for="role-landlord">Landlord</label>
                    </div>
                </fieldset>

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" autocomplete="email">
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password">
                </div>

                <button type="submit" name="login_submit" class="auth-btn">Log in</button>
            </form>
            <p class="auth-switch">New here? <a href="register-resident.php">Register as a resident</a></p>
            <p class="auth-switch">Own a residence? <a href="register-landlord.php">Register as a landlord</a></p>
        </div>

    </main>
</body>

</html>