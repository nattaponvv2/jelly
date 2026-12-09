<?php
/**
 * ฟอร์มเพิ่ม / แก้ไขสินค้า (Admin Product Form)
 * ร้านเฉาก๊วยออนไลน์
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$isEdit = $productId && $productId > 0;
$product = null;

if ($isEdit) {
    $product = fetchOne("SELECT * FROM products WHERE id = ?", [$productId]);
    if (!$product) {
        setFlash('error', 'ไม่พบสินค้ารายการที่ต้องการแก้ไข');
        header('Location: ' . SITE_URL . '/admin/products.php');
        exit;
    }
}

$categories = fetchAll("SELECT * FROM categories ORDER BY sort_order ASC, name ASC");

// ค่าเริ่มต้นของฟอร์ม
$formData = [
    'name' => $product['name'] ?? '',
    'category_id' => $product['category_id'] ?? ($categories[0]['id'] ?? 1),
    'description' => $product['description'] ?? '',
    'price' => $product['price'] ?? '25.00',
    'stock' => $product['stock'] ?? '100',
    'is_active' => $product['is_active'] ?? 1,
    'image' => $product['image'] ?? '',
];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'เซสชันหมดอายุ กรุณาลองใหม่อีกครั้ง';
    } else {
        $name = trim($_POST['name'] ?? '');
        $categoryId = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
        $description = trim($_POST['description'] ?? '');
        $price = filter_input(INPUT_POST, 'price', FILTER_VALIDATE_FLOAT);
        $stock = filter_input(INPUT_POST, 'stock', FILTER_VALIDATE_INT);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $formData['name'] = $name;
        $formData['category_id'] = $categoryId;
        $formData['description'] = $description;
        $formData['price'] = $price;
        $formData['stock'] = $stock;
        $formData['is_active'] = $isActive;

        // Validation
        if ($name === '') {
            $errors[] = 'กรุณาระบุชื่อสินค้า';
        }
        if (!$categoryId || !fetchOne("SELECT id FROM categories WHERE id = ?", [$categoryId])) {
            $errors[] = 'กรุณาเลือกหมวดหมู่สินค้าที่ถูกต้อง';
        }
        if ($price === false || $price < 0) {
            $errors[] = 'กรุณาระบุราคาที่ถูกต้อง (ต้องมากกว่าหรือเท่ากับ 0)';
        }
        if ($stock === false || $stock < 0) {
            $errors[] = 'กรุณาระบุจำนวนสต็อกที่ถูกต้อง (ต้องมากกว่าหรือเท่ากับ 0)';
        }

        // ตรวจสอบการอัปโหลดรูปภาพ
        $newImageName = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = uploadProductImage($_FILES['image']);
            if (!$uploadResult['success']) {
                $errors[] = $uploadResult['message'];
            } else {
                $newImageName = $uploadResult['filename'];
            }
        }

        if (empty($errors)) {
            try {
                if ($isEdit) {
                    if ($newImageName) {
                        query(
                            "UPDATE products 
                             SET category_id = ?, name = ?, description = ?, price = ?, stock = ?, is_active = ?, image = ? 
                             WHERE id = ?",
                            [$categoryId, $name, $description, $price, $stock, $isActive, $newImageName, $productId]
                        );
                    } else {
                        query(
                            "UPDATE products 
                             SET category_id = ?, name = ?, description = ?, price = ?, stock = ?, is_active = ? 
                             WHERE id = ?",
                            [$categoryId, $name, $description, $price, $stock, $isActive, $productId]
                        );
                    }
                    setFlash('success', 'แก้ไขข้อมูลสินค้า "' . sanitize($name) . '" เรียบร้อยแล้ว');
                } else {
                    $imageToSave = $newImageName ?: 'product-1.jpg'; // fallback default image
                    query(
                        "INSERT INTO products (category_id, name, description, price, stock, is_active, image) 
                         VALUES (?, ?, ?, ?, ?, ?, ?)",
                        [$categoryId, $name, $description, $price, $stock, $isActive, $imageToSave]
                    );
                    setFlash('success', 'เพิ่มสินค้าใหม่ "' . sanitize($name) . '" เรียบร้อยแล้ว');
                }

                header('Location: ' . SITE_URL . '/admin/products.php');
                exit;
            } catch (PDOException $e) {
                error_log('Save product error: ' . $e->getMessage());
                $errors[] = 'เกิดข้อผิดพลาดในการบันทึกข้อมูลสินค้า';
            }
        }
    }
}

$currentPage = 'products';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'แก้ไขสินค้า' : 'เพิ่มสินค้าใหม่' ?> | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css?v=20261125">
    <style>
        .form-layout {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
        }
        .image-preview-card {
            border: 2px dashed #ddd;
            padding: 20px;
            text-align: center;
            background: #fafafa;
            border-radius: 6px;
        }
        .image-preview-card img {
            max-width: 100%;
            max-height: 220px;
            object-fit: cover;
            border-radius: 4px;
            display: block;
            margin: 0 auto 12px;
            background: #fff;
            border: 1px solid #eee;
        }
        @media (max-width: 768px) {
            .form-layout {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
<div class="admin-wrapper">
    <?php include __DIR__ . '/_sidebar.php'; ?>

    <div class="admin-content">
        <div class="admin-topbar">
            <h1><?= $isEdit ? '✏️ แก้ไขข้อมูลสินค้า' : '➕ เพิ่มสินค้าใหม่' ?></h1>
            <div class="user-info">สวัสดี, <?= sanitize($_SESSION['full_name'] ?? $_SESSION['username']) ?></div>
        </div>

        <div class="content-body">
            <?= displayFlash() ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <ul style="margin: 0; padding-left: 20px;">
                        <?php foreach ($errors as $err): ?>
                            <li><?= sanitize($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= sanitize(getCsrfToken()) ?>">

                <div class="form-layout">
                    <!-- Left: Main Information -->
                    <div class="card">
                        <div class="card-header">
                            <h2>ข้อมูลสินค้าทั่วไป</h2>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label for="name">ชื่อสินค้า: <span style="color: red;">*</span></label>
                                <input type="text" id="name" name="name" class="form-control" value="<?= sanitize($formData['name']) ?>" required placeholder="เช่น เฉาก๊วยนมสดคาราเมล">
                            </div>

                            <div class="form-group">
                                <label for="category_id">หมวดหมู่สินค้า: <span style="color: red;">*</span></label>
                                <select id="category_id" name="category_id" class="form-control" required>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= (int) $cat['id'] ?>" <?= (int)$formData['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                                            <?= sanitize($cat['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label for="price">ราคาจำหน่าย (บาท): <span style="color: red;">*</span></label>
                                    <input type="number" id="price" name="price" class="form-control" step="0.25" min="0" value="<?= sanitize($formData['price']) ?>" required>
                                </div>
                                <div class="form-group">
                                    <label for="stock">จำนวนสต็อก (ชิ้น): <span style="color: red;">*</span></label>
                                    <input type="number" id="stock" name="stock" class="form-control" min="0" value="<?= sanitize($formData['stock']) ?>" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="description">รายละเอียดสินค้า / คำบรรยาย:</label>
                                <textarea id="description" name="description" class="form-control" rows="5" placeholder="อธิบายรสชาติ ส่วนผสม ความพิเศษของสินค้า..."><?= sanitize($formData['description']) ?></textarea>
                            </div>

                            <div class="form-group">
                                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                    <input type="checkbox" name="is_active" value="1" <?= $formData['is_active'] ? 'checked' : '' ?> style="width: 18px; height: 18px;">
                                    <strong>เปิดจำหน่ายสินค้านี้บนหน้าเว็บ (Active)</strong>
                                </label>
                                <small style="color: #777; margin-left: 26px; display: block;">หากไม่เลือก สินค้าจะไม่ปรากฏให้ลูกค้าเห็นในหน้าเมนู</small>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Image Upload & Preview -->
                    <div class="card">
                        <div class="card-header">
                            <h2>ภาพประกอบสินค้า</h2>
                        </div>
                        <div class="card-body">
                            <div class="image-preview-card">
                                <?php 
                                    $currentImg = !empty($formData['image']) && file_exists(PRODUCT_IMG_DIR . $formData['image'])
                                        ? SITE_URL . '/assets/images/products/' . sanitize($formData['image'])
                                        : SITE_URL . '/assets/images/products/product-1.jpg';
                                ?>
                                <img id="productImgPreview" src="<?= $currentImg ?>" alt="ตัวอย่างภาพสินค้า" onerror="this.src='https://placehold.co/300x300?text=ภาพสินค้า'">
                                <p style="font-size: 13px; color: #666; margin-bottom: 12px;" id="imgLabel">
                                    <?= !empty($formData['image']) ? 'ไฟล์ปัจจุบัน: ' . sanitize($formData['image']) : 'ยังไม่ได้เลือกภาพใหม่' ?>
                                </p>

                                <label for="productImageInput" class="btn btn-secondary btn-sm" style="cursor: pointer; display: inline-block;">
                                    📁 เลือกไฟล์ภาพใหม่
                                </label>
                                <input type="file" id="productImageInput" name="image" accept="image/jpeg,image/png,image/webp,image/gif" style="display: none;" onchange="previewProductImage(this)">
                                <small style="display: block; color: #888; margin-top: 8px; font-size: 11px;">
                                    รองรับ JPG, PNG, WEBP (สูงสุด 5MB)
                                </small>
                            </div>

                            <div style="margin-top: 24px; display: flex; flex-direction: column; gap: 10px;">
                                <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; font-weight: 700;">
                                    <?= $isEdit ? '💾 บันทึกการแก้ไข' : '➕ บันทึกสินค้า' ?>
                                </button>
                                <a href="<?= SITE_URL ?>/admin/products.php" class="btn btn-outline" style="text-align: center; border: 1px solid #ccc; padding: 10px;">
                                    ยกเลิกและย้อนกลับ
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function previewProductImage(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('productImgPreview').src = e.target.result;
            document.getElementById('imgLabel').textContent = 'เลือกไฟล์: ' + input.files[0].name;
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
</body>
</html>
