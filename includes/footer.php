</main>

<!-- Footer -->
<footer class="site-footer">
    <div class="footer-container">
        <div class="footer-grid">
            <!-- ข้อมูลร้าน -->
            <div class="footer-col">
                <h3 class="footer-title">
                    <span class="logo-icon">🍵</span> <?php echo SITE_NAME; ?>
                </h3>
                <p class="footer-desc"><?php echo SITE_TAGLINE; ?></p>
                <p class="footer-desc">เฉาก๊วยสมุนไพรพื้นบ้าน ทำสดใหม่ทุกวัน สรรพคุณแก้ร้อนใน ดับกระหาย เหมาะกับอากาศเมืองไทย</p>
            </div>

            <!-- ลิงก์ด่วน -->
            <div class="footer-col">
                <h3 class="footer-title">ลิงก์ด่วน</h3>
                <ul class="footer-links">
                    <li><a href="<?php echo SITE_URL; ?>/">หน้าแรก</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/products.php">สินค้าทั้งหมด</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/about.php">เกี่ยวกับเรา</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/cart.php">ตะกร้าสินค้า</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/order-tracking.php">ติดตามคำสั่งซื้อ</a></li>
                </ul>
            </div>

            <!-- ข้อมูลจัดส่ง -->
            <div class="footer-col">
                <h3 class="footer-title">การจัดส่ง</h3>
                <ul class="footer-info">
                    <li>📍 <?php echo CONTACT_ADDRESS; ?></li>
                    <li>🕐 <?php echo DELIVERY_HOURS; ?></li>
                    <li>📅 <?php echo DELIVERY_DAYS; ?></li>
                    <li>🚚 ค่าจัดส่ง <?php echo formatPrice(SHIPPING_FEE); ?></li>
                    <li>✨ ฟรีค่าส่งเมื่อซื้อ <?php echo formatPrice(FREE_SHIPPING_MIN); ?> ขึ้นไป</li>
                </ul>
            </div>

            <!-- ติดต่อเราและรับข่าวสาร -->
            <div class="footer-col">
                <h3 class="footer-title">ติดต่อเรา</h3>
                <ul class="footer-info">
                    <li>📞 <?php echo CONTACT_PHONE; ?></li>
                    <li>📧 <?php echo CONTACT_EMAIL; ?></li>
                    <li>💬 Line: <?php echo CONTACT_LINE; ?></li>
                </ul>

                <form class="footer-newsletter" onsubmit="event.preventDefault(); alert('ขอบคุณที่สมัครรับข่าวสารจากร้านเฉาก๊วยออนไลน์!'); this.reset();">
                    <p class="footer-desc" style="margin-top: 12px; margin-bottom: 8px;">รับโปรโมชั่นและเมนูใหม่ก่อนใคร</p>
                    <div class="footer-input-group">
                        <input type="email" class="footer-email-input" placeholder="กรอกอีเมลของคุณ..." required aria-label="กรอกอีเมลของคุณ">
                        <button type="submit" class="footer-newsletter-btn">ติดตาม</button>
                    </div>
                </form>

                <div class="footer-social">
                    <a href="#" title="Facebook" class="social-link">📘</a>
                    <a href="#" title="Instagram" class="social-link">📸</a>
                    <a href="#" title="Line" class="social-link">💬</a>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y') + 543; ?> <?php echo SITE_NAME; ?> | วิทยาลัยอาชีวศึกษานครปฐม | สงวนลิขสิทธิ์ทุกประการ</p>
        </div>
    </div>
</footer>

<script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
<script src="<?php echo SITE_URL; ?>/assets/js/rubber-segment.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/rubber-segment.js'); ?>"></script>
<?php if ($hasMasonryProducts ?? false): ?>
    <script src="<?php echo SITE_URL; ?>/assets/js/masonry-products.js?v=<?php echo filemtime(__DIR__ . '/../assets/js/masonry-products.js'); ?>"></script>
<?php endif; ?>
</body>
</html>
