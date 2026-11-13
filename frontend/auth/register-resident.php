<?php
require_once __DIR__ . '/../../includes/functions.php';

$user = currentUser();
if ($user) {
    header('Location: ' . ($user['role'] === 'resident' ? '../residents/issues.php' : '../admin.php/dashboard.php'));
    exit;
}

$messages = [
    'empty'     => 'Fill in your name, email, password, residence and room.',
    'name'      => 'Your name is too long (100 characters max).',
    'email'     => 'Enter a valid email address.',
    'password'  => 'Your password must be at least 8 characters.',
    'residence' => 'Choose your residence.',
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
        <h1>Create your account</h1>
        <p class="auth-sub">Join ResiReport to report and track maintenance issues.</p>

        <div class="auth-card">
            <form class="auth-form" action="../../backend/register-resident-process.php" method="post">
                <?= csrfField() ?>

                <?php if ($error): ?>
                    <p class="alert alert-error" role="alert"><?= e($error) ?></p>
                <?php endif; ?>

                <div class="field">
                    <label for="fullname">Full name</label>
                    <input type="text" id="fullname" name="fullname" autocomplete="name" maxlength="100"
                        value="<?= e($old['fullname'] ?? '') ?>" required>
                </div>

                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" autocomplete="email"
                        value="<?= e($old['email'] ?? '') ?>" required>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
                    <p class="field-hint">At least 8 characters.</p>
                </div>

                <div class="field-row">
                    <div class="field">
                        <label for="residence">Residence</label>
                        <select id="residence" name="residence" required>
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
                            value="<?= e($old['room'] ?? '') ?>" required>
                    </div>
                </div>

                <?php if (empty($residences)): ?>
                    <p class="field-hint">Your residence isn't listed yet. Ask your landlord to register it on ResiReport first.</p>
                <?php endif; ?>

                <input type="hidden" name="role" value="resident">
                <button type="submit" name="register_submit" class="auth-btn">Create account</button>
            </form>
        </div>

        <p class="auth-switch">Already have an account? <a href="login.php">Log in</a></p>
    </main>
</body>

</html>