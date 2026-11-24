<?php
require_once __DIR__ . '/../../includes/functions.php';

$messages = [
    'empty'   => 'Enter your email and password.',
    'invalid' => 'Incorrect email or password.',
    'csrf'    => 'Your session expired. Please try again.',
    'email' => 'Email registered.',
];

$roles        = ['resident', 'landlord', 'caretaker'];
$selectedRole = in_array($_GET['role'] ?? '', $roles, true) ? $_GET['role'] : 'resident';
$error        = $messages[$_GET['error'] ?? ''] ?? '';

$notice = match (true) {
    ($_GET['registered'] ?? '') === 'landlord' => 'Your account is ready. Log in to manage your residence.',
    ($_GET['registered'] ?? '') === '1'        => 'Account created. Log in to continue.',
    isset($_GET['reset'])                      => 'Password updated. Log in with your new password.',
    default                                    => '',
};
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
                    <select id="login-as" name="role">
                        <?php foreach (['resident' => 'Resident', 'landlord' => 'Landlord', 'caretaker' => 'Caretaker'] as $value => $label): ?>
                            <option value="<?= $value ?>" <?= $selectedRole === $value ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </fieldset>

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" autocomplete="email">
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" autocomplete="current-password">
                        <button type="button" onclick="togglePassword()"><i class="fa-solid fa-eye"></i></button>
                    </div>
                </div>

                <div class="forgot-password">
                    <span>
                        <input type="checkbox" name="remember-me" id="remember-me">
                        <strong>Remember me</strong>
                    </span>
                    <a href="../auth/forgot-password.php">
                        forgot password?
                    </a>
                </div>


                <button type="submit" name="login_submit" class="auth-btn">Log in</button>
            </form>
            <p class="auth-switch">New here? <a href="register-resident.php">Register as a resident</a></p>
            <p class="auth-switch">Own a residence? <a href="register-landlord.php">Register as a landlord</a></p>
        </div>

    </main>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById("password");
            if (passwordInput.type === "password") {
                passwordInput.type = "text";
            } else {
                passwordInput.type = "password";
            }
        }
    </script>

</body>

</html>