<?php // TITLE: รับซื้อขยะหน้าร้าน (เคาน์เตอร์) ?>
<?php
// ตรวจสอบสิทธิ์: อนุญาตเฉพาะ admin (พนักงานหน้าร้าน) เท่านั้น
if ($role !== 'admin') { 
    echo "<div class='card'><h3 style='color:#d32f2f;'>ไม่มีสิทธิ์เข้าถึงหน้านี้</h3></div>"; 
    return; 
}

// 1. เมื่อแอดมินกดปุ่ม "ยืนยันรับซื้อและบวกแต้ม"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_receive'])) {
    // ดึงรหัสลูกค้าจากช่องพิมพ์ค้นหา (รูปแบบ: "12 | สมชาย รักษ์โลก (user01)")
    $customer_raw = trim($_POST['customer_input'] ?? '');
    $target_uid   = (int)explode('|', $customer_raw)[0]; // ตัดเอาเฉพาะตัวเลข ID ด้านหน้าสุด
    $item_id      = (int)($_POST['item_id'] ?? 0);
    $weight_kg    = (float)($_POST['weight_kg'] ?? 0);

    // ตรวจสอบว่าเลือกลูกค้าถูกต้อง เลือกขยะ และกรอกน้ำหนักมากกว่า 0
    if ($target_uid > 0 && $item_id > 0 && $weight_kg > 0) {
        // ดึงเรตแต้มและราคาซื้อ-ขายของขยะชนิดนั้น
        $stmt = $pdo->prepare("SELECT title, point_rate, buy_price, sell_price FROM items WHERE id = ?");
        $stmt->execute([$item_id]);
        $it = $stmt->fetch();

        // ตรวจสอบว่ามีรหัสลูกค้านี้ในระบบจริงและสถานะปกติ
        $chk_u = $pdo->prepare("SELECT fullname FROM users WHERE id = ? AND role = 'user' AND status = 'active'");
        $chk_u->execute([$target_uid]);
        $cus = $chk_u->fetch();

        if ($it && $cus) {
            $total_points = $weight_kg * $it['point_rate'];                     // คำนวณแต้มรวมที่จะให้ลูกค้า
            $total_buy    = $weight_kg * $it['buy_price'];                      // คำนวณต้นทุนรับซื้อของร้าน
            $total_profit = $weight_kg * ($it['sell_price'] - $it['buy_price']); // คำนวณกำไรส่วนต่างของร้าน

            $pdo->beginTransaction(); // ใช้ Transaction เพื่อให้บันทึกประวัติและบวกแต้มทำงานพร้อมกัน
            try {
                // บันทึกลงตาราง records พร้อมระบุว่าแอดมินคนไหนเป็นคนรับซื้อ ($user_id)
                $ins = $pdo->prepare("INSERT INTO records (user_id, item_id, approved_by, weight_kg, total_points, total_buy, total_profit) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $ins->execute([$target_uid, $item_id, $user_id, $weight_kg, $total_points, $total_buy, $total_profit]);

                // บวกแต้มสะสมเข้าไปในบัญชีของลูกค้าทันที
                $upd = $pdo->prepare("UPDATE users SET points = points + ? WHERE id = ?");
                $upd->execute([$total_points, $target_uid]);

                $pdo->commit();
                // เด้งกลับมาที่หน้าปัจจุบัน ($page) อัตโนมัติ ไม่หลุดไปหน้าเริ่มต้นแน่นอน
                echo "<script>alert('รับซื้อสำเร็จ! บวกเพิ่ม " . number_format($total_points, 2) . " แต้ม ให้คุณ " . addslashes($cus['fullname']) . " เรียบร้อยแล้ว'); location.href='index.php?page=" . $page . "';</script>";
                exit();
            } catch (Exception $e) {
                $pdo->rollBack();
                echo "<script>alert('เกิดข้อผิดพลาดในการบันทึกข้อมูล');</script>";
            }
        } else {
            echo "<script>alert('ไม่พบข้อมูลสมาชิก กรุณาเลือกรายชื่อจากรายการที่แนะนำ');</script>";
        }
    } else {
        echo "<script>alert('กรุณากรอกข้อมูลให้ครบถ้วนและถูกต้อง');</script>";
    }
}

// ดึงรายชื่อสมาชิกทั้งหมดที่สถานะปกติ (active) มาใส่ในตัวช่วยค้นหา (datalist)
$customers = $pdo->query("SELECT id, username, fullname, points FROM users WHERE role = 'user' AND status = 'active' ORDER BY fullname ASC")->fetchAll();

// ดึงประเภทขยะทั้งหมดมาใส่ใน Dropdown (ตัดเงื่อนไขเวลาเปิด-ปิดออกแล้ว)
$items = $pdo->query("SELECT * FROM items ORDER BY title ASC")->fetchAll();

