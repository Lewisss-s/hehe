<?php
session_start();

// Already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: pages/dashboard.php");
    exit;
}

$error = "";

try {
    require_once __DIR__ . '/classes/User.php';

    if (isset($_POST['login'])) {
        $user = new User();
        $user->username = trim($_POST['username'] ?? '');
        $user->password = $_POST['password'] ?? '';

        if ($user->login()) {
            $_SESSION['user_id'] = $user->user_id;
            $_SESSION['role']    = $user->role;
            $_SESSION['name']    = $user->full_name;
            header("Location: pages/dashboard.php");
            exit;
        } else {
            $error = "Invalid username or password.";
        }
    }
} catch (PDOException $e) {
    $error = "Cannot connect to the database. Make sure MySQL is running and 'grading_db' exists (run db.sql first). Error: " . $e->getMessage();
} catch (Exception $e) {
    $error = "Unexpected error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - Student Grading System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <h2>Student Grading System</h2>

        <form action="index.php" method="post">
            <?php if ($error): ?>
                <p class="error"><?php echo htmlspecialchars($error); ?></p>
            <?php endif; ?>

            <label>Username</label>
            <input type="text" name="username"
                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                   required autofocus>

            <label>Password</label>
            <input type="password" name="password" required>

            <button type="submit" name="login">Log In</button>
        </form>

        <p class="link">Don't have an account? <a href="pages/register.php">Register here</a></p>
    </div>
</body>
</html>
