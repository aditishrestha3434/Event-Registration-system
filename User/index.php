<?php
// ============================================================
// SmartEvents - Homepage
// ============================================================

// Start session
session_start();

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);

// Connect to database
include '../config/db.php';


// ============================================================
// Fetch the next 3 upcoming events
// ============================================================

$preview_result = mysqli_query(
    $conn,
    "SELECT *,
    (capacity - (
        SELECT COUNT(*)
        FROM registrations
        WHERE registrations.event_id = events.id
    )) AS seats_left
    FROM events
    WHERE event_date >= CURDATE()
    ORDER BY event_date ASC
    LIMIT 3"
);


// ============================================================
// Fetch website statistics
// ============================================================

$total_events = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM events"
    )
)['total'];

$total_users = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM users"
    )
)['total'];

$total_registrations = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT COUNT(*) AS total FROM registrations"
    )
)['total'];

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SmartEvents | Discover Amazing Events</title>

    <!-- Font Awesome -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
    >

    <style>

        /* =====================================================
           GLOBAL
        ===================================================== */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'calibri', sans-serif;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            background: #f5f7fb;
            color: #333;
            overflow-x: hidden;
        }


        /* =====================================================
           HEADER
        ===================================================== */

        header {
            background: rgba(15, 23, 42, 0.97);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 16px 70px;
            position: sticky;
            top: 0;
            z-index: 1000;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow:
                0 4px 20px rgba(0, 0, 0, 0.15);
        }


        /* Logo */

        .logo {
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -0.5px;
            white-space: nowrap;
        }

        .logo i {
            margin-right: 8px;
            color: #60a5fa;
        }


        /* Navigation */

        nav {
            display: flex;
            align-items: center;
        }

        nav a {
            color: #e2e8f0;

            text-decoration: none;

            margin-left: 25px;

            font-size: 15px;

            font-weight: 500;

            transition: 0.3s;
        }

        nav a:hover {
            color: #60a5fa;
        }


        /* =====================================================
           HERO SECTION
        ===================================================== */

        .hero {

            min-height: 570px;

            padding: 100px 8% 90px;

            display: flex;
            flex-direction: column;

            justify-content: center;
            align-items: center;

            text-align: center;

            position: relative;

            overflow: hidden;

            /*
                Your uploaded event/stage image.
                Make sure the image is located at:

                assets/images/event-hero.png
            */

            background:
                linear-gradient(
                    90deg,
                    rgba(3, 7, 35, 0.92),
                    rgba(8, 15, 65, 0.65),
                    rgba(5, 10, 45, 0.90)
                ),
                url("assets/images/event-hero.png");

            background-size: cover;

            background-position: center;

            background-repeat: no-repeat;
        }


        /* Blue glow */

        .hero::before {

            content: "";

            position: absolute;

            width: 500px;
            height: 500px;

            background: #2563eb;

            opacity: 0.16;

            filter: blur(120px);

            border-radius: 50%;

            top: -200px;
            left: -100px;
        }


        /* Purple glow */

        .hero::after {

            content: "";

            position: absolute;

            width: 450px;
            height: 450px;

            background: #7c3aed;

            opacity: 0.13;

            filter: blur(120px);

            border-radius: 50%;

            bottom: -250px;
            right: -100px;
        }


        .hero > * {
            position: relative;
            z-index: 2;
        }


        /* Hero heading */

        .hero h1 {

            color: white;

            font-size: 52px;

            line-height: 1.15;

            max-width: 850px;

            margin-bottom: 20px;

            font-weight: 800;

            letter-spacing: -1px;

            text-shadow:
                0 3px 15px rgba(0, 0, 0, 0.7);
        }


        .hero h1 span {
            color: #60a5fa;
        }


        /* Hero description */

        .hero p {

            color: #dbeafe;

            font-size: 18px;

            line-height: 1.7;

            max-width: 680px;

            margin: 0 auto 35px;
        }


        /* =====================================================
           SEARCH BOX
        ===================================================== */

        .search-box {

            width: 100%;

            max-width: 650px;

            display: flex;

            padding: 6px;

            background: rgba(255, 255, 255, 0.12);

            backdrop-filter: blur(12px);

            -webkit-backdrop-filter: blur(12px);

            border: 1px solid rgba(255, 255, 255, 0.25);

            border-radius: 14px;

            box-shadow:
                0 15px 40px rgba(0, 0, 0, 0.30);
        }


        .search-box input {

            flex: 1;

            width: auto;

            padding: 16px 20px;

            border: none;

            outline: none;

            background: rgba(255, 255, 255, 0.96);

            color: #1e293b;

            border-radius: 9px 0 0 9px;

            font-size: 16px;
        }


        .search-box input::placeholder {
            color: #64748b;
        }


        .search-box button {

            min-width: 65px;

            padding: 15px 22px;

            border: none;

            background: #2563eb;

            color: white;

            cursor: pointer;

            border-radius: 0 9px 9px 0;

            font-size: 17px;

            transition: 0.3s;
        }


        .search-box button:hover {

            background: #3b82f6;

            transform: scale(1.03);
        }


        /* =====================================================
           HERO BUTTONS
        ===================================================== */

        .hero-buttons {

            margin-top: 28px;

            display: flex;

            justify-content: center;

            gap: 15px;
        }


        .btn-primary,
        .btn-outline {

            display: inline-flex;

            align-items: center;

            justify-content: center;

            gap: 8px;

            padding: 14px 28px;

            border-radius: 10px;

            text-decoration: none;

            font-weight: 700;

            transition: 0.3s;
        }


        .btn-primary {

            background: #2563eb;

            color: white;

            box-shadow:
                0 8px 25px rgba(37, 99, 235, 0.4);
        }


        .btn-primary:hover {

            background: #3b82f6;

            transform: translateY(-3px);
        }


        .btn-outline {

            border: 2px solid rgba(255, 255, 255, 0.7);

            color: white;

            background: rgba(255, 255, 255, 0.08);

            backdrop-filter: blur(5px);
        }


        .btn-outline:hover {

            background: white;

            color: #1e3a8a;

            transform: translateY(-3px);
        }


        /* =====================================================
           STATS
        ===================================================== */

        .stats-bar {

            background:
                linear-gradient(
                    135deg,
                    #0f172a,
                    #172554,
                     
                    #1e3a8a
                );

            color: white;

            display: flex;

            justify-content: center;

            gap: 0;

            padding: 30px 20px;

            flex-wrap: wrap;
        }


        .stats-bar .stat {

            text-align: center;

            min-width: 220px;

            padding: 10px 30px;

            position: relative;
        }


        .stats-bar .stat:not(:last-child)::after {

            content: "";

            position: absolute;

            right: 0;

            top: 15%;

            height: 70%;

            width: 1px;

            background: rgba(255, 255, 255, 0.15);
        }


        .stats-bar .stat h2 {

            font-size: 34px;

            color: #60a5fa;

            font-weight: 800;
        }


        .stats-bar .stat p {

            font-size: 13px;

            color: #cbd5f5;

            text-transform: uppercase;

            letter-spacing: 0.08em;

            margin-top: 5px;
        }


        /* =====================================================
           FEATURES
        ===================================================== */

        .features {

            padding: 75px 8%;

            text-align: center;

            background: #f8fafc;
        }


        .features h2 {

            font-size: 30px;

            color: #1e3a8a;

            margin-bottom: 10px;
        }


        .features > p {

            color: #64748b;

            margin-bottom: 45px;

            font-size: 16px;
        }


        .feature-grid {

            display: grid;

            grid-template-columns:
                repeat(auto-fit, minmax(220px, 1fr));

            gap: 30px;
        }


        .feature-card {

            background: white;

            padding: 32px 22px;

            border-radius: 16px;

            box-shadow:
                0 10px 30px rgba(15, 23, 42, 0.06);

            border: 1px solid #e2e8f0;

            transition: 0.35s;
        }


        .feature-card:hover {

            transform: translateY(-8px);

            box-shadow:
                0 20px 40px rgba(37, 99, 235, 0.12);

            border-color: #bfdbfe;
        }


        .feature-card i {

            font-size: 30px;

            color: #2563eb;

            background: #dbeafe;

            width: 65px;
            height: 65px;

            border-radius: 50%;

            display: flex;

            align-items: center;

            justify-content: center;

            margin: 0 auto 18px auto;
        }


        .feature-card h3 {

            color: #1e3a8a;

            margin-bottom: 10px;

            font-size: 18px;
        }


        .feature-card p {

            color: #64748b;

            font-size: 14px;

            line-height: 1.7;
        }


        /* =====================================================
           UPCOMING EVENTS TITLE
        ===================================================== */

        .section-title {

            width: 90%;

            margin: 0 auto;

            display: flex;

            justify-content: space-between;

            align-items: center;

            padding-top: 65px;

            padding-bottom: 5px;
        }


        .section-title h2 {

            color: #1e3a8a;

            font-size: 28px;
        }


        .section-title a {

            color: #2563eb;

            text-decoration: none;

            font-weight: bold;

            border: 2px solid #2563eb;

            padding: 9px 20px;

            border-radius: 8px;

            transition: 0.3s;
        }


        .section-title a:hover {

            background: #2563eb;

            color: white;
        }


        /* =====================================================
           EVENTS
        ===================================================== */

        .events {

            width: 90%;

            margin: 25px auto 40px;

            display: grid;

            grid-template-columns:
                repeat(auto-fit, minmax(320px, 1fr));

            gap: 30px;
        }


        .event-card {

            background: white;

            border-radius: 18px;

            overflow: hidden;

            box-shadow:
                0 8px 30px rgba(15, 23, 42, 0.08);

            transition: 0.35s;

            border: 1px solid #e2e8f0;
        }


        .event-card:hover {

            transform: translateY(-8px);

            box-shadow:
                0 20px 40px rgba(37, 99, 235, 0.15);
        }


        .event-card img {

            width: 100%;

            height: 210px;

            object-fit: cover;

            transition: 0.4s;
        }


        .event-card:hover img {

            transform: scale(1.04);
        }


        .content {

            padding: 22px;
        }


        .content h2 {

            margin: 0 0 14px 0;

            color: #1e3a8a;

            font-size: 19px;
        }


        .content p {

            display: flex;

            align-items: center;

            gap: 8px;

            margin: 9px 0;

            color: #64748b;

            font-size: 14px;
        }


        .content p i {

            color: #2563eb;

            width: 16px;
        }


        /* =====================================================
           EVENT BUTTONS
        ===================================================== */

        .buttons {

            display: flex;

            justify-content: space-between;

            gap: 10px;

            margin-top: 22px;
        }


        .details,
        .register {

            width: 48%;

            padding: 12px;

            border-radius: 8px;

            text-decoration: none;

            text-align: center;

            font-weight: bold;

            transition: 0.3s;
        }


        .details {

            border: 2px solid #2563eb;

            color: #2563eb;
        }


        .details:hover {

            background: #2563eb;

            color: white;
        }


        .register {

            background: #2563eb;

            color: white;
        }


        .register:hover {

            background: #1e40af;
        }


        /* =====================================================
           CTA
        ===================================================== */

        .cta {

            position: relative;

            overflow: hidden;

            background:
                linear-gradient(
                    135deg,
                    #2563eb,
                    #1e3a8a
                );

            color: white;

            text-align: center;

            padding: 70px 8%;

            margin-top: 60px;
        }


        .cta::before {

            content: "";

            position: absolute;

            width: 300px;
            height: 300px;

            background: rgba(255,255,255,0.08);

            border-radius: 50%;

            top: -150px;
            left: -100px;
        }


        .cta h2 {

            position: relative;

            z-index: 2;

            font-size: 30px;

            margin-bottom: 14px;
        }


        .cta p {

            position: relative;

            z-index: 2;

            color: #dbeafe;

            margin-bottom: 28px;
        }


        .cta a {

            position: relative;

            z-index: 2;

            display: inline-block;

            background: white;

            color: #1e3a8a;

            padding: 14px 30px;

            border-radius: 9px;

            text-decoration: none;

            font-weight: 700;

            transition: 0.3s;
        }


        .cta a:hover {

            background: #60a5fa;

            color: white;

            transform: translateY(-3px);
        }


        /* =====================================================
           FOOTER
        ===================================================== */

        footer {

            background: #0f172a;

            color: #cbd5f5;

            padding: 45px 8% 20px;
        }


        .footer-grid {

            display: flex;

            justify-content: space-between;

            flex-wrap: wrap;

            gap: 40px;

            margin-bottom: 28px;
        }


        .footer-col {

            max-width: 300px;
        }


        .footer-col h3 {

            color: white;

            margin-bottom: 14px;

            font-size: 17px;
        }


        .footer-col p,
        .footer-col a {

            color: #94a3b8;

            text-decoration: none;

            font-size: 14px;

            display: block;

            margin-bottom: 9px;

            line-height: 1.6;

            transition: 0.3s;
        }


        .footer-col a:hover {

            color: #60a5fa;
        }


        .footer-col i {

            margin-right: 6px;

            color: #60a5fa;
        }


        .footer-bottom {

            border-top: 1px solid #1e293b;

            padding-top: 18px;

            text-align: center;

            font-size: 13px;

            color: #64748b;
        }


        /* =====================================================
           RESPONSIVE
        ===================================================== */

        @media (max-width: 768px) {

            /* Header */

            header {

                flex-direction: column;

                gap: 15px;

                padding: 18px 20px;
            }


            nav {

                display: flex;

                flex-wrap: wrap;

                justify-content: center;

                gap: 5px;
            }


            nav a {

                margin: 6px 8px;

                font-size: 14px;
            }


            /* Hero */

            .hero {

                min-height: 600px;

                padding: 80px 20px;

                background-position: center;
            }


            .hero h1 {

                font-size: 36px;

                line-height: 1.2;
            }


            .hero p {

                font-size: 16px;

                line-height: 1.6;
            }


            /* Search */

            .search-box {

                max-width: 95%;
            }


            .search-box input {

                width: auto;

                margin-bottom: 0;

                border-radius: 9px 0 0 9px;
            }


            .search-box button {

                width: auto;

                border-radius: 0 9px 9px 0;
            }


            /* Buttons */

            .hero-buttons {

                flex-direction: column;

                width: 95%;
            }


            .btn-primary,
            .btn-outline {

                width: 100%;
            }


            /* Stats */

            .stats-bar {

                padding: 25px 10px;
            }


            .stats-bar .stat {

                min-width: 50%;

                padding: 12px;
            }


            .stats-bar .stat:not(:last-child)::after {

                display: none;
            }


            .stats-bar .stat h2 {

                font-size: 28px;
            }


            /* Section */

            .section-title {

                flex-direction: column;

                gap: 15px;

                text-align: center;

                padding-top: 45px;
            }


            /* Events */

            .events {

                width: 92%;

                grid-template-columns: 1fr;
            }


            /* Footer */

            .footer-grid {

                flex-direction: column;
            }

        }


        /* =====================================================
           SMALL MOBILE
        ===================================================== */

        @media (max-width: 480px) {

            .logo {

                font-size: 22px;
            }


            .hero {

                min-height: 620px;

                padding: 70px 15px;
            }


            .hero h1 {

                font-size: 31px;
            }


            .hero p {

                font-size: 15px;
            }


            .search-box {

                padding: 5px;
            }


            .search-box input {

                font-size: 14px;

                padding: 14px 12px;
            }


            .search-box button {

                min-width: 52px;

                padding: 14px;
            }


            .stats-bar .stat {

                min-width: 100%;
            }


            .feature-grid {

                grid-template-columns: 1fr;
            }


            .buttons {

                flex-direction: column;
            }


            .details,
            .register {

                width: 100%;
            }

        }

    </style>

