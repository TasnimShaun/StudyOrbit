
<?php
session_start();

require_once __DIR__ . "/../config/db.php";

$email = "";
$errors = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $csrf_token = $_POST["csrf_token"] ?? "";

    if (
        empty($csrf_token) ||
        !hash_equals($_SESSION["csrf_token"], $csrf_token)
    ) {
        $errors = "Invalid request. Please refresh the page.";

    } elseif (empty($email) || empty($password)) {
        $errors = "Please enter your email and password.";

    } else {
        try {
            $stmt = $pdo->prepare(
                "SELECT id, name, email, password_hash, role
                 FROM users WHERE email = ?"
            );

            $stmt->execute([$email]);
            $user = $stmt->fetch();

            // Only students can use this login page
            if (
                $user &&
                $user["role"] === "student" &&
                password_verify($password, $user["password_hash"])
            ) {
                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["id"];
                $_SESSION["user_name"] = $user["name"];
                $_SESSION["user_email"] = $user["email"];
                $_SESSION["user_role"] = $user["role"];
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                header("Location: ../student/dashboard.php");
                exit;

            } else {
                $errors = "Invalid student email or password.";
            }

        } catch (PDOException $e) {
            $errors = "Something went wrong. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login | StudyOrbit</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="auth-body">

<div class="auth-container">

    <div class="auth-brand">
        <h1 class="brand-name">StudyOrbit</h1>
        <p>Your journey to smarter exam preparation starts here.</p>

        <div class="auth-illustration">
            <div class="book-icon">📚</div>
            <h2>Plan smarter.<br>Study better.</h2>
            <p>Organize your revision and achieve your academic goals.</p>
        </div>
    </div>

    <div class="auth-form-section">

        <div class="form-header">
            <span class="welcome-text">STUDENT PORTAL</span>
            <h2>Student Sign In</h2>
            <p>Continue your exam preparation with StudyOrbit.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert error">
                <p><?= htmlspecialchars($errors) ?></p>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>">

            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email"
                    placeholder="Enter your email"
                    value="<?= htmlspecialchars($email) ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                    placeholder="Enter your password" required>
            </div>

            <button type="submit" class="auth-button">
                Student Sign In
            </button>

        </form>

        <p class="login-link">
            Don't have an account?
            <a href="register.php">Create Account</a>
        </p>

        <p class="login-link">
            Are you an administrator?
            <a href="admin_login.php">Admin Login</a>
        </p>

    </div>
</div>

</body>
</html>
