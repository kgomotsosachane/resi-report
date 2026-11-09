<?php
require_once __DIR__ . '/../../includes/functions.php';

$errorMessages = [
    'csrf'    => 'Your session has expired. Please try again.',
    'empty'   => 'Please enter your email and password.',
    'invalid' => 'Incorrect email or password.'
];

$error = $errorMessages[$_GET['error'] ?? ''] ?? '';
$registered = isset($_GET['registered']);

$email = $_SESSION['old']['email'] ?? '';
unset($_SESSION['old']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log in</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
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

            <form class="auth-form" action="../../backend/login-process.php" method="post">

                <?= csrfField() ?>

                <?php if ($registered): ?>
                    <p class="alert alert-success" role="status">
                        Your account has been created. You can now log in.
                    </p>
                <?php endif; ?>

                <?php if ($error !== ''): ?>
                    <p class="alert alert-error" role="alert">
                        <?= e($error) ?>
                    </p>
                <?php endif; ?>

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                </div>

                <button type="submit" name="login_submit" class="auth-btn">
                    Log in
                </button>

            </form>

        </div>

        <p class="auth-switch">
            New here? <a href="register.php">Create an account</a>
        </p>

    </main>

</body>

</html>