</head>


<body>


<!-- =========================================================
     HEADER
========================================================= -->

<header>

    <div class="logo">

        <i class="fa-solid fa-calendar-days"></i>

        SmartEvents

    </div>


    <nav>

        <a href="index.php">
            Home
        </a>

        <a href="event.php">
            Events
        </a>


        <?php if ($is_logged_in): ?>

            <a href="myregistration.php">
                My Registration
            </a>

            <a href="profile.php">
                Profile
            </a>

            <a href="logout.php">
                Logout
            </a>

        <?php else: ?>

            <a href="login.php">
                Login
            </a>

            <a href="registration.php">
                Register
            </a>

        <?php endif; ?>

    </nav>

</header>



<!-- =========================================================
     HERO
========================================================= -->

<section class="hero">


    <h1>

        Discover Events.<br>

        <span>Create Memories.</span>

    </h1>


    <p>

        Find and register for amazing events happening around you.
        Workshops, seminars, hackathons and more — all in one place.

    </p>


    <!-- Search -->

    <form
        action="event.php"
        method="GET"
        class="search-box"
    >

        <input
            type="text"
            name="search"
            placeholder="Search for events..."
            autocomplete="off"
        >


        <button
            type="submit"
            aria-label="Search events"
        >

            <i class="fa-solid fa-magnifying-glass"></i>

        </button>

    </form>


    <!-- Hero buttons -->

    <?php if (!$is_logged_in): ?>

        <div class="hero-buttons">

            <a
                href="event.php"
                class="btn-primary"
            >

                <i class="fa-solid fa-calendar-days"></i>

                Explore Events

            </a>


            

            </a>

        </div>

    <?php endif; ?>


