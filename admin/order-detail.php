<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$orderId = $orderId && $orderId > 0 ? $orderId : 0;
$error = '';

$allowedTransitions = [
    'pending' => ['confirmed', 'cancelled'],
    'confirmed' => ['preparing', 'cancelled'],
    'preparing' => ['delivering', 'cancelled'],
    'delivering' => ['completed'],
    'completed' => [],
    'cancelled' => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $newStatus = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'เซสชันหมดอายุ กรุณาลองอีกครั้ง';
    } elseif (!in_array($newStatus, ['confirmed', 'preparing', 'delivering', 'completed', 'cancelled'], true)) {
        $error = 'สถานะที่เลือกไม่ถูกต้อง';
    } else {
        $connection = getConnection();
        try {
            $connection->beginTransaction();
            $currentOrder = fetchOne("SELECT id, status FROM orders WHERE id = ? FOR UPDATE", [$orderId]);
            if (!$currentOrder) {
                throw new RuntimeException('ไม่พบคำสั่งซื้อ');
            }
            if (!in_array($newStatus, $allowedTransitions[$currentOrder['status']] ?? [], true)) {
                throw new RuntimeException('ไม่สามารถเปลี่ยนสถานะคำสั่งซื้อนี้ได้');
            }

            if ($newStatus === 'confirmed') {
                $items = fetchAll(
                    "SELECT product_id, quantity FROM order_items WHERE order_id = ?",
                    [$orderId]
                );
                foreach ($items as $item) {
                    $stockUpdate = query(
                        "UPDATE products
                         SET stock = stock - ?
                         WHERE id = ? AND is_active = 1 AND stock >= ?",
                        [(int) $item['quantity'], (int) $item['product_id'], (int) $item['quantity']]
                    );
                    if ($stockUpdate->rowCount() !== 1) {
                        throw new RuntimeException('สต็อกสินค้าไม่เพียงพอ จึงยังยืนยันคำสั่งซื้อนี้ไม่ได้');
                    }
                }
            } elseif ($newStatus === 'cancelled' && $currentOrder['status'] !== 'pending') {
                $items = fetchAll(
                    "SELECT product_id, quantity FROM order_items WHERE order_id = ?",
                    [$orderId]
                );
                foreach ($items as $item) {
                    query(
                        "UPDATE products SET stock = stock + ? WHERE id = ?",
                        [(int) $item['quantity'], (int) $item['product_id']]
                    );
                }
            }

            query("UPDATE orders SET status = ? WHERE id = ?", [$newStatus, $orderId]);
            $connection->commit();
            setFlash('success', 'ปรับสถานะคำสั่งซื้อแล้ว');
            header('Location: ' . SITE_URL . '/admin/order-detail.php?id=' . $orderId);
            exit;
        } catch (RuntimeException $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            $error = $exception->getMessage();
        } catch (PDOException $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            error_log('Order status update failed: ' . $exception->getMessage());
            $error = 'ไม่สามารถปรับสถานะคำสั่งซื้อได้';
        }
    }
}

$order = $orderId
    ? fetchOne(
        "SELECT o.*, u.full_name, u.username, u.email
         FROM orders o
         LEFT JOIN users u ON u.id = o.user_id
         WHERE o.id = ?",
        [$orderId]
    )
    : false;
if (!$order) {
    http_response_code(404);
}
$items = $order
    ? fetchAll(
        "SELECT oi.*, p.name
         FROM order_items oi
         JOIN products p ON p.id = oi.product_id
         WHERE oi.order_id = ?
         ORDER BY oi.id",
        [$orderId]
    )
    : [];
