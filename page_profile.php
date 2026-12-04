<?php // TITLE: ข้อมูลส่วนตัว (Profile) ?>
<?php
$msg_ok = "";
$msg_err = "";

// 1. ระบบแก้ไขชื่อผู้ใช้งาน (Username) พร้อมเช็กชื่อซ้ำในฐานข้อมูล
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_username = trim($_POST['username'] ?? '');

    if ($new_username === '') {
        $msg_err = "กรุณากรอกชื่อผู้ใช้งาน (Username)";
    } else {
        // ตรวจสอบว่า username ใหม่ไปซ้ำกับคนอื่นในระบบหรือไม่
        $chk = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $chk->execute([$new_username, $user_id]);

        if ($chk->fetch()) {
            $msg_err = "ชื่อผู้ใช้งานนี้ถูกใช้ไปแล้ว กรุณาเลือกชื่ออื่น";
        } else {
            $pdo->prepare("UPDATE users SET username = ? WHERE id = ?")->execute([$new_username, $user_id]);
            $_SESSION['username'] = $new_username;
            $msg_ok = "เปลี่ยนชื่อผู้ใช้งาน (Username) เรียบร้อยแล้ว!";
        }
    }
}

// 2. ระบบเปลี่ยนรหัสผ่านใหม่
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $old_pass = $_POST['old_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $db_pass = $stmt->fetchColumn();

    if (!password_verify($old_pass, $db_pass)) {
        $msg_err = "รหัสผ่านเดิมไม่ถูกต้อง";
    } elseif ($new_pass !== $confirm) {
        $msg_err = "รหัสผ่านใหม่และยืนยันรหัสผ่านไม่ตรงกัน";
    } elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', $new_pass)) {
        $msg_err = "รหัสผ่านใหม่ต้องมี 8 ตัวอักษรขึ้นไป และมีทั้งตัวอักษรอังกฤษกับตัวเลข";
    } else {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hashed, $user_id]);
        $msg_ok = "เปลี่ยนรหัสผ่านใหม่สำเร็จแล้ว!";
    }
}

// ดึงข้อมูลผู้ใช้ล่าสุดมาแสดง
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$me = $stmt->fetch();
?>
<div class="card">
    <h3 style="color:#2e7d32; margin-bottom:5px;">จัดการข้อมูลส่วนตัวและความปลอดภัย</h3>
    <p style="font-size:13px; color:#666; margin-bottom:20px;">ตรวจสอบข้อมูลบัญชี แก้ไขชื่อผู้ใช้งาน และเปลี่ยนรหัสผ่านเข้าใช้งาน</p>

    <?php if ($msg_ok): ?><div style="background:#e8f5e9; color:#2e7d32; padding:10px 15px; border-radius:4px; margin-bottom:15px; font-weight:bold;">✔ <?= htmlspecialchars($msg_ok) ?></div><?php endif; ?>
    <?php if ($msg_err): ?><div style="background:#ffebee; color:#c62828; padding:10px 15px; border-radius:4px; margin-bottom:15px; font-weight:bold;">✘ <?= htmlspecialchars($msg_err) ?></div><?php endif; ?>

    <div style="display:flex; gap:25px;">
        <!-- ฝั่งซ้าย: ข้อมูลบัญชีและแก้ไข Username -->
        <div style="flex:1; background:#f9fbf9; padding:20px; border:1px solid #ddd; border-radius:6px;">
            <h4 style="color:#2e7d32; margin-bottom:15px; border-bottom:1px solid #ddd; padding-bottom:8px;">ข้อมูลบัญชีผู้ใช้งาน</h4>
            <form method="POST">
                <div style="margin-bottom:12px;">
                    <label style="display:block; font-size:13px; font-weight:bold; margin-bottom:4px; color:#555;">ชื่อ-นามสกุลจริง (แก้ไขไม่ได้)</label>
                    <input type="text" value="<?= htmlspecialchars($me['fullname']) ?>" disabled style="width:100%; padding:9px; border:1px solid #ddd; border-radius:4px; background:#eee; color:#666;">
                </div>
                <div style="margin-bottom:12px;">
                    <label style="display:block; font-size:13px; font-weight:bold; margin-bottom:4px; color:#555;">อีเมลและระดับสิทธิ์</label>
                    <input type="text" value="<?= htmlspecialchars($me['email']) ?> (<?= strtoupper($me['role']) ?>)" disabled style="width:100%; padding:9px; border:1px solid #ddd; border-radius:4px; background:#eee; color:#666;">
                </div>
                <div style="margin-bottom:15px;">
                    <label style="display:block; font-size:13px; font-weight:bold; margin-bottom:4px;">ชื่อผู้ใช้งาน (Username - แก้ไขได้)</label>
                    <input type="text" name="username" value="<?= htmlspecialchars($me['username']) ?>" required style="width:100%; padding:9px; border:1px solid #ccc; border-radius:4px;">
                </div>
                <button type="submit" name="update_profile" style="background:#2e7d32; color:#fff; border:none; padding:10px 18px; border-radius:4px; font-weight:bold; cursor:pointer;">บันทึกชื่อผู้ใช้งาน</button>
            </form>
        </div>

        <!-- ฝั่งขวา: เปลี่ยนรหัสผ่าน -->
        <div style="flex:1; background:#f9fbf9; padding:20px; border:1px solid #ddd; border-radius:6px;">
            <h4 style="color:#2e7d32; margin-bottom:15px; border-bottom:1px solid #ddd; padding-bottom:8px;">เปลี่ยนรหัสผ่านใหม่</h4>
            <form method="POST">
                <div style="margin-bottom:12px;">
                    <label style="display:block; font-size:13px; font-weight:bold; margin-bottom:4px;">รหัสผ่านเดิม</label>
                    <input type="password" name="old_password" required style="width:100%; padding:9px; border:1px solid #ccc; border-radius:4px;">
                </div>
                <div style="margin-bottom:12px;">
                    <label style="display:block; font-size:13px; font-weight:bold; margin-bottom:4px;">รหัสผ่านใหม่</label>
                    <input type="password" name="new_password" required style="width:100%; padding:9px; border:1px solid #ccc; border-radius:4px;">
                </div>
                <div style="margin-bottom:15px;">
                    <label style="display:block; font-size:13px; font-weight:bold; margin-bottom:4px;">ยืนยันรหัสผ่านใหม่อีกครั้ง</label>
                    <input type="password" name="confirm_password" required style="width:100%; padding:9px; border:1px solid #ccc; border-radius:4px;">
                </div>
                <button type="submit" name="change_password" style="background:#0288d1; color:#fff; border:none; padding:10px 18px; border-radius:4px; font-weight:bold; cursor:pointer;">อัปเดตรหัสผ่าน</button>
            </form>
        </div>
    </div>
</div>
