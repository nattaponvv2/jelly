<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'หน้าแรก';
$bodyClass = 'home-page sketchbook-page';
$pageStylesheet = 'sketchbook.css';

// สมุดเมนู: หน้าคู่แรกเป็นปกและสารบัญ ที่เหลือเป็นเมนูละหนึ่งคู่หน้า (สูงสุด 12 เมนู)
$bookItems = fetchAll(
    "SELECT p.id, p.name, p.description, p.price, p.image, c.name AS category_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1
     ORDER BY c.sort_order, c.id, p.id
     LIMIT 12"
);
$activeCount = fetchOne("SELECT COUNT(*) AS n FROM products WHERE is_active = 1");
$hasMoreItems = $activeCount && (int) $activeCount['n'] > count($bookItems);

$sbItems = [];
foreach ($bookItems as $item) {
    $file = basename((string) ($item['image'] ?? ''));
    $hasImage = $file !== '' && is_file(__DIR__ . '/assets/images/products/' . $file);
    $sbItems[] = [
        'id' => (int) $item['id'],
        'name' => $item['name'],
        'category' => $item['category_name'],
        'description' => (string) ($item['description'] ?? ''),
        'price' => (float) $item['price'],
        // ใช้พาธแบบสัมพัทธ์ ให้รูปมาจากโดเมนเดียวกับหน้าเว็บเสมอ (canvas จะได้ส่งออกภาพได้)
        'image' => $hasImage ? 'assets/images/products/' . rawurlencode($file) : null,
        'href' => SITE_URL . '/product-detail.php?id=' . (int) $item['id'],
    ];
}

