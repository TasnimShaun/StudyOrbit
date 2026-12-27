
<?php
session_start();

require_once __DIR__ . "/../config/db.php";

// Check login
if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] !== "student") {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

// Fetch course-wise topic progress
$courseQuery = "
    SELECT
        c.id,
        c.name,
        c.exam_date,
        COUNT(t.id) AS total_topics,
        COALESCE(SUM(
            CASE WHEN t.is_completed = 1 THEN 1 ELSE 0 END
        ), 0) AS completed_topics,
        COALESCE(SUM(t.estimated_hours), 0) AS total_hours,
        COALESCE(SUM(
            CASE WHEN t.is_completed = 1
            THEN t.estimated_hours ELSE 0 END
        ), 0) AS completed_hours
    FROM courses c
    LEFT JOIN topics t ON c.id = t.course_id
    WHERE c.user_id = :user_id
    GROUP BY c.id, c.name, c.exam_date
    ORDER BY c.exam_date ASC
";

$stmt = $pdo->prepare($courseQuery);
$stmt->execute(["user_id" => $user_id]);
$courses = $stmt->fetchAll();

// Calculate overall progress
$totalTopics = 0;
$completedTopics = 0;
$totalHours = 0;
$completedHours = 0;

foreach ($courses as $course) {
    $totalTopics += (int)$course["total_topics"];
    $completedTopics += (int)$course["completed_topics"];
    $totalHours += (float)$course["total_hours"];
    $completedHours += (float)$course["completed_hours"];
}

$overallProgress = $totalTopics > 0
    ? round(($completedTopics / $totalTopics) * 100)
    : 0;

// Fetch schedule progress
$scheduleQuery = "
    SELECT
        COUNT(s.id) AS total_tasks,
        COALESCE(SUM(
            CASE WHEN s.is_done = 1 THEN 1 ELSE 0 END
        ), 0) AS completed_tasks
    FROM schedule s
    INNER JOIN courses c ON s.course_id = c.id
    WHERE c.user_id = :user_id
";

$stmt = $pdo->prepare($scheduleQuery);
$stmt->execute(["user_id" => $user_id]);
$scheduleStats = $stmt->fetch();

$totalTasks = (int)$scheduleStats["total_tasks"];
$completedTasks = (int)$scheduleStats["completed_tasks"];

$scheduleProgress = $totalTasks > 0
    ? round(($completedTasks / $totalTasks) * 100)
    : 0;
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Progress Tracker | StudyOrbit</title>

<style>

/* GLOBAL */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f5f6fc;
    color: #25263a;
    font-size: 16px;
}

button,
input,
select {
    font-family: inherit;
}

.layout {
    display: flex;
    min-height: 100vh;
}

/* SIDEBAR - MATCH ADD COURSE */

.sidebar {
    width: 240px;
    flex-shrink: 0;
    background: #5145cd;
    color: white;
    padding: 30px 22px;

    display: flex;
    flex-direction: column;
    min-height: 100vh;
}

.brand {
    color: white;
    font-size: 25px;
    font-weight: bold;
    margin-bottom: 45px;
    padding-left: 0;
}

.sidebar-menu {
    flex: 1;
}

.sidebar a {
    display: block;
    color: #e6e3ff;
    text-decoration: none;
    padding: 14px;
    margin-bottom: 10px;
    border-radius: 9px;
    font-size: 16px;
}

.sidebar a.active,
.sidebar a:hover {
    background: rgba(255,255,255,0.18);
    color: white;
}

/* LOGOUT */

.sidebar-bottom {
    margin-top: 20px;
    padding-top: 15px;
    border-top: 1px solid rgba(255,255,255,0.2);
}

.sidebar-bottom a {
    margin-bottom: 0;
}

/* MAIN CONTENT */

.main {
    flex: 1;
    min-width: 0;
    padding: 40px;
}

.page-header {
    margin-bottom: 30px;
}

.page-header h1 {
    font-size: 28px;
    margin-bottom: 10px;
    color: #25263a;
}

.page-header p {
    color: #85869a;
    margin-top: 10px;
    line-height: 1.5;
    font-size: 16px;
}

/* SUMMARY CARDS */

.summary-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
    margin-bottom: 30px;
}

.summary-card {
    background: white;
    padding: 23px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.03);
}

.summary-card p {
    color: #85869a;
    font-size: 14px;
    margin-bottom: 13px;
}

.summary-card h2 {
    font-size: 28px;
    color: #5145cd;
}

.summary-card small {
    display: block;
    margin-top: 8px;
    color: #85869a;
    font-size: 13px;
}

/* CONTENT SECTIONS */

.section {
    background: white;
    padding: 30px;
    border-radius: 15px;
    margin-bottom: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.03);
}

.section h2 {
    font-size: 21px;
    margin-bottom: 22px;
    color: #25263a;
}

/* PROGRESS BARS */

.overall-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    gap: 15px;
    font-size: 16px;
}

.overall-header strong {
    color: #5145cd;
    font-size: 21px;
}

.progress-track {
    height: 12px;
    background: #eeeefa;
    border-radius: 20px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: #6558db;
    border-radius: 20px;
    transition: width 0.3s ease;
}

.overall-note {
    color: #85869a;
    font-size: 14px;
    margin-top: 12px;
    line-height: 1.5;
}

/* COURSE-WISE PROGRESS */

.course-item {
    padding: 20px 0;
    border-bottom: 1px solid #eeeef4;
}

.course-item:last-child {
    border-bottom: none;
    padding-bottom: 0;
}

.course-top {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    margin-bottom: 12px;
}

