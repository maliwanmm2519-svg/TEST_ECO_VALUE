<?php // TITLE: เช็กเรตแต้มรับซื้อขยะ (กก.) ?>
<?php
// รับคำค้นหาจากช่อง Search
$search = trim($_GET['search'] ?? '');

// กรองเฉพาะรายการที่อยู่ในช่วงวันเวลาเปิดแสดงผล (start_date <= ปัจจุบัน <= end_date)
$stmt = $pdo->prepare("SELECT * FROM items 
                       WHERE (title LIKE ? OR detail LIKE ?) 
                       AND (start_date IS NULL OR start_date <= NOW()) 
                       AND (end_date IS NULL OR end_date >= NOW()) 
                       ORDER BY point_rate DESC");
$stmt->execute(["%$search%", "%$search%"]);
$items = $stmt->fetchAll();
?>

<div class="card">
    <h3 style="color:#2e7d32; margin-bottom:5px;">อัตราแลกแต้มรับซื้อขยะหน้าร้าน (หน่วย: กิโลกรัม)</h3>
    <p style="font-size:13px; color:#666; margin-bottom:15px;">คัดแยกขยะตามประเภทด้านล่าง แล้วนำมาชั่งรับแต้มได้ที่จุดบริการหน้าร้าน</p>

    <!-- ช่องค้นหาประเภทขยะ -->
    <form method="GET" style="display:flex; gap:10px; margin-bottom:20px;">
        <input type="hidden" name="page" value="items">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="ค้นหาชื่อประเภทขยะ..." style="flex:1; padding:9px; border:1px solid #ccc; border-radius:4px;">
        <button type="submit" style="background:#2e7d32; color:#fff; border:none; padding:9px 20px; border-radius:4px; font-weight:bold; cursor:pointer;">ค้นหา</button>
    </form>

    <!-- ตารางแสดงอัตราแต้มต่อ กก. -->
    <table style="width:100%; border-collapse:collapse; font-size:14px;">
        <thead>
            <tr style="background:#e8f5e9; color:#2e7d32; text-align:left;">
                <th style="padding:10px; border:1px solid #ddd;">ประเภทขยะ</th>
                <th style="padding:10px; border:1px solid #ddd;">วิธีคัดแยก / รายละเอียด</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right; width:160px;">แต้มที่ได้รับ (ต่อ กก.)</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($items) === 0): ?>
                <tr><td colspan="3" style="padding:20px; text-align:center; color:#888; border:1px solid #ddd;">ไม่พบรายการขยะที่เปิดรับในขณะนี้</td></tr>
            <?php else: ?>
                <?php foreach ($items as $it): ?>
                <tr>
                    <td style="padding:10px; border:1px solid #ddd; font-weight:bold;"><?= htmlspecialchars($it['title']) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; color:#555;"><?= htmlspecialchars($it['detail'] ?: 'คัดแยกให้สะอาดก่อนนำมาส่ง') ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:right; font-weight:bold; color:#2e7d32; font-size:15px;">
                        <?= number_format($it['point_rate'], 2) ?> แต้ม / กก.
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
