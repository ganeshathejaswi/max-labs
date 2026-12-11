<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>College Login - Max Labs</title>
    <link rel="stylesheet" href="assets/css/style.css?v=2.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Full-screen background image -->
    <div class="college-bg" style="background-image: url('assets/images/college.jpg');"></div>
    
    <div class="college-overlay">
        <button class="back-btn" onclick="window.location.href='index.php'">← Back</button>
        
        <div class="container">
            <div class="logo">My College</div>
            <p class="tagline">Welcome to our smart campus</p>
            
            <div style="margin: 40px 0;">
                <div style="padding: 24px; background: #eff6ff; border-radius: 12px; border-left: 4px solid #3b82f6; margin-bottom: 32px;">
                    <h3 style="color: #1e3a8a; margin-bottom: 12px; font-size: 1.2rem;">🎓 Smart Attendance System</h3>
                    <p style="color: #1e40af; font-size: 0.95rem; line-height: 1.6;">
                        Experience the future of attendance management. Secure QR code scanning with facial authentication ensures accurate and efficient attendance tracking.
                    </p>
                </div>
            </div>
            
            <p class="tagline" style="margin-bottom: 24px; color: #374151;">Select your role to continue</p>
            
            <div class="login-options">
                <a href="login.php?role=student" class="btn">
                    👨‍🎓 Student Login
                </a>
                <a href="login.php?role=staff" class="btn btn-secondary">
                    👨‍🏫 Staff Login
                </a>
            </div>
            
            <div style="margin-top: 32px; font-size: 0.9rem; color: #64748b;">
                <div style="display: flex; justify-content: center; gap: 24px; align-items: center;">
                    <span>🔒 Secure</span>
                    <span>⚡ Fast</span>
                    <span>🎯 Reliable</span>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.querySelector('.container');
            container.style.opacity = '0';
            container.style.transform = 'translateY(30px)';
            
            setTimeout(() => {
                container.style.transition = 'all 0.8s ease';
                container.style.opacity = '1';
                container.style.transform = 'translateY(0)';
            }, 200);
        });
    </script>
</body>
</html>