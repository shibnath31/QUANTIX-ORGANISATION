<?php
// ============================================================
// FILE: login.php - Student Login
// ============================================================
require_once 'config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, fullname, password, payment_status FROM students WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        if (password_verify($password, $row['password'])) {
            $_SESSION['student_id'] = $row['id'];
            $_SESSION['fullname'] = $row['fullname'];
            $_SESSION['payment_status'] = $row['payment_status'];
            header("Location: dashboard.php");
            exit();
        } else {
            $error = "Invalid password!";
        }
    } else {
        $error = "Email not found!";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Quantix Organisation</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #0a1628; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .container { background: #1a2a4a; padding: 40px; border-radius: 16px; box-shadow: 0 8px 32px rgba(0,0,0,0.5); width: 100%; max-width: 420px; border: 1px solid #2a4a7a; }
        h1 { color: #4fc3f7; text-align: center; margin-bottom: 8px; font-size: 28px; }
        .subtitle { color: #90caf9; text-align: center; margin-bottom: 24px; font-size: 14px; border-bottom: 1px solid #2a4a7a; padding-bottom: 16px; }
        .form-group { margin-bottom: 16px; }
        label { display: block; color: #b0d4f0; margin-bottom: 5px; font-weight: 500; }
        input { width: 100%; padding: 12px; border: 1px solid #2a4a7a; border-radius: 8px; background: #0d1b33; color: #e0f0ff; font-size: 15px; transition: 0.3s; }
        input:focus { outline: none; border-color: #4fc3f7; box-shadow: 0 0 0 3px rgba(79,195,247,0.2); }
        .btn { width: 100%; padding: 14px; background: linear-gradient(135deg, #0288d1, #00bcd4); border: none; border-radius: 8px; color: #fff; font-size: 18px; font-weight: 600; cursor: pointer; transition: 0.3s; margin-top: 8px; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,188,212,0.4); }
        .error { background: #b71c1c; color: #ffcdd2; padding: 12px; border-radius: 8px; margin-bottom: 16px; text-align: center; }
        .register-link { text-align: center; color: #90caf9; margin-top: 16px; }
        .register-link a { color: #4fc3f7; text-decoration: none; font-weight: 600; }
        .register-link a:hover { text-decoration: underline; }
        .brand { text-align: center; color: #4fc3f7; font-weight: 700; font-size: 12px; letter-spacing: 3px; margin-bottom: 4px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="brand">⚡ QUANTIX ORGANISATION</div>
        <h1>Student Login</h1>
        <p class="subtitle">Access your project dashboard</p>
        
        <?php if ($error): ?><div class="error"><?= $error ?></div><?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" required placeholder="your@email.com">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Enter password">
            </div>
            <button type="submit" class="btn">🔐 Login</button>
        </form>
        <div class="register-link">Don't have an account? <a href="register.php">Register</a></div>
    </div>
</body>
</html>