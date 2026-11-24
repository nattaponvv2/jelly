<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$formData = [];
foreach (['username', 'email', 'full_name', 'phone', 'address'] as $field) {
    $formData[$field] = is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($formData['username']);
    $email = trim($formData['email']);
    $fullName = trim($formData['full_name']);
    $phone = trim($formData['phone']);
    $address = trim($formData['address']);
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $passwordConfirm = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'เซสชันหมดอายุ กรุณาลองสมัครสมาชิกอีกครั้ง';
    } elseif ($username === '' || $email === '' || $fullName === '' || $password === '') {
        $error = 'กรุณากรอกข้อมูลที่จำเป็นให้ครบ';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'รูปแบบอีเมลไม่ถูกต้อง';
    } elseif ($password !== $passwordConfirm) {
        $error = 'รหัสผ่านและการยืนยันรหัสผ่านไม่ตรงกัน';
    } else {
        $result = register($username, $email, $password, $fullName, $phone, $address);
        if ($result['success']) {
            setFlash('success', 'สมัครสมาชิกสำเร็จ กรุณาเข้าสู่ระบบ');
            header('Location: ' . SITE_URL . '/login.php');
            exit;
        }
        $error = $result['message'];
    }
}

$pageTitle = 'สมัครสมาชิก';
include __DIR__ . '/includes/header.php';
?>

<section class="form-page">
    <div class="container">
        <div class="form-container">
            <header class="form-header">
                <h1>สมัครสมาชิก</h1>
                <p>สร้างบัญชีเพื่อยืนยันและติดตามคำสั่งซื้อ</p>
            </header>
            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?= sanitize($error) ?></div>
            <?php endif; ?>
            <form method="post" action="<?= SITE_URL ?>/register.php">
                <input type="hidden" name="csrf_token" value="<?= sanitize(getCsrfToken()) ?>">
                <div class="form-group">
                    <label for="full_name">ชื่อ-นามสกุล</label>
                    <input class="form-control" id="full_name" name="full_name" type="text"
                           value="<?= sanitize($formData['full_name']) ?>" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label for="username">ชื่อผู้ใช้</label>
                    <input class="form-control" id="username" name="username" type="text"
                           value="<?= sanitize($formData['username']) ?>" maxlength="50"
                           autocomplete="username" required>
                </div>
                <div class="form-group">
                    <label for="email">อีเมล</label>
                    <input class="form-control" id="email" name="email" type="email"
                           value="<?= sanitize($formData['email']) ?>" maxlength="100"
                           autocomplete="email" required>
                </div>
                <div class="form-group">
                    <label for="phone">โทรศัพท์ (ถ้ามี)</label>
                    <input class="form-control" id="phone" name="phone" type="tel"
                           value="<?= sanitize($formData['phone']) ?>" maxlength="15">
                </div>
                <div class="form-group">
                    <label for="address">ที่อยู่จัดส่ง (ถ้ามี)</label>
                    <textarea class="form-control" id="address" name="address" maxlength="4000"><?= sanitize($formData['address']) ?></textarea>
                </div>
                <div class="form-group">
                    <label for="password">รหัสผ่าน (อย่างน้อย 6 ตัวอักษร)</label>
                    <input class="form-control" id="password" name="password" type="password"
                           autocomplete="new-password" required>
                </div>
                <div class="form-group">
                    <label for="password_confirm">ยืนยันรหัสผ่าน</label>
                    <input class="form-control" id="password_confirm" name="password_confirm" type="password"
                           autocomplete="new-password" required>
                </div>
                <button class="btn btn-primary btn-lg btn-block" type="submit">สมัครสมาชิก</button>
            </form>
            <p class="form-footer">มีบัญชีอยู่แล้ว? <a href="<?= SITE_URL ?>/login.php">เข้าสู่ระบบ</a></p>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
