<?php
require_once 'config/database.php';

$role = $_GET['role'] ?? 'student';
$error = '';
$success = '';

if ($_POST) {
    $id = $_POST['id'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($id) || empty($password)) {
        $error = 'Please fill in all fields';
    } else {
        if ($role === 'student') {
            $stmt = $conn->prepare("SELECT * FROM students WHERE usn = ? AND password = ?");
            $stmt->bind_param("ss", $id, $password);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = 'student';
                header('Location: student_dashboard.php');
                exit();
            } else {
                $error = 'Invalid USN or password';
            }
        } else {
            $stmt = $conn->prepare("SELECT * FROM staff WHERE staff_id = ? AND password = ?");
            $stmt->bind_param("ss", $id, $password);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = 'staff';
                header('Location: staff_dashboard.php');
                exit();
            } else {
                $error = 'Invalid Staff ID or password';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ucfirst($role); ?> Login - Max Labs</title>
    <link rel="stylesheet" href="assets/css/style.css?v=2.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
    <div class="main-container">
        <div class="content-wrapper">
            <button class="back-btn" onclick="window.location.href='college.php'">← Back</button>
            
            <div class="container fade-in">
                <div class="logo"><?php echo ucfirst($role); ?> Login</div>
                <p class="tagline">Enter your credentials to continue</p>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="id">
                            <?php echo $role === 'student' ? 'USN (University Seat Number)' : 'Staff ID'; ?>
                        </label>
                        <input type="text" id="id" name="id" 
                               placeholder="<?php echo $role === 'student' ? 'Enter your USN' : 'Enter your Staff ID'; ?>" 
                               required maxlength="20">
                    </div>
                    
                    <div class="form-group">
                        <label for="password">4-Digit Password</label>
                        <input type="password" id="password" name="password" 
                               placeholder="Enter 4-digit password" 
                               required maxlength="4" pattern="[0-9]{4}">
                    </div>
                    
                    <button type="submit" class="btn">Login</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('id').focus();
        
        document.getElementById('password').addEventListener('input', function(e) {
            this.value = this.value.replace(/\D/g, '').slice(0, 4);
        });
    </script>
</body>
</html>