</section>



<!-- =========================================================
     STATISTICS
========================================================= -->

<div class="stats-bar">


    <div class="stat">

        <h2>
            <?php echo $total_events; ?>+
        </h2>

        <p>
            Events Hosted
        </p>

    </div>


    <div class="stat">

        <h2>
            <?php echo $total_users; ?>+
        </h2>

        <p>
            Registered Users
        </p>

    </div>


    <div class="stat">

        <h2>
            <?php echo $total_registrations; ?>+
        </h2>

        <p>
            Registrations Made
        </p>

    </div>


</div>



<!-- =========================================================
     FEATURES
========================================================= -->

<section class="features">


    <h2>
        Why Choose SmartEvents?
    </h2>


    <p>
        Everything you need to discover and join events,
        in one simple platform.
    </p>


    <div class="feature-grid">


        <!-- Feature 1 -->

        <div class="feature-card">

            <i class="fa-solid fa-bolt"></i>

            <h3>
                Instant Registration
            </h3>

            <p>
                Register for any event in just a few clicks.
                No paperwork, no waiting.
            </p>

        </div>


        <!-- Feature 2 -->

        <div class="feature-card">

            <i class="fa-solid fa-calendar-check"></i>

            <h3>
                Wide Range of Events
            </h3>

            <p>
                From workshops to hackathons to seminars —
                find events that match your interests.
            </p>

        </div>


        <!-- Feature 3 -->

        <div class="feature-card">

            <i class="fa-solid fa-shield-halved"></i>

            <h3>
                Secure & Reliable
            </h3>

            <p>
                Your data is safely stored, and your
                registrations are always up to date.
            </p>

        </div>


        <!-- Feature 4 -->

        <div class="feature-card">

            <i class="fa-solid fa-bell"></i>

            <h3>
                Stay Updated
            </h3>

            <p>
                Track all your registrations and event
                status from your personal dashboard.
            </p>

        </div>


    </div>

