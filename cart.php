<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'เซสชันหมดอายุ กรุณาลองใหม่อีกครั้ง');
        header('Location: ' . SITE_URL . '/cart.php');
        exit;
    }

    $cart = $_SESSION['cart'] ?? [];
    $error = '';

    if (isset($_POST['remove_id'])) {
        $productId = filter_var($_POST['remove_id'], FILTER_VALIDATE_INT);
        if ($productId && isset($cart[$productId])) {
            unset($cart[$productId]);
            setFlash('success', 'นำสินค้าออกจากตะกร้าแล้ว');
        } else {
            setFlash('error', 'ไม่พบสินค้าในตะกร้า');
        }
    } elseif (($_POST['action'] ?? '') === 'add') {
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        $product = $productId
            ? fetchOne("SELECT id, price, stock FROM products WHERE id = ? AND is_active = 1", [$productId])
            : false;

        if (!$product || !$quantity || $quantity < 1) {
            $error = 'กรุณาเลือกสินค้าที่พร้อมจำหน่ายและระบุจำนวนให้ถูกต้อง';
        } else {
            $currentQuantity = (int) ($cart[$productId]['quantity'] ?? 0);
            if ($currentQuantity + $quantity > (int) $product['stock']) {
                $error = 'จำนวนสินค้าในตะกร้าเกินสต็อกที่มีอยู่';
            } else {
                $cart[$productId] = [
                    'quantity' => $currentQuantity + $quantity,
                    'price' => (float) $product['price'],
                ];
                setFlash('success', 'เพิ่มสินค้าลงตะกร้าแล้ว');
            }
        }
    } elseif (($_POST['action'] ?? '') === 'update') {
        $quantities = $_POST['quantities'] ?? [];
        if (!is_array($quantities)) {
            $error = 'ข้อมูลจำนวนสินค้าไม่ถูกต้อง';
        } else {
            $updatedCart = $cart;
            foreach ($quantities as $rawId => $rawQuantity) {
                $productId = filter_var($rawId, FILTER_VALIDATE_INT);
                $quantity = filter_var($rawQuantity, FILTER_VALIDATE_INT);
                if (!$productId || !isset($cart[$productId]) || !$quantity || $quantity < 1) {
                    $error = 'กรุณาระบุจำนวนสินค้าอย่างน้อย 1 ชิ้น';
                    break;
                }

                $product = fetchOne(
                    "SELECT price, stock FROM products WHERE id = ? AND is_active = 1",
                    [$productId]
                );
                if (!$product || $quantity > (int) $product['stock']) {
                    $error = 'จำนวนสินค้าบางรายการเกินสต็อกที่มีอยู่';
                    break;
                }

                $updatedCart[$productId] = [
                    'quantity' => $quantity,
                    'price' => (float) $product['price'],
                ];
            }

            if ($error === '') {
                $cart = $updatedCart;
                setFlash('success', 'ปรับปรุงจำนวนสินค้าแล้ว');
            }
        }
    } elseif (($_POST['action'] ?? '') === 'clear') {
        $cart = [];
        setFlash('success', 'ล้างสินค้าในตะกร้าแล้ว');
    } else {
        $error = 'ไม่พบคำสั่งที่ต้องการ';
    }

    if ($error !== '') {
        setFlash('error', $error);
    }
    $_SESSION['cart'] = $cart;
    header('Location: ' . SITE_URL . '/cart.php');
    exit;
}

$cartItems = fetchCartItems();
$validIds = array_map('intval', array_column($cartItems, 'id'));
foreach ($_SESSION['cart'] ?? [] as $productId => $item) {
    if (!in_array((int) $productId, $validIds, true)) {
        unset($_SESSION['cart'][$productId]);
    }
}

$subtotal = 0;
$canCheckout = !empty($cartItems);
foreach ($cartItems as $item) {
    $subtotal += $item['subtotal'];
    if ((int) $item['quantity'] > (int) $item['stock']) {
        $canCheckout = false;
    }
}
$shippingFee = calculateShipping($subtotal);
$grandTotal = $subtotal + $shippingFee;
$pageTitle = 'ตะกร้าสินค้า';
include __DIR__ . '/includes/header.php';
?>

