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

        <section id="problem" class="section problem">
        </section>


        <section id="features">
        </section>

        <section id="about" class="about">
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