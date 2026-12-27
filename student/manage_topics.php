
<?php
session_start();
require_once __DIR__ . "/../config/db.php";

// Authentication
if (!isset($_SESSION["user_id"]) || $_SESSION["user_role"] !== "student") {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$errors = [];
$course_id = (int)($_GET["course_id"] ?? $_POST["course_id"] ?? 0);

// CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Fetch student's courses
$stmt = $pdo->prepare(
    "SELECT id, name FROM courses WHERE user_id = ? ORDER BY name ASC"
);
$stmt->execute([$user_id]);
$courses = $stmt->fetchAll();

// Verify selected course belongs to student
$selected_course = null;

foreach ($courses as $course) {
    if ((int)$course["id"] === $course_id) {
        $selected_course = $course;
        break;
    }
}

if ($course_id > 0 && !$selected_course) {
    $errors[] = "Invalid course selected.";
}

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $csrf_token = $_POST["csrf_token"] ?? "";

    if (
        empty($csrf_token) ||
        !hash_equals($_SESSION["csrf_token"], $csrf_token)
    ) {
        $errors[] = "Invalid request. Please refresh the page.";
    } elseif (!$selected_course) {
        $errors[] = "Please select a valid course.";
    } else {

        $action = $_POST["action"] ?? "";

        // Add topic
        if ($action === "add_topic") {

            $topic_name = trim($_POST["topic_name"] ?? "");
            $difficulty = $_POST["difficulty"] ?? "medium";
            $estimated_hours = $_POST["estimated_hours"] ?? "";

            if ($topic_name === "" || strlen($topic_name) > 150) {
                $errors[] = "Topic name is required (maximum 150 characters).";
            }

            if (!in_array($difficulty, ["easy", "medium", "hard"], true)) {
                $errors[] = "Please select a valid difficulty level.";
            }

            if (
                !is_numeric($estimated_hours) ||
                (float)$estimated_hours <= 0 ||
                (float)$estimated_hours > 999.99
            ) {
                $errors[] = "Please enter valid estimated study hours.";
            }

            if (empty($errors)) {

                $insert = $pdo->prepare(
                    "INSERT INTO topics
                    (course_id, name, difficulty, estimated_hours)
                    VALUES (?, ?, ?, ?)"
                );

                $insert->execute([
                    $course_id,
                    $topic_name,
                    $difficulty,
                    $estimated_hours
                ]);

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                header(
                    "Location: manage_topics.php?course_id=" .
                    $course_id . "&added=1"
                );
                exit;
            }

        // Mark topic completed or incomplete
        } elseif ($action === "toggle_topic") {

            $topic_id = (int)($_POST["topic_id"] ?? 0);

            $check = $pdo->prepare(
                "SELECT t.id, t.is_completed
                 FROM topics t
                 INNER JOIN courses c ON t.course_id = c.id
                 WHERE t.id = ? AND c.id = ? AND c.user_id = ?"
            );

            $check->execute([$topic_id, $course_id, $user_id]);
            $topic = $check->fetch();

            if (!$topic) {
                $errors[] = "Topic not found.";
            } else {

                $new_status = $topic["is_completed"] ? 0 : 1;

                $completed_at = $new_status
                    ? date("Y-m-d H:i:s")
                    : null;

                $update = $pdo->prepare(
                    "UPDATE topics
                     SET is_completed = ?,
                         completed_at = ?,
                         last_touched_at = NOW()
                     WHERE id = ?"
                );

                $update->execute([
                    $new_status,
                    $completed_at,
                    $topic_id
                ]);

                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                header(
                    "Location: manage_topics.php?course_id=" .
                    $course_id . "&updated=1"
                );
                exit;
            }

        } else {
            $errors[] = "Invalid action.";
        }
    }
}

// Fetch topics for selected course
$topics = [];

if ($selected_course) {

    $topicStmt = $pdo->prepare(
        "SELECT id, name, difficulty, estimated_hours,
                is_completed, completed_at
         FROM topics
         WHERE course_id = ?
         ORDER BY id DESC"
    );

    $topicStmt->execute([$course_id]);
    $topics = $topicStmt->fetchAll();
}

// Calculate progress
$total_topics = count($topics);
$completed_topics = 0;
$total_hours = 0;
$completed_hours = 0;

foreach ($topics as $topic) {

    $total_hours += (float)$topic["estimated_hours"];

    if ($topic["is_completed"]) {
        $completed_topics++;
        $completed_hours += (float)$topic["estimated_hours"];
    }
}

$progress = $total_topics > 0
    ? round(($completed_topics / $total_topics) * 100)
    : 0;

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Manage Topics | StudyOrbit</title>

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

button,
input,
select {
    font-family: inherit;
}

.dashboard {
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

.sidebar h2 {
    color: white;
    font-size: 25px;
    margin-bottom: 45px;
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
    color: #e6e3ff;
}

/* MAIN CONTENT */

.main-content {
    flex: 1;
    padding: 40px;
    min-width: 0;
}

.page-header {
    margin-bottom: 30px;
}

.page-header h1 {
    font-size: 28px;
    color: #25263a;
}

.page-header p {
    color: #85869a;
    margin-top: 10px;
    line-height: 1.5;
}

/* CONTENT CARD */

.content-card {
    background: white;
    max-width: 850px;
    padding: 35px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.03);
    margin-bottom: 25px;
}

