<?php
/**
 * จัดการสมาชิก (Admin Members)
 * ร้านเฉาก๊วยออนไลน์
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

$sql = "SELECT u.id, u.username, u.email, u.full_name, u.phone, u.address, u.created_at,
               COUNT(o.id) AS order_count,
               COALESCE(SUM(CASE WHEN o.status != 'cancelled' THEN (o.total_amount + o.shipping_fee) ELSE 0 END), 0) AS total_spent
        FROM users u
        LEFT JOIN orders o ON o.user_id = u.id
        WHERE u.role = 'customer'";

$params = [];
if ($search !== '') {
    $sql .= " AND (u.username LIKE ? OR u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $like = '%' . $search . '%';
    $params = [$like, $like, $like, $like];
}

$sql .= " GROUP BY u.id ORDER BY u.created_at DESC";
$members = fetchAll($sql, $params);

// สถิติสมาชิก
$totalMembers = fetchOne("SELECT COUNT(*) AS c FROM users WHERE role = 'customer'")['c'];
$orderingMembers = fetchOne("SELECT COUNT(DISTINCT user_id) AS c FROM orders WHERE user_id IS NOT NULL")['c'];

$currentPage = 'members';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการสมาชิก | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css?v=20261125">
    <style>
        .member-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #418613;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 16px;
        }
        .member-info-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .stats-mini-grid {
            display: flex;
            gap: 16px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .stats-mini-box {
            background: #fff;
            border: 1px solid #e0e0e0;
            padding: 14px 20px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .stats-mini-box strong {
            font-size: 20px;
            color: #418613;
        }
    </style>
</head>
<body>
<div class="admin-wrapper">
    <?php include __DIR__ . '/_sidebar.php'; ?>

    <div class="admin-content">
        <div class="admin-topbar">
            <h1>👥 จัดการสมาชิก</h1>
            <div class="user-info">สวัสดี, <?= sanitize($_SESSION['full_name'] ?? $_SESSION['username']) ?></div>
        </div>

        <div class="content-body">
            <?= displayFlash() ?>

            <!-- Mini Stats -->
            <div class="stats-mini-grid">
                <div class="stats-mini-box">
                    <span>สมาชิกทั้งหมด:</span>
                    <strong><?= (int) $totalMembers ?></strong> คน
                </div>
                <div class="stats-mini-box">
                    <span>สมาชิกที่เคยสั่งซื้อ:</span>
                    <strong style="color: #2e7d32;"><?= (int) $orderingMembers ?></strong> คน
                </div>
            </div>

            <!-- Search Form -->
            <div class="card" style="margin-bottom: 20px;">
                <div class="card-body" style="padding: 16px;">
                    <form method="GET" action="<?= SITE_URL ?>/admin/members.php" style="display: flex; gap: 10px; max-width: 500px;">
                        <input type="text" name="q" value="<?= sanitize($search) ?>" placeholder="ค้นหาชื่อ, username, อีเมล, เบอร์โทร..." class="form-control">
                        <button type="submit" class="btn btn-primary">ค้นหา</button>
                        <?php if ($search !== ''): ?>
                            <a href="<?= SITE_URL ?>/admin/members.php" class="btn btn-secondary">ล้าง</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Members Table -->
            <div class="card">
                <div class="card-header">
                    <h2>รายชื่อสมาชิก (<?= count($members) ?> คน)</h2>
                </div>
                <div class="card-body">
                    <?php if (empty($members)): ?>
                        <div class="empty-state text-center" style="padding: 40px 20px;">
                            <p>ไม่พบรายชื่อสมาชิกตามเงื่อนไข</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>สมาชิก</th>
                                        <th>อีเมล</th>
                                        <th>เบอร์โทร</th>
                                        <th>ที่อยู่จัดส่ง</th>
                                        <th>จำนวนออร์เดอร์</th>
                                        <th>ยอดซื้อสะสม</th>
                                        <th>วันที่สมัคร</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($members as $m): ?>
                                        <tr>
                                            <td>
                                                <div class="member-info-cell">
                                                    <div class="member-avatar">
                                                        <?= mb_substr(sanitize($m['full_name'] ?: $m['username']), 0, 1, 'UTF-8') ?>
                                                    </div>
                                                    <div>
                                                        <strong><?= sanitize($m['full_name'] ?: $m['username']) ?></strong>
                                                        <div style="font-size: 12px; color: #888;">@<?= sanitize($m['username']) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td><?= sanitize($m['email']) ?></td>
                                            <td><?= sanitize($m['phone'] ?: '-') ?></td>
                                            <td style="max-width: 220px; font-size: 13px; color: #555;">
                                                <?= nl2br(sanitize($m['address'] ?: '-')) ?>
                                            </td>
                                            <td style="text-align: center;">
                                                <?php if ((int)$m['order_count'] > 0): ?>
                                                    <span class="badge" style="background: #e8f5e9; color: #2e7d32; padding: 4px 10px; font-weight: 700;">
                                                        <?= (int) $m['order_count'] ?> ออร์เดอร์
                                                    </span>
                                                <?php else: ?>
                                                    <span style="color: #999; font-size: 13px;">0</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong style="color: #418613; font-size: 14px;">
                                                    <?= formatPrice($m['total_spent']) ?>
                                                </strong>
                                            </td>
                                            <td style="font-size: 13px; color: #777;">
                                                <?= thaiDateTime($m['created_at']) ?>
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
</body>
</html>
