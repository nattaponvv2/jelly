<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'หน้าแรก';
$bodyClass = 'home-page';
$pageStylesheet = 'home.css';
$heroImage = 'grass-jelly-hero.jpg';
$heroImagePath = __DIR__ . '/assets/images/hero/' . $heroImage;
$hasHeroImage = is_file($heroImagePath);
$heroVideo = 'hero-video.mp4';
$heroVideoPath = __DIR__ . '/assets/videos/' . $heroVideo;
$hasHeroVideo = is_file($heroVideoPath);
$products = fetchAll(
    "SELECT p.*, c.name AS category_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1
     ORDER BY p.id
     LIMIT 6"
);
$featuredProducts = $products;
$bestSellingProducts = fetchAll(
    "SELECT p.*, c.name AS category_name, COALESCE(s.sold_quantity, 0) AS sold_quantity
     FROM products p
     JOIN categories c ON c.id = p.category_id
     LEFT JOIN (
         SELECT oi.product_id, SUM(oi.quantity) AS sold_quantity
         FROM order_items oi
         JOIN orders o ON o.id = oi.order_id
         WHERE o.status = 'completed'
         GROUP BY oi.product_id
     ) s ON s.product_id = p.id
     WHERE p.is_active = 1
     ORDER BY sold_quantity DESC, p.id
     LIMIT 3"
);
$hasSalesHistory = !empty($bestSellingProducts) && (int) $bestSellingProducts[0]['sold_quantity'] > 0;

if (!$hasSalesHistory) {
    $bestSellingProducts = fetchAll(
        "SELECT p.*, c.name AS category_name, 0 AS sold_quantity
         FROM categories c
         JOIN products p ON p.category_id = c.id
             AND p.is_active = 1
             AND p.id = (
                 SELECT MIN(p2.id)
                 FROM products p2
                 WHERE p2.category_id = c.id AND p2.is_active = 1
             )
         ORDER BY c.sort_order, c.id
         LIMIT 3"
    );
}
$toppingProduct = fetchOne(
    "SELECT p.*, c.name AS category_name
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.name LIKE ?
     ORDER BY p.id
     LIMIT 1",
    ['%ท็อปปิ้ง%']
);

include __DIR__ . '/includes/header.php';
?>

<section class="home-hero">
    <div class="home-hero-inner">
        <div class="home-hero-copy">
            <p class="home-eyebrow">เฉาก๊วยสมุนไพร · นครปฐม</p>
            <h1>เย็นชื่นใจ<br>ในแบบที่คุ้นเคย</h1>
            <p class="home-hero-description">เฉาก๊วยเนื้อนุ่ม หอมเย็น เลือกอร่อยได้ทั้งถ้วยดั้งเดิม เครื่องดื่ม และท็อปปิงที่ชอบ</p>
            <div class="home-hero-actions">
                <a class="home-hero-cta" href="<?= SITE_URL ?>/products.php">
                    เลือกเมนูที่ชอบ <span aria-hidden="true">→</span>
                </a>
                <span class="home-hero-note">ทำสดใหม่ทุกวัน<br>จากร้านในนครปฐม</span>
            </div>
        </div>
        <figure class="home-hero-photo">
            <?php if ($hasHeroVideo): ?>
                <video id="heroVideo" class="home-hero-video" autoplay loop muted playsinline poster="<?= $hasHeroImage ? SITE_URL . '/assets/images/hero/' . rawurlencode($heroImage) : '' ?>">
                    <source src="<?= SITE_URL ?>/assets/videos/hero-video.mp4" type="video/mp4">
                    <source src="<?= SITE_URL ?>/assets/videos/<?= rawurlencode('ขอเป็นวิดีโอ_dc87933a.mp4') ?>" type="video/mp4">
                    <?php if ($hasHeroImage): ?>
                        <img src="<?= SITE_URL ?>/assets/images/hero/<?= rawurlencode($heroImage) ?>"
                             alt="เครื่องดื่มเย็นใส่วุ้นเฉาก๊วย">
                    <?php endif; ?>
                </video>
                <div class="hero-video-controls" aria-label="แถบควบคุมวิดีโอ">
                    <button type="button" class="hero-video-btn" id="heroPlayPauseBtn" aria-label="หยุดวิดีโอ" title="หยุด/เล่นวิดีโอ">
                        <span class="icon-pause" aria-hidden="true">⏸</span>
                        <span class="icon-play" aria-hidden="true" style="display:none;">▶</span>
                    </button>
                    <button type="button" class="hero-video-btn" id="heroMuteBtn" aria-label="เปิดเสียง" title="เปิด/ปิดเสียง">
                        <span class="icon-muted" aria-hidden="true">🔇</span>
                        <span class="icon-unmuted" aria-hidden="true" style="display:none;">🔊</span>
                    </button>
                </div>
            <?php elseif ($hasHeroImage): ?>
                <img src="<?= SITE_URL ?>/assets/images/hero/<?= rawurlencode($heroImage) ?>"
                     alt="เครื่องดื่มเย็นใส่วุ้นสีเขียว" fetchpriority="high">
            <?php else: ?>
                <div class="home-photo-fallback" aria-hidden="true"></div>
            <?php endif; ?>
        </figure>
    </div>
