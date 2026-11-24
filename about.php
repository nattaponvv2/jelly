<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'เกี่ยวกับเรา';
include __DIR__ . '/includes/header.php';
?>

<section class="about-hero">
    <div class="container">
        <h1>เรื่องราวของร้านเฉาก๊วยออนไลน์</h1>
        <p>ช่องทางออนไลน์สำหรับนำเสนอเมนูเฉาก๊วยและอำนวยความสะดวกในการเลือกชมสินค้า</p>
    </div>
</section>

<section class="section">
    <div class="container story-grid">
        <div class="story-image" role="img" aria-label="ภาพประกอบเมนูเฉาก๊วย">🍮</div>
        <div class="story-content">
            <h2>ที่มาของโครงงาน</h2>
            <p>โครงงานนี้จัดทำขึ้นเพื่อศึกษาและพัฒนาช่องทางจำหน่ายเฉาก๊วยผ่านเว็บไซต์ ให้ลูกค้าสามารถดูข้อมูลสินค้าได้สะดวกขึ้น</p>
            <p>เว็บไซต์พัฒนาด้วย PHP, HTML, CSS และ MySQL โดยเริ่มจากแสดงรายการสินค้าและข้อมูลร้าน ก่อนต่อยอดระบบสั่งซื้อในขั้นตอนถัดไป</p>
            <p>โครงงานดำเนินงานโดยอ้างอิงบริบทของวิทยาลัยอาชีวศึกษานครปฐมและพื้นที่จัดส่งโดยรอบ</p>
        </div>
    </div>
</section>

<section class="section" style="background-color: var(--color-bg-alt);">
    <div class="container">
        <h2 class="section-title">สิ่งที่ลูกค้าสามารถทำได้</h2>
        <p class="section-subtitle">หน้าเว็บส่วนนี้พร้อมให้ทดลองชมรายการสินค้า</p>
        <div class="about-features">
            <article class="about-feature">
                <div class="icon" aria-hidden="true">📋</div>
                <h3>ดูรายการสินค้า</h3>
                <p>เลือกกรองเมนูตามหมวดหมู่และดูรายละเอียดสินค้าได้</p>
            </article>
            <article class="about-feature">
                <div class="icon" aria-hidden="true">🥤</div>
                <h3>เลือกชมหลายเมนู</h3>
                <p>มีเมนูเฉาก๊วยถ้วย เครื่องดื่ม และเฉาก๊วยแบบกล่อง</p>
            </article>
            <article class="about-feature">
                <div class="icon" aria-hidden="true">🧑‍💻</div>
                <h3>พัฒนาต่อเป็นลำดับ</h3>
                <p>ระบบตะกร้า สั่งซื้อ และชำระเงินเป็นงานในเฟสถัดไป</p>
            </article>
        </div>
        <p class="text-center" style="margin-top: 2rem;">
            <a class="btn btn-primary" href="<?= SITE_URL ?>/products.php">เลือกชมสินค้า</a>
        </p>
    </div>
</section>

<section class="section">
    <div class="container text-center">
        <h2 class="section-title">ติดต่อร้าน</h2>
        <p><?= sanitize(CONTACT_ADDRESS) ?></p>
        <p>โทรศัพท์: <?= sanitize(CONTACT_PHONE) ?> · Line: <?= sanitize(CONTACT_LINE) ?></p>
        <p>เวลาจัดส่ง <?= sanitize(DELIVERY_DAYS) ?> เวลา <?= sanitize(DELIVERY_HOURS) ?></p>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
