<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>StudyOrbit – Smart Exam Revision Planner</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-dark orbit-nav mb-0">
  <div class="container">
    <a class="navbar-brand" href="index.php">🪐 StudyOrbit</a>
    <div class="d-flex gap-2 align-items-center">
    <?php if (!empty($_SESSION['user_id'])): ?>
      <a href="dashboard.php">Dashboard</a>
      <a href="courses.php">Courses</a>
      <a href="checklist.php">Checklist</a>
      <a href="progress.php">Progress</a>
      <a href="weekly_report.php">Report</a>
      <a href="logout.php">Log out</a>
    <?php else: ?>
      <a href="login.php" class="nav-link-btn">Log in</a>
      <a href="register.php" class="btn btn-primary btn-sm">Get Started</a>
    <?php endif; ?>
    </div>
  </div>
</nav>
<main class="container py-4">
