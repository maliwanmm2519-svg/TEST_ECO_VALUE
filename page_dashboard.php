<?php // TITLE: ภาพรวมส่วนตัว (Dashboard) ?>
<?php
// 1. ดึงยอดรวมน้ำหนักขยะ (กก.) และจำนวนครั้งที่นำขยะมาส่ง (ถ้าเป็น user ดูของตัวเอง, ถ้า admin/boss ดูรวมทั้งร้าน)
if ($role === 'user') {
    $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(weight_kg), 0) AS kg, COALESCE(SUM(total_points), 0) AS pts FROM records WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $sum = $stmt->fetch();
} else {
    $sum = $pdo->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(weight_kg), 0) AS kg, COALESCE(SUM(total_points), 0) AS pts FROM records")->fetch();
}

// 2. คำนวณระดับขั้นสมาชิกรักษ์โลกตามยอดน้ำหนักขยะสะสม (กก.)
$tier_name  = "🌱 สมาชิกเริ่มต้นรักษ์โลก";
$tier_color = "#2e7d32";
if ($sum['kg'] >= 100) {
    $tier_name  = "🏆 ฮีโร่พิทักษ์สิ่งแวดล้อม (ระดับสูงสุด)";
    $tier_color = "#e65100";
} elseif ($sum['kg'] >= 30) {
    $tier_name  = "🌿 นักอนุรักษ์สิ่งแวดล้อมระดับกลาง";
    $tier_color = "#1565c0";
}

// 3. ดึงข้อมูลน้ำหนักขยะแยกตามประเภท เพื่อเอาไปวาดกราฟแท่ง Pure CSS
if ($role === 'user') {
    $stmt_c = $pdo->prepare("SELECT i.title, COALESCE(SUM(r.weight_kg), 0) AS val FROM items i LEFT JOIN records r ON i.id = r.item_id AND r.user_id = ? GROUP BY i.id ORDER BY val DESC");
    $stmt_c->execute([$user_id]);
} else {
    $stmt_c = $pdo->query("SELECT i.title, COALESCE(SUM(r.weight_kg), 0) AS val FROM items i LEFT JOIN records r ON i.id = r.item_id GROUP BY i.id ORDER BY val DESC");
}
$chart_data = $stmt_c->fetchAll();

// หาค่าสูงสุดเพื่อคำนวณสัดส่วนเปอร์เซ็นต์ความยาวแท่งกราฟ
$max_val = 0;
foreach ($chart_data as $c) {
    if ($c['val'] > $max_val) $max_val = $c['val'];
}

