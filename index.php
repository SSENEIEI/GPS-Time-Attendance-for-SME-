<?php
include 'config.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: employee_dashboard.php");
    }
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, password, full_name, role FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $hashed_password, $full_name, $role);
        $stmt->fetch();

        if (password_verify($password, $hashed_password)) {
            $_SESSION['user_id'] = $id;
            $_SESSION['username'] = $username;
            $_SESSION['full_name'] = $full_name;
            $_SESSION['role'] = $role;

            if ($role == 'admin') {
                header("Location: admin_dashboard.php");
            } else {
                header("Location: employee_dashboard.php");
            }
            exit();
        } else {
            $error = "รหัสผ่านไม่ถูกต้อง";
        }
    } else {
        $error = "ไม่พบชื่อผู้ใช้นี้";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Time Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h3>ลงเวลาทำงาน</h3>
                <p>ระบบบันทึกเวลาด้วย GPS สำหรับพนักงาน</p>
            </div>
            
            <?php if($error) { echo "<div class='alert alert-danger py-2'>$error</div>"; } ?>
            
            <form method="post">
                <div class="mb-3">
                    <label for="username" class="form-label text-muted small">ชื่อผู้ใช้</label>
                    <input type="text" class="form-control form-control-lg" id="username" name="username" required placeholder="Username">
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label text-muted small">รหัสผ่าน</label>
                    <input type="password" class="form-control form-control-lg" id="password" name="password" required placeholder="Password">
                </div>
                <button type="submit" class="btn btn-primary w-100 btn-lg">เข้าสู่ระบบ</button>
            </form>
        </div>
    </div>
</body>
</html>