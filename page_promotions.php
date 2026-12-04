<?php // TITLE: โปรโมชันและแลกของรางวัล ?>
<?php
// 1. ส่วนของ Admin: เพิ่มโปรโมชัน/ข่าวรณรงค์ใหม่พร้อมอัปโหลดรูปภาพแบนเนอร์
if ($role === 'admin' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_promo'])) {
    $promo_name  = trim($_POST['promo_name'] ?? '');
    $promo_detail      = trim($_POST['promo_detail'] ?? '');
    $point_cost  = (float)($_POST['point_cost'] ?? 0);
    $reward_item = trim($_POST['reward_item'] ?? '');
    $stock       = (int)($_POST['stock'] ?? 0);
    $start_date  = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end_date    = !empty($_POST['end_date']) ? $_POST['end_date'] : null;

    // จัดการอัปโหลดรูปภาพแบนเนอร์โปรโมชัน (ถ้ามี)
    $img_name = null;
    if (isset($_FILES['promo_img']) && $_FILES['promo_img']['error'] === 0) {
        $ext = strtolower(pathinfo($_FILES['promo_img']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
            if (!is_dir('uploads')) mkdir('uploads', 0777, true);
            $img_name = "promo_" . time() . "_" . rand(100, 999) . "." . $ext;
            move_uploaded_file($_FILES['promo_img']['tmp_name'], "uploads/" . $img_name);
        }
    }

    if ($promo_name !== '' && $reward_item !== '' && $point_cost > 0) {
        $stmt = $pdo->prepare("INSERT INTO promotions (promo_name, promo_detail, promo_img, point_cost, reward_item, stock, start_date, end_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$promo_name, $promo_detail, $img_name, $point_cost, $reward_item, $stock, $start_date, $end_date, $user_id]);
        echo "<script>alert('ลงประกาศโปรโมชันเรียบร้อยแล้ว'); location.href='index.php?page=promotions';</script>"; 
        exit();
    }
}

// 2. ส่วนของ Admin: ลบโปรโมชันและลบรูปภาพออกจากโฟลเดอร์ uploads
if ($role === 'admin' && isset($_GET['del'])) {
    $del_id = (int)$_GET['del'];
    $old = $pdo->prepare("SELECT promo_img FROM promotions WHERE id = ?");
    $old->execute([$del_id]);
    $file = $old->fetchColumn();
    if ($file && file_exists("uploads/" . $file)) unlink("uploads/" . $file);

    $pdo->prepare("DELETE FROM promotions WHERE id = ?")->execute([$del_id]);
    echo "<script>location.href='index.php?page=promotions';</script>"; 
    exit();
}

// 3. ส่วนของ User: กดใช้แต้มสะสมแลกรับของรางวัล (หักแต้มลูกค้า + ลดจำนวนสิทธิ์คงเหลือ)
if ($role === 'user' && isset($_GET['redeem_id'])) {
    $p_id = (int)$_GET['redeem_id'];
    $stmt = $pdo->prepare("SELECT * FROM promotions WHERE id = ? AND stock > 0");
    $stmt->execute([$p_id]);
    $pm = $stmt->fetch();

    if ($pm && $points >= $pm['point_cost']) {
        $pdo->beginTransaction();
        try {
            // หักแต้มสะสมของลูกค้า
            $pdo->prepare("UPDATE users SET points = points - ? WHERE id = ?")->execute([$pm['point_cost'], $user_id]);
            // ลดจำนวนสิทธิ์คงเหลือลง 1
            $pdo->prepare("UPDATE promotions SET stock = stock - 1 WHERE id = ?")->execute([$p_id]);
            
            $pdo->commit();
            // สุ่มรหัสคูปองรับของหน้าร้านให้ลูกค้า
            $code = "ECO-" . rand(1000, 9999);
            echo "<script>alert('แลกของรางวัลสำเร็จ! รหัสรับของรางวัลหน้าร้านของคุณคือ: $code (กรุณาแคปหน้าจอนี้ยื่นให้พนักงานหน้าร้าน)'); location.href='index.php?page=promotions';</script>"; 
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
        }
    } else {
        echo "<script>alert('แต้มสะสมไม่เพียงพอ หรือสิทธิ์เต็มแล้ว'); location.href='index.php?page=promotions';</script>"; 
        exit();
    }
}

// 4. ดึงรายการโปรโมชัน (ลูกค้าเห็นเฉพาะที่อยู่ในช่วงวันเวลาเปิดแสดงผล)
$time_filter = ($role === 'user') ? "WHERE (start_date IS NULL OR start_date <= NOW()) AND (end_date IS NULL OR end_date >= NOW())" : "";
$promotions = $pdo->query("SELECT * FROM promotions $time_filter ORDER BY id DESC")->fetchAll();
?>
<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; border-bottom:1px solid #eee; padding-bottom:15px;">
        <div>
            <h3 style="color:#2e7d32;">โปรโมชัน ข่าวรณรงค์ และแลกของรางวัล</h3>
            <p style="font-size:13px; color:#666; margin-top:3px;">ติดตามแคมเปญรักษ์โลกและนำแต้มสะสมมาแลกรับของรางวัลฟรีหน้าร้าน</p>
        </div>
        <?php if ($role === 'user'): ?>
            <div style="background:#e8f5e9; padding:10px 18px; border-radius:6px; border:1px solid #a5d6a7; text-align:right;">
                <div style="font-size:11px; color:#555;">แต้มสะสมคงเหลือของคุณ</div>
                <strong style="color:#2e7d32; font-size:20px;"><?= number_format($points, 2) ?></strong> <span style="font-size:12px;">แต้ม</span>
            </div>
        <?php endif; ?>
    </div>

    <!-- ฟอร์มเพิ่มโปรโมชันและข่าวรณรงค์ (แสดงเฉพาะ Admin) -->
    <?php if ($role === 'admin'): ?>
    <form method="POST" enctype="multipart/form-data" style="background:#f9fbf9; padding:18px; border:1px solid #c8e6c9; border-radius:6px; margin-bottom:25px;">
        <div style="font-weight:bold; color:#2e7d32; margin-bottom:12px; font-size:14px;">+ สร้างโปรโมชัน / ข่าวรณรงค์ใหม่</div>
        
        <div style="display:flex; gap:10px; margin-bottom:10px;">
            <input type="text" name="promo_name" placeholder="หัวข้อโปรโมชัน / ข่าวรณรงค์ (เช่น งดเผา ลดฝุ่น PM2.5 สะสมแต้มแลกหลอดไฟ)*" required style="flex:2; padding:8px; border:1px solid #ccc; border-radius:4px;">
            <input type="text" name="reward_item" placeholder="ของรางวัลที่แจก (เช่น หลอดไฟ Solar Cell)*" required style="flex:1.5; padding:8px; border:1px solid #ccc; border-radius:4px;">
            <input type="number" step="0.01" min="1" name="point_cost" placeholder="แต้มที่ใช้แลก*" required style="flex:0.8; padding:8px; border:1px solid #ccc; border-radius:4px;">
            <input type="number" min="1" name="stock" placeholder="จำนวนสิทธิ์*" required style="flex:0.8; padding:8px; border:1px solid #ccc; border-radius:4px;">
        </div>

        <div style="display:flex; gap:10px; margin-bottom:10px;">
            <input type="text" name="promo_detail" placeholder="รายละเอียดแคมเปญ / เงื่อนไขการรับรางวัล" style="flex:2; padding:8px; border:1px solid #ccc; border-radius:4px;">
            <label style="font-size:12px;">เริ่ม: <input type="datetime-local" name="start_date" style="padding:6px; border:1px solid #ccc; border-radius:4px;"></label>
            <label style="font-size:12px;">สิ้นสุด: <input type="datetime-local" name="end_date" style="padding:6px; border:1px solid #ccc; border-radius:4px;"></label>
        </div>

        <div style="display:flex; gap:10px; align-items:center;">
            <label style="flex:3; font-size:13px; font-weight:bold; background:#fff; padding:6px 10px; border:1px dashed #ccc; border-radius:4px;">
                🖼️ รูปภาพแบนเนอร์โปรโมชัน: <input type="file" name="promo_img" accept="image/*" style="font-weight:normal;">
            </label>
            <button type="submit" name="add_promo" style="flex:1; background:#2e7d32; color:#fff; border:none; padding:9px; border-radius:4px; font-weight:bold; cursor:pointer;">+ ลงประกาศโปรโมชัน</button>
        </div>
    </form>
    <?php endif; ?>

    <!-- การ์ดแสดงโปรโมชันทั้งหมด -->
    <div style="display:flex; flex-wrap:wrap; gap:18px;">
        <?php if (count($promotions) === 0): ?>
            <div style="width:100%; text-align:center; padding:30px; color:#888; background:#fafafa; border-radius:6px;">ยังไม่มีโปรโมชันในขณะนี้</div>
        <?php else: ?>
            <?php foreach ($promotions as $pm): ?>
            <div style="width:calc(33.33% - 12px); background:#fff; border:1px solid #ffb300; border-radius:8px; overflow:hidden; display:flex; flex-direction:column; justify-content:space-between; box-shadow:0 2px 6px rgba(0,0,0,0.05);">
                
                <!-- รูปภาพแบนเนอร์โปรโมชัน -->
                <?php if ($pm['promo_img'] && file_exists("uploads/" . $pm['promo_img'])): ?>
                    <img src="uploads/<?= htmlspecialchars($pm['promo_img']) ?>" style="width:100%; height:165px; object-fit:cover; border-bottom:1px solid #eee;">
                <?php else: ?>
                    <div style="width:100%; height:165px; background:linear-gradient(135deg, #e8f5e9, #c8e6c9); display:flex; align-items:center; justify-content:center; color:#2e7d32; font-weight:bold; font-size:15px; border-bottom:1px solid #eee;">🌱 ECO CAMPAIGN</div>
                <?php endif; ?>

                <div style="padding:16px; flex:1; display:flex; flex-direction:column; justify-content:space-between;">
                    <div>
                        <div style="font-size:16px; font-weight:bold; color:#333; margin-bottom:6px;"><?= htmlspecialchars($pm['promo_name']) ?></div>
                        <p style="font-size:13px; color:#666; margin-bottom:10px;"><?= htmlspecialchars($pm['promo_detail'] ?: '') ?></p>
                        <div style="font-size:13px; color:#2e7d32; font-weight:bold; margin-bottom:5px;">🎁 ของรางวัล: <?= htmlspecialchars($pm['reward_item']) ?></div>
                        <div style="font-size:18px; font-weight:bold; color:#e65100; margin-bottom:6px;">ใช้ <?= number_format($pm['point_cost'], 2) ?> แต้ม</div>
                        <div style="font-size:12px; color:#666; margin-bottom:14px;">สิทธิ์คงเหลือ: <strong><?= number_format($pm['stock']) ?></strong> สิทธิ์</div>
                    </div>

                    <!-- ปุ่มดำเนินการแยกตามสิทธิ์ -->
                    <div>
                        <?php if ($role === 'user'): ?>
                            <?php if ($pm['stock'] <= 0): ?>
                                <button disabled style="width:100%; padding:9px; background:#ccc; color:#666; border:none; border-radius:4px; font-weight:bold;">สิทธิ์เต็มแล้ว</button>
                            <?php elseif ($points < $pm['point_cost']): ?>
                                <button disabled style="width:100%; padding:9px; background:#ffebee; color:#c62828; border:1px solid #ffcdd2; border-radius:4px; font-size:13px;">แต้มไม่พอ (ขาดอีก <?= number_format($pm['point_cost'] - $points, 2) ?>)</button>
                            <?php else: ?>
                                <a href="index.php?page=promotions&redeem_id=<?= $pm['id'] ?>" onclick="return confirm('ยืนยันใช้ <?= number_format($pm['point_cost'], 2) ?> แต้ม แลก <?= addslashes($pm['reward_item']) ?>?')" style="display:block; text-align:center; padding:9px; background:#2e7d32; color:#fff; text-decoration:none; border-radius:4px; font-weight:bold; font-size:14px;">กดแลกของรางวัลทันที</a>
                            <?php endif; ?>
                        <?php elseif ($role === 'admin'): ?>
                            <a href="index.php?page=promotions&del=<?= $pm['id'] ?>" onclick="return confirm('ลบโปรโมชันนี้?')" style="display:block; text-align:center; padding:7px; background:#d32f2f; color:#fff; text-decoration:none; border-radius:4px; font-size:12px;">ลบโปรโมชันนี้</a>
                        <?php else: ?>
                            <div style="text-align:center; font-size:12px; color:#888; padding:6px; background:#f5f5f5; border-radius:4px;">มุมมองเจ้าของร้าน (Read-Only)</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
