<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'เกี่ยวกับเรา';
include __DIR__ . '/includes/header.php';
?>

<section class="about-hero">
    <div class="container">
        <h1>เรื่องราวของร้านเฉาก๊วยออนไลน์</h1>
        <p>เฉาก๊วยสมุนไพรพื้นบ้าน แก้ร้อนใน ดับกระหาย สั่งง่ายผ่านเว็บ ส่งถึงมือในนครปฐม</p>
    </div>
</section>

<section class="section">
    <div class="container story-grid">
        <div class="story-image" role="img" aria-label="ภาพประกอบเมนูเฉาก๊วย">🍮</div>
        <div class="story-content">
            <h2>ที่มาของโครงงาน</h2>
            <p>เฉาก๊วยเป็นขนมหวานและเครื่องดื่มสมุนไพรที่คนไทยคุ้นเคย ช่วยแก้ร้อนในและดับกระหาย เหมาะกับอากาศเมืองไทย แต่ร้านเฉาก๊วยดั้งเดิมส่วนใหญ่ยังไม่มีช่องทางขายออนไลน์</p>
            <p>ร้านเฉาก๊วยออนไลน์จึงเกิดขึ้นจากโครงงานพัฒนากลยุทธ์การขายเฉาก๊วยออนไลน์ ของวิทยาลัยอาชีวศึกษานครปฐม เพื่อให้นักเรียน นักศึกษา บุคลากร และคนในพื้นที่สั่งเฉาก๊วยได้ทุกที่ทุกเวลา</p>
            <p>เว็บไซต์พัฒนาด้วย PHP, HTML, CSS และฐานข้อมูล MySQL มีทั้งแคตตาล็อกสินค้า ระบบสั่งซื้อ ชำระเงิน และติดตามสถานะคำสั่งซื้อ</p>
        </div>
    </div>
</section>

<section class="section" style="background-color: var(--color-bg-alt);">
    <div class="container">
        <h2 class="section-title">สิ่งที่ลูกค้าสามารถทำได้</h2>
        <p class="section-subtitle">สั่งเฉาก๊วยได้ครบจบในเว็บเดียว</p>
        <div class="about-features">
            <article class="about-feature">
                <div class="icon" aria-hidden="true">🥤</div>
                <h3>เลือกเมนูที่ชอบ</h3>
                <p>มีทั้งเฉาก๊วยถ้วย น้ำเฉาก๊วย และเฉาก๊วยกล่องใหญ่ กรองตามหมวดหมู่ได้</p>
            </article>
            <article class="about-feature">
                <div class="icon" aria-hidden="true">🛒</div>
                <h3>สั่งและจ่ายออนไลน์</h3>
                <p>ใส่ตะกร้า ยืนยันคำสั่งซื้อ แล้วจ่ายผ่านพร้อมเพย์หรือโอนเงินพร้อมแนบสลิป</p>
            </article>
            <article class="about-feature">
                <div class="icon" aria-hidden="true">📦</div>
                <h3>ติดตามสถานะได้ตลอด</h3>
                <p>ดูได้ว่าออร์เดอร์อยู่ขั้นไหน ตั้งแต่ตรวจสลิป เตรียมสินค้า จนจัดส่งถึงมือ</p>
            </article>
        </div>
        <p class="text-center" style="margin-top: 2rem; display: flex; gap: 0.75rem; justify-content: center; flex-wrap: wrap;">
            <a class="btn btn-primary" href="<?= SITE_URL ?>/products.php">เลือกเมนูเลย</a>
            <a class="btn btn-outline" href="<?= SITE_URL ?>/survey.php">ช่วยประเมินความพึงพอใจ</a>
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
