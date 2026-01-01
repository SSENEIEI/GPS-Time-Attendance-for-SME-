<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

// Handle Leave Action
if (isset($_GET['action']) && isset($_GET['id'])) {
    $leave_id = $_GET['id'];
    $status = $_GET['action'] == 'approve' ? 'approved' : 'rejected';
    $conn->query("UPDATE leaves SET status = '$status' WHERE id = $leave_id");
    header("Location: admin_dashboard.php");
    exit();
}

// Handle Settings Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_settings'])) {
    $lat = $_POST['lat'];
    $lng = $_POST['lng'];
    $radius = $_POST['radius'];
    $conn->query("UPDATE settings SET company_lat = $lat, company_lng = $lng, allowed_radius_meters = $radius");
    $success_msg = "Settings updated!";
}

// Handle Add Employee
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_employee'])) {
    $username = $_POST['username'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $fullname = $_POST['fullname'];
    
    // Check if username exists
    $check = $conn->query("SELECT id FROM users WHERE username = '$username'");
    if ($check->num_rows > 0) {
        $error_msg = "Username นี้มีผู้ใช้งานแล้ว";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, 'employee')");
        $stmt->bind_param("sss", $username, $password, $fullname);
        if ($stmt->execute()) {
            $success_msg = "เพิ่มพนักงานเรียบร้อยแล้ว";
        } else {
            $error_msg = "เกิดข้อผิดพลาด: " . $conn->error;
        }
    }
}

// Get Today's Attendance
$today = date('Y-m-d');
$att_query = $conn->query("
    SELECT u.full_name, a.* 
    FROM users u 
    LEFT JOIN attendance a ON u.id = a.user_id AND a.date = '$today' 
    WHERE u.role = 'employee'
");

// Get Pending Leaves
$leave_query = $conn->query("
    SELECT l.*, u.full_name 
    FROM leaves l 
    JOIN users u ON l.user_id = u.id 
    WHERE l.status = 'pending'
");

// Get Settings
$settings = $conn->query("SELECT * FROM settings LIMIT 1")->fetch_assoc();

?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-dark bg-dark mb-4">
        <div class="container">
            <span class="navbar-brand mb-0 h1">HR Admin Dashboard</span>
            <div class="d-flex align-items-center text-white">
                <a href="manage_employees.php" class="btn btn-sm btn-outline-light me-3">จัดการพนักงาน</a>
                <span class="me-3">Admin</span>
                <a href="logout.php" class="btn btn-sm btn-light text-dark">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <?php if(isset($success_msg)) echo "<div class='alert alert-success'>$success_msg</div>"; ?>
        <?php if(isset($error_msg)) echo "<div class='alert alert-danger'>$error_msg</div>"; ?>

        <div class="row">
            <!-- Attendance Today -->
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">การลงเวลาวันนี้ (<?php echo date('d/m/Y'); ?>) <span id="realtime-clock" class="badge bg-primary ms-2">00:00:00</span></h5>
                        <a href="export_report.php" class="btn btn-success btn-sm">Export Excel</a>
                    </div>
                    <div class="card-body">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>พนักงาน</th>
                                    <th>เวลาเข้า</th>
                                    <th>เวลาออก</th>
                                    <th>สถานะ</th>
                                    <th>หมายเหตุ</th>
                                    <th>รูปภาพ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $att_query->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $row['full_name']; ?></td>
                                    <td><?php echo $row['check_in_time'] ? date('H:i', strtotime($row['check_in_time'])) : '-'; ?></td>
                                    <td><?php echo $row['check_out_time'] ? date('H:i', strtotime($row['check_out_time'])) : '-'; ?></td>
                                    <td>
                                        <?php 
                                            if (!$row['check_in_time']) echo "<span class='badge bg-secondary'>ขาดงาน/ยังไม่มา</span>";
                                            elseif ($row['status'] == 'late') echo "<span class='badge bg-warning text-dark'>สาย</span>";
                                            else echo "<span class='badge bg-success'>ปกติ</span>";
                                        ?>
                                    </td>
                                    <td><?php echo isset($row['remark']) ? $row['remark'] : '-'; ?></td>
                                    <td>
                                        <?php if($row['check_in_image']): ?>
                                            <a href="uploads/<?php echo $row['check_in_image']; ?>" target="_blank">ดูรูป</a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Pending Leaves -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">คำขอลาที่รออนุมัติ</h5>
                    </div>
                    <div class="card-body">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>พนักงาน</th>
                                    <th>ประเภท</th>
                                    <th>วันที่</th>
                                    <th>เหตุผล</th>
                                    <th>จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = $leave_query->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $row['full_name']; ?></td>
                                    <td><?php echo $row['leave_type']; ?></td>
                                    <td><?php echo $row['start_date'] . ' - ' . $row['end_date']; ?></td>
                                    <td><?php echo $row['reason']; ?></td>
                                    <td>
                                        <a href="?action=approve&id=<?php echo $row['id']; ?>" class="btn btn-success btn-sm">อนุมัติ</a>
                                        <a href="?action=reject&id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm">ไม่อนุมัติ</a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Settings -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">ตั้งค่าพิกัดบริษัท</h5>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label">Latitude</label>
                                <input type="text" name="lat" class="form-control" value="<?php echo $settings['company_lat']; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Longitude</label>
                                <input type="text" name="lng" class="form-control" value="<?php echo $settings['company_lng']; ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">รัศมีที่อนุญาต (เมตร)</label>
                                <input type="number" name="radius" class="form-control" value="<?php echo $settings['allowed_radius_meters']; ?>" required>
                            </div>
                            <button type="submit" name="update_settings" class="btn btn-primary w-100">บันทึก</button>
                        </form>
                        <div class="mt-3">
                            <small class="text-muted">
                                * พนักงานต้องอยู่ในรัศมีนี้ถึงจะกดเช็คชื่อได้
                            </small>
                        </div>
                    </div>
                </div>

                <!-- Add Employee -->
                <div class="card mt-4">
                    <div class="card-header">
                        <h5 class="mb-0">เพิ่มพนักงานใหม่</h5>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <div class="mb-3">
                                <label class="form-label">ชื่อผู้ใช้ (Username)</label>
                                <input type="text" name="username" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">รหัสผ่าน (Password)</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">ชื่อ-นามสกุล</label>
                                <input type="text" name="fullname" class="form-control" required>
                            </div>
                            <button type="submit" name="add_employee" class="btn btn-success w-100">เพิ่มพนักงาน</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            document.getElementById('realtime-clock').innerText = timeString;
        }
        setInterval(updateClock, 1000);
        updateClock();
    </script>
</body>
</html>