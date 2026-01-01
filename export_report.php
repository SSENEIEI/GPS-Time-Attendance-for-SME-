<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=attendance_report.csv');

$output = fopen('php://output', 'w');

// Add BOM for Excel to read UTF-8 correctly
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($output, array('Employee Name', 'Date', 'Check In', 'Check Out', 'Status', 'Leave Type', 'Leave Reason'));

// Get Attendance Data
$query = "
    SELECT u.full_name, a.date, a.check_in_time, a.check_out_time, a.status, 
           l.leave_type, l.reason
    FROM users u
    LEFT JOIN attendance a ON u.id = a.user_id
    LEFT JOIN leaves l ON u.id = l.user_id AND (a.date BETWEEN l.start_date AND l.end_date)
    WHERE u.role = 'employee'
    ORDER BY a.date DESC, u.full_name ASC
";

$result = $conn->query($query);

while ($row = $result->fetch_assoc()) {
    fputcsv($output, array(
        $row['full_name'],
        $row['date'],
        $row['check_in_time'],
        $row['check_out_time'],
        $row['status'],
        $row['leave_type'],
        $row['reason']
    ));
}

fclose($output);
exit();
?>