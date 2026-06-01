<?php
require_once 'inc/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM payroll WHERE employee_id = ? ORDER BY month DESC");
$stmt->execute([$userId]);
$payrolls = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payroll - HRMS</title>
    <link rel="stylesheet" href="css/style2.css">
</head>
<body>
    <div class="main-header">
        <div class="logo"><h1>HRMS</h1></div>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="attendance.php">Attendance</a>
            <a href="leave.php">Leave</a>
            <a href="payroll.php">Payroll</a>
            <a href="settings.php">Settings</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>
    <div class="container">
        <div class="card">
            <h2>Salary Slips</h2>
            <table class="data-table">
                <thead><tr><th>Month</th><th>Basic</th><th>Allowances</th><th>Deductions</th><th>Net Salary</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach ($payrolls as $p): ?>
                    <tr>
                        <td><?php echo $p['month']; ?></td>
                        <td>₹<?php echo number_format($p['basicSalary'],2); ?></td>
                        <td>₹<?php echo number_format($p['allowances'],2); ?></td>
                        <td>₹<?php echo number_format($p['deductions'],2); ?></td>
                        <td><strong>₹<?php echo number_format($p['netSalary'],2); ?></strong></td>
                        <td><?php echo ucfirst($p['status']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($payrolls)): ?><tr><td colspan="6">No payroll records found.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>