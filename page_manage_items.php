<?php // TITLE: จัดการประเภทขยะและเรตแต้ม (Admin) ?>
<?php
// ตรวจสอบสิทธิ์: อนุญาตเฉพาะ admin เท่านั้น
if ($role !== 'admin') { 
    echo "<div class='card'><h3 style='color:#d32f2f;'>ไม่มีสิทธิ์เข้าถึงหน้านี้</h3></div>"; 
    return; 
}

// 1. เพิ่มประเภทขยะใหม่ลงตาราง items
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_item'])) {
    $title      = trim($_POST['title']);                // ชื่อประเภทขยะ
    $detail     = trim($_POST['detail']);               // รายละเอียด/วิธีคัดแยก
    $point_rate = (float)$_POST['point_rate'];          // แต้มที่จ่ายให้ลูกค้าต่อ 1 กก.
    $buy_price  = (float)$_POST['buy_price'];           // ต้นทุนรับซื้อ (บาท/กก.)
    $sell_price = (float)$_POST['sell_price'];          // ราคาขายต่อ (บาท/กก.)
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null; // เวลาเปิดแสดงผล
    $end_date   = !empty($_POST['end_date']) ? $_POST['end_date'] : null;     // เวลาปิดแสดงผล

    if ($title !== '') {
        $stmt = $pdo->prepare("INSERT INTO items (title, detail, point_rate, buy_price, sell_price, start_date, end_date, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$title, $detail, $point_rate, $buy_price, $sell_price, $start_date, $end_date, $user_id]);
        echo "<script>alert('เพิ่มประเภทขยะเรียบร้อยแล้ว'); location.href='index.php?page=manage_items';</script>"; 
        exit();
    }
}

// 2. แก้ไขข้อมูลและอัตราแต้มต่อ กก. ของประเภทขยะเดิม
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_item'])) {
    $id         = (int)$_POST['id'];
    $title      = trim($_POST['title']);
    $detail     = trim($_POST['detail']);
    $point_rate = (float)$_POST['point_rate'];
    $buy_price  = (float)$_POST['buy_price'];
    $sell_price = (float)$_POST['sell_price'];
    $start_date = !empty($_POST['start_date']) ? $_POST['start_date'] : null;
    $end_date   = !empty($_POST['end_date']) ? $_POST['end_date'] : null;

    $stmt = $pdo->prepare("UPDATE items SET title=?, detail=?, point_rate=?, buy_price=?, sell_price=?, start_date=?, end_date=? WHERE id=?");
    $stmt->execute([$title, $detail, $point_rate, $buy_price, $sell_price, $start_date, $end_date, $id]);
    echo "<script>alert('อัปเดตเรตแต้มและข้อมูลขยะเรียบร้อยแล้ว'); location.href='index.php?page=manage_items';</script>"; 
    exit();
}

// 3. ลบประเภทขยะออกจากระบบ
if (isset($_GET['del'])) {
    $pdo->prepare("DELETE FROM items WHERE id = ?")->execute([(int)$_GET['del']]);
    echo "<script>location.href='index.php?page=manage_items';</script>"; 
    exit();
}

