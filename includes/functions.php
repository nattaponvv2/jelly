<?php
/**
 * Utility Functions
 * ร้านเฉาก๊วยออนไลน์
 */

/**
 * แสดงราคาแบบ ฿XX.XX
 * @param float $price
 * @return string
 */
function formatPrice($price) {
    return '฿' . number_format($price, 2);
}

/**
 * สร้างเลขที่คำสั่งซื้อ เช่น GJ-20261119-0001
 * @return string
 */
function generateOrderNumber() {
    $date = date('Ymd');
    $last = fetchOne(
        "SELECT order_number FROM orders WHERE order_number LIKE ? ORDER BY id DESC LIMIT 1",
        ["GJ-$date-%"]
    );

    if ($last) {
        $lastNum = (int) substr($last['order_number'], -4);
        $newNum = $lastNum + 1;
    } else {
        $newNum = 1;
    }

    return 'GJ-' . $date . '-' . str_pad($newNum, 4, '0', STR_PAD_LEFT);
}

/**
 * แปลงสถานะออร์เดอร์เป็นข้อความภาษาไทย
 * @param string $status
 * @return string
 */
function getStatusText($status) {
    $statuses = [
        'pending'    => 'รอชำระเงิน',
        'confirmed'  => 'ยืนยันแล้ว',
        'preparing'  => 'กำลังจัดเตรียม',
        'delivering' => 'กำลังจัดส่ง',
        'completed'  => 'เสร็จสิ้น',
        'cancelled'  => 'ยกเลิก',
    ];
    return $statuses[$status] ?? $status;
}

/**
 * แปลงสถานะเป็น HTML badge สี
 * @param string $status
 * @return string
 */
function getStatusBadge($status) {
    $colors = [
        'pending'    => '#D4A843',
        'confirmed'  => '#2196F3',
        'preparing'  => '#FF9800',
        'delivering' => '#9C27B0',
        'completed'  => '#4CAF50',
        'cancelled'  => '#F44336',
    ];
    $color = $colors[$status] ?? '#999';
    $text = getStatusText($status);
    return '<span class="status-badge" style="background-color:' . $color . '">' . $text . '</span>';
}

/**
 * แปลงสถานะ payment เป็นข้อความภาษาไทย
 * @param string $status
 * @return string
 */
function getPaymentStatusText($status) {
    $statuses = [
        'pending'  => 'รอตรวจสอบ',
        'verified' => 'ตรวจสอบแล้ว',
        'rejected' => 'ปฏิเสธ',
    ];
    return $statuses[$status] ?? $status;
}

/**
 * อัปโหลดไฟล์สลิป
 * @param array $file ($_FILES['slip'])
 * @return array ['success' => bool, 'filename' => string, 'message' => string]
 */
function uploadSlip($file) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'เกิดข้อผิดพลาดในการอัปโหลด'];
    }

    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'ไฟล์มีขนาดใหญ่เกินไป (สูงสุด 5MB)'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        return ['success' => false, 'message' => 'รองรับเฉพาะไฟล์ jpg, png, gif, webp'];
    }

    $filename = 'slip_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
    $destination = UPLOAD_DIR . $filename;

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => true, 'filename' => $filename, 'message' => 'อัปโหลดสำเร็จ'];
    }

    return ['success' => false, 'message' => 'ไม่สามารถบันทึกไฟล์ได้'];
}

/**
 * อัปโหลดภาพสินค้า
 * @param array $file ($_FILES['image'])
 * @return array ['success' => bool, 'filename' => string, 'message' => string]
 */
function uploadProductImage($file) {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'เกิดข้อผิดพลาดในการอัปโหลด'];
    }

    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'ไฟล์มีขนาดใหญ่เกินไป (สูงสุด 5MB)'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        return ['success' => false, 'message' => 'รองรับเฉพาะไฟล์ jpg, png, gif, webp'];
    }

    $filename = 'product_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
    $destination = PRODUCT_IMG_DIR . $filename;

    if (!is_dir(PRODUCT_IMG_DIR)) {
        mkdir(PRODUCT_IMG_DIR, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => true, 'filename' => $filename, 'message' => 'อัปโหลดสำเร็จ'];
    }

    return ['success' => false, 'message' => 'ไม่สามารถบันทึกไฟล์ได้'];
}

