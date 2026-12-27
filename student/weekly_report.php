
<?php
session_start();

require_once __DIR__ . "/../config/db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] !== "student") {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

// Current week's date range (Monday to Sunday)
$monday = new DateTime("monday this week");
$sunday = new DateTime("sunday this week");

$startDate = $monday->format("Y-m-d");
$endDate = $sunday->format("Y-m-d");

// Weekly overall statistics
$summaryQuery = "
    SELECT
        COUNT(s.id) AS total_tasks,
        COALESCE(SUM(CASE WHEN s.is_done = 1 THEN 1 ELSE 0 END), 0)
            AS completed_tasks,
        COALESCE(SUM(
            CASE WHEN s.is_done = 1 THEN s.allocated_hours ELSE 0 END
        ), 0) AS completed_hours
    FROM schedule s
    INNER JOIN courses c ON s.course_id = c.id
    WHERE c.user_id = :user_id
      AND s.scheduled_date BETWEEN :start_date AND :end_date
";

$stmt = $pdo->prepare($summaryQuery);
$stmt->execute([
    "user_id" => $user_id,
    "start_date" => $startDate,
    "end_date" => $endDate
]);

$summary = $stmt->fetch();

$totalTasks = (int)$summary["total_tasks"];
$completedTasks = (int)$summary["completed_tasks"];
$completedHours = (float)$summary["completed_hours"];

$completionRate = $totalTasks > 0
    ? round(($completedTasks / $totalTasks) * 100)
    : 0;

// Course-wise weekly report
$courseQuery = "
    SELECT
        c.name AS course_name,
        COUNT(s.id) AS total_tasks,
        COALESCE(SUM(
            CASE WHEN s.is_done = 1 THEN 1 ELSE 0 END
        ), 0) AS completed_tasks,
        COALESCE(SUM(
            CASE WHEN s.is_done = 1 THEN s.allocated_hours ELSE 0 END
        ), 0) AS completed_hours
    FROM courses c
    INNER JOIN schedule s ON c.id = s.course_id
    WHERE c.user_id = :user_id
      AND s.scheduled_date BETWEEN :start_date AND :end_date
    GROUP BY c.id, c.name
    ORDER BY completed_tasks DESC
";

$stmt = $pdo->prepare($courseQuery);
$stmt->execute([
    "user_id" => $user_id,
    "start_date" => $startDate,
    "end_date" => $endDate
]);

$courseReports = $stmt->fetchAll();

// Daily activity
$dailyQuery = "
    SELECT
        s.scheduled_date,
        COUNT(s.id) AS total_tasks,
        COALESCE(SUM(
            CASE WHEN s.is_done = 1 THEN 1 ELSE 0 END
        ), 0) AS completed_tasks,
        COALESCE(SUM(
            CASE WHEN s.is_done = 1 THEN s.allocated_hours ELSE 0 END
        ), 0) AS completed_hours
    FROM schedule s
    INNER JOIN courses c ON s.course_id = c.id
    WHERE c.user_id = :user_id
      AND s.scheduled_date BETWEEN :start_date AND :end_date
    GROUP BY s.scheduled_date
";

$stmt = $pdo->prepare($dailyQuery);
$stmt->execute([
    "user_id" => $user_id,
    "start_date" => $startDate,
    "end_date" => $endDate
]);

$dailyRows = $stmt->fetchAll();

$dailyData = [];

foreach ($dailyRows as $row) {
    $dailyData[$row["scheduled_date"]] = $row;
}

$dailyReports = [];
$day = clone $monday;

for ($i = 0; $i < 7; $i++) {
    $date = $day->format("Y-m-d");

    $dailyReports[] = [
        "date" => $date,
        "day" => $day->format("D"),
        "total" => (int)($dailyData[$date]["total_tasks"] ?? 0),
        "completed" => (int)($dailyData[$date]["completed_tasks"] ?? 0),
        "hours" => (float)($dailyData[$date]["completed_hours"] ?? 0)
    ];

    $day->modify("+1 day");
}

// Find most productive day
$bestDay = null;
$bestHours = 0;

