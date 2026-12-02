<?php // TITLE: รายการขยะและส่งของ ?>
<?php
// 1. เพิ่มประเภทขยะ/มลภาวะ (เฉพาะ admin)
if ($role === 'admin' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    $title    = trim($_POST['title']);
    $detail   = trim($_POST['detail']);
    $unit     = trim($_POST['unit']);
    $eco_rate = (float)$_POST['eco_rate'];
    $biz_rate = (float)$_POST['biz_rate'];

    if ($title !== '' && $unit !== '') {
        $stmt = $pdo->prepare("INSERT INTO items (title, detail, unit, eco_rate, biz_rate, created_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $detail, $unit, $eco_rate, $biz_rate, $user_id]);
        echo "<script>location.href='index.php?page=items';</script>"; exit();
    }
}

// 2. ลบประเภทขยะ (เฉพาะ admin)
if ($role === 'admin' && isset($_GET['del'])) {
    $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
    $stmt->execute([(int)$_GET['del']]);
    echo "<script>location.href='index.php?page=items';</script>"; exit();
}

// 3. ส่งรายการของสมาชิก (เฉพาะ user)
if ($role === 'user' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_record'])) {
    $item_id = (int)$_POST['item_id'];
    $amount  = (float)$_POST['amount'];

    if ($amount > 0) {
        $stmt = $pdo->prepare("SELECT eco_rate, biz_rate FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch();

        if ($item) {
            $eco_total = $amount * $item['eco_rate'];
            $biz_total = $amount * $item['biz_rate'];
            $ins = $pdo->prepare("INSERT INTO records (user_id, item_id, amount, eco_total, biz_total, status) VALUES (?, ?, ?, ?, ?, 'pending')");
            $ins->execute([$user_id, $item_id, $amount, $eco_total, $biz_total]);
            echo "<script>alert('ส่งรายการสำเร็จ! รอผู้ดูแลระบบตรวจสอบ'); location.href='index.php?page=items';</script>"; exit();
        }
    }
}

// 4. ระบบค้นหา (search) และเรียงลำดับ (sort)
$search = trim($_GET['search'] ?? '');
$sort   = $_GET['sort'] ?? 'id_desc';

$order_sql = "ORDER BY id DESC";
if ($sort === 'biz_desc') $order_sql = "ORDER BY biz_rate DESC";
if ($sort === 'eco_desc') $order_sql = "ORDER BY eco_rate DESC";

$stmt = $pdo->prepare("SELECT * FROM items WHERE title LIKE ? OR detail LIKE ? $order_sql");
$stmt->execute(["%$search%", "%$search%"]);
$items = $stmt->fetchAll();
?>

<div class="card">
    <h3 style="color:#2e7d32; margin-bottom:15px;">รายการสิ่งแวดล้อมและมูลค่าธุรกิจ</h3>

    <?php if ($role === 'admin'): ?>
    <form method="POST" style="background:#f9fbf9; padding:15px; border:1px solid #ddd; border-radius:6px; margin-bottom:20px;">
        <div style="font-weight:bold; color:#2e7d32; margin-bottom:10px; font-size:14px;">+ เพิ่มประเภทขยะ / กิจกรรมลดมลภาวะใหม่</div>
        <div style="display:flex; gap:10px; margin-bottom:10px;">
            <input type="text" name="title" placeholder="ชื่อรายการ (เช่น ขวดพลาสติกใส)" required style="flex:2; padding:8px; border:1px solid #ccc; border-radius:4px;">
            <input type="text" name="unit" placeholder="หน่วยนับ (เช่น กิโลกรัม)" required style="flex:1; padding:8px; border:1px solid #ccc; border-radius:4px;">
            <input type="number" step="0.01" name="eco_rate" placeholder="ลดมลพิษ/หน่วย" required style="flex:1; padding:8px; border:1px solid #ccc; border-radius:4px;">
            <input type="number" step="0.01" name="biz_rate" placeholder="แต้มธุรกิจ/หน่วย" required style="flex:1; padding:8px; border:1px solid #ccc; border-radius:4px;">
        </div>
        <div style="display:flex; gap:10px;">
            <input type="text" name="detail" placeholder="รายละเอียด / วิธีการคัดแยกเบื้องต้น" style="flex:4; padding:8px; border:1px solid #ccc; border-radius:4px;">
            <button type="submit" name="add_item" style="flex:1; background:#2e7d32; color:#fff; border:none; padding:8px; border-radius:4px; font-weight:bold; cursor:pointer;">บันทึกข้อมูล</button>
        </div>
    </form>
    <?php endif; ?>

    <form method="GET" style="display:flex; gap:10px; margin-bottom:15px;">
        <input type="hidden" name="page" value="items">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="ค้นหาชื่อรายการหรือรายละเอียด..." style="flex:3; padding:8px; border:1px solid #ccc; border-radius:4px;">
        <select name="sort" style="flex:1; padding:8px; border:1px solid #ccc; border-radius:4px;">
            <option value="id_desc" <?= ($sort === 'id_desc') ? 'selected' : '' ?>>เรียงตามล่าสุด</option>
            <option value="biz_desc" <?= ($sort === 'biz_desc') ? 'selected' : '' ?>>แต้มธุรกิจสูงสุด</option>
            <option value="eco_desc" <?= ($sort === 'eco_desc') ? 'selected' : '' ?>>ลดมลพิษสูงสุด</option>
        </select>
        <button type="submit" style="background:#388e3c; color:#fff; border:none; padding:8px 16px; border-radius:4px; cursor:pointer;">ค้นหา</button>
    </form>

    <table style="width:100%; border-collapse:collapse; font-size:14px;">
        <thead>
            <tr style="background:#e8f5e9; color:#2e7d32; text-align:left;">
                <th style="padding:10px; border:1px solid #ddd;">ชื่อรายการ</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:center;">หน่วยนับ</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">ลดมลพิษ/หน่วย</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">มูลค่าแต้ม/หน่วย</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:center; width:160px;">การดำเนินการ</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($items) === 0): ?>
                <tr><td colspan="5" style="padding:20px; text-align:center; color:#888; border:1px solid #ddd;">ไม่พบข้อมูลรายการ</td></tr>
            <?php else: ?>
                <?php foreach ($items as $it): ?>
                <tr>
                    <td style="padding:10px; border:1px solid #ddd; font-weight:bold;"><?= htmlspecialchars($it['title']) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:center;"><?= htmlspecialchars($it['unit']) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:right; color:#2e7d32;"><?= number_format($it['eco_rate'], 2) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:right; font-weight:bold;"><?= number_format($it['biz_rate'], 2) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:center;">
                        <button type="button" onclick="document.getElementById('detail_<?= $it['id'] ?>').classList.toggle('d-none')" style="background:#0288d1; color:#fff; border:none; padding:5px 10px; border-radius:4px; cursor:pointer; font-size:12px;">
                            <?= ($role === 'user') ? 'รายละเอียด / ส่ง' : 'ดูรายละเอียด' ?>
                        </button>
                        <?php if ($role === 'admin'): ?>
                            <a href="index.php?page=items&del=<?= $it['id'] ?>" onclick="return confirm('ยืนยันลบรายการนี้?')" style="background:#d32f2f; color:#fff; padding:5px 8px; text-decoration:none; border-radius:4px; font-size:12px;">ลบ</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <tr id="detail_<?= $it['id'] ?>" class="d-none" style="background:#f9fbf9;">
                    <td colspan="5" style="padding:15px; border:1px solid #ddd;">
                        <div style="margin-bottom:10px;"><strong>รายละเอียด:</strong> <?= htmlspecialchars($it['detail'] ?: 'ไม่มีรายละเอียดเพิ่มเติม') ?></div>
                        <?php if ($role === 'user'): ?>
                        <form method="POST" style="display:flex; gap:10px; align-items:center; max-width:450px;">
                            <input type="hidden" name="item_id" value="<?= $it['id'] ?>">
                            <input type="number" step="0.01" min="0.1" name="amount" placeholder="ระบุจำนวน (<?= htmlspecialchars($it['unit']) ?>)" required style="flex:2; padding:7px; border:1px solid #ccc; border-radius:4px;">
                            <button type="submit" name="send_record" style="flex:1; background:#2e7d32; color:#fff; border:none; padding:8px; border-radius:4px; font-weight:bold; cursor:pointer;">ส่งรายการ</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
