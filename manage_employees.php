<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

// Handle Delete
if (isset($_GET['delete_id'])) {
    $id = intval($_GET['delete_id']); // Cast to int for safety
    
    // 1. Delete Attendance records
    $conn->query("DELETE FROM attendance WHERE user_id = $id");
    
    // 2. Delete Leave records
    $conn->query("DELETE FROM leaves WHERE user_id = $id");
    
    // 3. Delete User
    $conn->query("DELETE FROM users WHERE id = $id AND role != 'admin'");
    
    header("Location: manage_employees.php?msg=deleted");
    exit();
}

// Handle Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_employee'])) {
    $id = $_POST['id'];
    $fullname = $_POST['fullname'];
    $password = $_POST['password'];

    if (!empty($password)) {
        $pass_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, password = ? WHERE id = ?");
        $stmt->bind_param("ssi", $fullname, $pass_hash, $id);
    } else {
        $stmt = $conn->prepare("UPDATE users SET full_name = ? WHERE id = ?");
        $stmt->bind_param("si", $fullname, $id);
    }
    
    $stmt->execute();
    header("Location: manage_employees.php?msg=updated");
    exit();
}

$users = $conn->query("SELECT * FROM users WHERE role = 'employee'");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Employees</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white mb-4">
        <div class="container">
            <a class="navbar-brand" href="admin_dashboard.php">
                <i class="bi bi-arrow-left-circle text-primary me-2"></i>กลับหน้าหลัก
            </a>
            <div class="d-flex align-items-center">
                <span class="me-3 fw-bold text-dark">จัดการพนักงาน</span>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container pb-5">
        <?php if(isset($_GET['msg'])): ?>
            <div class="alert alert-success shadow-sm border-0">
                <?php 
                    if($_GET['msg'] == 'deleted') echo "ลบพนักงานเรียบร้อยแล้ว";
                    if($_GET['msg'] == 'updated') echo "แก้ไขข้อมูลเรียบร้อยแล้ว";
                ?>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 text-primary"><i class="bi bi-people-fill me-2"></i>รายชื่อพนักงานทั้งหมด</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>Username</th>
                                <th>ชื่อ-นามสกุล</th>
                                <th>วันที่สร้าง</th>
                                <th class="text-end pe-4">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row = $users->fetch_assoc()): ?>
                            <tr>
                                <td class="ps-4 text-muted">#<?php echo $row['id']; ?></td>
                                <td class="fw-bold text-primary"><?php echo $row['username']; ?></td>
                                <td><?php echo $row['full_name']; ?></td>
                                <td class="text-muted small"><?php echo date('d/m/Y H:i', strtotime($row['created_at'])); ?></td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-light btn-sm text-primary border" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $row['id']; ?>">
                                        <i class="bi bi-pencil-square"></i> แก้ไข
                                    </button>
                                    <a href="?delete_id=<?php echo $row['id']; ?>" class="btn btn-light btn-sm text-danger border ms-1" onclick="return confirm('ยืนยันการลบพนักงานคนนี้? ข้อมูลการลงเวลาจะหายไปด้วยนะ!');">
                                        <i class="bi bi-trash"></i> ลบ
                                    </a>
                                </td>
                            </tr>

                        <!-- Edit Modal -->
                        <div class="modal fade" id="editModal<?php echo $row['id']; ?>" tabindex="-1">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 shadow">
                                    <div class="modal-header bg-light">
                                        <h5 class="modal-title text-primary">
                                            <i class="bi bi-person-gear me-2"></i>แก้ไขข้อมูล: <?php echo $row['username']; ?>
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="post">
                                        <div class="modal-body p-4">
                                            <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label fw-bold text-secondary">ชื่อ-นามสกุล</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                                                    <input type="text" name="fullname" class="form-control" value="<?php echo $row['full_name']; ?>" required>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label fw-bold text-secondary">รหัสผ่านใหม่ <small class="text-muted fw-normal">(เว้นว่างถ้าไม่เปลี่ยน)</small></label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light"><i class="bi bi-key"></i></span>
                                                    <input type="password" name="password" class="form-control" placeholder="กรอกเพื่อเปลี่ยนรหัสผ่าน">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light">
                                            <button type="button" class="btn btn-light border" data-bs-dismiss="modal">ยกเลิก</button>
                                            <button type="submit" name="edit_employee" class="btn btn-primary px-4">
                                                <i class="bi bi-save me-1"></i> บันทึกการเปลี่ยนแปลง
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>