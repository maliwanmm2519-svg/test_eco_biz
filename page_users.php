<?php // TITLE: จัดการสมาชิกในระบบ ?>
<?php
// ตรวจสอบสิทธิ์: อนุญาตเฉพาะ admin เท่านั้น
if ($role !== 'admin') { 
    echo "<div class='card'><h3 style='color:#d32f2f;'>ไม่มีสิทธิ์เข้าถึงหน้านี้</h3></div>"; 
    return; 
}

// 1. กดอนุมัติสมาชิกใหม่ หรือ ปลดระงับสิทธิ์ (เปลี่ยนสถานะเป็น active)
if (isset($_GET['active_id'])) {
    $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([(int)$_GET['active_id']]);
    echo "<script>location.href='index.php?page=users';</script>"; exit();
}

// 2. กดระงับการใช้งานสมาชิกชั่วคราว (เปลี่ยนสถานะเป็น suspended และป้องกันการระงับตัวเอง)
if (isset($_GET['suspend_id']) && (int)$_GET['suspend_id'] !== $user_id) {
    $pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = ?")->execute([(int)$_GET['suspend_id']]);
    echo "<script>location.href='index.php?page=users';</script>"; exit();
}

// 3. กดปฏิเสธคำขอสมัครสมาชิกใหม่ หรือ ลบบัญชีผู้ใช้งานถาวร (ลบออกจากฐานข้อมูลทันที)
if (isset($_GET['del_id']) && (int)$_GET['del_id'] !== $user_id) {
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([(int)$_GET['del_id']]);
    echo "<script>location.href='index.php?page=users';</script>"; exit();
}

// 4. กดบันทึกการแก้ไขข้อมูลสมาชิก (Admin แก้ไขได้ทุกฟิลด์)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_edit_user'])) {
    $edit_uid      = (int)$_POST['edit_uid'];
    $edit_username = trim($_POST['username'] ?? '');
    $edit_fullname = trim($_POST['fullname'] ?? '');
    $edit_email    = trim($_POST['email'] ?? '');
    $edit_role     = $_POST['role'] ?? 'user';
    $edit_points   = (float)($_POST['points'] ?? 0);
    $new_password  = $_POST['new_password'] ?? '';

    // ตรวจสอบว่า username หรือ email ใหม่ไปซ้ำกับคนอื่นหรือไม่
    $chk = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
    $chk->execute([$edit_username, $edit_email, $edit_uid]);

    if ($chk->fetch()) {
        echo "<script>alert('ชื่อผู้ใช้งาน (Username) หรืออีเมลนี้ซ้ำกับสมาชิกคนอื่นในระบบ');</script>";
    } else {
        // อัปเดตข้อมูลพื้นฐานของสมาชิก
        $stmt_up = $pdo->prepare("UPDATE users SET username = ?, fullname = ?, email = ?, role = ?, points = ? WHERE id = ?");
        $stmt_up->execute([$edit_username, $edit_fullname, $edit_email, $edit_role, $edit_points, $edit_uid]);

        // หากแอดมินกรอกช่องรหัสผ่านใหม่ ให้เข้ารหัสและอัปเดตรหัสผ่านด้วย
        if ($new_password !== '') {
            $hash = password_hash($new_password, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $edit_uid]);
        }

        echo "<script>alert('บันทึกการแก้ไขข้อมูลสมาชิกเรียบร้อยแล้ว'); location.href='index.php?page=users';</script>";
        exit();
    }
}

// ดึงข้อมูลสมาชิกคนที่จะแก้ไขมาใส่ฟอร์ม (เมื่อแอดมินกดปุ่ม "แก้ไข")
$edit_user = null;
if (isset($_GET['edit_id'])) {
    $stmt_eu = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt_eu->execute([(int)$_GET['edit_id']]);
    $edit_user = $stmt_eu->fetch();
}

// 5. ดึงรายชื่อสมาชิกใหม่ที่รออนุมัติ (ตารางบน)
$pending_list = $pdo->query("SELECT * FROM users WHERE status = 'pending' ORDER BY id ASC")->fetchAll();

// 6. รับค่าคำค้นหาและตัวกรองสำหรับตารางรายชื่อสมาชิกในระบบ (ตารางล่าง)
$search        = trim($_GET['search'] ?? '');
$filter_role   = $_GET['filter_role'] ?? 'all';
$filter_status = $_GET['filter_status'] ?? 'all';