// 4. ดึงประวัติการทำรายการล่าสุด 5 รายการ
if ($role === 'user') {
    $stmt_r = $pdo->prepare("SELECT r.*, i.title FROM records r JOIN items i ON r.item_id = i.id WHERE r.user_id = ? ORDER BY r.id DESC LIMIT 5");
    $stmt_r->execute([$user_id]);
} else {
    $stmt_r = $pdo->query("SELECT r.*, i.title FROM records r JOIN items i ON r.item_id = i.id ORDER BY r.id DESC LIMIT 5");
}
$recent_list = $stmt_r->fetchAll();
?>
<div class="card">
    <!-- แถบต้อนรับและระดับสมาชิก -->
    <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #eee; padding-bottom:15px; margin-bottom:20px;">
        <div>
            <h3 style="color:#2e7d32;">สวัสดี, <?= htmlspecialchars($fullname) ?></h3>
            <div style="margin-top:6px;">
                <span style="background:#f1f8e9; color:<?= $tier_color ?>; border:1px solid #c5e1a5; padding:3px 10px; border-radius:12px; font-size:12px; font-weight:bold;">
                    <?= $tier_name ?>
                </span>
                <span style="font-size:12px; color:#666; margin-left:8px;">ข้อมูล ณ วันที่ <?= date('d/m/Y H:i') ?> น.</span>
            </div>
        </div>
        <div class="no-print" style="display:flex; gap:8px;">
            <?php if ($role === 'user'): ?>
                <a href="index.php?page=promotions" style="background:#ef6c00; color:#fff; text-decoration:none; padding:9px 15px; border-radius:4px; font-size:13px; font-weight:bold;">🎁 แลกของรางวัล</a>
            <?php endif; ?>
            <button onclick="window.print()" style="background:#455a64; color:#fff; border:none; padding:9px 15px; border-radius:4px; font-size:13px; cursor:pointer;">🖨️ ปริ้นสรุปผล</button>
        </div>
    </div>

    <!-- กล่องตัวเลขสรุป 3 ด้าน -->
    <div style="display:flex; gap:15px; margin-bottom:25px;">
        <div style="flex:1; background:#e8f5e9; padding:18px; border-radius:6px; border-left:5px solid #2e7d32;">
            <div style="font-size:12px; color:#555; font-weight:bold;"><?= ($role === 'user') ? 'แต้มสะสมคงเหลือปัจจุบัน' : 'แต้มสะสมรวมที่จ่ายออก' ?></div>
            <div style="font-size:26px; font-weight:bold; color:#2e7d32; margin:6px 0;"><?= ($role === 'user') ? number_format($points, 2) : number_format($sum['pts'], 2) ?></div>
            <div style="font-size:11px; color:#666;">แต้มพร้อมใช้แลกของรางวัล</div>
        </div>

        <div style="flex:1; background:#e3f2fd; padding:18px; border-radius:6px; border-left:5px solid #1565c0;">
            <div style="font-size:12px; color:#555; font-weight:bold;">ปริมาณขยะรีไซเคิลสะสม</div>
            <div style="font-size:26px; font-weight:bold; color:#1565c0; margin:6px 0;"><?= number_format($sum['kg'], 2) ?> <span style="font-size:15px;">กก.</span></div>
            <div style="font-size:11px; color:#666;">ช่วยลดขยะฝังกลบสู่สิ่งแวดล้อม</div>
        </div>

        <div style="flex:1; background:#fff8e1; padding:18px; border-radius:6px; border-left:5px solid #f57f17;">
            <div style="font-size:12px; color:#555; font-weight:bold;">จำนวนครั้งที่นำขยะมาส่ง</div>
            <div style="font-size:26px; font-weight:bold; color:#e65100; margin:6px 0;"><?= number_format($sum['cnt']) ?> <span style="font-size:15px;">ครั้ง</span></div>
            <div style="font-size:11px; color:#666;">บันทึกเข้าระบบหน้าร้านเรียบร้อย</div>
        </div>
    </div>

    <!-- แบ่ง 2 คอลัมน์: ซ้ายกราฟแท่ง / ขวาความเคลื่อนไหวล่าสุด -->
    <div style="display:flex; gap:20px;">
        <div style="flex:1; background:#fafafa; padding:18px; border:1px solid #e0e0e0; border-radius:6px;">
            <h4 style="color:#333; margin-bottom:15px; font-size:14px;">ปริมาณขยะแยกตามประเภท (กก.)</h4>
            <?php if (count($chart_data) === 0): ?>
                <p style="color:#888; font-size:13px;">ยังไม่มีข้อมูลสถิติ</p>
            <?php else: ?>
                <?php foreach ($chart_data as $row): ?>
                    <?php 
                        $percent = ($max_val > 0) ? round(($row['val'] / $max_val) * 100) : 0;
                        $bar_w = ($percent > 0) ? $percent : 2;
                    ?>
                    <div style="margin-bottom:12px;">
                        <div style="display:flex; justify-content:space-between; font-size:13px; margin-bottom:4px;">
                            <strong><?= htmlspecialchars($row['title']) ?></strong>
                            <span style="color:#2e7d32; font-weight:bold;"><?= number_format($row['val'], 2) ?> กก.</span>
                        </div>
                        <div style="width:100%; background:#e0e0e0; height:14px; border-radius:4px; overflow:hidden;">
                            <div style="width:<?= $bar_w ?>%; background:#2e7d32; height:100%;"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div style="flex:1; background:#fafafa; padding:18px; border:1px solid #e0e0e0; border-radius:6px;">
            <h4 style="color:#333; margin-bottom:15px; font-size:14px;">รายการล่าสุด 5 รายการ</h4>
            <table style="width:100%; border-collapse:collapse; font-size:13px; background:#fff;">
                <tr style="background:#e8f5e9; color:#2e7d32; text-align:left;">
                    <th style="padding:8px; border:1px solid #ddd;">ประเภทขยะ</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:right;">น้ำหนัก</th>
                    <th style="padding:8px; border:1px solid #ddd; text-align:right;">แต้มที่ได้</th>
                </tr>
                <?php if (count($recent_list) === 0): ?>
                    <tr><td colspan="3" style="padding:15px; text-align:center; color:#888; border:1px solid #ddd;">ยังไม่มีรายการ</td></tr>
                <?php else: ?>
                    <?php foreach ($recent_list as $rl): ?>
                    <tr>
                        <td style="padding:8px; border:1px solid #ddd; font-weight:bold;"><?= htmlspecialchars($rl['title']) ?></td>
                        <td style="padding:8px; border:1px solid #ddd; text-align:right;"><?= number_format($rl['weight_kg'], 2) ?> กก.</td>
                        <td style="padding:8px; border:1px solid #ddd; text-align:right; color:#2e7d32; font-weight:bold;">+<?= number_format($rl['total_points'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>
