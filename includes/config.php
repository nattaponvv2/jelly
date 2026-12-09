<?php
/**
 * ไฟล์ตั้งค่าหลักของระบบ
 * ร้านเฉาก๊วยออนไลน์ - InfinityFree
 */

// =============================================
// Environment variables override private host-specific settings.
// =============================================
$localDbConfigPath = __DIR__ . '/config.local.php';
$localDbConfig = is_file($localDbConfigPath) ? require $localDbConfigPath : [];

if (!is_array($localDbConfig)) {
    throw new UnexpectedValueException('includes/config.local.php must return an array.');
}

$dbHost = getenv('DB_HOST');
$dbName = getenv('DB_NAME');
$dbUser = getenv('DB_USER');
$dbPass = getenv('DB_PASS');

define('DB_HOST', $dbHost !== false && $dbHost !== '' ? $dbHost : ($localDbConfig['DB_HOST'] ?? 'sql311.infinityfree.com'));
define('DB_NAME', $dbName !== false && $dbName !== '' ? $dbName : ($localDbConfig['DB_NAME'] ?? 'if0_43486731_grass_jelly_shop'));
define('DB_USER', $dbUser !== false && $dbUser !== '' ? $dbUser : ($localDbConfig['DB_USER'] ?? 'if0_43486731'));
define('DB_PASS', $dbPass !== false && $dbPass !== '' ? $dbPass : ($localDbConfig['DB_PASS'] ?? ''));

// =============================================
// ข้อมูลเว็บไซต์
// =============================================
define('SITE_NAME', 'ร้านเฉาก๊วยออนไลน์');
define('SITE_TAGLINE', 'เฉาก๊วยสมุนไพร สดใหม่ทุกวัน');
// บนเครื่อง (localhost / XAMPP) ใช้ URL ของเครื่องอัตโนมัติ บนโฮสต์จริงใช้โดเมนจริง
$siteUrlEnv = getenv('SITE_URL');
$requestHost = $_SERVER['HTTP_HOST'] ?? '';
if ($siteUrlEnv !== false && $siteUrlEnv !== '') {
    define('SITE_URL', rtrim($siteUrlEnv, '/'));
} elseif (preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $requestHost)) {
    $projectRoot = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '');
    $basePath = ($docRoot !== '' && stripos($projectRoot, $docRoot) === 0) ? substr($projectRoot, strlen($docRoot)) : '';
    define('SITE_URL', 'http://' . $requestHost . rtrim($basePath, '/'));
} else {
    define('SITE_URL', 'https://mygrassjelly.page.gd');
}

// =============================================
// การอัปโหลดไฟล์
// =============================================
define('UPLOAD_DIR', __DIR__ . '/../uploads/slips/');
define('PRODUCT_IMG_DIR', __DIR__ . '/../assets/images/products/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024);
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// =============================================
// ค่าจัดส่ง
// =============================================
define('SHIPPING_FEE', 10.00);
define('FREE_SHIPPING_MIN', 100.00);

// =============================================
// ข้อมูลชำระเงิน
// =============================================
define('BANK_NAME', 'ธนาคารกสิกรไทย');
define('BANK_ACCOUNT', 'xxx-x-xxxxx-x');
define('BANK_ACCOUNT_NAME', 'ร้านเฉาก๊วยออนไลน์');
define('PROMPTPAY_NUMBER', '08x-xxx-xxxx');

// =============================================
// ข้อมูลติดต่อ
// =============================================
define('CONTACT_PHONE', '08x-xxx-xxxx');
define('CONTACT_EMAIL', 'grassjelly@example.com');
define('CONTACT_ADDRESS', 'วิทยาลัยอาชีวศึกษานครปฐม จ.นครปฐม');
define('CONTACT_LINE', '@grassjelly');
define('CONTACT_FACEBOOK', 'ร้านเฉาก๊วยออนไลน์');
define('CONTACT_INSTAGRAM', '@grassjelly_shop');

// =============================================
// เวลาจัดส่ง
// =============================================
define('DELIVERY_HOURS', '10:00 - 16:00 น.');
define('DELIVERY_DAYS', 'จันทร์ - ศุกร์');

// =============================================
// เริ่มต้น Session
// =============================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =============================================
// Error reporting สำหรับเว็บไซต์ออนไลน์
// =============================================
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
