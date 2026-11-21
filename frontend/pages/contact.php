<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../includes/functions.php';

$error   = $_GET['error'] ?? '';
$success = $_GET['success'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResiReport</title>
    <link rel="stylesheet" href="../../css/styles.css">
    <link rel="stylesheet" href="../../css/responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body>

    <header>

        <nav class="navbar">

            <a href="../../index.php" class="logo">
                <img src="../../images/logo.jpg" alt="ResiReport">
            </a>

            <ul class="nav-links" id="nav-links">
                <li><a href="../../index.php">Home</a></li>
                <li><a href="../../index.php#features">Features</a></li>
                <li><a href="../../index.php#landlords">For Landlords</a></li>
                <li><a href="../../index.php#about">About Us</a></li>
                <li><a href="contact.php">Contact Us</a></li>
            </ul>

            <span class="nav-btns">
                <a href="../auth/login.php" class="btn-login">Login</a>
                <a href="../auth/register-landlord.php" class="btn-register">Register</a>
            </span>

            <button class="menu-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="nav-links">
                <span></span><span></span><span></span>
            </button>

        </nav>

    </header>

    <main>

        <section id="contact">
            <h1 class="contact-header">CONTACT <span>US</span></h1>

            <div class="contact-hero">

                <div class="get-in-touch">
                    <h3>GET IN TOUCH</h3>
                    <p>Have a query? Get in touch with us for help.</p>

                    <ul class="contact-menu">
                        <li>
                            <i class="fa-solid fa-phone"></i>
                            <span>
                                <h3>Phone Number</h3>
                                <p>+27 69 923 7654</p>
                            </span>
                        </li>

                        <li>
                            <i class="fa-solid fa-envelope"></i>
                            <span>
                                <h3>Email Address</h3>
                                <p><a href="mailto:resireport@support.co.za">resireport@support.co.za</a></p>
                            </span>
                        </li>

                        <li>
                            <i class="fa-solid fa-location-dot"></i>
                            <span>
                                <h3>Location</h3>
                                <p>Johannesburg, South Africa</p>
                            </span>
                        </li>

                    </ul>

                    <h3 class="connect">CONNECT WITH US</h3>
                    <div class="socials">
                        <a href=""><i class="fa-brands fa-square-facebook"></i></a>
                        <a href=""><i class="fa-brands fa-instagram"></i></a>
                        <a href=""><i class="fa-brands fa-square-x-twitter"></i></a>
                        <a href=""><i class="fa-brands fa-tiktok"></i></a>
                    </div>
                </div>


                <form action="../../backend/contact-form.php" method="post" class="contact-form" novalidate>
                    <?= csrfField() ?>

                    <div class="contact-card">
                        <h3 style="text-align: center; color: #ffff; font-size: 1.875rem; font-weight: 700; margin-bottom: 1.2rem;">Send us a message</h3>

                        <?php if ($success === 'sent'): ?>
                            <p class="form-success" role="alert">Message sent</p>
                        <?php elseif ($error): ?>
                            <p class="form-error" role="alert"><?= htmlspecialchars($error) ?></p>
                        <?php endif; ?>

                        <div class="form-row">
                            <div class="field">
                                <label for="name">Name</label>
                                <input class="input" type="text" name="name" id="name" autocomplete="name" maxlength="100">
                            </div>

                            <div class="field">
                                <label for="email">Email</label>
                                <input class="input" type="email" name="email" id="email" autocomplete="email" maxlength="190">
                            </div>
                        </div>

                        <div class="field">
                            <label for="subject">Subject</label>
                            <input class="input" type="text" name="subject" id="subject" maxlength="150">
                        </div>

                        <div class="field">
                            <label for="message">Message</label>
                            <textarea class="input" name="message" id="message" rows="6" maxlength="1000"></textarea>
                        </div>

                        <button type="submit" class="btn">Send Message <i class="fa-regular fa-paper-plane"></i></button>

                    </div>

                </form>

            </div>

        </section>

        <section class="faq" id="faq">
            <h2>Frequently Asked Questions</h2>
            <details>
                <summary>How does ResiReport help landlords?</summary>
                <p>ResiReport helps landlords centralise maintenance requests, organise reported problems, prioritise repairs, assign maintenance tasks and monitor outstanding issues.</p>
            </details>
            <details>
                <summary>Can landlords manage multiple maintenance requests?</summary>
                <p>Yes. The platform is designed to help landlords manage multiple reports from residents in one centralised system, making it easier to monitor maintenance activities and identify recurring problems.</p>
            </details>
            <details>
                <summary>What types of maintenance issues can be reported?</summary>
                <p>Residents can report various residence-related issues, including plumbing problems, electrical faults, damaged furniture, broken fixtures, water leaks and general building maintenance concerns.</p>
            </details>
            <details>
                <summary>What should I do if I experience an emergency?</summary>
                <p>For urgent situations involving immediate danger, such as serious electrical hazards, flooding or other safety threats, contact your residence management or the appropriate emergency services immediately. Do not rely solely on the platform for emergency assistance.</p>
            </details>
            <details>
                <summary>What happens if my maintenance issue is not resolved?</summary>
                <p>If an issue remains unresolved, it can be followed up with the responsible management team. Unresolved or delayed reports can also be escalated for further attention.</p>
            </details>

        </section>

    </main>

    <footer class="site-footer">

        <div class="container">

            <div class="footer-grid">

                <div class="footer-brand">
                    <a href="../../index.php" class="footer-logo">
                        <img src="../../images/logo-footer.png" alt="ResiReport" width="150" height="30">
                    </a>
                    <p>A web-based reporting and tracking system that helps student residents and landlords log, assign and resolve maintenance issues.</p>
                </div>

                <nav class="footer-col" aria-label="Navigation">
                    <h3>Navigation</h3>
                    <ul>
                        <li><a href="../../index.php">Home</a></li>
                        <li><a href="../../index.php#features">Features</a></li>
                        <li><a href="../../index.php#landlords">For Landlords</a></li>
                        <li><a href="../../index.php#about">About</a></li>
                    </ul>
                </nav>

                <nav class="footer-col" aria-label="Account">
                    <h3>Account</h3>
                    <ul>
                        <li><a href="../auth/login.php">Login</a></li>
                        <li><a href="../auth/register-landlord.php">Register</a></li>
                    </ul>
                </nav>

                <nav class="footer-col" aria-label="Support">
                    <h3>Support</h3>
                    <ul>
                        <li><a href="contact.php">Contact Us</a></li>
                        <li><a href="contact.php#faq">FAQ's</a></li>
                    </ul>
                </nav>

            </div>

        </div>

        <div class="footer-bottom">
            <div class="container footer-bottom-inner">
                <span>&copy; 2026 ResiReport. All rights reserved.</span>
                <span>Built by student for residents.</span>
            </div>
        </div>
    </footer>

    <script src="../../js/toggle.js"></script>

</body>


</html>