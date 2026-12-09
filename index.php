<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'หน้าแรก';
$bodyClass = 'home-page';
$pageStylesheet = 'home.css';
// ภาพพระเอกของหน้าแรก: เฉาก๊วยถ้วยดั้งเดิม วางบนเขียงไม้ (แรงบันดาลใจจากสไตล์ AUBE)
$heroDish = 'product-1.jpg';
$hasHeroDish = is_file(__DIR__ . '/assets/images/products/' . $heroDish);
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

<section class="home-hero" aria-labelledby="homeHeroTitle">
    <div class="home-hero-meta home-hero-meta--top">
        <span>เฉาก๊วยสมุนไพร · นครปฐม</span>
        <span>สูตรดั้งเดิม ทำสดใหม่ทุกวัน</span>
    </div>

    <div class="home-hero-stage" aria-hidden="true">
        <div class="home-hero-board"></div>
        <div class="home-hero-dish">
            <?php if ($hasHeroDish): ?>
                <img src="<?= SITE_URL ?>/assets/images/products/<?= rawurlencode($heroDish) ?>"
                     alt="" fetchpriority="high" width="1408" height="768">
            <?php endif; ?>
        </div>
        <span class="home-hero-crumb c1"></span>
        <span class="home-hero-crumb c2"></span>
        <span class="home-hero-crumb c3"></span>
        <span class="home-hero-crumb c4"></span>
        <span class="home-hero-crumb c5"></span>
        <span class="home-hero-leaf l1"></span>
        <span class="home-hero-leaf l2"></span>
    </div>

    <div class="home-hero-copy">
        <h1 id="homeHeroTitle">
            <span class="home-hero-line">ความเย็นเริ่มต้น</span>
            <span class="home-hero-line home-hero-line--soft">จากถ้วยเล็ก ๆ</span>
        </h1>
        <p class="home-hero-description">เฉาก๊วยเนื้อนุ่ม หอมสมุนไพร ราดน้ำเชื่อมเย็นฉ่ำ<br class="home-br-desktop">แก้ร้อนใน ดับกระหาย สั่งง่ายส่งถึงมือ</p>
        <a class="home-hero-cta" href="<?= SITE_URL ?>/products.php">
            เลือกเมนูที่ชอบ <span aria-hidden="true">↗</span>
        </a>
    </div>

    <div class="home-hero-meta home-hero-meta--bottom">
        <span>จัดส่ง <?= sanitize(DELIVERY_DAYS) ?> · <?= sanitize(DELIVERY_HOURS) ?></span>
        <a href="#our-story">เลื่อนลงเพื่อรู้จักเรา <span aria-hidden="true">↓</span></a>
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
