<?php
session_start();
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$err = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] === 'pending') {
            $err = "บัญชีของคุณอยู่ระหว่างรอผู้ดูแลระบบอนุมัติ";
        } elseif ($user['status'] === 'suspended') {
            $err = "บัญชีของคุณถูกระงับการใช้งานชั่วคราว กรุณาติดต่อผู้ดูแลระบบ";
        } else {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['role']     = $user['role'];
            header("Location: index.php");
            exit();
        }
    } else {
        $err = "ชื่อผู้ใช้งานหรือรหัสผ่านไม่ถูกต้อง";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<link rel="stylesheet" href="css/bootstrap.min.css.map">
	<title>Login</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Tahoma, sans-serif;
        }
        body{
            background-image: url('image/002.png');
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 90vh;
            color: rgb(2, 59, 35);
        }
        .box{
            background: #fff;
            color: #035438;
            width: 380px;
            padding: 30px;
            border-radius: 12px; 
            box-shadow: 0 2px 10px rgba(64, 231, 186, 0.69);
            border-top: 4px rgb(7, 117, 84);
        }
        h2{
            font-size: 24px;
            text-align: center;
            margin-bottom: 5px;
        }
        p.sub{
            font-size: 35px;
            margin-bottom: 20px;
            color: #4b4b4b;
            text-align: center;
        }
        label { 
			display: block; 
			font-size: 13px; 
			font-weight: bold; 
			margin-bottom: 5px; 
			color: #333; }
        input { 
			width: 100%; 
			padding: 10px; 
			border: 1px solid #ccc; 
			border-radius: 4px; 
			margin-bottom: 15px; 
			font-size: 14px; }
        button { width: 100%; background: #2e7d32; color: #fff; border: none; padding: 11px; border-radius: 4px; font-size: 15px; font-weight: bold; cursor: pointer; }
        .err { background: #ffebee; color: #c62828; padding: 10px; border-radius: 4px; font-size: 13px; margin-bottom: 15px; }
        .links { text-align: center; margin-top: 15px; font-size: 13px; line-height: 1.8; }
        .links a { color: #2e7d32; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
	<div class="box">
		<p class="sub">Eco Value Platform</p>
		<?php if($err): ?><div class="err"><? = htmlspecialchars($err)?></div><?php endif; ?>
			<form method="POST">
				<label></label>
				<input type="text" name="username" placeholder="Username" required>

				<label></label>
				<input type="text" name="username" placeholder="Username" required>
				
				<button type="submit">เข้าสู่ระบบ</button>
		</form>
		<div class="links">
			<a href="register.php">สมัครสมาชิกใหม่</a> | <a href="forgot.php">ลืมรหัสผ่าน?</a><br>
		<a href="homepage.php" style="color: #026c4b; font-weight: normal;">← กลับหน้าหลัก</a>
	</div>
</div>
</body>
</html>