<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit();
}

// Handle Delete
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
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
</head>
<body>
    <nav class="navbar navbar-dark bg-dark mb-4">
        <div class="container">
            <span class="navbar-brand mb-0 h1">Manage Employees</span>
            <div class="d-flex align-items-center text-white">
                <a href="admin_dashboard.php" class="btn btn-sm btn-outline-light me-2">Back to Dashboard</a>
                <a href="logout.php" class="btn btn-sm btn-light text-dark">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <?php if(isset($_GET['msg'])): ?>
            <div class="alert alert-success">
                <?php 
                    if($_GET['msg'] == 'deleted') echo "ลบพนักงานเรียบร้อยแล้ว";
                    if($_GET['msg'] == 'updated') echo "แก้ไขข้อมูลเรียบร้อยแล้ว";
                ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">รายชื่อพนักงานทั้งหมด</h5>
            </div>
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>ชื่อ-นามสกุล</th>
                            <th>วันที่สร้าง</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td><?php echo $row['username']; ?></td>
                            <td><?php echo $row['full_name']; ?></td>
                            <td><?php echo $row['created_at']; ?></td>
                            <td>
                                <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $row['id']; ?>">แก้ไข / เปลี่ยนรหัส</button>
                                <a href="?delete_id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('ยืนยันการลบพนักงานคนนี้? ข้อมูลการลงเวลาจะหายไปด้วยนะ!');">ลบ</a>
                            </td>
                        </tr>

                        <!-- Edit Modal -->
                        <div class="modal fade" id="editModal<?php echo $row['id']; ?>" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">แก้ไขข้อมูล: <?php echo $row['username']; ?></h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <form method="post">
                                        <div class="modal-body">
                                            <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                            <div class="mb-3">
                                                <label class="form-label">ชื่อ-นามสกุล</label>
                                                <input type="text" name="fullname" class="form-control" value="<?php echo $row['full_name']; ?>" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">รหัสผ่านใหม่ (เว้นว่างถ้าไม่เปลี่ยน)</label>
                                                <input type="password" name="password" class="form-control" placeholder="กรอกเพื่อเปลี่ยนรหัสผ่าน">
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
                                            <button type="submit" name="edit_employee" class="btn btn-primary">บันทึก</button>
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