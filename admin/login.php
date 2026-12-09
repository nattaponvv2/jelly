<?php
/**
 * หน้าเข้าสู่ระบบสำหรับผู้ดูแลระบบ
 * ร้านเฉาก๊วยออนไลน์
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (($_GET['action'] ?? '') === 'logout') {
    logout();
    header('Location: login.php');
    exit;
}

// ถ้าล็อกอินเป็น admin อยู่แล้ว → redirect ไปหน้า dashboard
if (isAdmin()) {
    header('Location: index.php');
    exit;
}

$error = '';

// จัดการฟอร์ม login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
    } else {
        $result = login($username, $password);

        if ($result['success']) {
            // ตรวจสอบว่าเป็น admin หรือไม่
            if (isAdmin()) {
                header('Location: index.php');
                exit;
            } else {
                // ไม่ใช่ admin → logout แล้วแจ้งเตือน
                logout();
                // เริ่ม session ใหม่หลัง logout
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $error = 'คุณไม่มีสิทธิ์เข้าถึงหน้าผู้ดูแลระบบ';
            }
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ - ระบบจัดการ | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css?v=20261125">
</head>
<body>
    <div class="login-wrapper">
        <div class="login-box">
            <!-- หัวข้อ -->
            <h1>🌿 <?= SITE_NAME ?></h1>
            <p class="subtitle">ระบบจัดการร้านค้า (Admin Panel)</p>

            <!-- แสดงข้อผิดพลาด -->
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?= sanitize($error) ?>
                    <button class="alert-close" onclick="this.parentElement.remove()">×</button>
                </div>
            <?php endif; ?>

            <!-- ฟอร์ม Login -->
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">ชื่อผู้ใช้หรืออีเมล</label>
                    <input type="text" id="username" name="username" class="form-control"
                           placeholder="กรอกชื่อผู้ใช้หรืออีเมล"
                           value="<?= sanitize($_POST['username'] ?? '') ?>"
                           required autofocus>
                </div>

                <div class="form-group">
                    <label for="password">รหัสผ่าน</label>
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="กรอกรหัสผ่าน"
                           required>
                </div>

                <button type="submit" class="btn btn-primary btn-lg">เข้าสู่ระบบ</button>
            </form>

            <!-- ลิงก์กลับหน้าเว็บ -->
            <p style="text-align:center; margin-top:24px; font-size:13px;">
                <a href="<?= SITE_URL ?>" style="color:#2D5016;">← กลับหน้าเว็บไซต์</a>
            </p>
        </div>
    </div>
</body>
</html>
