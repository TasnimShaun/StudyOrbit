
<?php

session_start();

require_once __DIR__ . "/../config/db.php";

// Check login session
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

// Only students can access this page
if ($_SESSION["user_role"] !== "student") {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$user_name = $_SESSION["user_name"];

// Get dashboard statistics
$stats_stmt = $pdo->prepare(
    "SELECT
        COUNT(DISTINCT c.id) AS total_courses,
        COUNT(t.id) AS total_topics,
        COUNT(CASE WHEN t.is_completed = 1 THEN 1 END) AS completed_topics
     FROM courses c
     LEFT JOIN topics t ON c.id = t.course_id
     WHERE c.user_id = ?"
);

$stats_stmt->execute([$user_id]);
$stats = $stats_stmt->fetch();


// Get upcoming exams
$exam_stmt = $pdo->prepare(
    "SELECT COUNT(*) AS upcoming_exams
     FROM courses
     WHERE user_id = ? AND exam_date >= CURDATE()"
);

$exam_stmt->execute([$user_id]);
$exam_stats = $exam_stmt->fetch();


// Get course list
$course_stmt = $pdo->prepare(
    "SELECT
        c.id,
        c.name,
        c.exam_date,
        c.daily_hours,
        COUNT(t.id) AS total_topics,
        COUNT(CASE WHEN t.is_completed = 1 THEN 1 END) AS completed_topics
     FROM courses c
     LEFT JOIN topics t ON c.id = t.course_id
     WHERE c.user_id = ?
     GROUP BY c.id, c.name, c.exam_date, c.daily_hours
     ORDER BY c.exam_date ASC"
);

$course_stmt->execute([$user_id]);
$courses = $course_stmt->fetchAll();

// Get upcoming exams
$exam_stmt = $pdo->prepare(
    "SELECT COUNT(*) AS upcoming_exams
     FROM courses
     WHERE user_id = ? AND exam_date >= CURDATE()"
);

$exam_stmt->execute([$user_id]);
$exam_stats = $exam_stmt->fetch();

// Get course list
$course_stmt = $pdo->prepare(
    "SELECT
        c.id,
        c.name,
        c.exam_date,
        c.daily_hours,
        COUNT(t.id) AS total_topics,
        COALESCE(SUM(t.is_completed), 0) AS completed_topics
     FROM courses c
     LEFT JOIN topics t ON c.id = t.course_id
     WHERE c.user_id = ?
     GROUP BY c.id, c.name, c.exam_date, c.daily_hours
     ORDER BY c.exam_date ASC"
);

$course_stmt->execute([$user_id]);
$courses = $course_stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Student Dashboard | StudyOrbit</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f5f6fc;
            color: #25263a;
        }

        .dashboard {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */

        .sidebar {
            width: 240px;
            background: #5145cd;
            color: white;
            padding: 30px 22px;
        }

        .sidebar h2 {
            color: white;
            font-size: 25px;
            margin-bottom: 45px;
        }

        .sidebar a {
            display: block;
            color: #e6e3ff;
            text-decoration: none;
            padding: 14px;
            margin-bottom: 10px;
            border-radius: 9px;
        }

        .sidebar a.active,
        .sidebar a:hover {
            background: rgba(255,255,255,0.18);
            color: white;
        }

        /* Main Content */

        .main-content {
            flex: 1;
            padding: 35px;
            min-width: 0;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 35px;
        }

        .topbar h1 {
            font-size: 27px;
            color: #25263a;
        }

        .topbar p {
            color: #85869a;
            margin-top: 8px;
        }

        .logout {
            background: #fff;
            color: #6558db;
            border: 1px solid #dedfeb;
            padding: 11px 18px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
        }

        /* Statistics */

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 13px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }

        .stat-card p {
            color: #85869a;
            font-size: 14px;
        }

        .stat-card h2 {
            color: #5145cd;
            font-size: 30px;
            margin-top: 15px;
        }

        /* Course Section */

        .section {
            background: white;
            padding: 25px;
            border-radius: 13px;
        }

        .section h2 {
            color: #25263a;
            margin-bottom: 20px;
            font-size: 21px;
        }

        .course-card {
            border: 1px solid #ececf3;
            border-radius: 10px;
            padding: 18px;
            margin-bottom: 15px;
        }

        .course-card h3 {
            font-size: 17px;
            margin-bottom: 12px;
        }

        .course-info {
            display: flex;
            flex-wrap: wrap;
            gap: 18px;
            color: #85869a;
            font-size: 13px;
        }

        .progress-track {
            height: 8px;
            background: #eeeefa;
            border-radius: 10px;
            margin-top: 15px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: #6558db;
            border-radius: 10px;
        }

        .progress-label {
            font-size: 12px;
            color: #6558db;
            margin-top: 8px;
        }

        .empty-message {
            color: #85869a;
            text-align: center;
            padding: 30px 10px;
        }

        /* Responsive */

        @media (max-width: 900px) {

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media (max-width: 600px) {

            .dashboard {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 20px;
            }

            .sidebar h2 {
                margin-bottom: 15px;
            }

            .main-content {
                padding: 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .stat-card {
                padding: 17px;
            }

            .topbar {
                align-items: flex-start;
            }

        }

    </style>

</head>

<body>

<div class="dashboard">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <h2>StudyOrbit</h2>


<a href="dashboard.php" class="active">Dashboard</a>

<a href="my_courses.php">My Courses</a>

<a href="add_course.php">Add Course</a>

<a href="manage_topics.php">Manage Topics</a>

<a href="generate_schedule.php">Generate Schedule</a>

<a href="daily_schedule.php">Daily Study Schedule</a>

<a href="progress_tracker.php">Progress Tracker</a>
<a href="weak_topics.php">Weak Topics</a>
<a href="weekly_report.php">Weekly Report</a>
    </aside>


    <!-- MAIN CONTENT -->

    <main class="main-content">

        <div class="topbar">

            <div>

                <h1>
                    Welcome, <?= htmlspecialchars($user_name) ?>!
                </h1>

                <p>Here's your learning overview.</p>

            </div>

            <a href="../auth/logout.php" class="logout">Logout</a>

        </div>


        <!-- STATISTICS -->

        <div class="stats-grid">

            <div class="stat-card">

                <p>Total Courses</p>

                <h2><?= $stats["total_courses"] ?></h2>

            </div>

            <div class="stat-card">

                <p>Upcoming Exams</p>

                <h2><?= $exam_stats["upcoming_exams"] ?></h2>

            </div>

            <div class="stat-card">

                <p>Total Topics</p>

                <h2><?= $stats["total_topics"] ?></h2>

            </div>

            <div class="stat-card">

                <p>Completed Topics</p>

                <h2><?= $stats["completed_topics"] ?></h2>

            </div>

        </div>


        <!-- COURSES -->

        <section class="section">

            <h2>My Courses</h2>

            <?php if (empty($courses)): ?>

                <p class="empty-message">
                    You haven't added any courses yet.
                </p>

            <?php else: ?>

                <?php foreach ($courses as $course): ?>

                    <?php

                    $total = (int) $course["total_topics"];
                    $completed = (int) $course["completed_topics"];

                    $percentage = $total > 0
                        ? round(($completed / $total) * 100)
                        : 0;

                    ?>

                    <div class="course-card">

                        <h3>
                            <?= htmlspecialchars($course["name"]) ?>
                        </h3>

                        <div class="course-info">

                            <span>
                                Exam:
                                <?= date("d M Y", strtotime($course["exam_date"])) ?>
                            </span>

                            <span>
                                Daily Study:
                                <?= htmlspecialchars($course["daily_hours"]) ?> hours
                            </span>

                            <span>
                                Topics: <?= $completed ?>/<?= $total ?>
                            </span>

                        </div>

                        <div class="progress-track">

                            <div
                                class="progress-fill"
                                style="width: <?= $percentage ?>%;"
                            ></div>

                        </div>

                        <p class="progress-label">
                            <?= $percentage ?>% Completed
                        </p>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
