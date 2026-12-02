<?php
session_start();
require_once 'config.php';

$error = "";
$success = "";

// เมื่อมีการกดปุ่มสมัครสมาชิก
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($username === '' || $fullname === '' || $password === '') {
        $error = "กรุณากรอกข้อมูลให้ครบทุกช่อง";
    } elseif ($password !== $confirm) {
        $error = "รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน";
    } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
        // ตรวจสอบความซับซ้อนรหัสผ่านตามกติกา: 8 ตัวขึ้นไป มีตัวอังกฤษและตัวเลข
        $error = "รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร และประกอบด้วยตัวอักษรอังกฤษกับตัวเลข";
    } else {
        // ตรวจสอบว่า username ซ้ำกับที่มีอยู่แล้วหรือไม่
        $stmt_check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt_check->execute([$username]);

        if ($stmt_check->fetch()) {
            $error = "ชื่อผู้ใช้งานนี้ถูกใช้ไปแล้ว กรุณาใช้ชื่ออื่น";
        } else {
            // เข้ารหัสผ่านและบันทึกลงฐานข้อมูล (สถานะเริ่มต้นเป็น pending รอ Admin อนุมัติ)
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt_insert = $pdo->prepare("INSERT INTO users (username, password, fullname, role, status) VALUES (?, ?, ?, 'user', 'pending')");
            
            if ($stmt_insert->execute([$username, $hashed, $fullname])) {
                $success = "สมัครสมาชิกสำเร็จ! กรุณารอผู้ดูแลระบบ (Admin) อนุมัติบัญชีของคุณก่อนเข้าใช้งาน";
            } else {
                $error = "เกิดข้อผิดพลาดในการบันทึกข้อมูล";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>สมัครสมาชิก - SONGTAN Eco-Value Platform</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Tahoma, sans-serif; }
        body { background: #f4f7f6; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .box { background: #fff; width: 420px; padding: 30px; border-radius: 8px; border-top: 5px solid #2e7d32; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        h2 { color: #2e7d32; text-align: center; margin-bottom: 5px; font-size: 20px; }
        p.sub { text-align: center; color: #666; font-size: 13px; margin-bottom: 20px; }
        .alert-err { background: #ffebee; color: #c62828; padding: 10px; border-radius: 4px; font-size: 13px; margin-bottom: 15px; }
        .alert-ok { background: #e8f5e9; color: #2e7d32; padding: 10px; border-radius: 4px; font-size: 13px; margin-bottom: 15px; }
        .form-group { margin-bottom: 14px; }
        label { display: block; font-size: 13px; margin-bottom: 5px; color: #333; font-weight: bold; }
        input { width: 100%; padding: 9px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        input:focus { border-color: #2e7d32; outline: none; }
        .hint { font-size: 11px; color: #777; margin-top: 4px; }
        button { width: 100%; padding: 10px; background: #2e7d32; color: #fff; border: none; border-radius: 4px; font-size: 15px; font-weight: bold; cursor: pointer; margin-top: 5px; }
        button:hover { background: #1b5e20; }
        .back-link { text-align: center; margin-top: 15px; font-size: 13px; }
        .back-link a { color: #2e7d32; text-decoration: none; }
    </style>
</head>
<body>
    <div class="box">
        <h2>สมัครสมาชิกใหม่</h2>
        <p class="sub">เข้าร่วมเครือข่าย SONGTAN Eco-Value Platform</p>

        <?php if ($error): ?>
            <div class="alert-err"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert-ok"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>ชื่อผู้ใช้งาน (Username)</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>ชื่อ-นามสกุลจริง (ใช้ยืนยันตัวตนเมื่อลืมรหัสผ่าน)</label>
                <input type="text" name="fullname" required>
            </div>
            <div class="form-group">
                <label>รหัสผ่าน (Password)</label>
                <input type="password" name="password" required>
                <div class="hint">* ต้องมี 8 ตัวอักษรขึ้นไป และมีทั้งตัวอักษรภาษาอังกฤษกับตัวเลข</div>
            </div>
            <div class="form-group">
                <label>ยืนยันรหัสผ่านอีกครั้ง</label>
                <input type="password" name="confirm_password" required>
            </div>
            <button type="submit">ยืนยันการสมัครสมาชิก</button>
        </form>

        <div class="back-link">
            มีบัญชีอยู่แล้ว? <a href="login.php">กลับไปหน้าเข้าสู่ระบบ</a>
        </div>
    </div>
</body>
</html>
