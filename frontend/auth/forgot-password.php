<?php
require_once __DIR__ . '/../../includes/functions.php';

$messages = [
    'empty'     => 'Enter your email',
    'csrf'      => 'Your session expired. Please try again.',
    'email'     => 'Please enter a valid email address.',
    'not_found' => 'No account is registered with that email.',
    'mail'      => 'We could not send the email. Please try again later.',
    'server'    => 'Something went wrong. Please try again.',
];

$error = $messages[$_GET['error'] ?? ''] ?? '';
$sent  = isset($_GET['sent']);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResiReport</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../../css/auth.css">
    <link rel="stylesheet" href="../../css/styles.css">
</head>

<body>

    <header class="auth-header">
        <a href="../../index.php" class="logo">
            <img src="../../images/logo.jpg" alt="ResiReport">
        </a>
    </header>

    <main class="auth-main">
        <div class="auth-card">
            <form class="auth-form" action="../../backend/forgot-password.php" method="post" novalidate>

                <i class="fa-solid fa-user-lock" style="font-size: var(--font-size-2xl) ; color: var(--color-brand); text-align: center;"></i>
                <h2 style="text-align: center; font-size: var(--font-size-xl) ;color: var(--color-brand);">Reset Password</h2>

                <?= csrfField() ?>

                <?php if ($sent): ?>
                    <p class="alert alert-success" role="status">We sent a reset link to your email. It works for <?= (int) PASSWORD_RESET_MINUTES ?> minutes.</p>
                <?php endif; ?>

                <?php if ($error): ?>
                    <p class="alert alert-error" role="alert"><?= e($error) ?></p>
                <?php endif; ?>

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" autocomplete="email" required>
                </div>

                <button type="submit" name="reset_password" class="auth-btn">Reset Password</button>

            </form>
        </div>
    </main>


</body>

</html>