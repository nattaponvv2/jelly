<?php
/**
 * Database Helper Functions
 * ร้านเฉาก๊วยออนไลน์
 */

require_once __DIR__ . '/config.php';

/**
 * สร้าง PDO connection
 * @return PDO
 */
function getConnection() {
    static $conn = null;
    if ($conn === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $conn = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("ไม่สามารถเชื่อมต่อฐานข้อมูลได้: " . $e->getMessage());
        }
    }
    return $conn;
}

/**
 * รัน query พร้อม prepared statement
 * @param string $sql
 * @param array $params
 * @return PDOStatement
 */
function query($sql, $params = []) {
    $conn = getConnection();
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * ดึงข้อมูลทั้งหมด
 * @param string $sql
 * @param array $params
 * @return array
 */
function fetchAll($sql, $params = []) {
    return query($sql, $params)->fetchAll();
}

/**
 * ดึงข้อมูลแถวเดียว
 * @param string $sql
 * @param array $params
 * @return array|false
 */
function fetchOne($sql, $params = []) {
    return query($sql, $params)->fetch();
}

/**
 * นับจำนวนแถว
 * @param string $sql
 * @param array $params
 * @return int
 */
function countRows($sql, $params = []) {
    return query($sql, $params)->rowCount();
}

/**
 * ดึง last insert id
 * @return string
 */
function lastInsertId() {
    return getConnection()->lastInsertId();
}
