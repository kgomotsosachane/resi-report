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
                <li><a href="index.php#landlords">For Landlords</a></li>
                <li><a href="index.php#about">About Us</a></li>
                <li><a href="frontend/pages/contact.php">Contact Us</a></li>
                <li class="mobile-login">
                    <a class="login" href="frontend/auth/login.php">
                        Login
                    </a>
                </li>
            </ul>

            <span class="nav-btns">
                <a href="frontend/auth/login.php" class="btn-login">Login</a>
                <a href="frontend/auth/register-landlord.php" class="btn-register">Register</a>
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
                    <h2>Residential Maintenance Management</h2>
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

            <div class="solution-hero">

                <div class="solution-card">
                    <i class="fa-solid fa-1"></i>
                    <h3>Report an Issue</h3>
                    <p>Residents submit maintenance issues by selecting a category and describing the problem. Photos can be added to help explain the issue.</p>
                    <hr>
                    <h4>WHO BENEFITS</h4>
                    <p>Residents</p>
                </div>

                <div class="solution-card">
                    <i class="fa-solid fa-2"></i>
                    <h3>Track Progress</h3>
                    <p>Each report is reviewed and assigned for attention. Residents can follow its status and see updates as the issue moves from reported to in progress.</p>
                    <hr>
                    <h4>WHO BENEFITS</h4>
                    <p>Residents and landlords</p>
                </div>

                <div class="solution-card">
                    <i class="fa-solid fa-3"></i>
                    <h3>Get It Resolved</h3>
                    <p>Once maintenance is completed, the report is marked as resolved with an update. This creates a record of reported issues and the actions taken.</p>
                    <hr>
                    <h4>WHO BENEFITS</h4>
                    <p>Landlords</p>
                </div>

            </div>
        </section>

        <section id="features">

            <h2 class="section-title">Made for residents and landlords</h2>
            <p class="section-sub">Simple tools for the people who live there and the people who run it.</p>

            <div class="fetures-container">

                <div class="residents">
                    <h4>For residents</h4>

                    <h2>Get your problem seen.</h2>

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
                                <p>Know when your landlord responds or changes the status.</p>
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
                    <h4>For landlords</h4>

                    <h2>Know what needs attention first.</h2>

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
                                <p>Tell residents what happens next.</p>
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

        <section id="landlords" class="ll">
            <div class="ll-container">

                <div class="ll-head">
                    <span class="ll-label">For landlords</span>
                    <h2>Know what is broken, who is on it, and what is done.</h2>
                    <p>ResiReport gives you one clear list of every repair request, so nothing is missed and you can show the work you have done.</p>
                </div>

                <div class="ll-main">

                    <div class="ll-benefits">
                        <div class="ll-benefit">
                            <span class="ll-icon"><i class="fa-solid fa-list-check"></i></span>
                            <h3>Nothing slips through</h3>
                            <p>Every request arrives as its own issue, with a photo, room and description, not as a message in a chat.</p>
                        </div>
                        <div class="ll-benefit">
                            <span class="ll-icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
                            <h3>Urgent first</h3>
                            <p>Urgent and overdue issues rise to the top, so the repairs that matter most never wait.</p>
                        </div>
                        <div class="ll-benefit">
                            <span class="ll-icon"><i class="fa-solid fa-clock-rotate-left"></i></span>
                            <h3>Proof of every repair</h3>
                            <p>Each update is saved with a date, so you can show what was reported, when you responded and when it was fixed.</p>
                        </div>
                        <div class="ll-benefit">
                            <span class="ll-icon"><i class="fa-solid fa-bell"></i></span>
                            <h3>Less chasing</h3>
                            <p>Residents see the status themselves, so there is less need to ask for updates.</p>
                        </div>
                    </div>

                    <figure class="ll-dashboard">
                        <div class="ll-dash-card">
                            <div class="ll-dash-top">
                                <strong>Issues in your residence</strong>
                                <div class="ll-counts">
                                    <span class="ll-count ll-count-open">Open <b>5</b></span>
                                    <span class="ll-count ll-count-assigned">Assigned <b>2</b></span>
                                    <span class="ll-count ll-count-progress">In progress <b>3</b></span>
                                </div>
                            </div>
                            <div class="ll-row ll-row-urgent">
                                <div><strong>No hot water</strong><small>Block M showers</small></div>
                                <span class="ll-pill ll-pill-urgent">Urgent</span>
                            </div>
                            <div class="ll-row">
                                <div><strong>Broken door handle</strong><small>Room T12</small></div>
                                <span class="ll-pill ll-pill-assigned">Assigned</span>
                            </div>
                            <div class="ll-row">
                                <div><strong>Leaking tap</strong><small>Block M kitchen</small></div>
                                <span class="ll-pill ll-pill-progress">In progress</span>
                            </div>
                        </div>
                    </figure>

                </div>

            </div>
        </section>

        <section id="about" class="about">

            <div class="about-container">

                <img src="images/issues.png" width="400" height="400"
                    alt="Example dark-mode group chat where repair requests are reported and go unanswered"
                    loading="lazy">

                <div class="about-text">
                    <span class="about-label">ABOUT US</span>
                    <h2>We make sure every repair request gets seen.</h2>

                    <p>We believe asking for a repair should be simple, and knowing it has been heard should never be a guess. Where you live shapes how you sleep, study and feel, and the things that break there deserve a real answer.</p>
                    <p>ResiReport was built to change that. We give residents a clear way to report a problem, and landlords a clear view of everything that needs attention, so neither side has to guess.</p>
                    <p class="about-mission">Our mission: a home that works, for everyone who lives in it.</p>
                    <ul class="mission-cards">

                        <li class="mission-card">
                            <span class="mission-icon"><i class="fa-solid fa-shield-halved"></i></span>
                            <h3>Accountability</h3>
                            <p>Ensuring every reported issue is tracked, addressed and followed through.</p>
                        </li>

                        <li class="mission-card">
                            <span class="mission-icon"><i class="fa-solid fa-magnifying-glass"></i></span>
                            <h3>Clarity</h3>
                            <p>Making maintenance reporting and communication simple and transparent.</p>
                        </li>

                        <li class="mission-card">
                            <span class="mission-icon"><i class="fa-solid fa-hand-holding-heart"></i></span>
                            <h3>Care</h3>
                            <p>Prioritising student well-being through better living environments.</p>
                        </li>

                    </ul>
                </div>

            </div>
        </section>

        <!-- Call to action -->
        <section id="join-us" class="cta">

            <h2>Ready to try ResiReport?</h2>
            <p class="cta-lead">Create a free account in under a minute.</p>

            <div class="cta-buttons">
                <a href="frontend/auth/register-landlord.php" class="cta-btn cta-btn-primary">Register now</a>
                <a href="frontend/auth/login.php" class="cta-btn cta-btn-outline">Login</a>
            </div>

        </section>

    </main>

    <footer class="site-footer">

        <div class="container">

            <div class="footer-grid">

                <div class="footer-brand">
                    <a href="index.php" class="footer-logo">
                        <img src="images/logo-footer.png" alt="ResiReport" width="150" height="30">
                    </a>
                    <p>A web-based maintenance management platform that connects residents and landlords to report, track and resolve maintenance issues efficiently.</p>
                    <div class="footer-socials">
                        <a href="#" aria-label="Facebook">
                            <i class="fa-brands fa-square-facebook"></i>
                        </a>

                        <a href="#" aria-label="Instagram">
                            <i class="fa-brands fa-instagram"></i>
                        </a>

                        <a href="#" aria-label="X">
                            <i class="fa-brands fa-square-x-twitter"></i>
                        </a>

                        <a href="#" aria-label="TikTok">
                            <i class="fa-brands fa-tiktok"></i>
                        </a>
                    </div>
                </div>

                <nav class="footer-col" aria-label="Navigation">
                    <h3>Navigation</h3>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="index.php#features">Features</a></li>
                        <li><a href="index.php#landlords">For Landlords</a></li>
                        <li><a href="index.php#about">About</a></li>
                    </ul>
                </nav>

                <nav class="footer-col" aria-label="Account">
                    <h3>Account</h3>
                    <ul>
                        <li><a href="frontend/auth/login.php">Login</a></li>
                        <li><a href="frontend/auth/register-landlord.php">Register</a></li>
                    </ul>
                </nav>

                <nav class="footer-col" aria-label="Support">
                    <h3>Support</h3>
                    <ul>
                        <li><a href="frontend/pages/contact.php">Contact Us</a></li>
                        <li><a href="frontend/pages/contact.php#faq">FAQ's</a></li>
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

    <script src="js/toggle.js"></script>
</body>

</html>