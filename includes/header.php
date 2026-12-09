<?php
/**
 * Header & Navigation
 * Shared header and navigation
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

$cartCount = getCartCount();
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$hasMasonryProducts = in_array($currentPage, ['index.php', 'products.php'], true);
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
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? sanitize($pageTitle) . ' | ' : ''; ?><?php echo SITE_NAME; ?></title>
    <meta name="description" content="ร้านเฉาก๊วยออนไลน์ เฉาก๊วยสมุนไพรพื้นบ้านสดใหม่ทุกวัน หอม นุ่ม หนึบ แก้ร้อนใน ดับกระหาย เมืองนครปฐม สั่งออนไลน์ง่าย ส่งตรงถึงบ้าน">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?php echo isset($pageTitle) ? sanitize($pageTitle) . ' | ' : ''; ?><?php echo SITE_NAME; ?>">
    <meta property="og:description" content="เฉาก๊วยสมุนไพรสดใหม่ทุกวัน สรรพคุณแก้ร้อนใน ดับกระหาย เหมาะกับอากาศเมืองไทย สั่งเลย">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🍵</text></svg>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&family=Noto+Sans+Thai:wght@300;400;500;600;700&family=Noto+Serif+Thai:wght@400;600;700&display=swap" rel="stylesheet">
    <?php
    $cssVer = static function (string $file): string {
        $path = __DIR__ . '/../assets/css/' . $file;
        return is_file($path) ? (string) filemtime($path) : '1';
    };
    ?>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css?v=<?php echo $cssVer('style.css'); ?>">
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/responsive.css?v=<?php echo $cssVer('responsive.css'); ?>">
    <?php if (isset($pageStylesheet)): ?>
        <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/<?php echo rawurlencode($pageStylesheet); ?>?v=<?php echo $cssVer($pageStylesheet); ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/rubber-segment.css?v=<?php echo $cssVer('rubber-segment.css'); ?>">
    <?php if ($hasMasonryProducts): ?>
        <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/masonry-products.css?v=<?php echo $cssVer('masonry-products.css'); ?>">
    <?php endif; ?>
    <?php if ($hasCommerceStyles): ?>
        <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/commerce.css?v=<?php echo $cssVer('commerce.css'); ?>">
    <?php endif; ?>
</head>
<body class="<?php echo isset($bodyClass) ? sanitize($bodyClass) : ''; ?>">

<!-- Sticky Navigation -->
<header class="sticky-nav" id="mainNav">
    <div class="nav-container">
        <a href="<?php echo SITE_URL; ?>/" class="logo">
            <span class="logo-icon">🍵</span>
            <span class="logo-text"><?php echo SITE_NAME; ?></span>
        </a>

        <?php
        $navItems = [
            [
                'label' => 'หน้าแรก',
                'url' => SITE_URL . '/',
                'active' => $activeNavPage === 'home',
            ],
            [
                'label' => 'สินค้า',
                'url' => SITE_URL . '/products.php',
                'active' => $activeNavPage === 'products',
            ],
            [
                'label' => 'เกี่ยวกับเรา',
                'url' => SITE_URL . '/about.php',
                'active' => $activeNavPage === 'about',
            ],
        ];

        if (isLoggedIn()) {
            $navItems[] = [
                'label' => 'ติดตามคำสั่งซื้อ',
                'url' => SITE_URL . '/order-tracking.php',
                'active' => $activeNavPage === 'tracking',
            ];
        }
        ?>

        <nav class="nav-links rubber-segment" id="navLinks" role="radiogroup" aria-label="เมนูหลัก" data-equal data-draggable>
            <?php foreach ($navItems as $navItem): ?>
                <a href="<?php echo $navItem['url']; ?>"
                   class="rubber-segment__item<?php echo $navItem['active'] ? ' active' : ''; ?>"
                   role="radio"
                   aria-checked="<?php echo $navItem['active'] ? 'true' : 'false'; ?>"
                   tabindex="<?php echo $navItem['active'] ? '0' : '-1'; ?>"
                   <?php echo $navItem['active'] ? 'aria-current="page"' : ''; ?>>
                    <?php echo sanitize($navItem['label']); ?>
                </a>
            <?php endforeach; ?>

            <div class="rubber-segment__thumb" aria-hidden="true">
                <?php foreach ($navItems as $navItem): ?>
                    <span class="rubber-segment__item rubber-segment__copy">
                        <?php echo sanitize($navItem['label']); ?>
                    </span>
                <?php endforeach; ?>
            </div>
        </nav>

        <div class="nav-actions">
            <a href="<?php echo SITE_URL; ?>/cart.php" class="nav-cart" title="ตะกร้าสินค้า">
                <span class="cart-icon">🛒</span>
                <?php if ($cartCount > 0): ?>
                    <span class="cart-count"><?php echo $cartCount; ?></span>
                <?php endif; ?>
            </a>

            <?php if (isLoggedIn()): ?>
                <div class="nav-user-menu">
                    <button class="nav-user-btn" id="userMenuBtn">
                        <span class="user-icon">👤</span>
                        <span class="user-name"><?php echo sanitize($_SESSION['full_name']); ?></span>
                    </button>
                    <div class="user-dropdown" id="userDropdown">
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
                <a href="<?php echo SITE_URL; ?>/login.php" class="nav-login-btn">เข้าสู่ระบบ</a>
            <?php endif; ?>

            <a href="<?php echo SITE_URL; ?>/products.php" class="nav-order-btn home-nav-order">สั่งเลย</a>
        </div>

        <button class="hamburger" id="hamburgerBtn" aria-label="เมนู">
            <span></span>
            <span></span>
            <span></span>
        </button>
    </div>
</header>

<!-- Mobile Menu Overlay -->
<div class="mobile-menu-overlay" id="mobileOverlay"></div>
<div class="mobile-menu" id="mobileMenu">
    <div class="mobile-menu-header">
        <span class="logo-icon">🍵</span>
        <span class="logo-text"><?php echo SITE_NAME; ?></span>
        <button class="mobile-close" id="mobileCloseBtn">✕</button>
    </div>
    <nav class="mobile-nav-links">
        <a href="<?php echo SITE_URL; ?>/" class="<?php echo $activeNavPage === 'home' ? 'active' : ''; ?>">หน้าแรก</a>
        <a href="<?php echo SITE_URL; ?>/products.php" class="<?php echo $activeNavPage === 'products' ? 'active' : ''; ?>">สินค้า</a>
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
    </nav>
</div>

<main class="main-content">
    <?php echo displayFlash(); ?>
