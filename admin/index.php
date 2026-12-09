<?php
/**
 * หน้า Dashboard ผู้ดูแลระบบ
 * แสดงสถิติสรุป + ออร์เดอร์ล่าสุด
 * ร้านเฉาก๊วยออนไลน์
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// บังคับ admin
requireAdmin();

// =============================================
// ดึงข้อมูลสถิติ
// =============================================

// ออร์เดอร์วันนี้
$todayOrders = fetchOne(
    "SELECT COUNT(*) as count FROM orders WHERE DATE(created_at) = CURDATE()"
)['count'];

// ยอดขายวันนี้
$todayRevenue = fetchOne(
    "SELECT COALESCE(SUM(total_amount + shipping_fee), 0) as total FROM orders 
     WHERE DATE(created_at) = CURDATE() AND status != 'cancelled'"
)['total'];

// สมาชิกทั้งหมด
$totalMembers = fetchOne(
    "SELECT COUNT(*) as count FROM users WHERE role = 'customer'"
)['count'];

// สินค้าทั้งหมด
$totalProducts = fetchOne(
    "SELECT COUNT(*) as count FROM products"
)['count'];

// ออร์เดอร์รอดำเนินการ
$pendingOrders = fetchOne(
    "SELECT COUNT(*) as count FROM orders WHERE status = 'pending'"
)['count'];

// สลิปรอตรวจสอบ
$pendingPayments = fetchOne(
    "SELECT COUNT(*) as count FROM payments WHERE status = 'pending'"
)['count'];

// ออร์เดอร์ล่าสุด 10 รายการ
$recentOrders = fetchAll(
    "SELECT o.*, u.full_name, u.username 
     FROM orders o 
     LEFT JOIN users u ON o.user_id = u.id 
     ORDER BY o.created_at DESC 
     LIMIT 10"
);

// ตั้งค่าหน้าปัจจุบันสำหรับ sidebar
$currentPage = 'dashboard';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แดชบอร์ด - ระบบจัดการ | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css?v=20261125">
</head>
<body>
<div class="admin-wrapper">

    <!-- =============================================
         Sidebar
         ============================================= -->
    <?php include __DIR__ . '/_sidebar.php'; ?>

    <!-- =============================================
         Main Content
         ============================================= -->
    <div class="admin-content">
        <div class="admin-topbar">
            <h1>📊 แดชบอร์ด</h1>
            <div class="user-info">
                สวัสดี, <?= sanitize($_SESSION['full_name'] ?? $_SESSION['username']) ?>
            </div>
        </div>

        <div class="content-body">
            <!-- แสดง Flash Messages -->
            <?= displayFlash() ?>

            <!-- =============================================
                 การ์ดสถิติ
                 ============================================= -->
            <div class="stats-grid">
                <!-- ออร์เดอร์วันนี้ -->
                <div class="stat-card">
                    <div class="stat-icon bg-blue">📦</div>
                    <div class="stat-info">
                        <h3>ออร์เดอร์วันนี้</h3>
                        <div class="stat-value"><?= number_format($todayOrders) ?></div>
                    </div>
                </div>

                <!-- ยอดขายวันนี้ -->
                <div class="stat-card">
                    <div class="stat-icon bg-green">💰</div>
                    <div class="stat-info">
                        <h3>ยอดขายวันนี้</h3>
                        <div class="stat-value"><?= formatPrice($todayRevenue) ?></div>
                    </div>
                </div>

                <!-- สมาชิกทั้งหมด -->
                <a href="members.php" class="stat-card" style="text-decoration: none; color: inherit;">
                    <div class="stat-icon bg-purple">👥</div>
                    <div class="stat-info">
                        <h3>สมาชิกทั้งหมด</h3>
                        <div class="stat-value"><?= number_format($totalMembers) ?></div>
                    </div>
                </a>

                <!-- สินค้าทั้งหมด -->
                <a href="products.php" class="stat-card" style="text-decoration: none; color: inherit;">
                    <div class="stat-icon bg-teal">🍮</div>
                    <div class="stat-info">
                        <h3>สินค้าทั้งหมด</h3>
                        <div class="stat-value"><?= number_format($totalProducts) ?></div>
                    </div>
                </a>

                <!-- ออร์เดอร์รอดำเนินการ -->
                <a href="orders.php?status=pending" class="stat-card" style="text-decoration: none; color: inherit;">
                    <div class="stat-icon bg-orange">⏳</div>
                    <div class="stat-info">
                        <h3>ออร์เดอร์รอดำเนินการ</h3>
                        <div class="stat-value"><?= number_format($pendingOrders) ?></div>
                    </div>
                </a>

                <!-- สลิปรอตรวจสอบ -->
                <a href="payments.php?status=pending" class="stat-card" style="text-decoration: none; color: inherit; <?= $pendingPayments > 0 ? 'border: 2px solid #F44336;' : '' ?>">
                    <div class="stat-icon bg-red">🧾</div>
                    <div class="stat-info">
                        <h3>สลิปรอตรวจสอบ</h3>
                        <div class="stat-value" style="<?= $pendingPayments > 0 ? 'color: #F44336;' : '' ?>"><?= number_format($pendingPayments) ?></div>
                    </div>
                </a>
            </div>

            <!-- =============================================
                 ตารางออร์เดอร์ล่าสุด
                 ============================================= -->
            <div class="card">
                <div class="card-header">
                    <h2>📋 ออร์เดอร์ล่าสุด</h2>
                    <a href="orders.php" class="btn btn-sm btn-primary">ดูทั้งหมด →</a>
                </div>
                <div class="card-body">
                    <?php if (empty($recentOrders)): ?>
                        <div class="empty-state">
                            <div class="icon">📭</div>
                            <p>ยังไม่มีออร์เดอร์</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>เลขที่</th>
                                        <th>ลูกค้า</th>
                                        <th>ยอดรวม</th>
                                        <th>สถานะ</th>
                                        <th>วันที่สั่ง</th>
                                        <th>จัดการ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentOrders as $order): ?>
                                    <tr>
                                        <td><strong><?= sanitize($order['order_number']) ?></strong></td>
                                        <td><?= sanitize($order['full_name'] ?? $order['username'] ?? '-') ?></td>
                                        <td><?= formatPrice($order['total_amount'] + $order['shipping_fee']) ?></td>
                                        <td><?= getStatusBadge($order['status']) ?></td>
                                        <td><?= thaiDateTime($order['created_at']) ?></td>
                                        <td>
                                            <a href="order-detail.php?id=<?= $order['id'] ?>" class="btn btn-sm btn-info">ดูรายละเอียด</a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div><!-- /.content-body -->
    </div><!-- /.admin-content -->

</div><!-- /.admin-wrapper -->
</body>
</html>