// ดึงข้อมูลเดิมมาใส่ในฟอร์มกรณีแอดมินกดปุ่ม "แก้ไข"
$edit_data = null;
if (isset($_GET['edit_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ?");
    $stmt->execute([(int)$_GET['edit_id']]);
    $edit_data = $stmt->fetch();
}

// ดึงรายการประเภทขยะทั้งหมดมาแสดงในตาราง
$items = $pdo->query("SELECT * FROM items ORDER BY id DESC")->fetchAll();
?>
<div class="card">
    <h3 style="color:#2e7d32; margin-bottom:5px;">จัดการประเภทขยะและกำหนดเรตแต้ม (หน่วย: กก.)</h3>
    <p style="font-size:13px; color:#666; margin-bottom:20px;">เพิ่ม แก้ไขอัตราแต้มต่อกิโลกรัม ราคาซื้อ-ขาย และตั้งวันเวลาเปิด-ปิดการรับซื้อ</p>

    <!-- ฟอร์มเพิ่ม หรือ แก้ไขประเภทขยะ -->
    <form method="POST" style="background:<?= $edit_data ? '#fff8e1' : '#f9fbf9' ?>; padding:18px; border:1px solid <?= $edit_data ? '#ffe082' : '#c8e6c9' ?>; border-radius:6px; margin-bottom:25px;">
        <div style="font-weight:bold; color:<?= $edit_data ? '#ef6c00' : '#2e7d32' ?>; margin-bottom:12px; font-size:14px;">
            <?= $edit_data ? '✏️ แก้ไขประเภทขยะ: ' . htmlspecialchars($edit_data['title']) : '+ เพิ่มประเภทขยะรับซื้อใหม่' ?>
        </div>

        <?php if ($edit_data): ?>
            <input type="hidden" name="id" value="<?= $edit_data['id'] ?>">
        <?php endif; ?>

        <!-- แถวที่ 1: ชื่อขยะ, แต้มต่อ กก., ต้นทุนซื้อ, ราคาขายต่อ -->
        <div style="display:flex; gap:10px; margin-bottom:10px;">
            <div style="flex:2.5;">
                <label style="font-size:12px; font-weight:bold;">ชื่อประเภทขยะ*</label>
                <input type="text" name="title" value="<?= htmlspecialchars($edit_data['title'] ?? '') ?>" placeholder="เช่น ขวดพลาสติกใส PET" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
            </div>
            <div style="flex:1;">
                <label style="font-size:12px; font-weight:bold; color:#2e7d32;">แต้มลูกค้า/กก.*</label>
                <input type="number" step="0.01" name="point_rate" value="<?= $edit_data['point_rate'] ?? '' ?>" placeholder="เช่น 10" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
            </div>
            <div style="flex:1;">
                <label style="font-size:12px; font-weight:bold;">ต้นทุนซื้อ/กก.*</label>
                <input type="number" step="0.01" name="buy_price" value="<?= $edit_data['buy_price'] ?? '' ?>" placeholder="บาท" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
            </div>
            <div style="flex:1;">
                <label style="font-size:12px; font-weight:bold;">ราคาขายต่อ/กก.*</label>
                <input type="number" step="0.01" name="sell_price" value="<?= $edit_data['sell_price'] ?? '' ?>" placeholder="บาท" required style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
            </div>
        </div>

        <!-- แถวที่ 2: รายละเอียด/วิธีคัดแยก และ วันเวลาเปิด-ปิด -->
        <div style="display:flex; gap:10px; align-items:flex-end;">
            <div style="flex:2;">
                <label style="font-size:12px; font-weight:bold;">วิธีคัดแยก / รายละเอียด</label>
                <input type="text" name="detail" value="<?= htmlspecialchars($edit_data['detail'] ?? '') ?>" placeholder="เช่น แกะฉลากและบีบแบนก่อนนำมาส่ง" style="width:100%; padding:8px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
            </div>
            <div style="flex:1.2;">
                <label style="font-size:12px; font-weight:bold;">วันเวลาเปิดแสดงผล</label>
                <input type="datetime-local" name="start_date" value="<?= ($edit_data && $edit_data['start_date']) ? date('Y-m-d\TH:i', strtotime($edit_data['start_date'])) : '' ?>" style="width:100%; padding:7px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
            </div>
            <div style="flex:1.2;">
                <label style="font-size:12px; font-weight:bold;">วันเวลาปิดแสดงผล</label>
                <input type="datetime-local" name="end_date" value="<?= ($edit_data && $edit_data['end_date']) ? date('Y-m-d\TH:i', strtotime($edit_data['end_date'])) : '' ?>" style="width:100%; padding:7px; border:1px solid #ccc; border-radius:4px; margin-top:4px;">
            </div>
            <div>
                <?php if ($edit_data): ?>
                    <button type="submit" name="edit_item" style="background:#ef6c00; color:#fff; border:none; padding:9px 16px; border-radius:4px; font-weight:bold; cursor:pointer;">บันทึกแก้ไข</button>
                    <a href="index.php?page=manage_items" style="background:#757575; color:#fff; text-decoration:none; padding:9px 12px; border-radius:4px; font-size:13px; display:inline-block;">ยกเลิก</a>
                <?php else: ?>
                    <button type="submit" name="add_item" style="background:#2e7d32; color:#fff; border:none; padding:9px 20px; border-radius:4px; font-weight:bold; cursor:pointer;">+ เพิ่มรายการ</button>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <!-- ตารางแสดงรายการประเภทขยะทั้งหมดของ Admin -->
    <table style="width:100%; border-collapse:collapse; font-size:14px;">
        <thead>
            <tr style="background:#e8f5e9; color:#2e7d32; text-align:left;">
                <th style="padding:10px; border:1px solid #ddd;">ประเภทขยะ</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">แต้ม/กก.</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:right;">ซื้อ / ขายต่อ (บาท)</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:center;">ช่วงเวลาเปิด-ปิด</th>
                <th style="padding:10px; border:1px solid #ddd; text-align:center; width:140px;">จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($items) === 0): ?>
                <tr><td colspan="5" style="padding:20px; text-align:center; color:#888; border:1px solid #ddd;">ยังไม่มีประเภทขยะในระบบ</td></tr>
            <?php else: ?>
                <?php foreach ($items as $it): ?>
                <tr>
                    <td style="padding:10px; border:1px solid #ddd;">
                        <strong><?= htmlspecialchars($it['title']) ?></strong>
                        <div style="font-size:12px; color:#666;"><?= htmlspecialchars($it['detail'] ?: '-') ?></div>
                    </td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:right; font-weight:bold; color:#2e7d32;"><?= number_format($it['point_rate'], 2) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:right;"><?= number_format($it['buy_price'], 2) ?> / <?= number_format($it['sell_price'], 2) ?></td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:center; font-size:12px; color:#555;">
                        <?= $it['start_date'] ? date('d/m/y H:i', strtotime($it['start_date'])) : 'ตลอดเวลา' ?> - 
                        <?= $it['end_date'] ? date('d/m/y H:i', strtotime($it['end_date'])) : 'ไม่กำหนด' ?>
                    </td>
                    <td style="padding:10px; border:1px solid #ddd; text-align:center;">
                        <a href="index.php?page=manage_items&edit_id=<?= $it['id'] ?>" style="background:#0288d1; color:#fff; padding:4px 10px; text-decoration:none; border-radius:4px; font-size:12px;">แก้ไข</a>
                        <a href="index.php?page=manage_items&del=<?= $it['id'] ?>" onclick="return confirm('ลบรายการนี้?')" style="background:#d32f2f; color:#fff; padding:4px 10px; text-decoration:none; border-radius:4px; font-size:12px;">ลบ</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
