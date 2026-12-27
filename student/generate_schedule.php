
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

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$message_type = "";
$selected_course_id = isset($_GET["course_id"])
    ? (int) $_GET["course_id"]
    : 0;


// Fetch student's courses
$courses_stmt = $pdo->prepare(
    "SELECT id, name, exam_date, daily_hours
     FROM courses
     WHERE user_id = ?
     ORDER BY exam_date ASC"
);

$courses_stmt->execute([$user_id]);
$courses = $courses_stmt->fetchAll();


// Generate schedule
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && ($_POST["action"] ?? "") === "generate") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $message = "Invalid request. Please try again.";
        $message_type = "error";

    } else {

        $course_id = (int) ($_POST["course_id"] ?? 0);
        $selected_course_id = $course_id;

        // Verify course belongs to current student
        $course_stmt = $pdo->prepare(
            "SELECT id, name, exam_date, daily_hours
             FROM courses
             WHERE id = ? AND user_id = ?"
        );

        $course_stmt->execute([$course_id, $user_id]);
        $course = $course_stmt->fetch();

        if (!$course) {

            $message = "Course not found.";
            $message_type = "error";

        } else {

            $today = new DateTimeImmutable("today");
            $exam_date = new DateTimeImmutable($course["exam_date"]);

            $days_available = (int) $today
                ->diff($exam_date)->format("%r%a");

            $daily_minutes = (int) round(
                (float) $course["daily_hours"] * 60
            );

            if ($days_available <= 0) {

                $message = "This course has no available study days before the exam.";
                $message_type = "error";

            } elseif ($daily_minutes <= 0) {

                $message = "Invalid daily study hours.";
                $message_type = "error";

            } else {

                // Get incomplete topics.
                // Hard topics receive priority.
                $topics_stmt = $pdo->prepare(
                    "SELECT id, name, difficulty, estimated_hours
                     FROM topics
                     WHERE course_id = ? AND is_completed = 0
                     ORDER BY
                        CASE difficulty
                            WHEN 'hard' THEN 1
                            WHEN 'medium' THEN 2
                            WHEN 'easy' THEN 3
                        END,
                        id ASC"
                );

                $topics_stmt->execute([$course_id]);
                $topics = $topics_stmt->fetchAll();

                if (empty($topics)) {

                    $message = "No incomplete topics found for this course.";
                    $message_type = "error";

                } else {

                    // Convert all topic hours into minutes
                    $total_minutes = 0;

                    foreach ($topics as $topic) {
                        $total_minutes += (int) round(
                            (float) $topic["estimated_hours"] * 60
                        );
                    }

                    $available_minutes =
                        $days_available * $daily_minutes;

                    if ($total_minutes > $available_minutes) {

                        $message = "Not enough study time! You need "
                            . round($total_minutes / 60, 2)
                            . " hours, but only "
                            . round($available_minutes / 60, 2)
                            . " hours are available.";

                        $message_type = "error";

                    } else {

                        try {

                            $pdo->beginTransaction();

                            // Replace previous schedule for this course
                            $delete_stmt = $pdo->prepare(
                                "DELETE FROM schedule WHERE course_id = ?"
                            );

                            $delete_stmt->execute([$course_id]);

                            $insert_stmt = $pdo->prepare(
                                "INSERT INTO schedule
                                 (course_id, topic_id, scheduled_date, allocated_hours)
                                 VALUES (?, ?, ?, ?)"
                            );

                            $topic_index = 0;
                            $topic_remaining = (int) round(
                                (float) $topics[0]["estimated_hours"] * 60
                            );

                            // Allocate topics day by day
                            for ($day = 0; $day < $days_available; $day++) {

                                $study_date = $today
                                    ->modify("+$day days")
                                    ->format("Y-m-d");

                                $remaining_daily_minutes = $daily_minutes;

                                while (
                                    $remaining_daily_minutes > 0
                                    && $topic_index < count($topics)
                                ) {

                                    $allocated_minutes = min(
                                        $remaining_daily_minutes,
                                        $topic_remaining
                                    );

                                    if ($allocated_minutes <= 0) {
                                        $topic_index++;

                                        if ($topic_index < count($topics)) {
                                            $topic_remaining = (int) round(
                                                (float) $topics[$topic_index]["estimated_hours"] * 60
                                            );
                                        }

                                        continue;
                                    }

                                    $allocated_hours = round(
                                        $allocated_minutes / 60,
                                        2
                                    );

                                    $insert_stmt->execute([
                                        $course_id,
                                        $topics[$topic_index]["id"],
                                        $study_date,
                                        $allocated_hours
                                    ]);

                                    $remaining_daily_minutes -= $allocated_minutes;
                                    $topic_remaining -= $allocated_minutes;

                                    if ($topic_remaining <= 0) {

                                        $topic_index++;

                                        if ($topic_index < count($topics)) {
                                            $topic_remaining = (int) round(
                                                (float) $topics[$topic_index]["estimated_hours"] * 60
                                            );
                                        }
                                    }
                                }
                            }

                            $pdo->commit();

                            $message = "Your study schedule has been generated successfully!";
                            $message_type = "success";

                        } catch (Exception $ex) {

                            if ($pdo->inTransaction()) {
                                $pdo->rollBack();
                            }

                            $message = "Something went wrong while generating the schedule.";
                            $message_type = "error";
                        }
                    }
                }
            }
        }
    }
}


// Fetch selected course
$selected_course = null;