// ดึงรายการรับซื้อหน้าร้านล่าสุด 5 รายการมาโชว์ด้านล่าง
$recent = $pdo->query("SELECT r.*, u.fullname, i.title FROM records r JOIN users u ON r.user_id = u.id JOIN items i ON r.item_id = i.id ORDER BY r.id DESC LIMIT 5")->fetchAll();
?>
<div class="card">
    <h3 style="color:#2e7d32; margin-bottom:5px;">เคาน์เตอร์รับซื้อขยะหน้าร้าน (หน่วย: กก.)</h3>
    <p style="font-size:13px; color:#666; margin-bottom:20px;">ค้นหาชื่อลูกค้า เลือกประเภทขยะ และกรอกน้ำหนัก ระบบจะคำนวณแต้มและบวกเข้าบัญชีให้ทันที</p>

    <!-- ฟอร์มรับซื้อหน้าร้าน -->
    <form method="POST" style="background:#f9fbf9; padding:20px; border:1px solid #c8e6c9; border-radius:6px; margin-bottom:25px;">
        
        <div style="display:flex; gap:15px; margin-bottom:15px;">
            <!-- 1. ช่องพิมพ์ค้นหาและเลือกลูกค้าแบบง่าย (ใช้ datalist) -->
            <div style="flex:2;">
                <label style="display:block; font-size:13px; font-weight:bold; margin-bottom:5px;">1. พิมพ์ชื่อ หรือ Username ลูกค้า*</label>
                <input type="text" name="customer_input" list="customer_list" placeholder="พิมพ์ชื่อลูกค้าเพื่อค้นหา..." required autocomplete="off" style="width:100%; padding:10px; border:1px solid #ccc; border-radius:4px; font-size:14px;">
                <datalist id="customer_list">
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= $c['id'] ?> | <?= htmlspecialchars($c['fullname']) ?> (<?= htmlspecialchars($c['username']) ?>) - แต้มเดิม: <?= number_format($c['points'], 2) ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>

            <!-- 2. เลือกประเภทขยะ -->
            <div style="flex:2;">
                <label style="display:block; font-size:13px; font-weight:bold; margin-bottom:5px;">2. เลือกประเภทขยะ*</label>
                <select name="item_id" required style="width:100%; padding:10px; border:1px solid #ccc; border-radius:4px; font-size:14px;">
                    <option value="">-- เลือกประเภทขยะ --</option>
                    <?php foreach ($items as $it): ?>
                        <option value="<?= $it['id'] ?>">
                            <?= htmlspecialchars($it['title']) ?> (<?= number_format($it['point_rate'], 2) ?> แต้ม/กก.)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- 3. กรอกน้ำหนัก (กก.) -->
            <div style="flex:1;">
                <label style="display:block; font-size:13px; font-weight:bold; margin-bottom:5px;">3. น้ำหนัก (กก.)*</label>
                <input type="number" step="0.01" min="0.1" name="weight_kg" placeholder="0.00" required style="width:100%; padding:10px; border:1px solid #ccc; border-radius:4px; font-size:14px;">
            </div>
        </div>

        <button type="submit" name="save_receive" style="width:100%; background:#2e7d32; color:#fff; border:none; padding:12px; border-radius:4px; font-size:15px; font-weight:bold; cursor:pointer;">✔ ยืนยันรับซื้อและบวกแต้มเข้าบัญชีทันที</button>
    </form>

    <!-- ตารางแสดงรายการรับซื้อล่าสุด 5 รายการ -->
    <h4 style="color:#333; margin-bottom:10px; font-size:14px;">รายการรับซื้อล่าสุด 5 รายการ</h4>
    <table style="width:100%; border-collapse:collapse; font-size:13px;">
        <thead>
            <tr style="background:#e8f5e9; color:#2e7d32; text-align:left;">
                <th style="padding:8px; border:1px solid #ddd;">เวลา</th>
                <th style="padding:8px; border:1px solid #ddd;">ชื่อลูกค้า</th>
                <th style="padding:8px; border:1px solid #ddd;">ประเภทขยะ</th>
                <th style="padding:8px; border:1px solid #ddd; text-align:right;">น้ำหนัก</th>
                <th style="padding:8px; border:1px solid #ddd; text-align:right;">แต้มที่ได้รับ</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($recent) === 0): ?>
                <tr><td colspan="5" style="padding:15px; text-align:center; color:#888; border:1px solid #ddd;">ยังไม่มีรายการรับซื้อ</td></tr>
            <?php else: ?>
                <?php foreach ($recent as $rc): ?>
                <tr>
                    <td style="padding:8px; border:1px solid #ddd; color:#666;"><?= date('H:i น.', strtotime($rc['created_at'])) ?></td>
                    <td style="padding:8px; border:1px solid #ddd; font-weight:bold;"><?= htmlspecialchars($rc['fullname']) ?></td>
                    <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($rc['title']) ?></td>
                    <td style="padding:8px; border:1px solid #ddd; text-align:right;"><?= number_format($rc['weight_kg'], 2) ?> กก.</td>
                    <td style="padding:8px; border:1px solid #ddd; text-align:right; font-weight:bold; color:#2e7d32;">+<?= number_format($rc['total_points'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
