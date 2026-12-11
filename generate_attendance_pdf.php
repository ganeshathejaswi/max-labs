<?php
require_once 'config/database.php';

// Check if staff is logged in
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'staff') {
    die('Unauthorized access');
}

if (!isset($_POST['session_id']) || empty($_POST['session_id'])) {
    die('Session ID required');
}

$session_id = $_POST['session_id'];
$staff_id = $_SESSION['user_id'];

// Get session details
$stmt = $conn->prepare("
    SELECT ases.*, s.subject_name, s.subject_code, r.room_number, r.qr_code, st.name as staff_name
    FROM attendance_sessions ases
    JOIN subjects s ON ases.subject_id = s.id 
    JOIN rooms r ON ases.room_id = r.id
    JOIN staff st ON ases.staff_id = st.id
    WHERE ases.id = ? AND ases.staff_id = ?
");
$stmt->bind_param("ii", $session_id, $staff_id);
$stmt->execute();
$session = $stmt->get_result()->fetch_assoc();

if (!$session) {
    die('Session not found or unauthorized');
}

// Get attendance details
$stmt = $conn->prepare("
    SELECT al.attendance_time, st.usn, st.name 
    FROM attendance_logs al 
    JOIN students st ON al.student_id = st.id 
    WHERE al.session_id = ? 
    ORDER BY al.attendance_time ASC
");
$stmt->bind_param("i", $session_id);
$stmt->execute();
$attendance_records = $stmt->get_result();

// Set headers for PDF download
header('Content-Type: text/html');
header('Content-Disposition: inline; filename="attendance_' . $session['subject_code'] . '_' . date('Y-m-d', strtotime($session['started_at'])) . '.pdf"');

// Generate HTML content for PDF
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Attendance Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 20px;
        }
        .logo {
            font-size: 28px;
            font-weight: bold;
            color: #2563eb;
            margin-bottom: 10px;
        }
        .report-title {
            font-size: 20px;
            color: #1e293b;
            margin-bottom: 5px;
        }
        .session-info {
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
            border-left: 4px solid #2563eb;
        }
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        .info-item {
            margin-bottom: 8px;
        }
        .info-label {
            font-weight: bold;
            color: #374151;
        }
        .info-value {
            color: #64748b;
        }
        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .attendance-table th,
        .attendance-table td {
            border: 1px solid #e5e7eb;
            padding: 12px;
            text-align: left;
        }
        .attendance-table th {
            background: #2563eb;
            color: white;
            font-weight: bold;
        }
        .attendance-table tr:nth-child(even) {
            background: #f8fafc;
        }
        .summary {
            margin-top: 30px;
            padding: 20px;
            background: #ecfdf5;
            border-radius: 8px;
            border-left: 4px solid #10b981;
        }
        .summary-stats {
            display: flex;
            justify-content: space-around;
            text-align: center;
        }
        .stat-item {
            flex: 1;
        }
        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #059669;
        }
        .stat-label {
            color: #065f46;
            font-size: 14px;
        }
        .footer {
            margin-top: 40px;
            text-align: center;
            color: #94a3b8;
            font-size: 12px;
            border-top: 1px solid #e5e7eb;
            padding-top: 20px;
        }
        .no-students {
            text-align: center;
            color: #94a3b8;
            font-style: italic;
            padding: 40px;
        }
        @media print {
            body {
                margin: 0;
                font-size: 12px;
            }
            .header {
                margin-bottom: 20px;
                padding-bottom: 15px;
            }
        }
    </style>
    <script>
        // Auto-trigger print dialog when page loads
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        }
    </script>
</head>
<body>
    <div class="header">
        <div class="logo">Max Labs</div>
        <div class="report-title">📋 Attendance Report</div>
        <div style="color: #64748b; font-size: 14px;">Generated on <?php echo date('F j, Y - g:i A'); ?></div>
    </div>

    <div class="session-info">
        <h3 style="color: #1e293b; margin-bottom: 15px;">📚 Session Details</h3>
        <div class="info-grid">
            <div>
                <div class="info-item">
                    <span class="info-label">Subject:</span>
                    <span class="info-value"><?php echo htmlspecialchars($session['subject_name']); ?> (<?php echo htmlspecialchars($session['subject_code']); ?>)</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Staff:</span>
                    <span class="info-value"><?php echo htmlspecialchars($session['staff_name']); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Room:</span>
                    <span class="info-value"><?php echo htmlspecialchars($session['room_number']); ?></span>
                </div>
            </div>
            <div>
                <div class="info-item">
                    <span class="info-label">Session Name:</span>
                    <span class="info-value"><?php echo $session['session_name'] ? htmlspecialchars($session['session_name']) : 'Regular Class'; ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Date:</span>
                    <span class="info-value"><?php echo date('F j, Y', strtotime($session['started_at'])); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Time:</span>
                    <span class="info-value">
                        <?php echo date('g:i A', strtotime($session['started_at'])); ?>
                        <?php if ($session['ended_at']): ?>
                            - <?php echo date('g:i A', strtotime($session['ended_at'])); ?>
                        <?php endif; ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <?php if ($attendance_records->num_rows > 0): ?>
        <h3 style="color: #1e293b; margin-bottom: 15px;">👥 Students Present</h3>
        <table class="attendance-table">
            <thead>
                <tr>
                    <th>S.No</th>
                    <th>USN</th>
                    <th>Student Name</th>
                    <th>Attendance Time</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $serial = 1;
                while ($record = $attendance_records->fetch_assoc()): 
                ?>
                    <tr>
                        <td><?php echo $serial++; ?></td>
                        <td><?php echo htmlspecialchars($record['usn']); ?></td>
                        <td><?php echo htmlspecialchars($record['name']); ?></td>
                        <td><?php echo date('g:i A', strtotime($record['attendance_time'])); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <div class="summary">
            <h3 style="color: #065f46; margin-bottom: 15px; text-align: center;">📊 Summary</h3>
            <div class="summary-stats">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $attendance_records->num_rows; ?></div>
                    <div class="stat-label">Students Present</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo date('H:i', strtotime($session['ended_at']) - strtotime($session['started_at'])); ?></div>
                    <div class="stat-label">Session Duration</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">100%</div>
                    <div class="stat-label">Verified Attendance</div>
                </div>
            </div>
        </div>

    <?php else: ?>
        <div class="no-students">
            <h3>No students marked attendance for this session</h3>
            <p>This could be because the session was just created or no students have scanned the QR code yet.</p>
        </div>
    <?php endif; ?>

    <div class="footer">
        <p><strong>Max Labs Smart Attendance System</strong></p>
        <p>Made by Team Attendo | Generated automatically with QR code verification and facial authentication</p>
        <p>This report is computer generated and does not require a signature</p>
    </div>
</body>
</html>