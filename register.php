<?php
session_start();
require_once 'config.php';

$err = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if ($username === '' || $email === '' || $fullname === '' || $password === '') {
        $err = "กรุณากรอกข้อมูลให้ครบทุกช่อง";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = "รูปแบบอีเมลไม่ถูกต้อง (เช่น user@example.com)";
    } elseif ($password !== $confirm) {
        $err = "รหัสผ่านและการยืนยันรหัสผ่านไม่ตรงกัน";
    } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $password)) {
        $err = "รหัสผ่านต้องมี 8 ตัวอักษรขึ้นไป และมีทั้งตัวอักษรอังกฤษกับตัวเลข";
    } else {
        $chk = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $chk->execute([$username, $email]);
        if ($chk->fetch()) {
            $err = "ชื่อผู้ใช้งาน (Username) หรืออีเมลนี้ถูกใช้ไปแล้ว";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, email, password, fullname, role, points, status) VALUES (?, ?, ?, ?, 'user', 0.00, 'pending')");
            $stmt->execute([$username, $email, $hash, $fullname]);
            echo "<script>alert('สมัครสมาชิกสำเร็จ! กรุณารอผู้ดูแลระบบอนุมัติสิทธิ์ก่อนเข้าใช้งาน'); location.href='login.php';</script>";
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>สมัครสมาชิก - ECO Value Platform</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Tahoma, sans-serif; }
        body { background: #f4f7f6; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .box { background: #fff; width: 420px; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); border-top: 4px solid #2e7d32; }
        h2 { color: #2e7d32; margin-bottom: 5px; text-align: center; }
        p.sub { font-size: 13px; color: #666; text-align: center; margin-bottom: 20px; }
        label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 5px; color: #333; }
        input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; margin-bottom: 14px; font-size: 14px; }
        button { width: 100%; background: #2e7d32; color: #fff; border: none; padding: 11px; border-radius: 4px; font-size: 15px; font-weight: bold; cursor: pointer; }
        .err { background: #ffebee; color: #c62828; padding: 10px; border-radius: 4px; font-size: 13px; margin-bottom: 15px; }
        .links { text-align: center; margin-top: 15px; font-size: 13px; }
        .links a { color: #2e7d32; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
<div class="box">
    <h2>สมัครสมาชิกใหม่</h2>
    <p class="sub">เข้าร่วมระบบจัดการขยะและสะสมแต้มแลกของรางวัล</p>
    <?php if ($err): ?><div class="err"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <form method="POST">
        <label></label>
        <input type="text" name="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>

        <label>อีเมล (Email)</label>
        <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="example@email.com" required>

        <label>ชื่อ-นามสกุลจริง (ใช้ยืนยันตัวตน)</label>
        <input type="text" name="fullname" value="<?= htmlspecialchars($_POST['fullname'] ?? '') ?>" required>

        <label>รหัสผ่าน (8 ตัวขึ้นไป มีตัวอังกฤษและตัวเลข)</label>
        <input type="password" name="password" required>

        <label>ยืนยันรหัสผ่านอีกครั้ง</label>
        <input type="password" name="confirm_password" required>

        <button type="submit">ลงทะเบียนสมาชิก</button>
    </form>
    <div class="links">
        มีบัญชีอยู่แล้ว? <a href="login.php">เข้าสู่ระบบ</a> | <a href="homepage.php">กลับหน้าแรก</a>
    </div>
</div>
</body>
</html>