$where_clauses = ["status != 'pending'"];
$params = [];

if ($search !== '') {
    $where_clauses[] = "(username LIKE ? OR fullname LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($filter_role !== 'all') {
    $where_clauses[] = "role = ?";
    $params[] = $filter_role;
}
if ($filter_status !== 'all') {
    $where_clauses[] = "status = ?";
    $params[] = $filter_status;
}

$sql_members = "SELECT * FROM users WHERE " . implode(" AND ", $where_clauses) . " ORDER BY role ASC, id DESC";
$stmt_m = $pdo->prepare($sql_members);
$stmt_m->execute($params);
$member_list = $stmt_m->fetchAll();
?>
<!-- ตารางที่ 1: รายชื่อสมาชิกใหม่ที่รออนุมัติ -->
<div class="card" style="border-top: 4px solid #ef6c00;">
    <h3 style="color:#ef6c00; margin-bottom:5px;">⏳ สมาชิกใหม่ที่รออนุมัติ (<?= count($pending_list) ?> รายการ)</h3>
    <p style="font-size:13px; color:#666; margin-bottom:15px;">กดอนุมัติเพื่อให้เข้าใช้งาน หรือกดปฏิเสธเพื่อลบคำขอออกจากระบบทันที</p>

    <table style="width:100%; border-collapse:collapse; font-size:14px;">
        <thead>
            <tr style="background:#fff3e0; color:#e65100; text-align:left;">
                <th style="padding:10px; border:1px solid #ddd;">ชื่อผู้ใช้งาน</th>
                <th style="padding:10px; border:1px solid #ddd;">อีเมล</th>
                <th style="padding:10px; border:1px solid #ddd;">ชื่อ-นามสกุลจริง</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:center;">วันที่สมัคร</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:center; width:150px;">จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($pending_list) === 0): ?>
                <tr><td colspan="5" style="padding:20px; text-align:center; color:#888; border:1px solid #ddd;">ไม่มีสมาชิกใหม่ที่รออนุมัติ</td></tr>
            <?php else: ?>
                <?php foreach ($pending_list as $u): ?>
                <tr>
                    <td style="padding:10px; border:1px solid #ddd; font-weight:bold;"><?= htmlspecialchars($u['username']) ?></td>
                    <td style="padding:10px; border:1px solid #ddd;"><?= htmlspecialchars($u['email']) ?></td>
                    <td style="padding:10px; border:1px solid #ddd;"><?= htmlspecialchars($u['fullname']) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:center; font-size:12px; color:#666;"><?= date('d/m/Y H:i', strtotime($u['created_at'])) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:center;">
                        <a href="index.php?page=users&active_id=<?= $u['id'] ?>" style="background:#2e7d32; color:#fff; padding:5px 10px; text-decoration:none; border-radius:4px; font-size:12px; font-weight:bold;">อนุมัติ</a>
                        <a href="index.php?page=users&del_id=<?= $u['id'] ?>" onclick="return confirm('ปฏิเสธและลบข้อมูลผู้สมัครนี้ทิ้งทันที?')" style="background:#d32f2f; color:#fff; padding:5px 10px; text-decoration:none; border-radius:4px; font-size:12px;">ปฏิเสธ</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- กล่องฟอร์มแก้ไขข้อมูลสมาชิก (จะเด้งขึ้นมาเมื่อแอดมินกดปุ่ม "แก้ไข") -->
