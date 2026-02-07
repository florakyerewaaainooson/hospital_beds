<?php
/**
 * Hospital Login - hospital_login.php
 * Smart Hospital Bed & Referral Management System
 * Authentication for hospital staff
 */

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $conn = getDBConnection();
    
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];
    
    // Get user from database
    $sql = "SELECT u.*, h.hospital_id, h.name as hospital_name 
            FROM users u
            LEFT JOIN hospitals h ON u.user_id = h.user_id
            WHERE u.username = '$username' OR u.email = '$username'";
    $result = $conn->query($sql);
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['hospital_id'] = $user['hospital_id'];
            $_SESSION['hospital_name'] = $user['hospital_name'];
            
            header('Location: hospital_dashboard.php');
            exit();
        } else {
            $error_message = "Invalid password.";
        }
    } else {
        $error_message = "User not found.";
    }
    
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Staff Login - Smart Hospital System</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-container {
            width: 100%;
            max-width: 450px;
            padding: 20px;
        }
        
        .login-card { 
            background: white; 
            padding: 40px; 
            border-radius: 10px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 35px;
        }
        .login-header h1 { 
            color: #2c3e50; 
            font-size: 1.8em;
            margin-bottom: 10px;
        }
        .login-header p {
            color: #7f8c8d;
            font-size: 0.95em;
        }
        
        .form-group { margin-bottom: 25px; }
        .form-group label { 
            display: block; 
            margin-bottom: 8px; 
            color: #2c3e50; 
            font-weight: 600;
        }
        .form-group input { 
            width: 100%; 
            padding: 14px; 
            border: 2px solid #ddd; 
            border-radius: 5px; 
            font-size: 16px;
            transition: border-color 0.3s;
        }
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .submit-btn { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white; 
            padding: 14px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            font-size: 18px;
            font-weight: 600;
            width: 100%;
            transition: transform 0.2s;
        }
        .submit-btn:hover { 
            transform: translateY(-2px);
        }
        
        .links { 
            text-align: center; 
            margin-top: 25px; 
        }
        .links a { 
            color: #667eea; 
            text-decoration: none;
            font-weight: 600;
            display: block;
            margin: 10px 0;
        }
        .links a:hover { text-decoration: underline; }
        
        .error { 
            background: #f8d7da; 
            color: #721c24; 
            border: 2px solid #f5c6cb;
            padding: 15px; 
            margin-bottom: 25px; 
            border-radius: 5px; 
            text-align: center;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h1>🏥 Hospital Staff Login</h1>
                <p>Smart Hospital Bed & Referral Management System</p>
            </div>

            <?php if (isset($error_message)): ?>
                <div class="error">❌ <?php echo $error_message; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label>Username or Email</label>
                    <input type="text" name="username" required placeholder="Enter your username or email">
                </div>

                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required placeholder="Enter your password">
                </div>

                <button type="submit" class="submit-btn">🔐 Login</button>
            </form>

            <div class="links">
                <a href="hospital_register.php">Don't have an account? Register here</a>
                <a href="index.php">← Back to Home</a>
            </div>
        </div>
    </div>
</body>
</html>