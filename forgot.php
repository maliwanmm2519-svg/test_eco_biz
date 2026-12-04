<?php
session_start();
require_once 'config.php';

$err = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    sleep(2);
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $fullname = trim($_POST['fullname'] ?? '');
    $new_pass = $_POST['new_password'] ?? '';

    if (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $new_pass)) {
        $err = "รหัสผ่านใหม่ต้องมี 8 ตัวอักษรขึ้นไป และมีทั้งตัวอักษรอังกฤษกับตัวเลข";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND email = ? AND fullname = ?");
        $stmt->execute([$username, $email, $fullname]);
        $user = $stmt->fetch();

        if ($user) {
            $hash = password_hash($new_pass, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $user['id']]);
            echo "<script>alert('ตั้งรหัสผ่านใหม่เรียบร้อยแล้ว กรุณาเข้าสู่ระบบ'); location.href='login.php';</script>";
            exit();
        } else {
            $err = "ข้อมูลยืนยันตัวตนไม่ตรงกับในระบบ";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ลืมรหัสผ่าน - ECO Value Platform</title>
    <style>
        * { 
            box-sizing: border-box; 
            margin: 0; 
            padding: 0; 
            font-family: Tahoma, sans-serif; 
        }
        body { 
            background: #f4f7f6; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            min-height: 100vh; 
        }
        .box { 
            background: #fff; 
            width: 400px; 
            padding: 30px; 
            border-radius: 8px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.08); 
            border-top: 4px solid #0084e3; 
        }
        h2 { 
            color: #0062a8;
            font-size: 35px; 
            margin-bottom: 5px; 
            text-align: center; 
        }
        p.sub { 
            font-size: 13px; 
            color: #666; 
            text-align: center; 
            margin-bottom: 20px; 
        }
        label { 
            display: block; 
            font-size: 13px; 
            font-weight: bold; 
            margin-bottom: 5px; 
            color: #333; 
        }
        input { 
            width: 100%; 
            padding: 10px; 
            border: 1px solid #ccc; 
            border-radius: 4px; 
            margin-bottom: 14px; 
            font-size: 14px; 
        }
        button { 
            width: 100%; 
            background: #008bef; 
            color: #fff; 
            border: none; 
            padding: 11px; 
            border-radius: 4px; 
            font-size: 15px; 
            font-weight: bold; 
            cursor: pointer; 
        }
        .err { 
            background: #ffebee; 
            color: #c62828; 
            padding: 10px; 
            border-radius: 4px; 
            font-size: 13px; 
            margin-bottom: 15px; 
        }
        .links { 
            text-align: center; 
            margin-top: 15px; 
            font-size: 13px; 
        }
        .links a { 
            color: #008eda; 
            text-decoration: none; 
            font-weight: bold; 
        }
    </style>
</head>
<body>
<div class="box">
    <h2>กู้คืนรหัสผ่าน</h2>
    <p class="sub">กรอกข้อมูลให้ตรงกับที่ลงทะเบียนไว้เพื่อตั้งรหัสผ่านใหม่</p>
    <?php if ($err): ?><div class="err"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <form method="POST">
        <label></label>
        <input type="text" name="username" placeholder="ชื่อผู้ใช้ (Username)" required>

        <label></label>
        <input type="email" name="email" placeholder="Email" required>

        <label></label>
        <input type="text" name="fullname" placeholder="ชื่อ-นามสกุล" required>

        <label></label>
        <input type="password" name="new_password" placeholder="รหัสผ่านใหม่ 8 ตัวขึ้นไป" required>

        <button type="submit">ตั้งรหัสผ่านใหม่</button>
    </form>
    <div class="links"><a href="login.php">← กลับหน้าเข้าสู่ระบบ</a></div>
</div>
</body>
</html>
