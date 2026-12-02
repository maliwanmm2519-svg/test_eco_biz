<?php // TITLE: จัดการสมาชิกในระบบ ?>

<?php
// ป้องกันคนอื่นที่ไม่ใช่ admin แอบเข้าหน้านี้
if ($role !== 'admin') { 
    echo "<div class='card'><h3 style='color:#d32f2f;'>ไม่มีสิทธิ์เข้าถึงหน้านี้</h3></div>"; 
    return; 
}

// 1. กดอนุมัติสมาชิกใหม่
if (isset($_GET['approve'])) {
    $stmt = $pdo->prepare("UPDATE users SET status = 'approved' WHERE id = ?");
    $stmt->execute([(int)$_GET['approve']]);
    echo "<script>location.href='index.php?page=users';</script>"; 
    exit();
}

// 2. กดลบ/ปฏิเสธสมาชิก (ห้ามลบตัวเอง)
if (isset($_GET['del']) && (int)$_GET['del'] !== $user_id) {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([(int)$_GET['del']]);
    echo "<script>location.href='index.php?page=users';</script>"; 
    exit();
}

// ดึงรายชื่อสมาชิกทั้งหมด (เอาคนรออนุมัติขึ้นบนสุด)
$users = $pdo->query("SELECT * FROM users ORDER BY status ASC, id DESC")->fetchAll();
?>

<div class="card">
    <h3 style="color:#2e7d32; margin-bottom:5px;">จัดการและอนุมัติสมาชิกในระบบ</h3>
    <p style="font-size:13px; color:#666; margin-bottom:15px;">ตรวจสอบรายชื่อผู้สมัครสมาชิกใหม่และกดอนุมัติสิทธิ์การเข้าใช้งาน</p>

    <table style="width:100%; border-collapse:collapse; font-size:14px;">
        <thead>
            <tr style="background:#e8f5e9; color:#2e7d32; text-align:left;">
                <th style="padding:10px; border:1px solid #ddd;">ชื่อผู้ใช้งาน (Username)</th>
                <th style="padding:10px; border:1px solid #ddd;">ชื่อ-นามสกุลจริง</th>
                <th style="padding:10px; border:1px solid #ddd;">ระดับสิทธิ์</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">แต้มสะสม</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:center;">สถานะ</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:center; width:140px;">จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td style="padding:10px; border:1px solid #ddd; font-weight:bold;"><?= htmlspecialchars($u['username']) ?></td>
                <td style="padding:10px; border:1px solid #ddd;"><?= htmlspecialchars($u['fullname']) ?></td>
                <td style="padding:10px; border:1px solid #ddd;"><?= strtoupper($u['role']) ?></td>
                <td style="padding:10px; border:1px solid #ddd; text-align:right;"><?= number_format($u['points'], 2) ?></td>
                <td style="padding:10px; border:1px solid #ddd; text-align:center;">
                    <?php if ($u['status'] === 'pending'): ?>
                        <span style="background:#ffebee; color:#c62828; padding:3px 8px; border-radius:4px; font-size:12px; font-weight:bold;">รออนุมัติ</span>
                    <?php else: ?>
                        <span style="background:#e8f5e9; color:#2e7d32; padding:3px 8px; border-radius:4px; font-size:12px; font-weight:bold;">อนุมัติแล้ว</span>
                    <?php endif; ?>
                </td>
                <td style="padding:10px; border:1px solid #ddd; text-align:center;">
                    <?php if ($u['status'] === 'pending'): ?>
                        <a href="index.php?page=users&approve=<?= $u['id'] ?>" style="background:#2e7d32; color:#fff; padding:4px 10px; text-decoration:none; border-radius:4px; font-size:12px;">อนุมัติ</a>
                    <?php endif; ?>
                    
                    <?php if ($u['id'] !== $user_id): ?>
                        <a href="index.php?page=users&del=<?= $u['id'] ?>" onclick="return confirm('ยืนยันลบผู้ใช้งานรายนี้?')" style="background:#d32f2f; color:#fff; padding:4px 10px; text-decoration:none; border-radius:4px; font-size:12px;">ลบ</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