.content-card h2 {
    font-size: 20px;
    margin-bottom: 22px;
}

/* FORM */

.form-group {
    margin-bottom: 23px;
}

.form-group label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 10px;
    color: #34354a;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 14px;
    border: 1px solid #dedfeb;
    border-radius: 9px;
    outline: none;
    font-size: 14px;
    background: white;
}

.form-group input:focus,
.form-group select:focus {
    border-color: #6558db;
    box-shadow: 0 0 0 3px rgba(101,88,219,0.1);
}

.form-help {
    display: block;
    margin-top: 8px;
    color: #85869a;
    font-size: 12px;
    line-height: 1.5;
}

/* BUTTONS */

.submit-button {
    background: #6558db;
    color: white;
    border: none;
    padding: 14px 25px;
    border-radius: 9px;
    font-size: 14px;
    font-weight: bold;
    cursor: pointer;
}

.submit-button:hover {
    background: #5145cd;
}

/* TOPIC LIST */

.topic-item {
    border: 1px solid #ececf3;
    border-radius: 10px;
    padding: 17px;
    margin-bottom: 13px;

    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
}

.topic-item.completed {
    background: #f6fcf8;
}

.topic-info {
    flex: 1;
    min-width: 0;
}

.topic-item h3 {
    font-size: 16px;
    margin-bottom: 8px;
    overflow-wrap: anywhere;
}

.topic-meta {
    color: #85869a;
    font-size: 13px;
    line-height: 1.6;
}

.status {
    font-size: 12px;
    margin-top: 8px;
    color: #16834a;
}

.difficulty {
    font-size: 12px;
    font-weight: bold;
    padding: 6px 10px;
    border-radius: 20px;
    text-transform: capitalize;
    white-space: nowrap;
}

.easy {
    background: #e7f8ee;
    color: #16834a;
}

.medium {
    background: #fff5df;
    color: #a56a00;
}

.hard {
    background: #fff0f0;
    color: #c62828;
}

.toggle-button {
    padding: 10px 14px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
    font-size: 12px;
    white-space: nowrap;
    background: #e7f8ee;
    color: #16834a;
}

.toggle-button.incomplete {
    background: #f0effa;
    color: #6558db;
}

/* PROGRESS */

.progress-track {
    height: 9px;
    background: #eeeefa;
    border-radius: 10px;
    overflow: hidden;
    margin-top: 14px;
}

.progress-fill {
    height: 100%;
    background: #6558db;
    border-radius: 10px;
}

.progress-text {
    font-size: 13px;
    color: #6558db;
    margin-top: 10px;
}

.progress-details {
    display: flex;
    flex-wrap: wrap;
    gap: 25px;
    color: #85869a;
    font-size: 13px;
    margin-top: 12px;
}

/* ALERTS */

.alert {
    max-width: 850px;
    margin-bottom: 20px;
    padding: 15px;
    border-radius: 9px;
    font-size: 14px;
    line-height: 1.7;
}

.alert.error {
    background: #fff0f0;
    color: #c62828;
}

.alert.success {
    background: #edfff3;
    color: #16834a;
}

.empty-message {
    text-align: center;
    color: #85869a;
    padding: 25px 10px;
}

/* RESPONSIVE */

@media (max-width: 600px) {

    .dashboard {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        min-height: auto;
        padding: 20px;
    }

    .sidebar h2 {
        margin-bottom: 15px;
    }

    .sidebar-bottom {
        margin-top: 15px;
    }

    .main-content {
        padding: 20px;
    }

    .content-card {
        padding: 22px;
    }

    .topic-item {
        align-items: flex-start;
        flex-direction: column;
    }

    .toggle-button {
        width: 100%;
    }
}

</style>

</head>

<body>

