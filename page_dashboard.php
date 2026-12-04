<?php // TITLE: ภาพรวมแต้มสะสมของฉัน ?>
<?php
// 1. ดึงสถิติรวมเฉพาะของลูกค้าที่ล็อกอินอยู่ (น้ำหนักรวม, แต้มที่เคยได้รับทั้งหมด, จำนวนครั้งที่นำมาส่ง)
$stmt = $pdo->prepare("SELECT 
                        COALESCE(SUM(weight_kg), 0) AS total_kg, 
                        COALESCE(SUM(total_points), 0) AS earned_points,
                        COUNT(id) AS total_times 
                       FROM records 
                       WHERE user_id = ?");
$stmt->execute([$user_id]);
$my_stat = $stmt->fetch();

// 2. ดึงอันดับลูกค้าสายรักษ์โลกสูงสุด 5 อันดับแรก (เรียงตามแต้มสะสมคงเหลือมากสุด)
$top_users = $pdo->query("SELECT fullname, points FROM users WHERE role = 'user' AND status = 'active' ORDER BY points DESC LIMIT 5")->fetchAll();

// 3. ดึงประวัติการนำขยะมาส่งล่าสุด 5 รายการของฉัน (ใช้คอลัมน์ item_name)
$stmt_rec = $pdo->prepare("SELECT r.*, i.item_name 
                           FROM records r 
                           JOIN items i ON r.item_id = i.id 
                           WHERE r.user_id = ? 
                           ORDER BY r.id DESC LIMIT 5");
$stmt_rec->execute([$user_id]);
$my_recent = $stmt_rec->fetchAll();
?>

<div class="card">
    <h3 style="color:#2e7d32; margin-bottom:5px;">ยินดีต้อนรับคุณ <?= htmlspecialchars($fullname) ?></h3>
    <p style="font-size:13px; color:#666; margin-bottom:20px;">สรุปข้อมูลแต้มสะสมและสถิติการคัดแยกขยะรีไซเคิลของคุณ</p>

    <!-- กล่องสรุปตัวเลข 4 ช่อง -->
    <div style="display:flex; gap:15px; margin-bottom:25px; flex-wrap:wrap;">
        <div style="flex:1; min-width:180px; background:#e8f5e9; padding:18px; border-radius:6px; border-left:5px solid #2e7d32;">
            <div style="font-size:12px; color:#555; font-weight:bold;">แต้มสะสมคงเหลือ (ใช้แลกของได้)</div>
            <div style="font-size:26px; font-weight:bold; color:#2e7d32; margin-top:5px;"><?= number_format($points, 2) ?> แต้ม</div>
        </div>
        <div style="flex:1; min-width:180px; background:#e3f2fd; padding:18px; border-radius:6px; border-left:5px solid #1565c0;">
            <div style="font-size:12px; color:#555; font-weight:bold;">น้ำหนักขยะที่ส่งสะสม</div>
            <div style="font-size:26px; font-weight:bold; color:#1565c0; margin-top:5px;"><?= number_format($my_stat['total_kg'], 2) ?> กก.</div>
        </div>
        <div style="flex:1; min-width:180px; background:#fff3e0; padding:18px; border-radius:6px; border-left:5px solid #ef6c00;">
            <div style="font-size:12px; color:#555; font-weight:bold;">แต้มที่เคยได้รับทั้งหมด</div>
            <div style="font-size:26px; font-weight:bold; color:#e65100; margin-top:5px;"><?= number_format($my_stat['earned_points'], 2) ?> แต้ม</div>
        </div>
        <div style="flex:1; min-width:180px; background:#f3e5f5; padding:18px; border-radius:6px; border-left:5px solid #7b1fa2;">
            <div style="font-size:12px; color:#555; font-weight:bold;">จำนวนครั้งที่มาส่งขยะ</div>
            <div style="font-size:26px; font-weight:bold; color:#6a1b9a; margin-top:5px;"><?= number_format($my_stat['total_times']) ?> ครั้ง</div>
        </div>
    </div>

    <!-- แบ่ง 2 คอลัมน์: ซ้าย=ประวัติล่าสุด / ขวา=อันดับ Top 5 -->
    <div style="display:flex; gap:20px; flex-wrap:wrap;">
        <!-- คอลัมน์ซ้าย: ประวัติล่าสุดของฉัน -->
        <div style="flex:1.5; min-width:300px;">
            <h4 style="color:#333; margin-bottom:10px; font-size:15px;">♻️ ประวัติการนำขยะมาส่งล่าสุด 5 รายการ</h4>
            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                <thead>
                    <tr style="background:#e8f5e9; color:#2e7d32; text-align:left;">
                        <th style="padding:9px; border:1px solid #ddd;">วันที่</th>
                        <th style="padding:9px; border:1px solid #ddd;">ประเภทขยะ</th>
                        <th style="padding:9px; border:1px solid #ddd; text-align:right;">น้ำหนัก</th>
                        <th style="padding:9px; border:1px solid #ddd; text-align:right;">แต้มที่ได้รับ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($my_recent) === 0): ?>
                        <tr><td colspan="4" style="padding:15px; text-align:center; color:#888; border:1px solid #ddd;">ยังไม่มีประวัติการส่งขยะ</td></tr>
                    <?php else: ?>
                        <?php foreach ($my_recent as $mr): ?>
                        <tr>
                            <td style="padding:9px; border:1px solid #ddd; color:#666;"><?= date('d/m/Y', strtotime($mr['created_at'])) ?></td>
                            <td style="padding:9px; border:1px solid #ddd; font-weight:bold;"><?= htmlspecialchars($mr['item_name']) ?></td>
                            <td style="padding:9px; border:1px solid #ddd; text-align:right;"><?= number_format($mr['weight_kg'], 2) ?> กก.</td>
                            <td style="padding:9px; border:1px solid #ddd; text-align:right; font-weight:bold; color:#2e7d32;">+<?= number_format($mr['total_points'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- คอลัมน์ขวา: อันดับสายรักษ์โลก Top 5 -->
        <div style="flex:1; min-width:250px;">
            <h4 style="color:#333; margin-bottom:10px; font-size:15px;">🏆 อันดับสมาชิกสายรักษ์โลก (Top 5)</h4>
            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                <thead>
                    <tr style="background:#fff3e0; color:#e65100; text-align:left;">
                        <th style="padding:9px; border:1px solid #ddd; text-align:center; width:60px;">อันดับ</th>
                        <th style="padding:9px; border:1px solid #ddd;">ชื่อสมาชิก</th>
                        <th style="padding:9px; border:1px solid #ddd; text-align:right;">แต้มสะสม</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($top_users as $idx => $tu): ?>
                    <tr>
                        <td style="padding:9px; border:1px solid #ddd; text-align:center; font-weight:bold;">#<?= $idx + 1 ?></td>
                        <td style="padding:9px; border:1px solid #ddd;"><?= htmlspecialchars($tu['fullname']) ?></td>
                        <td style="padding:9px; border:1px solid #ddd; text-align:right; font-weight:bold; color:#2e7d32;"><?= number_format($tu['points'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
