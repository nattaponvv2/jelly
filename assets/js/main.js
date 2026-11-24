/**
 * Main JavaScript
 * ร้านเฉาก๊วยออนไลน์
 */

document.addEventListener('DOMContentLoaded', function () {
    // =============================================
    // Sticky Nav — เปลี่ยนสีเมื่อ scroll
    // =============================================
    const nav = document.getElementById('mainNav');
    if (nav) {
        window.addEventListener('scroll', function () {
            if (window.scrollY > 50) {
                nav.classList.add('scrolled');
            } else {
                nav.classList.remove('scrolled');
            }
        });
    }

    // =============================================
    // Mobile Menu — Hamburger Toggle
    // =============================================
    const hamburgerBtn = document.getElementById('hamburgerBtn');
    const mobileMenu = document.getElementById('mobileMenu');
    const mobileOverlay = document.getElementById('mobileOverlay');
    const mobileCloseBtn = document.getElementById('mobileCloseBtn');

    function openMobileMenu() {
        mobileMenu.classList.add('active');
        mobileOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeMobileMenu() {
        mobileMenu.classList.remove('active');
        mobileOverlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    if (hamburgerBtn) hamburgerBtn.addEventListener('click', openMobileMenu);
    if (mobileCloseBtn) mobileCloseBtn.addEventListener('click', closeMobileMenu);
    if (mobileOverlay) mobileOverlay.addEventListener('click', closeMobileMenu);

    // =============================================
    // User Dropdown Menu
    // =============================================
    const userMenuBtn = document.getElementById('userMenuBtn');
    const userDropdown = document.getElementById('userDropdown');

    if (userMenuBtn && userDropdown) {
        userMenuBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            userDropdown.classList.toggle('show');
        });

        document.addEventListener('click', function () {
            userDropdown.classList.remove('show');
        });
    }

    // =============================================
    // Scroll Animations — Intersection Observer
    // =============================================
    const fadeElements = document.querySelectorAll('.fade-in');

    if (fadeElements.length > 0 && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        });

        fadeElements.forEach(function (el) {
            observer.observe(el);
        });
    }

    // =============================================
    // Quantity Selector (+/- buttons)
    // =============================================
    document.querySelectorAll('.qty-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = this.parentElement.querySelector('.qty-input');
            var currentVal = parseInt(input.value) || 1;
            var min = parseInt(input.getAttribute('min')) || 1;
            var max = parseInt(input.getAttribute('max')) || 999;

            if (this.dataset.action === 'increase') {
                if (currentVal < max) input.value = currentVal + 1;
            } else if (this.dataset.action === 'decrease') {
                if (currentVal > min) input.value = currentVal - 1;
            }
        });
    });

    // =============================================
    // File Upload Preview (สลิปโอนเงิน)
    // =============================================
    var fileUpload = document.querySelector('.file-upload');
    var fileInput = document.getElementById('slipFile');
    var filePreview = document.getElementById('filePreview');

    if (fileUpload && fileInput) {
        fileUpload.addEventListener('click', function () {
            fileInput.click();
        });

        // Drag and drop
        fileUpload.addEventListener('dragover', function (e) {
            e.preventDefault();
            this.classList.add('dragover');
        });

        fileUpload.addEventListener('dragleave', function () {
            this.classList.remove('dragover');
        });

        fileUpload.addEventListener('drop', function (e) {
            e.preventDefault();
            this.classList.remove('dragover');
            if (e.dataTransfer.files.length > 0) {
                fileInput.files = e.dataTransfer.files;
                previewFile(e.dataTransfer.files[0]);
            }
        });

        fileInput.addEventListener('change', function () {
            if (this.files.length > 0) {
                previewFile(this.files[0]);
            }
        });
    }

    function previewFile(file) {
        if (!filePreview) return;
        if (!file.type.startsWith('image/')) {
            filePreview.innerHTML = '<p>ไฟล์ที่เลือก: ' + file.name + '</p>';
            return;
        }
        var reader = new FileReader();
        reader.onload = function (e) {
            filePreview.innerHTML = '<img src="' + e.target.result + '" alt="ตัวอย่างสลิป" style="max-width:100%;border-radius:8px;">';
        };
        reader.readAsDataURL(file);
    }

    // =============================================
    // Auto-dismiss alerts after 5 seconds
    // =============================================
    var alerts = document.querySelectorAll('.alert');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.5s, transform 0.5s';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(function () { alert.remove(); }, 500);
        }, 5000);
    });

    // =============================================
    // Hero Video Controls (Play/Pause, Mute/Unmute)
    // =============================================
    var heroVideo = document.getElementById('heroVideo');
    var heroPlayPauseBtn = document.getElementById('heroPlayPauseBtn');
    var heroMuteBtn = document.getElementById('heroMuteBtn');

    if (heroVideo && heroPlayPauseBtn) {
        heroPlayPauseBtn.addEventListener('click', function () {
            var pauseIcon = this.querySelector('.icon-pause');
            var playIcon = this.querySelector('.icon-play');
            if (heroVideo.paused) {
                heroVideo.play();
                if (pauseIcon) pauseIcon.style.display = 'inline';
                if (playIcon) playIcon.style.display = 'none';
                this.setAttribute('aria-label', 'หยุดวิดีโอ');
            } else {
                heroVideo.pause();
                if (pauseIcon) pauseIcon.style.display = 'none';
                if (playIcon) playIcon.style.display = 'inline';
                this.setAttribute('aria-label', 'เล่นวิดีโอ');
            }
        });
    }

    if (heroVideo && heroMuteBtn) {
        heroMuteBtn.addEventListener('click', function () {
            var mutedIcon = this.querySelector('.icon-muted');
            var unmutedIcon = this.querySelector('.icon-unmuted');
            if (heroVideo.muted) {
                heroVideo.muted = false;
                if (mutedIcon) mutedIcon.style.display = 'none';
                if (unmutedIcon) unmutedIcon.style.display = 'inline';
                this.setAttribute('aria-label', 'ปิดเสียง');
            } else {
                heroVideo.muted = true;
                if (mutedIcon) mutedIcon.style.display = 'inline';
                if (unmutedIcon) unmutedIcon.style.display = 'none';
                this.setAttribute('aria-label', 'เปิดเสียง');
            }
        });
    }

    // =============================================
    // Form validation visual feedback
    // =============================================
    document.querySelectorAll('.form-control').forEach(function (input) {
        input.addEventListener('invalid', function () {
            this.style.borderColor = '#F44336';
        });
        input.addEventListener('input', function () {
            this.style.borderColor = '';
        });
    });

});
