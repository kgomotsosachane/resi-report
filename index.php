<?php


?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResiReport</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="css/responsive.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body>

    <header>

        <nav class="navbar">

            <a href="index.php" class="logo">
                <img src="images/logo.jpg" alt="ResiReport">
            </a>

            <ul class="nav-links" id="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="index.php#features">Features</a></li>
                <li><a href="index.php#about">About Us</a></li>
                <li><a href="index.php#contact">Contact</a></li>
            </ul>

            <span class="nav-btns">
                <a href="frontend/auth/login.php" class="btn-login">Login</a>
                <a href="frontend/auth/register.php" class="btn-register">Register</a>
            </span>

            <button class="menu-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="nav-links">
                <span></span><span></span><span></span>
            </button>

        </nav>

    </header>

    <main>
        <section id="home">

            <div class="hero-content">
                <div class="hero-text">
                    <h2>Student Residence Maintenance</h2>
                    <p>Track every maintenance issue from report to repair.</p>
                </div>

                <div class="mock">

                    <div class="mock-top">
                        <div>
                            <h3>Leaking tap</h3>
                            <div class="meta">Block M Kitchen &middot; Plumbing &middot; 1 day ago</div>
                        </div>
                        <span class="badge badge-progress">In progress</span>
                    </div>

                    <div class="steps-bar">
                        <span class="done"></span>
                        <span class="done"></span>
                        <span class="done"></span>
                        <span></span>
                    </div>

                    <div class="steps-labels">
                        <span>Open</span>
                        <span>Assigned</span>
                        <span>In progress</span>
                        <span>Resolved</span>
                    </div>

                    <p class="mock-update">Update: a plumber is booked for tomorrow morning.</p>

                </div>

            </div>

            <div class="how-it-work">

                <div class="card">
                    <h3>1. Report</h3>
                    <p>Describe the problem and add a photo.</p>
                </div>

                <div class="card">
                    <h3>2. Track</h3>
                    <p>Monitor the status change from Open to Resolved.</p>
                </div>

                <div class="card">
                    <h3>3. Resolve</h3>
                    <p>Confirm the fix. Every update is kept.</p>
                </div>
            </div>
        </section>

        <section id="solution" class="section solution">

            <h4>WHAT RESIREPORT DOES</h4>
            <h2> One place for every repair request.</h2>
            <p>Instead of a group chat, residents and landlords share one clear system, from the first report to the final fix.</p>

            <div class="solution-hero">

                <div class="solution-card">
                    <i class="fa-solid fa-check"></i>
                    <h3>Nothing gets lost</h3>
                    <p>Every report becomes its own issue, with a category, a photo and a room number, not a message in a chat.</p>
                    <hr>
                    <h4>WHO BENEFIT</h4>
                    <p>Residents</p>
                </div>

                <div class="solution-card">
                    <i class="fa-solid fa-check"></i>
                    <h3>Everyone is accountable</h3>
                    <p>Each issue has a status and a person assigned, so landlords see what is pending and residents see who is on it.</p>
                    <hr>
                    <h4>WHO BENEFIT</h4>
                    <p>Residents and landlords</p>
                </div>

                <div class="solution-card">
                    <i class="fa-solid fa-check"></i>
                    <h3>Every repair on record</h3>
                    <p>Every update is saved with a date, so there is proof of what was reported and what was fixed.</p>
                    <hr>
                    <h4>WHO BENEFIT</h4>
                    <p>Landlords</p>
                </div>

            </div>
        </section>


        <section id="features">

            <h2 style="text-align: center; font-size: 2.5rem; font-weight: 900;">Made for residents and landlords</h2>
            <p style="text-align: center; font-size: 1rem; font-weight: 600;"> Simple tools for the people who live there and the people who run it. </p>

            <div class="fetures2">

                <div class="residents">
                    <h4>For residents</h4>

                    <h2 style="margin-bottom: 0.65rem;">Get your problem seen.</h2>

                    <ul class="feature-menu">

                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>
                                <h3>Show it with a photo</h3>
                                <p>Add a photo so your landlord sees exactly what is wrong.</p>
                            </span>
                        </li>

                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>
                                <h3>Flag what is urgent</h3>
                                <p>Mark an issue urgent when it affects safety, power or water.</p>
                            </span>
                        </li>

                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>
                                <h3>Get updates</h3>
                                <p>Know when your landlord responds or changes the status..</p>
                            </span>
                        </li>

                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>
                                <h3>Confirm the fix</h3>
                                <p>Tell your landlord when it is really sorted.</p>
                            </span>
                        </li>
                    </ul>
                </div>

                <div class="landlords">
                    <h4>For landloards</h4>

                    <h2 style="margin-bottom: 0.65rem;">Know what needs attention first.</h2>

                    <ul class="feature-menu">

                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>
                                <h3>Urgent issues on top</h3>
                                <p>Urgent and overdue issues are highlighted so nothing waits.</p>
                            </span>
                        </li>

                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>
                                <h3>Filter and search</h3>
                                <p>By status, priority, room or keyword.</p>
                            </span>
                        </li>

                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>
                                <h3>Notes for residents</h3>
                                <p>Update residents so the resident knows what happens next.</p>
                            </span>
                        </li>

                        <li>
                            <i class="fa-solid fa-check"></i>
                            <span>
                                <h3>Photos and details</h3>
                                <p>See the photo, room and description before you visit.</p>
                            </span>
                        </li>
                    </ul>
                </div>

            </div>
        </section>

        <section id="about" class="about">
            <div class="about-container">

                <img src="images/issues.png" width="400" height="700"
                    alt="Example dark-mode group chat where repair requests are reported and go unanswered"
                    loading="lazy">

                <div class="about-text">
                    <span class="about-label">ABOUT US</span>
                    <h2>We make sure every repair <br> request gets seen.</h2>

                    <p>We believe asking for a repair should be simple, and knowing it has been heard should never be a guess. Where you live shapes how you sleep, study and feel, and the things that break there deserve a real answer.</p>
                    <br>
                    <p>ResiReport was built to change that. We give residents a clear way to report a problem, and landlords a clear view of everything that needs attention, so neither side has to guess.</p>
                    <br>
                    <p>Every request on ResiReport has a status, an owner and a record, from the first report to the final repair. That means problems are seen early, handled properly and never forgotten.</p>
                    <br>
                    <p class="about-mission">Our mission: a home that works, for everyone who lives in it.</p>
                </div>
            </div>
        </section>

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
                                <p><a href="">resireport@gmail.com</a></p>
                            </span>
                        </li>

                        <li>
                            <i class="fa-solid fa-location-dot"></i>
                            <span>
                                <h3>Location</h3>
                                <p>12 Hugo Naude Street, Vanderbijlpark S.E.7</p>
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


                <form action="" method="post" class="contact-form" novalidate>

                    <div class="contact-card">
                        <h3 style="text-align: center; color: #ffff; font-size: 1.875rem; font-weight: 700; margin-bottom: 1.2rem;">Send us a message</h3>

                        <div class="form-row">
                            <div class="field">
                                <label for="name">Name</label>
                                <input class="input" type="text" name="name" id="name" autocomplete="name" maxlength="100" required>
                            </div>


                            <div class="field">
                                <label for="email">Email</label>
                                <input class="input" type="email" name="email" id="email" autocomplete="email" maxlength="150" required>
                            </div>
                        </div>

                        <br>

                        <div class="field">
                            <label for="email">Subject</label>
                            <input type="text" name="subject" id="subject" maxlength="150" required>
                        </div>

                        <br>

                        <div class="field">
                            <label for="message">Message</label>
                            <textarea class="input" name="message" id="message" rows="6" maxlength="1000" required></textarea>
                        </div>

                        <br>

                        <button type="submit" class="btn">Send Message <i class="fa-regular fa-paper-plane"></i></button>

                    </div>

                </form>


            </div>

        </section>

        <section id="join-us" class="cta">

            <h2>Ready to try ResiReport?</h2>
            <p class="cta-lead">Create a free account in under a minute.</p>


            <div class="cta-buttons">
                <a href="frontend/auth/register.php" class="cta-btn cta-btn-primary">Register now</a>
                <a href="frontend/auth/login.php" class="cta-btn cta-btn-outline">Login</a>
            </div>

            <p class="cta-note">Free to use. No installation. Works on your phone.</p>

            </div>
        </section>

    </main>

    <footer class="site-footer">

        <div class="container">

            <div class="footer-grid">

                <div class="footer-brand">
                    <a href="index.php" class="footer-logo">
                        <img src="images/logo-footer.png" alt="" width="150" height="30">
                    </a>
                    <p>A web-based reporting and tracking system that helps student residents and landlords log, assign and resolve maintenance issues.</p>
                </div>

                <nav class="footer-col" aria-label="Quick navigation">
                    <h3>Navigation</h3>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="index.php#features">Features</a></li>
                        <li><a href="index.php#about">About</a></li>
                    </ul>
                </nav>

                <nav class="footer-col" aria-label="Quick navigation">
                    <h3>ACCOUNT</h3>
                    <ul>
                        <li><a href="frontend/auth/login.php">Login</a></li>
                        <li><a href="frontend/auth/register.php">Register</a></li>
                        <li><a href="index.php#about">Admin</a></li>
                    </ul>
                </nav>

                <nav class="footer-col" aria-label="Support">
                    <h3>Contact</h3>
                    <ul>
                        <li><a href="index.php#contact">Contact Us</a></li>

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

    <script src="js/nav.js"></script>
</body>

</html>