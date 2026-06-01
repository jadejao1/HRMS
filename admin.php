<?php
require_once 'inc/auth.php';
requireAdmin();
require_once 'inc/functions.php';

$pdo = require __DIR__ . '/inc/config.php';

// Handle AJAX salary update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_salary_ajax'])) {
    $empId = $_POST['emp_id'];
    $salary = $_POST['monthly_salary'];
    $stmt = $pdo->prepare("REPLACE INTO salaries (employee_id, monthly_salary) VALUES (?, ?)");
    $stmt->execute([$empId, $salary]);
    exit; // no HTML output
}

// Handle approve/reject employee status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $empId = $_POST['emp_id'];
    $status = $_POST['update_status'];
    $stmt = $pdo->prepare("UPDATE employees SET status = ? WHERE id = ?");
    $stmt->execute([$status, $empId]);
}

// Handle change leave status (approve/reject for any status)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_leave_status'])) {
    $leaveId = $_POST['leave_id'];
    $newStatus = $_POST['change_leave_status'];
    $empId = $_POST['emp_id'];
    $stmt = $pdo->prepare("UPDATE leave_requests SET status = ?, processed_at = NOW() WHERE id = ?");
    $stmt->execute([$newStatus, $leaveId]);
    header("Location: admin.php?view=" . $empId);
    exit;
}

// Handle salary update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_salary'])) {
    $empId = $_POST['emp_id'];
    $salary = $_POST['monthly_salary'];
    $checkStmt = $pdo->prepare("SELECT id FROM employees WHERE id = ?");
    $checkStmt->execute([$empId]);
    if ($checkStmt->fetch()) {
        $stmt = $pdo->prepare("REPLACE INTO salaries (employee_id, monthly_salary) VALUES (?, ?)");
        $stmt->execute([$empId, $salary]);
    }
}

