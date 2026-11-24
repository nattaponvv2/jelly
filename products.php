<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

$categories = fetchAll("SELECT id, name FROM categories ORDER BY sort_order, name");
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
$categoryId = $categoryId && $categoryId > 0 ? $categoryId : 0;

if ($categoryId > 0) {
    $selectedCategory = fetchOne("SELECT id FROM categories WHERE id = ?", [$categoryId]);
    if (!$selectedCategory) {
        $categoryId = 0;
    }
}

$sql = "SELECT p.*, c.name AS category_name
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE p.is_active = 1";
$params = [];

if ($categoryId > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $categoryId;
}

$sql .= " ORDER BY c.sort_order, p.id";
$products = fetchAll($sql, $params);
$pageTitle = 'สินค้าทั้งหมด';

include __DIR__ . '/includes/header.php';
?>

<section class="section masonry-catalog">
    <div class="container">
        <header class="page-header text-center">
            <h1>สินค้าของเรา</h1>
            <p>เลือกชมเฉาก๊วยถ้วย เครื่องดื่ม และชุดเฉาก๊วย</p>
        </header>

        <nav class="category-filter" aria-label="กรองสินค้าตามหมวดหมู่">
            <a class="filter-btn <?= $categoryId === 0 ? 'active' : '' ?>"
               href="<?= SITE_URL ?>/products.php"
               <?= $categoryId === 0 ? 'aria-current="page"' : '' ?>>ทั้งหมด</a>
            <?php foreach ($categories as $category): ?>
                <a class="filter-btn <?= $categoryId === (int) $category['id'] ? 'active' : '' ?>"
                   href="<?= SITE_URL ?>/products.php?category=<?= (int) $category['id'] ?>"
                   <?= $categoryId === (int) $category['id'] ? 'aria-current="page"' : '' ?>>
                    <?= sanitize($category['name']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if (empty($products)): ?>
            <p class="text-center">ไม่พบสินค้าในหมวดหมู่นี้</p>
        <?php else: ?>
            <?php include __DIR__ . '/includes/product-masonry.php'; ?>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
