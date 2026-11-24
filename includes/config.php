
<?php
/**
 * ไฟล์ตั้งค่าหลักของระบบ
 * ร้านเฉาก๊วยออนไลน์ - InfinityFree
 */

// =============================================
// การเชื่อมต่อฐานข้อมูล InfinityFree
// =============================================
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'grass_jelly_shop');
define('DB_USER', getenv('DB_USER') ?: '');
define('DB_PASS', getenv('DB_PASS') ?: '');

// =============================================
// ข้อมูลเว็บไซต์
// =============================================
define('SITE_NAME', 'ร้านเฉาก๊วยออนไลน์');
define('SITE_TAGLINE', 'เฉาก๊วยสมุนไพร สดใหม่ทุกวัน');
define('SITE_URL', 'https://mygrassjelly.page.gd');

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