// Handle leave override
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['override'])) {
    $empId = $_POST['emp_id'];
    $enabled = isset($_POST['override_enabled']) ? 1 : 0;
    $expires = date('Y-m-d H:i:s', strtotime('+24 hours'));
    $stmt = $pdo->prepare("REPLACE INTO leave_overrides (employee_id, enabled, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$empId, $enabled, $expires]);
    header("Location: admin.php?view=" . $empId);
    exit;
}

// Get all employees
$employees = $pdo->query("SELECT * FROM employees ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);

$selectedId = isset($_GET['view']) ? (int)$_GET['view'] : null;
$selectedEmp = null;
$attendance = $leaves = $payrolls = $banking = $salaryRow = $override = $salaryCalc = null;

if ($selectedId) {
    $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
    $stmt->execute([$selectedId]);
    $selectedEmp = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $yearMonth = date('Y-m');
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date LIKE ? ORDER BY date DESC");
    $stmt->execute([$selectedId, "$yearMonth%"]);
    $attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("SELECT * FROM leave_requests WHERE employee_id = ? ORDER BY submitted_at DESC");
    $stmt->execute([$selectedId]);
    $leaves = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("SELECT * FROM payroll WHERE employee_id = ? ORDER BY month DESC");
    $stmt->execute([$selectedId]);
    $payrolls = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("SELECT * FROM banking WHERE employee_id = ?");
    $stmt->execute([$selectedId]);
    $banking = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("SELECT monthly_salary FROM salaries WHERE employee_id = ?");
    $stmt->execute([$selectedId]);
    $salaryRow = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $stmt = $pdo->prepare("SELECT enabled, expires_at FROM leave_overrides WHERE employee_id = ?");
    $stmt->execute([$selectedId]);
    $override = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $salaryCalc = calculateMonthlySalary($pdo, $selectedId, $yearMonth);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel - HRMS</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 16px;
            margin-bottom: 1rem;
        }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.75rem; border-radius: 20px; border: none; cursor: pointer; }
        .btn-approve { background: #28a745; color: white; }
        .btn-reject { background: #dc3545; color: white; }
        .badge { padding: 0.2rem 0.6rem; border-radius: 20px; font-size: 0.75rem; }
        .badge-approved { background: #d4edda; color: #155724; }
        .badge-pending { background: #fff3cd; color: #856404; }
        .badge-rejected { background: #f8d7da; color: #721c24; }
        .employee-row { cursor: pointer; }
        .employee-row:hover { background: #f0f0f0; }
        .selected { background: #e8f0fe; }
    </style>
</head>
<body>
    <div class="main-header">
        <div class="logo"><h1>HRMS Admin Panel</h1></div>
        <div class="nav-links"><a href="logout.php">Logout</a></div>
    </div>
    <div class="container">
        <!-- Employee List Table -->
        <div class="card">
            <h2>All Employees</h2>
            <table class="data-table">
                <thead>
                    <tr><th>ID</th><th>Name</th><th>Email</th><th>Dept</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($employees as $emp): ?>
                    <tr class="employee-row <?php echo ($selectedId == $emp['id']) ? 'selected' : ''; ?>" onclick="window.location='admin.php?view=<?php echo $emp['id']; ?>'">
                        <td><?php echo $emp['id']; ?></td>
                        <td><?php echo htmlspecialchars($emp['name']); ?></td>
                        <td><?php echo htmlspecialchars($emp['email']); ?></td>
                        <td><?php echo htmlspecialchars($emp['department']); ?></td>
                        <td><span class="badge badge-<?php echo $emp['status']; ?>"><?php echo strtoupper($emp['status']); ?></span></td>
                        <td>
                            <?php if ($emp['status'] === 'pending'): ?>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="emp_id" value="<?php echo $emp['id']; ?>">
                                <button type="submit" name="update_status" value="approved" class="btn-sm btn-approve">Approve</button>
                                <button type="submit" name="update_status" value="rejected" class="btn-sm btn-reject">Reject</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Employee Details Section (only if selected) -->
        <?php if ($selectedEmp): ?>
        <div class="card">
            <h2>Employee Details: <?php echo htmlspecialchars($selectedEmp['name']); ?></h2>
            
            <!-- Personal Info Grid -->
            <div class="info-grid">
                <div><strong>Email:</strong> <?php echo $selectedEmp['email']; ?></div>
                <div><strong>Department:</strong> <?php echo $selectedEmp['department']; ?></div>
                <div><strong>Position:</strong> <?php echo $selectedEmp['position']; ?></div>
                <div><strong>Phone:</strong> <?php echo $selectedEmp['phone']; ?></div>
                <div><strong>Joining Date:</strong> <?php echo $selectedEmp['joining_date']; ?></div>
                <div><strong>Status:</strong> <span class="badge badge-<?php echo $selectedEmp['status']; ?>"><?php echo $selectedEmp['status']; ?></span></div>
            </div>

            <!-- Salary & Banking Card -->
                <div style="margin-top: 1.5rem;">
                    <h3>💰 Salary & Banking</h3>
                    <div class="info-grid">
                        <div>
                            <strong>Fixed Monthly Salary:</strong> 
                            ₹<?php echo $salaryRow ? number_format($salaryRow['monthly_salary'],2) : 'Not set'; ?>
                            <?php if ($salaryRow): ?>
                                <span class="edit-salary-icon" style="cursor:pointer; margin-left:8px; font-size:1.1rem;" 
                                    data-empid="<?php echo $selectedId; ?>" data-current="<?php echo $salaryRow['monthly_salary']; ?>">
                                    ✏️
                                </span>
                            <?php else: ?>
                                <span class="edit-salary-icon" style="cursor:pointer; margin-left:8px; font-size:1.1rem;" 
                                    data-empid="<?php echo $selectedId; ?>" data-current="0">
                                    ➕ Set
                                </span>
                            <?php endif; ?>
                        </div>
                        <div><strong>Bank Name:</strong> <?php echo $banking ? htmlspecialchars($banking['bank_name']) : 'Not provided'; ?></div>
                        <div><strong>Account Holder:</strong> <?php echo $banking ? htmlspecialchars($banking['account_holder_name']) : '-'; ?></div>
                        <div><strong>Account Number:</strong> <?php echo $banking ? $banking['account_number'] : '-'; ?></div>
                        <div><strong>IFSC Code:</strong> <?php echo $banking ? $banking['ifsc_code'] : '-'; ?></div>
                        <div><strong>UPI ID:</strong> <?php echo $banking ? ($banking['upi_id'] ?: '-') : '-'; ?></div>
                    </div>
                </div>
                

            <!-- Salary Calculation Table -->
            <?php if ($salaryCalc): ?>
            <div style="margin-top: 1.5rem;">
                <h3>📊 Salary Calculation (Current Month: <?php echo date('F Y'); ?>)</h3>
                <table class="data-table">
                    <tr><th>Working Days</th><td><?php echo $salaryCalc['totalWorkingDays']; ?></td><th>Present Days</th><td><?php echo $salaryCalc['presentDays']; ?></td><th>Leave Days</th><td><?php echo $salaryCalc['leaveDays']; ?></td></tr>
                    <tr><th>Worked Hours</th><td><?php echo $salaryCalc['totalWorkedHours']; ?> hrs</td><th>Missing Hours</th><td><?php echo $salaryCalc['missingHours']; ?> hrs</td><th>Overtime Hours</th><td><?php echo $salaryCalc['overtimeHours']; ?> hrs</td></tr>
                    <tr><th>Deduction</th><td>₹<?php echo $salaryCalc['deductionAmount']; ?></td><th>Overtime Pay</th><td>₹<?php echo $salaryCalc['overtimePayment']; ?></td><th>Final Salary</th><td><strong>₹<?php echo $salaryCalc['finalSalary']; ?></strong></td></tr>
                </table>
            </div>
            <?php else: ?>
            <div style="margin-top: 1rem; background:#fff8e7; padding:1rem; border-radius:16px;">
                <p>⚠️ No salary assigned yet. Set salary using the form above.</p>
            </div>
            <?php endif; ?>

            <!-- Attendance Table -->
            <div style="margin-top: 1.5rem;">
                <h3>📅 Attendance</h3>
                <table class="data-table">
                    <thead><tr><th>Date</th><th>Check In</th><th>Check Out</th><th>Working Hours</th><th>Status</th></tr></thead>
                    <tbody>
                        <?php if ($attendance): ?>
                            <?php foreach ($attendance as $a): ?>
                            <tr>
                                <td><?php echo $a['date']; ?></td>
                                <td><?php echo $a['check_in_time'] ? date('h:i A', strtotime($a['check_in_time'])) : '-'; ?></td>
                                <td><?php echo $a['check_out_time'] ? date('h:i A', strtotime($a['check_out_time'])) : '-'; ?></td>
                                <td><?php echo workingHours($a['check_in_time'], $a['check_out_time']); ?></td>
                                <td><?php echo ucfirst($a['status']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="5">No attendance records this month.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Leave Requests Table -->
            <div style="margin-top: 1.5rem;">
                <h3>📋 Leave Requests</h3>
                <table class="data-table">
                    <thead>
                        <tr><th>Start</th><th>End</th><th>Type</th><th>Reason</th><th>Status</th><th>Actions</th></tr>
                    </thead>
                    <tbody>
                        <?php if ($leaves): ?>
                            <?php foreach ($leaves as $l): ?>
                            <tr>
                                <td><?php echo $l['start_date']; ?></td>
                                <td><?php echo $l['end_date'] ?: '-'; ?></td>
                                <td><?php echo ucfirst($l['leave_type']); ?></td>
                                <td><?php echo htmlspecialchars($l['reason']); ?></td>
                                <td><span class="badge badge-<?php echo $l['status']; ?>"><?php echo $l['status']; ?></span></td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="leave_id" value="<?php echo $l['id']; ?>">
                                        <input type="hidden" name="emp_id" value="<?php echo $selectedId; ?>">
                                        <?php if ($l['status'] === 'pending'): ?>
                                            <button type="submit" name="change_leave_status" value="approved" class="btn-sm btn-approve">Approve</button>
                                            <button type="submit" name="change_leave_status" value="rejected" class="btn-sm btn-reject">Reject</button>
                                        <?php elseif ($l['status'] === 'approved'): ?>
                                            <button type="submit" name="change_leave_status" value="rejected" class="btn-sm btn-reject">Reject</button>
                                        <?php elseif ($l['status'] === 'rejected'): ?>
                                            <button type="submit" name="change_leave_status" value="approved" class="btn-sm btn-approve">Approve</button>
                                        <?php endif; ?>
                                    </form>
                                 </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6">No leave requests.<?php echo $selectedId; ?> <!-- optional --></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Admin Override -->
            <div style="margin-top: 1.5rem;">
                <h3>⚙️ Admin Override (Leave Restriction)</h3>
                <form method="POST">
                    <input type="hidden" name="emp_id" value="<?php echo $selectedId; ?>">
                    <label style="display:inline-block; margin-right:1rem;">
                        <input type="checkbox" name="override_enabled" <?php echo ($override && $override['enabled']) ? 'checked' : ''; ?>> Enable override (24h)
                    </label>
                    <button type="submit" name="override" class="btn-sm" style="background:#ff9800;">Apply Override</button>
                    <?php if ($override && $override['enabled']): ?>
                        <p style="margin-top:0.5rem;">⏱️ Expires: <?php echo $override['expires_at']; ?></p>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>

        <script>
        document.querySelectorAll('.edit-salary-icon').forEach(icon => {
            icon.addEventListener('click', async function() {
                const empId = this.dataset.empid;
                const current = this.dataset.current;
                let newSalary = prompt('Enter new monthly salary (₹):', current);
                if (newSalary !== null && !isNaN(newSalary) && newSalary > 0) {
                    // Submit via AJAX (or use a hidden form)
                    const formData = new FormData();
                    formData.append('emp_id', empId);
                    formData.append('monthly_salary', newSalary);
                    formData.append('set_salary_ajax', '1');
                    
                    const response = await fetch(window.location.href, {
                        method: 'POST',
                        body: formData
                    });
                    if (response.ok) {
                        location.reload(); // refresh to show updated salary
                    } else {
                        alert('Error updating salary');
                    }
                }
            });
        });
        </script>
</body>
</html>