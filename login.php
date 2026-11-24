<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

if (($_GET['action'] ?? '') === 'logout') {
    logout();
    header('Location: ' . SITE_URL . '/');
    exit;
}

$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim(is_string($_POST['username'] ?? null) ? $_POST['username'] : '');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'เซสชันหมดอายุ กรุณาลองเข้าสู่ระบบอีกครั้ง';
    } elseif ($username === '' || $password === '') {
        $error = 'กรุณากรอกชื่อผู้ใช้หรืออีเมลและรหัสผ่าน';
    } else {
        $result = login($username, $password);
        if ($result['success']) {
            $redirectUrl = $_SESSION['redirect_url'] ?? '';
            unset($_SESSION['redirect_url']);
            $redirectPath = parse_url($redirectUrl, PHP_URL_PATH);
            $sitePath = rtrim((string) parse_url(SITE_URL, PHP_URL_PATH), '/');

            if (is_string($redirectPath) && $sitePath !== '' && strpos($redirectPath, $sitePath . '/') === 0) {
                header('Location: ' . $redirectUrl);
            } else {
                header('Location: ' . SITE_URL . '/products.php');
            }
            exit;
        }
        $error = $result['message'];
    }
}

$pageTitle = 'เข้าสู่ระบบ';
include __DIR__ . '/includes/header.php';
?>

<section class="form-page">
    <div class="container">
        <div class="form-container">
            <header class="form-header">
                <h1>เข้าสู่ระบบ</h1>
                <p>เข้าสู่ระบบก่อนยืนยันคำสั่งซื้อ</p>
            </header>
            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?= sanitize($error) ?></div>
            <?php endif; ?>
            <form method="post" action="<?= SITE_URL ?>/login.php">
                <input type="hidden" name="csrf_token" value="<?= sanitize(getCsrfToken()) ?>">
                <div class="form-group">
                    <label for="username">ชื่อผู้ใช้หรืออีเมล</label>
                    <input class="form-control" id="username" name="username" type="text"
                           autocomplete="username" value="<?= sanitize($username) ?>" required autofocus>
                </div>
                <div class="form-group">
                    <label for="password">รหัสผ่าน</label>
                    <input class="form-control" id="password" name="password" type="password"
                           autocomplete="current-password" required>
                </div>
                <button class="btn btn-primary btn-lg btn-block" type="submit">เข้าสู่ระบบ</button>
            </form>
            <p class="form-footer">ยังไม่มีบัญชี? <a href="<?= SITE_URL ?>/register.php">สมัครสมาชิก</a></p>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