<div class="dashboard">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <h2>StudyOrbit</h2>

        <div class="sidebar-menu">

            <a href="dashboard.php">Dashboard</a>

            <a href="my_courses.php">My Courses</a>

            <a href="add_course.php">Add Course</a>

            <a href="manage_topics.php" class="active">Manage Topics</a>

            <a href="generate_schedule.php">Generate Schedule</a>

            <a href="daily_schedule.php">Daily Study Schedule</a>

            <a href="progress_tracker.php">Progress Tracker</a>

            <a href="weak_topics.php">Weak Topics</a>

            <a href="weekly_report.php">Reports</a>

        </div>

        <div class="sidebar-bottom">

            <a href="../auth/logout.php">↪ Logout</a>

        </div>

    </aside>


    <!-- MAIN CONTENT -->

    <main class="main-content">

        <div class="page-header">

            <h1>Manage Topics</h1>

            <p>
                Organize your topics and track your learning progress.
            </p>

        </div>


        <!-- ALERTS -->

        <?php if (!empty($errors)): ?>

            <div class="alert error">

                <?php foreach ($errors as $error): ?>

                    <p><?= htmlspecialchars($error) ?></p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <?php if (isset($_GET["added"])): ?>

            <div class="alert success">
                Topic added successfully!
            </div>

        <?php endif; ?>


        <?php if (isset($_GET["updated"])): ?>

            <div class="alert success">
                Topic status updated successfully!
            </div>

        <?php endif; ?>


        <!-- COURSE SELECTION -->

        <div class="content-card">

            <h2>Select Course</h2>

            <?php if (empty($courses)): ?>

                <p class="empty-message">
                    You have not added any courses yet.
                </p>

            <?php else: ?>

                <form method="GET">

                    <div class="form-group">

                        <label for="course_id">Choose a Course</label>

                        <select
                            name="course_id"
                            id="course_id"
                            onchange="this.form.submit()"
                            required
                        >

                            <option value="">Select a course</option>

                            <?php foreach ($courses as $course): ?>

                                <option
                                    value="<?= (int)$course["id"] ?>"
                                    <?= $course_id === (int)$course["id"] ? "selected" : "" ?>
                                >
                                    <?= htmlspecialchars($course["name"]) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </form>

            <?php endif; ?>

        </div>


        <?php if ($selected_course): ?>


            <!-- ADD TOPIC -->

            <div class="content-card">

                <h2>
                    Add Topic to
                    <?= htmlspecialchars($selected_course["name"]) ?>
                </h2>

                <form method="POST">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                    >

                    <input
                        type="hidden"
                        name="course_id"
                        value="<?= $course_id ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="add_topic"
                    >

                    <div class="form-group">

                        <label for="topic_name">Topic Name</label>

                        <input
                            type="text"
                            name="topic_name"
                            id="topic_name"
                            maxlength="150"
                            placeholder="e.g. Convolutional Neural Network"
                            required
                        >

                    </div>

                    <div class="form-group">

                        <label for="difficulty">Difficulty Level</label>

                        <select name="difficulty" id="difficulty">

                            <option value="easy">Easy</option>
                            <option value="medium" selected>Medium</option>
                            <option value="hard">Hard</option>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="estimated_hours">Estimated Study Hours</label>

                        <input
                            type="number"
                            name="estimated_hours"
                            id="estimated_hours"
                            min="0.01"
                            max="999.99"
                            step="any"
                            placeholder="e.g. 3"
                            required
                        >

                        <span class="form-help">
                            Enter your estimated study time in hours.
                        </span>

                    </div>

                    <button type="submit" class="submit-button">
                        Add Topic
                    </button>

                </form>

            </div>


            <!-- TOPIC PROGRESS -->

            <div class="content-card">

                <h2>Topic Progress</h2>

                <p>
                    <?= $completed_topics ?> of <?= $total_topics ?>
                    topics completed
                </p>

                <div class="progress-track">

                    <div
                        class="progress-fill"
                        style="width: <?= $progress ?>%;"
                    ></div>

                </div>

                <p class="progress-text">
                    <?= $progress ?>% Completed
                </p>

                <div class="progress-details">

                    <span>
                        Total estimated hours:
                        <?= number_format($total_hours, 2) ?>
                    </span>

                    <span>
                        Completed hours:
                        <?= number_format($completed_hours, 2) ?>
                    </span>

                </div>

            </div>


            <!-- TOPIC LIST -->

            <div class="content-card">

                <h2>Topics in This Course</h2>

                <?php if (empty($topics)): ?>

                    <p class="empty-message">
                        No topics added yet. Add your first topic above.
                    </p>

                <?php else: ?>

                    <?php foreach ($topics as $topic): ?>

                        <div class="topic-item <?= $topic["is_completed"] ? "completed" : "" ?>">

                            <div class="topic-info">

                                <h3>
                                    <?= htmlspecialchars($topic["name"]) ?>
                                </h3>

                                <p class="topic-meta">
                                    Estimated time:
                                    <?= htmlspecialchars($topic["estimated_hours"]) ?>
                                    hours
                                </p>

                                <p class="status">
                                    <?= $topic["is_completed"]
                                        ? "✓ Completed"
                                        : "Not completed" ?>
                                </p>

                            </div>

                            <span class="difficulty <?= htmlspecialchars($topic["difficulty"]) ?>">
                                <?= htmlspecialchars($topic["difficulty"]) ?>
                            </span>

                            <form method="POST">

                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="course_id"
                                    value="<?= $course_id ?>"
                                >

                                <input
                                    type="hidden"
                                    name="topic_id"
                                    value="<?= (int)$topic["id"] ?>"
                                >

                                <input
                                    type="hidden"
                                    name="action"
                                    value="toggle_topic"
                                >

                                <button
                                    type="submit"
                                    class="toggle-button <?= $topic["is_completed"] ? "incomplete" : "" ?>"
                                >
                                    <?= $topic["is_completed"]
                                        ? "Mark Incomplete"
                                        : "Mark Completed" ?>
                                </button>

                            </form>

                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        <?php endif; ?>

    </main>

</div>

</body>
</html>