if ($selected_course_id > 0) {

    $selected_stmt = $pdo->prepare(
        "SELECT id, name, exam_date, daily_hours
         FROM courses
         WHERE id = ? AND user_id = ?"
    );

    $selected_stmt->execute([$selected_course_id, $user_id]);
    $selected_course = $selected_stmt->fetch();
}


// Fetch generated schedule
$schedule = [];

if ($selected_course) {

    $schedule_stmt = $pdo->prepare(
        "SELECT
            s.scheduled_date,
            s.allocated_hours,
            s.is_done,
            t.name AS topic_name,
            t.difficulty
         FROM schedule s
         JOIN topics t ON s.topic_id = t.id
         WHERE s.course_id = ?
         ORDER BY s.scheduled_date ASC, t.id ASC"
    );

    $schedule_stmt->execute([$selected_course_id]);
    $schedule = $schedule_stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Study Schedule | StudyOrbit</title>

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
            gap: 15px;
            margin-bottom: 30px;
        }

        .topbar p {
            color: #85869a;
            margin-top: 8px;
        }

        .back {
            background: #5145cd;
            color: white;
            text-decoration: none;
            padding: 11px 18px;
            border-radius: 8px;
        }

        .panel {
            background: white;
            padding: 25px;
            border-radius: 13px;
            margin-bottom: 25px;
        }

        .panel h2 {
            margin-bottom: 20px;
        }

        select {
            width: 100%;
            padding: 13px;
            border: 1px solid #dedfeb;
            border-radius: 8px;
            margin-bottom: 15px;
            font-size: 15px;
        }

        button {
            background: #5145cd;
            color: white;
            border: none;
            padding: 13px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }

        button:hover {
            background: #4035b2;
        }

        .message {
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .success {
            background: #e8f8ee;
            color: #217342;
        }

        .error {
            background: #ffecec;
            color: #b42318;
        }

        .course-info {
            color: #77788c;
            line-height: 1.8;
            margin-bottom: 20px;
        }

        .day-card {
            border: 1px solid #ececf3;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
        }

        .day-card h3 {
            color: #5145cd;
            margin-bottom: 15px;
        }

        .task {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 12px 0;
            border-top: 1px solid #f0f0f5;
        }

        .task p {
            margin-top: 5px;
            color: #85869a;
            font-size: 13px;
        }

        .completed {
            color: #18864b;
            font-weight: bold;
        }

        .pending {
            color: #d97706;
            font-weight: bold;
        }

        .empty {
            color: #85869a;
            padding: 20px 0;
        }

        @media(max-width: 600px) {
            .container {
                padding: 20px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .task {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="topbar">
        <div>
            <h1>Study Schedule Generator</h1>
            <p>Create an automatic revision plan for your exams.</p>
        </div>

        <a href="dashboard.php" class="back">Dashboard</a>
    </div>

    <?php if ($message): ?>
        <div class="message <?= $message_type ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>


    <div class="panel">

        <h2>Select a Course</h2>

        <form method="GET">

            <select name="course_id" required>

                <option value="">Choose your course</option>

                <?php foreach ($courses as $course): ?>

                    <option
                        value="<?= (int) $course["id"] ?>"
                        <?= $selected_course_id === (int) $course["id"] ? "selected" : "" ?>
                    >
                        <?= htmlspecialchars($course["name"]) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit">Load Course</button>

        </form>

    </div>


    <?php if ($selected_course): ?>

        <div class="panel">

            <h2><?= htmlspecialchars($selected_course["name"]) ?></h2>

            <div class="course-info">
                Exam Date:
                <?= date("d M Y", strtotime($selected_course["exam_date"])) ?>
                <br>

                Daily Study Time:
                <?= htmlspecialchars($selected_course["daily_hours"]) ?> hours
            </div>

            <form method="POST"
                  onsubmit="return confirm('Generate a new schedule? This will replace the previous schedule for this course.');">

                <input type="hidden" name="action" value="generate">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                >

                <input
                    type="hidden"
                    name="course_id"
                    value="<?= (int) $selected_course["id"] ?>"
                >

                <button type="submit">
                    Generate / Regenerate Schedule
                </button>

            </form>

        </div>


        <div class="panel">

            <h2>Your Study Plan</h2>

            <?php if (empty($schedule)): ?>

                <p class="empty">
                    No schedule generated yet. Click the Generate button above.
                </p>

            <?php else: ?>

                <?php
                $current_date = "";
                ?>

                <?php foreach ($schedule as $task): ?>

                    <?php if ($current_date !== $task["scheduled_date"]): ?>

                        <?php if ($current_date !== ""): ?>
                            </div>
                        <?php endif; ?>

                        <?php
                        $current_date = $task["scheduled_date"];
                        ?>

                        <div class="day-card">

                            <h3>
                                <?= date("l, d M Y", strtotime($current_date)) ?>
                            </h3>

                    <?php endif; ?>

                    <div class="task">

                        <div>
                            <strong>
                                <?= htmlspecialchars($task["topic_name"]) ?>
                            </strong>

                            <p>
                                Difficulty:
                                <?= htmlspecialchars(ucfirst($task["difficulty"])) ?>
                            </p>
                        </div>

                        <div>
                            <?= htmlspecialchars($task["allocated_hours"]) ?> hours

                            <p class="<?= $task["is_done"] ? "completed" : "pending" ?>">
                                <?= $task["is_done"] ? "Completed" : "Pending" ?>
                            </p>
                        </div>

                    </div>

                <?php endforeach; ?>

                </div>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

</body>
</html>
