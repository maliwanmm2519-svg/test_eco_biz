<?php // TITLE: ภาพรวมผลประกอบการและกำไร (Super User) ?>
<?php
// ตรวจสอบสิทธิ์: อนุญาตเฉพาะ super_user และ admin เท่านั้น
if ($role === 'user') { 
    echo "<div class='card'><h3 style='color:#d32f2f;'>ไม่มีสิทธิ์เข้าถึงหน้านี้</h3></div>"; 
    return; 
}

// 1. ดึงยอดรวมทั้งหมดของร้าน (น้ำหนักรวม, ต้นทุนรับซื้อรวม, กำไรสุทธิรวม, แต้มที่แจกไปทั้งหมด)
$summary = $pdo->query("SELECT 
                            COALESCE(SUM(weight_kg), 0) AS sum_kg,
                            COALESCE(SUM(total_buy), 0) AS sum_buy,
                            COALESCE(SUM(total_profit), 0) AS sum_profit,
                            COALESCE(SUM(total_points), 0) AS sum_points
                        FROM records")->fetch();

// 2. สรุปยอดแยกตามประเภทขยะ (ใช้คอลัมน์ item_name เพื่อนำไปสร้างกราฟแท่งและตาราง)
$by_item = $pdo->query("SELECT 
                            i.item_name,
                            COALESCE(SUM(r.weight_kg), 0) AS item_kg,
                            COALESCE(SUM(r.total_buy), 0) AS item_buy,
                            COALESCE(SUM(r.total_profit), 0) AS item_profit
                        FROM items i
                        LEFT JOIN records r ON i.id = r.item_id
                        GROUP BY i.id, i.item_name
                        ORDER BY item_kg DESC")->fetchAll();

// หาค่าน้ำหนักสูงสุดเพื่อเอาไปคำนวณความยาวหลอดกราฟแท่ง (CSS Bar Chart)
$max_kg = 1;
foreach ($by_item as $bi) {
    if ($bi['item_kg'] > $max_kg) $max_kg = $bi['item_kg'];
}
?>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <div>
            <h3 style="color:#1565c0; margin-bottom:5px;">📊 รายงานสรุปผลประกอบการและกำไรสุทธิ</h3>
            <p style="font-size:13px; color:#666;">ภาพรวมปริมาณการรับซื้อขยะ ต้นทุน และผลกำไรแยกตามประเภท (ข้อมูล ณ วันที่ <?= date('d/m/Y H:i') ?>)</p>
        </div>

        <!-- ปุ่มสั่งปริ้นรายงาน A4 (ซ่อนปุ่มตอนสั่งปริ้นด้วยคลาส no-print) -->
        <button type="button" onclick="window.print()" class="no-print" style="background:#1565c0; color:#fff; border:none; padding:10px 18px; border-radius:4px; font-weight:bold; cursor:pointer;">
            🖨️ พิมพ์รายงานสรุปยอด (A4)
        </button>
    </div>

    <!-- กล่องสรุปตัวเลขทางการเงิน 4 ช่อง -->
    <div style="display:flex; gap:15px; margin-bottom:25px; flex-wrap:wrap;">
        <div style="flex:1; min-width:180px; background:#e3f2fd; padding:18px; border-radius:6px; border-left:5px solid #1565c0;">
            <div style="font-size:12px; color:#555; font-weight:bold;">ปริมาณขยะรับซื้อรวม</div>
            <div style="font-size:24px; font-weight:bold; color:#1565c0; margin-top:5px;"><?= number_format($summary['sum_kg'], 2) ?> กก.</div>
        </div>
        <div style="flex:1; min-width:180px; background:#fff3e0; padding:18px; border-radius:6px; border-left:5px solid #ef6c00;">
            <div style="font-size:12px; color:#555; font-weight:bold;">ต้นทุนรับซื้อขยะรวม</div>
            <div style="font-size:24px; font-weight:bold; color:#e65100; margin-top:5px;"><?= number_format($summary['sum_buy'], 2) ?> บาท</div>
        </div>
        <div style="flex:1; min-width:180px; background:#e8f5e9; padding:18px; border-radius:6px; border-left:5px solid #2e7d32;">
            <div style="font-size:12px; color:#555; font-weight:bold;">กำไรสุทธิโดยประมาณ</div>
            <div style="font-size:24px; font-weight:bold; color:#2e7d32; margin-top:5px;">+<?= number_format($summary['sum_profit'], 2) ?> บาท</div>
        </div>
        <div style="flex:1; min-width:180px; background:#f3e5f5; padding:18px; border-radius:6px; border-left:5px solid #7b1fa2;">
            <div style="font-size:12px; color:#555; font-weight:bold;">แต้มที่แจกให้ลูกค้าสะสม</div>
            <div style="font-size:24px; font-weight:bold; color:#6a1b9a; margin-top:5px;"><?= number_format($summary['sum_points'], 2) ?> แต้ม</div>
        </div>
    </div>

    <!-- กราฟแท่งแนวนอนเปรียบเทียบปริมาณขยะแต่ละประเภท (Pure HTML/CSS 100%) -->
    <div style="background:#f9fbfd; padding:18px; border:1px solid #d0e3f7; border-radius:6px; margin-bottom:25px;">
        <h4 style="color:#1565c0; margin-bottom:15px; font-size:15px;">📈 กราฟเปรียบเทียบปริมาณการรับซื้อแยกตามประเภทขยะ (กก.)</h4>
        <?php if (count($by_item) === 0): ?>
            <p style="color:#888; font-size:13px;">ยังไม่มีข้อมูลประเภทขยะ</p>
        <?php else: ?>
            <?php foreach ($by_item as $bi): 
                $percent = ($bi['item_kg'] / $max_kg) * 100;
            ?>
            <div style="margin-bottom:12px;">
                <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:4px;">
                    <strong><?= htmlspecialchars($bi['item_name']) ?></strong>
                    <span style="color:#1565c0; font-weight:bold;"><?= number_format($bi['item_kg'], 2) ?> กก.</span>
                </div>
                <div style="width:100%; background:#e0e0e0; height:16px; border-radius:8px; overflow:hidden;">
                    <div style="width:<?= $percent ?>%; background:#2e7d32; height:100%;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- ตารางสรุปรายได้และกำไรแยกตามประเภทขยะ -->
    <h4 style="color:#333; margin-bottom:10px; font-size:15px;">ตารางสรุปต้นทุนและกำไรแยกตามประเภทขยะ</h4>
    <table style="width:100%; border-collapse:collapse; font-size:14px;">
        <thead>
            <tr style="background:#e3f2fd; color:#1565c0; text-align:left;">
                <th style="padding:10px; border:1px solid #ddd;">ประเภทขยะ</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">น้ำหนักรวม (กก.)</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">ต้นทุนรับซื้อรวม (บาท)</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">กำไรสุทธิรวม (บาท)</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($by_item as $bi): ?>
            <tr>
                <td style="padding:10px; border:1px solid #ddd; font-weight:bold;"><?= htmlspecialchars($bi['item_name']) ?></td>
                <td style="padding:10px; border:1px solid #ddd; text-align:right;"><?= number_format($bi['item_kg'], 2) ?> กก.</td>
                <td style="padding:10px; border:1px solid #ddd; text-align:right;"><?= number_format($bi['item_buy'], 2) ?> บ.</td>
                <td style="padding:10px; border:1px solid #ddd; text-align:right; font-weight:bold; color:#2e7d32;">+<?= number_format($bi['item_profit'], 2) ?> บ.</td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