</section>



<!-- =========================================================
     UPCOMING EVENTS TITLE
========================================================= -->

<div class="section-title">


    <h2>

        <i class="fa-solid fa-calendar-days"></i>

        Upcoming Events

    </h2>


    <a href="event.php">

        View All

        <i class="fa-solid fa-arrow-right"></i>

    </a>


</div>



<!-- =========================================================
     UPCOMING EVENTS
========================================================= -->

<section class="events">


    <?php if (mysqli_num_rows($preview_result) === 0): ?>


        <p
            style="
                grid-column:1/-1;
                text-align:center;
                color:#64748b;
                padding:50px;
            "
        >

            <i
                class="fa-regular fa-calendar-xmark"
                style="
                    font-size:35px;
                    color:#94a3b8;
                    display:block;
                    margin-bottom:15px;
                "
            ></i>

            No upcoming events right now.
            Please check back later.

        </p>


    <?php else: ?>


        <?php while ($event = mysqli_fetch_assoc($preview_result)): ?>


            <div class="event-card">


                <!-- Event image -->

                <img
                    src="<?php echo htmlspecialchars($event['image_url']); ?>"
                    alt="<?php echo htmlspecialchars($event['event_name']); ?>"
                >


                <div class="content">


                    <!-- Event name -->

                    <h2>

                        <?php
                        echo htmlspecialchars(
                            $event['event_name']
                        );
                        ?>

                    </h2>


                    <!-- Date -->

                    <p>

                        <i class="fa-regular fa-calendar"></i>

                        <?php
                        echo date(
                            "j F Y",
                            strtotime($event['event_date'])
                        );
                        ?>

                    </p>


                    <!-- Time -->

                    <p>

                        <i class="fa-regular fa-clock"></i>

                        <?php
                        echo date(
                            "g:i A",
                            strtotime($event['event_time'])
                        );
                        ?>

                    </p>


                    <!-- Venue -->

                    <p>

                        <i class="fa-solid fa-location-dot"></i>

                        <?php
                        echo htmlspecialchars(
                            $event['venue']
                        );
                        ?>

                    </p>


                    <!-- Buttons -->

                    <div class="buttons">


                        <!-- Details -->

                        <a
                            href="eventdetail.php?id=<?php echo $event['id']; ?>"
                            class="details"
                        >

                           
                            Details

                        </a>


                        <!-- Register -->

                        <?php if ($is_logged_in): ?>


                            <a
                                href="registerevent.php?event_id=<?php echo $event['id']; ?>"
                                class="register"
                            >

                                <i class="fa-solid fa-ticket"></i>

                                Register

                            </a>


                        <?php else: ?>


                            <a
                                href="login.php"
                                class="register"
                            >

                              

                                Login to Register

                            </a>


                        <?php endif; ?>


                    </div>


                </div>


            </div>


        <?php endwhile; ?>


    <?php endif; ?>