<section class="cart-page">
    <div class="container">
        <header class="page-header text-center">
            <h1>ตะกร้าสินค้า</h1>
            <p>ตรวจสอบรายการก่อนดำเนินการต่อ</p>
        </header>

        <?php if (empty($cartItems)): ?>
            <div class="empty-state text-center">
                <h2>ตะกร้าของคุณยังว่างอยู่</h2>
                <p>เลือกเมนูที่ชอบแล้วกลับมาได้ที่หน้านี้</p>
                <a class="btn btn-primary" href="<?= SITE_URL ?>/products.php">เลือกดูสินค้า</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div>
                    <form method="post" action="<?= SITE_URL ?>/cart.php">
                        <input type="hidden" name="csrf_token" value="<?= sanitize(getCsrfToken()) ?>">
                        <div class="table-responsive">
                            <table class="cart-table">
                                <thead>
                                    <tr>
                                        <th>สินค้า</th>
                                        <th>ราคา</th>
                                        <th>จำนวน</th>
                                        <th>รวม</th>
                                        <th><span class="sr-only">นำออก</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cartItems as $item): ?>
                                        <tr>
                                            <td data-label="สินค้า">
                                                <a class="cart-item-name"
                                                   href="<?= SITE_URL ?>/product-detail.php?id=<?= (int) $item['id'] ?>">
                                                    <?= sanitize($item['name']) ?>
                                                </a>
                                                <?php if ((int) $item['quantity'] > (int) $item['stock']): ?>
                                                    <small class="cart-stock-warning">มีสินค้าเหลือ <?= (int) $item['stock'] ?> ชิ้น</small>
                                                    <?php $canCheckout = false; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td data-label="ราคา" class="cart-price"><?= formatPrice($item['price']) ?></td>
                                            <td data-label="จำนวน">
                                                <input class="form-control cart-quantity"
                                                       type="number"
                                                       name="quantities[<?= (int) $item['id'] ?>]"
                                                       value="<?= (int) $item['quantity'] ?>"
                                                       min="1"
                                                       max="<?= (int) $item['stock'] ?>"
                                                       required>
                                            </td>
                                            <td data-label="รวม" class="cart-price"><?= formatPrice($item['subtotal']) ?></td>
                                            <td data-label="นำออก">
                                                <button class="cart-remove" type="submit"
                                                        name="remove_id" value="<?= (int) $item['id'] ?>"
                                                        aria-label="นำ<?= sanitize($item['name']) ?>ออกจากตะกร้า">×</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="cart-actions">
                            <a class="btn btn-outline" href="<?= SITE_URL ?>/products.php">เลือกซื้อสินค้าต่อ</a>
                            <button class="btn btn-secondary" type="submit" name="action" value="update">ปรับปรุงตะกร้า</button>
                        </div>
                    </form>

                    <form method="post" action="<?= SITE_URL ?>/cart.php" class="cart-clear-form">
                        <input type="hidden" name="csrf_token" value="<?= sanitize(getCsrfToken()) ?>">
                        <button class="cart-clear-button" type="submit" name="action" value="clear">ล้างตะกร้า</button>
                    </form>
                </div>

                <aside class="cart-summary">
                    <h2>สรุปคำสั่งซื้อ</h2>
                    <div class="summary-row">
                        <span>รวมสินค้า</span>
                        <strong class="cart-price"><?= formatPrice($subtotal) ?></strong>
                    </div>
                    <div class="summary-row">
                        <span>ค่าจัดส่ง</span>
                        <strong class="cart-price"><?= formatPrice($shippingFee) ?></strong>
                    </div>
                    <?php if ($subtotal < FREE_SHIPPING_MIN): ?>
                        <p class="free-shipping-note">
                            ซื้อเพิ่ม <?= formatPrice(FREE_SHIPPING_MIN - $subtotal) ?> เพื่อรับสิทธิ์ส่งฟรี
                        </p>
                    <?php else: ?>
                        <p class="free-shipping-note">คำสั่งซื้อนี้ได้รับสิทธิ์ส่งฟรี</p>
                    <?php endif; ?>
                    <div class="summary-row total">
                        <span>ยอดรวมสุทธิ</span>
                        <strong class="cart-price"><?= formatPrice($grandTotal) ?></strong>
                    </div>
                    <?php if ($canCheckout): ?>
                        <a class="btn btn-primary btn-block" href="<?= SITE_URL ?>/checkout.php">ดำเนินการสั่งซื้อ</a>
                    <?php else: ?>
                        <p class="cart-stock-warning">กรุณาปรับจำนวนสินค้าให้ไม่เกินสต็อกก่อนสั่งซื้อ</p>
                    <?php endif; ?>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
