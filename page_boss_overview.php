<?php // TITLE: ภาพรวมธุรกิจ (เจ้าของร้าน) ?>
<?php
// ตรวจสอบสิทธิ์: ห้ามลูกค้าทั่วไป (user) เข้าดูหน้าผลประกอบการของเจ้าของร้าน
if ($role === 'user') { 
    echo "<div class='card'><h3 style='color:#d32f2f;'>ไม่มีสิทธิ์เข้าถึงหน้าผู้บริหาร</h3></div>"; 
    return; 
}

// 1. สรุปภาพรวมผลประกอบการทั้งร้านจากตาราง records
$total = $pdo->query("SELECT COALESCE(SUM(weight_kg),0) AS kg, COALESCE(SUM(total_buy),0) AS cost, COALESCE(SUM(total_profit),0) AS profit FROM records")->fetch();
$cost    = $total['cost'];            // ต้นทุนรับซื้อขยะรวม (บาท)
$profit  = $total['profit'];          // กำไรส่วนต่างสุทธิ (บาท)
$revenue = $cost + $profit;           // ยอดขายส่งโรงงานรวม (บาท)

// 2. สรุปปริมาณและกำไรแยกตามประเภทขยะแต่ละชนิด
$by_items = $pdo->query("SELECT i.title, COALESCE(SUM(r.weight_kg),0) AS sum_kg, COALESCE(SUM(r.total_buy),0) AS sum_cost, COALESCE(SUM(r.total_profit),0) AS sum_profit 
                         FROM items i LEFT JOIN records r ON i.id = r.item_id 
                         GROUP BY i.id ORDER BY sum_profit DESC")->fetchAll();

// 3. จัดอันดับ Top 5 สมาชิกรักษ์โลกดีเด่น (ดูจากแต้มสะสมสูงสุด)
$top_users = $pdo->query("SELECT fullname, points FROM users WHERE role = 'user' AND status = 'active' ORDER BY points DESC LIMIT 5")->fetchAll();
?>
<div class="card">
    <!-- ส่วนหัวรายงานผู้บริหาร -->
    <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:2px solid #2e7d32; padding-bottom:15px; margin-bottom:20px;">
        <div>
            <h2 style="color:#2e7d32;">Executive Dashboard (สำหรับเจ้าของกิจการ)</h2>
            <p style="font-size:13px; color:#666;">รายงานสรุปผลประกอบการเชิงธุรกิจและปริมาณการรับซื้อขยะรีไซเคิล (ข้อมูล ณ วันที่ <?= date('d/m/Y H:i') ?> น.)</p>
        </div>
        <button onclick="window.print()" class="no-print" style="background:#2e7d32; color:#fff; border:none; padding:10px 18px; border-radius:4px; font-weight:bold; cursor:pointer;">🖨️ ปริ้นรายงานผู้บริหาร A4</button>
    </div>

    <!-- กล่องตัวเลขสรุป 4 ด้าน -->
    <div style="display:flex; gap:15px; margin-bottom:25px;">
        <div style="flex:1; background:#e8f5e9; padding:18px; border-radius:6px; border-left:5px solid #2e7d32;">
            <div style="font-size:12px; color:#555; font-weight:bold;">ปริมาณขยะรวบรวมได้รวม</div>
            <div style="font-size:24px; font-weight:bold; color:#2e7d32; margin:6px 0;"><?= number_format($total['kg'], 2) ?> <span style="font-size:14px;">กก.</span></div>
            <div style="font-size:11px; color:#666;">ช่วยลดขยะสู่สิ่งแวดล้อม</div>
        </div>
        <div style="flex:1; background:#fff3e0; padding:18px; border-radius:6px; border-left:5px solid #ef6c00;">
            <div style="font-size:12px; color:#555; font-weight:bold;">ต้นทุนรับซื้อรวม (Cost)</div>
            <div style="font-size:24px; font-weight:bold; color:#ef6c00; margin:6px 0;"><?= number_format($cost, 2) ?> <span style="font-size:14px;">บ.</span></div>
            <div style="font-size:11px; color:#666;">มูลค่ารับซื้อหน้าเคาน์เตอร์</div>
        </div>
        <div style="flex:1; background:#e3f2fd; padding:18px; border-radius:6px; border-left:5px solid #1565c0;">
            <div style="font-size:12px; color:#555; font-weight:bold;">มูลค่าขายส่งโรงงาน (Revenue)</div>
            <div style="font-size:24px; font-weight:bold; color:#1565c0; margin:6px 0;"><?= number_format($revenue, 2) ?> <span style="font-size:14px;">บ.</span></div>
            <div style="font-size:11px; color:#666;">รายรับรวมจากการขายต่อ</div>
        </div>
        <div style="flex:1; background:#f3e5f5; padding:18px; border-radius:6px; border-left:5px solid #6a1b9a;">
            <div style="font-size:12px; color:#555; font-weight:bold;">กำไรสุทธิเข้ากิจการ (Net Profit)</div>
            <div style="font-size:24px; font-weight:bold; color:#6a1b9a; margin:6px 0;"><?= number_format($profit, 2) ?> <span style="font-size:14px;">บ.</span></div>
            <div style="font-size:11px; color:#666;">กำไรส่วนต่างสุทธิ</div>
        </div>
    </div>

    <!-- ตารางสรุปกำไรแยกตามประเภทขยะ คู่กับ Top 5 สมาชิก -->
    <div style="display:flex; gap:20px;">
        <div style="flex:2;">
            <h4 style="color:#333; margin-bottom:10px;">สรุปปริมาณและกำไรสุทธิแยกตามประเภทขยะ</h4>
            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                <tr style="background:#e8f5e9; color:#2e7d32; text-align:left;">
                    <th style="padding:8px; border:1px solid #ddd;">ประเภทขยะ</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:right;">น้ำหนักรวม (กก.)</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:right;">ต้นทุนซื้อ (บาท)</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:right;">กำไรสุทธิ (บาท)</th>
                </tr>
                <?php foreach ($by_items as $bi): ?>
                <tr>
                    <td style="padding:8px; border:1px solid #ddd; font-weight:bold;"><?= htmlspecialchars($bi['title']) ?></td>
                    <td style="padding:8px; border:1px solid #ddd; text-align:right;"><?= number_format($bi['sum_kg'], 2) ?> กก.</td>
                    <td style="padding:8px; border:1px solid #ddd; text-align:right; color:#ef6c00;"><?= number_format($bi['sum_cost'], 2) ?></td>
                    <td style="padding:8px; border:1px solid #ddd; text-align:right; font-weight:bold; color:#6a1b9a;"><?= number_format($bi['sum_profit'], 2) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <div style="flex:1;">
            <h4 style="color:#333; margin-bottom:10px;">Top 5 สมาชิกรักษ์โลกดีเด่น</h4>
            <table style="width:100%; border-collapse:collapse; font-size:13px;">
                <tr style="background:#fff8e1; color:#e65100; text-align:left;">
                    <th style="padding:8px; border:1px solid #ddd; width:45px; text-align:center;">อันดับ</th>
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
