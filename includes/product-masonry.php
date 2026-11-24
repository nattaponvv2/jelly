<div class="masonry-products" data-masonry-products role="list">
    <?php foreach ($products as $index => $product): ?>
        <?php
        $imageName = basename((string) ($product['image'] ?? ''));
        $imagePath = __DIR__ . '/../assets/images/products/' . $imageName;
        $hasImage = $imageName !== '' && is_file($imagePath);
        $tileSizes = ['tall', 'regular', 'compact'];
        $tileSize = $tileSizes[$index % count($tileSizes)];
        $productUrl = SITE_URL . '/product-detail.php?id=' . (int) $product['id'];
        ?>
        <a class="masonry-product<?= $hasImage ? ' has-image' : ' no-image' ?>"
           href="<?= $productUrl ?>"
           role="listitem"
           data-masonry-item
           data-placeholder-size="<?= $tileSize ?>"
           aria-label="<?= sanitize($product['name']) ?>, <?= formatPrice($product['price']) ?>">
            <?php if (!empty($product['sold_quantity']) && (int) $product['sold_quantity'] > 0): ?>
                <span class="masonry-product__badge">ขายแล้ว <?= number_format((int) $product['sold_quantity']) ?> ชิ้น</span>
            <?php endif; ?>
            <?php if ($hasImage): ?>
                <img class="masonry-product__image"
                     src="<?= SITE_URL ?>/assets/images/products/<?= rawurlencode($imageName) ?>"
                     alt="<?= sanitize($product['name']) ?>"
                     loading="lazy"
                     decoding="async">
                <span class="masonry-product__caption">
                    <span class="masonry-product__category"><?= sanitize($product['category_name']) ?></span>
                    <span class="masonry-product__name"><?= sanitize($product['name']) ?></span>
                    <span class="masonry-product__description"><?= sanitize($product['description'] ?? '') ?></span>
                    <span class="masonry-product__details">
                        <strong><?= formatPrice($product['price']) ?></strong>
                        <span>ดูรายละเอียด <span aria-hidden="true">→</span></span>
                    </span>
                </span>
            <?php else: ?>
                <span class="masonry-product__text">
                    <span class="masonry-product__category"><?= sanitize($product['category_name']) ?></span>
                    <span class="masonry-product__name"><?= sanitize($product['name']) ?></span>
                    <span class="masonry-product__description"><?= sanitize($product['description'] ?? '') ?></span>
                    <span class="masonry-product__details">
                        <strong><?= formatPrice($product['price']) ?></strong>
                        <span>ดูรายละเอียด <span aria-hidden="true">→</span></span>
                    </span>
                </span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>
