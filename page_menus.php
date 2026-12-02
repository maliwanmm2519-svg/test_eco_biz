<?php
// ป้องกันคนอื่นที่ไม่ใช่ admin แอบเข้าหน้านี้
if ($role !== 'admin') { 
    echo "<div class='card'><h3 style='color:#d32f2f;'>ไม่มีสิทธิ์เข้าถึงหน้านี้</h3></div>"; 
    return; 
}

// 1. สแกนหาไฟล์ page_*.php ทั้งหมดในโฟลเดอร์ และดูดชื่อเมนูหลังคำว่า // TITLE:
$scanned_pages = [];
foreach (glob("page_*.php") as $file) {
    $key = str_replace(['page_', '.php'], '', $file);
    if ($key === 'menus') continue; // ข้ามหน้าจัดการเมนูตัวเอง

    $content = file_get_contents($file);
    if (preg_match('/\/\/\s*TITLE:\s*(.+)/', $content, $matches)) {
        $title = trim(str_replace('?>', '', $matches[1]));
    } else {
        $title = $file;
    }
    $scanned_pages[$key] = $title;
}

// 2. เพิ่มเมนูใหม่ลงฐานข้อมูล (ตรงกับโครงสร้างตาราง menus ล่าสุด 100%)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_menu'])) {
    $target_url = $_POST['target_url'] ?? '';
    $allow_role = $_POST['allow_role'] ?? 'all';
    $menu_name  = $scanned_pages[$target_url] ?? '';

    if ($menu_name !== '' && $target_url !== '') {
        $stmt = $pdo->prepare("INSERT INTO menus (menu_name, target_url, allow_role, created_by) VALUES (?, ?, ?, ?)");
        $stmt->execute([$menu_name, $target_url, $allow_role, $user_id]);
        echo "<script>location.href='index.php?page=menus';</script>"; 
        exit();
    }
}

// 3. ลบเมนูออกจากฐานข้อมูล
if (isset($_GET['del'])) {
    $stmt = $pdo->prepare("DELETE FROM menus WHERE id = ?");
    $stmt->execute([(int)$_GET['del']]);
    echo "<script>location.href='index.php?page=menus';</script>"; 
    exit();
}

// ดึงเมนูทั้งหมดที่เปิดใช้งานอยู่มาแสดงในตาราง
$all_menus = $pdo->query("SELECT * FROM menus ORDER BY id ASC")->fetchAll();
?>

<div class="card">
    <h3 style="color:#2e7d32; margin-bottom:5px;">จัดการเมนูนำทาง (Auto-Scan Plug & Play)</h3>
    <p style="font-size:13px; color:#666; margin-bottom:15px;">ระบบตรวจพบไฟล์หน้าเว็บในเครื่องให้อัตโนมัติ เลือกเปิดใช้งานและกำหนดสิทธิ์ได้ทันที</p>

    <!-- ฟอร์มเลือกเมนูจากไฟล์ที่สแกนเจอ -->
    <form method="POST" style="display:flex; gap:10px; margin-bottom:20px; background:#f9fbf9; padding:15px; border:1px solid #ddd; border-radius:6px;">
        
        <select name="target_url" style="flex:2; padding:9px; border:1px solid #ccc; border-radius:4px;" required>
            <?php if (count($scanned_pages) === 0): ?>
                <option value="">-- ยังไม่มีไฟล์ page_*.php ในโฟลเดอร์ --</option>
            <?php else: ?>
                <?php foreach ($scanned_pages as $key => $title): ?>
                    <option value="<?= $key ?>"><?= htmlspecialchars($title) ?> (page_<?= $key ?>.php)</option>
                <?php endforeach; ?>
            <?php endif; ?>
        </select>

        <select name="allow_role" style="flex:1; padding:9px; border:1px solid #ccc; border-radius:4px;">
            <option value="all">เห็นทุกคน (ALL)</option>
            <option value="super_user">เฉพาะเจ้าของ (SUPER_USER)</option>
            <option value="admin">เฉพาะแอดมิน (ADMIN)</option>
            <option value="user">เฉพาะสมาชิก (USER)</option>
        </select>

        <button type="submit" name="add_menu" style="background:#2e7d32; color:#fff; border:none; padding:9px 20px; border-radius:4px; cursor:pointer; font-weight:bold;">+ เพิ่มเมนู</button>
    </form>

    <!-- ตารางแสดงรายการเมนูที่เปิดใช้งานอยู่ -->
    <table style="width:100%; border-collapse:collapse; font-size:14px;">
        <thead>
            <tr style="background:#e8f5e9; color:#2e7d32; text-align:left;">
                <th style="padding:10px; border:1px solid #ddd;">ชื่อปุ่มเมนู</th>
                <th style="padding:10px; border:1px solid #ddd;">ไฟล์เป้าหมาย</th>
                <th style="padding:10px; border:1px solid #ddd;">สิทธิ์ที่มองเห็น</th>
                <th style="padding:10px; border:1px solid #ddd; width:80px; text-align:center;">ลบ</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($all_menus) === 0): ?>
                <tr>
                    <td colspan="4" style="padding:20px; text-align:center; color:#888; border:1px solid #ddd;">ยังไม่มีเมนูในระบบ กรุณาเลือกเพิ่มเมนูจากด้านบน</td>
                </tr>
            <?php else: ?>
                <?php foreach ($all_menus as $m): ?>
                    <tr>
                        <td style="padding:10px; border:1px solid #ddd; font-weight:bold;"><?= htmlspecialchars($m['menu_name']) ?></td>
                        <td style="padding:10px; border:1px solid #ddd; color:#555;">page_<?= htmlspecialchars($m['target_url']) ?>.php</td>
                        <td style="padding:10px; border:1px solid #ddd; font-weight:bold;"><?= strtoupper($m['allow_role']) ?></td>
                        <td style="padding:10px; border:1px solid #ddd; text-align:center;">
                            <a href="index.php?page=menus&del=<?= $m['id'] ?>" onclick="return confirm('ยืนยันลบเมนูนี้?')" style="background:#d32f2f; color:#fff; padding:4px 10px; text-decoration:none; border-radius:4px; font-size:12px;">ลบ</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
