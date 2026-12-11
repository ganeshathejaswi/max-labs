<?php
require_once 'config/database.php';

// Check if staff is logged in
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'staff') {
    header('Location: login.php?role=staff');
    exit();
}

$staff_name = $_SESSION['user_name'];
$staff_id = $_SESSION['user_id'];

// Get all subjects
$subjects_result = $conn->query("SELECT * FROM subjects ORDER BY subject_name");

// Get all rooms
$rooms_result = $conn->query("SELECT * FROM rooms ORDER BY room_number");

// Get current active sessions
$stmt = $conn->prepare("
    SELECT ases.*, s.subject_name, r.room_number, r.qr_code
    FROM attendance_sessions ases
    JOIN subjects s ON ases.subject_id = s.id 
    JOIN rooms r ON ases.room_id = r.id
    WHERE ases.staff_id = ? AND ases.is_active = 1 
    ORDER BY ases.started_at DESC
");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$active_sessions = $stmt->get_result();

// Get recent sessions
$stmt = $conn->prepare("
    SELECT ases.*, s.subject_name, r.room_number, COUNT(al.id) as attendance_count 
    FROM attendance_sessions ases
    JOIN subjects s ON ases.subject_id = s.id 
    JOIN rooms r ON ases.room_id = r.id
    LEFT JOIN attendance_logs al ON ases.id = al.session_id 
    WHERE ases.staff_id = ? 
    GROUP BY ases.id 
    ORDER BY ases.started_at DESC 
    LIMIT 10
");
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$recent_sessions = $stmt->get_result();

$message = '';
$message_type = '';

// Handle attendance session actions
if ($_POST && isset($_POST['action'])) {
    if ($_POST['action'] === 'start_session') {
        $subject_id = $_POST['subject_id'];
        $room_id = $_POST['room_id'];
        $session_name = $_POST['session_name'];
        
        $stmt = $conn->prepare("INSERT INTO attendance_sessions (staff_id, subject_id, room_id, session_name) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiis", $staff_id, $subject_id, $room_id, $session_name);
        
        if ($stmt->execute()) {
            $message = 'Attendance session started successfully!';
            $message_type = 'success';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $message = 'Error starting attendance session.';
            $message_type = 'danger';
        }
    } elseif ($_POST['action'] === 'end_session') {
        $session_id = $_POST['session_id'];
        
        $stmt = $conn->prepare("UPDATE attendance_sessions SET is_active = 0, ended_at = NOW() WHERE id = ? AND staff_id = ?");
        $stmt->bind_param("ii", $session_id, $staff_id);
        
        if ($stmt->execute()) {
            $message = 'Attendance session ended successfully!';
            $message_type = 'success';
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit();
        } else {
            $message = 'Error ending session.';
            $message_type = 'danger';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard - Max Labs</title>
    <link rel="stylesheet" href="assets/css/style.css?v=2.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="main-container">
        <div class="content-wrapper">
            <div class="container fade-in" style="max-width: 700px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <div>
                        <div class="logo" style="font-size: 2rem; margin-bottom: 0;">Welcome, <?php echo htmlspecialchars($staff_name); ?>!</div>
                        <p class="tagline" style="margin-bottom: 0;">Staff Dashboard</p>
                    </div>
                    <button class="back-btn" onclick="logout()" style="position: relative; top: 0; left: 0;">Logout</button>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?>"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <!-- Start Attendance Session -->
                <div class="dashboard-card">
                    <h3 style="color: #374151; margin-bottom: 20px;">🚀 Start New Attendance Session</h3>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="start_session">
                        
                        <div class="form-group">
                            <label for="subject_id">Select Subject</label>
                            <select id="subject_id" name="subject_id" required>
                                <option value="">Choose a subject...</option>
                                <?php while ($subject = $subjects_result->fetch_assoc()): ?>
                                    <option value="<?php echo $subject['id']; ?>">
                                        <?php echo htmlspecialchars($subject['subject_name']); ?> 
                                        (<?php echo htmlspecialchars($subject['subject_code']); ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="room_id">Select Classroom</label>
                            <select id="room_id" name="room_id" required>
                                <option value="">Choose a classroom...</option>
                                <?php while ($room = $rooms_result->fetch_assoc()): ?>
                                    <option value="<?php echo $room['id']; ?>" data-qr="<?php echo $room['qr_code']; ?>">
                                        Room <?php echo htmlspecialchars($room['room_number']); ?> 
                                        (QR: <?php echo htmlspecialchars($room['qr_code']); ?>)
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="session_name">Session Name (Optional)</label>
                            <input type="text" id="session_name" name="session_name" 
                                   placeholder="e.g., Morning Lecture, Lab Session">
                        </div>
                        
                        <button type="submit" class="btn">🚀 Start Attendance Session</button>
                    </form>
                </div>
                
                <!-- Active Sessions -->
                <?php if ($active_sessions->num_rows > 0): ?>
                    <div class="dashboard-card">
                        <h3 style="color: #374151; margin-bottom: 20px;">📊 Active Attendance Sessions</h3>
                        
                        <?php while ($session = $active_sessions->fetch_assoc()): 
                            // Get attendance details for this session
                            $attendance_stmt = $conn->prepare("
                                SELECT al.attendance_time, st.usn, st.name 
                                FROM attendance_logs al 
                                JOIN students st ON al.student_id = st.id 
                                WHERE al.session_id = ? 
                                ORDER BY al.attendance_time DESC
                            ");
                            $attendance_stmt->bind_param("i", $session['id']);
                            $attendance_stmt->execute();
                            $attendance_details = $attendance_stmt->get_result();
                            $attendance_count = $attendance_details->num_rows;
                        ?>
                            <div class="qr-display">
                                <h4 style="color: #1e293b; margin-bottom: 16px;">
                                    📚 <?php echo htmlspecialchars($session['subject_name']); ?>
                                    <?php if ($session['session_name']): ?>
                                        - <?php echo htmlspecialchars($session['session_name']); ?>
                                    <?php endif; ?>
                                </h4>
                                
                                <div style="background: #2563eb; color: white; padding: 20px; border-radius: 12px; margin: 20px 0; text-align: center;">
                                    <div style="font-size: 1.2rem; font-weight: 600; margin-bottom: 10px;">
                                        📍 Room <?php echo htmlspecialchars($session['room_number']); ?>
                                    </div>
                                    <div style="font-family: monospace; font-size: 1.8rem; letter-spacing: 3px; padding: 15px; background: rgba(255,255,255,0.2); border-radius: 8px;">
                                        <?php echo htmlspecialchars($session['qr_code']); ?>
                                    </div>
                                    <div style="font-size: 0.9rem; margin-top: 10px; opacity: 0.9;">
                                        Students should scan QR code with this text
                                    </div>
                                </div>
                                
                                <div class="stats-grid" style="margin: 20px 0;">
                                    <div class="stat-card">
                                        <span class="stat-number"><?php echo $attendance_count; ?></span>
                                        <span class="stat-label">Students Present</span>
                                    </div>
                                    <div class="stat-card">
                                        <span class="stat-number"><?php echo date('g:i A', strtotime($session['started_at'])); ?></span>
                                        <span class="stat-label">Started At</span>
                                    </div>
                                </div>
                                
                                <?php if ($attendance_count > 0): ?>
                                <div style="margin: 24px 0;">
                                    <h5 style="color: #374151; margin-bottom: 16px; font-size: 1.1rem;">📋 Students Present:</h5>
                                    <div class="attendance-list">
                                        <?php while ($attendance = $attendance_details->fetch_assoc()): ?>
                                            <div class="attendance-item">
                                                <div class="student-info">
                                                    <div class="student-name"><?php echo htmlspecialchars($attendance['name']); ?></div>
                                                    <div class="student-usn"><?php echo htmlspecialchars($attendance['usn']); ?></div>
                                                </div>
                                                <div class="attendance-time">
                                                    <?php echo date('g:i A', strtotime($attendance['attendance_time'])); ?>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    </div>
                                </div>
                                <?php else: ?>
                                <div class="alert alert-info">
                                    👥 No students have marked attendance yet. Share the QR code with your students.
                                </div>
                                <?php endif; ?>
                                
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="action" value="end_session">
                                    <input type="hidden" name="session_id" value="<?php echo $session['id']; ?>">
                                    <button type="submit" class="btn btn-danger" onclick="return confirm('Are you sure you want to end this session?')">
                                        ⏹️ End Attendance Session
                                    </button>
                                </form>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Recent Sessions -->
                <div class="dashboard-card">
                    <h3 style="color: #374151; margin-bottom: 20px;">📝 Recent Sessions</h3>
                    
                    <?php if ($recent_sessions->num_rows > 0): ?>
                        <div style="text-align: left;">
                            <?php 
                            $recent_sessions->data_seek(0); // Reset pointer
                            while ($row = $recent_sessions->fetch_assoc()): 
                            ?>
                                <div style="padding: 20px; margin: 16px 0; background: #f8fafc; border-radius: 12px; border-left: 4px solid <?php echo $row['is_active'] ? '#10b981' : '#94a3b8'; ?>;">
                                    <!-- Session Header -->
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                                        <div style="flex: 1;">
                                            <div style="font-weight: 600; color: #1e293b; font-size: 1.1rem; margin-bottom: 6px;">
                                                📚 <?php echo htmlspecialchars($row['subject_name']); ?> - Room <?php echo htmlspecialchars($row['room_number']); ?>
                                                <?php if ($row['is_active']): ?>
                                                    <span style="background: #10b981; color: white; padding: 3px 8px; border-radius: 12px; font-size: 0.75rem; margin-left: 8px;">ACTIVE</span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if ($row['session_name']): ?>
                                                <div style="font-size: 0.9rem; color: #3b82f6; margin-bottom: 4px;">
                                                    📝 <?php echo htmlspecialchars($row['session_name']); ?>
                                                </div>
                                            <?php endif; ?>
                                            <div style="font-size: 0.9rem; color: #64748b;">
                                                🕒 <?php echo date('M j, Y - g:i A', strtotime($row['started_at'])); ?>
                                                <?php if (!$row['is_active'] && $row['ended_at']): ?>
                                                    to <?php echo date('g:i A', strtotime($row['ended_at'])); ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <!-- Action Buttons -->
                                        <div style="display: flex; align-items: center; gap: 12px;">
                                            <div class="stat-card" style="margin: 0; min-width: 70px; cursor: pointer; padding: 12px;" onclick="toggleStudentList(<?php echo $row['id']; ?>)">
                                                <span class="stat-number" style="font-size: 1.4rem;"><?php echo $row['attendance_count']; ?></span>
                                                <span class="stat-label" style="font-size: 0.8rem;">Present</span>
                                            </div>
                                            <button class="btn btn-secondary" style="padding: 10px 16px; font-size: 0.85rem; white-space: nowrap;" onclick="downloadAttendancePDF(<?php echo $row['id']; ?>)">
                                                📄 PDF
                                            </button>
                                        </div>
                                    </div>
                                    
                                    <!-- Collapsible Student List -->
                                    <div id="student-list-<?php echo $row['id']; ?>" style="display: none; margin-top: 16px; padding: 16px; background: white; border-radius: 8px; border: 1px solid #e5e7eb;">
                                        <h6 style="color: #374151; margin-bottom: 12px; font-size: 1rem;">👥 Students Present:</h6>
                                        <?php
                                        // Get students for this specific session
                                        $student_stmt = $conn->prepare("
                                            SELECT al.attendance_time, st.usn, st.name 
                                            FROM attendance_logs al 
                                            JOIN students st ON al.student_id = st.id 
                                            WHERE al.session_id = ? 
                                            ORDER BY al.attendance_time ASC
                                        ");
                                        $student_stmt->bind_param("i", $row['id']);
                                        $student_stmt->execute();
                                        $session_students = $student_stmt->get_result();
                                        
                                        if ($session_students->num_rows > 0):
                                        ?>
                                            <div style="max-height: 200px; overflow-y: auto;">
                                                <?php while ($student = $session_students->fetch_assoc()): ?>
                                                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 10px 12px; margin: 6px 0; background: #f8fafc; border-radius: 8px; border-left: 3px solid #10b981;">
                                                        <div>
                                                            <div style="font-weight: 600; color: #1e293b; font-size: 0.95rem;"><?php echo htmlspecialchars($student['name']); ?></div>
                                                            <div style="font-size: 0.85rem; color: #64748b; font-family: monospace;"><?php echo htmlspecialchars($student['usn']); ?></div>
                                                        </div>
                                                        <div style="font-size: 0.8rem; color: #94a3b8;">
                                                            <?php echo date('g:i A', strtotime($student['attendance_time'])); ?>
                                                        </div>
                                                    </div>
                                                <?php endwhile; ?>
                                            </div>
                                        <?php else: ?>
                                            <div style="text-align: center; color: #94a3b8; font-style: italic; padding: 20px;">
                                                No students marked attendance for this session
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">No sessions found. Start your first attendance session above!</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function logout() {
            if (confirm('Are you sure you want to logout?')) {
                window.location.href = 'logout.php';
            }
        }

        // Toggle student list visibility
        function toggleStudentList(sessionId) {
            const studentList = document.getElementById('student-list-' + sessionId);
            if (studentList.style.display === 'none' || studentList.style.display === '') {
                studentList.style.display = 'block';
                // Add smooth animation
                studentList.style.opacity = '0';
                setTimeout(() => {
                    studentList.style.transition = 'opacity 0.3s ease';
                    studentList.style.opacity = '1';
                }, 10);
            } else {
                studentList.style.opacity = '0';
                setTimeout(() => {
                    studentList.style.display = 'none';
                }, 300);
            }
        }

        // Download attendance PDF
        function downloadAttendancePDF(sessionId) {
            // Show loading state
            const button = event.target;
            const originalText = button.innerHTML;
            button.innerHTML = '⏳ Generating PDF...';
            button.disabled = true;

            // Create form and submit to PDF generation script
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'generate_attendance_pdf.php';
            form.target = '_blank';
            
            const sessionInput = document.createElement('input');
            sessionInput.type = 'hidden';
            sessionInput.name = 'session_id';
            sessionInput.value = sessionId;
            
            form.appendChild(sessionInput);
            document.body.appendChild(form);
            form.submit();
            document.body.removeChild(form);

            // Reset button after 2 seconds
            setTimeout(() => {
                button.innerHTML = originalText;
                button.disabled = false;
            }, 2000);
        }

        // Auto-refresh every 30 seconds if there are active sessions
        const activeSessionsCount = <?php echo $active_sessions->num_rows; ?>;
        if (activeSessionsCount > 0) {
            setInterval(function() {
                location.reload();
            }, 30000);
        }
    </script>
</body>
</html>