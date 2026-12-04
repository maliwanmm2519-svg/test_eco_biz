<?php // TITLE: ประวัติการขายและรับซื้อขยะ ?>
<?php
// 1. เชื่อม 3 ตาราง (records + users + items) เพื่อดึงชื่อลูกค้า, ชื่อประเภทขยะ (item_name) และชื่อพนักงานที่รับซื้อ
$sql = "SELECT r.*, u.fullname AS customer_name, i.item_name, s.fullname AS staff_name 
        FROM records r 
        JOIN users u ON r.user_id = u.id 
        JOIN items i ON r.item_id = i.id 
        LEFT JOIN users s ON r.approved_by = s.id";

// ถ้าล็อกอินเป็นสิทธิ์ลูกค้า (user) ให้ดึงเฉพาะประวัติของตัวเอง แต่ถ้าเป็น admin หรือ super_user ให้เห็นทั้งหมด
if ($role === 'user') {
    $stmt = $pdo->prepare($sql . " WHERE r.user_id = ? ORDER BY r.id DESC");
    $stmt->execute([$user_id]);
} else {
    $stmt = $pdo->query($sql . " ORDER BY r.id DESC");
}
$records = $stmt->fetchAll();

// 2. ระบบส่งออกไฟล์ Excel (.csv) สำหรับ Admin และ Super User (ทำงาน Offline 100%)
if ($role !== 'user' && isset($_GET['export']) && $_GET['export'] === 'csv') {
    if (ob_get_level()) ob_end_clean(); // ล้าง HTML ด้านบนออกให้หมด เพื่อให้ได้ไฟล์ Excel ล้วนๆ
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=eco_records_' . date('Ymd') . '.csv');

    $out = fopen('php://output', 'w'); // เปิดช่องทางเขียนไฟล์ CSV
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // ใส่รหัส BOM เพื่อให้ Excel อ่านภาษาไทยได้ไม่เพี้ยน

    // เขียนหัวตารางลงไฟล์ Excel
    fputcsv($out, ['วันเวลาที่ทำรายการ', 'ชื่อลูกค้า', 'ประเภทขยะ', 'น้ำหนัก (กก.)', 'แต้มที่ได้รับ', 'ต้นทุนซื้อ (บาท)', 'กำไรร้าน (บาท)', 'พนักงานผู้รับซื้อ']);

    // วนลูปเขียนข้อมูลทีละแถว
    foreach ($records as $r) {
        fputcsv($out, [
            $r['created_at'],
            $r['customer_name'],
            $r['item_name'],
            $r['weight_kg'],
            $r['total_points'],
            $r['total_buy'],
            $r['total_profit'],
            $r['staff_name'] ?? '-'
        ]);
    }
    fclose($out);
    exit();
}
?>
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
        <div>
            <h3 style="color:#2e7d32; margin-bottom:5px;">
                <?= ($role === 'user') ? 'ประวัติการนำขยะมาส่งของฉัน' : 'รายงานประวัติการรับซื้อขยะทั้งหมด' ?>
            </h3>
            <p style="font-size:13px; color:#666;">แสดงรายการรับซื้อและแต้มสะสมที่ได้รับทั้งหมด (หน่วย: กิโลกรัม)</p>
        </div>

        <!-- ปุ่ม Export Excel (แสดงเฉพาะ Admin และ Super User) -->
        <?php if ($role !== 'user'): ?>
            <a href="index.php?page=<?= $page ?>&export=csv" style="background:#1b5e20; color:#fff; text-decoration:none; padding:10px 16px; border-radius:4px; font-weight:bold; font-size:13px;">
                📥 ส่งออกไฟล์ Excel (.CSV)
            </a>
        <?php endif; ?>
    </div>

    <!-- ตารางแสดงประวัติ -->
    <table style="width:100%; border-collapse:collapse; font-size:14px;">
        <thead>
            <tr style="background:#e8f5e9; color:#2e7d32; text-align:left;">
                <th style="padding:10px; border:1px solid #ddd;">วันเวลาที่ทำรายการ</th>
                <?php if ($role !== 'user'): ?>
                    <th style="padding:10px; border:1px solid #ddd;">ชื่อลูกค้า</th>
                <?php endif; ?>
                <th style="padding:10px; border:1px solid #ddd;">ประเภทขยะ</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">น้ำหนัก (กก.)</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">แต้มที่ได้รับ</th>
                <?php if ($role !== 'user'): ?>
                    <th style="padding:10px; border:1px solid #ddd; text-align:right;">ต้นทุน (บ.)</th>
                    <th style="padding:10px; border:1px solid #ddd; text-align:right;">กำไรร้าน (บ.)</th>
                    <th style="padding:10px; border:1px solid #ddd;">พนักงานผู้รับซื้อ</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (count($records) === 0): ?>
                <tr><td colspan="<?= ($role !== 'user') ? 8 : 4 ?>" style="padding:20px; text-align:center; color:#888; border:1px solid #ddd;">ยังไม่มีประวัติการทำรายการ</td></tr>
            <?php else: ?>
                <?php foreach ($records as $r): ?>
                <tr>
                    <td style="padding:10px; border:1px solid #ddd; font-size:12px; color:#666;"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></td>
                    <?php if ($role !== 'user'): ?>
                        <td style="padding:10px; border:1px solid #ddd; font-weight:bold;"><?= htmlspecialchars($r['customer_name']) ?></td>
                    <?php endif; ?>
                    <td style="padding:10px; border:1px solid #ddd;"><?= htmlspecialchars($r['item_name']) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:right;"><?= number_format($r['weight_kg'], 2) ?> กก.</td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:right; font-weight:bold; color:#2e7d32;">+<?= number_format($r['total_points'], 2) ?></td>
                    <?php if ($role !== 'user'): ?>
                        <td style="padding:10px; border:1px solid #ddd; text-align:right;"><?= number_format($r['total_buy'], 2) ?></td>
                        <td style="padding:10px; border:1px solid #ddd; text-align:right; font-weight:bold; color:#1565c0;">+<?= number_format($r['total_profit'], 2) ?></td>
                        <td style="padding:10px; border:1px solid #ddd; font-size:12px; color:#555;"><?= htmlspecialchars($r['staff_name'] ?? '-') ?></td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
