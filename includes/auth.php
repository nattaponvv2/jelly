<?php
/**
 * Authentication Functions
 * ร้านเฉาก๊วยออนไลน์
 */

require_once __DIR__ . '/db.php';

/**
 * สมัครสมาชิก
 * @param string $username
 * @param string $email
 * @param string $password
 * @param string $fullName
 * @param string $phone
 * @param string $address
 * @return array ['success' => bool, 'message' => string]
 */
function register($username, $email, $password, $fullName, $phone = '', $address = '') {
    // ตรวจสอบ username ซ้ำ
    $existing = fetchOne("SELECT id FROM users WHERE username = ?", [$username]);
    if ($existing) {
        return ['success' => false, 'message' => 'ชื่อผู้ใช้นี้มีอยู่ในระบบแล้ว'];
    }

    // ตรวจสอบ email ซ้ำ
    $existing = fetchOne("SELECT id FROM users WHERE email = ?", [$email]);
    if ($existing) {
        return ['success' => false, 'message' => 'อีเมลนี้มีอยู่ในระบบแล้ว'];
    }

    // ตรวจสอบความยาว password
    if (strlen($password) < 6) {
        return ['success' => false, 'message' => 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร'];
    }

    // เข้ารหัส password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // บันทึกลงฐานข้อมูล
    query(
        "INSERT INTO users (username, email, password_hash, full_name, phone, address) VALUES (?, ?, ?, ?, ?, ?)",
        [$username, $email, $passwordHash, $fullName, $phone, $address]
    );

    return ['success' => true, 'message' => 'สมัครสมาชิกสำเร็จ'];
}

/**
 * เข้าสู่ระบบ
 * @param string $usernameOrEmail
 * @param string $password
 * @return array ['success' => bool, 'message' => string]
 */
function login($usernameOrEmail, $password) {
    $user = fetchOne(
        "SELECT * FROM users WHERE username = ? OR email = ?",
        [$usernameOrEmail, $usernameOrEmail]
    );

    if (!$user) {
        return ['success' => false, 'message' => 'ไม่พบชื่อผู้ใช้หรืออีเมลนี้'];
    }

    if (!password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'message' => 'รหัสผ่านไม่ถูกต้อง'];
    }

    // บันทึก session
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];

    return ['success' => true, 'message' => 'เข้าสู่ระบบสำเร็จ'];
}

/**
 * ตรวจสอบว่าล็อกอินอยู่หรือไม่
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * ตรวจสอบว่าเป็น admin หรือไม่
 * @return bool
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * ดึงข้อมูลผู้ใช้ปัจจุบัน
 * @return array|false
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return false;
    }
    return fetchOne("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
}

/**
 * ออกจากระบบ
 */
function logout() {
    session_unset();
    session_destroy();
}

/**
 * บังคับล็อกอิน — redirect ไปหน้า login ถ้ายังไม่ล็อกอิน
 */
function requireLogin() {
    if (!isLoggedIn()) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

/**
 * บังคับ admin — redirect ไปหน้า admin login ถ้าไม่ใช่ admin
 */
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: ' . SITE_URL . '/admin/login.php');
        exit;
    }
}