.course-top h3 {
    font-size: 17px;
    margin-bottom: 7px;
    overflow-wrap: anywhere;
}

.course-top p {
    font-size: 14px;
    color: #85869a;
}

.course-percent {
    color: #5145cd;
    font-weight: bold;
    font-size: 18px;
    white-space: nowrap;
}

.course-bottom {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 10px;
    color: #85869a;
    font-size: 14px;
}

.empty-state {
    color: #85869a;
    text-align: center;
    padding: 25px 10px;
    font-size: 16px;
}

/* RESPONSIVE */

@media (max-width: 1050px) {

    .summary-grid {
        grid-template-columns: repeat(2, 1fr);
    }

}

@media (max-width: 700px) {

    .layout {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        min-height: auto;
        padding: 20px;
    }

    .brand {
        margin-bottom: 15px;
    }

    .sidebar-bottom {
        margin-top: 15px;
    }

    .main {
        padding: 22px 15px;
    }

    .summary-grid {
        grid-template-columns: 1fr 1fr;
        gap: 10px;
    }

    .summary-card {
        padding: 16px;
    }

    .summary-card h2 {
        font-size: 23px;
    }

    .section {
        padding: 20px;
    }

}

</style>
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <div class="brand">StudyOrbit</div>

        <div class="sidebar-menu">

            <a href="dashboard.php">Dashboard</a>
            <a href="my_courses.php">My Courses</a>
            <a href="add_course.php">Add Course</a>
            <a href="manage_topics.php">Manage Topics</a>
            <a href="generate_schedule.php">Generate Schedule</a>
            <a href="daily_schedule.php">Daily Study Schedule</a>
            <a href="progress_tracker.php" class="active">Progress Tracker</a>
            <a href="weak_topics.php">Weak Topics</a>
            <a href="weekly_report.php">Reports</a>

        </div>

        <div class="sidebar-bottom">
            <a href="../auth/logout.php">↪ Logout</a>
        </div>

    </aside>

    <!-- MAIN CONTENT -->

    <main class="main">

        <div class="page-header">

            <h1>Progress Tracker</h1>

            <p>
                Track your learning progress and monitor your study performance.
            </p>

        </div>

        <!-- SUMMARY CARDS -->

        <div class="summary-grid">

            <div class="summary-card">
                <p>Total Courses</p>
                <h2><?= count($courses) ?></h2>
                <small>Your registered courses</small>
            </div>

            <div class="summary-card">
                <p>Completed Topics</p>
                <h2><?= $completedTopics ?></h2>
                <small>Out of <?= $totalTopics ?> topics</small>
            </div>

            <div class="summary-card">
                <p>Overall Progress</p>
                <h2><?= $overallProgress ?>%</h2>
                <small>Topic completion rate</small>
            </div>

            <div class="summary-card">
                <p>Study Hours</p>
                <h2><?= number_format($completedHours, 1) ?>h</h2>
                <small>
                    Out of <?= number_format($totalHours, 1) ?>h estimated
                </small>
            </div>

        </div>

        <!-- OVERALL LEARNING PROGRESS -->

        <section class="section">

            <h2>Overall Learning Progress</h2>

            <div class="overall-header">
                <span>Topic Completion</span>
                <strong><?= $overallProgress ?>%</strong>
            </div>

            <div class="progress-track">
                <div
                    class="progress-fill"
                    style="width: <?= $overallProgress ?>%;"
                ></div>
            </div>

            <p class="overall-note">
                You have completed <?= $completedTopics ?>
                out of <?= $totalTopics ?> topics.
            </p>

        </section>

        <!-- SCHEDULE PROGRESS -->

        <section class="section">

            <h2>Study Schedule Progress</h2>

            <div class="overall-header">
                <span>Completed Schedule Tasks</span>
                <strong><?= $scheduleProgress ?>%</strong>
            </div>

            <div class="progress-track">
                <div
                    class="progress-fill"
                    style="width: <?= $scheduleProgress ?>%;"
                ></div>
            </div>

            <p class="overall-note">
                <?= $completedTasks ?> out of
                <?= $totalTasks ?> scheduled tasks completed.
            </p>

        </section>

        <!-- COURSE-WISE PROGRESS -->

        <section class="section">

            <h2>Course-wise Progress</h2>

            <?php if (count($courses) > 0): ?>

                <?php foreach ($courses as $course): ?>

                    <?php

                    $total = (int)$course["total_topics"];
                    $completed = (int)$course["completed_topics"];

                    $percentage = $total > 0
                        ? round(($completed / $total) * 100)
                        : 0;

                    ?>

                    <div class="course-item">

                        <div class="course-top">

                            <div>

                                <h3>
                                    <?= htmlspecialchars($course["name"]) ?>
                                </h3>

                                <p>
                                    Exam Date:
                                    <?= htmlspecialchars($course["exam_date"]) ?>
                                </p>

                            </div>

                            <div class="course-percent">
                                <?= $percentage ?>%
                            </div>

                        </div>

                        <div class="progress-track">

                            <div
                                class="progress-fill"
                                style="width: <?= $percentage ?>%;"
                            ></div>

                        </div>

                        <div class="course-bottom">

                            <span>
                                <?= $completed ?> /
                                <?= $total ?> topics completed
                            </span>

                            <span>
                                <?= number_format(
                                    (float)$course["completed_hours"], 1
                                ) ?>
                                /
                                <?= number_format(
                                    (float)$course["total_hours"], 1
                                ) ?>
                                hours
                            </span>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-state">
                    You have not added any courses yet.
                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
