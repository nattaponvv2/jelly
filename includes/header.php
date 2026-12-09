<?php
/**
 * Header & Navigation
 * Shared header and navigation (ธีมสมุดสเก็ตช์ — ดู assets/css/sketchbook-theme.css)
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$cartCount = getCartCount();
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$hasMasonryProducts = $currentPage === 'products.php';
$hasCommerceStyles = in_array(
    $currentPage,
    ['product-detail.php', 'cart.php', 'checkout.php', 'payment.php', 'login.php', 'register.php', 'profile.php', 'order-tracking.php'],
    true
);
$activeNavPage = 'none';

if ($currentPage === 'index.php') {
    $activeNavPage = 'home';
} elseif (in_array($currentPage, ['products.php', 'product-detail.php'], true)) {
    $activeNavPage = 'products';
} elseif ($currentPage === 'about.php') {
    $activeNavPage = 'about';
} elseif (in_array($currentPage, ['order-tracking.php', 'payment.php'], true)) {
    $activeNavPage = 'tracking';
}

$navItems = [
    ['label' => 'หน้าแรก', 'url' => SITE_URL . '/', 'active' => $activeNavPage === 'home', 'class' => ''],
    ['label' => 'เมนู', 'url' => SITE_URL . '/products.php', 'active' => $activeNavPage === 'products', 'class' => ''],
    ['label' => 'เกี่ยวกับเรา', 'url' => SITE_URL . '/about.php', 'active' => $activeNavPage === 'about', 'class' => ''],
];
if (isLoggedIn()) {
    $navItems[] = [
        'label' => 'ติดตามคำสั่งซื้อ',
        'url' => SITE_URL . '/order-tracking.php',
        'active' => $activeNavPage === 'tracking',
        'class' => 'top-link--wide',
    ];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? sanitize($pageTitle) . ' | ' : ''; ?><?php echo SITE_NAME; ?></title>
    <meta name="description" content="ร้านเฉาก๊วยออนไลน์ เฉาก๊วยสมุนไพรพื้นบ้านสดใหม่ทุกวัน หอม นุ่ม หนึบ แก้ร้อนใน ดับกระหาย เมืองนครปฐม สั่งออนไลน์ง่าย ส่งตรงถึงบ้าน">
    <meta name="theme-color" content="#ece7dc">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo isset($pageTitle) ? sanitize($pageTitle) . ' | ' : ''; ?><?php echo SITE_NAME; ?>">
    <meta property="og:description" content="เฉาก๊วยสมุนไพรสดใหม่ทุกวัน สรรพคุณแก้ร้อนใน ดับกระหาย เหมาะกับอากาศเมืองไทย สั่งเลย">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🍵</text></svg>">
    <link rel="preload" href="<?php echo SITE_URL; ?>/assets/sketchbook/instrument-serif.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@300;400;500;600;700&family=Noto+Serif+Thai:wght@300;400;600;700&family=Sriracha&display=swap" rel="stylesheet">
    <?php
    $cssVer = static function (string $file): string {
        $path = __DIR__ . '/../assets/css/' . $file;
        return is_file($path) ? (string) filemtime($path) : '1';
    };
    ?>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css?v=<?php echo $cssVer('style.css'); ?>">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/responsive.css?v=<?php echo $cssVer('responsive.css'); ?>">
    <?php if ($hasMasonryProducts): ?>
        <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/masonry-products.css?v=<?php echo $cssVer('masonry-products.css'); ?>">
    <?php endif; ?>
    <?php if ($hasCommerceStyles): ?>
        <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/commerce.css?v=<?php echo $cssVer('commerce.css'); ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/sketchbook-theme.css?v=<?php echo $cssVer('sketchbook-theme.css'); ?>">
    <?php if (isset($pageStylesheet)): ?>
        <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/<?php echo rawurlencode($pageStylesheet); ?>?v=<?php echo $cssVer($pageStylesheet); ?>">
    <?php endif; ?>
</head>
<body class="<?php echo isset($bodyClass) ? sanitize($bodyClass) : ''; ?>">
<div class="wash" aria-hidden="true"></div>

<header class="top" id="mainNav">
    <a class="name" href="<?php echo SITE_URL; ?>/"><?php echo SITE_NAME; ?></a>
    <nav aria-label="เมนูหลัก">
        <?php foreach ($navItems as $navItem): ?>
            <a href="<?php echo $navItem['url']; ?>" class="top-link <?php echo $navItem['class']; ?>"<?php echo $navItem['active'] ? ' aria-current="page"' : ''; ?>><?php echo sanitize($navItem['label']); ?></a>
        <?php endforeach; ?>
        <div class="top-socials">
            <a href="<?php echo SITE_URL; ?>/cart.php" class="icon-btn nav-cart" title="ตะกร้าสินค้า"
               aria-label="ตะกร้าสินค้า (<?php echo (int) $cartCount; ?> ชิ้น)"<?php echo $currentPage === 'cart.php' ? ' aria-current="page"' : ''; ?>>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 4h2.2l2.1 10.6a1.6 1.6 0 0 0 1.6 1.3h8.4a1.6 1.6 0 0 0 1.6-1.2L20.6 8H6.1"/><circle cx="9.6" cy="19.6" r="1.2"/><circle cx="17" cy="19.6" r="1.2"/></svg>
                <?php if ($cartCount > 0): ?>
                    <span class="cart-count"><?php echo (int) $cartCount; ?></span>
                <?php endif; ?>
            </a>

            <?php if (isLoggedIn()): ?>
                <div class="nav-user-menu">
                    <button class="icon-btn nav-user-btn" id="userMenuBtn" type="button" title="บัญชีของฉัน"
                            aria-label="บัญชีของฉัน: <?php echo sanitize($_SESSION['full_name']); ?>" aria-haspopup="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8.4" r="4"/><path d="M4.2 20.4c1.4-3.6 4.4-5.4 7.8-5.4s6.4 1.8 7.8 5.4"/></svg>
                    </button>
                    <div class="user-dropdown" id="userDropdown">
                        <p class="user-dropdown-name"><?php echo sanitize($_SESSION['full_name']); ?></p>
                        <a href="<?php echo SITE_URL; ?>/profile.php">โปรไฟล์</a>
                        <a href="<?php echo SITE_URL; ?>/order-tracking.php">คำสั่งซื้อของฉัน</a>
                        <?php if (isAdmin()): ?>
                            <a href="<?php echo SITE_URL; ?>/admin/">จัดการร้าน</a>
                        <?php endif; ?>
                        <hr>
                        <a href="<?php echo SITE_URL; ?>/login.php?action=logout" class="logout-link">ออกจากระบบ</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?php echo SITE_URL; ?>/login.php" class="icon-btn" title="เข้าสู่ระบบ" aria-label="เข้าสู่ระบบ"<?php echo $currentPage === 'login.php' ? ' aria-current="page"' : ''; ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8.4" r="4"/><path d="M4.2 20.4c1.4-3.6 4.4-5.4 7.8-5.4s6.4 1.8 7.8 5.4"/></svg>
                </a>
            <?php endif; ?>

            <button class="icon-btn hamburger" id="hamburgerBtn" type="button" aria-label="เปิดเมนูทั้งหมด">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            </button>
        </div>
    </nav>
</header>

<!-- Mobile Menu Overlay -->
<div class="mobile-menu-overlay" id="mobileOverlay"></div>
<div class="mobile-menu" id="mobileMenu" aria-label="เมนูทั้งหมด">
    <div class="mobile-menu-header">
        <span class="logo-text"><?php echo SITE_NAME; ?></span>
        <button class="mobile-close" id="mobileCloseBtn" type="button" aria-label="ปิดเมนู">✕</button>
    </div>
    <nav class="mobile-nav-links">
        <a href="<?php echo SITE_URL; ?>/" class="<?php echo $activeNavPage === 'home' ? 'active' : ''; ?>">หน้าแรก</a>
        <a href="<?php echo SITE_URL; ?>/products.php" class="<?php echo $activeNavPage === 'products' ? 'active' : ''; ?>">เมนู</a>
        <a href="<?php echo SITE_URL; ?>/about.php" class="<?php echo $activeNavPage === 'about' ? 'active' : ''; ?>">เกี่ยวกับเรา</a>
        <a href="<?php echo SITE_URL; ?>/cart.php" class="<?php echo $currentPage === 'cart.php' ? 'active' : ''; ?>">ตะกร้าสินค้า (<?php echo $cartCount; ?>)</a>
        <?php if (isLoggedIn()): ?>
            <a href="<?php echo SITE_URL; ?>/profile.php" class="<?php echo $currentPage === 'profile.php' ? 'active' : ''; ?>">โปรไฟล์</a>
            <a href="<?php echo SITE_URL; ?>/order-tracking.php" class="<?php echo $activeNavPage === 'tracking' ? 'active' : ''; ?>">ติดตามคำสั่งซื้อ</a>
            <?php if (isAdmin()): ?>
                <a href="<?php echo SITE_URL; ?>/admin/">จัดการร้าน</a>
            <?php endif; ?>
            <a href="<?php echo SITE_URL; ?>/login.php?action=logout">ออกจากระบบ</a>
        <?php else: ?>
            <a href="<?php echo SITE_URL; ?>/login.php" class="<?php echo $currentPage === 'login.php' ? 'active' : ''; ?>">เข้าสู่ระบบ</a>
            <a href="<?php echo SITE_URL; ?>/register.php" class="<?php echo $currentPage === 'register.php' ? 'active' : ''; ?>">สมัครสมาชิก</a>
        <?php endif; ?>
        <a href="<?php echo SITE_URL; ?>/survey.php" class="<?php echo $currentPage === 'survey.php' ? 'active' : ''; ?>">ประเมินความพึงพอใจ</a>
    </nav>
</div>

<main class="main-content">
    <?php echo displayFlash(); ?>
