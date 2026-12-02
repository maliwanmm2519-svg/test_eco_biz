<?php // TITLE: Executive Dashboard (เจ้าของกิจการ) ?>

<?php
// อนุญาตเฉพาะ super_user (หรือ admin เข้ามาดูได้)
if ($role === 'user') { 
    echo "<div class='card'><h3 style='color:#d32f2f;'>ไม่มีสิทธิ์เข้าถึงหน้าผู้บริหาร</h3></div>"; 
    return; 
}

// 1. สรุปภาพรวมทั้งบริษัท (เฉพาะรายการที่อนุมัติแล้ว)
$total = $pdo->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(eco_total),0) AS eco, COALESCE(SUM(biz_total),0) AS biz FROM records WHERE status = 'approved'")->fetch();
$cost = $total['biz'];           // ต้นทุนแต้มที่จ่ายให้สมาชิก
$revenue = $total['biz'] * 1.45; // รายได้จากการนำขยะไปขายต่อ/คาร์บอนเครดิต (สมมติบวกกำไร 45%)
$profit = $revenue - $cost;      // กำไรสุทธิ (Net Profit)

// 2. สรุปยอดแยกตามประเภทสินค้า/ขยะ
$by_items = $pdo->query("SELECT i.title, i.unit, COALESCE(SUM(r.amount),0) AS sum_amt, COALESCE(SUM(r.eco_total),0) AS sum_eco, COALESCE(SUM(r.biz_total),0) AS sum_biz 
                         FROM items i LEFT JOIN records r ON i.id = r.item_id AND r.status = 'approved' 
                         GROUP BY i.id ORDER BY sum_biz DESC")->fetchAll();

// 3. จัดอันดับ Top 5 สมาชิกรักษ์โลกดีเด่น
$top_users = $pdo->query("SELECT fullname, points FROM users WHERE role = 'user' AND status = 'approved' ORDER BY points DESC LIMIT 5")->fetchAll();
?>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:2px solid #2e7d32; padding-bottom:15px; margin-bottom:20px;">
        <div>
            <h2 style="color:#2e7d32;">Executive Dashboard (สำหรับเจ้าของกิจการ)</h2>
            <p style="font-size:13px; color:#666;">รายงานสรุปผลประกอบการเชิงธุรกิจและผลลัพธ์ด้านสิ่งแวดล้อม (ข้อมูลณ วันที่ <?= date('d/m/Y H:i') ?>)</p>
        </div>
        <button onclick="window.print()" class="no-print" style="background:#2e7d32; color:#fff; border:none; padding:10px 18px; border-radius:4px; font-weight:bold; cursor:pointer;">ปริ้นรายงานผู้บริหาร A4</button>
    </div>

    <!-- ตัวเลขสรุป 4 ช่องสำหรับเจ้าของกิจการ -->
    <div style="display:flex; gap:15px; margin-bottom:25px;">
        <div style="flex:1; background:#e8f5e9; padding:18px; border-radius:6px; border-left:5px solid #2e7d32;">
            <div style="font-size:12px; color:#555; font-weight:bold;">ลดมลภาวะรวมทั้งองค์กร</div>
            <div style="font-size:24px; font-weight:bold; color:#2e7d32; margin:6px 0;"><?= number_format($total['eco'], 2) ?></div>
            <div style="font-size:11px; color:#666;">จากทั้งหมด <?= number_format($total['cnt']) ?> รายการ</div>
        </div>
        <div style="flex:1; background:#fff3e0; padding:18px; border-radius:6px; border-left:5px solid #ef6c00;">
            <div style="font-size:12px; color:#555; font-weight:bold;">ต้นทุนแต้มสมาชิก (Cost)</div>
            <div style="font-size:24px; font-weight:bold; color:#ef6c00; margin:6px 0;"><?= number_format($cost, 2) ?></div>
            <div style="font-size:11px; color:#666;">บาท / แต้มที่จ่ายออก</div>
        </div>
        <div style="flex:1; background:#e3f2fd; padding:18px; border-radius:6px; border-left:5px solid #1565c0;">
            <div style="font-size:12px; color:#555; font-weight:bold;">มูลค่าขายต่อธุรกิจ (Revenue)</div>
            <div style="font-size:24px; font-weight:bold; color:#1565c0; margin:6px 0;"><?= number_format($revenue, 2) ?></div>
            <div style="font-size:11px; color:#666;">ประมาณการรายรับรวม</div>
        </div>
        <div style="flex:1; background:#f3e5f5; padding:18px; border-radius:6px; border-left:5px solid #6a1b9a;">
            <div style="font-size:12px; color:#555; font-weight:bold;">กำไรสุทธิ (Net Profit)</div>
            <div style="font-size:24px; font-weight:bold; color:#6a1b9a; margin:6px 0;"><?= number_format($profit, 2) ?></div>
            <div style="font-size:11px; color:#666;">กำไรสุทธิเข้าบริษัท</div>
        </div>
    </div>

    <!-- แบ่ง 2 คอลัมน์: ซ้ายตารางสรุปรายประเภท / ขวา Top 5 สมาชิก -->
    <div style="display:flex; gap:20px;">
        
        <!-- ตารางสรุปแยกตามประเภท -->
        <div style="flex:2;">
            <h4 style="color:#333; margin-bottom:10px;">สรุปปริมาณและมูลค่าแยกตามประเภท</h4>
            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                <tr style="background:#e8f5e9; color:#2e7d32; text-align:left;">
                    <th style="padding:8px; border:1px solid #ddd;">ประเภท</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:right;">ปริมาณรวม</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:right;">ลดมลพิษ</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:right;">กำไรสุทธิ</th>
                </tr>
                <?php foreach ($by_items as $bi): ?>
                <tr>
                    <td style="padding:8px; border:1px solid #ddd; font-weight:bold;"><?= htmlspecialchars($bi['title']) ?></td>
                    <td style="padding:8px; border:1px solid #ddd; text-align:right;"><?= number_format($bi['sum_amt'], 2) ?> <?= htmlspecialchars($bi['unit']) ?></td>
                    <td style="padding:8px; border:1px solid #ddd; text-align:right; color:#2e7d32;"><?= number_format($bi['sum_eco'], 2) ?></td>
                    <td style="padding:8px; border:1px solid #ddd; text-align:right; font-weight:bold; color:#6a1b9a;"><?= number_format($bi['sum_biz'] * 0.45, 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <!-- ตาราง Top 5 สมาชิก -->
        <div style="flex:1;">
            <h4 style="color:#333; margin-bottom:10px;">Top 5 สมาชิกรักษ์โลกดีเด่น</h4>
            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                <tr style="background:#fff8e1; color:#e65100; text-align:left;">
                    <th style="padding:8px; border:1px solid #ddd; width:40px; text-align:center;">อันดับ</th>
                    <th style="padding:8px; border:1px solid #ddd;">ชื่อ-นามสกุล</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:right;">แต้มสะสม</th>
                </tr>
                <?php foreach ($top_users as $idx => $tu): ?>
                <tr>
                    <td style="padding:8px; border:1px solid #ddd; text-align:center; font-weight:bold;"><?= $idx + 1 ?></td>
                    <td style="padding:8px; border:1px solid #ddd;"><?= htmlspecialchars($tu['fullname']) ?></td>
                    <td style="padding:8px; border:1px solid #ddd; text-align:right; font-weight:bold; color:#2e7d32;"><?= number_format($tu['points'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

    </div>
</div>