$heroImage = 'grass-jelly-hero.jpg';
$sbData = [
    'shopName' => SITE_NAME,
    'tagline' => SITE_TAGLINE,
    'coverTitle' => 'สมุดเมนู · ' . SITE_NAME,
    'coverNote' => 'ทำสดใหม่ทุกวัน · นครปฐม',
    'coverCta' => 'ดูเมนูทั้งหมด →',
    'itemCta' => 'ดูรายละเอียดและสั่ง →',
    // จอสัมผัสไม่มีแว่นขยาย (ต้นฉบับซ่อนไว้) จึงแนะนำปุ่มซูมแทน
    'hintTouch' => 'ปัดหน้ากระดาษเพื่อพลิก · กดปุ่มซูมเพื่อดูใกล้ ๆ',
    'menuUrl' => SITE_URL . '/products.php',
    'items' => $sbItems,
    'art' => [
        'botanyL' => 'assets/sketchbook/botany-left.png',
        'botanyR' => 'assets/sketchbook/botany-right.png',
        'hero' => is_file(__DIR__ . '/assets/images/hero/' . $heroImage) ? 'assets/images/hero/' . $heroImage : null,
    ],
];
$sbJson = json_encode(
    $sbData,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
$sbJsVersion = (string) filemtime(__DIR__ . '/assets/js/sketchbook.js');

include __DIR__ . '/includes/header.php';
?>

<section id="sketchbook" class="hero" aria-labelledby="heroTitle">
    <img class="botany l" src="<?= SITE_URL ?>/assets/sketchbook/botany-left.png" alt="" aria-hidden="true">
    <img class="botany r" src="<?= SITE_URL ?>/assets/sketchbook/botany-right.png" alt="" aria-hidden="true">

    <h1 class="hero-title" id="heroTitle"><?= sanitize(SITE_NAME) ?> — <?= sanitize(SITE_TAGLINE) ?></h1>
    <p class="hero-kicker">เฉาก๊วยสมุนไพร / ทำสดใหม่ทุกวัน / สั่งออนไลน์ ส่งถึงมือ @ นครปฐม</p>

    <div class="sb-wrap" id="sbWrap">
        <svg width="0" height="0" style="position:absolute" aria-hidden="true">
            <filter id="sb-mblur-1"><feGaussianBlur stdDeviation="5 0"/></filter>
            <filter id="sb-mblur-2"><feGaussianBlur stdDeviation="14 0"/></filter>
        </svg>
        <div class="sb-stage" id="sbStage">
            <button class="sb-arrow left" id="sbLeft" type="button" aria-label="หน้าก่อนหน้า">
                <svg viewBox="0 0 14 44" width="14" height="44" fill="none" aria-hidden="true"><polyline points="11,3 3,22 11,41" stroke="currentColor" stroke-width="1.1" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
            <div class="sb-3d" id="sb3d">
                <div class="sb-tilt" id="sbTilt">
                    <div class="sb-cast ambient" aria-hidden="true"></div>
                    <div class="sb-cast contact" aria-hidden="true"></div>
                    <div class="sb-cast hair" aria-hidden="true"></div>
                    <div class="sb-book" id="sbBook"></div>
                </div>
                <div class="zoomwrap" id="zoomWrap" aria-hidden="true"><div class="zoominner" id="zoomInner"></div></div>
                <div class="loupe" id="loupe"><span class="grip"></span><span class="ring"><span class="lens" id="loupeLens"><span class="mag" id="loupeMag"></span></span></span></div>
            </div>
            <button class="sb-arrow right" id="sbRight" type="button" aria-label="หน้าถัดไป">
                <svg viewBox="0 0 14 44" width="14" height="44" fill="none" aria-hidden="true"><polyline points="3,3 11,22 3,41" stroke="currentColor" stroke-width="1.1" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </button>
        </div>
        <div class="sb-captions" id="sbCaptions" aria-live="polite"></div>
        <a class="sb-cta" id="sbCta" href="<?= SITE_URL ?>/products.php"><span class="price"></span><span class="label">ดูเมนูทั้งหมด →</span></a>
        <div class="sb-tools" role="group" aria-label="ปุ่มควบคุมการดู">
            <button class="tool" id="zOut" type="button" aria-label="ซูมออก"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><circle cx="8.6" cy="8.6" r="5.6"/><path d="M12.8 12.8 17.4 17.4M6.2 8.6h4.8"/></svg></button>
            <span class="zoom-read" id="zRead">100%</span>
            <button class="tool" id="zIn" type="button" aria-label="ซูมเข้า"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><circle cx="8.6" cy="8.6" r="5.6"/><path d="M12.8 12.8 17.4 17.4M6.2 8.6h4.8M8.6 6.2v4.8"/></svg></button>
            <span class="tool-sep" aria-hidden="true"></span>
            <button class="tool" id="loupeBtn" type="button" aria-label="แว่นขยาย" aria-pressed="true"><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><circle cx="8.8" cy="8.8" r="5.8"/><path d="M13 13l4.4 4.4"/><path d="M6.4 7.2a3.2 3.2 0 0 1 2.4-1.4" opacity=".55"/></svg></button>
        </div>
        <p class="sb-hint" id="sbHint">ลากหน้ากระดาษเพื่อพลิก · ลากแว่นขยายไปส่องเมนู</p>
    </div>

    <button class="hero-down" id="heroDown" type="button" aria-label="เลื่อนลงไปอ่านเกี่ยวกับร้าน">
        <svg viewBox="0 0 44 22" width="34" height="17" fill="none" aria-hidden="true">
            <polyline points="3,3 22,11 41,3" stroke="currentColor" stroke-width="1.1" stroke-linecap="round" stroke-linejoin="round"/>
            <polyline points="3,11 22,19 41,11" stroke="currentColor" stroke-width="1.1" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
    </button>
</section>

<div class="rule" aria-hidden="true"></div>

<section id="about" class="about">
    <div>
        <p class="section-label">เกี่ยวกับร้าน</p>
        <p class="bio"><?= sanitize(SITE_NAME) ?>ขายเฉาก๊วยสมุนไพรพื้นบ้านที่คนไทยคุ้นเคย มีทั้งเฉาก๊วยถ้วย น้ำเฉาก๊วย และเฉาก๊วยกล่องใหญ่ ทำสดใหม่ทุกวัน ช่วยแก้ร้อนใน ดับกระหาย เหมาะกับอากาศเมืองไทย ร้านเกิดจากโครงงานพัฒนากลยุทธ์การขายเฉาก๊วยออนไลน์ของวิทยาลัยอาชีวศึกษานครปฐม เพื่อให้นักเรียน นักศึกษา บุคลากร และคนในพื้นที่สั่งได้ทุกที่ทุกเวลา สมุดเล่มนี้คือเมนูของเรา เปิดดูทีละหน้า ส่องรายละเอียดด้วยแว่นขยาย แล้ว<a class="bio-link" href="<?= SITE_URL ?>/products.php">เลือกเมนูที่ชอบ</a> หรือ<a class="bio-link" href="<?= SITE_URL ?>/about.php">อ่านเรื่องราวของร้าน</a></p>
    </div>
    <img class="bloom" src="<?= SITE_URL ?>/assets/sketchbook/bloom.png" alt="" aria-hidden="true" loading="lazy" decoding="async">
</section>

<div class="rule short" aria-hidden="true"></div>

<section id="plates" class="plates">
    <p class="section-label">สารบัญเมนู</p>
    <ol class="plate-list" id="plateList"></ol>
    <noscript>
        <ul class="plate-list">
            <?php foreach ($sbItems as $i => $item): ?>
                <li><a class="plate" href="<?= sanitize($item['href']) ?>"><span class="n"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span><span class="t"><?= sanitize($item['name']) ?></span><span class="p"><?= sanitize($item['category']) ?> <b><?= formatPrice($item['price']) ?></b></span></a></li>
            <?php endforeach; ?>
        </ul>
    </noscript>
    <p class="plates-more"><a class="bio-link" href="<?= SITE_URL ?>/products.php"><?= $hasMoreItems ? 'ดูเมนูทั้งหมด' : 'ไปหน้าเมนูเพื่อสั่งซื้อ' ?> →</a></p>
</section>

<div class="rule short" aria-hidden="true"></div>

<section class="howto" aria-labelledby="howtoTitle">
    <p class="section-label" id="howtoTitle">วิธีสั่ง</p>
    <ol class="howto-list">
        <li>
            <span class="n">01</span>
            <h3>เลือกเมนูใส่ตะกร้า</h3>
            <p>เลือกถ้วย เครื่องดื่ม หรือชุดปาร์ตี้ ปรับจำนวนได้ตามต้องการ</p>
        </li>
        <li>
            <span class="n">02</span>
            <h3>ชำระเงินแล้วแนบสลิป</h3>
            <p>จ่ายผ่านพร้อมเพย์หรือโอนเข้าบัญชีร้าน แล้วอัปโหลดสลิปในหน้าชำระเงิน</p>
        </li>
        <li>
            <span class="n">03</span>
            <h3>ติดตามจนถึงมือ</h3>
            <p>ดูสถานะได้ตลอด ตั้งแต่ร้านตรวจสลิป เตรียมของ จนส่งถึงมือ (รอบส่ง <?= sanitize(DELIVERY_DAYS) ?> · <?= sanitize(DELIVERY_HOURS) ?>)</p>
        </li>
    </ol>
</section>

<script type="application/json" id="sbData"><?= $sbJson ?></script>
<script src="<?= SITE_URL ?>/assets/js/sketchbook.js?v=<?= $sbJsVersion ?>"></script>

<?php include __DIR__ . '/includes/footer.php'; ?>
