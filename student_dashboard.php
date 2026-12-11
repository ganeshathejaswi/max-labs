<?php
require_once 'config/database.php';

// Check if student is logged in
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'student') {
    header('Location: login.php?role=student');
    exit();
}

$student_name = $_SESSION['user_name'];
$student_id = $_SESSION['user_id'];

// Check if there are any active sessions
$active_sessions_check = $conn->query("SELECT COUNT(*) as count FROM attendance_sessions WHERE is_active = 1");
$has_active_sessions = $active_sessions_check->fetch_assoc()['count'] > 0;

// Get student's attendance history
$stmt = $conn->prepare("
    SELECT al.*, ases.session_name, s.subject_name, r.room_number, st.name as staff_name 
    FROM attendance_logs al 
    JOIN attendance_sessions ases ON al.session_id = ases.id 
    JOIN subjects s ON ases.subject_id = s.id 
    JOIN rooms r ON ases.room_id = r.id 
    JOIN staff st ON ases.staff_id = st.id 
    WHERE al.student_id = ? 
    ORDER BY al.attendance_time DESC 
    LIMIT 5
");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$attendance_history = $stmt->get_result();

// Get attendance statistics
$stmt = $conn->prepare("SELECT COUNT(*) as total_attendance FROM attendance_logs WHERE student_id = ?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$total_attendance = $stmt->get_result()->fetch_assoc()['total_attendance'];

$message = '';
$message_type = '';

// Handle QR scan and attendance marking
if ($_POST && isset($_POST['qr_code'])) {
    $qr_code = trim($_POST['qr_code']);
    
    // Find the room with this QR code
    $stmt = $conn->prepare("SELECT * FROM rooms WHERE qr_code = ?");
    $stmt->bind_param("s", $qr_code);
    $stmt->execute();
    $room_result = $stmt->get_result();
    
    if ($room_result->num_rows === 1) {
        $room = $room_result->fetch_assoc();
        
        // Find active session for this room
        $stmt = $conn->prepare("
            SELECT ases.*, s.subject_name FROM attendance_sessions ases 
            JOIN subjects s ON ases.subject_id = s.id
            WHERE ases.room_id = ? AND ases.is_active = 1 
            ORDER BY ases.started_at DESC LIMIT 1
        ");
        $stmt->bind_param("i", $room['id']);
        $stmt->execute();
        $session_result = $stmt->get_result();
        
        if ($session_result->num_rows === 1) {
            $session = $session_result->fetch_assoc();
            
            // Check if already marked attendance for this session
            $stmt = $conn->prepare("SELECT * FROM attendance_logs WHERE student_id = ? AND session_id = ?");
            $stmt->bind_param("ii", $student_id, $session['id']);
            $stmt->execute();
            $existing = $stmt->get_result();
            
            if ($existing->num_rows === 0) {
                // Mark attendance
                $stmt = $conn->prepare("INSERT INTO attendance_logs (student_id, session_id, face_verified) VALUES (?, ?, 1)");
                $stmt->bind_param("ii", $student_id, $session['id']);
                
                if ($stmt->execute()) {
                    $message = 'Attendance marked successfully for ' . $session['subject_name'] . ' in Room ' . $room['room_number'] . '!';
                    $message_type = 'success';
                } else {
                    $message = 'Error marking attendance. Please try again.';
                    $message_type = 'danger';
                }
            } else {
                $message = 'Attendance already marked for this session.';
                $message_type = 'info';
            }
        } else {
            $message = 'No active attendance session found for this classroom.';
            $message_type = 'danger';
        }
    } else {
        $message = 'Invalid QR code.';
        $message_type = 'danger';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Max Labs</title>
    <link rel="stylesheet" href="assets/css/style.css?v=2.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="main-container">
        <div class="content-wrapper">
            <div class="container fade-in" style="max-width: 600px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <div>
                        <div class="logo" style="font-size: 2rem; margin-bottom: 0;">Welcome, <?php echo htmlspecialchars($student_name); ?>!</div>
                        <p class="tagline" style="margin-bottom: 0;">Student Dashboard</p>
                    </div>
                    <button class="back-btn" onclick="logout()" style="position: relative; top: 0; left: 0;">Logout</button>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <span class="stat-number"><?php echo $total_attendance; ?></span>
                        <span class="stat-label">Total Classes</span>
                    </div>
                    <div class="stat-card">
                        <span class="stat-number"><?php echo $has_active_sessions ? 'YES' : 'NO'; ?></span>
                        <span class="stat-label">Active Sessions</span>
                    </div>
                </div>
                
                <!-- QR Scanner Section -->
                <div class="dashboard-card">
                    <h3 style="color: #374151; margin-bottom: 20px;">📱 Mark Attendance</h3>
                    
                    <?php if ($has_active_sessions): ?>
                        <button id="scanBtn" class="btn btn-success" onclick="startScanning()">
                            📷 Start QR Scanner
                        </button>
                    <?php else: ?>
                        <div class="alert alert-info">
                            ⏰ No active attendance sessions right now. Please wait for your teacher to start an attendance session.
                        </div>
                        <button class="btn" disabled style="opacity: 0.5; cursor: not-allowed;">
                            📷 QR Scanner (Disabled)
                        </button>
                    <?php endif; ?>
                    
                    <div id="scannerSection" style="display: none;">
                        <div class="camera-container" style="position: relative;">
                            <video id="camera-feed" autoplay playsinline muted style="width: 100%; border-radius: 12px;"></video>
                            <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 200px; height: 200px; border: 3px solid #3b82f6; border-radius: 10px; pointer-events: none; opacity: 0.7;"></div>
                        </div>
                        
                        <canvas id="canvas" style="display: none;"></canvas>
                        
                        <div style="margin: 20px 0; text-align: center;">
                            <button class="btn btn-danger" onclick="stopScanning()">Stop Scanner</button>
                        </div>
                        
                        <div id="scanResult" style="margin-top: 20px;"></div>
                    </div>
                </div>
                
                <!-- Current Active Sessions Info -->
                <?php if ($has_active_sessions): ?>
                    <div class="dashboard-card">
                        <h3 style="color: #374151; margin-bottom: 20px;">📚 Current Active Sessions</h3>
                        <?php
                        $active_sessions = $conn->query("
                            SELECT ases.*, s.subject_name, r.room_number, r.qr_code, st.name as staff_name 
                            FROM attendance_sessions ases
                            JOIN subjects s ON ases.subject_id = s.id 
                            JOIN rooms r ON ases.room_id = r.id 
                            JOIN staff st ON ases.staff_id = st.id 
                            WHERE ases.is_active = 1 
                            ORDER BY ases.started_at DESC
                        ");
                        
                        while ($session = $active_sessions->fetch_assoc()):
                        ?>
                            <div style="padding: 16px; margin: 12px 0; background: #ecfdf5; border-radius: 12px; border-left: 4px solid #10b981;">
                                <div style="font-weight: 600; color: #065f46; margin-bottom: 8px;">
                                    📚 <?php echo htmlspecialchars($session['subject_name']); ?>
                                </div>
                                <div style="color: #047857; margin-bottom: 4px;">
                                    📍 Room <?php echo htmlspecialchars($session['room_number']); ?>
                                </div>
                                <div style="font-size: 0.9rem; color: #059669;">
                                    👨‍🏫 <?php echo htmlspecialchars($session['staff_name']); ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Recent Attendance -->
                <?php if ($attendance_history->num_rows > 0): ?>
                <div class="dashboard-card">
                    <h3 style="color: #374151; margin-bottom: 20px;">📋 Recent Attendance</h3>
                    <div style="text-align: left;">
                        <?php while ($row = $attendance_history->fetch_assoc()): ?>
                            <div style="padding: 16px; margin: 12px 0; background: #f8fafc; border-radius: 12px; border-left: 4px solid #3b82f6;">
                                <div style="font-weight: 600; color: #1e293b; margin-bottom: 4px;">
                                    📚 <?php echo htmlspecialchars($row['subject_name']); ?>
                                </div>
                                <div style="font-size: 0.9rem; color: #3b82f6; margin-bottom: 4px;">
                                    📍 Room <?php echo htmlspecialchars($row['room_number']); ?>
                                </div>
                                <div style="font-size: 0.9rem; color: #64748b;">
                                    🕒 <?php echo date('M j, Y - g:i A', strtotime($row['attendance_time'])); ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/jsqr@1.4.0/dist/jsQR.js"></script>
    
    <script>
        let currentStream = null;
        let scanning = false;
        let scanCount = 0;

        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = 'logout.php';
            }
        }

        async function startScanning() {
            try {
                // Stop any existing stream
                if (currentStream) {
                    currentStream.getTracks().forEach(track => track.stop());
                }

                const constraints = {
                    video: {
                        facingMode: 'environment', // Use back camera
                        width: { ideal: 1280, min: 640 },
                        height: { ideal: 720, min: 480 }
                    }
                };
                
                console.log('Requesting camera access...');
                currentStream = await navigator.mediaDevices.getUserMedia(constraints);
                
                const video = document.getElementById('camera-feed');
                video.srcObject = currentStream;
                
                // Show scanner interface immediately
                document.getElementById('scanBtn').style.display = 'none';
                document.getElementById('scannerSection').style.display = 'block';
                document.getElementById('scanResult').innerHTML = 
                    '<div class="alert alert-info">📱 Camera starting... Point at QR code when ready</div>';

                video.onloadedmetadata = () => {
                    console.log('Video loaded, dimensions:', video.videoWidth, 'x', video.videoHeight);
                    video.play();
                    
                    // Wait a moment for video to fully load
                    setTimeout(() => {
                        document.getElementById('scanResult').innerHTML = 
                            '<div class="alert alert-info">📱 Scanning... Hold QR code steady in the blue box</div>';
                        scanning = true;
                        scanQRCode();
                    }, 1000);
                };

                video.onerror = (e) => {
                    console.error('Video error:', e);
                    document.getElementById('scanResult').innerHTML = 
                        '<div class="alert alert-danger">Video error occurred</div>';
                };
                
            } catch (error) {
                console.error('Camera error:', error);
                alert('Camera access denied. Please:\n1. Allow camera permission\n2. Try refreshing the page\n3. Make sure no other app is using camera');
                document.getElementById('scanResult').innerHTML = 
                    '<div class="alert alert-danger">Camera access failed: ' + error.message + '</div>';
            }
        }

        function stopScanning() {
            console.log('Stopping scanner');
            scanning = false;
            scanCount = 0;
            
            if (currentStream) {
                currentStream.getTracks().forEach(track => track.stop());
                currentStream = null;
            }
            
            document.getElementById('scanBtn').style.display = 'inline-block';
            document.getElementById('scannerSection').style.display = 'none';
            document.getElementById('scanResult').innerHTML = '';
        }

        function scanQRCode() {
            if (!scanning) {
                console.log('Scanning stopped');
                return;
            }
            
            scanCount++;
            const video = document.getElementById('camera-feed');
            const canvas = document.getElementById('canvas');
            
            // Check if video is ready
            if (video.readyState !== video.HAVE_ENOUGH_DATA || video.videoWidth === 0 || video.videoHeight === 0) {
                console.log('Video not ready, retrying...');
                setTimeout(scanQRCode, 100);
                return;
            }

            try {
                const context = canvas.getContext('2d');
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                
                // Draw current video frame to canvas
                context.drawImage(video, 0, 0, canvas.width, canvas.height);
                
                // Get image data
                const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
                
                // Try to detect QR code
                const code = jsQR(imageData.data, imageData.width, imageData.height, {
                    inversionAttempts: "dontInvert"
                });
                
                // Update scan status every 30 frames
                if (scanCount % 30 === 0) {
                    document.getElementById('scanResult').innerHTML = 
                        '<div class="alert alert-info">📱 Scanning... (' + scanCount + ' attempts) Hold QR code steady</div>';
                    console.log('Scan attempt:', scanCount, 'Video size:', canvas.width + 'x' + canvas.height);
                }
                
                if (code && code.data) {
                    console.log('QR Code found:', code.data);
                    document.getElementById('scanResult').innerHTML = 
                        '<div class="alert alert-success">✅ QR Code detected: <strong>' + code.data + '</strong><br>Processing attendance...</div>';
                    
                    // Vibrate if supported
                    if (navigator.vibrate) {
                        navigator.vibrate([200, 100, 200]);
                    }
                    
                    scanning = false;
                    stopScanning();
                    submitAttendance(code.data);
                    return;
                }
                
            } catch (error) {
                console.error('Scan error:', error);
                if (scanCount % 60 === 0) { // Show error every 60 attempts
                    document.getElementById('scanResult').innerHTML = 
                        '<div class="alert alert-danger">Scan error: ' + error.message + '</div>';
                }
            }
            
            // Continue scanning
            requestAnimationFrame(scanQRCode);
        }

        function submitAttendance(qrCode) {
            console.log('Submitting attendance for QR:', qrCode);
            
            // Show loading
            document.getElementById('scanResult').innerHTML = 
                '<div class="alert alert-info">⏳ Submitting attendance for: <strong>' + qrCode + '</strong></div>';
            
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';
            
            const qrInput = document.createElement('input');
            qrInput.name = 'qr_code';
            qrInput.value = qrCode;
            
            form.appendChild(qrInput);
            document.body.appendChild(form);
            form.submit();
        }

        // Test QR detection manually
        function testQRDetection() {
            const testData = '231_A145TY6';
            console.log('Testing with:', testData);
            alert('Test QR Code: ' + testData + '\n\nThis is what your QR code should contain.');
            
            // For quick testing, uncomment the line below:
            // submitAttendance(testData);
        }

        // Cleanup on page unload
        window.addEventListener('beforeunload', function() {
            if (currentStream) {
                currentStream.getTracks().forEach(track => track.stop());
            }
        });

        // Check if jsQR is loaded
        window.addEventListener('load', function() {
            console.log('jsQR loaded:', typeof jsQR !== 'undefined');
            if (typeof jsQR === 'undefined') {
                alert('QR scanner library failed to load. Please refresh the page.');
            }
        });
    </script>
</body>
</html>