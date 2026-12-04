<?php // TITLE: จัดการประเภทขยะและเรตแต้ม (Admin) ?>
<?php
// ตรวจสอบสิทธิ์: อนุญาตเฉพาะ admin เท่านั้น
if ($role !== 'admin') { 
    echo "<div class='card'><h3 style='color:#d32f2f;'>ไม่มีสิทธิ์เข้าถึงหน้านี้</h3></div>"; 
    return; 
}

// 1. เพิ่มประเภทขยะใหม่ลงตาราง items (ใช้คอลัมน์ item_name)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    $item_name  = trim($_POST['item_name']);
    $point_rate = (float)$_POST['point_rate'];
    $buy_price  = (float)$_POST['buy_price'];
    $sell_price = (float)$_POST['sell_price'];

    if ($item_name !== '') {
        $stmt = $pdo->prepare("INSERT INTO items (item_name, point_rate, buy_price, sell_price, created_by) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$item_name, $point_rate, $buy_price, $sell_price, $user_id]);
        echo "<script>alert('เพิ่มประเภทขยะเรียบร้อยแล้ว'); location.href='index.php?page=" . $page . "';</script>"; 
        exit();
    }
}

// 2. แก้ไขข้อมูลและอัตราแต้มต่อ กก. ของประเภทขยะเดิม
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_item'])) {
    $id         = (int)$_POST['id'];
    $item_name  = trim($_POST['item_name']);
    $point_rate = (float)$_POST['point_rate'];
    $buy_price  = (float)$_POST['buy_price'];
    $sell_price = (float)$_POST['sell_price'];

    $stmt = $pdo->prepare("UPDATE items SET item_name=?, point_rate=?, buy_price=?, sell_price=? WHERE id=?");
    $stmt->execute([$item_name, $point_rate, $buy_price, $sell_price, $id]);
    echo "<script>alert('อัปเดตเรตแต้มและข้อมูลขยะเรียบร้อยแล้ว'); location.href='index.php?page=" . $page . "';</script>"; 
    exit();
}

// 3. ลบประเภทขยะออกจากระบบ
if (isset($_GET['del'])) {
    $pdo->prepare("DELETE FROM items WHERE id = ?")->execute([(int)$_GET['del']]);
    echo "<script>location.href='index.php?page=" . $page . "';</script>"; 
    exit();
}

