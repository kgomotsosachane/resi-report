<?php
require_once __DIR__ . '/../../includes/functions.php';

$messages = [
    'empty'     => 'All fields are required.',
    'name'      => 'Your name is too long (100 characters max).',
    'email'     => 'Enter a valid email address.',
    'password'  => 'Your password must be at least 8 characters.',
    'residence' => 'Choose your residence.',
    'room'      => 'Enter a room number.',
    'exists'    => 'An account with this email already exists. Try logging in.',
    'csrf'      => 'Your session expired. Please try again.',
    'server'    => 'Something went wrong on our side. Please try again.',
];

$error = $messages[$_GET['error'] ?? ''] ?? '';

$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);

$residences = fetchResidences();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create your account</title>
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
        <h1>Create your account</h1>
        <p class="auth-sub">Create an account to report or track maintenance issues.</p>

        <div class="auth-card">
            <form class="auth-form" action="../../backend/register-resident-process.php" method="post" novalidate>
                <?= csrfField() ?>

                <?php if ($error): ?>
                    <p class="alert alert-error" role="alert"><?= e($error) ?></p>
                <?php endif; ?>

                <div class="field">
                    <label for="fullname">Full name</label>
                    <input type="text" id="fullname" name="fullname" autocomplete="name" maxlength="100"
                        value="<?= e($old['fullname'] ?? '') ?>">
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" autocomplete="email"
                        value="<?= e($old['email'] ?? '') ?>">
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" autocomplete="current-password">
                        <button type="button" onclick="togglePassword()"><i class="fa-solid fa-eye"></i></button>
                    </div>
                </div>

                <div class="field-row">
                    <div class="field">
                        <label for="residence">Residence</label>
                        <select id="residence" name="residence">
                            <?php if (empty($residences)): ?>
                                <option value="" disabled selected>No residences yet</option>
                            <?php else: ?>
                                <option value="" disabled <?= empty($old['residence']) ? 'selected' : '' ?>>Choose residence</option>
                                <?php foreach ($residences as $res): ?>
                                    <option value="<?= (int) $res['id'] ?>" <?= ((string) ($old['residence'] ?? '') === (string) $res['id']) ? 'selected' : '' ?>>
                                        <?= e($res['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="field">
                        <label for="room">Room</label>
                        <input type="text" id="room" name="room" maxlength="10" inputmode="numeric"
                            value="<?= e($old['room'] ?? '') ?>">
                    </div>
                </div>

                <?php if (empty($residences)): ?>
                    <p class="field-hint">Your residence isn't listed yet. Ask your landlord to register it on ResiReport first.</p>
                <?php endif; ?>

                <input type="hidden" name="role" value="resident">
                <button type="submit" name="register_submit" class="auth-btn">Create account</button>
            </form>
            <p class="auth-switch">Already have an account? <a href="login.php">Log in</a></p>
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