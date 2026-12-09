<?php
/**
 * Admin Sidebar Navigation
 * ร้านเฉาก๊วยออนไลน์
 */

// ดึงจำนวนรายการที่รอดำเนินการสำหรับแสดง badge
$sidebarPendingPayments = 0;
$sidebarPendingOrders = 0;
try {
    $sidebarPendingPayments = (int) (fetchOne("SELECT COUNT(*) AS c FROM payments WHERE status = 'pending'")['c'] ?? 0);
    $sidebarPendingOrders = (int) (fetchOne("SELECT COUNT(*) AS c FROM orders WHERE status = 'pending'")['c'] ?? 0);
} catch (Exception $e) {
    // ignore
}
?>
<aside class="admin-sidebar">
    <div class="sidebar-header">
        <h2>🍵 <?= SITE_NAME ?></h2>
        <small>ระบบจัดการร้านค้าหลังบ้าน</small>
    </div>

    <ul class="sidebar-nav">
        <li>
            <a href="<?= SITE_URL ?>/admin/index.php" class="<?= ($currentPage ?? '') === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon">📊</span>
                <span>แดชบอร์ด</span>
            </a>
        </li>
        <li>
            <a href="<?= SITE_URL ?>/admin/products.php" class="<?= ($currentPage ?? '') === 'products' ? 'active' : '' ?>">
                <span class="nav-icon">📦</span>
                <span>จัดการสินค้า</span>
            </a>
        </li>
        <li>
            <a href="<?= SITE_URL ?>/admin/categories.php" class="<?= ($currentPage ?? '') === 'categories' ? 'active' : '' ?>">
                <span class="nav-icon">📂</span>
                <span>หมวดหมู่สินค้า</span>
            </a>
        </li>
        <li>
            <a href="<?= SITE_URL ?>/admin/orders.php" class="<?= ($currentPage ?? '') === 'orders' ? 'active' : '' ?>">
                <span class="nav-icon">📋</span>
                <span style="flex: 1;">คำสั่งซื้อ</span>
                <?php if ($sidebarPendingOrders > 0): ?>
                    <span class="badge" style="background: #FF9800; color: #fff; padding: 2px 7px; border-radius: 10px; font-size: 11px;">
                        <?= $sidebarPendingOrders ?>
                    </span>
                <?php endif; ?>
            </a>
        </li>
        <li>
            <a href="<?= SITE_URL ?>/admin/payments.php" class="<?= ($currentPage ?? '') === 'payments' ? 'active' : '' ?>">
                <span class="nav-icon">💳</span>
                <span style="flex: 1;">ตรวจสอบสลิป</span>
                <?php if ($sidebarPendingPayments > 0): ?>
                    <span class="badge" style="background: #F44336; color: #fff; padding: 2px 7px; border-radius: 10px; font-size: 11px;">
                        <?= $sidebarPendingPayments ?>
                    </span>
                <?php endif; ?>
            </a>
        </li>
        <li>
            <a href="<?= SITE_URL ?>/admin/members.php" class="<?= ($currentPage ?? '') === 'members' ? 'active' : '' ?>">
                <span class="nav-icon">👥</span>
                <span>จัดการสมาชิก</span>
            </a>
        </li>
        <li>
            <a href="<?= SITE_URL ?>/admin/survey-results.php" class="<?= ($currentPage ?? '') === 'survey' ? 'active' : '' ?>">
                <span class="nav-icon">⭐</span>
                <span>ผลประเมินความพึงพอใจ</span>
            </a>
        </li>
        <li style="border-top: 1px solid rgba(255,255,255,0.1); margin-top: 12px; padding-top: 8px;">
            <a href="<?= SITE_URL ?>/" target="_blank">
                <span class="nav-icon">🌐</span>
                <span>ดูหน้าร้าน (Website)</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <a href="<?= SITE_URL ?>/admin/login.php?action=logout" onclick="return confirm('ต้องการออกจากระบบหรือไม่?');">
            <span>🚪</span>
            <span>ออกจากระบบ</span>
        </a>
    </div>
</aside>
