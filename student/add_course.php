
<?php

session_start();

require_once __DIR__ . "/../config/db.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../auth/login.php");
    exit;
}

// Only students can access
if ($_SESSION["user_role"] !== "student") {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

$errors = [];

$course_name = "";
$exam_date = "";
$daily_hours = "";
$template_id = "";

// Generate CSRF token
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Fetch admin course templates
$templateStmt = $pdo->query(
    "SELECT id, name FROM template_courses ORDER BY name ASC"
);

$templates = $templateStmt->fetchAll();

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $course_name = trim($_POST["course_name"] ?? "");
    $exam_date = $_POST["exam_date"] ?? "";
    $daily_hours = $_POST["daily_hours"] ?? "";
    $template_id = $_POST["template_id"] ?? "";
    $csrf_token = $_POST["csrf_token"] ?? "";

    // Validate CSRF
    if (
        empty($csrf_token) ||
        !hash_equals($_SESSION["csrf_token"], $csrf_token)
    ) {
        $errors[] = "Invalid request. Please refresh the page.";
    } else {

        $selectedTemplate = null;

        // Validate selected template
        if ($template_id !== "") {

            if (
                !ctype_digit((string)$template_id) ||
                (int)$template_id <= 0
            ) {
                $errors[] = "Please select a valid course template.";
            } else {

                $stmt = $pdo->prepare(
                    "SELECT id, name
                     FROM template_courses
                     WHERE id = ?"
                );

                $stmt->execute([(int)$template_id]);

                $selectedTemplate = $stmt->fetch();

                if (!$selectedTemplate) {
                    $errors[] = "Selected course template does not exist.";
                } else {
                    // Use the template name as course name
                    $course_name = $selectedTemplate["name"];
                }
            }

        } else {

            // Custom course name validation
            if ($course_name === "") {
                $errors[] = "Course name is required.";
            }
        }

        // Validate exam date
        $date = DateTime::createFromFormat("Y-m-d", $exam_date);

        if (
            !$date ||
            $date->format("Y-m-d") !== $exam_date ||
            $exam_date < date("Y-m-d")
        ) {
            $errors[] = "Please select a valid exam date (today or later).";
        }

        // Validate daily study hours
        if (
            !is_numeric($daily_hours) ||
            (float)$daily_hours <= 0 ||
            (float)$daily_hours > 24
        ) {
            $errors[] = "Daily study hours must be between 0 and 24.";
        }

        // Save course
        if (empty($errors)) {

            try {

                $pdo->beginTransaction();

                // Insert course
                $stmt = $pdo->prepare(
                    "INSERT INTO courses
                    (user_id, name, exam_date, daily_hours)
                    VALUES (?, ?, ?, ?)"
                );

                $stmt->execute([
                    $user_id,
                    $course_name,
                    $exam_date,
                    $daily_hours
                ]);

                $newCourseId = $pdo->lastInsertId();

                // Copy admin template topics into student's course
                if ($selectedTemplate) {

                    $topicStmt = $pdo->prepare(
                        "INSERT INTO topics
                        (course_id, name, difficulty, estimated_hours)
                        SELECT ?, name, difficulty, estimated_hours
                        FROM template_topics
                        WHERE template_course_id = ?"
                    );

                    $topicStmt->execute([
                        $newCourseId,
                        $selectedTemplate["id"]
                    ]);
                }

                $pdo->commit();

                // Refresh CSRF token
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                // Redirect after successful insertion
                header("Location: dashboard.php?added=1");
                exit;

            } catch (Throwable $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $errors[] = "Unable to add course. Please try again.";
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Course | StudyOrbit</title>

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
            flex-shrink: 0;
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

        /* Form Card */

        .form-card {
            background: white;
            max-width: 700px;
            padding: 35px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }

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

        .template-info {
            background: #f1efff;
            color: #5145cd;
            padding: 14px;
            border-radius: 9px;
            font-size: 13px;
            line-height: 1.6;
            margin-bottom: 23px;
        }

        /* Buttons */

        .button-group {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }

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

        .cancel-button {
            background: #f0effa;
            color: #6558db;
            padding: 14px 25px;
            border-radius: 9px;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        /* Error Message */

        .alert {
            max-width: 700px;
            margin-bottom: 20px;
            padding: 15px;
            border-radius: 9px;
            background: #fff0f0;
            color: #c62828;
            font-size: 14px;
            line-height: 1.7;
        }

        /* Responsive */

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

            .form-card {
                padding: 22px;
            }

            .button-group {
                flex-direction: column;
            }

            .submit-button,
            .cancel-button {
                text-align: center;
            }
        }

    </style>

</head>

<body>

<div class="dashboard">

    <!-- SIDEBAR -->

    <aside class="sidebar">

        <h2>StudyOrbit</h2>

        <a href="dashboard.php">Dashboard</a>
        <a href="my_courses.php">My Courses</a>
        <a href="add_course.php" class="active">Add Course</a>
        <a href="manage_topics.php">Manage Topics</a>
        <a href="generate_schedule.php">Generate Schedule</a>
        <a href="daily_schedule.php">Daily Study Schedule</a>
        <a href="progress_tracker.php">Progress Tracker</a>
        <a href="weak_topics.php">Weak Topics</a>
        <a href="weekly_report.php">Reports</a>

    </aside>


    <!-- MAIN CONTENT -->

    <main class="main-content">

        <div class="page-header">

            <h1>Add New Course</h1>

            <p>
                Select an admin course template or create
                your own custom course.
            </p>

        </div>


        <!-- ERROR MESSAGES -->

        <?php if (!empty($errors)): ?>

            <div class="alert">

                <?php foreach ($errors as $error): ?>

                    <p><?= htmlspecialchars($error) ?></p>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>


        <!-- ADD COURSE FORM -->

        <div class="form-card">

            <form method="POST" action="">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                >

                <!-- Course Template -->

                <div class="form-group">

                    <label for="template_id">
                        Choose Course Template (Optional)
                    </label>

                    <select id="template_id" name="template_id">

                        <option value="">
                            Create a Custom Course
                        </option>

                        <?php foreach ($templates as $template): ?>

                            <option
                                value="<?= (int)$template["id"] ?>"
                                <?= (string)$template_id === (string)$template["id"] ? "selected" : "" ?>
                            >
                                <?= htmlspecialchars($template["name"]) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                    <span class="form-help">
                        Select an admin template to automatically import its topics.
                    </span>

                </div>


                <div class="template-info" id="templateInfo">

                    <strong>Template selected:</strong>
                    Its predefined topics will automatically be added to your course.

                </div>


                <!-- Custom Course Name -->

                <div class="form-group" id="customCourseGroup">

                    <label for="course_name">Course Name</label>

                    <input
                        type="text"
                        id="course_name"
                        name="course_name"
                        placeholder="e.g. Database Systems"
                        maxlength="150"
                        value="<?= htmlspecialchars($course_name) ?>"
                    >

                    <span class="form-help">
                        Enter your own course name when creating a custom course.
                    </span>

                </div>


                <!-- Exam Date -->

                <div class="form-group">

                    <label for="exam_date">Exam Date</label>

                   <input
                    type="text"
                    id="exam_date"
                    name="exam_date"
                    placeholder="YYYY-MM-DD"
                    maxlength="10"
                    inputmode="numeric"
                    pattern="[0-9]{4}-[0-9]{2}-[0-9]{2}"
                    value="<?= htmlspecialchars($exam_date) ?>"
                    required
                >

                </div>


                <!-- Daily Hours -->

                <div class="form-group">

                    <label for="daily_hours">
                        Daily Available Study Hours
                    </label>

                    <input
                        type="number"
                        id="daily_hours"
                        name="daily_hours"
                        placeholder="e.g. 2.5"
                        min="0.01"
                        max="24"
                        step="any"
                        value="<?= htmlspecialchars($daily_hours) ?>"
                        required
                    >

                    <span class="form-help">
                        Enter how many hours you can study this course daily.
                    </span>

                </div>


                <div class="button-group">

                    <button type="submit" class="submit-button">
                        Save Course
                    </button>

                    <a href="dashboard.php" class="cancel-button">
                        Cancel
                    </a>

                </div>

            </form>

        </div>

    </main>

</div>


<script>

    const templateSelect = document.getElementById("template_id");
    const customCourseGroup = document.getElementById("customCourseGroup");
    const courseNameInput = document.getElementById("course_name");
    const templateInfo = document.getElementById("templateInfo");

    function updateCourseForm() {

        if (templateSelect.value !== "") {

            customCourseGroup.style.display = "none";
            courseNameInput.required = false;

            templateInfo.style.display = "block";

        } else {

            customCourseGroup.style.display = "block";
            courseNameInput.required = true;

            templateInfo.style.display = "none";
        }
    }

    templateSelect.addEventListener("change", updateCourseForm);

    updateCourseForm();

    const examDateInput = document.getElementById("exam_date");

examDateInput.addEventListener("input", function () {

    let digits = this.value.replace(/\D/g, "");

    // Maximum 8 digits: YYYYMMDD
    digits = digits.substring(0, 8);

    let formatted = digits;

    if (digits.length > 4) {
        formatted = digits.substring(0, 4) + "-" + digits.substring(4);
    }

    if (digits.length > 6) {
        formatted =
            digits.substring(0, 4) + "-" +
            digits.substring(4, 6) + "-" +
            digits.substring(6, 8);
    }

    this.value = formatted;
});

</script>

</body>
</html>
