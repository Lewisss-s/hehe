<?php
$msg   = "";
$error = "";

try {
    require_once __DIR__ . '/../classes/User.php';

    if (isset($_POST['register'])) {
        $full_name        = trim($_POST['full_name']        ?? '');
        $username         = trim($_POST['username']         ?? '');
        $password         = $_POST['password']              ?? '';
        $confirm_password = $_POST['confirm_password']      ?? '';
        $role             = $_POST['role']                  ?? '';

        if (empty($full_name) || empty($username) || empty($password) || empty($role)) {
            $error = "All fields are required.";
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters.";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";
        } else {
            $user = new User();
            if ($user->register($username, $password, $full_name, $role)) {
                $msg = "Registration successful!";
            } else {
                // will show the actual reason if duplicate username, DB error, etc.
                $error = $user->db_error ?: "Registration failed. Please try again.";
            }
        }
    }
} catch (PDOException $e) {
    $error = "Cannot connect to the database. Please make sure MySQL is running and the database 'grading_db' exists (run db.sql first). Error: " . $e->getMessage();
} catch (Exception $e) {
    $error = "Unexpected error: " . $e->getMessage();
}

// Keep form values so the user doesn't have to retype everything
$fv = [
    'full_name' => htmlspecialchars(trim($_POST['full_name'] ?? '')),
    'username'  => htmlspecialchars(trim($_POST['username']  ?? '')),
    'role'      => $_POST['role'] ?? 'teacher',
];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register - Student Grading System</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <h2>Register New Account</h2>

        <?php if ($error): ?>
            <p class="error"><?php echo $error; ?></p>
        <?php endif; ?>

        <?php if ($msg): ?>
            <p class="success">
                <?php echo htmlspecialchars($msg); ?>
                &nbsp;<a href="../index.php">Go to Login &rarr;</a>
            </p>
        <?php else: ?>

        <form action="register.php" method="post">
            <label>Full Name</label>
            <input type="text" name="full_name" value="<?php echo $fv['full_name']; ?>" required autofocus>

            <label>Username</label>
            <input type="text" name="username" value="<?php echo $fv['username']; ?>" required>

            <label>Password <span style="font-weight:normal;font-size:12px;color:#999">(min 6 characters)</span></label>
            <input type="password" name="password" required>

            <label>Confirm Password</label>
            <input type="password" name="confirm_password" required>

            <label>Role</label>
            <select name="role" required>
                <option value="teacher"   <?php echo ($fv['role'] === 'teacher'   ? 'selected' : ''); ?>>Teacher</option>
                <option value="registrar" <?php echo ($fv['role'] === 'registrar' ? 'selected' : ''); ?>>Registrar</option>
            </select>

            <button type="submit" name="register">Register</button>
        </form>

        <?php endif; ?>

        <p class="link"><a href="../index.php">Back to Login</a></p>
    </div>
</body>
</html>
