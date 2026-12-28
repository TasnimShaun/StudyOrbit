
<?php
session_start();

// Redirect logged-in users to their dashboards
if (isset($_SESSION["user_id"], $_SESSION["user_role"])) {

    if ($_SESSION["user_role"] === "admin") {
        header("Location: admin/dashboard.php");
        exit;
    }

    if ($_SESSION["user_role"] === "student") {
        header("Location: student/dashboard.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>StudyOrbit | Smart Exam Revision Planner</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #f5f3ff, #eef2ff);
            color: #25213d;
        }

        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 24px 8%;
        }

        .logo {
            font-size: 27px;
            font-weight: 800;
            color: #6844d6;
        }

        .nav-text {
            color: #77718d;
            font-size: 14px;
        }

        .hero {
            max-width: 1100px;
            margin: 65px auto 0;
            padding: 20px;
            text-align: center;
        }

        .hero-badge {
            display: inline-block;
            background: #e8e0ff;
            color: #6844d6;
            padding: 9px 18px;
            border-radius: 30px;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 25px;
        }

        .hero h1 {
            font-size: 48px;
            line-height: 1.2;
            margin-bottom: 20px;
        }

        .hero h1 span {
            color: #7652df;
        }

        .hero-description {
            max-width: 600px;
            margin: auto;
            color: #77718d;
            line-height: 1.8;
            font-size: 16px;
        }

        .login-section {
            display: flex;
            justify-content: center;
            gap: 25px;
            margin: 55px auto;
            padding: 0 20px;
            flex-wrap: wrap;
        }

        .login-card {
            background: white;
            width: 340px;
            padding: 35px 30px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 12px 40px rgba(65, 45, 120, 0.08);
            transition: 0.3s;
            border: 1px solid #eee9ff;
        }

        .login-card:hover {
            transform: translateY(-7px);
            box-shadow: 0 18px 45px rgba(65, 45, 120, 0.14);
        }

        .card-icon {
            width: 75px;
            height: 75px;
            background: #eee8ff;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 35px;
            margin: 0 auto 22px;
        }

        .admin-icon {
            background: #e8efff;
        }

        .login-card h2 {
            font-size: 23px;
            margin-bottom: 12px;
        }

        .login-card p {
            color: #858095;
            font-size: 14px;
            line-height: 1.7;
            margin-bottom: 25px;
        }

        .login-button {
            display: block;
            text-decoration: none;
            background: #7652df;
            color: white;
            padding: 14px;
            border-radius: 10px;
            font-weight: bold;
            transition: 0.2s;
        }

        .login-button:hover {
            background: #5e3bc5;
        }

        .admin-button {
            background: #4267c7;
        }

        .admin-button:hover {
            background: #3152a9;
        }

        .register-text {
            text-align: center;
            color: #77718d;
            font-size: 14px;
            margin-bottom: 50px;
        }

        .register-text a {
            color: #6844d6;
            font-weight: bold;
            text-decoration: none;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #9993aa;
            font-size: 13px;
        }

        @media (max-width: 600px) {
            .navbar {
                padding: 20px 6%;
            }

            .nav-text {
                display: none;
            }

            .hero {
                margin-top: 40px;
            }

            .hero h1 {
                font-size: 34px;
            }

            .login-card {
                width: 100%;
                max-width: 360px;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <div class="logo">StudyOrbit</div>
        <div class="nav-text">Smart Exam Revision Planner</div>
    </nav>

    <section class="hero">

        <div class="hero-badge">
            YOUR SMARTER WAY TO STUDY
        </div>

        <h1>
            Plan Smarter.<br>
            <span>Achieve More.</span>
        </h1>

        <p class="hero-description">
            Organize your courses, manage study topics, generate
            personalized revision schedules and track your academic
            progress — all in one place.
        </p>

    </section>

    <section class="login-section">

        <!-- Student Login Card -->
        <div class="login-card">

            <div class="card-icon">📚</div>

            <h2>Student Portal</h2>

            <p>
                Manage your courses, organize revision topics,
                follow your study schedule and track your progress.
            </p>

            <a href="auth/student_login.php" class="login-button">
                Student Login
            </a>

        </div>

        <!-- Admin Login Card -->
        <div class="login-card">

            <div class="card-icon admin-icon">⚙️</div>

            <h2>Admin Portal</h2>

            <p>
                Manage students, course templates, academic topics
                and other StudyOrbit platform resources.
            </p>

            <a href="auth/admin_login.php"
               class="login-button admin-button">
                Admin Login
            </a>

        </div>

    </section>

    <div class="register-text">
        New to StudyOrbit?
        <a href="auth/register.php">Create a Student Account</a>
    </div>

    <footer>
        © 2026 StudyOrbit. All rights reserved.
    </footer>

</body>
</html>