// ดึงข้อมูลเดิมมาใส่ในฟอร์มกรณีแอดมินกดปุ่ม "แก้ไข"
$edit_data = null;
if (isset($_GET['edit_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
    $stmt->execute([(int)$_GET['edit_id']]);
    $edit_data = $stmt->fetch();
}

// ดึงรายการประเภทขยะทั้งหมดมาแสดงในตาราง
$items = $pdo->query("SELECT * FROM items ORDER BY id DESC")->fetchAll();
?>

<div class="card">
    <h3 style="color:#2e7d32; margin-bottom:5px;">จัดการประเภทขยะและกำหนดเรตแต้ม (หน่วย: กก.)</h3>
    <p style="font-size:13px; color:#666; margin-bottom:20px;">เพิ่มและแก้ไขอัตราแต้มต่อกิโลกรัม รวมถึงราคาต้นทุนรับซื้อและราคาขายต่อ</p>

    <!-- ฟอร์มเพิ่ม หรือ แก้ไขประเภทขยะ -->
    <form method="POST" style="background:<?= $edit_data ? '#fff8e1' : '#f9fbf9' ?>; padding:18px; border:1px solid <?= $edit_data ? '#ffe082' : '#c8e6c9' ?>; border-radius:6px; margin-bottom:25px;">
        <div style="font-weight:bold; color:<?= $edit_data ? '#ef6c00' : '#2e7d32' ?>; margin-bottom:12px; font-size:14px;">
            <?= $edit_data ? '✏️ แก้ไขประเภทขยะ: ' . htmlspecialchars($edit_data['item_name']) : '+ เพิ่มประเภทขยะรับซื้อใหม่' ?>
        </div>

        <?php if ($edit_data): ?>
            <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
        <?php endif; ?>

        <div style="display:flex; gap:10px; align-items:flex-end;">
            <div style="flex:2.5;">
                <label style="font-size:12px; font-weight:bold;">ชื่อประเภทขยะ*</label>
                <input type="text" name="item_name" value="<?= htmlspecialchars($edit_data['item_name'] ?? '') ?>" placeholder="เช่น ขวดพลาสติกใส PET" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
            </div>
            <div style="flex:1;">
                <label style="font-size:12px; font-weight:bold; color:#2e7d32;">แต้มลูกค้า/กก.*</label>
                <input type="number" step="0.01" name="point_rate" value="<?= $edit_data['point_rate'] ?? '' ?>" placeholder="เช่น 10" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
            </div>
            <div style="flex:1;">
                <label style="font-size:12px; font-weight:bold;">ต้นทุนซื้อ/กก.*</label>
                <input type="number" step="0.01" name="buy_price" value="<?= $edit_data['buy_price'] ?? '' ?>" placeholder="บาท" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
            </div>
            <div style="flex:1;">
                <label style="font-size:12px; font-weight:bold;">ราคาขายต่อ/กก.*</label>
                <input type="number" step="0.01" name="sell_price" value="<?= $edit_data['sell_price'] ?? '' ?>" placeholder="บาท" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
            </div>
            <div>
                <?php if ($edit_data): ?>
                    <button type="submit" name="edit_item" style="background:#ef6c00; color:#fff; border:none; padding:9px 16px; border-radius:4px; font-weight:bold; cursor:pointer;">บันทึกแก้ไข</button>
                    <a href="index.php?page=<?= $page ?>" style="background:#757575; color:#fff; text-decoration:none; padding:9px 12px; border-radius:4px; font-size:13px; display:inline-block;">ยกเลิก</a>
                <?php else: ?>
                    <button type="submit" name="add_item" style="background:#2e7d32; color:#fff; border:none; padding:9px 20px; border-radius:4px; font-weight:bold; cursor:pointer;">+ เพิ่มรายการ</button>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <!-- ตารางแสดงรายการประเภทขยะทั้งหมด -->
    <table style="width:100%; border-collapse:collapse; font-size:14px;">
        <thead>
            <tr style="background:#e8f5e9; color:#2e7d32; text-align:left;">
                <th style="padding:10px; border:1px solid #ddd;">ประเภทขยะ</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">แต้ม/กก.</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">ซื้อ / ขายต่อ (บาท)</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:center; width:140px;">จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($items) === 0): ?>
                <tr><td colspan="4" style="padding:20px; text-align:center; color:#888; border:1px solid #ddd;">ยังไม่มีประเภทขยะในระบบ</td></tr>
            <?php else: ?>
                <?php foreach ($items as $it): ?>
                <tr>
                    <td style="padding:10px; border:1px solid #ddd; font-weight:bold;"><?= htmlspecialchars($it['item_name']) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:right; font-weight:bold; color:#2e7d32;"><?= number_format($it['point_rate'], 2) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:right;"><?= number_format($it['buy_price'], 2) ?> / <?= number_format($it['sell_price'], 2) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:center;">
                        <a href="index.php?page=<?= $page ?>&edit_id=<?= $it['id'] ?>" style="background:#0288d1; color:#fff; padding:4px 10px; text-decoration:none; border-radius:4px; font-size:12px;">แก้ไข</a>
                        <a href="index.php?page=<?= $page ?>&del=<?= $it['id'] ?>" onclick="return confirm('ลบรายการนี้?')" style="background:#d32f2f; color:#fff; padding:4px 10px; text-decoration:none; border-radius:4px; font-size:12px;">ลบ</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
