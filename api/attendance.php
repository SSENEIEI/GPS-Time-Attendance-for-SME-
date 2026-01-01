<?php
include '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$user_id = $_SESSION['user_id'];
$action = $data['action'];
$lat = $data['lat'];
$lng = $data['lng'];
$date = date('Y-m-d');
$time = date('Y-m-d H:i:s');

if ($action == 'check_in') {
    // Check if already checked in
    $check = $conn->query("SELECT id FROM attendance WHERE user_id = $user_id AND date = '$date'");
    if ($check->num_rows > 0) {
        echo json_encode(['success' => false, 'message' => 'Already checked in today']);
        exit();
    }

    // Save Image
    $image = $data['image'];
    $image = str_replace('data:image/png;base64,', '', $image);
    $image = str_replace(' ', '+', $image);
    $imageName = 'attendance_' . $user_id . '_' . time() . '.png';
    $filePath = '../uploads/' . $imageName;
    file_put_contents($filePath, base64_decode($image));

    // Determine status (Late logic - e.g., after 9:00 AM)
    $status = 'present';
    if (date('H') >= 9) {
        $status = 'late';
    }

    $remark = isset($data['remark']) ? $data['remark'] : '';

    $stmt = $conn->prepare("INSERT INTO attendance (user_id, check_in_time, check_in_lat, check_in_lng, check_in_image, status, date, remark) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isddssss", $user_id, $time, $lat, $lng, $imageName, $status, $date, $remark);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $conn->error]);
    }

} elseif ($action == 'check_out') {
    $stmt = $conn->prepare("UPDATE attendance SET check_out_time = ? WHERE user_id = ? AND date = ?");
    $stmt->bind_param("sis", $time, $user_id, $date);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'message' => $conn->error]);
    }
}
?>