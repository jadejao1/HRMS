<?php
require_once 'inc/config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $phone = $_POST['phone'] ?? '';
    $department = $_POST['department'] ?? '';
    $position = $_POST['position'] ?? '';
    $joiningDate = $_POST['joiningDate'] ?? date('Y-m-d');
    
    $stmt = $pdo->prepare("INSERT INTO employees (name, email, password, phone, department, position, joining_date, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
    if ($stmt->execute([$name, $email, $password, $phone, $department, $position, $joiningDate])) {
        $success = "Registration successful! Awaiting admin approval.";
    } else {
        $error = "Registration failed. Email may already exist.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - HRMS</title>
    <link rel="stylesheet" href="css/style2.css">
</head>
<body>
    <div class="auth-container">
        <h1 style="text-align:center">Employee Registration</h1>
        <?php if (isset($success)) echo "<div class='message success'>$success</div>"; ?>
        <?php if (isset($error)) echo "<div class='message error'>$error</div>"; ?>
        <form method="POST">
            <div class="form-group"><label>Full Name *</label><input type="text" name="name" required></div>
            <div class="form-group"><label>Email *</label><input type="email" name="email" required></div>
            <div class="form-group"><label>Password * (min 6 chars)</label><input type="password" name="password" required></div>
            <div class="form-group"><label>Confirm Password</label><input type="password" name="confirm" required></div>
            <div class="form-group"><label>Phone</label><input type="text" name="phone"></div>
            <div class="form-group"><label>Department</label><select name="department"><option>Engineering</option><option>Marketing</option><option>Sales</option><option>HR</option><option>Finance</option></select></div>
            <div class="form-group"><label>Position</label><input type="text" name="position"></div>
            <div class="form-group"><label>Joining Date</label><input type="date" name="joiningDate"></div>
            <button type="submit">Register</button>
        </form>
        <p style="text-align:center; margin-top:1rem;"><a href="login.php">Back to Login</a></p>
    </div>
    <script>
        document.querySelector('form').addEventListener('submit', function(e) {
            let pwd = document.querySelector('[name=password]').value;
            let confirm = document.querySelector('[name=confirm]').value;
            if (pwd !== confirm) { alert('Passwords do not match'); e.preventDefault(); }
            if (pwd.length < 6) { alert('Password must be at least 6 characters'); e.preventDefault(); }
        });
    </script>
</body>
</html>