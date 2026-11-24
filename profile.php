<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
$user = getCurrentUser();
if (!$user) {
    logout();
    header('Location: ' . SITE_URL . '/login.php');
    exit;
}

$pageTitle = 'ข้อมูลบัญชี';
include __DIR__ . '/includes/header.php';
?>

<section class="form-page">
    <div class="container">
        <div class="form-container">
            <header class="form-header">
                <h1>ข้อมูลบัญชี</h1>
                <p>ข้อมูลที่ใช้สำหรับคำสั่งซื้อของคุณ</p>
            </header>
            <dl class="profile-details">
                <dt>ชื่อ-นามสกุล</dt>
                <dd><?= sanitize($user['full_name']) ?></dd>
                <dt>ชื่อผู้ใช้</dt>
                <dd><?= sanitize($user['username']) ?></dd>
                <dt>อีเมล</dt>
                <dd><?= sanitize($user['email']) ?></dd>
                <dt>โทรศัพท์</dt>
                <dd><?= sanitize($user['phone'] ?: '-') ?></dd>
                <dt>ที่อยู่จัดส่ง</dt>
                <dd><?= nl2br(sanitize($user['address'] ?: '-')) ?></dd>
            </dl>
            <a class="btn btn-primary btn-block" href="<?= SITE_URL ?>/order-tracking.php">ดูคำสั่งซื้อของฉัน</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
