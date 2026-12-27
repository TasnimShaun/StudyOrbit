
<?php
session_start();

require_once __DIR__ . "/../config/db.php";

// Check login
if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] !== "student") {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

// Fetch incomplete topics belonging to this student
$query = "
    SELECT
        t.id,
        t.name AS topic_name,
        t.difficulty,
        t.estimated_hours,
        t.last_touched_at,
        c.name AS course_name,
        c.exam_date
    FROM topics t
    INNER JOIN courses c ON t.course_id = c.id
    WHERE c.user_id = :user_id
      AND t.is_completed = 0
    ORDER BY
        CASE
            WHEN t.difficulty = 'hard' THEN 1
            WHEN t.difficulty = 'medium' THEN 2
            ELSE 3
        END,
        c.exam_date ASC
";

$stmt = $pdo->prepare($query);
$stmt->execute(["user_id" => $user_id]);

$topics = $stmt->fetchAll();

// Categorize topics
$highPriority = [];
$mediumPriority = [];
$lowPriority = [];

$neglectedTopics = [];

$today = new DateTime("today");

foreach ($topics as $topic) {

    if ($topic["difficulty"] === "hard") {
        $highPriority[] = $topic;
    } elseif ($topic["difficulty"] === "medium") {
        $mediumPriority[] = $topic;
    } else {
        $lowPriority[] = $topic;
    }

    // Check neglected topics
    $lastTouched = $topic["last_touched_at"];

    if ($lastTouched !== null) {

        $lastDate = new DateTime($lastTouched);
        $daysInactive = $lastDate->diff($today)->days;

        if ($lastDate <= $today && $daysInactive >= 7) {
            $topic["days_inactive"] = $daysInactive;
            $neglectedTopics[] = $topic;
        }
    }
}

$totalPending = count($topics);
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Weak Topics | StudyOrbit</title>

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
            padding: 40px;
            min-width: 0;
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
            font-size: 16px;
            line-height: 1.5;
        }

        /* SUMMARY */

        .summary-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 28px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }

        .summary-card p {
            color: #85869a;
            font-size: 15px;
            margin-bottom: 12px;
        }

        .summary-card h2 {
            font-size: 30px;
            color: #5145cd;
        }

        /* SECTIONS */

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

        /* TOPIC CARDS */

        .topic-card {
            border: 1px solid #eeeef4;
            border-radius: 11px;
            padding: 20px;
            margin-bottom: 13px;

            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .topic-card:last-child {
            margin-bottom: 0;
        }

        .topic-info {
            min-width: 0;
        }

        .topic-info h3 {
            font-size: 17px;
            margin-bottom: 9px;
            overflow-wrap: anywhere;
        }

        .topic-info p {
            font-size: 14px;
            color: #85869a;
            margin-bottom: 6px;
        }

        .topic-meta {
            color: #85869a;
            font-size: 14px;
            margin-top: 8px;
        }

        /* PRIORITY BADGES */

        .priority {
            font-size: 12px;
            font-weight: bold;
            padding: 8px 13px;
            border-radius: 20px;
            white-space: nowrap;
        }

        .high {
            background: #fde8e8;
            color: #c03939;
        }

        .medium {
            background: #fff1d9;
            color: #a56a13;
        }

        .low {
            background: #e7f2ff;
            color: #346aa5;
        }

        .neglected {
            background: #f1e9ff;
            color: #6845a5;
        }

        .empty-state {
            color: #85869a;
            text-align: center;
            padding: 25px 10px;
            font-size: 16px;
            line-height: 1.5;
        }

        /* RESPONSIVE */

        @media (max-width: 900px) {

            .main {
                padding: 25px;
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

            .section {
                padding: 20px;
            }

            .topic-card {
                align-items: flex-start;
                flex-direction: column;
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
            <a href="progress_tracker.php">Progress Tracker</a>
            <a href="weak_topics.php" class="active">Weak Topics</a>
            <a href="weekly_report.php">Reports</a>

        </div>

        <div class="sidebar-bottom">
            <a href="../auth/logout.php">↪ Logout</a>
        </div>

    </aside>

    <!-- MAIN CONTENT -->

    <main class="main">

        <div class="page-header">

            <h1>Weak Topic Alerts</h1>

            <p>
                Identify pending topics and focus on the areas that need more attention.
            </p>

        </div>

        <!-- SUMMARY -->

        <div class="summary-card">

            <p>Total Incomplete Topics</p>

            <h2><?php echo $totalPending; ?></h2>

        </div>

        <!-- HIGH PRIORITY -->

        <section class="section">

            <h2>High Priority</h2>

            <?php if (count($highPriority) > 0): ?>

                <?php foreach ($highPriority as $topic): ?>

                    <div class="topic-card">

                        <div class="topic-info">

                            <h3><?php echo htmlspecialchars($topic["topic_name"]); ?></h3>

                            <p>
                                Course:
                                <?php echo htmlspecialchars($topic["course_name"]); ?>
                            </p>

                            <div class="topic-meta">
                                Estimated Time:
                                <?php echo htmlspecialchars($topic["estimated_hours"]); ?> hours
                            </div>

                        </div>

                        <span class="priority high">HIGH PRIORITY</span>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-state">
                    No high-priority topics. Great work!
                </div>

            <?php endif; ?>

        </section>

        <!-- MEDIUM PRIORITY -->

        <section class="section">

            <h2>Medium Priority</h2>

            <?php if (count($mediumPriority) > 0): ?>

                <?php foreach ($mediumPriority as $topic): ?>

                    <div class="topic-card">

                        <div class="topic-info">

                            <h3><?php echo htmlspecialchars($topic["topic_name"]); ?></h3>

                            <p>
                                Course:
                                <?php echo htmlspecialchars($topic["course_name"]); ?>
                            </p>

                            <div class="topic-meta">
                                Estimated Time:
                                <?php echo htmlspecialchars($topic["estimated_hours"]); ?> hours
                            </div>

                        </div>

                        <span class="priority medium">MEDIUM PRIORITY</span>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-state">
                    No medium-priority topics.
                </div>

            <?php endif; ?>

        </section>

        <!-- LOW PRIORITY -->

        <section class="section">

            <h2>Low Priority</h2>

            <?php if (count($lowPriority) > 0): ?>

                <?php foreach ($lowPriority as $topic): ?>

                    <div class="topic-card">

                        <div class="topic-info">

                            <h3><?php echo htmlspecialchars($topic["topic_name"]); ?></h3>

                            <p>
                                Course:
                                <?php echo htmlspecialchars($topic["course_name"]); ?>
                            </p>

                            <div class="topic-meta">
                                Estimated Time:
                                <?php echo htmlspecialchars($topic["estimated_hours"]); ?> hours
                            </div>

                        </div>

                        <span class="priority low">LOW PRIORITY</span>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-state">
                    No low-priority topics.
                </div>

            <?php endif; ?>

        </section>

        <!-- NEGLECTED TOPICS -->

        <section class="section">

            <h2>Neglected Topics (7+ Days Inactive)</h2>

            <?php if (count($neglectedTopics) > 0): ?>

                <?php foreach ($neglectedTopics as $topic): ?>

                    <div class="topic-card">

                        <div class="topic-info">

                            <h3><?php echo htmlspecialchars($topic["topic_name"]); ?></h3>

                            <p>
                                Course:
                                <?php echo htmlspecialchars($topic["course_name"]); ?>
                            </p>

                            <div class="topic-meta">
                                Last activity:
                                <?php echo htmlspecialchars($topic["last_touched_at"]); ?>
                            </div>

                        </div>

                        <span class="priority neglected">
                            <?php echo $topic["days_inactive"]; ?> DAYS INACTIVE
                        </span>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="empty-state">
                    No neglected topics detected.
                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