</section>

<section class="section home-story" id="our-story">
    <div class="container">
        <div class="home-story-grid">
            <div class="home-story-heading">
                <p class="home-kicker">รสชาติจากนครปฐม</p>
                <h2>ของหวานเย็น ๆ<br>ที่กินได้ทุกวัน</h2>
            </div>
            <div class="home-story-copy">
                <p>เลือกความอร่อยได้ตามใจ ทั้งเฉาก๊วยสูตรดั้งเดิม น้ำเฉาก๊วยเย็น ๆ หรือเพิ่มท็อปปิงให้เต็มถ้วย</p>
                <div class="home-story-details">
                    <span>สูตรดั้งเดิม</span>
                    <span>ทำสดใหม่ทุกวัน</span>
                    <span>นครปฐม</span>
                </div>
                <a class="home-text-link" href="<?= SITE_URL ?>/about.php">รู้จักร้านของเรา <span aria-hidden="true">→</span></a>
            </div>
        </div>
    </div>
</section>

<section class="section home-bestsellers">
    <div class="container">
        <div class="home-section-heading">
            <div>
                <p class="home-kicker"><?= $hasSalesHistory ? 'จากยอดขายจริง' : 'เมนูแนะนำ' ?></p>
                <h2><?= $hasSalesHistory ? 'เมนูขายดีของร้าน' : 'เริ่มต้นลองเมนูของเรา' ?></h2>
                <p>
                    <?= $hasSalesHistory
                        ? 'เมนูที่ลูกค้าสั่งมากที่สุด เรียงตามจำนวนที่ขายได้'
                        : 'เลือกชิมเมนูเด่นจากแต่ละหมวดของร้าน' ?>
                </p>
            </div>
            <a class="home-text-link" href="<?= SITE_URL ?>/products.php">ดูเมนูทั้งหมด <span aria-hidden="true">→</span></a>
        </div>

        <?php if (empty($bestSellingProducts)): ?>
            <p class="text-center">ยังไม่มีสินค้าในขณะนี้</p>
        <?php else: ?>
            <?php
            $products = $bestSellingProducts;
            include __DIR__ . '/includes/product-masonry.php';
            $products = $featuredProducts;
            ?>
        <?php endif; ?>
    </div>
</section>

<?php if ($toppingProduct): ?>
    <section class="section home-toppings" aria-labelledby="homeToppingsTitle">
        <div class="container">
            <div class="home-toppings-layout">
                <div class="home-toppings-copy">
                    <p class="home-kicker">เพิ่มสัมผัสให้อร่อยครบขึ้น</p>
                    <h2 id="homeToppingsTitle">เฉาก๊วยกับเครื่องเคียงที่เข้ากัน</h2>
                    <p>ถ้าอยากลองความอร่อยหลายแบบในถ้วยเดียว เมนูท็อปปิ้งมิกซ์เป็นอีกตัวเลือกที่น่าลอง</p>
                </div>
                <a class="home-toppings-card"
                   href="<?= SITE_URL ?>/product-detail.php?id=<?= (int) $toppingProduct['id'] ?>">
                    <span class="home-toppings-category"><?= sanitize($toppingProduct['category_name']) ?></span>
                    <span class="home-toppings-name"><?= sanitize($toppingProduct['name']) ?></span>
                    <span class="home-toppings-description"><?= sanitize($toppingProduct['description'] ?? '') ?></span>
                    <span class="home-toppings-footer">
                        <strong><?= formatPrice($toppingProduct['price']) ?></strong>
                        <span>ดูรายละเอียด <span aria-hidden="true">→</span></span>
                    </span>
                </a>
            </div>
        </div>
    </section>
<?php endif; ?>

<section class="section home-products">
    <div class="container">
        <div class="home-section-heading">
            <div>
                <p class="home-kicker">เมนูประจำร้าน</p>
                <h2>เลือกอร่อยได้ตามชอบ</h2>
                <p>เฉาก๊วยถ้วย เครื่องดื่ม และท็อปปิงหลากหลาย</p>
            </div>
            <a class="home-text-link" href="<?= SITE_URL ?>/products.php">ดูเมนูทั้งหมด <span aria-hidden="true">→</span></a>
        </div>

        <?php if (empty($products)): ?>
            <p class="text-center">ยังไม่มีสินค้าในขณะนี้</p>
        <?php else: ?>
            <?php include __DIR__ . '/includes/product-masonry.php'; ?>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