/**
 * ป้องกัน XSS — sanitize output
 * @param string $str
 * @return string
 */
function sanitize($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * คำนวณค่าจัดส่ง
 * @param float $totalAmount ยอดรวมสินค้า
 * @return float
 */
function calculateShipping($totalAmount) {
    if ($totalAmount >= FREE_SHIPPING_MIN) {
        return 0;
    }
    return SHIPPING_FEE;
}

/**
 * แสดงข้อความ flash message
 * @param string $type 'success' | 'error' | 'warning' | 'info'
 * @param string $message
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * ดึง flash message และลบออก
 * @return array|null
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * แสดง flash message เป็น HTML
 * @return string
 */
function displayFlash() {
    $flash = getFlash();
    if (!$flash) return '';

    $type = sanitize($flash['type']);
    $message = sanitize($flash['message']);
    return '<div class="alert alert-' . $type . '">' . $message . '<button class="alert-close" onclick="this.parentElement.remove()">×</button></div>';
}

/**
 * ดึงจำนวนสินค้าในตะกร้า
 * @return int
 */
function getCartCount() {
    if (!isset($_SESSION['cart'])) return 0;
    $count = 0;
    foreach ($_SESSION['cart'] as $item) {
        $count += $item['quantity'];
    }
    return $count;
}

/**
 * ดึงยอดรวมตะกร้า
 * @return float
 */
function getCartTotal() {
    if (!isset($_SESSION['cart'])) return 0;
    $total = 0;
    foreach ($_SESSION['cart'] as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    return $total;
}

/**
 * ดึงสินค้าในตะกร้าจากฐานข้อมูล โดยใช้ราคาและสต็อกปัจจุบัน
 * @param bool $lockForUpdate ล็อกแถวสินค้าไว้ระหว่างสร้างคำสั่งซื้อ
 * @return array
 */
function fetchCartItems($lockForUpdate = false) {
    $cart = $_SESSION['cart'] ?? [];
    $quantities = [];

    foreach ($cart as $productId => $item) {
        if (!is_array($item)) {
            continue;
        }
        $id = filter_var($productId, FILTER_VALIDATE_INT);
        $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
        if ($id && $id > 0 && $quantity && $quantity > 0) {
            $quantities[$id] = $quantity;
        }
    }

    if (!$quantities) {
        return [];
    }

    $ids = array_keys($quantities);
    $placeholders = implode(', ', array_fill(0, count($ids), '?'));
    $sql = "SELECT p.id, p.name, p.description, p.price, p.image, p.stock,
                   p.is_active, c.name AS category_name
            FROM products p
            JOIN categories c ON c.id = p.category_id
            WHERE p.is_active = 1 AND p.id IN ($placeholders)
            ORDER BY p.id";

    if ($lockForUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $items = fetchAll($sql, $ids);
    foreach ($items as &$item) {
        $item['quantity'] = $quantities[(int) $item['id']];
        $item['subtotal'] = (float) $item['price'] * $item['quantity'];
    }
    unset($item);

    return $items;
}

/**
 * สร้าง CSRF token สำหรับแบบฟอร์มที่เปลี่ยนข้อมูล
 * @return string
 */
function getCsrfToken() {
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

/**
 * ตรวจสอบ CSRF token
 * @param mixed $token
 * @return bool
 */
function verifyCsrfToken($token) {
    return is_string($token)
        && isset($_SESSION['_csrf_token'])
        && hash_equals($_SESSION['_csrf_token'], $token);
}

/**
 * แสดงเวลาแบบไทย
 * @param string $datetime
 * @return string
 */
function thaiDateTime($datetime) {
    if (!$datetime) return '-';
    $timestamp = strtotime($datetime);
    $thaiMonths = [
        1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.',
        5 => 'พ.ค.', 6 => 'มิ.ย.', 7 => 'ก.ค.', 8 => 'ส.ค.',
        9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.'
    ];
    $day = date('j', $timestamp);
    $month = $thaiMonths[(int)date('n', $timestamp)];
    $year = date('Y', $timestamp) + 543;
    $time = date('H:i', $timestamp);
    return "$day $month $year $time น.";
}