<?php if ($edit_user): ?>
<div class="card" style="border-top: 4px solid #0288d1; background:#f4faff;">
    <h3 style="color:#0288d1; margin-bottom:5px;">✏️ แก้ไขข้อมูลสมาชิก: <?= htmlspecialchars($edit_user['fullname']) ?></h3>
    <p style="font-size:13px; color:#666; margin-bottom:15px;">แก้ไขข้อมูลส่วนตัว ระดับสิทธิ์ แต้มสะสม หรือตั้งรหัสผ่านใหม่ให้สมาชิก</p>

    <form method="POST">
        <input type="hidden" name="edit_uid" value="<?= $edit_user['id'] ?>">

        <div style="display:flex; gap:12px; margin-bottom:12px; flex-wrap:wrap;">
            <div style="flex:1;">
                <label style="font-size:12px; font-weight:bold;">ชื่อผู้ใช้งาน (Username)*</label>
                <input type="text" name="username" value="<?= htmlspecialchars($edit_user['username']) ?>" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
            </div>
            <div style="flex:1.5;">
                <label style="font-size:12px; font-weight:bold;">ชื่อ-นามสกุลจริง*</label>
                <input type="text" name="fullname" value="<?= htmlspecialchars($edit_user['fullname']) ?>" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
            </div>
            <div style="flex:1.5;">
                <label style="font-size:12px; font-weight:bold;">อีเมล (Email)*</label>
                <input type="email" name="email" value="<?= htmlspecialchars($edit_user['email']) ?>" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
            </div>
        </div>

        <div style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap;">
            <div style="flex:1;">
                <label style="font-size:12px; font-weight:bold;">ระดับสิทธิ์ (Role)</label>
                <select name="role" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
                    <option value="user" <?= ($edit_user['role'] === 'user') ? 'selected' : '' ?>>ลูกค้า (USER)</option>
                    <option value="admin" <?= ($edit_user['role'] === 'admin') ? 'selected' : '' ?>>แอดมิน (ADMIN)</option>
                    <option value="super_user" <?= ($edit_user['role'] === 'super_user') ? 'selected' : '' ?>>เจ้าของร้าน (SUPER_USER)</option>
                </select>
            </div>
            <div style="flex:1;">
                <label style="font-size:12px; font-weight:bold; color:#2e7d32;">แต้มสะสมคงเหลือ</label>
                <input type="number" step="0.01" name="points" value="<?= $edit_user['points'] ?>" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
            </div>
            <div style="flex:1.5;">
                <label style="font-size:12px; font-weight:bold; color:#ef6c00;">ตั้งรหัสผ่านใหม่ (ปล่อยว่างถ้าไม่เปลี่ยน)</label>
                <input type="text" name="new_password" placeholder="กรอกรหัสผ่านใหม่หากต้องการรีเซ็ต..." style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
            </div>
            <div>
                <button type="submit" name="save_edit_user" style="background:#0288d1; color:#fff; border:none; padding:9px 18px; border-radius:4px; font-weight:bold; cursor:pointer;">✔ บันทึกการแก้ไข</button>
                <a href="index.php?page=users" style="background:#757575; color:#fff; text-decoration:none; padding:9px 14px; border-radius:4px; font-size:13px; display:inline-block;">ยกเลิก</a>
            </div>
        </div>
    </form>
