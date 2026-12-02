<?php
session_start();
require_once 'config.php';

// ถ้าล็อกอินค้างไว้อยู่แล้ว ให้เด้งไปหน้า index.php ทันที
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = "";

// เมื่อมีการกดปุ่มเข้าสู่ระบบ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "กรุณากรอกชื่อผู้ใช้และรหัสผ่านให้ครบถ้วน";
    } else {
        // ค้นหาข้อมูลผู้ใช้จากฐานข้อมูล
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // ตรวจสอบว่าพบผู้ใช้ และรหัสผ่านตรงกับ Hash ในฐานข้อมูลหรือไม่
        if ($user && password_verify($password, $user['password'])) {
            // ตรวจสอบสถานะการอนุมัติจาก Admin
            if ($user['status'] !== 'approved') {
                $error = "บัญชีของคุณอยู่ระหว่างรอการอนุมัติจากผู้ดูแลระบบ";
            } else {
                // สร้าง Session ID ใหม่เพื่อความปลอดภัยสูงสุด
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['fullname'] = $user['fullname'];
                $_SESSION['role'] = $user['role'];

                header("Location: index.php");
                exit();
            }
        } else {
            $error = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>เข้าสู่ระบบ - SONGTAN Eco-Value Platform</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Tahoma, sans-serif; }
        body { background: #f4f7f6; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .box { background: #fff; width: 380px; padding: 30px; border-radius: 8px; border-top: 5px solid #2e7d32; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        h2 { color: #2e7d32; text-align: center; margin-bottom: 5px; font-size: 20px; }
        p.sub { text-align: center; color: #666; font-size: 13px; margin-bottom: 20px; }
        .alert { background: #ffebee; color: #c62828; padding: 10px; border-radius: 4px; font-size: 13px; margin-bottom: 15px; text-align: center; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-size: 13px; margin-bottom: 5px; color: #333; font-weight: bold; }
        input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        input:focus { border-color: #2e7d32; outline: none; }
        button { width: 100%; padding: 10px; background: #2e7d32; color: #fff; border: none; border-radius: 4px; font-size: 15px; font-weight: bold; cursor: pointer; }
        button:hover { background: #1b5e20; }
        .links { display: flex; justify-content: space-between; margin-top: 15px; font-size: 13px; }
        .links a { color: #2e7d32; text-decoration: none; }
        .links a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="box">
        <h2>SONGTAN Eco-Value</h2>
        <p class="sub">เข้าสู่ระบบแพลตฟอร์มอนุรักษ์สิ่งแวดล้อม</p>

        <?php if ($error): ?>
            <div class="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>ชื่อผู้ใช้งาน (Username)</label>
                <input type="text" name="username" required autofocus>
            </div>
            <div class="form-group">
                <label>รหัสผ่าน (Password)</label>
                <input type="password" name="password" required>
            </div>
            <button type="submit">เข้าสู่ระบบ</button>
        </form>

        <div class="links">
            <a href="register.php">สมัครสมาชิกใหม่</a>
            <a href="forgot.php">ลืมรหัสผ่าน?</a>
        </div>
    </div>
</body>
</html>
