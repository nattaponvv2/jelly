<?php
/**
 * หน้าชำระเงินและแจ้งโอนเงิน (Payment & Slip Upload)
 * ร้านเฉาก๊วยออนไลน์
 * ออกแบบตาม Shake Shack Design System (Forest Green #418613)
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

requireLogin();
$userId = (int) $_SESSION['user_id'];
$isAdmin = isAdmin();

// รับ order_id จาก GET หรือ POST
$orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT)
    ?: filter_input(INPUT_GET, 'order_id', FILTER_VALIDATE_INT);

if (!$orderId || $orderId <= 0) {
    setFlash('error', 'ไม่พบรหัสคำสั่งซื้อ');
    header('Location: ' . SITE_URL . '/order-tracking.php');
    exit;
}

// ตรวจสอบคำสั่งซื้อ (ลูกค้าต้องเป็นเจ้าของ หรือ admin)
$orderSql = "SELECT * FROM orders WHERE id = ?";
$orderParams = [$orderId];
if (!$isAdmin) {
    $orderSql .= " AND user_id = ?";
    $orderParams[] = $userId;
}
$order = fetchOne($orderSql, $orderParams);

if (!$order) {
    setFlash('error', 'ไม่พบคำสั่งซื้อนี้ หรือคุณไม่มีสิทธิ์เข้าถึง');
    header('Location: ' . SITE_URL . '/order-tracking.php');
    exit;
}

// ดึงรายการสินค้าในคำสั่งซื้อ
$orderItems = fetchAll(
    "SELECT oi.*, p.name, p.image 
     FROM order_items oi 
     LEFT JOIN products p ON p.id = oi.product_id 
     WHERE oi.order_id = ? 
     ORDER BY oi.id",
    [$orderId]
);

// ดึงข้อมูลการชำระเงินเดิม (ถ้ามี)
$payment = fetchOne("SELECT * FROM payments WHERE order_id = ?", [$orderId]);

// ตรวจสอบการส่งฟอร์มแจ้งชำระเงิน
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_slip') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'เซสชันหมดอายุ กรุณาลองใหม่อีกครั้ง');
        header('Location: ' . SITE_URL . '/payment.php?order_id=' . $orderId);
        exit;
    }

    $method = trim($_POST['method'] ?? 'qr_promptpay');
    if (!in_array($method, ['bank_transfer', 'qr_promptpay'], true)) {
        $method = 'qr_promptpay';
    }

    if (!isset($_FILES['slip']) || $_FILES['slip']['error'] === UPLOAD_ERR_NO_FILE) {
        setFlash('error', 'กรุณาเลือกไฟล์สลิปหลักฐานการโอนเงิน');
        header('Location: ' . SITE_URL . '/payment.php?order_id=' . $orderId);
        exit;
    }

    $uploadResult = uploadSlip($_FILES['slip']);
    if (!$uploadResult['success']) {
        setFlash('error', $uploadResult['message']);
        header('Location: ' . SITE_URL . '/payment.php?order_id=' . $orderId);
        exit;
    }

    $slipImage = $uploadResult['filename'];

    try {
        if ($payment) {
            // อัปเดตสลิปเดิม
            query(
                "UPDATE payments 
                 SET method = ?, slip_image = ?, status = 'pending', paid_at = NOW(), verified_at = NULL 
                 WHERE order_id = ?",
                [$method, $slipImage, $orderId]
            );
        } else {
            // เพิ่มการชำระเงินใหม่
            query(
                "INSERT INTO payments (order_id, method, slip_image, status, paid_at) 
                 VALUES (?, ?, ?, 'pending', NOW())",
                [$orderId, $method, $slipImage]
            );
        }

        setFlash('success', 'ส่งหลักฐานการชำระเงินเรียบร้อยแล้ว ทางร้านจะรีบตรวจสอบยอดเงินโดยเร็วที่สุด');
        header('Location: ' . SITE_URL . '/payment.php?order_id=' . $orderId);
        exit;
    } catch (PDOException $e) {
        error_log('Payment submit error: ' . $e->getMessage());
        setFlash('error', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาลองใหม่อีกครั้ง');
        header('Location: ' . SITE_URL . '/payment.php?order_id=' . $orderId);
        exit;
    }
}

$grandTotal = (float) $order['total_amount'] + (float) $order['shipping_fee'];
$pageTitle = 'ชำระเงินคำสั่งซื้อ ' . $order['order_number'];
include __DIR__ . '/includes/header.php';
?>

<section class="payment-page section">
    <div class="container">
        <!-- Page Header -->
        <div class="page-header text-center">
            <span class="section-tag">PAYMENT</span>
            <h1 class="page-title">ชำระเงิน & แนบสลิป</h1>
            <p class="section-desc">คำสั่งซื้อหมายเลข <strong><?= sanitize($order['order_number']) ?></strong></p>
        </div>

        <?= displayFlash() ?>

        <div class="payment-layout">
            <!-- คอลัมน์ซ้าย: ช่องทางชำระเงิน + ฟอร์มแนบสลิป -->
            <div class="payment-main-col">
                <!-- กล่องสถานะการชำระเงินปัจจุบัน -->
                <?php if ($payment): ?>
                    <div class="payment-status-card <?= $payment['status'] === 'verified' ? 'status-card-verified' : ($payment['status'] === 'rejected' ? 'status-card-rejected' : 'status-card-pending') ?>">
                        <div class="status-card-header">
                            <div>
                                <h3 class="status-card-title">
                                    <?php if ($payment['status'] === 'verified'): ?>
                                        ✅ ตรวจสอบและยืนยันการชำระเงินแล้ว
                                    <?php elseif ($payment['status'] === 'rejected'): ?>
                                        ❌ สลิปถูกปฏิเสธ (กรุณาแนบสลิปใหม่)
                                    <?php else: ?>
                                        ⏳ รอทางร้านตรวจสอบยอดเงิน
                                    <?php endif; ?>
                                </h3>
                                <p class="status-card-subtitle">
                                    ช่องทาง: <?= $payment['method'] === 'qr_promptpay' ? 'พร้อมเพย์ QR Code' : 'โอนผ่านบัญชีธนาคาร' ?>
                                    · แนบเมื่อ: <?= thaiDateTime($payment['paid_at']) ?>
                                    <?php if ($payment['verified_at']): ?>
                                        · ตรวจสอบเมื่อ: <?= thaiDateTime($payment['verified_at']) ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <span class="status-badge status-badge-<?= sanitize($payment['status']) ?>">
                                <?= sanitize(getPaymentStatusText($payment['status'])) ?>
                            </span>
                        </div>

                        <?php if (!empty($payment['slip_image'])): ?>
                            <div class="uploaded-slip-preview">
                                <p class="slip-label">หลักฐานการโอนเงินที่แนบไว้:</p>
                                <a href="<?= SITE_URL ?>/uploads/slips/<?= sanitize($payment['slip_image']) ?>" target="_blank" class="slip-thumbnail-link" title="คลิกเพื่อดูภาพขนาดเต็ม">
                                    <img src="<?= SITE_URL ?>/uploads/slips/<?= sanitize($payment['slip_image']) ?>" alt="สลิปโอนเงิน" class="slip-thumbnail">
                                    <span class="slip-view-zoom">🔍 คลิกเพื่อดูขนาดเต็ม</span>
                                </a>
                            </div>
                        <?php endif; ?>

                        <?php if ($payment['status'] === 'verified'): ?>
                            <div class="payment-complete-action">
                                <a href="<?= SITE_URL ?>/order-tracking.php?id=<?= (int) $order['id'] ?>" class="btn btn-primary btn-pill">
                                    ติดตามสถานะคำสั่งซื้อ →
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- แสดงฟอร์มโอนเงินและแนบสลิป (ถ้ายังไม่จ่าย หรือ สลิปรอตรวจ/ถูกปฏิเสธ) -->
                <?php if (!$payment || $payment['status'] !== 'verified'): ?>
                    <!-- กล่องข้อมูลช่องทางชำระเงิน -->
                    <div class="payment-channel-card">
                        <div class="card-title-bar">
                            <h2>1. เลือกช่องทางชำระเงิน</h2>
                            <span class="payment-amount-highlight">ยอดชำระ <?= formatPrice($grandTotal) ?></span>
                        </div>

                        <div class="payment-methods-grid">
                            <!-- ช่องทาง 1: QR PromptPay -->
                            <div class="payment-method-box active" id="methodBoxPromptPay">
                                <div class="method-header">
                                    <div class="method-icon">📱</div>
                                    <div>
                                        <h3>พร้อมเพย์ (PromptPay QR)</h3>
                                        <p>สแกนผ่าน Mobile Banking ได้ทุกธนาคาร</p>
                                    </div>
                                </div>
                                <div class="promptpay-qr-wrapper">
                                    <!-- Visual PromptPay Card -->
                                    <div class="promptpay-card">
                                        <div class="promptpay-card-header">
                                            <span class="pp-brand">PromptPay</span>
                                            <span class="pp-sub">พร้อมเพย์</span>
                                        </div>
                                        <div class="promptpay-qr-visual">
                                            <!-- SVG PromptPay Mock QR -->
                                            <svg class="qr-svg-placeholder" viewBox="0 0 200 200" width="160" height="160" xmlns="http://www.w3.org/2000/svg">
                                                <rect width="200" height="200" fill="#ffffff"/>
                                                <!-- Top Left Marker -->
                                                <rect x="15" y="15" width="50" height="50" fill="#000000"/>
                                                <rect x="22" y="22" width="36" height="36" fill="#ffffff"/>
                                                <rect x="29" y="29" width="22" height="22" fill="#000000"/>
                                                <!-- Top Right Marker -->
                                                <rect x="135" y="15" width="50" height="50" fill="#000000"/>
                                                <rect x="142" y="22" width="36" height="36" fill="#ffffff"/>
                                                <rect x="149" y="29" width="22" height="22" fill="#000000"/>
                                                <!-- Bottom Left Marker -->
                                                <rect x="15" y="135" width="50" height="50" fill="#000000"/>
                                                <rect x="22" y="142" width="36" height="36" fill="#ffffff"/>
                                                <rect x="29" y="149" width="22" height="22" fill="#000000"/>
                                                <!-- Inner Grid Data Patterns -->
                                                <rect x="75" y="20" width="12" height="12" fill="#418613"/>
                                                <rect x="95" y="20" width="12" height="12" fill="#000000"/>
                                                <rect x="115" y="20" width="12" height="12" fill="#000000"/>
                                                <rect x="75" y="40" width="12" height="12" fill="#000000"/>
                                                <rect x="105" y="40" width="12" height="12" fill="#418613"/>
                                                <rect x="20" y="75" width="12" height="12" fill="#000000"/>
                                                <rect x="40" y="75" width="12" height="12" fill="#418613"/>
                                                <rect x="60" y="75" width="12" height="12" fill="#000000"/>
                                                <rect x="80" y="75" width="12" height="12" fill="#000000"/>
                                                <rect x="100" y="75" width="12" height="12" fill="#418613"/>
                                                <rect x="120" y="75" width="12" height="12" fill="#000000"/>
                                                <rect x="140" y="75" width="12" height="12" fill="#000000"/>
                                                <rect x="165" y="75" width="12" height="12" fill="#000000"/>
                                                <!-- Center Grass Jelly Emblem -->
                                                <rect x="85" y="85" width="30" height="30" fill="#418613" rx="4"/>
                                                <text x="100" y="105" fill="#ffffff" font-size="16" font-weight="bold" text-anchor="middle" font-family="sans-serif">🍵</text>
                                                <!-- Bottom Grid Data -->
                                                <rect x="75" y="125" width="12" height="12" fill="#000000"/>
                                                <rect x="105" y="125" width="12" height="12" fill="#418613"/>
                                                <rect x="125" y="125" width="12" height="12" fill="#000000"/>
                                                <rect x="145" y="125" width="12" height="12" fill="#000000"/>
                                                <rect x="75" y="150" width="12" height="12" fill="#418613"/>
                                                <rect x="115" y="150" width="12" height="12" fill="#000000"/>
                                                <rect x="135" y="150" width="12" height="12" fill="#000000"/>
                                                <rect x="160" y="150" width="12" height="12" fill="#418613"/>
                                                <rect x="85" y="172" width="12" height="12" fill="#000000"/>
                                                <rect x="110" y="172" width="12" height="12" fill="#000000"/>
                                                <rect x="150" y="172" width="12" height="12" fill="#000000"/>
                                            </svg>
                                        </div>
                                        <div class="promptpay-card-footer">
                                            <div class="pp-info-row">
                                                <span class="pp-label">เบอร์พร้อมเพย์:</span>
                                                <span class="pp-val"><strong><?= sanitize(PROMPTPAY_NUMBER) ?></strong></span>
                                            </div>
                                            <div class="pp-info-row">
                                                <span class="pp-label">ชื่อบัญชี:</span>
                                                <span class="pp-val"><?= sanitize(BANK_ACCOUNT_NAME) ?></span>
                                            </div>
                                            <div class="pp-info-row amount-row">
                                                <span class="pp-label">ยอดที่ต้องชำระ:</span>
                                                <span class="pp-val-amount"><?= formatPrice($grandTotal) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ช่องทาง 2: โอนผ่านธนาคาร -->
                            <div class="payment-method-box" id="methodBoxBank">
                                <div class="method-header">
                                    <div class="method-icon">🏦</div>
                                    <div>
                                        <h3>โอนผ่านบัญชีธนาคาร</h3>
                                        <p>โอนเงินผ่านเคาน์เตอร์ หรือ Net Banking</p>
                                    </div>
                                </div>
                                <div class="bank-details-card">
                                    <div class="bank-brand-badge">
                                        <span class="bank-dot"></span>
                                        <strong><?= sanitize(BANK_NAME) ?></strong>
                                    </div>
                                    <div class="bank-account-number">
                                        <span class="acc-num-label">เลขที่บัญชี</span>
                                        <span class="acc-num-value" id="copyAccNum"><?= sanitize(BANK_ACCOUNT) ?></span>
                                    </div>
                                    <div class="bank-account-name">
                                        <span class="acc-name-label">ชื่อบัญชี:</span>
                                        <span class="acc-name-value"><?= sanitize(BANK_ACCOUNT_NAME) ?></span>
                                    </div>
                                    <div class="bank-account-amount">
                                        <span class="acc-amt-label">จำนวนเงินที่ต้องโอน:</span>
                                        <strong class="acc-amt-value"><?= formatPrice($grandTotal) ?></strong>
                                    </div>
                                    <p class="bank-transfer-hint">💡 เมื่อโอนเงินเสร็จแล้ว กรุณาบันทึกภาพสลิปเพื่อนำมาแนบในขั้นตอนที่ 2 ด้านล่าง</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- กล่องที่ 2: ฟอร์มแนบสลิป -->
                    <div class="payment-upload-card">
                        <div class="card-title-bar">
                            <h2>2. แจ้งการชำระเงิน / แนบสลิป</h2>
                            <?php if ($payment): ?>
                                <span class="re-upload-badge">อัปเดตสลิปใหม่</span>
                            <?php endif; ?>
                        </div>

                        <form action="<?= SITE_URL ?>/payment.php" method="POST" enctype="multipart/form-data" class="slip-upload-form" id="slipUploadForm">
                            <input type="hidden" name="action" value="submit_slip">
                            <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= sanitize(getCsrfToken()) ?>">

                            <!-- เลือกวิธีที่ชำระจริง -->
                            <div class="form-group">
                                <label class="form-label">ช่องทางที่ท่านทำการชำระเงิน: <span class="required">*</span></label>
                                <div class="payment-radio-group">
                                    <label class="radio-pill-label">
                                        <input type="radio" name="method" value="qr_promptpay" <?= (!$payment || $payment['method'] === 'qr_promptpay') ? 'checked' : '' ?>>
                                        <span>พร้อมเพย์ QR Code</span>
                                    </label>
                                    <label class="radio-pill-label">
                                        <input type="radio" name="method" value="bank_transfer" <?= ($payment && $payment['method'] === 'bank_transfer') ? 'checked' : '' ?>>
                                        <span>โอนผ่านบัญชีธนาคาร</span>
                                    </label>
                                </div>
                            </div>

                            <!-- กล่องลากวาง/เลือกไฟล์สลิป -->
                            <div class="form-group">
                                <label class="form-label">ภาพสลิปหลักฐานการโอนเงิน: <span class="required">*</span></label>
                                <div class="file-upload" id="slipUploadZone">
                                    <input type="file" name="slip" id="slipFile" accept="image/jpeg,image/png,image/webp,image/gif" style="display: none;" required>
                                    <div class="file-upload-content" id="fileUploadPrompt">
                                        <span class="file-upload-icon">📄</span>
                                        <p class="file-upload-title">ลากไฟล์สลิปมาวางที่นี่ หรือ <strong>คลิกเพื่อเลือกไฟล์</strong></p>
                                        <span class="file-upload-hint">รองรับไฟล์ JPG, PNG, WEBP (ขนาดไม่เกิน 5 MB)</span>
                                    </div>
                                    <div id="filePreview" class="file-preview-box"></div>
                                </div>
                            </div>

                            <div class="form-submit-row">
                                <button type="submit" class="btn btn-primary btn-pill btn-lg w-100">
                                    <?= $payment ? '🔄 บันทึกสลิปใหม่' : '✔ ยืนยันการชำระเงิน' ?>
                                </button>
                            </div>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <!-- คอลัมน์ขวา: สรุปคำสั่งซื้อและที่อยู่จัดส่ง -->
            <aside class="payment-summary-col">
                <div class="order-summary-card">
                    <h2 class="summary-card-title">สรุปคำสั่งซื้อ</h2>
                    <div class="summary-order-meta">
                        <div class="meta-row">
                            <span>เลขที่คำสั่งซื้อ:</span>
                            <strong><?= sanitize($order['order_number']) ?></strong>
                        </div>
                        <div class="meta-row">
                            <span>วันที่สั่งซื้อ:</span>
                            <span><?= thaiDateTime($order['created_at']) ?></span>
                        </div>
                        <div class="meta-row">
                            <span>สถานะคำสั่งซื้อ:</span>
                            <?= getStatusBadge($order['status']) ?>
                        </div>
                    </div>

                    <!-- รายการสินค้า -->
                    <div class="summary-items-list">
                        <?php foreach ($orderItems as $item): ?>
                            <div class="summary-item-row">
                                <div class="item-name-qty">
                                    <span class="item-name"><?= sanitize($item['name'] ?? 'สินค้า') ?></span>
                                    <span class="item-qty">x <?= (int) $item['quantity'] ?></span>
                                </div>
                                <span class="item-price"><?= formatPrice($item['subtotal']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- สรุปตัวเลขราคา -->
                    <div class="summary-price-breakdown">
                        <div class="price-row">
                            <span>ยอดรวมสินค้า</span>
                            <span><?= formatPrice($order['total_amount']) ?></span>
                        </div>
                        <div class="price-row">
                            <span>ค่าจัดส่ง</span>
                            <span><?= (float) $order['shipping_fee'] > 0 ? formatPrice($order['shipping_fee']) : 'ฟรี' ?></span>
                        </div>
                        <div class="price-row total-row">
                            <span>ยอดรวมสุทธิ</span>
                            <span class="total-amount"><?= formatPrice($grandTotal) ?></span>
                        </div>
                    </div>

                    <!-- ข้อมูลการจัดส่ง -->
                    <div class="summary-delivery-info">
                        <h3>ข้อมูลการจัดส่ง</h3>
                        <p class="delivery-address">📍 <?= nl2br(sanitize($order['delivery_address'])) ?></p>
                        <p class="delivery-phone">📞 โทร: <?= sanitize($order['phone']) ?></p>
                        <?php if (!empty($order['note'])): ?>
                            <p class="delivery-note">📝 หมายเหตุ: <?= sanitize($order['note']) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="summary-card-footer">
                        <a href="<?= SITE_URL ?>/order-tracking.php?id=<?= (int) $order['id'] ?>" class="btn btn-outline btn-pill w-100">
                            ดูหน้ารายละเอียดคำสั่งซื้อ
                        </a>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
