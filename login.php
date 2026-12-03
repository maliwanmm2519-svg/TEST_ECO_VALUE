<?php
session_start();
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$err = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] === 'pending') {
            $err = "บัญชีของคุณอยู่ระหว่างรอผู้ดูแลระบบอนุมัติ";
        } elseif ($user['status'] === 'suspended') {
            $err = "บัญชีของคุณถูกระงับการใช้งานชั่วคราว กรุณาติดต่อผู้ดูแลระบบ";
        } else {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['fullname'] = $user['fullname'];
            $_SESSION['role']     = $user['role'];
            header("Location: index.php");
            exit();
        }
    } else {
        $err = "ชื่อผู้ใช้งานหรือรหัสผ่านไม่ถูกต้อง";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>เข้าสู่ระบบ - ECO Value Platform</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: Tahoma, sans-serif; }
        body { background: #f4f7f6; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .box { background: #fff; width: 380px; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); border-top: 4px solid #2e7d32; }
        h2 { color: #2e7d32; margin-bottom: 5px; text-align: center; }
        p.sub { font-size: 13px; color: #666; text-align: center; margin-bottom: 20px; }
        label { display: block; font-size: 13px; font-weight: bold; margin-bottom: 5px; color: #333; }
        input { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; margin-bottom: 15px; font-size: 14px; }
        button { width: 100%; background: #2e7d32; color: #fff; border: none; padding: 11px; border-radius: 4px; font-size: 15px; font-weight: bold; cursor: pointer; }
        .err { background: #ffebee; color: #c62828; padding: 10px; border-radius: 4px; font-size: 13px; margin-bottom: 15px; }
        .links { text-align: center; margin-top: 15px; font-size: 13px; line-height: 1.8; }
        .links a { color: #2e7d32; text-decoration: none; font-weight: bold; }
    </style>
</head>
<body>
<div class="box">
    <h2>เข้าสู่ระบบ</h2>
    <p class="sub">ECO Value Platform</p>
    <?php if ($err): ?><div class="err"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <form method="POST">
        <label>ชื่อผู้ใช้งาน (Username)</label>
        <input type="text" name="username" required>

        <label>รหัสผ่าน (Password)</label>
        <input type="password" name="password" required>

        <button type="submit">เข้าสู่ระบบ</button>
    </form>
    <div class="links">
        <a href="register.php">สมัครสมาชิกใหม่</a> | <a href="forgot.php">ลืมรหัสผ่าน?</a><br>
        <a href="homepage.php" style="color:#666; font-weight:normal;">← กลับหน้าหลัก</a>
    </div>
</div>
</body>
</html>
