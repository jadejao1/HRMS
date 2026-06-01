<?php
require_once 'inc/auth.php';
requireLogin();
require_once 'inc/functions.php';

$userId = $_SESSION['user_id'];

// Verify that this user actually exists in the employees table
$stmt = $pdo->prepare("SELECT id FROM employees WHERE id = ?");
$stmt->execute([$userId]);
if (!$stmt->fetch()) {
    // Invalid user – destroy session and redirect
    session_destroy();
    header('Location: login.php?error=invalid_account');
    exit;
}

$today = date('Y-m-d');
$yearMonth = date('Y-m');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    $currentTime = date('H:i:s');
    
    if ($action === 'checkin') {
        // Check if already checked in today
        $stmt = $pdo->prepare("SELECT id FROM attendance WHERE employee_id = ? AND date = ?");
        $stmt->execute([$userId, $today]);
        $exists = $stmt->fetch();
        
        if (!$exists) {
            $stmt = $pdo->prepare("INSERT INTO attendance (employee_id, date, check_in_time, status) VALUES (?, ?, ?, 'present')");
            $stmt->execute([$userId, $today, $currentTime]);
            $msg = "Checked in at " . date('h:i A');
        } else {
            $msg = "Already checked in today.";
        }
    } 
    elseif ($action === 'checkout') {
        // Update check_out_time for today's record
        $stmt = $pdo->prepare("UPDATE attendance SET check_out_time = ? WHERE employee_id = ? AND date = ? AND check_out_time IS NULL");
        $stmt->execute([$currentTime, $userId, $today]);
        if ($stmt->rowCount() > 0) {
            $msg = "Checked out at " . date('h:i A');
        } else {
            $msg = "No check-in found for today or already checked out.";
        }
    }
}

// Get today's record
$stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([$userId, $today]);
$todayRecord = $stmt->fetch(PDO::FETCH_ASSOC);
$checkedIn = $todayRecord && $todayRecord['check_in_time'];
$checkedOut = $todayRecord && $todayRecord['check_out_time'];

// Get monthly records
$stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date LIKE ? ORDER BY date DESC");
$stmt->execute([$userId, "$yearMonth%"]);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalMinutes = 0;
foreach ($records as $rec) {
    if ($rec['check_in_time'] && $rec['check_out_time']) {
        $in = strtotime($rec['check_in_time']);
        $out = strtotime($rec['check_out_time']);
        $diff = ($out - $in) / 60;
        if ($diff < 0) $diff += 1440;
        $totalMinutes += $diff;
    }
}
$totalHours = floor($totalMinutes / 60);
$totalMins = $totalMinutes % 60;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance - HRMS</title>
    <link rel="stylesheet" href="css/style2.css">
    <style>
        .working-hours {  color: #000000; }
        .total-month { margin-top: 20px; padding: 15px; background: #7bcfec; border-radius: 8px; text-align: center; font-size: 1.2rem; }
    </style>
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
        <?php if (isset($msg)) echo "<div class='message success'>$msg</div>"; ?>
        <div class="card">
            <h2>Mark Today's Attendance</h2>
            <form method="POST" style="display:inline-block;">
                <button type="submit" name="action" value="checkin" class="btn" style="background:#28a745" <?php echo $checkedIn ? 'disabled' : ''; ?>>Check In</button>
                <button type="submit" name="action" value="checkout" class="btn" style="background:#dc3545" <?php echo (!$checkedIn || $checkedOut) ? 'disabled' : ''; ?>>Check Out</button>
            </form>
        </div>
        <div class="card">
            <h3>Attendance History (<?php echo $yearMonth; ?>)</h3>
            <table class="data-table">
                <thead>
                    <tr><th>Date</th><th>Check In</th><th>Check Out</th><th>Working Hours</th><th>Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($records as $rec): ?>
                    <tr>
                        <td><?php echo $rec['date']; ?></td>
                        <td><?php echo $rec['check_in_time'] ? date('h:i A', strtotime($rec['check_in_time'])) : '-'; ?></td>
                        <td><?php echo $rec['check_out_time'] ? date('h:i A', strtotime($rec['check_out_time'])) : '-'; ?></td>
                        <td class="working-hours"><?php echo workingHours($rec['check_in_time'], $rec['check_out_time']); ?></td>
                        <td><?php echo ucfirst($rec['status']); ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($records)): ?><td><td colspan="5">No records yet</td></tr><?php endif; ?>
                </tbody>
            </table>
            <div class="total-month">📊 Total Working Hours This Month: <strong><?php echo $totalHours; ?>h <?php echo $totalMins; ?>m</strong></div>
        </div>
    </div>
</body>
</html> 