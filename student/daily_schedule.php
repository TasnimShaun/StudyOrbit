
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

$user_id = (int) $_SESSION["user_id"];

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$message_type = "";

// Selected date (default: today)
$selected_date = $_GET["date"] ?? date("Y-m-d");

$date_object = DateTime::createFromFormat("Y-m-d", $selected_date);

if (!$date_object || $date_object->format("Y-m-d") !== $selected_date) {
    $selected_date = date("Y-m-d");
}


// Update task status
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {

        $message = "Invalid request. Please try again.";
        $message_type = "error";

    } else {

        $schedule_id = (int) ($_POST["schedule_id"] ?? 0);
        $new_status = (int) ($_POST["new_status"] ?? 0);

        if (!in_array($new_status, [0, 1], true)) {

            $message = "Invalid task status.";
            $message_type = "error";

        } else {

            // Verify that this schedule belongs to the student
            $check_stmt = $pdo->prepare(
                "SELECT s.id, s.topic_id, s.scheduled_date
                 FROM schedule s
                 JOIN courses c ON s.course_id = c.id
                 WHERE s.id = ? AND c.user_id = ?"
            );

            $check_stmt->execute([$schedule_id, $user_id]);
            $task = $check_stmt->fetch();

            if (!$task) {

                $message = "Task not found.";
                $message_type = "error";

            } else {

                try {

                    $pdo->beginTransaction();

                    // Update schedule status
                    $update_stmt = $pdo->prepare(
                        "UPDATE schedule
                         SET is_done = ?
                         WHERE id = ?"
                    );

                    $update_stmt->execute([
                        $new_status,
                        $schedule_id
                    ]);

                    // Check whether all scheduled parts of this topic are done
                    $topic_stmt = $pdo->prepare(
                        "SELECT
                            COUNT(*) AS total_tasks,
                            SUM(CASE WHEN is_done = 0 THEN 1 ELSE 0 END) AS pending_tasks
                         FROM schedule
                         WHERE topic_id = ?"
                    );

                    $topic_stmt->execute([$task["topic_id"]]);
                    $topic_status = $topic_stmt->fetch();

                    $topic_completed = (
                        (int) $topic_status["total_tasks"] > 0
                        && (int) $topic_status["pending_tasks"] === 0
                    ) ? 1 : 0;

                    // Update topic completion
                    $update_topic = $pdo->prepare(
                        "UPDATE topics
                         SET is_completed = ?,
                             completed_at = CASE
                                 WHEN ? = 1 THEN COALESCE(completed_at, NOW())
                                 ELSE NULL
                             END,
                             last_touched_at = NOW()
                         WHERE id = ?"
                    );

                    $update_topic->execute([
                        $topic_completed,
                        $topic_completed,
                        $task["topic_id"]
                    ]);

                    $pdo->commit();

                    $message = $new_status === 1
                        ? "Task marked as completed!"
                        : "Task marked as pending!";

                    $message_type = "success";

                } catch (Exception $ex) {

                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    $message = "Could not update the task. Please try again.";
                    $message_type = "error";
                }
            }
        }
    }

    $selected_date = $_POST["selected_date"] ?? date("Y-m-d");
}


// Fetch today's tasks
$task_stmt = $pdo->prepare(
    "SELECT
        s.id,
        s.topic_id,
        s.scheduled_date,
        s.allocated_hours,
        s.is_done,
        t.name AS topic_name,
        t.difficulty,
        c.name AS course_name
     FROM schedule s
     JOIN topics t ON s.topic_id = t.id
     JOIN courses c ON s.course_id = c.id
     WHERE c.user_id = ?
       AND s.scheduled_date = ?
     ORDER BY c.name ASC, t.id ASC"
);

$task_stmt->execute([$user_id, $selected_date]);
$tasks = $task_stmt->fetchAll();


// Calculate daily summary
$total_tasks = count($tasks);
$completed_tasks = 0;
$total_hours = 0;
$completed_hours = 0;

foreach ($tasks as $task) {

    $total_hours += (float) $task["allocated_hours"];

    if ((int) $task["is_done"] === 1) {
        $completed_tasks++;
        $completed_hours += (float) $task["allocated_hours"];
    }
}

$pending_tasks = $total_tasks - $completed_tasks;

