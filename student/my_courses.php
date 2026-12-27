
<?php
session_start();

require_once __DIR__ . "/../config/db.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

// Only students
if ($_SESSION["user_role"] !== "student") {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

// Fetch student's courses
$stmt = $pdo->prepare(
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

$stmt->execute([$user_id]);
$courses = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses | StudyOrbit</title>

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

        .container {
            max-width: 1100px;
            margin: auto;
            padding: 35px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            gap: 15px;
        }

        .topbar p {
            color: #85869a;
            margin-top: 8px;
        }

        .back {
            text-decoration: none;
            background: #5145cd;
            color: white;
            padding: 11px 18px;
            border-radius: 8px;
        }

        .course-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }

        .course-card {
            background: white;
            padding: 25px;
            border-radius: 13px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.04);
        }

        .course-card h3 {
            margin-bottom: 15px;
            color: #5145cd;
        }

        .course-card p {
            color: #77788c;
            margin-bottom: 12px;
            font-size: 14px;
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
        }

        .progress-label {
            color: #6558db !important;
            margin-top: 8px;
        }

        .manage-btn {
            display: inline-block;
            margin-top: 15px;
            background: #eeeefe;
            color: #5145cd;
            padding: 10px 15px;
            border-radius: 7px;
            text-decoration: none;
            font-weight: bold;
        }

        .empty {
            background: white;
            padding: 40px;
            text-align: center;
            border-radius: 12px;
            color: #85869a;
        }

        @media(max-width: 600px) {
            .container {
                padding: 20px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="topbar">
        <div>
            <h1>My Courses</h1>
            <p>Manage your courses and track your revision progress.</p>
        </div>

        <a href="dashboard.php" class="back">Back to Dashboard</a>
    </div>

    <?php if (empty($courses)): ?>

        <div class="empty">
            <h3>No courses found</h3>
            <p>Add your first course to get started.</p>
        </div>

    <?php else: ?>

        <div class="course-grid">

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

                    <p>
                        Exam Date:
                        <?= date("d M Y", strtotime($course["exam_date"])) ?>
                    </p>

                    <p>
                        Daily Study:
                        <?= htmlspecialchars($course["daily_hours"]) ?> hours
                    </p>

                    <p>
                        Topics: <?= $completed ?>/<?= $total ?> completed
                    </p>

                    <div class="progress-track">
                        <div class="progress-fill"
                             style="width: <?= $percentage ?>%;">
                        </div>
                    </div>

                    <p class="progress-label">
                        <?= $percentage ?>% Completed
                    </p>

                    <a
                        href="manage_topics.php?course_id=<?= (int) $course["id"] ?>"
                        class="manage-btn"
                    >
                        Manage Topics
                    </a>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
