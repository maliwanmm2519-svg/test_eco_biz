<?php // TITLE: ภาพรวมระบบ (Dashboard) ?>
<?php
// 1. ดึงข้อมูลสรุปยอดตามสิทธิ์ของผู้ใช้งาน (เฉพาะรายการที่ status = 'approved')
if ($role === 'user') {
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total_count, COALESCE(SUM(eco_total), 0) AS sum_eco, COALESCE(SUM(biz_total), 0) AS sum_biz FROM records WHERE user_id = ? AND status = 'approved'");
    $stmt->execute([$user_id]);
    $summary = $stmt->fetch();
} else {
    $summary = $pdo->query("SELECT COUNT(*) AS total_count, COALESCE(SUM(eco_total), 0) AS sum_eco, COALESCE(SUM(biz_total), 0) AS sum_biz FROM records WHERE status = 'approved'")->fetch();
}

// คำนวณกำไรสุทธิเชิงธุรกิจ (สมมติส่วนต่างกำไร 35% จากมูลค่าหมุนเวียนทั้งหมด)
$net_profit = $summary['sum_biz'] * 0.35;

// 2. ดึงข้อมูลแยกตามประเภทขยะ/กิจกรรม เพื่อนำมาสร้างกราฟแท่ง Pure CSS
if ($role === 'user') {
    $stmt_chart = $pdo->prepare("SELECT i.title, COALESCE(SUM(r.biz_total), 0) AS val FROM items i LEFT JOIN records r ON i.id = r.item_id AND r.status = 'approved' AND r.user_id = ? GROUP BY i.id ORDER BY val DESC");
    $stmt_chart->execute([$user_id]);
} else {
    $stmt_chart = $pdo->query("SELECT i.title, COALESCE(SUM(r.biz_total), 0) AS val FROM items i LEFT JOIN records r ON i.id = r.item_id AND r.status = 'approved' GROUP BY i.id ORDER BY val DESC");
}
$chart_data = $stmt_chart->fetchAll();

// หาค่าสูงสุดเพื่อใช้คำนวณความยาวแท่งกราฟเป็นเปอร์เซ็นต์ (0-100%)
$max_val = 0;
foreach ($chart_data as $c) {
    if ($c['val'] > $max_val) $max_val = $c['val'];
}
?>

<div class="card">
    <!-- ส่วนหัวรายงาน -->
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; border-bottom:1px solid #eee; padding-bottom:15px;">
        <div>
            <h3 style="color:#2e7d32;">
                <?= ($role === 'user') ? 'สรุปผลงานรักษ์โลกและแต้มสะสมส่วนตัว' : 'Executive Dashboard สรุปภาพรวมสิ่งแวดล้อมและธุรกิจ' ?>
            </h3>
            <p style="font-size:13px; color:#666; margin-top:4px;">ข้อมูลอัปเดตล่าสุด ณ วันที่ <?= date('d/m/Y H:i') ?> น.</p>
        </div>
        <button onclick="window.print()" class="no-print" style="background:#2e7d32; color:#fff; border:none; padding:9px 16px; border-radius:4px; cursor:pointer; font-weight:bold;">พิมพ์รายงาน A4</button>
    </div>

    <!-- กล่องแสดงตัวเลขสรุป 3 ช่อง (KPI Cards) -->
    <div style="display:flex; gap:15px; margin-bottom:25px;">
        
        <div style="flex:1; background:#e8f5e9; padding:20px; border-radius:6px; border-left:5px solid #2e7d32;">
            <div style="font-size:13px; color:#555; font-weight:bold;">ลดมลภาวะ / ปริมาณสะสมรวม</div>
            <div style="font-size:26px; font-weight:bold; color:#2e7d32; margin:8px 0;"><?= number_format($summary['sum_eco'], 2) ?></div>
            <div style="font-size:12px; color:#666;">หน่วยลดผลกระทบสิ่งแวดล้อม</div>
        </div>

        <div style="flex:1; background:#e3f2fd; padding:20px; border-radius:6px; border-left:5px solid #1565c0;">
            <div style="font-size:13px; color:#555; font-weight:bold;">
                <?= ($role === 'user') ? 'แต้มสะสมที่ได้รับทั้งหมด' : 'มูลค่าหมุนเวียนทางธุรกิจรวม' ?>
            </div>
            <div style="font-size:26px; font-weight:bold; color:#1565c0; margin:8px 0;"><?= number_format($summary['sum_biz'], 2) ?></div>
            <div style="font-size:12px; color:#666;"><?= ($role === 'user') ? 'แต้มสะสม (Points)' : 'บาท / แต้มหมุนเวียน' ?></div>
        </div>

        <div style="flex:1; background:#fff8e1; padding:20px; border-radius:6px; border-left:5px solid #f57f17;">
            <div style="font-size:13px; color:#555; font-weight:bold;">
                <?= ($role === 'user') ? 'จำนวนรายการที่อนุมัติแล้ว' : 'ประมาณการกำไรสุทธิ (Net Profit)' ?>
            </div>
            <div style="font-size:26px; font-weight:bold; color:#e65100; margin:8px 0;">
                <?= ($role === 'user') ? number_format($summary['total_count']) : number_format($net_profit, 2) ?>
            </div>
            <div style="font-size:12px; color:#666;"><?= ($role === 'user') ? 'รายการที่สำเร็จ' : 'คำนวณส่วนต่างธุรกิจ 35%' ?></div>
        </div>

    </div>

    <!-- กราฟแท่งเปรียบเทียบด้วย CSS ล้วน (Offline 100%) -->
    <div style="background:#fafafa; padding:20px; border:1px solid #e0e0e0; border-radius:6px;">
        <h4 style="color:#333; margin-bottom:15px;">กราฟเปรียบเทียบมูลค่าธุรกิจแยกตามประเภท (Pure CSS Chart)</h4>
        
        <?php if (count($chart_data) === 0): ?>
            <p style="color:#888; font-size:13px;">ยังไม่มีข้อมูลรายการในระบบ</p>
        <?php else: ?>
            <?php foreach ($chart_data as $row): ?>
                <?php 
                    $percent = ($max_val > 0) ? round(($row['val'] / $max_val) * 100) : 0;
                    $bar_width = ($percent > 0) ? $percent : 2;
                ?>
                <div style="margin-bottom:12px;">
                    <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:4px;">
                        <strong><?= htmlspecialchars($row['title']) ?></strong>
                        <span style="color:#2e7d32; font-weight:bold;"><?= number_format($row['val'], 2) ?> แต้ม/บาท</span>
                    </div>
                    <div style="width:100%; background:#e0e0e0; height:18px; border-radius:4px; overflow:hidden;">
                        <div style="width:<?= $bar_width ?>%; background:#2e7d32; height:100%; transition:0.3s;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
