<?php
/**
 * ติดตามคำสั่งซื้อ (Order Tracking)
 * ร้านเฉาก๊วยออนไลน์
 * ออกแบบตาม Shake Shack Design System
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
$userId = (int) $_SESSION['user_id'];
$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$selectedOrder = false;
$orderItems = [];
$payment = false;

if ($orderId && $orderId > 0) {
    $selectedOrder = fetchOne(
        "SELECT * FROM orders WHERE id = ? AND user_id = ?",
        [$orderId, $userId]
    );
    if (!$selectedOrder) {
        http_response_code(404);
    } else {
        $orderItems = fetchAll(
            "SELECT oi.*, p.name, p.image
             FROM order_items oi
             JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = ?
             ORDER BY oi.id",
            [$orderId]
        );
        // ดึงข้อมูลการชำระเงินของคำสั่งซื้อนี้
        $payment = fetchOne("SELECT * FROM payments WHERE order_id = ?", [$orderId]);
    }
}

// ดึงรายการคำสั่งซื้อทั้งหมดของผู้ใช้ พร้อมสถานะการชำระเงิน
$orders = fetchAll(
    "SELECT o.id, o.order_number, o.total_amount, o.shipping_fee, o.status, o.created_at,
            p.status AS payment_status, p.slip_image
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.id
     WHERE o.user_id = ?
     ORDER BY o.created_at DESC",
    [$userId]
);

$pageTitle = 'ติดตามคำสั่งซื้อ';
include __DIR__ . '/includes/header.php';
?>

<section class="order-tracking-page section">
    <div class="container">
        <header class="page-header text-center">
            <span class="section-tag">MY ORDERS</span>
            <h1 class="page-title">คำสั่งซื้อของฉัน</h1>
            <p class="section-desc">ตรวจสอบสถานะการชำระเงินและติดตามขั้นตอนการจัดส่งเฉาก๊วย</p>
        </header>

        <?= displayFlash() ?>

        <?php if ($orderId && !$selectedOrder): ?>
            <div class="empty-state text-center">
                <h2>ไม่พบคำสั่งซื้อนี้</h2>
                <p>คำสั่งซื้ออาจไม่มีอยู่ หรือไม่ได้เป็นของบัญชีนี้</p>
                <a href="<?= SITE_URL ?>/order-tracking.php" class="btn btn-primary btn-pill">กลับไปรายการคำสั่งซื้อทั้งหมด</a>
            </div>
        <?php elseif ($selectedOrder): ?>
            <?php 
                $grandTotal = (float) $selectedOrder['total_amount'] + (float) $selectedOrder['shipping_fee'];
                $statusOrder = ['pending' => 1, 'confirmed' => 2, 'preparing' => 3, 'delivering' => 4, 'completed' => 5];
                $currentStep = $statusOrder[$selectedOrder['status']] ?? 1;
                $isCancelled = $selectedOrder['status'] === 'cancelled';
            ?>

            <!-- กล่องรายละเอียดคำสั่งซื้อที่เลือก -->
            <div class="order-detail-card">
                <div class="order-detail-header">
                    <div>
                        <span class="order-label">คำสั่งซื้อหมายเลข</span>
                        <h2 class="order-number"><?= sanitize($selectedOrder['order_number']) ?></h2>
                        <span class="order-date">สั่งเมื่อ <?= thaiDateTime($selectedOrder['created_at']) ?></span>
                    </div>
                    <div class="order-status-group">
                        <?= getStatusBadge($selectedOrder['status']) ?>
                        <?php if ($payment): ?>
                            <span class="status-badge status-badge-<?= sanitize($payment['status']) ?>">
                                การชำระเงิน: <?= sanitize(getPaymentStatusText($payment['status'])) ?>
                            </span>
                        <?php else: ?>
                            <span class="status-badge status-badge-unpaid">ยังไม่แจ้งชำระเงิน</span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Timeline ติดตามสถานะคำสั่งซื้อ -->
                <?php if (!$isCancelled): ?>
                    <div class="tracking-timeline-wrap">
                        <div class="tracking-timeline">
                            <div class="timeline-step <?= $currentStep >= 1 ? 'active' : '' ?> <?= $currentStep > 1 ? 'completed' : '' ?>">
                                <div class="step-circle"><?= $currentStep > 1 ? '✓' : '1' ?></div>
                                <div class="step-label">สั่งซื้อสำเร็จ</div>
                            </div>
                            <div class="timeline-step <?= ($payment && $payment['status'] !== 'rejected') || $currentStep >= 2 ? 'active' : '' ?> <?= $currentStep >= 2 ? 'completed' : '' ?>">
                                <div class="step-circle"><?= $currentStep >= 2 ? '✓' : '2' ?></div>
                                <div class="step-label">แจ้งชำระเงิน</div>
                            </div>
                            <div class="timeline-step <?= $currentStep >= 2 ? 'active' : '' ?> <?= $currentStep > 2 ? 'completed' : '' ?>">
                                <div class="step-circle"><?= $currentStep > 2 ? '✓' : '3' ?></div>
                                <div class="step-label">ยืนยันคำสั่งซื้อ</div>
                            </div>
                            <div class="timeline-step <?= $currentStep >= 3 ? 'active' : '' ?> <?= $currentStep > 3 ? 'completed' : '' ?>">
                                <div class="step-circle"><?= $currentStep > 3 ? '✓' : '4' ?></div>
                                <div class="step-label">กำลังจัดเตรียม</div>
                            </div>
                            <div class="timeline-step <?= $currentStep >= 4 ? 'active' : '' ?> <?= $currentStep > 4 ? 'completed' : '' ?>">
                                <div class="step-circle"><?= $currentStep > 4 ? '✓' : '5' ?></div>
                                <div class="step-label">กำลังจัดส่ง</div>
                            </div>
                            <div class="timeline-step <?= $currentStep >= 5 ? 'active' : '' ?> <?= $currentStep >= 5 ? 'completed' : '' ?>">
                                <div class="step-circle"><?= $currentStep >= 5 ? '✓' : '6' ?></div>
                                <div class="step-label">จัดส่งสำเร็จ</div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-error text-center" style="margin: 20px 0;">
                        ⚠️ คำสั่งซื้อนี้ถูกยกเลิกแล้ว
                    </div>
                <?php endif; ?>

                <!-- แถบแจ้งเตือน / ดำเนินการชำระเงิน -->
                <div class="payment-action-banner">
                    <?php if (!$payment): ?>
                        <div class="banner-content">
                            <div class="banner-text">
                                <strong>⚠️ คำสั่งซื้อนี้ยังไม่ได้รับการแจ้งชำระเงิน</strong>
                                <p>กรุณาโอนเงินยอด <?= formatPrice($grandTotal) ?> และแนบสลิปเพื่อเริ่มการจัดเตรียมสินค้า</p>
                            </div>
                            <a href="<?= SITE_URL ?>/payment.php?order_id=<?= (int) $selectedOrder['id'] ?>" class="btn btn-primary btn-pill">
                                💳 ชำระเงิน / แนบสลิปโอนเงิน
                            </a>
                        </div>
                    <?php elseif ($payment['status'] === 'pending'): ?>
                        <div class="banner-content banner-info">
                            <div class="banner-text">
                                <strong>⏳ แนบสลิปเรียบร้อยแล้ว อยู่ระหว่างการตรวจสอบยอดเงิน</strong>
                                <p>ทางร้านจะทำการตรวจสอบสลิปและปรับสถานะเป็น "ยืนยันแล้ว" โดยเร็ว</p>
                            </div>
                            <div class="banner-actions">
                                <a href="<?= SITE_URL ?>/payment.php?order_id=<?= (int) $selectedOrder['id'] ?>" class="btn btn-outline btn-pill">
                                    ดูสลิปที่แนบไว้ / เปลี่ยนสลิป
                                </a>
                            </div>
                        </div>
                    <?php elseif ($payment['status'] === 'rejected'): ?>
                        <div class="banner-content banner-warning">
                            <div class="banner-text">
                                <strong>❌ สลิปการโอนเงินของท่านไม่ผ่านการตรวจสอบ</strong>
                                <p>กรุณาตรวจสอบยอดเงินและแนบสลิปที่ถูกต้องใหม่อีกครั้ง</p>
                            </div>
                            <a href="<?= SITE_URL ?>/payment.php?order_id=<?= (int) $selectedOrder['id'] ?>" class="btn btn-primary btn-pill">
                                🔄 แนบสลิปใหม่
                            </a>
                        </div>
                    <?php elseif ($payment['status'] === 'verified'): ?>
                        <div class="banner-content banner-success">
                            <div class="banner-text">
                                <strong>✅ ตรวจสอบและยืนยันการชำระเงินเรียบร้อยแล้ว</strong>
                                <p>ชำระผ่าน <?= $payment['method'] === 'qr_promptpay' ? 'พร้อมเพย์ QR' : 'บัญชีธนาคาร' ?> เมื่อ <?= thaiDateTime($payment['paid_at']) ?></p>
                            </div>
                            <a href="<?= SITE_URL ?>/payment.php?order_id=<?= (int) $selectedOrder['id'] ?>" class="btn btn-outline btn-pill">
                                ดูหลักฐานการชำระเงิน
                            </a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- รายการสินค้า -->
                <div class="order-items-section">
                    <h3 class="section-subheading">รายการสินค้า</h3>
                    <div class="table-responsive">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>สินค้า</th>
                                    <th>จำนวน</th>
                                    <th>ราคาต่อหน่วย</th>
                                    <th>รวม</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orderItems as $item): ?>
                                    <tr>
                                        <td data-label="สินค้า">
                                            <strong><?= sanitize($item['name']) ?></strong>
                                        </td>
                                        <td data-label="จำนวน"><?= (int) $item['quantity'] ?></td>
                                        <td data-label="ราคาต่อหน่วย"><?= formatPrice($item['unit_price']) ?></td>
                                        <td data-label="รวม"><?= formatPrice($item['subtotal']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- ข้อมูลจัดส่งและสรุปยอดเงิน -->
                <div class="order-info-grid">
                    <div class="order-info-block">
                        <h4 class="info-block-title">ที่อยู่สำหรับจัดส่ง</h4>
                        <p class="info-address">📍 <?= nl2br(sanitize($selectedOrder['delivery_address'])) ?></p>
                        <p class="info-phone">📞 โทร: <?= sanitize($selectedOrder['phone']) ?></p>
                        <?php if (!empty($selectedOrder['note'])): ?>
                            <p class="info-note">📝 หมายเหตุ: <?= sanitize($selectedOrder['note']) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="order-pricing-block">
                        <h4 class="info-block-title">สรุปค่าใช้จ่าย</h4>
                        <div class="price-line">
                            <span>ยอดรวมค่าสินค้า</span>
                            <span><?= formatPrice($selectedOrder['total_amount']) ?></span>
                        </div>
                        <div class="price-line">
                            <span>ค่าจัดส่ง</span>
                            <span><?= (float) $selectedOrder['shipping_fee'] > 0 ? formatPrice($selectedOrder['shipping_fee']) : 'ฟรี' ?></span>
                        </div>
                        <div class="price-line price-total">
                            <span>ยอดรวมสุทธิ</span>
                            <span class="grand-total-price"><?= formatPrice($grandTotal) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- ตารางประวัติคำสั่งซื้อทั้งหมด -->
        <div class="profile-orders-history card-flat">
            <div class="card-header-flex">
                <h2 class="card-heading">ประวัติการสั่งซื้อทั้งหมด</h2>
            </div>
            <?php if (empty($orders)): ?>
                <div class="empty-state text-center" style="padding: 40px 20px;">
                    <p>ยังไม่มีประวัติคำสั่งซื้อในระบบ</p>
                    <a href="<?= SITE_URL ?>/products.php" class="btn btn-primary btn-pill">สั่งซื้อเฉาก๊วยตอนนี้</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="orders-table">
                        <thead>
                            <tr>
                                <th>เลขที่คำสั่งซื้อ</th>
                                <th>วันที่สั่ง</th>
                                <th>ยอดรวม</th>
                                <th>สถานะคำสั่งซื้อ</th>
                                <th>การชำระเงิน</th>
                                <th>การจัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $o): ?>
                                <?php $oGrand = (float) $o['total_amount'] + (float) $o['shipping_fee']; ?>
                                <tr class="<?= (isset($selectedOrder['id']) && $selectedOrder['id'] === $o['id']) ? 'row-selected' : '' ?>">
                                    <td data-label="เลขที่คำสั่งซื้อ">
                                        <strong><?= sanitize($o['order_number']) ?></strong>
                                    </td>
                                    <td data-label="วันที่สั่ง"><?= thaiDateTime($o['created_at']) ?></td>
                                    <td data-label="ยอดรวม"><?= formatPrice($oGrand) ?></td>
                                    <td data-label="สถานะคำสั่งซื้อ"><?= getStatusBadge($o['status']) ?></td>
                                    <td data-label="การชำระเงิน">
                                        <?php if ($o['payment_status'] === 'verified'): ?>
                                            <span class="badge-tag tag-success">ชำระแล้ว</span>
                                        <?php elseif ($o['payment_status'] === 'pending'): ?>
                                            <span class="badge-tag tag-warning">รอตรวจสอบสลิป</span>
                                        <?php elseif ($o['payment_status'] === 'rejected'): ?>
                                            <span class="badge-tag tag-danger">สลิปไม่ผ่าน</span>
                                        <?php else: ?>
                                            <a href="<?= SITE_URL ?>/payment.php?order_id=<?= (int) $o['id'] ?>" class="btn-link-action">
                                                แนบสลิปชำระเงิน →
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="การจัดการ">
                                        <a href="<?= SITE_URL ?>/order-tracking.php?id=<?= (int) $o['id'] ?>" class="btn btn-sm btn-outline">
                                            ดูรายละเอียด
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
