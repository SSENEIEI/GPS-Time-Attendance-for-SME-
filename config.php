<?php
date_default_timezone_set('Asia/Bangkok');
$servername = "127.0.0.1";
$username = "root";
$password = "";
$dbname = "time_attendance_db";

// 1. เชื่อมต่อ MySQL Server (ยังไม่เลือก Database)
$conn = new mysqli($servername, $username, $password);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 2. ตรวจสอบว่ามี Database หรือยัง โดยเช็คจาก INFORMATION_SCHEMA
$db_check = $conn->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '$dbname'");

if ($db_check->num_rows == 0) {
    // ถ้ายังไม่มี ให้สร้าง Database และ Table อัตโนมัติ
    
    // อ่านไฟล์ SQL
    $sql_file = file_get_contents(__DIR__ . '/database.sql');
    
    // รันคำสั่ง SQL (สร้าง DB + Tables)
    if ($conn->multi_query($sql_file)) {
        // เคลียร์ผลลัพธ์จากการรัน multi_query
        do {
            if ($result = $conn->store_result()) {
                $result->free();
            }
        } while ($conn->next_result());
        
        // เลือก Database ที่เพิ่งสร้าง
        $conn->select_db($dbname);

        // เพิ่มข้อมูลเริ่มต้น (Default Data)
        $pass = password_hash('123456', PASSWORD_DEFAULT);
        
        // สร้าง Admin
        $conn->query("INSERT INTO users (username, password, full_name, role) VALUES ('admin', '$pass', 'HR Admin', 'admin')");
        
        // สร้าง Employee ทดสอบ
        $conn->query("INSERT INTO users (username, password, full_name, role) VALUES ('emp01', '$pass', 'Somchai Employee', 'employee')");
        
        // สร้างค่า Settings เริ่มต้น (พิกัดตัวอย่าง: อนุสาวรีย์ชัยฯ)
        $conn->query("INSERT INTO settings (company_lat, company_lng, allowed_radius_meters) VALUES (13.7649, 100.5383, 500)");
        
    } else {
        die("Error creating database: " . $conn->error);
    }
} else {
    // ถ้ามี Database แล้ว ให้เลือกใช้งานเลย
    $conn->select_db($dbname);
}

session_start();
?>