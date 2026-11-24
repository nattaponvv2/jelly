<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
$user = getCurrentUser();
if (!$user) {
    logout();
    header('Location: ' . SITE_URL . '/login.php');
    exit;
}

$formValues = $_SESSION['_checkout_form'] ?? [];
unset($_SESSION['_checkout_form']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address = trim(is_string($_POST['delivery_address'] ?? null) ? $_POST['delivery_address'] : '');
    $phone = trim(is_string($_POST['phone'] ?? null) ? $_POST['phone'] : '');
    $note = trim(is_string($_POST['note'] ?? null) ? $_POST['note'] : '');
    $formValues = ['delivery_address' => $address, 'phone' => $phone, 'note' => $note];

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'เซสชันหมดอายุ กรุณาลองยืนยันคำสั่งซื้ออีกครั้ง');
    } elseif ($address === '' || strlen($address) > 4000) {
        setFlash('error', 'กรุณากรอกที่อยู่จัดส่งให้ถูกต้อง');
    } elseif (!preg_match('/^[0-9+()\\-\\s]{6,15}$/', $phone)) {
        setFlash('error', 'กรุณากรอกหมายเลขโทรศัพท์ 6–15 ตัวอักษร');
    } elseif (strlen($note) > 2000) {
        setFlash('error', 'หมายเหตุยาวเกินกำหนด');
    } else {
        $connection = getConnection();
        try {
            $connection->beginTransaction();
            $items = fetchCartItems(true);
            if (empty($items) || count($items) !== count($_SESSION['cart'] ?? [])) {
                throw new RuntimeException('สินค้าบางรายการไม่มีจำหน่ายแล้ว กรุณาตรวจสอบตะกร้า');
            }

            $subtotal = 0;
            foreach ($items as $item) {
                if ((int) $item['quantity'] > (int) $item['stock']) {
                    throw new RuntimeException('สินค้า "' . $item['name'] . '" มีจำนวนไม่เพียงพอ');
                }
                $subtotal += $item['subtotal'];
            }

            $shippingFee = calculateShipping($subtotal);
            $orderNumber = generateOrderNumber();
            query(
                "INSERT INTO orders
                    (user_id, order_number, total_amount, shipping_fee, status, delivery_address, phone, note)
                 VALUES (?, ?, ?, ?, 'pending', ?, ?, ?)",
                [
                    (int) $_SESSION['user_id'],
                    $orderNumber,
                    $subtotal,
                    $shippingFee,
                    $address,
                    $phone,
                    $note !== '' ? $note : null,
                ]
            );
            $orderId = (int) lastInsertId();

            foreach ($items as $item) {
                query(
                    "INSERT INTO order_items (order_id, product_id, quantity, unit_price, subtotal)
                     VALUES (?, ?, ?, ?, ?)",
                    [
                        $orderId,
                        (int) $item['id'],
                        (int) $item['quantity'],
                        (float) $item['price'],
                        (float) $item['subtotal'],
                    ]
                );
            }

            $connection->commit();
            $_SESSION['cart'] = [];
            unset($_SESSION['_checkout_form']);
            setFlash('success', 'บันทึกคำสั่งซื้อเรียบร้อยแล้ว กรุณาชำระเงินและแนบสลิปเพื่อยืนยันคำสั่งซื้อ');
            header('Location: ' . SITE_URL . '/payment.php?order_id=' . $orderId);
            exit;
        } catch (RuntimeException $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            $_SESSION['_checkout_form'] = $formValues;
            setFlash('error', $exception->getMessage());
        } catch (PDOException $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            error_log('Checkout failed: ' . $exception->getMessage());
            $_SESSION['_checkout_form'] = $formValues;
            setFlash('error', 'ไม่สามารถบันทึกคำสั่งซื้อได้ กรุณาลองอีกครั้ง');
        }
    }

    if (!isset($_SESSION['_checkout_form'])) {
        $_SESSION['_checkout_form'] = $formValues;
    }
    header('Location: ' . SITE_URL . '/checkout.php');
    exit;
}

$items = fetchCartItems();
if (empty($items)) {
    setFlash('info', 'กรุณาเลือกสินค้าใส่ตะกร้าก่อน');
    header('Location: ' . SITE_URL . '/cart.php');
    exit;
}

$subtotal = 0;
foreach ($items as $item) {
    $subtotal += $item['subtotal'];
}
$shippingFee = calculateShipping($subtotal);
$grandTotal = $subtotal + $shippingFee;
$pageTitle = 'ยืนยันคำสั่งซื้อ';
include __DIR__ . '/includes/header.php';
?>

<section class="form-page">
    <div class="container">
        <header class="page-header text-center">
            <h1>ยืนยันคำสั่งซื้อ</h1>
            <p>กรอกข้อมูลจัดส่งและตรวจสอบรายการสินค้า</p>
        </header>

        <div class="checkout-layout">
            <form class="checkout-form" method="post" action="<?= SITE_URL ?>/checkout.php">
                <input type="hidden" name="csrf_token" value="<?= sanitize(getCsrfToken()) ?>">
                <h2>ข้อมูลจัดส่ง</h2>
                <div class="form-group">
                    <label for="delivery_address">ที่อยู่จัดส่ง <span class="required">*</span></label>
                    <textarea class="form-control" id="delivery_address" name="delivery_address"
                              maxlength="4000" required><?= sanitize($formValues['delivery_address'] ?? $user['address'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label for="phone">หมายเลขโทรศัพท์ <span class="required">*</span></label>
                    <input class="form-control" id="phone" name="phone" type="tel"
                           maxlength="15" value="<?= sanitize($formValues['phone'] ?? $user['phone'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="note">หมายเหตุถึงร้าน (ถ้ามี)</label>
                    <textarea class="form-control" id="note" name="note" maxlength="2000"><?= sanitize($formValues['note'] ?? '') ?></textarea>
                </div>
                <p class="checkout-payment-note">
                    หลังยืนยัน ระบบจะบันทึกคำสั่งซื้อเป็นสถานะ “รอชำระเงิน” รายละเอียดการชำระเงินยังไม่แสดงในขณะนี้
                </p>
                <button class="btn btn-primary btn-lg btn-block" type="submit">ยืนยันคำสั่งซื้อ</button>
            </form>

            <aside class="checkout-summary">
                <h2>รายการสินค้า</h2>
                <?php foreach ($items as $item): ?>
                    <div class="checkout-item">
                        <div class="checkout-item-info">
                            <div class="checkout-item-name"><?= sanitize($item['name']) ?></div>
                            <div class="checkout-item-qty">จำนวน <?= (int) $item['quantity'] ?> × <?= formatPrice($item['price']) ?></div>
                        </div>
                        <strong class="checkout-item-price"><?= formatPrice($item['subtotal']) ?></strong>
                    </div>
                <?php endforeach; ?>
                <div class="summary-row">
                    <span>รวมสินค้า</span>
                    <strong><?= formatPrice($subtotal) ?></strong>
                </div>
                <div class="summary-row">
                    <span>ค่าจัดส่ง</span>
                    <strong><?= formatPrice($shippingFee) ?></strong>
                </div>
                <div class="summary-row total">
                    <span>ยอดรวมสุทธิ</span>
                    <strong><?= formatPrice($grandTotal) ?></strong>
                </div>
                <a class="btn btn-outline btn-block" href="<?= SITE_URL ?>/cart.php">กลับไปแก้ไขตะกร้า</a>
            </aside>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
