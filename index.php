<?php
session_start();
require_once 'config.php';

// ป้องกันกด Back หลัง Logout
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id  = $_SESSION['user_id'];
$fullname = $_SESSION['fullname'];
$role     = $_SESSION['role'];

// ดึงแต้มล่าสุดของผู้ใช้
$stmt = $pdo->prepare("SELECT points FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$points = $stmt->fetchColumn() ?: 0;

// นับสมาชิกใหม่ที่รออนุมัติ (โชว์แจ้งเตือนเฉพาะ admin)
$pending_users = ($role === 'admin') ? $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn() : 0;

// ดึงเมนูที่เปิดใช้งานตามสิทธิ์ของ role ปัจจุบัน
$stmt = $pdo->prepare("SELECT * FROM menus WHERE allow_role = 'all' OR allow_role = ? ORDER BY id ASC");
$stmt->execute([$role]);
$menus = $stmt->fetchAll();

$page = $_GET['page'] ?? 'home';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>SONGTAN Eco-Value Platform</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Tahoma, sans-serif; }
        body { background: #f4f7f6; color: #333; display: flex; flex-direction: column; height: 100vh; }

        /* แถบด้านบน */
        .topbar { background: #fff; height: 60px; padding: 0 25px; display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #2e7d32; }
        .brand { font-size: 20px; font-weight: bold; color: #2e7d32; }
        .btn-logout { background: #d32f2f; color: #fff; text-decoration: none; padding: 6px 12px; border-radius: 4px; font-size: 13px; margin-left: 15px; }

        /* โครงสร้าง ซ้าย-ขวา */
        .main { display: flex; flex: 1; overflow: hidden; }
        .sidebar { width: 240px; background: #fff; border-right: 1px solid #ddd; padding: 20px 10px; overflow-y: auto; }
        .menu-head { font-size: 12px; color: #888; margin: 15px 0 8px 10px; font-weight: bold; }
        .menu-link { display: flex; justify-content: space-between; padding: 10px 15px; color: #333; text-decoration: none; border-radius: 5px; margin-bottom: 5px; font-size: 14px; }
        .menu-link:hover, .menu-link.active { background: #2e7d32; color: #fff; font-weight: bold; }
        .badge { background: #d32f2f; color: #fff; font-size: 11px; padding: 2px 6px; border-radius: 10px; }

        /* พื้นที่เนื้อหาทางขวา */
        .content { flex: 1; padding: 25px; overflow-y: auto; }
        .card { background: #fff; padding: 20px; border-radius: 6px; border: 1px solid #ddd; margin-bottom: 20px; }
        .d-none { display: none !important; }

        /* ปริ้น A4 */
        @media print {
            .topbar, .sidebar, .no-print { display: none !important; }
            .content { padding: 0; }
            .card { border: none; padding: 0; }
        }
    </style>
</head>
<body>

    <!-- Topbar -->
    <div class="topbar">
        <div class="brand">SONGTAN Eco-Value Platform</div>
        <div style="display:flex; align-items:center; font-size:14px;">
            <div style="text-align:right;">
                <strong><?= htmlspecialchars($fullname) ?></strong><br>
                <span style="font-size:12px; color:#666;">สิทธิ์: <?= strtoupper($role) ?> | แต้มสะสม: <strong><?= number_format($points, 2) ?></strong></span>
            </div>
            <a href="logout.php" class="btn-logout" onclick="return confirm('ออกจากระบบ?')">ออกจากระบบ</a>
        </div>
    </div>

    <!-- Main Layout -->
    <div class="main">
        
        <!-- Sidebar ซ้าย -->
        <div class="sidebar">
            <div class="menu-head" style="margin-top:0;">เมนูใช้งาน</div>

            <?php if (count($menus) === 0): ?>
                <div style="font-size:12px; color:#999; padding:10px;">ยังไม่มีเมนูในระบบ</div>
            <?php else: ?>
                <?php foreach ($menus as $m): ?>
                    <?php $active = ($page === $m['target_url']) ? "active" : ""; ?>
                    <a href="index.php?page=<?= urlencode($m['target_url']) ?>" class="menu-link <?= $active ?>">
                        <span><?= htmlspecialchars($m['menu_name']) ?></span>
                        <?php if ($m['target_url'] === 'users' && $pending_users > 0): ?>
                            <span class="badge"><?= $pending_users ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>

            <!-- ปุ่มจัดการเมนู (ล็อกไว้ให้ Admin เสมอ) -->
            <?php if ($role === 'admin'): ?>
                <div class="menu-head">ผู้ดูแลระบบ</div>
                <a href="index.php?page=menus" class="menu-link <?= ($page === 'menus') ? 'active' : '' ?>">จัดการเมนูนำทาง</a>
            <?php endif; ?>
        </div>

        <!-- Content ขวา (เปิดรับทุกไฟล์ page_*.php อัตโนมัติ) -->
        <div class="content">
            <?php
            if ($page === 'home') {
                echo "<div class='card'><h3 style='color:#2e7d32;'>ยินดีต้อนรับสู่ SONGTAN Eco-Value Platform</h3><p style='margin-top:8px; color:#666;'>กรุณาเลือกเมนูทางด้านซ้ายเพื่อเริ่มต้นใช้งาน</p></div>";
            } elseif (preg_match('/^[a-zA-Z0-9_]+$/', $page) && file_exists("page_{$page}.php")) {
                include "page_{$page}.php";
            } else {
                echo "<div class='card'><h3 style='color:#d32f2f;'>ไม่พบหน้าเว็บ: page_" . htmlspecialchars($page) . ".php</h3></div>";
            }
            ?>
        </div>

    </div>

</body>
</html>
