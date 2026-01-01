<?php
include 'config.php';

// Add 'remark' column to attendance table if not exists
$check = $conn->query("SHOW COLUMNS FROM attendance LIKE 'remark'");
if ($check->num_rows == 0) {
    $conn->query("ALTER TABLE attendance ADD COLUMN remark VARCHAR(255) AFTER status");
    echo "Added 'remark' column to attendance table.<br>";
} else {
    echo "'remark' column already exists.<br>";
}

// Add 'work_start_time' to settings table
$check_start = $conn->query("SHOW COLUMNS FROM settings LIKE 'work_start_time'");
if ($check_start->num_rows == 0) {
    $conn->query("ALTER TABLE settings ADD COLUMN work_start_time TIME DEFAULT '09:00:00'");
    echo "Added 'work_start_time' column to settings table.<br>";
}

// Add 'work_end_time' to settings table
$check_end = $conn->query("SHOW COLUMNS FROM settings LIKE 'work_end_time'");
if ($check_end->num_rows == 0) {
    $conn->query("ALTER TABLE settings ADD COLUMN work_end_time TIME DEFAULT '18:00:00'");
    echo "Added 'work_end_time' column to settings table.<br>";
}

echo "Database updated successfully. <a href='index.php'>Go back</a>";
?>