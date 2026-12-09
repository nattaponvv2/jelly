</main>

<!-- Footer -->
<footer class="site-footer">
    <div class="rule short" aria-hidden="true"></div>
    <div class="footer-container">
        <div class="footer-grid">
            <!-- ข้อมูลร้าน -->
            <div class="footer-col">
                <p class="footer-name"><?php echo SITE_NAME; ?></p>
                <p class="footer-desc"><?php echo SITE_TAGLINE; ?></p>
                <p class="footer-desc">เฉาก๊วยสมุนไพรพื้นบ้าน ทำสดใหม่ทุกวัน สรรพคุณแก้ร้อนใน ดับกระหาย เหมาะกับอากาศเมืองไทย</p>
            </div>

            <!-- ลิงก์ด่วน -->
            <div class="footer-col">
                <p class="section-label">ลิงก์ด่วน</p>
                <ul class="footer-links">
                    <li><a href="<?php echo SITE_URL; ?>/">หน้าแรก</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/products.php">เมนูทั้งหมด</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/about.php">เกี่ยวกับเรา</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/cart.php">ตะกร้าสินค้า</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/order-tracking.php">ติดตามคำสั่งซื้อ</a></li>
                    <li><a href="<?php echo SITE_URL; ?>/survey.php">ประเมินความพึงพอใจ</a></li>
                </ul>
            </div>

            <!-- ข้อมูลจัดส่ง -->
            <div class="footer-col">
                <p class="section-label">การจัดส่ง</p>
                <ul class="footer-info">
                    <li><?php echo CONTACT_ADDRESS; ?></li>
                    <li><?php echo DELIVERY_DAYS; ?> · <?php echo DELIVERY_HOURS; ?></li>
                    <li>ค่าจัดส่ง <?php echo formatPrice(SHIPPING_FEE); ?></li>
                    <li>ส่งฟรีเมื่อซื้อครบ <?php echo formatPrice(FREE_SHIPPING_MIN); ?></li>
                </ul>
            </div>

            <!-- ติดต่อเราและรับข่าวสาร -->
            <div class="footer-col">
                <p class="section-label">ติดต่อเรา</p>
                <ul class="footer-info">
                    <li>โทร <?php echo CONTACT_PHONE; ?></li>
                    <li><a class="bio-link" href="mailto:<?php echo CONTACT_EMAIL; ?>"><?php echo CONTACT_EMAIL; ?></a></li>
                    <li>LINE <?php echo CONTACT_LINE; ?></li>
                </ul>

                <form class="footer-newsletter" onsubmit="event.preventDefault(); alert('ขอบคุณที่สมัครรับข่าวสารจากร้านเฉาก๊วยออนไลน์!'); this.reset();">
                    <label class="footer-desc" for="footerEmail">รับโปรโมชั่นและเมนูใหม่ก่อนใคร</label>
                    <div class="footer-input-group">
                        <input type="email" id="footerEmail" class="footer-email-input" placeholder="อีเมลของคุณ" required>
                        <button type="submit" class="footer-newsletter-btn">ติดตาม</button>
                    </div>
                </form>

                <div class="footer-social">
                    <a href="#" class="icon-btn" aria-label="Facebook" title="Facebook"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.4 21v-7.6h2.6l.4-3h-3V8.5c0-.9.3-1.5 1.5-1.5h1.6V4.3c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.2H7.7v3h2.6V21h3.1Z"/></svg></a>
                    <a href="#" class="icon-btn" aria-label="Instagram" title="Instagram"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="2.6" y="2.6" width="18.8" height="18.8" rx="5.4"/><circle cx="12" cy="12" r="4.4"/><circle cx="17.6" cy="6.4" r="1.15" fill="currentColor" stroke="none"/></svg></a>
                    <a href="#" class="icon-btn" aria-label="LINE" title="LINE"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" aria-hidden="true"><path d="M12 3.6c-5 0-9 3.2-9 7.2 0 3.6 3.2 6.6 7.5 7.1.6.1.7.4.6 1l-.2 1.4c0 .4.3.6.7.4 3.5-1.9 9.4-5.4 9.4-9.9 0-4-4-7.2-9-7.2Z"/></svg></a>
                </div>
            </div>
        </div>

        <p class="foot">&copy; <?php echo date('Y') + 543; ?> <?php echo SITE_NAME; ?> · วิทยาลัยอาชีวศึกษานครปฐม · สงวนลิขสิทธิ์</p>
    </div>
</footer>

<script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
</body>
</html>
