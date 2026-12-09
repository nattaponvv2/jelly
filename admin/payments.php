<?php
/**
 * จัดการและตรวจสอบสลิปการชำระเงิน (Admin Payments)
 * ร้านเฉาก๊วยออนไลน์
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

// กรองสถานะ
$status = is_string($_GET['status'] ?? null) ? trim($_GET['status']) : '';
if (!in_array($status, ['pending', 'verified', 'rejected'], true)) {
    $status = '';
}

// ค้นหา
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

// จัดการ Action อนุมัติ / ปฏิเสธ สลิป
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('error', 'เซสชันหมดอายุ กรุณาลองใหม่อีกครั้ง');
        header('Location: ' . SITE_URL . '/admin/payments.php' . ($status ? '?status=' . urlencode($status) : ''));
        exit;
    }

    $action = $_POST['action'] ?? '';
    $paymentId = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);

    if ($paymentId && $paymentId > 0) {
        $payment = fetchOne("SELECT * FROM payments WHERE id = ?", [$paymentId]);
        if (!$payment) {
            setFlash('error', 'ไม่พบข้อมูลการชำระเงินนี้');
            header('Location: ' . SITE_URL . '/admin/payments.php');
            exit;
        }

        $orderId = (int) $payment['order_id'];
        $connection = getConnection();

        if ($action === 'verify') {
            try {
                $connection->beginTransaction();

                // อัปเดตสถานะ payment
                query(
                    "UPDATE payments SET status = 'verified', verified_at = NOW() WHERE id = ?",
                    [$paymentId]
                );

                // ตรวจสอบและอัปเดตสถานะ order เป็น confirmed พร้อมตัดสต็อกสินค้า
                $order = fetchOne("SELECT id, status FROM orders WHERE id = ? FOR UPDATE", [$orderId]);
                if ($order && $order['status'] === 'pending') {
                    $items = fetchAll(
                        "SELECT product_id, quantity FROM order_items WHERE order_id = ?",
                        [$orderId]
                    );
                    foreach ($items as $item) {
                        $updateStock = query(
                            "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?",
                            [(int) $item['quantity'], (int) $item['product_id'], (int) $item['quantity']]
                        );
                        if ($updateStock->rowCount() !== 1) {
                            throw new RuntimeException('สต็อกสินค้าบางรายการไม่เพียงพอ จึงไม่สามารถยืนยันคำสั่งซื้อได้');
                        }
                    }
                    query("UPDATE orders SET status = 'confirmed' WHERE id = ?", [$orderId]);
                }

                $connection->commit();
                setFlash('success', 'อนุมัติการชำระเงินและยืนยันคำสั่งซื้อเรียบร้อยแล้ว');
            } catch (RuntimeException $e) {
                if ($connection->inTransaction()) {
                    $connection->rollBack();
                }
                setFlash('error', $e->getMessage());
            } catch (PDOException $e) {
                if ($connection->inTransaction()) {
                    $connection->rollBack();
                }
                error_log('Verify payment error: ' . $e->getMessage());
                setFlash('error', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล');
            }
        } elseif ($action === 'reject') {
            try {
                query("UPDATE payments SET status = 'rejected', verified_at = NOW() WHERE id = ?", [$paymentId]);
                setFlash('warning', 'ปฏิเสธสลิปการชำระเงินเรียบร้อยแล้ว');
            } catch (PDOException $e) {
                error_log('Reject payment error: ' . $e->getMessage());
                setFlash('error', 'เกิดข้อผิดพลาดในการบันทึกข้อมูล');
            }
        }
    }

    header('Location: ' . SITE_URL . '/admin/payments.php' . ($status ? '?status=' . urlencode($status) : ''));
    exit;
}

// นับจำนวนในแต่ละสถานะ
$counts = [
    'all' => fetchOne("SELECT COUNT(*) AS c FROM payments")['c'],
    'pending' => fetchOne("SELECT COUNT(*) AS c FROM payments WHERE status = 'pending'")['c'],
    'verified' => fetchOne("SELECT COUNT(*) AS c FROM payments WHERE status = 'verified'")['c'],
    'rejected' => fetchOne("SELECT COUNT(*) AS c FROM payments WHERE status = 'rejected'")['c'],
];

// ดึงรายการ payments
$sql = "SELECT p.*, o.order_number, o.total_amount, o.shipping_fee, o.status AS order_status,
               u.full_name, u.username, u.phone, u.email
        FROM payments p
        JOIN orders o ON o.id = p.order_id
        LEFT JOIN users u ON u.id = o.user_id";

$params = [];
$conditions = [];

if ($status !== '') {
    $conditions[] = "p.status = ?";
    $params[] = $status;
}

if ($search !== '') {
    $conditions[] = "(o.order_number LIKE ? OR u.full_name LIKE ? OR u.phone LIKE ?)";
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if (!empty($conditions)) {
    $sql .= " WHERE " . implode(' AND ', $conditions);
}

$sql .= " ORDER BY (p.status = 'pending') DESC, p.paid_at DESC";
$payments = fetchAll($sql, $params);

$currentPage = 'payments';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตรวจสอบสลิปชำระเงิน | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css?v=20261125">
    <style>
        .filter-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .filter-tab {
            padding: 8px 16px;
            background: #fff;
            border: 1px solid #ddd;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            color: #555;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.2s;
        }
        .filter-tab:hover {
            border-color: #418613;
            color: #418613;
        }
        .filter-tab.active {
            background: #418613;
            border-color: #418613;
            color: #fff;
        }
        .filter-tab .badge {
            background: rgba(0,0,0,0.12);
            color: inherit;
            padding: 2px 7px;
            border-radius: 10px;
            font-size: 12px;
        }
        .filter-tab.active .badge {
            background: rgba(255,255,255,0.25);
            color: #fff;
        }
        .slip-thumb-btn {
            border: 1px solid #ddd;
            padding: 3px;
            background: #fff;
            cursor: pointer;
            display: inline-block;
            border-radius: 4px;
            transition: transform 0.2s;
        }
        .slip-thumb-btn:hover {
            transform: scale(1.05);
            border-color: #418613;
        }
        .slip-thumb-img {
            width: 50px;
            height: 60px;
            object-fit: cover;
            display: block;
        }
        /* Modal Lightbox */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.75);
            z-index: 9999;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .modal-overlay.show {
            display: flex;
        }
        .modal-box {
            background: #fff;
            max-width: 540px;
            width: 100%;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
            position: relative;
        }
        .modal-header {
            padding: 14px 20px;
            background: #000;
            color: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-close {
            background: transparent;
            border: 0;
            color: #fff;
            font-size: 24px;
            cursor: pointer;
            line-height: 1;
        }
        .modal-body {
            padding: 20px;
            text-align: center;
            max-height: 75vh;
            overflow-y: auto;
        }
        .modal-body img {
            max-width: 100%;
            height: auto;
            border-radius: 4px;
            border: 1px solid #ddd;
        }
        .search-form-inline {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .search-form-inline input {
            max-width: 300px;
        }
    </style>
</head>
<body>
<div class="admin-wrapper">
    <?php include __DIR__ . '/_sidebar.php'; ?>

    <div class="admin-content">
        <div class="admin-topbar">
            <h1>💳 ตรวจสอบสลิปชำระเงิน</h1>
            <div class="user-info">สวัสดี, <?= sanitize($_SESSION['full_name'] ?? $_SESSION['username']) ?></div>
        </div>

        <div class="content-body">
            <?= displayFlash() ?>

            <!-- Filter Tabs -->
            <div class="filter-tabs">
                <a href="<?= SITE_URL ?>/admin/payments.php" class="filter-tab <?= $status === '' ? 'active' : '' ?>">
                    ทั้งหมด <span class="badge"><?= (int) $counts['all'] ?></span>
                </a>
                <a href="<?= SITE_URL ?>/admin/payments.php?status=pending" class="filter-tab <?= $status === 'pending' ? 'active' : '' ?>" style="<?= $counts['pending'] > 0 && $status !== 'pending' ? 'border-color: #d97706; color: #d97706;' : '' ?>">
                    ⏳ รอตรวจสอบ <span class="badge"><?= (int) $counts['pending'] ?></span>
                </a>
                <a href="<?= SITE_URL ?>/admin/payments.php?status=verified" class="filter-tab <?= $status === 'verified' ? 'active' : '' ?>">
                    ✅ ตรวจสอบแล้ว <span class="badge"><?= (int) $counts['verified'] ?></span>
                </a>
                <a href="<?= SITE_URL ?>/admin/payments.php?status=rejected" class="filter-tab <?= $status === 'rejected' ? 'active' : '' ?>">
                    ❌ ถูกปฏิเสธ <span class="badge"><?= (int) $counts['rejected'] ?></span>
                </a>
            </div>

            <!-- Search Bar -->
            <form method="GET" action="<?= SITE_URL ?>/admin/payments.php" class="search-form-inline">
                <?php if ($status !== ''): ?>
                    <input type="hidden" name="status" value="<?= sanitize($status) ?>">
                <?php endif; ?>
                <input type="text" name="q" value="<?= sanitize($search) ?>" placeholder="ค้นหาเลขออร์เดอร์, ชื่อลูกค้า, เบอร์โทร..." class="form-control">
                <button type="submit" class="btn btn-primary">ค้นหา</button>
                <?php if ($search !== ''): ?>
                    <a href="<?= SITE_URL ?>/admin/payments.php<?= $status ? '?status=' . urlencode($status) : '' ?>" class="btn btn-secondary">ล้างการค้นหา</a>
                <?php endif; ?>
            </form>

            <div class="card">
                <div class="card-header">
                    <h2>รายการแจ้งชำระเงิน</h2>
                    <span>พบ <?= count($payments) ?> รายการ</span>
                </div>
                <div class="card-body">
                    <?php if (empty($payments)): ?>
                        <div class="empty-state text-center" style="padding: 40px 20px;">
                            <p>ไม่มีรายการแจ้งชำระเงินในหมวดหมู่นี้</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>เลขออร์เดอร์</th>
                                        <th>ลูกค้า</th>
                                        <th>ยอดชำระ</th>
                                        <th>ช่องทาง</th>
                                        <th>สลิปโอนเงิน</th>
                                        <th>เวลาแนบสลิป</th>
                                        <th>สถานะสลิป</th>
                                        <th>จัดการ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payments as $p): ?>
                                        <?php $pTotal = (float) $p['total_amount'] + (float) $p['shipping_fee']; ?>
                                        <tr style="<?= $p['status'] === 'pending' ? 'background-color: #fffdf5;' : '' ?>">
                                            <td>
                                                <a href="<?= SITE_URL ?>/admin/order-detail.php?id=<?= (int) $p['order_id'] ?>" style="color: #418613; font-weight: 700;">
                                                    <?= sanitize($p['order_number']) ?>
                                                </a>
                                            </td>
                                            <td>
                                                <strong><?= sanitize($p['full_name'] ?? $p['username'] ?? '-') ?></strong>
                                                <div style="font-size: 12px; color: #777;"><?= sanitize($p['phone'] ?? '-') ?></div>
                                            </td>
                                            <td>
                                                <strong style="color: #000; font-size: 15px;"><?= formatPrice($pTotal) ?></strong>
                                            </td>
                                            <td>
                                                <?= $p['method'] === 'qr_promptpay' ? '📱 พร้อมเพย์ QR' : '🏦 บัญชีธนาคาร' ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($p['slip_image'])): ?>
                                                    <button type="button" class="slip-thumb-btn" onclick="openSlipModal('<?= SITE_URL ?>/uploads/slips/<?= sanitize($p['slip_image']) ?>', '<?= sanitize($p['order_number']) ?>', '<?= formatPrice($pTotal) ?>')">
                                                        <img src="<?= SITE_URL ?>/uploads/slips/<?= sanitize($p['slip_image']) ?>" alt="สลิป" class="slip-thumb-img">
                                                    </button>
                                                <?php else: ?>
                                                    <span style="color: #999; font-size: 12px;">ไม่มีภาพ</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="font-size: 13px;"><?= thaiDateTime($p['paid_at']) ?></td>
                                            <td>
                                                <?php if ($p['status'] === 'verified'): ?>
                                                    <span class="badge bg-green" style="background:#4CAF50;color:#fff;padding:4px 10px;border-radius:12px;font-size:12px;">✅ ตรวจสอบแล้ว</span>
                                                <?php elseif ($p['status'] === 'pending'): ?>
                                                    <span class="badge bg-orange" style="background:#FF9800;color:#fff;padding:4px 10px;border-radius:12px;font-size:12px;">⏳ รอตรวจสอบ</span>
                                                <?php else: ?>
                                                    <span class="badge bg-red" style="background:#F44336;color:#fff;padding:4px 10px;border-radius:12px;font-size:12px;">❌ ปฏิเสธ</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group">
                                                    <?php if ($p['status'] === 'pending'): ?>
                                                        <form method="POST" action="<?= SITE_URL ?>/admin/payments.php" onsubmit="return confirm('ยืนยันอนุมัติสลิปและปรับสถานะคำสั่งซื้อเป็น ยืนยันแล้ว ?');">
                                                            <input type="hidden" name="csrf_token" value="<?= sanitize(getCsrfToken()) ?>">
                                                            <input type="hidden" name="action" value="verify">
                                                            <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-success">อนุมัติ</button>
                                                        </form>
                                                        <form method="POST" action="<?= SITE_URL ?>/admin/payments.php" onsubmit="return confirm('ยืนยันปฏิเสธสลิปนี้?');">
                                                            <input type="hidden" name="csrf_token" value="<?= sanitize(getCsrfToken()) ?>">
                                                            <input type="hidden" name="action" value="reject">
                                                            <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                                                            <button type="submit" class="btn btn-sm btn-danger">ปฏิเสธ</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <a href="<?= SITE_URL ?>/admin/order-detail.php?id=<?= (int) $p['order_id'] ?>" class="btn btn-sm btn-info">ดูออร์เดอร์</a>
                                                    <?php endif; ?>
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

<!-- Lightbox Modal -->
<div class="modal-overlay" id="slipModal" onclick="closeSlipModal(event)">
    <div class="modal-box" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h3 id="modalTitle" style="font-size: 16px; margin: 0;">สลิปโอนเงิน</h3>
            <button type="button" class="modal-close" onclick="closeSlipModal()">&times;</button>
        </div>
        <div class="modal-body">
            <img id="modalImg" src="" alt="สลิปขนาดเต็ม">
            <p id="modalAmount" style="margin-top: 14px; font-weight: 700; font-size: 16px; color: #418613;"></p>
        </div>
    </div>
</div>

<script>
function openSlipModal(imgSrc, orderNo, amount) {
    document.getElementById('modalImg').src = imgSrc;
    document.getElementById('modalTitle').textContent = 'สลิปโอนเงิน ออร์เดอร์ ' + orderNo;
    document.getElementById('modalAmount').textContent = 'ยอดชำระ: ' + amount;
    document.getElementById('slipModal').classList.add('show');
}
function closeSlipModal(e) {
    if (!e || e.target.id === 'slipModal' || e.target.classList.contains('modal-close')) {
        document.getElementById('slipModal').classList.remove('show');
    }
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeSlipModal();
});
</script>
</body>
</html>