</section>






<!-- =========================================================
     FOOTER
========================================================= -->

<footer>


    <div class="footer-grid">


        <!-- About -->

        <div class="footer-col">

            <h3>

                <i class="fa-solid fa-calendar-days"></i>

                SmartEvents

            </h3>


            <p>

                A simple event registration platform
                built for students and communities.

            </p>

        </div>


        <!-- Quick links -->

        <div class="footer-col">

            <h3>
                Quick Links
            </h3>


            <a href="index.php">

                <i class="fa-solid fa-angle-right"></i>

                Home

            </a>


            <a href="event.php">

                <i class="fa-solid fa-angle-right"></i>

                Events

            </a>


            <?php if (!$is_logged_in): ?>


                <a href="login.php">

                    <i class="fa-solid fa-angle-right"></i>

                    Login

                </a>


                <a href="registration.php">

                    <i class="fa-solid fa-angle-right"></i>

                    Register

                </a>


            <?php endif; ?>

        </div>


        <!-- Contact -->

        <div class="footer-col">

            <h3>
                Contact
            </h3>


            <p>

                <i class="fa-solid fa-envelope"></i>

                smartevents.com

            </p>


            <p>

                <i class="fa-solid fa-location-dot"></i>

                Kathmandu, Nepal

            </p>

        </div>


    </div>





</body>

</html>