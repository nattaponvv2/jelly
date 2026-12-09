<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$statuses = ['pending', 'confirmed', 'preparing', 'delivering', 'completed', 'cancelled'];
$selectedStatus = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
if (!in_array($selectedStatus, $statuses, true)) {
    $selectedStatus = '';
}

$sql = "SELECT o.*, u.full_name, u.username
        FROM orders o
        LEFT JOIN users u ON u.id = o.user_id";
$params = [];
if ($selectedStatus !== '') {
    $sql .= " WHERE o.status = ?";
    $params[] = $selectedStatus;
}
$sql .= " ORDER BY o.created_at DESC";
$orders = fetchAll($sql, $params);
$currentPage = 'orders';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการคำสั่งซื้อ | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css?v=20261125">
</head>
<body>
<div class="admin-wrapper">
    <?php include __DIR__ . '/_sidebar.php'; ?>
    <div class="admin-content">
        <div class="admin-topbar">
            <h1>คำสั่งซื้อ</h1>
            <div class="user-info">สวัสดี, <?= sanitize($_SESSION['full_name'] ?? $_SESSION['username']) ?></div>
        </div>
        <div class="content-body">
            <?= displayFlash() ?>
            <div class="card">
                <div class="card-header">
                    <h2>รายการคำสั่งซื้อ</h2>
                    <form method="get" action="<?= SITE_URL ?>/admin/orders.php">
                        <label for="status">กรองสถานะ</label>
                        <select id="status" name="status" onchange="this.form.submit()">
                            <option value="">ทั้งหมด</option>
                            <?php foreach ($statuses as $status): ?>
                                <option value="<?= sanitize($status) ?>" <?= $selectedStatus === $status ? 'selected' : '' ?>>
                                    <?= sanitize(getStatusText($status)) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <div class="card-body">
                    <?php if (empty($orders)): ?>
                        <div class="empty-state"><p>ยังไม่มีคำสั่งซื้อในสถานะนี้</p></div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>เลขที่</th><th>ลูกค้า</th><th>ยอดรวม</th>
                                        <th>สถานะ</th><th>วันที่สั่ง</th><th>จัดการ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orders as $order): ?>
                                        <tr>
                                            <td><strong><?= sanitize($order['order_number']) ?></strong></td>
                                            <td><?= sanitize($order['full_name'] ?? $order['username'] ?? '-') ?></td>
                                            <td><?= formatPrice($order['total_amount'] + $order['shipping_fee']) ?></td>
                                            <td><?= getStatusBadge($order['status']) ?></td>
                                            <td><?= thaiDateTime($order['created_at']) ?></td>
                                            <td><a class="btn btn-sm btn-info" href="<?= SITE_URL ?>/admin/order-detail.php?id=<?= (int) $order['id'] ?>">รายละเอียด</a></td>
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
