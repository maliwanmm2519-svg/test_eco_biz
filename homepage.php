<?php
require_once 'config.php';

// ดึงข้อมูลโปรโมชั่นจากตาราง promotions ตัวใหม่
$now = date('Y-m-d H:i:s');
$stmt = $pdo->prepare("SELECT * FROM promotions 
                       WHERE stock > 0 
                       AND (start_date IS NULL OR start_date <= ?) 
                       AND (end_date IS NULL OR end_date >= ?) 
                       ORDER BY id DESC");
$stmt->execute([$now, $now]);
$promos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>หน้าแรก - ECO Value Platform</title>
    <style>
        * { 
            box-sizing: border-box; 
            margin: 0; padding: 0; 
            font-family: Tahoma, sans-serif; 
        }
        body { 
            background-image: url('image/3723_0.jpg'); 
            color: #333; 
        }
        .navbar { 
            background: #198968;
            color: #fff; 
            height: 75px; 
            padding: 0 40px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            border-bottom: 3px solid #2e7d32; 
            box-shadow: 0 2px 6px rgba(0,0,0,0.05); 
            position: sticky; 
            top: 0; 
            z-index: 100; 
        }
        .nav-left { 
            display: flex; 
            align-items: center; 
            gap: 30px; 
        }
        .brand { 
            font-size: 30px; 
            font-weight: bold; 
            color: #ffffff; 
            text-decoration: none; 
        }
        .nav-links { 
            display: flex; 
            gap: 10px; 
        }
        .nav-btn { 
            background: none; 
            border: none; 
            padding: 8px 16px; 
            font-size: 15px; 
            color: #ffffff; 
            cursor: pointer; 
            border-radius: 5px; 
            font-weight: bold; 
        }
        .nav-btn:hover, .nav-btn.active { 
            background: #e8f5e9; 
            color: #04a287; 
        }
        .nav-right { 
            display: flex; 
            gap: 10px; 
            align-items: center; 
        }
        .btn-login { 
            background: #18b699; 
            color: #fff; 
            text-decoration: none; 
            padding: 8px 18px; 
            border-radius: 5px; 
            font-size: 14px; 
            font-weight: bold; 
        }
        .btn-reg { 
            background: #fff; 
            color: #2e7d32; 
            border: 1px solid #2e7d32; 
            text-decoration: none; 
            padding: 7px 16px; 
            border-radius: 5px; 
            font-size: 14px; 
            font-weight: bold; }
        .container { 
            max-width: 1100px; 
            margin: 30px auto; 
            padding: 0 20px; }
        .d-none { 
            display: none !important; }
    </style>
</head>
<body>

    <div class="navbar">
        <div class="nav-left">
            <a href="homepage.php" class="brand">🌱 ECO Value Platform</a>
            <div class="nav-links">
                <button type="button" id="btn_home" class="nav-btn active" onclick="showTab('home')">หน้าแรก</button>
                <button type="button" id="btn_promo" class="nav-btn" onclick="showTab('promo')">โปรโมชั่นและกิจกรรม</button>
            </div>
        </div>

        <div class="nav-right">
            <a href="login.php" class="btn-login">เข้าสู่ระบบ</a>
            <a href="register.php" class="btn-reg">สมัครสมาชิก</a>
        </div>
    </div>

    <div class="container">
        <div id="tab_home"></div>

        <div id="tab_promo" class="d-none">
            <div style="background: #fff; padding: 25px; border-radius: 8px; border: 1px solid #ddd;">
                <h2 style="color: #2e7d32; margin-bottom: 5px;">โปรโมชั่นและแคมเปญรักษ์โลก</h2>
                <p style="font-size: 14px; color: #666; margin-bottom: 25px;">สะสมแต้มจากการนำขยะรีไซเคิลมาส่ง เพื่อแลกรับของรางวัลและสิทธิพิเศษมากมาย</p>

                <div style="display: flex; flex-wrap: wrap; gap: 20px;">
                    <?php if (count($promos) === 0): ?>
                        <div style="width: 100%; text-align: center; padding: 40px; color: #888; background: #fafafa; border-radius: 6px;">
                            ยังไม่มีโปรโมชั่นหรือกิจกรรมในขณะนี้
                        </div>
                    <?php else: ?>
                        <?php foreach ($promos as $pm): ?>
                        <div style="width: calc(33.33% - 14px); background: #fff; border: 1px solid #ffb300; border-radius: 8px; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 0 2px 6px rgba(0,0,0,0.05);">
                            <?php if ($pm['promo_img'] && file_exists("uploads/" . $pm['promo_img'])): ?>
                                <img src="uploads/<?= htmlspecialchars($pm['promo_img']) ?>" style="width: 100%; height: 170px; object-fit: cover; border-bottom: 1px solid #eee;">
                            <?php else: ?>
                                <div style="width: 100%; height: 170px; background: linear-gradient(135deg, #e8f5e9, #c8e6c9); display: flex; align-items: center; justify-content: center; color: #2e7d32; font-weight: bold; font-size: 16px; border-bottom: 1px solid #eee;">
                                    🎁 ECO PROMOTION
                                </div>
                            <?php endif; ?>

                            <div style="padding: 18px; flex: 1; display: flex; flex-direction: column; justify-content: space-between;">
                                <div>
                                    <div style="font-size: 16px; font-weight: bold; color: #333; margin-bottom: 6px;">
                                        <?= htmlspecialchars($pm['promo_name']) ?>
                                    </div>
                                    <div style="font-size: 13px; color: #666; margin-bottom: 10px;">
                                        <?= htmlspecialchars($pm['promo_detail'] ?: 'สะสมแต้มครบตามเกณฑ์เพื่อแลกรับของรางวัล') ?>

                                    </div>
                                    <div style="background: #fff8e1; padding: 8px 10px; border-radius: 4px; font-size: 13px; margin-bottom: 10px;">
                                        🎁 ของรางวัล: <strong style="color: #e65100;"><?= htmlspecialchars($pm['reward_item']) ?></strong>
                                    </div>
                                    <div style="margin-bottom: 12px;">
                                        <span style="font-size: 12px; color: #666;">ใช้แต้มแลก: </span>
                                        <strong style="font-size: 18px; color: #2e7d32;"><?= number_format($pm['point_cost'], 2) ?> แต้ม</strong>
                                        <span style="font-size: 12px; color: #888; margin-left: 8px;">(เหลือ <?= number_format($pm['stock']) ?> สิทธิ์)</span>
                                    </div>
                                </div>

                                <a href="login.php" style="display: block; text-align: center; padding: 10px; background: #2e7d32; color: #fff; text-decoration: none; border-radius: 4px; font-weight: bold; font-size: 14px;">
                                    เข้าสู่ระบบเพื่อรับสิทธิ์ ➔
                                </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
    function showTab(tab) {
        if (tab === 'home') {
            document.getElementById('tab_home').classList.remove('d-none');
            document.getElementById('tab_promo').classList.add('d-none');
            document.getElementById('btn_home').classList.add('active');
            document.getElementById('btn_promo').classList.remove('active');
        } else {
            document.getElementById('tab_home').classList.add('d-none');
            document.getElementById('tab_promo').classList.remove('d-none');
            document.getElementById('btn_home').classList.remove('active');
            document.getElementById('btn_promo').classList.add('active');
        }
    }
    </script>
</body>
</html>
