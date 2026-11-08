<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ResiReport</title>
    <link rel="stylesheet" href="css/styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>

<body>

    <header>

        <nav class="navbar">

            <a href="index.php" class="logo">
                <img src="images/logo.jpg" alt="logo">
            </a>

            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="index.php#features">Features</a></li>
                <li><a href="index.php#about">About Us</a></li>
                <li><a href="index.php#contact">Contact</a></li>
            </ul>

            <span class="nav-btns">
                <a href="frontend/login.php" class="btn-login">Login</a>
                <a href="frontend/register.php" class="btn-register">Register</a>
            </span>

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

                <img src="images/issues.png" width="780" height="1352"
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
        </section>

        <section id="join-us" class="cta">
        </section>

    </main>

    <footer class="site-footer">
    </footer>


</body>

</html>