</div>
<?php endif; ?>
<!-- ตารางที่ 2: รายชื่อสมาชิกทั้งหมดในระบบ + ช่องค้นหาและตัวกรอง -->
<div class="card" style="border-top: 4px solid #2e7d32;">
    <h3 style="color:#2e7d32; margin-bottom:5px;">✔ รายชื่อสมาชิกในระบบ (<?= count($member_list) ?> คน)</h3>
    <p style="font-size:13px; color:#666; margin-bottom:15px;">ค้นหา กรองตามสิทธิ์/สถานะ แก้ไขข้อมูล และจัดการบัญชีผู้ใช้งาน</p>

    <!-- แถบค้นหาและตัวกรอง (Search & Filter) -->
    <form method="GET" style="display:flex; gap:10px; margin-bottom:18px; background:#f9fbf9; padding:12px; border:1px solid #ddd; border-radius:6px; flex-wrap:wrap;">
        <input type="hidden" name="page" value="users">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="ค้นหาชื่อผู้ใช้งาน, ชื่อ-นามสกุล, อีเมล..." style="flex:2.5; padding:8px 10px; border:1px solid #ccc; border-radius:4px; font-size:13px;">
        
        <select name="filter_role" style="flex:1; padding:8px; border:1px solid #ccc; border-radius:4px; font-size:13px;">
            <option value="all" <?= ($filter_role === 'all') ? 'selected' : '' ?>>ทุกสิทธิ์ (All Roles)</option>
            <option value="user" <?= ($filter_role === 'user') ? 'selected' : '' ?>>ลูกค้า (USER)</option>
            <option value="admin" <?= ($filter_role === 'admin') ? 'selected' : '' ?>>แอดมิน (ADMIN)</option>
            <option value="super_user" <?= ($filter_role === 'super_user') ? 'selected' : '' ?>>เจ้าของร้าน (SUPER_USER)</option>
        </select>

        <select name="filter_status" style="flex:1; padding:8px; border:1px solid #ccc; border-radius:4px; font-size:13px;">
            <option value="all" <?= ($filter_status === 'all') ? 'selected' : '' ?>>ทุกสถานะ (All Status)</option>
            <option value="active" <?= ($filter_status === 'active') ? 'selected' : '' ?>>ใช้งานปกติ (Active)</option>
            <option value="suspended" <?= ($filter_status === 'suspended') ? 'selected' : '' ?>>ถูกระงับสิทธิ์ (Suspended)</option>
        </select>

        <button type="submit" style="background:#2e7d32; color:#fff; border:none; padding:8px 18px; border-radius:4px; font-weight:bold; cursor:pointer; font-size:13px;">🔍 ค้นหา</button>
        
        <?php if ($search !== '' || $filter_role !== 'all' || $filter_status !== 'all'): ?>
            <a href="index.php?page=users" style="background:#757575; color:#fff; text-decoration:none; padding:8px 12px; border-radius:4px; font-size:13px; display:inline-flex; align-items:center;">ล้างค่า</a>
        <?php endif; ?>
    </form>

    <!-- ตารางแสดงผลสมาชิก -->
    <table style="width:100%; border-collapse:collapse; font-size:14px;">
        <thead>
            <tr style="background:#e8f5e9; color:#2e7d32; text-align:left;">
                <th style="padding:10px; border:1px solid #ddd;">ชื่อผู้ใช้งาน</th>
                <th style="padding:10px; border:1px solid #ddd;">ชื่อ-นามสกุลจริง</th>
                <th style="padding:10px; border:1px solid #ddd;">อีเมล</th>
                <th style="padding:10px; border:1px solid #ddd;">สิทธิ์</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">แต้มสะสม</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:center;">สถานะ</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:center; width:210px;">จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($member_list) === 0): ?>
                <tr><td colspan="7" style="padding:20px; text-align:center; color:#888; border:1px solid #ddd;">ไม่พบรายชื่อสมาชิกที่ตรงกับเงื่อนไขการค้นหา</td></tr>
            <?php else: ?>
                <?php foreach ($member_list as $u): ?>
                <tr>
                    <td style="padding:10px; border:1px solid #ddd; font-weight:bold;"><?= htmlspecialchars($u['username']) ?></td>
                    <td style="padding:10px; border:1px solid #ddd;"><?= htmlspecialchars($u['fullname']) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; font-size:13px; color:#555;"><?= htmlspecialchars($u['email']) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; font-weight:bold; font-size:12px;"><?= strtoupper($u['role']) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:right; color:#2e7d32; font-weight:bold;"><?= number_format($u['points'], 2) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:center;">
                        <?php if ($u['status'] === 'active'): ?>
                            <span style="background:#e8f5e9; color:#2e7d32; padding:3px 8px; border-radius:4px; font-size:12px; font-weight:bold;">ปกติ</span>
                        <?php else: ?>
                            <span style="background:#ffebee; color:#c62828; padding:3px 8px; border-radius:4px; font-size:12px; font-weight:bold;">ถูกระงับ</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:center;">
                        <a href="index.php?page=users&edit_id=<?= $u['id'] ?>" style="background:#0288d1; color:#fff; padding:4px 8px; text-decoration:none; border-radius:4px; font-size:12px;">แก้ไข</a>
                        <?php if ($u['id'] !== $user_id): ?>
                            <?php if ($u['status'] === 'active'): ?>
                                <a href="index.php?page=users&suspend_id=<?= $u['id'] ?>" onclick="return confirm('ระงับสิทธิ์การใช้งานบัญชีนี้?')" style="background:#ef6c00; color:#fff; padding:4px 8px; text-decoration:none; border-radius:4px; font-size:12px;">ระงับสิทธิ์</a>
                            <?php else: ?>
                                <a href="index.php?page=users&active_id=<?= $u['id'] ?>" style="background:#2e7d32; color:#fff; padding:4px 8px; text-decoration:none; border-radius:4px; font-size:12px;">ปลดระงับ</a>
                            <?php endif; ?>
                            <a href="index.php?page=users&del_id=<?= $u['id'] ?>" onclick="return confirm('ยืนยันลบบัญชีนี้ถาวร?')" style="background:#d32f2f; color:#fff; padding:4px 8px; text-decoration:none; border-radius:4px; font-size:12px;">ลบ</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