$progress = $total_tasks > 0
    ? round(($completed_tasks / $total_tasks) * 100)
    : 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daily Study Schedule | StudyOrbit</title>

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

        .date-panel,
        .summary,
        .task-panel {
            background: white;
            padding: 25px;
            border-radius: 13px;
            margin-bottom: 25px;
        }

        .date-panel h2,
        .task-panel h2 {
            margin-bottom: 18px;
        }

        .date-form {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        input[type="date"] {
            padding: 12px;
            border: 1px solid #dedfeb;
            border-radius: 8px;
            font-size: 15px;
        }

        button {
            background: #5145cd;
            color: white;
            border: none;
            padding: 12px 18px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
        }

        .summary-card {
            background: #f8f8ff;
            padding: 20px;
            border-radius: 10px;
        }

        .summary-card p {
            color: #85869a;
            font-size: 13px;
        }

        .summary-card h2 {
            color: #5145cd;
            margin-top: 10px;
            font-size: 26px;
        }

        .progress-track {
            height: 9px;
            background: #eeeefa;
            border-radius: 10px;
            overflow: hidden;
            margin-top: 18px;
        }

        .progress-fill {
            height: 100%;
            background: #6558db;
        }

        .progress-label {
            color: #6558db;
            margin-top: 8px;
            font-size: 13px;
        }

        .task-card {
            border: 1px solid #ececf3;
            border-radius: 10px;
            padding: 18px;
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .task-card h3 {
            font-size: 16px;
            margin-bottom: 8px;
        }

        .task-card p {
            color: #85869a;
            font-size: 13px;
            margin-top: 5px;
        }

        .task-action {
            text-align: right;
        }

        .task-action form {
            margin-top: 10px;
        }

        .done-button {
            background: #18864b;
        }

        .pending-button {
            background: #d97706;
        }

        .status-done {
            color: #18864b;
            font-weight: bold;
        }

        .status-pending {
            color: #d97706;
            font-weight: bold;
        }

        .empty {
            color: #85869a;
            text-align: center;
            padding: 30px 10px;
        }

        @media(max-width: 800px) {
            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media(max-width: 600px) {
            .container {
                padding: 20px;
            }

            .topbar {
                flex-direction: column;
                align-items: flex-start;
            }

            .task-card {
                flex-direction: column;
                align-items: flex-start;
            }

            .task-action {
                text-align: left;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="topbar">
        <div>
            <h1>Daily Study Schedule</h1>
            <p>Track your daily revision tasks and study progress.</p>
        </div>

        <a href="dashboard.php" class="back">Dashboard</a>
    </div>


    <?php if ($message): ?>
        <div class="message <?= $message_type ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>


    <div class="date-panel">

        <h2>Select Study Date</h2>

        <form method="GET" class="date-form">

            <input
                type="date"
                name="date"
                value="<?= htmlspecialchars($selected_date) ?>"
                required
            >

            <button type="submit">View Schedule</button>

        </form>

    </div>


    <div class="summary">

        <h2>Daily Progress</h2>

        <div class="summary-grid">

            <div class="summary-card">
                <p>Total Tasks</p>
                <h2><?= $total_tasks ?></h2>
            </div>

            <div class="summary-card">
                <p>Completed</p>
                <h2><?= $completed_tasks ?></h2>
            </div>

            <div class="summary-card">
                <p>Pending</p>
                <h2><?= $pending_tasks ?></h2>
            </div>

            <div class="summary-card">
                <p>Study Hours</p>
                <h2><?= number_format($completed_hours, 1) ?>/<?= number_format($total_hours, 1) ?></h2>
            </div>

        </div>

        <div class="progress-track">
            <div class="progress-fill"
                 style="width: <?= $progress ?>%;">
            </div>
        </div>

        <p class="progress-label">
            <?= $progress ?>% of daily tasks completed
        </p>

    </div>


    <div class="task-panel">

        <h2>
            Tasks for <?= date("d M Y", strtotime($selected_date)) ?>
        </h2>

        <?php if (empty($tasks)): ?>

            <p class="empty">
                No study tasks found for this date.
                Generate a schedule first or choose another date.
            </p>

        <?php else: ?>

            <?php foreach ($tasks as $task): ?>

                <div class="task-card">

                    <div>

                        <h3>
                            <?= htmlspecialchars($task["topic_name"]) ?>
                        </h3>

                        <p>
                            Course:
                            <?= htmlspecialchars($task["course_name"]) ?>
                        </p>

                        <p>
                            Difficulty:
                            <?= htmlspecialchars(ucfirst($task["difficulty"])) ?>
                        </p>

                        <p>
                            Allocated Time:
                            <?= htmlspecialchars($task["allocated_hours"]) ?> hours
                        </p>

                    </div>

                    <div class="task-action">

                        <?php if ((int) $task["is_done"] === 1): ?>

                            <span class="status-done">Completed</span>

                        <?php else: ?>

                            <span class="status-pending">Pending</span>

                        <?php endif; ?>

                        <form method="POST">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                            >

                            <input
                                type="hidden"
                                name="schedule_id"
                                value="<?= (int) $task["id"] ?>"
                            >

                            <input
                                type="hidden"
                                name="new_status"
                                value="<?= (int) $task["is_done"] === 1 ? 0 : 1 ?>"
                            >

                            <input
                                type="hidden"
                                name="selected_date"
                                value="<?= htmlspecialchars($selected_date) ?>"
                            >

                            <button
                                type="submit"
                                class="<?= (int) $task["is_done"] === 1 ? "pending-button" : "done-button" ?>"
                            >
                                <?= (int) $task["is_done"] === 1
                                    ? "Mark Incomplete"
                                    : "Mark Completed" ?>
                            </button>

                        </form>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
