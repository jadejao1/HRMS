<?php
require_once 'inc/auth.php';
requireLogin();

$userId = $_SESSION['user_id'];
$user = getUserData($pdo, $userId);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = $_POST['name'];
    $phone = $_POST['phone'];
    $position = $_POST['position'];
    $stmt = $pdo->prepare("UPDATE employees SET name = ?, phone = ?, position = ? WHERE id = ?");
    $stmt->execute([$name, $phone, $position, $userId]);
    $profileMsg = "Profile updated.";
}

// Handle banking update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_banking'])) {
    $holder = $_POST['acc_holder'];
    $bank = $_POST['bank_name'];
    $accNo = $_POST['acc_number'];
    $ifsc = $_POST['ifsc'];
    $branch = $_POST['branch'];
    $upi = $_POST['upi'];
    $stmt = $pdo->prepare("REPLACE INTO banking (employee_id, account_holder_name, bank_name, account_number, ifsc_code, branch_name, upi_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $holder, $bank, $accNo, $ifsc, $branch, $upi]);
    $bankMsg = "Banking details saved.";
}

// Get existing banking details
$stmt = $pdo->prepare("SELECT * FROM banking WHERE employee_id = ?");
$stmt->execute([$userId]);
$banking = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Settings - HRMS</title>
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
        <?php if (isset($profileMsg)) echo "<div class='message success'>$profileMsg</div>"; ?>
        <div class="card">
            <h2>My Profile</h2>
            <form method="POST">
                <div class="form-group"><label>Full Name</label><input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required></div>
                <div class="form-group"><label>Email</label><input type="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly></div>
                <div class="form-group"><label>Phone</label><input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>"></div>
                <div class="form-group"><label>Department</label><input type="text" value="<?php echo htmlspecialchars($user['department']); ?>" readonly></div>
                <div class="form-group"><label>Position</label><input type="text" name="position" value="<?php echo htmlspecialchars($user['position']); ?>"></div>
                <button type="submit" name="update_profile">Update Profile</button>
            </form>
        </div>
        <?php if (isset($bankMsg)) echo "<div class='message success'>$bankMsg</div>"; ?>
        <div class="card">
            <h3>Banking Details</h3>
            <form method="POST">
                <div class="form-group"><label>Account Holder Name</label><input type="text" name="acc_holder" value="<?php echo htmlspecialchars($banking['account_holder_name'] ?? ''); ?>" required></div>
                <div class="form-group"><label>Bank Name</label><input type="text" name="bank_name" value="<?php echo htmlspecialchars($banking['bank_name'] ?? ''); ?>" required></div>
                <div class="form-group"><label>Account Number</label><input type="text" name="acc_number" value="<?php echo htmlspecialchars($banking['account_number'] ?? ''); ?>" required></div>
                <div class="form-group"><label>IFSC Code</label><input type="text" name="ifsc" value="<?php echo htmlspecialchars($banking['ifsc_code'] ?? ''); ?>" required></div>
                <div class="form-group"><label>Branch Name</label><input type="text" name="branch" value="<?php echo htmlspecialchars($banking['branch_name'] ?? ''); ?>" required></div>
                <div class="form-group"><label>UPI ID (Optional)</label><input type="text" name="upi" value="<?php echo htmlspecialchars($banking['upi_id'] ?? ''); ?>"></div>
                <button type="submit" name="update_banking">Save Banking Details</button>
            </form>
        </div>
    </div>
</body>
</html>