# 🍵 แผนพัฒนาเว็บไซต์ร้านเฉาก๊วยออนไลน์

## เป้าหมาย
สร้างเว็บไซต์ขายเฉาก๊วยออนไลน์ด้วย PHP, HTML, CSS และ MySQL บน XAMPP localhost สำหรับโครงงานวิทยาลัยอาชีวศึกษานครปฐม โดยออกแบบดีไซน์ตามแนวทางของ [lafarmbakery.com](https://www.lafarmbakery.com/) ปรับให้เข้ากับธีมเฉาก๊วยไทย

---

## User Review Required

> [!IMPORTANT]
> **โปรดตรวจสอบรายการสินค้าตัวอย่าง** — ผมจัดเตรียมสินค้าตัวอย่าง 7 รายการไว้ในแผน (ดูหัวข้อ "ข้อมูลสินค้าตัวอย่าง") หากต้องการเปลี่ยนชื่อ ราคา หรือจำนวนสินค้า แจ้งได้เลยครับ

> [!IMPORTANT]
> **ภาพสินค้า** — ในขั้นตอนแรกจะใช้ภาพ placeholder ก่อน คุณสามารถใส่ภาพจริงทีหลังได้โดยวางไฟล์ในโฟลเดอร์ `assets/images/products/`

> [!WARNING]
> **ไม่มีระบบ Payment Gateway จริง** — เนื่องจากเป็นโครงงานนักศึกษาบน localhost ระบบชำระเงินจะเป็นแบบ "แจ้งโอน + แนบสลิป" ไม่ได้เชื่อมต่อ API ธนาคารจริง

---

## Open Questions

> [!NOTE]
> **ชื่อร้าน/แบรนด์** — เอกสารใช้ชื่อ "ร้านเฉาก๊วยออนไลน์" ต้องการใช้ชื่อนี้เลยหรือมีชื่อแบรนด์อื่น?

> [!NOTE]
> **QR Code ชำระเงิน** — ต้องการใส่ภาพ QR Code PromptPay ของร้านจริงหรือใช้ placeholder ก่อน?

---

## สถาปัตยกรรมระบบ (System Architecture)

```mermaid
flowchart TD
    subgraph Client["🌐 ฝั่งผู้ใช้ (Browser)"]
        A["HTML/CSS/JS"]
    end

    subgraph Server["🖥️ XAMPP Server"]
        B["Apache + PHP"]
        C["MySQL Database"]
    end

    A -->|"HTTP Request"| B
    B -->|"Query"| C
    C -->|"Result"| B
    B -->|"HTML Response"| A
```

```mermaid
flowchart LR
    subgraph Frontend["หน้าลูกค้า"]
        F1["🏠 หน้าแรก"]
        F2["📋 แคตตาล็อกสินค้า"]
        F3["🔍 รายละเอียดสินค้า"]
        F4["🛒 ตะกร้าสินค้า"]
        F5["📝 Checkout / สั่งซื้อ"]
        F6["💳 แจ้งชำระเงิน"]
        F7["📦 ติดตามสถานะ"]
        F8["👤 สมัคร / เข้าสู่ระบบ"]
        F9["👤 โปรไฟล์สมาชิก"]
    end

    subgraph Admin["หน้า Admin"]
        A1["📊 Dashboard"]
        A2["📦 จัดการสินค้า"]
        A3["📋 จัดการคำสั่งซื้อ"]
        A4["✅ ตรวจสอบสลิป"]
        A5["👥 จัดการสมาชิก"]
    end

    F1 --> F2 --> F3 --> F4 --> F5 --> F6 --> F7
    F8 --> F4
```

---

## โครงสร้างฐานข้อมูล (Database Schema)

```mermaid
erDiagram
    users {
        int id PK
        varchar username
        varchar email
        varchar password_hash
        varchar full_name
        varchar phone
        varchar address
        enum role "customer, admin"
        datetime created_at
    }

    categories {
        int id PK
        varchar name
        varchar description
        varchar image
        int sort_order
    }

    products {
        int id PK
        int category_id FK
        varchar name
        text description
        decimal price
        varchar image
        int stock
        tinyint is_active
        datetime created_at
    }

    orders {
        int id PK
        int user_id FK
        varchar order_number
        decimal total_amount
        decimal shipping_fee
        enum status "pending, confirmed, preparing, delivering, completed, cancelled"
        text delivery_address
        varchar phone
        text note
        datetime created_at
        datetime updated_at
    }

    order_items {
        int id PK
        int order_id FK
        int product_id FK
        int quantity
        decimal unit_price
        decimal subtotal
    }

    payments {
        int id PK
        int order_id FK
        enum method "bank_transfer, qr_promptpay"
        varchar slip_image
        enum status "pending, verified, rejected"
        datetime paid_at
        datetime verified_at
    }

    users ||--o{ orders : "places"
    orders ||--|{ order_items : "contains"
    products ||--o{ order_items : "in"
    categories ||--o{ products : "has"
    orders ||--o| payments : "paid_via"
```

---

## ข้อมูลสินค้าตัวอย่าง (7 รายการ)

| # | ชื่อสินค้า | หมวดหมู่ | ราคา | คำอธิบาย |
|---|---|---|---|---|
| 1 | เฉาก๊วยถ้วย (ดั้งเดิม) | เฉาก๊วยถ้วย | ฿25 | เฉาก๊วยสูตรดั้งเดิม ราดน้ำเชื่อม เย็นชื่นใจ |
| 2 | เฉาก๊วยถ้วย (นมสด) | เฉาก๊วยถ้วย | ฿30 | เฉาก๊วยราดนมสด หอมมัน กลมกล่อม |
| 3 | เฉาก๊วยถ้วย (ท็อปปิ้งมิกซ์) | เฉาก๊วยถ้วย | ฿35 | เฉาก๊วยพร้อมลูกบัว ถั่วแดง ข้าวเหนียว |
| 4 | น้ำเฉาก๊วย (แก้ว) | เครื่องดื่มเฉาก๊วย | ฿20 | น้ำเฉาก๊วยเย็น สดชื่น แก้ร้อนใน |
| 5 | น้ำเฉาก๊วยนมสด | เครื่องดื่มเฉาก๊วย | ฿30 | น้ำเฉาก๊วยผสมนมสด หวานมัน ดื่มง่าย |
| 6 | เฉาก๊วยกล่องใหญ่ | เฉาก๊วยกล่อง | ฿50 | เฉาก๊วยสดแพ็คกล่อง สำหรับทานที่บ้าน |
| 7 | ชุดเฉาก๊วยปาร์ตี้ | เฉาก๊วยกล่อง | ฿120 | เฉาก๊วยกล่องใหญ่ + น้ำเชื่อม + ท็อปปิ้ง 3 อย่าง |

---

## ดีไซน์ & ธีมสี (ตามแนว lafarmbakery.com)

### โทนสีที่ปรับสำหรับร้านเฉาก๊วย

| องค์ประกอบ | สี | Hex Code | แรงบันดาลใจ |
|---|---|---|---|
| **พื้นหลังหลัก** | ครีมอ่อน / เบจ | `#FDF8F0` | อบอุ่นเหมือน lafarmbakery |
| **สีหลัก (Primary)** | เขียวเข้มใบเตย | `#2D5016` | สะท้อนความเป็นสมุนไพร/ธรรมชาติ |
| **สีรอง (Secondary)** | น้ำตาลเข้มเฉาก๊วย | `#3E2723` | สีเฉาก๊วยจริง |
| **สี Accent** | ทอง / น้ำผึ้ง | `#D4A843` | ความพรีเมียม ตรงกับน้ำเชื่อม |
| **ตัวอักษร** | เทาเข้ม | `#333333` | อ่านง่าย |
| **พื้นหลังรอง** | เขียวอ่อนมาก | `#F0F5EC` | สร้างมิติ |
| **ปุ่ม CTA** | เขียวเข้ม + ทอง hover | `#2D5016` → `#D4A843` | ดึงดูดสายตา |

### Typography
- **หัวข้อ (Headings)**: `Noto Serif Thai` — สง่า ดูมีคุณค่า
- **ข้อความทั่วไป (Body)**: `Noto Sans Thai` — อ่านง่าย สะอาดตา
- **ตัวเลขราคา**: `Poppins` — ทันสมัย ชัดเจน

### Layout หน้าแรก (เทียบกับ lafarmbakery.com)

| ส่วน | La Farm Bakery | ร้านเฉาก๊วยออนไลน์ |
|---|---|---|
| **Hero Section** | ภาพขนมปังใหญ่ + สโลแกน + CTA | ภาพเฉาก๊วยสวยๆ ใหญ่เต็มจอ + "สั่งเลย" |
| **แคตตาล็อก** | Grid 3-4 คอลัมน์ การ์ดสินค้า | Grid 3 คอลัมน์ การ์ดสินค้ามี hover effect |
| **Brand Story** | เล่าเรื่องช่างทำขนมปัง | เล่าเรื่องสูตรเฉาก๊วยสมุนไพรไทย |
| **Social Proof** | รางวัล / สื่อ | รีวิวลูกค้า |
| **Footer** | ที่อยู่ร้าน + newsletter | ที่อยู่วิทยาลัย + ช่วงเวลาจัดส่ง + social |

---

## Proposed Changes — โครงสร้างไฟล์ทั้งหมด

```
Grass jelly/
├── index.php                      # หน้าแรก (Homepage)
├── products.php                   # แคตตาล็อกสินค้าทั้งหมด
├── product-detail.php             # รายละเอียดสินค้า
├── cart.php                       # ตะกร้าสินค้า
├── checkout.php                   # หน้าสั่งซื้อ
├── payment.php                    # หน้าชำระเงิน / แนบสลิป
├── order-tracking.php             # ติดตามสถานะคำสั่งซื้อ
├── login.php                      # เข้าสู่ระบบ
├── register.php                   # สมัครสมาชิก
├── profile.php                    # โปรไฟล์สมาชิก + ประวัติการสั่งซื้อ
├── about.php                      # เกี่ยวกับร้าน / เรื่องราวเฉาก๊วย
│
├── admin/
│   ├── index.php                  # Admin Dashboard
│   ├── login.php                  # Admin เข้าสู่ระบบ
│   ├── products.php               # จัดการสินค้า (CRUD)
│   ├── product-form.php           # ฟอร์มเพิ่ม/แก้ไขสินค้า
│   ├── categories.php             # จัดการหมวดหมู่
│   ├── orders.php                 # จัดการคำสั่งซื้อ
│   ├── order-detail.php           # รายละเอียดคำสั่งซื้อ
│   ├── payments.php               # ตรวจสอบสลิปชำระเงิน
│   └── members.php                # จัดการสมาชิก
│
├── includes/
│   ├── config.php                 # ค่า DB connection + ค่าคงที่
│   ├── db.php                     # Database helper functions
│   ├── auth.php                   # Authentication functions
│   ├── functions.php              # Utility functions ทั่วไป
│   ├── header.php                 # Header + Navigation (shared)
│   └── footer.php                 # Footer (shared)
│
├── assets/
│   ├── css/
│   │   ├── style.css              # Stylesheet หลัก
│   │   ├── admin.css              # Stylesheet สำหรับ Admin
│   │   └── responsive.css         # Media queries สำหรับ mobile
│   ├── js/
│   │   ├── main.js                # JavaScript หลัก (cart, animations)
│   │   └── admin.js               # JavaScript สำหรับ Admin
│   └── images/
│       ├── logo.png               # โลโก้ร้าน
│       ├── hero/                   # ภาพ Hero Section
│       ├── products/               # ภาพสินค้า
│       ├── icons/                  # ไอคอนต่างๆ
│       └── qr-payment.png         # QR Code ชำระเงิน
│
├── uploads/
│   └── slips/                     # สลิปโอนเงินที่ลูกค้าแนบ
│
├── database/
│   └── grass_jelly.sql            # SQL สร้างฐานข้อมูล + ข้อมูลตัวอย่าง
│
└── สรุปบทที่1_ร้านเฉาก๊วยออนไลน์.md  # เอกสารเดิม
```

---

## รายละเอียดแต่ละส่วน

---

### 1. Database (`database/`)

#### [NEW] `grass_jelly.sql`
สร้างฐานข้อมูล `grass_jelly_shop` พร้อมตารางทั้ง 6 ตาราง:

```sql
-- ตัวอย่างโครงสร้าง
CREATE DATABASE IF NOT EXISTS grass_jelly_shop 
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_thai_520_w2;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(15),
    address TEXT,
    role ENUM('customer', 'admin') DEFAULT 'customer',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE categories ( ... );
CREATE TABLE products ( ... );
CREATE TABLE orders ( ... );
CREATE TABLE order_items ( ... );
CREATE TABLE payments ( ... );

-- INSERT ข้อมูลตัวอย่าง: หมวดหมู่ 3 รายการ, สินค้า 7 รายการ, admin 1 คน
```

---

### 2. Backend Core (`includes/`)

#### [NEW] `config.php`
```php
<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'grass_jelly_shop');
define('DB_USER', 'root');
define('DB_PASS', '');
define('SITE_NAME', 'ร้านเฉาก๊วยออนไลน์');
define('SITE_URL', 'http://localhost/Grass%20jelly');
define('UPLOAD_DIR', __DIR__ . '/../uploads/slips/');
define('SHIPPING_FEE', 10); // ค่าจัดส่ง 10 บาท
define('FREE_SHIPPING_MIN', 100); // ฟรีค่าส่งเมื่อซื้อ 100+
?>
```

#### [NEW] `db.php`
- `getConnection()` — PDO connection พร้อม error handling
- `query()`, `fetchAll()`, `fetchOne()` — Helper functions

#### [NEW] `auth.php`
- `register()` — สมัครสมาชิก (hash password ด้วย `password_hash()`)
- `login()` — เข้าสู่ระบบ (ตรวจด้วย `password_verify()`)
- `isLoggedIn()` — ตรวจสอบ session
- `isAdmin()` — ตรวจสอบสิทธิ์ admin
- `logout()` — ล้าง session

#### [NEW] `functions.php`
- `formatPrice()` — แสดงราคาแบบ ฿XX.XX
- `generateOrderNumber()` — สร้างเลขที่ออร์เดอร์
- `getStatusBadge()` — แปลงสถานะเป็น HTML badge สี
- `uploadSlip()` — อัปโหลดไฟล์สลิปพร้อม validate
- `sanitize()` — ป้องกัน XSS

#### [NEW] `header.php`
Sticky navigation bar ตามแบบ La Farm Bakery:
```html
<header class="sticky-nav">
    <div class="nav-container">
        <a href="/" class="logo">🍵 ร้านเฉาก๊วยออนไลน์</a>
        <nav class="nav-links">
            <a href="/">หน้าแรก</a>
            <a href="/products.php">สินค้า</a>
            <a href="/about.php">เกี่ยวกับเรา</a>
        </nav>
        <div class="nav-actions">
            <a href="/cart.php">🛒 <span class="cart-count">0</span></a>
            <a href="/profile.php">👤</a>
        </div>
        <button class="hamburger">☰</button>  <!-- Mobile -->
    </div>
</header>
```

#### [NEW] `footer.php`
Footer ครบถ้วนตามแบบ La Farm:
- ข้อมูลติดต่อร้าน + ที่อยู่วิทยาลัย
- ช่วงเวลาจัดส่ง
- ลิงก์โซเชียลมีเดีย (Facebook, IG, Line)
- สิทธิ์สงวน

---

### 3. หน้าลูกค้า (Frontend Pages)

#### [NEW] `index.php` — หน้าแรก
Layout ตามแนว lafarmbakery.com:

| Section | รายละเอียด |
|---|---|
| **Hero** | ภาพเฉาก๊วยเต็มจอ + headline "เฉาก๊วยสมุนไพร สดใหม่ทุกวัน" + ปุ่ม "สั่งเลย" |
| **สินค้าแนะนำ** | Grid 3 คอลัมน์ แสดง 6 สินค้าเด่น (card + hover effect) |
| **เรื่องราวของเรา** | เล่าเรื่องสูตรเฉาก๊วยดั้งเดิม + สรรพคุณ (พร้อมภาพประกอบ) |
| **วิธีสั่งซื้อ** | 4 ขั้นตอน: เลือกสินค้า → ใส่ตะกร้า → ชำระเงิน → รอรับสินค้า |
| **ข้อมูลจัดส่ง** | พื้นที่จัดส่ง + ค่าจัดส่ง + ฟรีค่าส่งเมื่อซื้อ ≥ 100 บาท |

#### [NEW] `products.php` — แคตตาล็อกสินค้า
- กรองตามหมวดหมู่ (ทั้งหมด / เฉาก๊วยถ้วย / เครื่องดื่ม / กล่อง)
- Grid การ์ดสินค้า 3 คอลัมน์ (desktop) / 2 คอลัมน์ (tablet) / 1 คอลัมน์ (mobile)
- แต่ละการ์ด: ภาพ + ชื่อ + ราคา + ปุ่ม "ดูรายละเอียด" + ปุ่ม "เพิ่มลงตะกร้า"
- Hover effect: scale up เล็กน้อย + เงา

#### [NEW] `product-detail.php` — รายละเอียดสินค้า
- ภาพสินค้าขนาดใหญ่ (ซ้าย)
- ชื่อ + คำอธิบาย + ราคา + เลือกจำนวน + ปุ่ม "เพิ่มลงตะกร้า" (ขวา)
- สินค้าที่เกี่ยวข้อง (ด้านล่าง)

#### [NEW] `cart.php` — ตะกร้าสินค้า
- ตารางสินค้าในตะกร้า: ภาพ + ชื่อ + ราคา + จำนวน (แก้ไขได้) + ลบ
- สรุปราคา: ยอดรวม + ค่าจัดส่ง + ส่วนลด (ถ้ามี) + ยอดสุทธิ
- ปุ่ม "สั่งซื้อ" (ต้อง login ก่อน)
- ใช้ **PHP Session** เก็บตะกร้า (ไม่ต้อง JavaScript framework)

#### [NEW] `checkout.php` — หน้าสั่งซื้อ
- กรอกที่อยู่จัดส่ง + เบอร์โทร + หมายเหตุ
- เลือกช่วงเวลาจัดส่ง
- สรุปรายการ + ยอดชำระ
- ปุ่ม "ยืนยันคำสั่งซื้อ" → redirect ไป payment.php

#### [NEW] `payment.php` — ชำระเงิน
- แสดงเลขที่คำสั่งซื้อ + ยอดเงินที่ต้องชำระ
- แสดง QR Code PromptPay / เลขบัญชีธนาคาร
- ฟอร์มอัปโหลดสลิปโอนเงิน (รองรับ jpg, png, ขนาดไม่เกิน 5MB)
- แสดงสถานะ: "รอตรวจสอบสลิป"

#### [NEW] `order-tracking.php` — ติดตามสถานะ
- แสดง timeline สถานะ: รอชำระ → ตรวจสลิป → กำลังจัดเตรียม → กำลังจัดส่ง → เสร็จสิ้น
- รายละเอียดสินค้าในออร์เดอร์

#### [NEW] `login.php` & `register.php` — ระบบสมาชิก
- **สมัคร**: ชื่อผู้ใช้ + อีเมล + รหัสผ่าน + ชื่อ-นามสกุล + เบอร์โทร + ที่อยู่
- **เข้าสู่ระบบ**: username/email + password
- Validation ทั้ง client-side (HTML5) และ server-side (PHP)
- Password hashing ด้วย `password_hash()` (bcrypt)

#### [NEW] `profile.php` — โปรไฟล์สมาชิก
- ข้อมูลส่วนตัว (แก้ไขได้)
- ประวัติคำสั่งซื้อทั้งหมด + สถานะแต่ละรายการ

#### [NEW] `about.php` — เกี่ยวกับร้าน
- เรื่องราวเฉาก๊วย + สรรพคุณสมุนไพร
- ขั้นตอนการทำเฉาก๊วย
- ข้อมูลทีมงาน / วิทยาลัย

---

### 4. หน้า Admin (`admin/`)

#### [NEW] `admin/index.php` — Dashboard
- สรุปยอด: คำสั่งซื้อวันนี้ / รายได้วันนี้ / สมาชิกทั้งหมด / สินค้าทั้งหมด
- คำสั่งซื้อล่าสุด 5 รายการ
- กราฟยอดขายง่ายๆ (ใช้ CSS bar chart ไม่ต้องพึ่ง library)

#### [NEW] `admin/products.php` + `admin/product-form.php` — จัดการสินค้า
- ตารางสินค้าทั้งหมด + ค้นหา + กรองหมวดหมู่
- เพิ่ม / แก้ไข / ลบสินค้า
- อัปโหลดภาพสินค้า
- เปิด/ปิดการแสดงสินค้า (is_active)

#### [NEW] `admin/orders.php` + `admin/order-detail.php` — จัดการคำสั่งซื้อ
- ตารางคำสั่งซื้อ + กรองตามสถานะ
- ดูรายละเอียด + อัปเดตสถานะ (dropdown)
- ดูข้อมูลลูกค้า + ที่อยู่จัดส่ง

#### [NEW] `admin/payments.php` — ตรวจสอบสลิป
- แสดงสลิปที่รอตรวจ
- ดูภาพสลิป (popup/lightbox)
- ปุ่ม "อนุมัติ" / "ปฏิเสธ"

#### [NEW] `admin/categories.php` — จัดการหมวดหมู่
- เพิ่ม / แก้ไข / ลบหมวดหมู่

#### [NEW] `admin/members.php` — จัดการสมาชิก
- ดูรายชื่อสมาชิก + ข้อมูล + ประวัติสั่งซื้อ

---

### 5. Styling (`assets/css/`)

#### [NEW] `style.css`
CSS ที่เขียนเองล้วน (ไม่ใช้ Bootstrap/Tailwind — เหมาะกับโครงงานที่ต้องแสดงว่าเขียนเอง):

```css
/* ตัวอย่างบางส่วน */
:root {
    --color-primary: #2D5016;
    --color-secondary: #3E2723;
    --color-accent: #D4A843;
    --color-bg: #FDF8F0;
    --color-bg-alt: #F0F5EC;
    --color-text: #333333;
    --font-heading: 'Noto Serif Thai', serif;
    --font-body: 'Noto Sans Thai', sans-serif;
    --font-price: 'Poppins', sans-serif;
}

/* Sticky Navigation */
.sticky-nav { position: sticky; top: 0; z-index: 100; ... }

/* Hero Section — full-width image */
.hero { height: 70vh; background-size: cover; ... }

/* Product Card Grid */
.product-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 2rem; }
.product-card { transition: transform 0.3s, box-shadow 0.3s; }
.product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }

/* Scroll animations (fade-in) */
.fade-in { opacity: 0; transform: translateY(20px); transition: all 0.6s; }
.fade-in.visible { opacity: 1; transform: translateY(0); }
```

#### [NEW] `responsive.css`
```css
/* Tablet */
@media (max-width: 768px) {
    .product-grid { grid-template-columns: repeat(2, 1fr); }
    .nav-links { display: none; }
    .hamburger { display: block; }
}

/* Mobile */
@media (max-width: 480px) {
    .product-grid { grid-template-columns: 1fr; }
    .hero { height: 50vh; }
}
```

#### [NEW] `admin.css`
Admin panel styling แยกต่างหาก — โทนสีกลาง sidebar layout

---

### 6. JavaScript (`assets/js/`)

#### [NEW] `main.js`
Vanilla JavaScript เท่านั้น (ไม่ใช้ jQuery/React):
- **Sticky nav**: เปลี่ยนสีเมื่อ scroll
- **Mobile menu**: toggle hamburger menu
- **Scroll animations**: Intersection Observer สำหรับ fade-in
- **Cart functions**: เพิ่ม/ลบ/อัปเดตจำนวนสินค้าในตะกร้า (AJAX ไม่จำเป็น — ใช้ form submit ปกติ)
- **Image preview**: แสดงตัวอย่างสลิปก่อนอัปโหลด

---

## ลำดับการพัฒนา (Development Order)

```mermaid
flowchart TD
    P1["Phase 1: Foundation<br/>ฐานข้อมูล + Config + Auth"]
    P2["Phase 2: Frontend Core<br/>หน้าแรก + แคตตาล็อก + รายละเอียดสินค้า"]
    P3["Phase 3: Shopping Flow<br/>ตะกร้า + สั่งซื้อ + ชำระเงิน"]
    P4["Phase 4: User System<br/>สมัคร + ล็อกอิน + โปรไฟล์ + ติดตามสถานะ"]
    P5["Phase 5: Admin Panel<br/>Dashboard + จัดการสินค้า/ออร์เดอร์/สลิป"]
    P6["Phase 6: Polish<br/>Responsive + Animation + ทดสอบ"]

    P1 --> P2 --> P3 --> P4 --> P5 --> P6
```

| Phase | สิ่งที่ทำ | ไฟล์หลัก |
|---|---|---|
| **1** | สร้าง DB, config, includes | `database/grass_jelly.sql`, `includes/*` |
| **2** | หน้าแรก + สินค้า + ดีไซน์ CSS หลัก | `index.php`, `products.php`, `product-detail.php`, `about.php`, `style.css` |
| **3** | ตะกร้า + checkout + payment | `cart.php`, `checkout.php`, `payment.php` |
| **4** | ระบบสมาชิก + ติดตามสถานะ | `login.php`, `register.php`, `profile.php`, `order-tracking.php` |
| **5** | Admin ทั้งหมด | `admin/*` |
| **6** | Mobile responsive + animation + debug | `responsive.css`, `main.js` |

---

## Verification Plan

### Automated Tests
```bash
# 1. ตรวจสอบ SQL syntax — import ฐานข้อมูล
mysql -u root < database/grass_jelly.sql

# 2. ตรวจสอบ PHP syntax ทุกไฟล์
php -l index.php
php -l includes/config.php
# ... (ทุกไฟล์ .php)
```

### Manual Verification

| # | ทดสอบ | ผลที่คาดหวัง |
|---|---|---|
| 1 | เปิด `http://localhost/Grass%20jelly/` | หน้าแรกแสดงครบ: Hero + สินค้า + เรื่องราว |
| 2 | คลิกดูสินค้า / กรองหมวดหมู่ | แสดงสินค้าตามหมวดหมู่ถูกต้อง |
| 3 | สมัครสมาชิก + เข้าสู่ระบบ | สมัครได้ + login ได้ + session ถูกต้อง |
| 4 | เพิ่มสินค้าในตะกร้า + แก้ไขจำนวน + ลบ | ตะกร้าทำงานถูกต้อง ราคารวมถูก |
| 5 | สั่งซื้อ + แนบสลิป | สร้าง order สำเร็จ + อัปโหลดสลิปได้ |
| 6 | ติดตามสถานะคำสั่งซื้อ | แสดง timeline สถานะถูกต้อง |
| 7 | Admin: จัดการสินค้า (เพิ่ม/แก้/ลบ) | CRUD สินค้าทำงานครบ |
| 8 | Admin: อัปเดตสถานะออร์เดอร์ | สถานะเปลี่ยนถูกต้อง ลูกค้าเห็นอัปเดต |
| 9 | Admin: ตรวจสลิป (อนุมัติ/ปฏิเสธ) | สถานะ payment เปลี่ยนถูกต้อง |
| 10 | เปิดบน mobile (Chrome DevTools) | Responsive ครบ ไม่มี overflow |
| 11 | ทดสอบ SQL Injection | ใช้ Prepared Statement ป้องกันได้ |
| 12 | ทดสอบ XSS | Input ถูก sanitize ไม่มี script injection |
