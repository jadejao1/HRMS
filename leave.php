<?php
require_once 'inc/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];

// Submit leave request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    $start = $_POST['start_date'];
    $end = $_POST['end_date'];
    $type = $_POST['leave_type'];
    $reason = $_POST['reason'];
    $stmt = $pdo->prepare("INSERT INTO leave_requests (employee_id, start_date, end_date, leave_type, reason) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $start, $end, $type, $reason]);
    $msg = "Leave request submitted.";
}

// Get employee's leave requests
$stmt = $pdo->prepare("SELECT * FROM leave_requests WHERE employee_id = ? ORDER BY submitted_at DESC");
$stmt->execute([$userId]);
$leaves = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Leave Management - HRMS</title>
    <link rel="stylesheet" href="css/style2.css">
    <style>
        .leave-status{padding:0.25rem 0.5rem;border-radius:20px;font-size:0.85rem;}
        .status-pending{background:#fff3cd;color:#856404;}
        .status-approved{background:#d4edda;color:#155724;}
        .status-rejected{background:#f8d7da;color:#721c24;}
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
            <h2>Request Leave</h2>
            <form method="POST">
                <div class="form-group"><label>Start Date</label><input type="date" name="start_date" required></div>
                <div class="form-group"><label>End Date</label><input type="date" name="end_date" required></div>
                <div class="form-group"><label>Leave Type</label><select name="leave_type" required><option value="sick">Sick</option><option value="casual">Casual</option><option value="annual">Annual</option><option value="unpaid">Unpaid</option></select></div>
                <div class="form-group"><label>Reason</label><textarea name="reason" rows="3" required></textarea></div>
                <button type="submit" name="submit">Submit Request</button>
            </form>
        </div>
        <div class="card">
            <h3>My Leave Requests</h3>
            <table class="data-table"><thead><tr><th>Start</th><th>End</th><th>Type</th><th>Reason</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($leaves as $l): ?>
                <tr>
                    <td><?php echo $l['start_date']; ?></td>
                    <td><?php echo $l['end_date']; ?></td>
                    <td><?php echo ucfirst($l['leave_type']); ?></td>
                    <td><?php echo htmlspecialchars($l['reason']); ?></td>
                    <td><span class="leave-status status-<?php echo $l['status']; ?>"><?php echo strtoupper($l['status']); ?></span></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($leaves)): ?><tr><td colspan="5">No leave requests</td></tr><?php endif; ?>
            </tbody>
            </table>
        </div>
    </div>
</body>
</html>