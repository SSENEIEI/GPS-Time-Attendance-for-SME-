<?php
include 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'employee') {
    header("Location: index.php");
    exit();
}

// Get Company Settings
$settings_query = $conn->query("SELECT * FROM settings LIMIT 1");
$settings = $settings_query->fetch_assoc();

// Get Today's Attendance
$today = date('Y-m-d');
$user_id = $_SESSION['user_id'];
$att_query = $conn->prepare("SELECT * FROM attendance WHERE user_id = ? AND date = ?");
$att_query->bind_param("is", $user_id, $today);
$att_query->execute();
$attendance = $att_query->get_result()->fetch_assoc();

// Get Leave History
$leave_query = $conn->prepare("SELECT * FROM leaves WHERE user_id = ? ORDER BY created_at DESC");
$leave_query->bind_param("i", $user_id);
$leave_query->execute();
$leaves = $leave_query->get_result();

?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        #map-status { font-weight: bold; }
        .status-ok { color: var(--success-color); font-weight: 600; }
        .status-fail { color: var(--danger-color); font-weight: 600; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white mb-4">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="bi bi-clock-history text-primary me-2"></i>Time Attendance
            </a>
            <div class="d-flex align-items-center">
                <div class="d-none d-md-block me-3 text-end">
                    <div class="fw-bold text-dark"><?php echo $_SESSION['full_name']; ?></div>
                    <div class="small text-muted">พนักงาน</div>
                </div>
                <a href="logout.php" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container pb-5">
        <ul class="nav nav-pills mb-4 justify-content-center" id="myTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active rounded-pill px-4" id="checkin-tab" data-bs-toggle="tab" data-bs-target="#checkin" type="button" role="tab">
                    <i class="bi bi-geo-alt me-2"></i>ลงเวลา
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill px-4" id="leave-tab" data-bs-toggle="tab" data-bs-target="#leave" type="button" role="tab">
                    <i class="bi bi-calendar-plus me-2"></i>ขอลางาน
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill px-4" id="history-tab" data-bs-toggle="tab" data-bs-target="#history" type="button" role="tab">
                    <i class="bi bi-clock-history me-2"></i>ประวัติ
                </button>
            </li>
        </ul>

        <div class="tab-content" id="myTabContent">
            <!-- Check-in Tab -->
            <div class="tab-pane fade show active" id="checkin" role="tabpanel">
                <div class="row justify-content-center">
                    <div class="col-md-6 col-lg-5">
                        <div class="card shadow-sm">
                            <div class="card-body text-center p-4">
                                <h6 class="text-muted text-uppercase letter-spacing-1 mb-2">เวลาปัจจุบัน</h6>
                                <div id="realtime-clock" class="clock-display mb-2">00:00:00</div>
                                <div class="text-muted mb-3"><i class="bi bi-calendar-event me-2"></i><?php echo date('d/m/Y'); ?></div>
                                
                                <div class="badge bg-light text-secondary border mb-4 px-3 py-2 rounded-pill">
                                    <i class="bi bi-briefcase me-1"></i> เวลางาน: 
                                    <span class="text-dark fw-bold">
                                        <?php echo isset($settings['work_start_time']) ? substr($settings['work_start_time'], 0, 5) : '09:00'; ?> - 
                                        <?php echo isset($settings['work_end_time']) ? substr($settings['work_end_time'], 0, 5) : '18:00'; ?>
                                    </span>
                                </div>

                                <div id="location-info" class="alert alert-light border mb-4 d-flex align-items-center justify-content-center">
                                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
                                    <span>กำลังระบุตำแหน่ง GPS...</span>
                                </div>

                                <div class="camera-container mb-4">
                                    <video id="camera-preview" autoplay playsinline></video>
                                    <canvas id="canvas" style="display:none;"></canvas>
                                    <img id="photo-preview" style="display:none; width: 100%; border-radius: 12px;" />
                                </div>

                                <?php if (!$attendance): ?>
                                    <div class="mb-3 text-start">
                                        <label for="remark" class="form-label small text-muted">หมายเหตุ (ถ้ามี)</label>
                                        <input type="text" class="form-control bg-light border-0" id="remark" placeholder="เช่น เข้าไซต์งานลูกค้า, ทำงานที่บ้าน">
                                    </div>
                                    <button id="btn-checkin" class="btn btn-primary btn-lg w-100 py-3 shadow-sm" disabled>
                                        <i class="bi bi-fingerprint me-2"></i> เช็คชื่อเข้างาน
                                    </button>
                                <?php elseif ($attendance['check_out_time'] == null): ?>
                                    <div class="alert alert-success bg-success bg-opacity-10 border-success border-opacity-25 text-success mb-4">
                                        <i class="bi bi-check-circle-fill me-2"></i>เข้างานเมื่อ: <strong><?php echo date('H:i', strtotime($attendance['check_in_time'])); ?></strong>
                                    </div>
                                    <button id="btn-checkout" class="btn btn-warning btn-lg w-100 py-3 text-white shadow-sm">
                                        <i class="bi bi-box-arrow-right me-2"></i> ลงเวลาออกงาน
                                    </button>
                                <?php else: ?>
                                    <div class="card bg-light border-0 p-3 mb-3">
                                        <div class="row text-center">
                                            <div class="col-6 border-end">
                                                <small class="text-muted d-block">เวลาเข้า</small>
                                                <span class="fw-bold text-success"><?php echo date('H:i', strtotime($attendance['check_in_time'])); ?></span>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted d-block">เวลาออก</small>
                                                <span class="fw-bold text-danger"><?php echo date('H:i', strtotime($attendance['check_out_time'])); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <button class="btn btn-secondary btn-lg w-100" disabled>ลงเวลาเรียบร้อยแล้ว</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Leave Request Tab -->
            <div class="tab-pane fade" id="leave" role="tabpanel">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">แบบฟอร์มขอลาหยุด</h5>
                        <form id="leave-form" action="api/leave.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label">ประเภทการลา</label>
                                <select name="leave_type" class="form-select" required>
                                    <option value="sick">ลาป่วย</option>
                                    <option value="personal">ลากิจ</option>
                                    <option value="vacation">ลาพักร้อน</option>
                                </select>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">ตั้งแต่วันที่</label>
                                    <input type="date" name="start_date" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">ถึงวันที่</label>
                                    <input type="date" name="end_date" class="form-control" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">เหตุผล</label>
                                <textarea name="reason" class="form-control" rows="3" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">ส่งใบลา</button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- History Tab -->
            <div class="tab-pane fade" id="history" role="tabpanel">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">ประวัติการลา</h5>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>วันที่</th>
                                        <th>ประเภท</th>
                                        <th>สถานะ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($row = $leaves->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row['start_date'] . ' - ' . $row['end_date']; ?></td>
                                        <td>
                                            <?php 
                                                $types = ['sick'=>'ลาป่วย', 'personal'=>'ลากิจ', 'vacation'=>'พักร้อน'];
                                                echo $types[$row['leave_type']]; 
                                            ?>
                                        </td>
                                        <td>
                                            <?php 
                                                $badges = ['pending'=>'bg-warning', 'approved'=>'bg-success', 'rejected'=>'bg-danger'];
                                                $status_th = ['pending'=>'รออนุมัติ', 'approved'=>'อนุมัติ', 'rejected'=>'ไม่อนุมัติ'];
                                                echo "<span class='badge " . $badges[$row['status']] . "'>" . $status_th[$row['status']] . "</span>";
                                            ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Hidden inputs for JS -->
    <input type="hidden" id="company-lat" value="<?php echo $settings['company_lat']; ?>">
    <input type="hidden" id="company-lng" value="<?php echo $settings['company_lng']; ?>">
    <input type="hidden" id="allowed-radius" value="<?php echo $settings['allowed_radius_meters']; ?>">

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const companyLat = parseFloat(document.getElementById('company-lat').value);
        const companyLng = parseFloat(document.getElementById('company-lng').value);
        const allowedRadius = parseFloat(document.getElementById('allowed-radius').value);
        const btnCheckin = document.getElementById('btn-checkin');
        const btnCheckout = document.getElementById('btn-checkout');
        const locationInfo = document.getElementById('location-info');
        const video = document.getElementById('camera-preview');
        const canvas = document.getElementById('canvas');
        
        let currentLat, currentLng;

        // Haversine Formula
        function getDistanceFromLatLonInM(lat1, lon1, lat2, lon2) {
            var R = 6371; // Radius of the earth in km
            var dLat = deg2rad(lat2-lat1);  
            var dLon = deg2rad(lon2-lon1); 
            var a = 
                Math.sin(dLat/2) * Math.sin(dLat/2) +
                Math.cos(deg2rad(lat1)) * Math.cos(deg2rad(lat2)) * 
                Math.sin(dLon/2) * Math.sin(dLon/2)
                ; 
            var c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a)); 
            var d = R * c; // Distance in km
            return d * 1000; // Distance in meters
        }

        function deg2rad(deg) {
            return deg * (Math.PI/180)
        }

        // Get Location
        if (navigator.geolocation) {
            navigator.geolocation.watchPosition(showPosition, showError, { enableHighAccuracy: true });
        } else {
            locationInfo.innerHTML = "Geolocation is not supported by this browser.";
        }

        function showPosition(position) {
            currentLat = position.coords.latitude;
            currentLng = position.coords.longitude;
            
            const distance = getDistanceFromLatLonInM(currentLat, currentLng, companyLat, companyLng);
            
            if (distance <= allowedRadius) {
                locationInfo.innerHTML = `<span class="status-ok">อยู่ในพื้นที่ (${distance.toFixed(0)} ม. จากบริษัท)</span>`;
                locationInfo.className = "alert alert-success mt-3";
                if(btnCheckin) btnCheckin.disabled = false;
                startCamera();
            } else {
                locationInfo.innerHTML = `<span class="status-fail">อยู่นอกพื้นที่ (${distance.toFixed(0)} ม. จากบริษัท) <br> ต้องเข้าใกล้กว่า ${allowedRadius} ม.</span>`;
                locationInfo.className = "alert alert-danger mt-3";
                if(btnCheckin) btnCheckin.disabled = true;
                stopCamera();
            }
        }

        function showError(error) {
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    locationInfo.innerHTML = "User denied the request for Geolocation."
                    break;
                case error.POSITION_UNAVAILABLE:
                    locationInfo.innerHTML = "Location information is unavailable."
                    break;
                case error.TIMEOUT:
                    locationInfo.innerHTML = "The request to get user location timed out."
                    break;
                case error.UNKNOWN_ERROR:
                    locationInfo.innerHTML = "An unknown error occurred."
                    break;
            }
        }

        // Camera Logic
        function startCamera() {
            if (video.style.display === 'block') return;
            video.style.display = 'block';
            navigator.mediaDevices.getUserMedia({ video: true })
                .then(function(stream) {
                    video.srcObject = stream;
                })
                .catch(function(err) {
                    console.log("An error occurred: " + err);
                    alert("กรุณาอนุญาตให้เข้าถึงกล้องเพื่อถ่ายรูปยืนยันตัวตน");
                });
        }

        function stopCamera() {
            video.style.display = 'none';
            if(video.srcObject) {
                video.srcObject.getTracks().forEach(track => track.stop());
            }
        }

        // Check-in Action
        if(btnCheckin) {
            btnCheckin.addEventListener('click', function() {
                // Capture photo
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext('2d').drawImage(video, 0, 0);
                const imageData = canvas.toDataURL('image/png');
                const remark = document.getElementById('remark').value;

                // Send data
                fetch('api/attendance.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'check_in',
                        lat: currentLat,
                        lng: currentLng,
                        image: imageData,
                        remark: remark
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        alert('เช็คชื่อเข้างานสำเร็จ!');
                        location.reload();
                    } else {
                        alert('เกิดข้อผิดพลาด: ' + data.message);
                    }
                });
            });
        }

        // Check-out Action
        if(btnCheckout) {
            btnCheckout.addEventListener('click', function() {
                if(!confirm('ยืนยันการลงเวลาออกงาน?')) return;

                fetch('api/attendance.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'check_out',
                        lat: currentLat,
                        lng: currentLng
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if(data.success) {
                        alert('ลงเวลาออกงานสำเร็จ!');
                        location.reload();
                    } else {
                        alert('เกิดข้อผิดพลาด: ' + data.message);
                    }
                });
            });
        }
        // Real-time Clock
        function updateClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            if(document.getElementById('realtime-clock')) {
                document.getElementById('realtime-clock').innerText = timeString;
            }
        }
        setInterval(updateClock, 1000);
        updateClock();
    </script>
</body>
</html>