$payment = $order ? fetchOne("SELECT * FROM payments WHERE order_id = ?", [$orderId]) : false;
$currentPage = 'orders';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายละเอียดคำสั่งซื้อ | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css?v=20261125">
</head>
<body>
<div class="admin-wrapper">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-content">
        <div class="admin-topbar">
            <h1>รายละเอียดคำสั่งซื้อ</h1>
            <div class="user-info">สวัสดี, <?= sanitize($_SESSION['full_name'] ?? $_SESSION['username']) ?></div>
        </div>
        <div class="content-body">
            <?= displayFlash() ?>
            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><?= sanitize($error) ?></div>
            <?php endif; ?>
            <?php if (!$order): ?>
                <div class="card"><div class="card-body"><p>ไม่พบคำสั่งซื้อ</p></div></div>
            <?php else: ?>
                <div class="card">
                    <div class="card-header">
                        <h2><?= sanitize($order['order_number']) ?></h2>
                        <?= getStatusBadge($order['status']) ?>
                    </div>
                    <div class="card-body">
                        <p><strong>ลูกค้า:</strong> <?= sanitize($order['full_name'] ?? $order['username'] ?? '-') ?></p>
                        <p><strong>อีเมล:</strong> <?= sanitize($order['email'] ?? '-') ?></p>
                        <p><strong>โทรศัพท์:</strong> <?= sanitize($order['phone']) ?></p>
                        <p><strong>ที่อยู่จัดส่ง:</strong><br><?= nl2br(sanitize($order['delivery_address'])) ?></p>
                        <p><strong>หมายเหตุ:</strong><br><?= nl2br(sanitize($order['note'] ?: '-')) ?></p>
                        <p><strong>วันที่สั่ง:</strong> <?= thaiDateTime($order['created_at']) ?></p>

                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr><th>สินค้า</th><th>จำนวน</th><th>ราคาต่อหน่วย</th><th>รวม</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $item): ?>
                                        <tr>
                                            <td><?= sanitize($item['name']) ?></td>
                                            <td><?= (int) $item['quantity'] ?></td>
                                            <td><?= formatPrice($item['unit_price']) ?></td>
                                            <td><?= formatPrice($item['subtotal']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <p>รวมสินค้า: <?= formatPrice($order['total_amount']) ?></p>
                        <p>ค่าจัดส่ง: <?= formatPrice($order['shipping_fee']) ?></p>
                        <p><strong>ยอดรวมสุทธิ: <?= formatPrice($order['total_amount'] + $order['shipping_fee']) ?></strong></p>

                        <!-- ข้อมูลการชำระเงิน -->
                        <div style="margin: 20px 0; padding: 16px; border: 1px solid #e0e0e0; background: #fafafa; border-radius: 4px;">
                            <h3 style="font-size: 15px; margin-bottom: 10px;">💳 ข้อมูลการชำระเงิน</h3>
                            <?php if ($payment): ?>
                                <p><strong>ช่องทาง:</strong> <?= $payment['method'] === 'qr_promptpay' ? 'พร้อมเพย์ QR Code' : 'โอนผ่านบัญชีธนาคาร' ?></p>
                                <p><strong>สถานะสลิป:</strong> 
                                    <?php if ($payment['status'] === 'verified'): ?>
                                        <span class="badge" style="background:#4CAF50;color:#fff;padding:2px 8px;border-radius:10px;">ตรวจสอบแล้ว</span>
                                    <?php elseif ($payment['status'] === 'pending'): ?>
                                        <span class="badge" style="background:#FF9800;color:#fff;padding:2px 8px;border-radius:10px;">รอตรวจสอบ</span>
                                    <?php else: ?>
                                        <span class="badge" style="background:#F44336;color:#fff;padding:2px 8px;border-radius:10px;">ปฏิเสธ</span>
                                    <?php endif; ?>
                                </p>
                                <p><strong>เวลาที่แนบ:</strong> <?= thaiDateTime($payment['paid_at']) ?></p>
                                <?php if (!empty($payment['slip_image'])): ?>
                                    <div style="margin-top: 10px;">
                                        <a href="<?= SITE_URL ?>/uploads/slips/<?= sanitize($payment['slip_image']) ?>" target="_blank" style="display: inline-block; border: 1px solid #ccc; padding: 4px; background: #fff;">
                                            <img src="<?= SITE_URL ?>/uploads/slips/<?= sanitize($payment['slip_image']) ?>" alt="สลิป" style="max-height: 180px; display: block;">
                                        </a>
                                        <div style="font-size: 12px; color: #666; margin-top: 4px;">คลิกที่ภาพเพื่อเปิดดูสลิปขนาดเต็ม</div>
                                    </div>
                                <?php endif; ?>
                                <div style="margin-top: 12px;">
                                    <a href="<?= SITE_URL ?>/admin/payments.php?q=<?= urlencode($order['order_number']) ?>" class="btn btn-sm btn-info">ไปที่หน้าตรวจสอบสลิป</a>
                                </div>
                            <?php else: ?>
                                <p style="color: #888;">ยังไม่มีการแจ้งชำระเงินหรือแนบสลิปสำหรับคำสั่งซื้อนี้</p>
                            <?php endif; ?>
                        </div>

                        <?php $transitions = $allowedTransitions[$order['status']] ?? []; ?>
                        <?php if (!empty($transitions)): ?>
                            <form method="post" action="<?= SITE_URL ?>/admin/order-detail.php?id=<?= (int) $order['id'] ?>">
                                <input type="hidden" name="csrf_token" value="<?= sanitize(getCsrfToken()) ?>">
                                <label for="status">เปลี่ยนสถานะ</label>
                                <select id="status" name="status" required>
                                    <?php foreach ($transitions as $status): ?>
                                        <option value="<?= sanitize($status) ?>"><?= sanitize(getStatusText($status)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="btn btn-primary" type="submit">บันทึกสถานะ</button>
                            </form>
                            <?php if ($order['status'] === 'pending'): ?>
                                <p>ยืนยันคำสั่งซื้อหลังตรวจสอบการชำระเงินแล้ว</p>
                            <?php endif; ?>
                        <?php endif; ?>
                        <p><a class="btn btn-outline" href="<?= SITE_URL ?>/admin/orders.php">กลับไปรายการคำสั่งซื้อ</a></p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
