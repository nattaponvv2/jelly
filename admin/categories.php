<?php
/**
 * จัดการหมวดหมู่สินค้า (Admin Categories CRUD)
 * ร้านเฉาก๊วยออนไลน์
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$editId = filter_input(INPUT_GET, 'edit_id', FILTER_VALIDATE_INT);
$editCategory = null;
if ($editId && $editId > 0) {
    $editCategory = fetchOne("SELECT * FROM categories WHERE id = ?", [$editId]);
}

// Handle Form Submissions (Add, Edit, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'เซสชันหมดอายุ กรุณาลองใหม่อีกครั้ง');
        header('Location: ' . SITE_URL . '/admin/categories.php');
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $sortOrder = filter_input(INPUT_POST, 'sort_order', FILTER_VALIDATE_INT);
        $sortOrder = $sortOrder !== false ? $sortOrder : 0;

        if ($name === '') {
            setFlash('error', 'กรุณาระบุชื่อหมวดหมู่');
        } else {
            try {
                if ($id && $id > 0) {
                    query(
                        "UPDATE categories SET name = ?, description = ?, sort_order = ? WHERE id = ?",
                        [$name, $description, $sortOrder, $id]
                    );
                    setFlash('success', 'แก้ไขหมวดหมู่ "' . sanitize($name) . '" เรียบร้อยแล้ว');
                } else {
                    query(
                        "INSERT INTO categories (name, description, sort_order) VALUES (?, ?, ?)",
                        [$name, $description, $sortOrder]
                    );
                    setFlash('success', 'เพิ่มหมวดหมู่ใหม่ "' . sanitize($name) . '" เรียบร้อยแล้ว');
                }
            } catch (PDOException $e) {
                error_log('Category save error: ' . $e->getMessage());
                setFlash('error', 'เกิดข้อผิดพลาดในการบันทึกหมวดหมู่');
            }
        }
        header('Location: ' . SITE_URL . '/admin/categories.php');
        exit;
    } elseif ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id && $id > 0) {
            $cat = fetchOne("SELECT * FROM categories WHERE id = ?", [$id]);
            if ($cat) {
                // ตรวจสอบสินค้าในหมวดหมู่
                $productCount = fetchOne("SELECT COUNT(*) AS c FROM products WHERE category_id = ?", [$id])['c'];
                if ($productCount > 0) {
                    setFlash('error', 'ไม่สามารถลบหมวดหมู่ "' . sanitize($cat['name']) . '" ได้เนื่องจากมีสินค้าอยู่ในหมวดนี้ ' . $productCount . ' รายการ');
                } else {
                    try {
                        query("DELETE FROM categories WHERE id = ?", [$id]);
                        setFlash('success', 'ลบหมวดหมู่ "' . sanitize($cat['name']) . '" เรียบร้อยแล้ว');
                    } catch (PDOException $e) {
                        error_log('Category delete error: ' . $e->getMessage());
                        setFlash('error', 'เกิดข้อผิดพลาดในการลบหมวดหมู่');
                    }
                }
            }
        }
        header('Location: ' . SITE_URL . '/admin/categories.php');
        exit;
    }
}

// ดึงรายการหมวดหมู่ทั้งหมด พร้อมนับจำนวนสินค้า
$categories = fetchAll(
    "SELECT c.*, COUNT(p.id) AS product_count 
     FROM categories c 
     LEFT JOIN products p ON p.category_id = c.id 
     GROUP BY c.id 
     ORDER BY c.sort_order ASC, c.id ASC"
);

$currentPage = 'categories';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการหมวดหมู่สินค้า | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css?v=20261125">
    <style>
        .category-layout {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 24px;
        }
        @media (max-width: 768px) {
            .category-layout {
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
            <h1>📂 จัดการหมวดหมู่สินค้า</h1>
            <div class="user-info">สวัสดี, <?= sanitize($_SESSION['full_name'] ?? $_SESSION['username']) ?></div>
        </div>

        <div class="content-body">
            <?= displayFlash() ?>

            <div class="category-layout">
                <!-- ฟอร์มเพิ่ม/แก้ไขหมวดหมู่ -->
                <div class="card">
                    <div class="card-header">
                        <h2><?= $editCategory ? '✏️ แก้ไขหมวดหมู่' : '➕ เพิ่มหมวดหมู่ใหม่' ?></h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="<?= SITE_URL ?>/admin/categories.php">
                            <input type="hidden" name="csrf_token" value="<?= sanitize(getCsrfToken()) ?>">
                            <input type="hidden" name="action" value="save">
                            <?php if ($editCategory): ?>
                                <input type="hidden" name="id" value="<?= (int) $editCategory['id'] ?>">
                            <?php endif; ?>

                            <div class="form-group">
                                <label for="name">ชื่อหมวดหมู่: <span style="color: red;">*</span></label>
                                <input type="text" id="name" name="name" class="form-control" value="<?= sanitize($editCategory['name'] ?? '') ?>" required placeholder="เช่น เฉาก๊วยถ้วย, เครื่องดื่ม">
                            </div>

                            <div class="form-group">
                                <label for="description">คำอธิบายสั้น:</label>
                                <textarea id="description" name="description" class="form-control" rows="3" placeholder="อธิบายจุดเด่นของหมวดนี้..."><?= sanitize($editCategory['description'] ?? '') ?></textarea>
                            </div>

                            <div class="form-group">
                                <label for="sort_order">ลำดับการแสดงผล:</label>
                                <input type="number" id="sort_order" name="sort_order" class="form-control" value="<?= (int) ($editCategory['sort_order'] ?? 0) ?>" min="0">
                                <small style="color: #888;">ตัวเลขน้อยจะแสดงก่อน เช่น 1, 2, 3</small>
                            </div>

                            <div style="margin-top: 20px; display: flex; gap: 8px;">
                                <button type="submit" class="btn btn-primary" style="flex: 1; font-weight: 700;">
                                    <?= $editCategory ? '💾 บันทึกการแก้ไข' : '➕ เพิ่มหมวดหมู่' ?>
                                </button>
                                <?php if ($editCategory): ?>
                                    <a href="<?= SITE_URL ?>/admin/categories.php" class="btn btn-secondary">ยกเลิก</a>
                                <?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- ตารางรายการหมวดหมู่ -->
                <div class="card">
                    <div class="card-header">
                        <h2>รายการหมวดหมู่ทั้งหมด (<?= count($categories) ?> หมวด)</h2>
                    </div>
                    <div class="card-body">
                        <?php if (empty($categories)): ?>
                            <div class="empty-state text-center" style="padding: 30px;">
                                <p>ยังไม่มีหมวดหมู่สินค้าในระบบ</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="admin-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 60px;">ลำดับ</th>
                                            <th>ชื่อหมวดหมู่</th>
                                            <th>คำอธิบาย</th>
                                            <th style="width: 100px;">จำนวนสินค้า</th>
                                            <th style="width: 130px;">จัดการ</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($categories as $cat): ?>
                                            <tr style="<?= ($editCategory && $editCategory['id'] === $cat['id']) ? 'background: #f0f7ff;' : '' ?>">
                                                <td style="text-align: center; font-weight: 700; color: #777;">
                                                    <?= (int) $cat['sort_order'] ?>
                                                </td>
                                                <td>
                                                    <strong style="font-size: 15px; color: #000;"><?= sanitize($cat['name']) ?></strong>
                                                </td>
                                                <td style="font-size: 13px; color: #666;">
                                                    <?= sanitize($cat['description'] ?: '-') ?>
                                                </td>
                                                <td style="text-align: center;">
                                                    <a href="<?= SITE_URL ?>/admin/products.php?category_id=<?= (int) $cat['id'] ?>" class="badge" style="background: #eef2f6; color: #418613; padding: 4px 10px; font-weight: 700; text-decoration: none;">
                                                        <?= (int) $cat['product_count'] ?> รายการ
                                                    </a>
                                                </td>
                                                <td>
                                                    <div class="btn-group">
                                                        <a href="<?= SITE_URL ?>/admin/categories.php?edit_id=<?= (int) $cat['id'] ?>" class="btn btn-sm btn-info">แก้ไข</a>
                                                        <form method="POST" action="<?= SITE_URL ?>/admin/categories.php" style="display:inline;" onsubmit="return confirm('ยืนยันลบหมวดหมู่ \'<?= addslashes(sanitize($cat['name'])) ?>\' ?');">
                                                            <input type="hidden" name="csrf_token" value="<?= sanitize(getCsrfToken()) ?>">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-danger" <?= $cat['product_count'] > 0 ? 'title="มีสินค้าอยู่ในหมวดนี้ จึงลบไม่ได้"' : '' ?>>ลบ</button>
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
</div>
</body>
</html>
