<?php
// เริ่มต้นใช้งาน Session เพื่อจำค่าการล็อกอินของแต่ละคน
session_start();
ob_start(); // พักการแสดงผล HTML ชั่วคราว (แก้ Error ตอนโหลด Excel)
require_once 'config.php';

// ตรวจสอบว่าล็อกอินหรือยัง ถ้ายังให้เด้งกลับไปหน้าแรก (homepage.php)
if (!isset($_SESSION['user_id'])) {
    header("Location: homepage.php");
    exit();
}

// เก็บรหัสผู้ใช้ที่ล็อกอินอยู่ไว้ในตัวแปร $user_id
$user_id = $_SESSION['user_id'];

// ดึงข้อมูลล่าสุดของผู้ใช้จากฐานข้อมูล (เพื่ออัปเดตแต้มปัจจุบันและเช็กสถานะบัญชี)
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$current_user = $stmt->fetch();

// ถ้าไม่พบผู้ใช้ หรือสถานะไม่ใช่ 'active' (เช่น รออนุมัติ หรือ ถูกแอดมินระงับสิทธิ์) ให้เตะออกทันที
if (!$current_user || $current_user['status'] !== 'active') {
    session_destroy();
    echo "<script>alert('บัญชีของคุณยังไม่ได้รับการอนุมัติหรือถูกระงับการใช้งาน'); location.href='login.php';</script>";
    exit();
}

// เก็บชื่อจริง, สิทธิ์การใช้งาน, และแต้มสะสมไว้ใช้แสดงผลในทุกหน้าย่อย
$fullname = $current_user['fullname'];
$role     = $current_user['role'];
$points   = $current_user['points'];

// ดึงรายการปุ่มเมนูจากตาราง menus เฉพาะเมนูที่อนุญาตให้สิทธิ์นี้มองเห็น (all หรือตรงกับ $role)
$stmt_menu = $pdo->prepare("SELECT * FROM menus WHERE allow_role = 'all' OR allow_role = ? ORDER BY id ASC");
$stmt_menu->execute([$role]);
$menus = $stmt_menu->fetchAll();

// กำหนดหน้าเริ่มต้นอัตโนมัติตามสิทธิ์ (admin=จัดการเมนู, super_user=ภาพรวมเจ้าของร้าน, user=แดชบอร์ด)
$default_page = ($role === 'admin') ? 'menus' : (($role === 'super_user') ? 'boss_overview' : 'dashboard');

