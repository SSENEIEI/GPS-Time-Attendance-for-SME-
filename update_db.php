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

echo "Database updated successfully. <a href='index.php'>Go back</a>";
?>