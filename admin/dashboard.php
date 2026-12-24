
<?php
session_start();

require_once __DIR__ . "/../config/db.php";

// Only admin can access this page
if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["user_role"]) ||
    $_SESSION["user_role"] !== "admin"
) {
    header("Location: ../auth/login.php");
    exit;
}

// Total students
$stmt = $pdo->query("
    SELECT COUNT(*) FROM users
    WHERE role = 'student'
");
$totalStudents = (int)$stmt->fetchColumn();

// Total course templates
$stmt = $pdo->query("
    SELECT COUNT(*) FROM template_courses
");
$totalCourses = (int)$stmt->fetchColumn();

// Total topic templates
$stmt = $pdo->query("
    SELECT COUNT(*) FROM template_topics
");
$totalTopics = (int)$stmt->fetchColumn();

// Recent registered students
$stmt = $pdo->query("
    SELECT id, name, email, created_at
    FROM users
    WHERE role = 'student'
    ORDER BY created_at DESC
    LIMIT 5
");
$recentStudents = $stmt->fetchAll();

$adminName = $_SESSION["user_name"] ?? "Admin";
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | StudyOrbit</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f7f7fc;
            color: #25233a;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 245px;
            background: #29204f;
            color: white;
            padding: 28px 18px;
            flex-shrink: 0;
        }

        .brand {
            font-size: 25px;
            font-weight: bold;
            margin-bottom: 40px;
            padding-left: 10px;
        }

        .sidebar a {
            display: block;
            color: #d7d1eb;
            text-decoration: none;
            padding: 13px 15px;
            border-radius: 9px;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #6552a5;
            color: white;
        }

        .sidebar .logout {
            margin-top: 35px;
            color: #ffbaba;
        }

        /* Main */
        .main {
            flex: 1;
            padding: 35px;
            min-width: 0;
        }

        .header {
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 28px;
            margin-bottom: 9px;
        }

        .header p {
            color: #77748b;
            font-size: 14px;
        }

        /* Statistics */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 3px 15px rgba(30, 20, 70, 0.05);
        }

        .stat-card p {
            color: #77748b;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .stat-card h2 {
            font-size: 30px;
            color: #4d3b88;
        }

        /* Sections */
        .section {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 3px 15px rgba(30, 20, 70, 0.05);
        }

        .section h2 {
            font-size: 19px;
            margin-bottom: 20px;
        }

        /* Quick actions */
        .action-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .action-card {
            border: 1px solid #eeeaf7;
            border-radius: 12px;
            padding: 20px;
            text-decoration: none;
            color: #34265f;
            transition: 0.2s;
        }

        .action-card:hover {
            border-color: #8065cf;
            background: #faf9ff;
        }

        .action-card h3 {
            font-size: 15px;
            margin-bottom: 8px;
        }

        .action-card p {
            color: #89869b;
            font-size: 13px;
            line-height: 1.5;
        }

        /* Table */
        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 500px;
        }

        th, td {
            text-align: left;
            padding: 14px 12px;
            border-bottom: 1px solid #eeeef4;
            font-size: 13px;
        }

        th {
            color: #77748b;
            font-weight: 600;
        }

        td {
            color: #39364e;
        }

        .empty {
            text-align: center;
            color: #89869b;
            padding: 25px;
        }

        @media (max-width: 900px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 700px) {
            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
            }

            .main {
                padding: 22px 15px;
            }

            .stats-grid,
            .action-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <!-- Sidebar -->
    <aside class="sidebar">

        <div class="brand">StudyOrbit</div>

        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="manage_courses.php">Course Templates</a>
        <a href="manage_topics.php">Topic Templates</a>
        <a href="students.php">Students</a>

        <a href="../auth/logout.php" class="logout">Logout</a>

    </aside>

    <!-- Main -->
    <main class="main">

        <div class="header">
            <h1>Admin Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars($adminName); ?>.
                Manage StudyOrbit from here.</p>
        </div>

        <!-- Statistics -->
        <div class="stats-grid">

            <div class="stat-card">
                <p>Total Students</p>
                <h2><?php echo $totalStudents; ?></h2>
            </div>

            <div class="stat-card">
                <p>Course Templates</p>
                <h2><?php echo $totalCourses; ?></h2>
            </div>

            <div class="stat-card">
                <p>Topic Templates</p>
                <h2><?php echo $totalTopics; ?></h2>
            </div>

        </div>

        <!-- Quick Actions -->
        <section class="section">

            <h2>Quick Actions</h2>

            <div class="action-grid">

                <a href="manage_courses.php" class="action-card">
                    <h3>Manage Course Templates</h3>
                    <p>Add, edit and delete course templates.</p>
                </a>

                <a href="manage_topics.php" class="action-card">
                    <h3>Manage Topic Templates</h3>
                    <p>Create and organize topics for each course.</p>
                </a>

                <a href="students.php" class="action-card">
                    <h3>View Students</h3>
                    <p>See registered student information.</p>
                </a>

                <a href="../auth/logout.php" class="action-card">
                    <h3>Logout</h3>
                    <p>Securely leave the admin dashboard.</p>
                </a>

            </div>

        </section>

        <!-- Recent Students -->
        <section class="section">

            <h2>Recently Registered Students</h2>

            <?php if (count($recentStudents) > 0): ?>

                <div class="table-wrapper">

                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Registration Date</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($recentStudents as $student): ?>

                                <tr>
                                    <td>
                                        <?php echo htmlspecialchars($student["name"]); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student["email"]); ?>
                                    </td>

                                    <td>
                                        <?php echo htmlspecialchars($student["created_at"]); ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>
                    </table>

                </div>

            <?php else: ?>

                <div class="empty">
                    No students registered yet.
                </div>

            <?php endif; ?>

        </section>

    </main>

</div>

</body>
</html>
