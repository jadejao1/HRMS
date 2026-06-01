<?php
require_once 'inc/auth.php';
requireLogin();
if (isAdmin()) header('Location: admin.php');
require_once 'inc/functions.php';

$userId = $_SESSION['user_id'];
$user = getUserData($pdo, $userId);
$today = date('Y-m-d');
$yearMonth = date('Y-m');

// Attendance count this month
$stmt = $pdo->prepare("SELECT COUNT(*) as present FROM attendance WHERE employee_id = ? AND date LIKE ? AND status = 'present'");
$stmt->execute([$userId, "$yearMonth%"]);
$present = $stmt->fetch(PDO::FETCH_ASSOC)['present'];

// Pending leaves count
$stmt = $pdo->prepare("SELECT COUNT(*) as pending FROM leave_requests WHERE employee_id = ? AND status = 'pending'");
$stmt->execute([$userId]);
$pendingLeaves = $stmt->fetch(PDO::FETCH_ASSOC)['pending'];

// Last salary
$stmt = $pdo->prepare("SELECT netSalary FROM payroll WHERE employee_id = ? ORDER BY month DESC LIMIT 1");
$stmt->execute([$userId]);
$lastSalary = $stmt->fetch(PDO::FETCH_ASSOC);
$lastSalary = $lastSalary ? '₹' . $lastSalary['netSalary'] : '₹0';

// Current month salary calculation
$salaryCalc = calculateMonthlySalary($pdo, $userId, $yearMonth);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Employee Dashboard</title>
    <link rel="stylesheet" href="css/style2.css">
</head>
<body>
    <div class="main-header">
        <div class="logo"><h1>HRMS Employee Portal</h1></div>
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
            <h2>Welcome, <?php echo htmlspecialchars($user['name']); ?>!</h2>
            <p>ID: <?php echo $user['id']; ?> | Dept: <?php echo htmlspecialchars($user['department'] ?? 'N/A'); ?></p>
        </div>
        <div class="stats-grid">
            <div class="stat-card"><h3>Attendance (This Month)</h3><div class="stat-number"><?php echo $present; ?></div><p>days present</p></div>
            <div class="stat-card"><h3>Pending Leaves</h3><div class="stat-number"><?php echo $pendingLeaves; ?></div></div>
            <div class="stat-card"><h3>Last Salary</h3><div class="stat-number"><?php echo $lastSalary; ?></div></div>
        </div>

        <div class="card">
            <h3>Current Month Salary Summary</h3>
            <?php if ($salaryCalc): ?>
            <div class="info-grid" style="grid-template-columns:repeat(3,1fr);">
                <div><strong>Monthly Salary:</strong> ₹<?php echo $salaryCalc['monthlySalary']; ?></div>
                <div><strong>Present Days:</strong> <?php echo $salaryCalc['presentDays']; ?></div>
                <div><strong>Leave Days:</strong> <?php echo $salaryCalc['leaveDays']; ?></div>
                <div><strong>Worked Hours:</strong> <?php echo $salaryCalc['totalWorkedHours']; ?> hrs</div>
                <div><strong>Missing Hours:</strong> <?php echo $salaryCalc['missingHours']; ?> hrs</div>
                <div><strong>Overtime Hours:</strong> <?php echo $salaryCalc['overtimeHours']; ?> hrs</div>
                <div><strong>Deduction:</strong> ₹<?php echo $salaryCalc['deductionAmount']; ?></div>
                <div><strong>Overtime Pay:</strong> ₹<?php echo $salaryCalc['overtimePayment']; ?></div>
                <div><strong>Final Salary:</strong> <strong>₹<?php echo $salaryCalc['finalSalary']; ?></strong></div>
            </div>
            <?php else: ?>
            <p>No salary assigned yet. Contact admin.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>