foreach ($dailyReports as $daily) {
    if ($daily["hours"] > $bestHours) {
        $bestHours = $daily["hours"];
        $bestDay = $daily["day"];
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Reports | StudyOrbit</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f5f6fc;
            color: #25233a;
            font-size: 16px;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */

        .sidebar {
            width: 240px;
            min-width: 240px;
            background: #5145cd;
            color: white;
            padding: 30px 22px;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
        }

        .brand {
            font-size: 25px;
            font-weight: bold;
            margin-bottom: 40px;
            padding-left: 10px;
        }

        .sidebar-nav {
            flex: 1;
        }

        .sidebar a {
            display: block;
            color: #e5e2ff;
            text-decoration: none;
            padding: 14px;
            border-radius: 9px;
            margin-bottom: 10px;
            font-size: 16px;
            line-height: 1.4;
            transition: 0.2s;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #7165e8;
            color: white;
        }

        .logout-area {
            border-top: 1px solid rgba(255,255,255,0.2);
            padding-top: 18px;
            margin-top: 20px;
        }

        .logout-area a {
            color: white;
            margin-bottom: 0;
        }

        /* Main Content */

        .main {
            flex: 1;
            padding: 35px;
            min-width: 0;
            overflow: hidden;
        }

        .page-header {
            margin-bottom: 28px;
        }

        .page-header h1 {
            font-size: 28px;
            margin-bottom: 8px;
            line-height: 1.3;
        }

        .page-header p {
            color: #77748b;
            font-size: 16px;
            line-height: 1.6;
        }

        .date-range {
            display: inline-block;
            margin-top: 12px;
            padding: 9px 14px;
            background: #eee9fa;
            color: #60499d;
            border-radius: 8px;
            font-size: 14px;
        }

        /* Summary Cards */

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }

        .summary-card {
            background: white;
            padding: 23px;
            border-radius: 15px;
            box-shadow: 0 3px 15px rgba(30, 20, 70, 0.05);
            min-width: 0;
        }

        .summary-card p {
            color: #77748b;
            font-size: 15px;
            margin-bottom: 13px;
            line-height: 1.5;
        }

        .summary-card h2 {
            font-size: 28px;
            color: #34265f;
            line-height: 1.3;
        }

        /* Sections */

        .section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 3px 15px rgba(30, 20, 70, 0.05);
            min-width: 0;
        }

        .section h2 {
            font-size: 21px;
            margin-bottom: 22px;
            line-height: 1.4;
        }

        /* Progress Bar */

        .progress-track {
            width: 100%;
            height: 12px;
            background: #eeeaf7;
            border-radius: 20px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: #8065cf;
            border-radius: 20px;
            transition: width 0.3s ease;
        }

        .progress-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            gap: 12px;
            font-size: 15px;
        }

        .progress-info strong {
            color: #60499d;
            white-space: nowrap;
        }

        /* Daily Activity Chart */

        .daily-chart {
            display: grid;
            grid-template-columns: repeat(7, minmax(0, 1fr));
            gap: 12px;
            height: 220px;
            padding: 15px 5px 0;
            border-bottom: 1px solid #eeeef4;
        }

        .bar-column {
            display: grid;
            grid-template-rows: 22px minmax(0, 1fr) 28px;
            justify-items: center;
            align-items: end;
            min-width: 0;
            height: 100%;
            gap: 5px;
        }

        .bar-value {
            font-size: 13px;
            color: #77748b;
            align-self: center;
            white-space: nowrap;
        }

        .bar {
            width: 65%;
            max-width: 48px;
            min-height: 3px;
            background: #8065cf;
            border-radius: 7px 7px 0 0;
            align-self: end;
        }

        .bar-label {
            font-size: 14px;
            color: #77748b;
            align-self: center;
            white-space: nowrap;
        }

        /* Highlight */

        .highlight {
            margin-top: 20px;
            padding: 17px;
            background: #f2effb;
            border-radius: 10px;
            color: #60499d;
            font-size: 15px;
            line-height: 1.6;
        }

        /* Course Report */

        .report-item {
            padding: 18px 0;
            border-bottom: 1px solid #eeeef4;
        }

        .report-item:last-child {
            border-bottom: none;
        }

        .report-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }

        .report-top h3 {
            font-size: 17px;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .report-top span {
            color: #60499d;
            font-size: 15px;
            font-weight: bold;
            white-space: nowrap;
            flex-shrink: 0;
        }

        .report-meta {
            color: #89869b;
            font-size: 14px;
            margin-top: 9px;
            line-height: 1.6;
        }

        .empty-state {
            text-align: center;
            padding: 25px 10px;
            color: #89869b;
            font-size: 15px;
            line-height: 1.6;
        }

        /* Tablet */

        @media (max-width: 1100px) {

            .summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .main {
                padding: 28px;
            }

        }

        /* Mobile */

        @media (max-width: 700px) {

            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                min-width: 0;
                padding: 22px;
            }

            .brand {
                margin-bottom: 22px;
            }

            .sidebar-nav {
                flex: initial;
            }

            .main {
                padding: 22px 15px;
            }

            .page-header h1 {
                font-size: 25px;
            }

            .summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
            }

            .summary-card {
                padding: 16px;
            }

            .summary-card p {
                font-size: 13px;
            }

            .summary-card h2 {
                font-size: 23px;
            }

            .section {
                padding: 18px;
            }

            .section h2 {
                font-size: 19px;
            }

            .daily-chart {
                gap: 5px;
                height: 190px;
                padding-left: 0;
                padding-right: 0;
            }

            .bar {
                width: 70%;
            }

            .bar-label {
                font-size: 12px;
            }

            .bar-value {
                font-size: 11px;
            }

            .report-top h3 {
                font-size: 15px;
            }

        }

    </style>
