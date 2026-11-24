<?php
require_once __DIR__ . '/../../includes/functions.php';



$messages = [
    'empty'    => 'Fill in all the required fields.',
    'name'     => 'Your name is too long (100 characters max).',
    'email'    => 'Enter a valid email address.',
    'phone'    => 'Enter a valid phone number, for example 082 123 4567.',
    'password' => 'Your password must be at least 8 characters.',
    'property' => 'The residence name is too long (100 characters max).',
    'address'  => 'The address is too long (255 characters max).',
    'city'     => 'The city name is too long (100 characters max).',
    'rooms'    => 'Enter the number of rooms, between 1 and 2000.',
    'terms'    => 'Please confirm that you are authorised to manage this residence.',
    'exists'   => 'An account with this email already exists. Try logging in.',
    'csrf'     => 'Your session expired. Please try again.',
    'server'   => 'Something went wrong on our side. Please try again.',
];
$code  = $_GET['error'] ?? '';
$error = $messages[$code] ?? '';

$startStep = in_array($code, ['property', 'address', 'city', 'rooms', 'terms'], true) ? 1 : 0;

$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Join as a landlord</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="../../css/auth.css">
</head>

<body>
    <header class="auth-header">
        <a href="../../index.php" class="logo">
            <img src="../../images/logo.jpg" alt="ResiReport">
        </a>
    </header>

    <main class="auth-main auth-split">

        <section class="auth-intro">
            <h1>Join ResiReport</h1>
            <p class="auth-sub">Manage maintenance for your property.</p>

            <ul class="perks">
                <li>See every reported problem in one place</li>
                <li>Update status so residents know what's happening</li>
                <li>Spot urgent issues before they escalate</li>
            </ul>
        </section>

        <div class="auth-panel">
            <div class="auth-card">
                <div class="steps js-only" aria-hidden="true">
                    <div class="steps-bar"><span class="done"></span><span></span></div>
                    <p class="steps-label" id="steps-label">Step 1 of 2 · Your details</p>
                </div>

                <form class="auth-form" id="landlord-form" action="../../backend/register-landlord-process.php" method="post" novalidate>
                    <?= csrfField() ?>

                    <?php if ($error): ?>
                        <p class="alert alert-error" role="alert"><?= e($error) ?></p>
                    <?php endif; ?>

                    <div class="steps-stack">

                        <!-- Step 1: your details -->
                        <div class="form-step">
                            <div class="field-grid">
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
                                    <label for="phone">Phone number</label>
                                    <input type="tel" id="phone" name="phone" autocomplete="tel" maxlength="20" inputmode="tel"
                                        value="<?= e($old['phone'] ?? '') ?>" required>
                                </div>

                                <div class="field">
                                    <label for="password">Password</label>
                                    <div class="input-wrapper">
                                        <input type="password" id="password" name="password" autocomplete="current-password" required>
                                        <button type="button" onclick="togglePassword()"><i class="fa-solid fa-eye"></i></button>
                                    </div>
                                </div>
                            </div>

                            <button type="button" class="auth-btn js-only" id="next-btn">Continue</button>
                        </div>

                        <!-- Step 2: your property -->
                        <div class="form-step">
                            <div class="field-grid">
                                <div class="field">
                                    <label for="property_name">Residence name</label>
                                    <input type="text" id="property_name" name="property_name" maxlength="100"
                                        value="<?= e($old['property_name'] ?? '') ?>" required>
                                </div>

                                <div class="field">
                                    <label for="address">Street address</label>
                                    <input type="text" id="address" name="address" autocomplete="street-address" maxlength="255"
                                        value="<?= e($old['address'] ?? '') ?>" required>
                                </div>

                                <div class="field">
                                    <label for="city">City / town</label>
                                    <input type="text" id="city" name="city" autocomplete="address-level2" maxlength="100"
                                        value="<?= e($old['city'] ?? '') ?>" required>
                                </div>

                                <div class="field">
                                    <label for="total_rooms">Number of rooms</label>
                                    <input type="number" id="total_rooms" name="total_rooms" min="1" max="2000" inputmode="numeric"
                                        value="<?= e($old['total_rooms'] ?? '') ?>" required>
                                </div>
                            </div>

                            <div class="check-row">
                                <input type="checkbox" id="terms" name="terms" value="1">
                                <label for="terms">I confirm I own or am authorised to manage this residence.</label>
                            </div>

                            <div class="form-actions">
                                <button type="button" class="btn-secondary js-only" id="back-btn">Back</button>
                                <button type="submit" name="landlord_submit" class="auth-btn">Create landlord account</button>
                            </div>
                        </div>
                    </div>
                    <div class="auth-links">
                        <p class="auth-switch">Already have an account? <a href="login.php">Log in</a></p>
                        <p class="auth-switch">Staying in a residence? <a href="register-resident.php">Register as a resident</a></p>
                    </div>
                </form>
            </div>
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

        document.documentElement.classList.add('js');

        const form = document.getElementById('landlord-form');
        const steps = [...form.querySelectorAll('.form-step')];
        const bars = [...document.querySelectorAll('.steps-bar span')];
        const label = document.getElementById('steps-label');
        const titles = ['Your details', 'Your property'];
        let current = <?= (int) $startStep ?>;

        function show(i) {
            current = i;
            steps.forEach((s, n) => s.hidden = n !== i);
            bars.forEach((b, n) => b.classList.toggle('done', n <= i));
            label.textContent = 'Step ' + (i + 1) + ' of ' + steps.length + ' · ' + titles[i];
        }

        function next() {
            for (const field of steps[current].querySelectorAll('input, select')) {
                if (!field.reportValidity()) return;
            }
            show(current + 1);
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }

        document.getElementById('next-btn').addEventListener('click', next);
        document.getElementById('back-btn').addEventListener('click', () => {
            show(current - 1);
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
        form.addEventListener('keydown', e => {
            if (e.key === 'Enter' && current === 0 && e.target.tagName === 'INPUT') {
                e.preventDefault();
                next();
            }
        });

        show(current);
    </script>
</body>

</html>