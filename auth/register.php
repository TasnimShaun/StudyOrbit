
<?php

session_start();

require_once __DIR__ . "/../config/db.php";

$name = "";
$email = "";
$errors = [];
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    // Validate name
    if (empty($name)) {
        $errors[] = "Name is required.";
    }

    // Validate email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    // Validate password
    if (strlen($password) < 8) {
        $errors[] = "Password must contain at least 8 characters.";
    }

    // Confirm password
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match.";
    }

    // Save user if validation passes
    if (empty($errors)) {

        try {

            $check = $pdo->prepare(
                "SELECT id FROM users WHERE email = ?"
            );

            $check->execute([$email]);

            if ($check->fetch()) {

                $errors[] = "This email is already registered.";

            } else {

                $password_hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare(
                    "INSERT INTO users (name, email, password_hash)
                     VALUES (?, ?, ?)"
                );

                $stmt->execute([
                    $name,
                    $email,
                    $password_hash
                ]);

                $success = "Registration successful! You can now log in.";

                $name = "";
                $email = "";
            }

        } catch (PDOException $e) {

            $errors[] = "Something went wrong. Please try again.";

        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Account | StudyOrbit</title>

    <link rel="stylesheet" href="../assets/css/style.css">

</head>

<body class="auth-body">

    <div class="auth-container">

        <!-- LEFT SIDE: BRANDING SECTION -->

        <div class="auth-brand">

            <h1 class="brand-name">StudyOrbit</h1>

            <p>Your journey to smarter exam preparation starts here.</p>

            <div class="auth-illustration">

                <div class="book-icon">📚</div>

                <h2>Plan smarter.<br>Study better.</h2>

                <p>
                    Organize your revision and achieve your academic goals.
                </p>

            </div>

        </div>


        <!-- RIGHT SIDE: REGISTRATION FORM -->

        <div class="auth-form-section">

            <div class="form-header">

                <span class="welcome-text">GET STARTED</span>

                <h2>Create your account</h2>

                <p>
                    Join StudyOrbit and make your exam preparation easier.
                </p>

            </div>


            <!-- ERROR MESSAGES -->

            <?php if (!empty($errors)): ?>

                <div class="alert error">

                    <?php foreach ($errors as $error): ?>

                        <p><?= htmlspecialchars($error) ?></p>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>


            <!-- SUCCESS MESSAGE -->

            <?php if ($success): ?>

                <div class="alert success">

                    <?= htmlspecialchars($success) ?>

                    <p>
                        <a href="login.php">Go to Login</a>
                    </p>

                </div>

            <?php endif; ?>


            <!-- REGISTRATION FORM -->

            <form method="POST" action="">

                <div class="form-group">

                    <label for="name">Full Name</label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        placeholder="Enter your full name"
                        value="<?= htmlspecialchars($name) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="email">Email Address</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Enter your email"
                        value="<?= htmlspecialchars($email) ?>"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Minimum 8 characters"
                        minlength="8"
                        required
                    >

                </div>


                <div class="form-group">

                    <label for="confirm_password">Confirm Password</label>

                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        placeholder="Enter password again"
                        required
                    >

                </div>


                <button type="submit" class="auth-button">
                    Create Account
                </button>

            </form>


            <p class="login-link">

                Already have an account?

                <a href="login.php">Sign in</a>

            </p>

        </div>

    </div>

</body>

</html>
