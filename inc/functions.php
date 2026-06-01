<?php
function isHoliday($date) {
    $d = new DateTime($date);
    $day = (int)$d->format('w');
    if ($day == 0) return true; // Sunday
    if ($day == 6) { // Saturday
        $week = ceil($d->format('j') / 7);
        if ($week == 2 || $week == 4) return true;
    }
    return false;
}

function workingHours($in, $out) {
    if (!$in || !$out) return '-';
    $inM = strtotime($in);
    $outM = strtotime($out);
    $diff = ($outM - $inM) / 60;
    if ($diff < 0) $diff += 1440;
    return floor($diff/60) . 'h ' . ($diff%60) . 'm';
}

function calculateMonthlySalary($pdo, $employeeId, $yearMonth) {
    list($year, $month) = explode('-', $yearMonth);
    $lastDay = cal_days_in_month(CAL_GREGORIAN, (int)$month, (int)$year);
    
    $stmt = $pdo->prepare("SELECT monthly_salary FROM salaries WHERE employee_id = ?");
    $stmt->execute([$employeeId]);
    $salaryRow = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$salaryRow) return null;
    $monthlySalary = (float)$salaryRow['monthly_salary'];
    
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date LIKE ?");
    $stmt->execute([$employeeId, "$yearMonth%"]);
    $attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $attByDate = [];
    foreach ($attendance as $a) $attByDate[$a['date']] = $a;
    
    $firstDay = "$year-$month-01";
    $lastDayStr = "$year-$month-$lastDay";
    $stmt = $pdo->prepare("SELECT * FROM leave_requests WHERE employee_id = ? AND status = 'approved' AND start_date <= ? AND end_date >= ?");
    $stmt->execute([$employeeId, $lastDayStr, $firstDay]);
    $leaves = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $workingDays = 0;
    $presentDays = 0;
    $leaveDays = 0;
    $totalWorkedMinutes = 0;
    $missingMinutes = 0;
    $overtimeMinutes = 0;
    $requiredMinutes = 9 * 60;
    
    for ($d = 1; $d <= $lastDay; $d++) {
        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $d);
        if (isHoliday($dateStr)) continue;
        $workingDays++;
        
        $isLeave = false;
        foreach ($leaves as $leave) {
            if ($leave['start_date'] <= $dateStr && $leave['end_date'] >= $dateStr) {
                $isLeave = true;
                break;
            }
        }
        if ($isLeave) { $leaveDays++; continue; }
        
        $att = $attByDate[$dateStr] ?? null;
        if ($att && $att['check_in_time'] && $att['check_out_time']) {
            $presentDays++;
            $in = strtotime($att['check_in_time']);
            $out = strtotime($att['check_out_time']);
            $worked = ($out - $in) / 60;
            $totalWorkedMinutes += $worked;
            if ($worked > $requiredMinutes) $overtimeMinutes += ($worked - $requiredMinutes);
            elseif ($worked < $requiredMinutes) $missingMinutes += ($requiredMinutes - $worked);
        } else {
            $missingMinutes += $requiredMinutes;
        }
    }
    
    $compensate = min($missingMinutes, $overtimeMinutes);
    $missingMinutes -= $compensate;
    $overtimeMinutes -= $compensate;
    
    $dailySalary = $monthlySalary / $workingDays;
    $hourlyRate = $dailySalary / 9;
    $minuteRate = $hourlyRate / 60;
    
    $deduction = $missingMinutes * $minuteRate;
    $overtimePay = $overtimeMinutes * $minuteRate;
    $finalSalary = $monthlySalary - $deduction + $overtimePay;
    
    return [
        'monthlySalary' => $monthlySalary,
        'totalWorkingDays' => $workingDays,
        'presentDays' => $presentDays,
        'leaveDays' => $leaveDays,
        'absentDays' => $workingDays - $presentDays - $leaveDays,
        'totalWorkedHours' => floor($totalWorkedMinutes / 60),
        'missingHours' => floor($missingMinutes / 60),
        'overtimeHours' => floor($overtimeMinutes / 60),
        'deductionAmount' => round($deduction, 2),
        'overtimePayment' => round($overtimePay, 2),
        'finalSalary' => round($finalSalary, 2)
    ];
}
?>