</head>

<body>

<div class="layout">

    <!-- Sidebar -->

    <aside class="sidebar">

        <div class="brand">StudyOrbit</div>

        <nav class="sidebar-nav">

            <a href="dashboard.php">Dashboard</a>

            <a href="my_courses.php">My Courses</a>

            <a href="add_course.php">Add Course</a>

            <a href="manage_topics.php">Manage Topics</a>

            <a href="generate_schedule.php">Generate Schedule</a>

            <a href="daily_schedule.php">Daily Study Schedule</a>

            <a href="progress_tracker.php">Progress Tracker</a>

            <a href="weak_topics.php">Weak Topics</a>

            <a href="weekly_report.php" class="active">Reports</a>

        </nav>

        <div class="logout-area">

            <a href="../auth/logout.php">Logout</a>

        </div>

    </aside>

    <!-- Main Content -->

    <main class="main">

        <!-- Page Header -->

        <div class="page-header">

            <h1>Reports</h1>

            <p>
                Review your weekly study performance and learning activity.
            </p>

            <div class="date-range">

                <?php echo $monday->format("d M Y"); ?>

                -

                <?php echo $sunday->format("d M Y"); ?>

            </div>

        </div>

        <!-- Summary Cards -->

        <div class="summary-grid">

            <div class="summary-card">

                <p>Total Scheduled Tasks</p>

                <h2><?php echo $totalTasks; ?></h2>

            </div>

            <div class="summary-card">

                <p>Completed Tasks</p>

                <h2><?php echo $completedTasks; ?></h2>

            </div>

            <div class="summary-card">

                <p>Study Hours</p>

                <h2>
                    <?php echo number_format($completedHours, 1); ?>h
                </h2>

            </div>

            <div class="summary-card">

                <p>Completion Rate</p>

                <h2><?php echo $completionRate; ?>%</h2>

            </div>

        </div>

        <!-- Weekly Completion Overview -->

        <section class="section">

            <h2>Weekly Completion Overview</h2>

            <div class="progress-info">

                <span>Completed Tasks</span>

                <strong><?php echo $completionRate; ?>%</strong>

            </div>

            <div class="progress-track">

                <div class="progress-fill"
                     style="width: <?php echo $completionRate; ?>%;">
                </div>

            </div>

            <p class="report-meta">

                <?php echo $completedTasks; ?> of

                <?php echo $totalTasks; ?>

                scheduled tasks completed this week.

            </p>

        </section>

        <!-- Daily Study Activity -->

        <section class="section">

            <h2>Daily Study Activity</h2>

            <div class="daily-chart">

                <?php foreach ($dailyReports as $daily): ?>

                    <?php
                    $barHeight = min(($daily["hours"] / 5) * 100, 100);
                    ?>

                    <div class="bar-column">

                        <span class="bar-value">
                            <?php echo number_format($daily["hours"], 1); ?>h
                        </span>

                        <div class="bar"
                             style="height: <?php echo $barHeight; ?>%;">
                        </div>

                        <span class="bar-label">
                            <?php echo htmlspecialchars($daily["day"]); ?>
                        </span>

                    </div>

                <?php endforeach; ?>

            </div>

            <?php if ($bestDay !== null): ?>

                <div class="highlight">

                    Your most productive day was

                    <strong>
                        <?php echo htmlspecialchars($bestDay); ?>
                    </strong>,

                    with <?php echo number_format($bestHours, 1); ?>

                    study hours.

                </div>

            <?php else: ?>

                <div class="empty-state">

                    No completed study activity recorded this week yet.

                </div>

            <?php endif; ?>

        </section>

        <!-- Course-wise Weekly Performance -->

        <section class="section">

            <h2>Course-wise Weekly Performance</h2>

            <?php if (count($courseReports) > 0): ?>

                <?php foreach ($courseReports as $report): ?>

                    <?php

                    $rate = (int)$report["total_tasks"] > 0
                        ? round(
                            ((int)$report["completed_tasks"] /
                            (int)$report["total_tasks"]) * 100
                        )
                        : 0;

                    ?>

                    <div class="report-item">

                        <div class="report-top">

                            <h3>
                                <?php
                                echo htmlspecialchars($report["course_name"]);
                                ?>
                            </h3>

                            <span><?php echo $rate; ?>%</span>

                        </div>

                        <div class="progress-track">

                            <div class="progress-fill"
                                 style="width: <?php echo $rate; ?>%;">
                            </div>

                        </div>

                        <div class="report-meta">

                            <?php echo (int)$report["completed_tasks"]; ?>

                            /

                            <?php echo (int)$report["total_tasks"]; ?>

                            tasks completed

                            &nbsp; · &nbsp;

                            <?php
                            echo number_format(
                                (float)$report["completed_hours"],
                                1
                            );
                            ?>

                            study hours

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-state">

                    No scheduled study tasks found for this week.

                    Generate a study schedule to see your report.

                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
