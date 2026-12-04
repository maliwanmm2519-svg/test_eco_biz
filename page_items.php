<?php // TITLE: อัตราแต้มรับซื้อขยะ (กก.) ?>
<?php
// รับค่าคำค้นหาและตัวเรียงลำดับจาก URL
$search = trim($_GET['search'] ?? '');
$sort   = $_GET['sort'] ?? 'id_desc';

// กำหนดเงื่อนไขการเรียงลำดับ
$order_sql = "ORDER BY id DESC";
if ($sort === 'point_desc') $order_sql = "ORDER BY point_rate DESC";
if ($sort === 'point_asc')  $order_sql = "ORDER BY point_rate ASC";

// ดึงรายการขยะทั้งหมดตามคำค้นหา (ใช้คอลัมน์ item_name)
$stmt = $pdo->prepare("SELECT * FROM items WHERE item_name LIKE ? $order_sql");
$stmt->execute(["%$search%"]);
$items = $stmt->fetchAll();
?>

<div class="card">
    <h3 style="color:#2e7d32; margin-bottom:5px;">อัตราแต้มรับซื้อขยะรีไซเคิล (หน่วย: กิโลกรัม)</h3>
    <p style="font-size:13px; color:#666; margin-bottom:18px;">ตรวจสอบประเภทขยะที่ร้านรับซื้อและอัตราแต้มสะสมที่จะได้รับต่อกิโลกรัม</p>

    <!-- แถบค้นหาและเรียงลำดับ -->
    <form method="GET" style="display:flex; gap:10px; margin-bottom:18px;">
        <input type="hidden" name="page" value="<?= htmlspecialchars($page) ?>">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="ค้นหาชื่อประเภทขยะ..." style="flex:3; padding:8px 10px; border:1px solid #ccc; border-radius:4px;">
        <select name="sort" style="flex:1; padding:8px; border:1px solid #ccc; border-radius:4px;">
            <option value="id_desc" <?= ($sort === 'id_desc') ? 'selected' : '' ?>>เรียงตามล่าสุด</option>
            <option value="point_desc" <?= ($sort === 'point_desc') ? 'selected' : '' ?>>แต้ม/กก. สูงสุด</option>
            <option value="point_asc" <?= ($sort === 'point_asc') ? 'selected' : '' ?>>แต้ม/กก. ต่ำสุด</option>
        </select>
        <button type="submit" style="background:#2e7d32; color:#fff; border:none; padding:8px 18px; border-radius:4px; font-weight:bold; cursor:pointer;">🔍 ค้นหา</button>
    </form>

    <!-- ตารางแสดงเรตแต้มรับซื้อ -->
    <table style="width:100%; border-collapse:collapse; font-size:14px;">
        <thead>
            <tr style="background:#e8f5e9; color:#2e7d32; text-align:left;">
                <th style="padding:10px; border:1px solid #ddd;">ชื่อประเภทขยะ</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">แต้มที่ได้รับ / กก.</th>
                <?php if ($role !== 'user'): ?>
                    <th style="padding:10px; border:1px solid #ddd; text-align:right;">ต้นทุนซื้อ / กก.</th>
                    <th style="padding:10px; border:1px solid #ddd; text-align:right;">ราคาขายต่อ / กก.</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (count($items) === 0): ?>
                <tr><td colspan="<?= ($role !== 'user') ? 4 : 2 ?>" style="padding:20px; text-align:center; color:#888; border:1px solid #ddd;">ไม่พบรายการประเภทขยะ</td></tr>
            <?php else: ?>
                <?php foreach ($items as $it): ?>
                <tr>
                    <td style="padding:10px; border:1px solid #ddd; font-weight:bold;"><?= htmlspecialchars($it['item_name']) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:right; font-weight:bold; color:#2e7d32;"><?= number_format($it['point_rate'], 2) ?> แต้ม</td>
                    <?php if ($role !== 'user'): ?>
                        <td style="padding:10px; border:1px solid #ddd; text-align:right;"><?= number_format($it['buy_price'], 2) ?> บ.</td>
                        <td style="padding:10px; border:1px solid #ddd; text-align:right; color:#1565c0;"><?= number_format($it['sell_price'], 2) ?> บ.</td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
