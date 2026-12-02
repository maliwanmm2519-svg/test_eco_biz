<?php // TITLE: ประวัติการส่งและอนุมัติแต้ม ?>
<?php
// 1. อนุมัติรายการและบวกแต้ม (เฉพาะ admin)
if ($role === 'admin' && isset($_GET['approve_id'])) {
    $rec_id = (int)$_GET['approve_id'];
    $stmt = $pdo->prepare("SELECT * FROM records WHERE id = ? AND status = 'pending'");
    $stmt->execute([$rec_id]);
    $rec = $stmt->fetch();

    if ($rec) {
        $pdo->beginTransaction();
        try {
            $pdo->prepare("UPDATE records SET status = 'approved', approved_by = ? WHERE id = ?")->execute([$user_id, $rec_id]);
            $pdo->prepare("UPDATE users SET points = points + ? WHERE id = ?")->execute([$rec['biz_total'], $rec['user_id']]);
            $pdo->commit();
            echo "<script>alert('อนุมัติรายการและบวกแต้มเรียบร้อยแล้ว!'); location.href='index.php?page=records';</script>"; exit();
        } catch (Exception $e) {
            $pdo->rollBack();
        }
    }
}

// 2. ลบรายการที่รออนุมัติ (เฉพาะ admin)
if ($role === 'admin' && isset($_GET['del_id'])) {
    $pdo->prepare("DELETE FROM records WHERE id = ? AND status = 'pending'")->execute([(int)$_GET['del_id']]);
    echo "<script>location.href='index.php?page=records';</script>"; exit();
}

// 3. ดึงข้อมูลประวัติรายการ
$sql = "SELECT r.*, u.fullname AS sender_name, i.title AS item_title, i.unit, a.fullname AS approver_name 
        FROM records r
        JOIN users u ON r.user_id = u.id
        JOIN items i ON r.item_id = i.id
        LEFT JOIN users a ON r.approved_by = a.id";

if ($role === 'user') {
    $stmt = $pdo->prepare($sql . " WHERE r.user_id = ? ORDER BY r.status ASC, r.id DESC");
    $stmt->execute([$user_id]);
} else {
    $stmt = $pdo->query($sql . " ORDER BY r.status ASC, r.id DESC");
}
$records = $stmt->fetchAll();
?>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
        <div>
            <h3 style="color:#2e7d32;">ประวัติการส่งรายการและอนุมัติแต้ม</h3>
            <p style="font-size:13px; color:#666; margin-top:3px;">ติดตามสถานะการส่งรายการลดมลภาวะและมูลค่าแต้มสะสม</p>
        </div>
        <button onclick="window.print()" class="no-print" style="background:#455a64; color:#fff; border:none; padding:8px 15px; border-radius:4px; cursor:pointer; font-size:13px;">ปริ้นรายงาน A4</button>
    </div>

    <table style="width:100%; border-collapse:collapse; font-size:14px;">
        <thead>
            <tr style="background:#e8f5e9; color:#2e7d32; text-align:left;">
                <th style="padding:10px; border:1px solid #ddd;">วันที่ส่ง</th>
                <th style="padding:10px; border:1px solid #ddd;">ผู้ส่งรายการ</th>
                <th style="padding:10px; border:1px solid #ddd;">ประเภทขยะ/กิจกรรม</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">จำนวน</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">ลดมลพิษรวม</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">แต้มธุรกิจ</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:center;">สถานะ</th>
                <?php if ($role === 'admin'): ?>
                    <th class="no-print" style="padding:10px; border:1px solid #ddd; text-align:center; width:140px;">จัดการ</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (count($records) === 0): ?>
                <tr><td colspan="<?= ($role === 'admin') ? 8 : 7 ?>" style="padding:20px; text-align:center; color:#888; border:1px solid #ddd;">ยังไม่มีประวัติการส่งรายการ</td></tr>
            <?php else: ?>
                <?php foreach ($records as $r): ?>
                <tr>
                    <td style="padding:10px; border:1px solid #ddd; font-size:12px; color:#666;"><?= date('d/m/Y H:i', strtotime($r['date'])) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; font-weight:bold;"><?= htmlspecialchars($r['sender_name']) ?></td>
                    <td style="padding:10px; border:1px solid #ddd;"><?= htmlspecialchars($r['item_title']) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:right;"><?= number_format($r['amount'], 2) ?> <?= htmlspecialchars($r['unit']) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:right; color:#2e7d32;"><?= number_format($r['eco_total'], 2) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:right; font-weight:bold;"><?= number_format($r['biz_total'], 2) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:center;">
                        <?php if ($r['status'] === 'pending'): ?>
                            <span style="background:#fff3e0; color:#e65100; padding:3px 8px; border-radius:4px; font-size:12px; font-weight:bold;">รอตรวจสอบ</span>
                        <?php else: ?>
                            <span style="background:#e8f5e9; color:#2e7d32; padding:3px 8px; border-radius:4px; font-size:12px; font-weight:bold;">อนุมัติแล้ว</span>
                        <?php endif; ?>
                    </td>
                    <?php if ($role === 'admin'): ?>
                    <td class="no-print" style="padding:10px; border:1px solid #ddd; text-align:center;">
                        <?php if ($r['status'] === 'pending'): ?>
                            <a href="index.php?page=records&approve_id=<?= $r['id'] ?>" onclick="return confirm('ยืนยันอนุมัติและบวก <?= number_format($r['biz_total'], 2) ?> แต้ม?')" style="background:#2e7d32; color:#fff; padding:4px 8px; text-decoration:none; border-radius:4px; font-size:12px;">อนุมัติ</a>
                            <a href="index.php?page=records&del_id=<?= $r['id'] ?>" onclick="return confirm('ปฏิเสธและลบรายการนี้?')" style="background:#d32f2f; color:#fff; padding:4px 8px; text-decoration:none; border-radius:4px; font-size:12px;">ลบ</a>
                        <?php else: ?>
                            <span style="font-size:11px; color:#888;">โดย: <?= htmlspecialchars($r['approver_name'] ?: 'Admin') ?></span>
                        <?php endif; ?>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
