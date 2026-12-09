<?php
/**
 * จัดการสินค้า (Admin Products CRUD)
 * ร้านเฉาก๊วยออนไลน์
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

// Handle Actions (Toggle status / Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'เซสชันหมดอายุ กรุณาลองใหม่อีกครั้ง');
        header('Location: ' . SITE_URL . '/admin/products.php');
        exit;
    }

    $action = $_POST['action'] ?? '';
    $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);

    if ($productId && $productId > 0) {
        $product = fetchOne("SELECT * FROM products WHERE id = ?", [$productId]);
        if (!$product) {
            setFlash('error', 'ไม่พบสินค้ารายการนี้');
            header('Location: ' . SITE_URL . '/admin/products.php');
            exit;
        }

        if ($action === 'toggle_status') {
            $newStatus = $product['is_active'] ? 0 : 1;
            query("UPDATE products SET is_active = ? WHERE id = ?", [$newStatus, $productId]);
            $statusMsg = $newStatus ? 'เปิดจำหน่ายสินค้าแล้ว' : 'ปิดการจำหน่ายสินค้าแล้ว';
            setFlash('success', $statusMsg . ' (' . sanitize($product['name']) . ')');
        } elseif ($action === 'delete') {
            // ตรวจสอบว่าสินค้ามีใน order_items หรือไม่
            $orderCount = fetchOne("SELECT COUNT(*) AS c FROM order_items WHERE product_id = ?", [$productId])['c'];
            if ($orderCount > 0) {
                // มีประวัติในออร์เดอร์ ปิดการขายแทนการลบ
                query("UPDATE products SET is_active = 0 WHERE id = ?", [$productId]);
                setFlash('warning', 'สินค้านี้มีประวัติการสั่งซื้อแล้ว ' . $orderCount . ' รายการ จึงเปลี่ยนเป็น "ปิดการขาย" แทนการลบเพื่อรักษาประวัติการสั่งซื้อ');
            } else {
                // ลบไฟล์รูปถ้ามี
                if (!empty($product['image'])) {
                    $imgPath = PRODUCT_IMG_DIR . $product['image'];
                    if (file_exists($imgPath)) {
                        @unlink($imgPath);
                    }
                }
                query("DELETE FROM products WHERE id = ?", [$productId]);
                setFlash('success', 'ลบสินค้า "' . sanitize($product['name']) . '" เรียบร้อยแล้ว');
            }
        }
    }

    header('Location: ' . SITE_URL . '/admin/products.php');
    exit;
}

// Filters & Search
$categoryId = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT);
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$statusFilter = is_string($_GET['status'] ?? null) ? trim($_GET['status']) : '';

$categories = fetchAll("SELECT * FROM categories ORDER BY sort_order ASC, name ASC");

$sql = "SELECT p.*, c.name AS category_name 
        FROM products p 
        LEFT JOIN categories c ON c.id = p.category_id";
$params = [];
$conditions = [];

if ($categoryId && $categoryId > 0) {
    $conditions[] = "p.category_id = ?";
    $params[] = $categoryId;
}

if ($statusFilter === 'active') {
    $conditions[] = "p.is_active = 1";
} elseif ($statusFilter === 'inactive') {
    $conditions[] = "p.is_active = 0";
}

if ($search !== '') {
    $conditions[] = "(p.name LIKE ? OR p.description LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(' AND ', $conditions);
}

$sql .= " ORDER BY p.id DESC";
$products = fetchAll($sql, $params);

$totalCount = fetchOne("SELECT COUNT(*) AS c FROM products")['c'];
$activeCount = fetchOne("SELECT COUNT(*) AS c FROM products WHERE is_active = 1")['c'];
$lowStockCount = fetchOne("SELECT COUNT(*) AS c FROM products WHERE stock <= 10")['c'];

$currentPage = 'products';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการสินค้า | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css?v=20261125">
    <style>
        .filter-bar {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            align-items: center;
        }
        .filter-bar input,
        .filter-bar select {
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            background: #fff;
        }
        .product-thumb {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #eee;
            background: #fafafa;
            display: block;
        }
        .stock-pill {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
        }
        .stock-normal { background: #e8f5e9; color: #2e7d32; }
        .stock-low { background: #fff3e0; color: #e65100; }
        .stock-out { background: #ffebee; color: #c62828; }
        .stat-banner-mini {
            display: flex;
            gap: 16px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .stat-item {
            background: #fff;
            padding: 12px 18px;
            border: 1px solid #e0e0e0;
            border-radius: 4px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .stat-item strong {
            font-size: 18px;
            color: #418613;
        }
    </style>
</head>
<body>
<div class="admin-wrapper">
    <?php include __DIR__ . '/_sidebar.php'; ?>

    <div class="admin-content">
        <div class="admin-topbar">
            <h1>🍵 จัดการสินค้า</h1>
            <div class="user-info">สวัสดี, <?= sanitize($_SESSION['full_name'] ?? $_SESSION['username']) ?></div>
        </div>

        <div class="content-body">
            <?= displayFlash() ?>

            <!-- Mini Stats Bar -->
            <div class="stat-banner-mini">
                <div class="stat-item">
                    <span>สินค้าทั้งหมด:</span>
                    <strong><?= (int) $totalCount ?></strong> รายการ
                </div>
                <div class="stat-item">
                    <span>เปิดจำหน่าย:</span>
                    <strong style="color: #2e7d32;"><?= (int) $activeCount ?></strong> รายการ
                </div>
                <?php if ($lowStockCount > 0): ?>
                    <div class="stat-item" style="border-left: 4px solid #e65100;">
                        <span>⚠️ สต็อกใกล้หมด (≤ 10):</span>
                        <strong style="color: #e65100;"><?= (int) $lowStockCount ?></strong> รายการ
                    </div>
                <?php endif; ?>
            </div>

            <!-- Action & Search Bar -->
            <div class="card" style="margin-bottom: 20px;">
                <div class="card-body" style="padding: 16px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 14px;">
                        <!-- Filter Form -->
                        <form method="GET" action="<?= SITE_URL ?>/admin/products.php" class="filter-bar" style="margin-bottom: 0;">
                            <input type="text" name="q" value="<?= sanitize($search) ?>" placeholder="ค้นหาชื่อสินค้า..." style="min-width: 220px;">
                            
                            <select name="category_id" onchange="this.form.submit()">
                                <option value="">หมวดหมู่ทั้งหมด</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int) $cat['id'] ?>" <?= $categoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                                        <?= sanitize($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <select name="status" onchange="this.form.submit()">
                                <option value="">สถานะทั้งหมด</option>
                                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>เปิดขาย</option>
                                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>ปิดการขาย</option>
                            </select>

                            <button type="submit" class="btn btn-primary btn-sm">กรอง</button>
                            <?php if ($search !== '' || $categoryId || $statusFilter !== ''): ?>
                                <a href="<?= SITE_URL ?>/admin/products.php" class="btn btn-secondary btn-sm">ล้างค่า</a>
                            <?php endif; ?>
                        </form>

                        <!-- Add Product Button -->
                        <a href="<?= SITE_URL ?>/admin/product-form.php" class="btn btn-success" style="font-weight: 700;">
                            + เพิ่มสินค้าใหม่
                        </a>
                    </div>
                </div>
            </div>

            <!-- Products Table -->
            <div class="card">
                <div class="card-header">
                    <h2>รายการสินค้า (<?= count($products) ?> รายการ)</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($products)): ?>
                        <div class="empty-state text-center" style="padding: 40px 20px;">
                            <p>ไม่พบสินค้าตามเงื่อนไขที่เลือก</p>
                            <a href="<?= SITE_URL ?>/admin/product-form.php" class="btn btn-primary btn-sm">เพิ่มสินค้าใหม่</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th style="width: 70px;">ภาพ</th>
                                        <th>ชื่อสินค้า</th>
                                        <th>หมวดหมู่</th>
                                        <th>ราคา</th>
                                        <th>สต็อก</th>
                                        <th>สถานะ</th>
                                        <th style="width: 200px;">จัดการ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($products as $p): ?>
                                        <tr>
                                            <td>
                                                <?php 
                                                    $imgUrl = !empty($p['image']) && file_exists(PRODUCT_IMG_DIR . $p['image'])
                                                        ? SITE_URL . '/assets/images/products/' . sanitize($p['image'])
                                                        : SITE_URL . '/assets/images/products/product-1.jpg';
                                                ?>
                                                <img src="<?= $imgUrl ?>" alt="<?= sanitize($p['name']) ?>" class="product-thumb" onerror="this.src='https://placehold.co/100x100?text=เฉาก๊วย'">
                                            </td>
                                            <td>
                                                <strong><?= sanitize($p['name']) ?></strong>
                                                <?php if (!empty($p['description'])): ?>
                                                    <div style="font-size: 12px; color: #777; max-width: 320px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                        <?= sanitize($p['description']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge" style="background: #eef2f6; color: #333; padding: 3px 8px; border-radius: 4px; font-size: 12px;">
                                                    <?= sanitize($p['category_name'] ?? 'ไม่มีหมวด') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <strong style="color: #418613; font-size: 15px;"><?= formatPrice($p['price']) ?></strong>
                                            </td>
                                            <td>
                                                <?php if ((int) $p['stock'] <= 0): ?>
                                                    <span class="stock-pill stock-out">หมด (0)</span>
                                                <?php elseif ((int) $p['stock'] <= 10): ?>
                                                    <span class="stock-pill stock-low">ใกล้หมด (<?= (int) $p['stock'] ?>)</span>
                                                <?php else: ?>
                                                    <span class="stock-pill stock-normal"><?= (int) $p['stock'] ?> ชิ้น</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($p['is_active']): ?>
                                                    <span class="badge" style="background: #4CAF50; color: #fff; padding: 4px 8px; border-radius: 12px; font-size: 11px;">เปิดขาย</span>
                                                <?php else: ?>
                                                    <span class="badge" style="background: #9e9e9e; color: #fff; padding: 4px 8px; border-radius: 12px; font-size: 11px;">ปิดการขาย</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group">
                                                    <!-- Toggle Status -->
                                                    <form method="POST" action="<?= SITE_URL ?>/admin/products.php" style="display:inline;">
                                                        <input type="hidden" name="csrf_token" value="<?= sanitize(getCsrfToken()) ?>">
                                                        <input type="hidden" name="action" value="toggle_status">
                                                        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                                                        <button type="submit" class="btn btn-sm <?= $p['is_active'] ? 'btn-warning' : 'btn-success' ?>" title="<?= $p['is_active'] ? 'คลิกเพื่อปิดขาย' : 'คลิกเพื่อเปิดขาย' ?>">
                                                            <?= $p['is_active'] ? 'ปิด' : 'เปิด' ?>
                                                        </button>
                                                    </form>

                                                    <!-- Edit -->
                                                    <a href="<?= SITE_URL ?>/admin/product-form.php?id=<?= (int) $p['id'] ?>" class="btn btn-sm btn-info">
                                                        แก้ไข
                                                    </a>

                                                    <!-- Delete -->
                                                    <form method="POST" action="<?= SITE_URL ?>/admin/products.php" style="display:inline;" onsubmit="return confirm('ยืนยันลบสินค้า \'<?= addslashes(sanitize($p['name'])) ?>\' ?');">
                                                        <input type="hidden" name="csrf_token" value="<?= sanitize(getCsrfToken()) ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger">ลบ</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