// รับค่าชื่อหน้าจาก URL (?page=...) ถ้าไม่มีให้ใช้หน้าเริ่มต้น
$page = $_GET['page'] ?? $default_page;
// กรองอักขระพิเศษทิ้งเพื่อความปลอดภัย (ป้องกันการแฮกเปิดไฟล์อื่นนอกโฟลเดอร์)
$page = preg_replace('/[^a-zA-Z0-9_]/', '', $page);
// ประกอบชื่อไฟล์เป้าหมาย เช่น page_dashboard.php
$target_file = "page_" . $page . ".php";
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ECO Value Platform - ระบบจัดการ</title>
    <style>
        /* ตั้งค่าพื้นฐานและฟอนต์ทั้งหน้าเว็บ */
        * { 
            box-sizing: border-box; 
            margin: 0; 
            padding: 0; 
            font-family: Tahoma, sans-serif; 
        }
        body { 
            background: #f4f7f6; 
            color: #333; 
        }
        
        /* แถบด้านบนสุด (Topbar) */
        .topbar { 
            background: #fff; 
            height: 60px; 
            padding: 0 25px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            border-bottom: 3px solid #2e7d32; }
        .brand { 
            font-size: 18px; 
            font-weight: bold; 
            color: #2e7d32; 
        }
        .user-info { 
            display: flex; 
            align-items: center; 
            gap: 15px; 
            font-size: 13px; 
        }
        .badge-points { 
            background: #e8f5e9; 
            color: #2e7d32; 
            padding: 5px 12px; 
            border-radius: 15px; 
            font-weight: bold; 
            border: 1px solid #a5d6a7; 
        }
        .btn-logout { 
            background: #d32f2f; 
            color: #fff; 
            text-decoration: none; 
            padding: 6px 12px; 
            border-radius: 4px; 
            font-weight: bold; 
        }

        /* โครงสร้างแบ่ง 2 ฝั่ง: แถบเมนูซ้าย (Sidebar) + พื้นที่เนื้อหาขวา (Content) */
        .layout { 
            display: flex; 
            min-height: calc(100vh - 60px); 
        }
        .sidebar { 
            width: 240px; 
            background: #fff; 
            border-right: 1px solid #ddd; 
            padding: 15px; 
            display: flex; 
            flex-direction: column; 
            justify-content: space-between; 
        }
        .menu-item { 
            display: block; 
            padding: 11px 14px; 
            color: #333; 
            text-decoration: none;
            border-radius: 5px; 
            margin-bottom: 6px; 
            font-size: 14px; 
            font-weight: bold; 
        }
        .menu-item:hover { 
            background: #f1f8e9; 
            color: #2e7d32; 
        }
        .menu-item.active { 
            background: #2e7d32; 
            color: #fff; 
        }
        .menu-admin { 
            background: #fff8e1; 
            color: #e65100; 
            border: 1px solid #ffe082; 
        }

        /* กล่องเนื้อหาหลักและการ์ดสีขาว */
        .content { 
            flex: 1; 
            padding: 25px; 
        }
        .card { 
            background: #fff; 
            padding: 22px; 
            border-radius: 8px; 
            border: 1px solid #ddd; 
            margin-bottom: 20px; 
        }
        .d-none { 
            display: none !important; 
        }

        /* ตั้งค่าพิเศษเวลาสั่งปริ้นรายงาน A4 (ซ่อนแถบเมนูบนและซ้ายออกอัตโนมัติ) */
        @media print {
            .topbar, .sidebar, .no-print { display: none !important; }
            .content { padding: 0; }
            .card { border: none; box-shadow: none; }
        }
    </style>
</head>
<body>

<!-- ส่วนหัวด้านบน: แสดงชื่อระบบ, แต้มสะสม (เฉพาะลูกค้า), ชื่อผู้ใช้ และปุ่มออกจากระบบ -->
<div class="topbar">
    <div class="brand">🌱 ECO Value Platform</div>
    <div class="user-info">
        <?php if ($role === 'user'): ?>
            <span class="badge-points">แต้มสะสม: <?= number_format($points, 2) ?> แต้ม</span>
        <?php endif; ?>
        <span><strong><?= htmlspecialchars($fullname) ?></strong> (<?= strtoupper($role) ?>)</span>
        <a href="logout.php" class="btn-logout">ออกจากระบบ</a>
    </div>
</div>

<!-- ส่วนเนื้อหาหลักแบ่งซ้าย-ขวา -->
<div class="layout">
    <!-- แถบเมนูนำทางด้านซ้ายมือ -->
    <div class="sidebar">
        <div>
            <!-- วนลูปสร้างปุ่มเมนูตามสิทธิ์จากฐานข้อมูล -->
            <?php foreach ($menus as $m): ?>
                <a href="index.php?page=<?= htmlspecialchars($m['target_url']) ?>" class="menu-item <?= ($page === $m['target_url']) ? 'active' : '' ?>">
                    <?= htmlspecialchars($m['menu_name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- ปุ่มพิเศษด้านล่างสุดสำหรับ Admin เพื่อเข้าไปเปิด/ปิดปุ่มเมนู -->
        <?php if ($role === 'admin'): ?>
        <div style="border-top:1px solid #eee; padding-top:12px;">
            <a href="index.php?page=menus" class="menu-item menu-admin <?= ($page === 'menus') ? 'active' : '' ?>">
                ⚙️ จัดการเมนูนำทาง
            </a>
        </div>
        <?php endif; ?>
    </div>

    <!-- พื้นที่แสดงผลหน้าย่อย (ดึงไฟล์ page_*.php มาแสดงตรงนี้) -->
    <div class="content">
        <?php
        if (file_exists($target_file)) {
            // ถ้ามีไฟล์นี้อยู่จริง ให้ดึงมาแสดงผลทันที
            include $target_file;
        } else {
            // ถ้ายังไม่มีไฟล์หรือยังไม่ได้เพิ่มเมนู ให้แสดงข้อความต้อนรับ
            echo "<div class='card'><h3 style='color:#666;'>ยินดีต้อนรับเข้าสู่ระบบ</h3><p style='font-size:14px; color:#888; margin-top:8px;'>กรุณาเลือกเมนูทางด้านซ้ายมือ (หรือให้ Admin เพิ่มเมนูในหน้า 'จัดการเมนูนำทาง')</p></div>";
        }
        ?>
    </div>
</div>

</body>
</html>
