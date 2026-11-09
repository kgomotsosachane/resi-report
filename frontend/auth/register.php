<?php

require_once __DIR__ . '/../../includes/functions.php';

$errorMessages = [
    'csrf'      => 'Your session has expired. Please try again.',
    'empty'     => 'Please complete all required fields.',
    'name'      => 'Your name is too long.',
    'email'     => 'Please enter a valid email address.',
    'password'  => 'Password must contain at least 8 characters.',
    'role'      => 'Please select a valid account type.',
    'residence' => 'The selected residence does not exist.',
    'room'      => 'Please enter a valid room number.',
    'exists'    => 'An account with this email already exists.',
    'server'    => 'Registration failed. Please try again.'
];

$error = $errorMessages[$_GET['error'] ?? ''] ?? '';

$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);

$fullname = $old['fullname'] ?? '';
$email = $old['email'] ?? '';
$role = $old['role'] ?? 'resident';
$residence = $old['residence'] ?? '';
$room = $old['room'] ?? '';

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

        <p class="auth-sub">
            Join ResiReport to report and track maintenance issues.
        </p>

        <div class="auth-card">

            <form class="auth-form" action="../../backend/register-process.php" method="POST">

                <?= csrfField() ?>

                <?php if ($error !== ''): ?>
                    <p class="alert alert-error" role="alert">
                        <?= e($error) ?>
                    </p>
                <?php endif; ?>

                <div class="field">
                    <label for="fullname">Full name</label>
                    <input type="text" id="fullname" name="fullname" value="<?= e($fullname) ?>" autocomplete="name" maxlength="100" required>
                </div>

                <div class="field">
                    <label for="email">Email</label>
                     <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
                </div>

                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
                </div>

                <fieldset class="field">

                    <legend>I am a</legend>

                    <div class="role-toggle">
                        <input type="radio" id="role-resident" name="role" value="resident" <?= $role === 'resident' ? 'checked' : '' ?>>
                        <label for="role-resident">Resident</label>

                        <input type="radio"  id="role-landlord" name="role" value="landlord"  <?= $role === 'landlord' ? 'checked' : '' ?>>
                        <label for="role-landlord">Landlord</label>
                    </div>

                </fieldset>

                <div class="field-row" id="residence-row">

                    <div class="field">
                        <label for="residence">Residence</label>
                        <select id="residence" name="residence" required>
                            <option value="" disabled
                                <?= $residence === '' ? 'selected' : '' ?>>
                                Choose residence
                            </option>

                            <?php foreach (fetchResidences() as $item): ?>

                                <option
                                    value="<?= (int) $item['id'] ?>"
                                    <?= (string) $residence === (string) $item['id'] ? 'selected' : '' ?>>

                                    <?= e($item['name']) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="field room-field">
                        <label for="room">Room</label>
                        <input  type="text"  id="room"  name="room" value="<?= e($room) ?>" maxlength="10" required>
                    </div>

                </div>

                <button type="submit" name="register_submit" class="auth-btn">
                    Create account
                </button>

            </form>

        </div>

        <p class="auth-switch">
            Already have an account?
            <a href="login.php">Log in</a>
        </p>

    </main>

    <script>
        const row = document.getElementById('residence-row');
        const room = document.getElementById('room');

        const roleRadios = document.querySelectorAll('input[name="role"]' );

        function updateRoleFields() {

            const selectedRole = document.querySelector(
                'input[name="role"]:checked'
            );

            const isLandlord = selectedRole && selectedRole.value === 'landlord';

            row.classList.toggle('no-room', isLandlord);

            room.required = !isLandlord;

            if (isLandlord) {
                room.value = '';
            }
        }

        roleRadios.forEach(radio => {
            radio.addEventListener('change', updateRoleFields);
        });

        updateRoleFields();
    </script>

</body>

</html>