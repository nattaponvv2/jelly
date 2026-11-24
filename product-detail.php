<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$productId = $productId && $productId > 0 ? $productId : 0;
$product = $productId > 0
    ? fetchOne(
        "SELECT p.*, c.name AS category_name
         FROM products p
         JOIN categories c ON c.id = p.category_id
         WHERE p.id = ? AND p.is_active = 1",
        [$productId]
    )
    : false;

if (!$product) {
    http_response_code(404);
}

$relatedProducts = $product
    ? fetchAll(
        "SELECT p.*, c.name AS category_name
         FROM products p
         JOIN categories c ON c.id = p.category_id
         WHERE p.category_id = ? AND p.is_active = 1 AND p.id != ?
         ORDER BY p.id
         LIMIT 3",
        [$product['category_id'], $productId]
    )
    : [];

$pageTitle = $product ? $product['name'] : 'ไม่พบสินค้า';
include __DIR__ . '/includes/header.php';
?>

<section class="product-detail">
    <div class="container">
        <?php if (!$product): ?>
            <div class="empty-state text-center">
                <div class="icon" aria-hidden="true">🔎</div>
                <h1>ไม่พบสินค้าที่ต้องการ</h1>
                <p>สินค้าอาจถูกปิดการแสดงผลหรือลบออกแล้ว</p>
                <a class="btn btn-primary" href="<?= SITE_URL ?>/products.php">กลับไปหน้าสินค้า</a>
            </div>
        <?php else: ?>
            <?php
            $imageName = basename((string) ($product['image'] ?? ''));
            $imagePath = __DIR__ . '/assets/images/products/' . $imageName;
            $hasImage = $imageName !== '' && is_file($imagePath);
            ?>
            <nav class="breadcrumb" aria-label="เส้นทางนำทาง">
                <a href="<?= SITE_URL ?>/">หน้าแรก</a>
                <span aria-hidden="true"> / </span>
                <a href="<?= SITE_URL ?>/products.php">สินค้า</a>
                <span aria-hidden="true"> / </span>
                <span><?= sanitize($product['name']) ?></span>
            </nav>

            <div class="product-detail-grid">
                <div class="product-detail-image">
                    <?php if ($hasImage): ?>
                        <img src="<?= SITE_URL ?>/assets/images/products/<?= rawurlencode($imageName) ?>"
                             alt="<?= sanitize($product['name']) ?>">
                    <?php else: ?>
                        <span aria-hidden="true" style="display:grid;place-items:center;width:100%;height:100%;">🍮</span>
                    <?php endif; ?>
                </div>
                <div class="product-detail-info">
                    <p class="product-detail-category"><?= sanitize($product['category_name']) ?></p>
                    <h1><?= sanitize($product['name']) ?></h1>
                    <p class="product-detail-price"><?= formatPrice($product['price']) ?></p>
                    <div class="product-detail-desc">
                        <p><?= nl2br(sanitize($product['description'] ?? 'ไม่มีรายละเอียดสินค้า')) ?></p>
                    </div>
                    <p>สถานะสินค้า:
                        <strong><?= (int) $product['stock'] > 0 ? 'พร้อมจำหน่าย' : 'สินค้าหมด' ?></strong>
                    </p>
                    <div class="product-detail-actions">
                        <?php if ((int) $product['stock'] > 0): ?>
                            <form method="post" action="<?= SITE_URL ?>/cart.php" class="add-to-cart-form">
                                <input type="hidden" name="csrf_token" value="<?= sanitize(getCsrfToken()) ?>">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                                <label for="quantity">จำนวน</label>
                                <div class="quantity-stepper">
                                    <button type="button" class="qty-btn" data-action="decrease" aria-label="ลดจำนวน">−</button>
                                    <input type="number" id="quantity" name="quantity" class="qty-input" value="1" min="1"
                                           max="<?= (int) $product['stock'] ?>" required>
                                    <button type="button" class="qty-btn" data-action="increase" aria-label="เพิ่มจำนวน">+</button>
                                </div>
                                <button class="btn btn-primary" type="submit">เพิ่มลงตะกร้า</button>
                            </form>
                        <?php endif; ?>
                        <a class="btn btn-primary" href="<?= SITE_URL ?>/products.php?category=<?= (int) $product['category_id'] ?>">
                            ดูสินค้าในหมวดเดียวกัน
                        </a>
                        <a class="btn btn-outline" href="<?= SITE_URL ?>/products.php">กลับไปเลือกสินค้า</a>
                    </div>
                </div>
            </div>

            <?php if (!empty($relatedProducts)): ?>
                <section class="section">
                    <h2 class="section-title">สินค้าในหมวดเดียวกัน</h2>
                    <div class="product-grid">
                        <?php foreach ($relatedProducts as $related): ?>
                            <?php
                            $relatedImageName = basename((string) ($related['image'] ?? ''));
                            $relatedImagePath = __DIR__ . '/assets/images/products/' . $relatedImageName;
                            $hasRelatedImage = $relatedImageName !== '' && is_file($relatedImagePath);
                            ?>
                            <article class="product-card">
                                <a class="product-card-image" href="<?= SITE_URL ?>/product-detail.php?id=<?= (int) $related['id'] ?>">
                                    <?php if ($hasRelatedImage): ?>
                                        <img src="<?= SITE_URL ?>/assets/images/products/<?= rawurlencode($relatedImageName) ?>"
                                             alt="<?= sanitize($related['name']) ?>" loading="lazy">
                                    <?php else: ?>
                                        <span aria-hidden="true" style="position:absolute;inset:0;display:grid;place-items:center;font-size:5rem;">🍮</span>
                                    <?php endif; ?>
                                </a>
                                <div class="product-card-body">
                                    <span class="product-card-category"><?= sanitize($related['category_name']) ?></span>
                                    <h3 class="product-card-name">
                                        <a href="<?= SITE_URL ?>/product-detail.php?id=<?= (int) $related['id'] ?>">
                                            <?= sanitize($related['name']) ?>
                                        </a>
                                    </h3>
                                    <div class="product-card-footer">
                                        <strong class="product-card-price"><?= formatPrice($related['price']) ?></strong>
                                        <a class="product-card-btn" href="<?= SITE_URL ?>/product-detail.php?id=<?= (int) $related['id'] ?>">
                                            ดูรายละเอียด
                                        </a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
