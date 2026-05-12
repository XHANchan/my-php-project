<?php require 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penguin University | Excellence in Education</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=DM+Sans:wght@300;400;500&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --navy: #001a4d;
            --blue: #003087;
            --sky: #00b0ff;
            --gold: #f0b429;
            --cream: #f9f5ef;
            --white: #ffffff;
            --text: #1a1a2e;
            --muted: #6b7280;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            color: var(--text);
            background: var(--white);
            overflow-x: hidden;
        }

        /* ── TOP BAR ── */
        .top-bar {
            background: var(--navy);
            color: rgba(255, 255, 255, .75);
            font-size: .8rem;
            letter-spacing: .04em;
            padding: 8px 0;
            border-bottom: 1px solid rgba(255, 255, 255, .08);
        }

        .top-bar strong {
            color: var(--sky);
        }

        .top-bar i {
            color: var(--gold);
            margin-right: 5px;
        }

        /* ── NAVBAR ── */
        .main-nav {
            background: var(--blue);
            padding: 14px 0;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 20px rgba(0, 0, 0, .3);
        }

        .main-nav .navbar-brand {
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--white) !important;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .main-nav .navbar-brand img {
            height: 42px;
        }

        .main-nav .nav-link {
            color: rgba(255, 255, 255, .8) !important;
            font-size: .85rem;
            font-weight: 500;
            letter-spacing: .1em;
            text-transform: uppercase;
            padding: 8px 18px !important;
            border-radius: 4px;
            transition: all .2s;
        }

        .main-nav .nav-link:hover {
            color: var(--white) !important;
            background: rgba(255, 255, 255, .1);
        }

        .main-nav .nav-link.enroll-nav {
            background: var(--sky);
            color: var(--white) !important;
            margin-left: 8px;
        }

        .main-nav .nav-link.enroll-nav:hover {
            background: #009de0;
        }

        /* ── HERO ── */
        .hero {
            background: linear-gradient(135deg, var(--navy) 0%, var(--blue) 55%, #0a4a8f 100%);
            min-height: 92vh;
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
        }

        /* geometric accent shapes */
        .hero::before {
            content: '';
            position: absolute;
            top: -120px;
            right: -120px;
            width: 600px;
            height: 600px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(0, 176, 255, .15) 0%, transparent 70%);
            pointer-events: none;
        }

        .hero::after {
            content: '';
            position: absolute;
            bottom: -80px;
            left: -80px;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(240, 180, 41, .08) 0%, transparent 70%);
            pointer-events: none;
        }

        .hero-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            align-items: center;
            position: relative;
            z-index: 2;
            padding: 80px 0;
        }

        .hero-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(240, 180, 41, .15);
            border: 1px solid rgba(240, 180, 41, .3);
            color: var(--gold);
            font-size: .75rem;
            font-weight: 600;
            letter-spacing: .15em;
            text-transform: uppercase;
            padding: 6px 16px;
            border-radius: 20px;
            margin-bottom: 24px;
        }

        .hero h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.8rem, 5vw, 4.2rem);
            font-weight: 900;
            line-height: 1.1;
            color: var(--white);
            margin-bottom: 24px;
        }

        .hero h1 span {
            color: var(--sky);
        }

        .hero-desc {
            font-size: 1rem;
            line-height: 1.75;
            color: rgba(255, 255, 255, .7);
            margin-bottom: 40px;
            max-width: 440px;
        }

        .hero-actions {
            display: flex;
            gap: 14px;
            flex-wrap: wrap;
        }

        .btn-enroll {
            background: var(--sky);
            color: var(--white);
            font-weight: 600;
            font-size: .95rem;
            padding: 14px 36px;
            border-radius: 6px;
            border: none;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all .25s;
            letter-spacing: .02em;
        }

        .btn-enroll:hover {
            background: #009de0;
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0, 176, 255, .35);
        }

        .btn-outline-hero {
            background: transparent;
            color: var(--white);
            font-weight: 500;
            font-size: .95rem;
            padding: 14px 32px;
            border-radius: 6px;
            border: 1.5px solid rgba(255, 255, 255, .35);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all .25s;
        }

        .btn-outline-hero:hover {
            border-color: rgba(255, 255, 255, .7);
            color: var(--white);
            background: rgba(255, 255, 255, .08);
        }

        /* stats bar inside hero */
        .hero-stats {
            display: flex;
            gap: 40px;
            margin-top: 50px;
            padding-top: 40px;
            border-top: 1px solid rgba(255, 255, 255, .12);
        }

        .stat-item {}

        .stat-num {
            font-family: 'Playfair Display', serif;
            font-size: 2rem;
            font-weight: 700;
            color: var(--white);
            display: block;
        }

        .stat-label {
            font-size: .75rem;
            color: rgba(255, 255, 255, .5);
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        /* hero image side */
        .hero-visual {
            position: relative;
            display: flex;
            justify-content: center;
            align-items: flex-end;
        }

        .hero-img-wrap {
            position: relative;
            width: 100%;
            max-width: 520px;
        }

        .hero-img-wrap img {
            width: 100%;
            height: auto;
            display: block;
            filter: drop-shadow(0 20px 40px rgba(0, 0, 0, .5));
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-14px);
            }
        }

        /* floating badge */
        .float-badge {
            position: absolute;
            background: var(--white);
            border-radius: 12px;
            padding: 12px 18px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, .2);
            display: flex;
            align-items: center;
            gap: 10px;
            animation: float 6s ease-in-out infinite;
        }

        .float-badge.badge-1 {
            top: 10%;
            left: -30px;
            animation-delay: -2s;
        }

        .float-badge.badge-2 {
            bottom: 20%;
            right: -20px;
            animation-delay: -4s;
        }

        .float-badge .badge-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
        }

        .float-badge .badge-icon.blue {
            background: #e8f4ff;
            color: var(--blue);
        }

        .float-badge .badge-icon.gold {
            background: #fff8e6;
            color: #d4960a;
        }

        .float-badge .badge-text strong {
            display: block;
            font-size: .85rem;
            color: var(--text);
            font-weight: 600;
        }

        .float-badge .badge-text span {
            font-size: .72rem;
            color: var(--muted);
        }

        /* ── SECTION SHARED ── */
        .section-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: .72rem;
            font-weight: 700;
            letter-spacing: .2em;
            text-transform: uppercase;
            color: var(--sky);
            margin-bottom: 12px;
        }

        .section-label::before {
            content: '';
            display: inline-block;
            width: 24px;
            height: 2px;
            background: var(--sky);
        }

        .section-title {
            font-family: 'Playfair Display', serif;
            font-size: clamp(1.9rem, 3vw, 2.6rem);
            font-weight: 700;
            color: var(--navy);
            line-height: 1.2;
        }

        /* ── PROGRAMS ── */
        .programs-section {
            background: var(--cream);
            padding: 100px 0;
        }

        .prog-card {
            background: var(--white);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 2px 12px rgba(0, 0, 0, .07);
            transition: transform .3s, box-shadow .3s;
            height: 100%;
            border: none;
        }

        .prog-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 16px 40px rgba(0, 0, 0, .12);
        }

        .prog-card-img {
            height: 200px;
            object-fit: cover;
            width: 100%;
        }

        .prog-card-body {
            padding: 28px;
        }

        .prog-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 16px;
        }

        .prog-card h5 {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--navy);
            margin-bottom: 10px;
        }

        .prog-card p {
            font-size: .9rem;
            color: var(--muted);
            line-height: 1.7;
            margin-bottom: 20px;
        }

        .prog-link {
            font-size: .85rem;
            font-weight: 600;
            color: var(--blue);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: gap .2s;
        }

        .prog-link:hover {
            gap: 10px;
            color: var(--sky);
        }

        /* ── WHY US STRIP ── */
        .why-strip {
            background: var(--blue);
            padding: 70px 0;
        }

        .why-item {
            text-align: center;
            padding: 20px;
        }

        .why-item .why-icon {
            font-size: 2rem;
            color: var(--sky);
            margin-bottom: 12px;
            display: block;
        }

        .why-item h6 {
            font-family: 'Playfair Display', serif;
            font-size: 1rem;
            color: var(--white);
            font-weight: 700;
            margin-bottom: 6px;
        }

        .why-item p {
            font-size: .82rem;
            color: rgba(255, 255, 255, .6);
            line-height: 1.6;
            margin: 0;
        }

        /* ── FOOTER ── */
        .site-footer {
            background: var(--navy);
            color: rgba(255, 255, 255, .6);
            padding: 60px 0 28px;
            font-size: .87rem;
        }

        .site-footer h6 {
            font-family: 'Playfair Display', serif;
            color: var(--white);
            font-size: 1rem;
            margin-bottom: 18px;
            font-weight: 700;
        }

        .site-footer a {
            color: rgba(255, 255, 255, .55);
            text-decoration: none;
            display: block;
            margin-bottom: 8px;
            transition: color .2s;
        }

        .site-footer a:hover {
            color: var(--sky);
        }

        .footer-brand {
            font-family: 'Playfair Display', serif;
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--white);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .footer-brand img {
            height: 36px;
        }

        .footer-divider {
            border-color: rgba(255, 255, 255, .1);
            margin: 40px 0 24px;
        }

        .footer-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
        }

        .social-links {
            display: flex;
            gap: 10px;
        }

        .social-links a {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            background: rgba(255, 255, 255, .08);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: rgba(255, 255, 255, .6) !important;
            font-size: .95rem;
            transition: background .2s, color .2s;
        }

        .social-links a:hover {
            background: var(--sky);
            color: var(--white) !important;
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 991px) {
            .hero-grid {
                grid-template-columns: 1fr;
                gap: 40px;
                text-align: center;
            }

            .hero-desc {
                margin-left: auto;
                margin-right: auto;
            }

            .hero-actions {
                justify-content: center;
            }

            .hero-stats {
                justify-content: center;
            }

            .hero-visual {
                display: none;
            }
        }

        @media (max-width: 576px) {
            .hero-stats {
                gap: 24px;
            }

            .stat-num {
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<body>

    <!-- TOP BAR -->
    <div class="top-bar">
        <div class="container">
            <div class="row align-items-center text-center text-md-start g-0">
                <div class="col-md-4 mb-1 mb-md-0"><i class="bi bi-telephone-fill"></i> <strong>+63
                        909-582-1194</strong></div>
                <div class="col-md-4 mb-1 mb-md-0"><i class="bi bi-envelope-fill"></i>
                    <strong>support@penguinuniversity.com</strong></div>
                <div class="col-md-4 text-md-end"><i class="bi bi-geo-alt-fill"></i> General Santos City, Philippines
                </div>
            </div>
        </div>
    </div>

    <!-- NAVBAR -->
    <nav class="main-nav navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="penguin.png" alt="Logo">
                Penguin University
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMain">
                <ul class="navbar-nav ms-auto align-items-lg-center">
                    <li class="nav-item"><a class="nav-link" href="#">About</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Programs</a></li>
                    <li class="nav-item"><a class="nav-link" href="#">Admissions</a></li>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link enroll-nav" href="enroll.php">Enroll Now</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- HERO -->
    <section class="hero">
        <div class="container">
            <div class="hero-grid">

                <!-- LEFT -->
                <div class="hero-left">
                    <div class="hero-eyebrow">
                        <i class="bi bi-star-fill" style="font-size:.65rem"></i>
                        No. 1 University in Region XII
                    </div>
                    <h1>Shape Your<br><span>Future</span> With<br>Us Today</h1>
                    <p class="hero-desc">
                        Penguin University is dedicated to providing accessible, world-class education — fostering a
                        community of scholars driven by purpose, innovation, and excellence.
                    </p>
                    <div class="hero-actions">
                        <a href="enroll.php" class="btn-enroll">Enroll Now <i class="bi bi-arrow-right"></i></a>
                        <a href="#programs" class="btn-outline-hero"><i class="bi bi-play-circle"></i> Explore
                            Programs</a>
                    </div>
                    <div class="hero-stats">
                        <div class="stat-item">
                            <span class="stat-num">12K+</span>
                            <span class="stat-label">Students</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-num">300+</span>
                            <span class="stat-label">Faculty</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-num">98%</span>
                            <span class="stat-label">Board Pass Rate</span>
                        </div>
                    </div>
                </div>

                <!-- RIGHT -->
                <div class="hero-visual">
                    <div class="hero-img-wrap">
                        <img src="student.png" alt="Student">

                        <div class="float-badge badge-1">
                            <div class="badge-icon blue"><i class="bi bi-trophy-fill"></i></div>
                            <div class="badge-text">
                                <strong>Award Winning</strong>
                                <span>Best University 2024</span>
                            </div>
                        </div>

                        <div class="float-badge badge-2">
                            <div class="badge-icon gold"><i class="bi bi-patch-check-fill"></i></div>
                            <div class="badge-text">
                                <strong>CHED Accredited</strong>
                                <span>Level IV Programs</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- WHY US STRIP -->
    <section class="why-strip">
        <div class="container">
            <div class="row g-0">
                <div class="col-lg-3 col-sm-6">
                    <div class="why-item">
                        <i class="bi bi-book-half why-icon"></i>
                        <h6>Quality Education</h6>
                        <p>Rigorous academic programs designed for real-world success.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="why-item">
                        <i class="bi bi-people-fill why-icon"></i>
                        <h6>Expert Faculty</h6>
                        <p>Learn from industry professionals and accomplished academics.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="why-item">
                        <i class="bi bi-building why-icon"></i>
                        <h6>Modern Facilities</h6>
                        <p>State-of-the-art labs, libraries, and learning environments.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="why-item">
                        <i class="bi bi-briefcase-fill why-icon"></i>
                        <h6>Career Support</h6>
                        <p>Dedicated placement assistance and industry partnerships.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- PROGRAMS -->
    <section class="programs-section" id="programs">
        <div class="container">
            <div class="text-center mb-5">
                <div class="section-label mx-auto" style="justify-content:center">Our Offerings</div>
                <h2 class="section-title">Academic Programs</h2>
            </div>
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="prog-card">
                        <img src="https://via.placeholder.com/400x200/003087/ffffff?text=Academics"
                            class="prog-card-img" alt="Academics">
                        <div class="prog-card-body">
                            <div class="prog-icon" style="background:#e8f4ff;color:#003087"><i
                                    class="bi bi-mortarboard-fill"></i></div>
                            <h5>Academic Excellence</h5>
                            <p>A strong academic foundation with experienced teachers, modern classrooms, and a focus on
                                student success and holistic development.</p>
                            <a href="#" class="prog-link">Learn More <i class="bi bi-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="prog-card">
                        <img src="https://via.placeholder.com/400x200/00b0ff/ffffff?text=Activities"
                            class="prog-card-img" alt="Activities">
                        <div class="prog-card-body">
                            <div class="prog-icon" style="background:#e6f9ff;color:#0093d4"><i
                                    class="bi bi-trophy-fill"></i></div>
                            <h5>Extracurricular Activities</h5>
                            <p>From sports to arts and student clubs, develop creativity, teamwork, and leadership that
                                goes beyond the four walls of a classroom.</p>
                            <a href="#" class="prog-link">Learn More <i class="bi bi-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="prog-card">
                        <img src="https://via.placeholder.com/400x200/f0b429/ffffff?text=Support" class="prog-card-img"
                            alt="Support">
                        <div class="prog-card-body">
                            <div class="prog-icon" style="background:#fff8e6;color:#d4960a"><i
                                    class="bi bi-heart-fill"></i></div>
                            <h5>Student Support</h5>
                            <p>Comprehensive guidance, counseling, and financial aid resources to ensure every student
                                feels supported and reaches their full potential.</p>
                            <a href="#" class="prog-link">Learn More <i class="bi bi-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="site-footer">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="footer-brand">
                        <img src="penguin.png" alt="Logo">
                        Penguin University
                    </div>
                    <p style="line-height:1.75;max-width:300px">Shaping the next generation of leaders, innovators, and
                        professionals in the heart of General Santos City.</p>
                </div>
                <div class="col-lg-2 col-sm-4">
                    <h6>Quick Links</h6>
                    <a href="#">About Us</a>
                    <a href="#">Programs</a>
                    <a href="enroll.php">Enrollment</a>
                    <a href="login.php">Student Portal</a>
                </div>
                <div class="col-lg-3 col-sm-4">
                    <h6>Programs</h6>
                    <a href="#">College of Business</a>
                    <a href="#">College of Engineering</a>
                    <a href="#">College of Education</a>
                    <a href="#">College of Nursing</a>
                </div>
                <div class="col-lg-3 col-sm-4">
                    <h6>Contact</h6>
                    <a href="#"><i class="bi bi-telephone me-2"></i>+63 909-582-1194</a>
                    <a href="#"><i class="bi bi-envelope me-2"></i>support@penguinuniversity.com</a>
                    <a href="#"><i class="bi bi-geo-alt me-2"></i>General Santos City, Philippines</a>
                </div>
            </div>
            <hr class="footer-divider">
            <div class="footer-bottom">
                <span>&copy; <?= date('Y') ?> Penguin University. All rights reserved.</span>
                <div class="social-links">
                    <a href="#"><i class="bi bi-facebook"></i></a>
                    <a href="#"><i class="bi bi-twitter-x"></i></a>
                    <a href="#"><i class="bi bi-instagram"></i></a>
                    <a href="#"><i class="bi bi-youtube"></i></a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>