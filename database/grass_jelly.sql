-- =============================================
-- ฐานข้อมูล: ร้านเฉาก๊วยออนไลน์
-- สร้างโดย: โครงงานพัฒนากลยุทธ์การขายเฉาก๊วยออนไลน์
-- วิทยาลัยอาชีวศึกษานครปฐม
-- =============================================



-- =============================================
-- ตาราง: users (สมาชิก/ผู้ดูแลระบบ)
-- =============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(15) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- ตาราง: categories (หมวดหมู่สินค้า)
-- =============================================
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    image VARCHAR(255) DEFAULT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- ตาราง: products (สินค้า)
-- =============================================
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    description TEXT DEFAULT NULL,
    price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    image VARCHAR(255) DEFAULT NULL,
    stock INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- ตาราง: orders (คำสั่งซื้อ)
-- =============================================
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_number VARCHAR(20) NOT NULL UNIQUE,
    total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    shipping_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status ENUM('pending','confirmed','preparing','delivering','completed','cancelled') NOT NULL DEFAULT 'pending',
    delivery_address TEXT NOT NULL,
    phone VARCHAR(15) NOT NULL,
    note TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- ตาราง: order_items (รายการสินค้าในคำสั่งซื้อ)
-- =============================================
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- ตาราง: payments (การชำระเงิน)
-- =============================================
CREATE TABLE IF NOT EXISTS payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL UNIQUE,
    method ENUM('bank_transfer','qr_promptpay') NOT NULL DEFAULT 'bank_transfer',
    slip_image VARCHAR(255) DEFAULT NULL,
    status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
    paid_at DATETIME DEFAULT NULL,
    verified_at DATETIME DEFAULT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
-- ข้อมูลตัวอย่าง: Admin
-- username: admin, password: admin123
-- =============================================
INSERT INTO users (username, email, password_hash, full_name, phone, role) VALUES
('admin', 'admin@grassjelly.local', '$2y$10$QmfK/iRUWLKeUxa4r188k.LVBZFj5OFSAESnQWqCf2PNsZ6sjNuUC', 'ผู้ดูแลระบบ', '0812345678', 'admin');

-- =============================================
-- ข้อมูลตัวอย่าง: หมวดหมู่
-- =============================================
INSERT INTO categories (name, description, sort_order) VALUES
('เฉาก๊วยถ้วย', 'เฉาก๊วยสดแบบถ้วย พร้อมท็อปปิ้งหลากหลาย', 1),
('เครื่องดื่มเฉาก๊วย', 'เครื่องดื่มเฉาก๊วยเย็นชื่นใจ ดับกระหาย', 2),
('เฉาก๊วยกล่อง', 'เฉาก๊วยแพ็คกล่อง สำหรับทานที่บ้านหรือสั่งเป็นชุด', 3);

-- =============================================
-- ข้อมูลตัวอย่าง: สินค้า 7 รายการ
-- =============================================
INSERT INTO products (category_id, name, description, price, image, stock, is_active) VALUES
(1, 'เฉาก๊วยถ้วย (ดั้งเดิม)', 'เฉาก๊วยสูตรดั้งเดิม เนื้อนุ่มหนึบ ราดน้ำเชื่อมหอมหวาน เย็นชื่นใจ สูตรต้นตำรับที่ทำสดใหม่ทุกวัน', 25.00, 'product-1.jpg', 100, 1),
(1, 'เฉาก๊วยถ้วย (นมสด)', 'เฉาก๊วยเนื้อนุ่ม ราดนมสดหอมมัน กลมกล่อม ความอร่อยที่ลงตัว เหมาะสำหรับคนชอบรสชาติครีมมี่', 30.00, 'product-2.jpg', 100, 1),
(1, 'เฉาก๊วยถ้วย (ท็อปปิ้งมิกซ์)', 'เฉาก๊วยเนื้อนุ่มพร้อมท็อปปิ้งจัดเต็ม ลูกบัว ถั่วแดง ข้าวเหนียว ราดน้ำเชื่อม อร่อยคุ้มค่า', 35.00, 'product-3.jpg', 100, 1),
(2, 'น้ำเฉาก๊วย (แก้ว)', 'น้ำเฉาก๊วยเย็นชื่นใจ สดชื่น แก้ร้อนใน ดับกระหาย สรรพคุณดี ดื่มง่าย อร่อยทุกอึก', 20.00, 'product-4.jpg', 100, 1),
(2, 'น้ำเฉาก๊วยนมสด', 'น้ำเฉาก๊วยผสมนมสด หวานมัน ดื่มง่าย ให้ความสดชื่น เหมาะกับอากาศร้อนๆ ของเมืองไทย', 30.00, 'product-5.jpg', 100, 1),
(3, 'เฉาก๊วยกล่องใหญ่', 'เฉาก๊วยสดแพ็คกล่อง ปริมาณเยอะ สำหรับทานที่บ้าน แบ่งปันกับครอบครัว หรือเลี้ยงเพื่อน', 50.00, 'product-6.jpg', 50, 1),
(3, 'ชุดเฉาก๊วยปาร์ตี้', 'เฉาก๊วยกล่องใหญ่พร้อมน้ำเชื่อมและท็อปปิ้ง 3 อย่าง (ลูกบัว ถั่วแดง ข้าวเหนียว) คุ้มสุดๆ เหมาะจัดเลี้ยง', 120.00, 'product-7.jpg', 30, 1);

-- =============================================
-- ตาราง: satisfaction_surveys (แบบประเมินความพึงพอใจ)
-- q1-q10 = คะแนน 1-5 ตามข้อคำถามใน includes/survey.php
-- =============================================
CREATE TABLE IF NOT EXISTS satisfaction_surveys (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    respondent_type ENUM('student','staff','public') NOT NULL,
    gender ENUM('male','female','other') NOT NULL,
    q1 TINYINT UNSIGNED NOT NULL,
    q2 TINYINT UNSIGNED NOT NULL,
    q3 TINYINT UNSIGNED NOT NULL,
    q4 TINYINT UNSIGNED NOT NULL,
    q5 TINYINT UNSIGNED NOT NULL,
    q6 TINYINT UNSIGNED NOT NULL,
    q7 TINYINT UNSIGNED NOT NULL,
    q8 TINYINT UNSIGNED NOT NULL,
    q9 TINYINT UNSIGNED NOT NULL,
    q10 TINYINT UNSIGNED NOT NULL,
    suggestion TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_survey_created (created_at),
    CONSTRAINT fk_survey_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;