<?php
session_start();
require_once 'config.php';

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    $new_pass = $_POST['new_password'] ?? '';

    if ($username === '' || $fullname === '' || $new_pass === '') {
        $error = "กรุณากรอกข้อมูลให้ครบทุกช่อง";
    } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $new_pass)) {
        $error = "รหัสผ่านใหม่ต้องมี 8 ตัวอักษรขึ้นไป และมีทั้งตัวอังกฤษกับตัวเลข";
    } else {
        // ตรวจสอบ username คู่กับ fullname ในฐานข้อมูล
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND fullname = ?");
        $stmt->execute([$username, $fullname]);
        $user = $stmt->fetch();

        if ($user) {
            $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $upd->execute([$hashed, $user['id']]);
            $success = "เปลี่ยนรหัสผ่านสำเร็จ! สามารถเข้าสู่ระบบด้วยรหัสผ่านใหม่ได้ทันที";
        } else {
            $error = "ไม่พบข้อมูลผู้ใช้งาน หรือชื่อ-นามสกุลไม่ตรงกับที่ลงทะเบียนไว้";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ลืมรหัสผ่าน - SONGTAN Eco-Value Platform</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Tahoma, sans-serif; }
        body { background: #f4f7f6; display: flex; justify-content: center; align-items: center; height: 100vh; }
        .box { background: #fff; width: 400px; padding: 30px; border-radius: 8px; border-top: 5px solid #2e7d32; box-shadow: 0 2px 10px rgba(0,0,0,0.08); }
        h2 { color: #2e7d32; text-align: center; margin-bottom: 5px; font-size: 20px; }
        p.sub { text-align: center; color: #666; font-size: 13px; margin-bottom: 20px; }
        .alert-err { background: #ffebee; color: #c62828; padding: 10px; border-radius: 4px; font-size: 13px; margin-bottom: 15px; }
        .alert-ok { background: #e8f5e9; color: #2e7d32; padding: 10px; border-radius: 4px; font-size: 13px; margin-bottom: 15px; }
        .form-group { margin-bottom: 14px; }
        label { display: block; font-size: 13px; margin-bottom: 5px; color: #333; font-weight: bold; }
        input { width: 100%; padding: 9px; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
        button { width: 100%; padding: 10px; background: #2e7d32; color: #fff; border: none; border-radius: 4px; font-size: 15px; font-weight: bold; cursor: pointer; }
        .back-link { text-align: center; margin-top: 15px; font-size: 13px; }
        .back-link a { color: #2e7d32; text-decoration: none; }
    </style>
</head>
<body>
    <div class="box">
        <h2>รีเซ็ตรหัสผ่าน (Offline)</h2>
        <p class="sub">ยืนยันตัวตนด้วยชื่อผู้ใช้และชื่อ-นามสกุลจริง</p>

        <?php if ($error): ?><div class="alert-err"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert-ok"><?= htmlspecialchars($success) ?></div><?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>ชื่อผู้ใช้งาน (Username)</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>ชื่อ-นามสกุลจริงที่ลงทะเบียนไว้</label>
                <input type="text" name="fullname" required>
            </div>
            <div class="form-group">
                <label>ตั้งรหัสผ่านใหม่ (8 ตัวขึ้นไป + อังกฤษและตัวเลข)</label>
                <input type="password" name="new_password" required>
            </div>
            <button type="submit">เปลี่ยนรหัสผ่าน</button>
        </form>

        <div class="back-link"><a href="login.php">กลับไปหน้าเข้าสู่ระบบ</a></div>
    </div>
</body>
</html>
