<?php
require_once 'inc/config.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    // Check admin
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['user_id'] = $admin['id'];
        $_SESSION['role'] = 'admin';
        $_SESSION['name'] = $admin['username'];
        header('Location: admin.php');
        exit;
    }
    
    // Check employee
    $stmt = $pdo->prepare("SELECT * FROM employees WHERE email = ?");
    $stmt->execute([$username]);
    $employee = $stmt->fetch();
    if ($employee && password_verify($password, $employee['password'])) {
        if ($employee['status'] === 'pending') {
            $error = "Your registration is pending approval.";
        } elseif ($employee['status'] === 'rejected') {
            $error = "Your registration was rejected.";
        } else {
            // Check if on approved leave today
            $today = date('Y-m-d');
            $stmt2 = $pdo->prepare("SELECT * FROM leave_requests WHERE employee_id = ? AND status = 'approved' AND start_date <= ? AND end_date >= ?");
            $stmt2->execute([$employee['id'], $today, $today]);
            $onLeave = $stmt2->fetch();
            if ($onLeave) {
                $stmt3 = $pdo->prepare("SELECT * FROM leave_overrides WHERE employee_id = ? AND enabled = 1 AND expires_at > NOW()");
                $stmt3->execute([$employee['id']]);
                if (!$stmt3->fetch()) {
                    $error = "You are on approved leave today. Contact admin for override.";
                }
            }
            if (!isset($error)) {
                $_SESSION['user_id'] = $employee['id'];
                $_SESSION['role'] = 'employee';
                $_SESSION['name'] = $employee['name'];
                header('Location: dashboard.php');
                exit;
            }
        }
    } else {
        $error = "Invalid credentials.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - HRMS</title>
    <link rel="stylesheet" href="css/style2.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-header"><h1>HRMS Portal</h1><p>Login to your account</p></div>
        <?php if (isset($error)) echo "<div class='message error'>$error</div>"; ?>
        <form method="POST">
            <div class="form-group"><label>Email or Admin Username</label><input type="text" name="username" required></div>
            <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
            <button type="submit">Login</button>
        </form>

        <p style="text-align:center; margin-top:1rem;"><a href="register.php">New? Register here</a></p>
    </div>
</body>
</html>