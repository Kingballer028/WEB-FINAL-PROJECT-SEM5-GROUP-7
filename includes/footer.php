<?php
$basePath = (isset($inAdmin) && $inAdmin) ? '../' : '';
?>
<footer class="site-footer">
    <div class="footer-container">
        <div class="footer-col brand-col">
            <div class="footer-brand">
                <span class="footer-badge">Django Girls</span>
                <h3>Sierra Leone</h3>
            </div>
            <p class="footer-tagline">
                Empowering women in Sierra Leone to learn programming, build dynamic web applications, and access life-changing tech careers.
            </p>
            <div class="footer-credentials">
                <strong>Limkokwing University of Creative Technology</strong>
                <p>Faculty of Information & Communication Technology</p>
                <p>DCOMP207 Web Programming Final Project (Semester 05, 2026)</p>
            </div>
        </div>

        <div class="footer-col">
            <h4>Quick Navigation</h4>
            <ul>
                <li><a href="<?= $basePath ?>index.php">Home</a></li>
                <li><a href="<?= $basePath ?>events.php">Workshops & Events</a></li>
                <li><a href="<?= $basePath ?>resources.php">Learning Library</a></li>
                <li><a href="<?= $basePath ?>community.php">Discussion Forum</a></li>
                <li><a href="<?= $basePath ?>mentorship.php">Mentorship Program</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Member Access</h4>
            <ul>
                <?php if (is_logged_in()): ?>
                    <li><a href="<?= $basePath ?>dashboard.php">Member Dashboard</a></li>
                    <li><a href="<?= $basePath ?>profile.php">My Profile & Settings</a></li>
                    <li><a href="<?= $basePath ?>logout.php">Log Out Securely</a></li>
                <?php else: ?>
                    <li><a href="<?= $basePath ?>login.php">Member Sign In</a></li>
                    <li><a href="<?= $basePath ?>register.php">Create Free Account</a></li>
                <?php endif; ?>
            </ul>
        </div>

        <div class="footer-col student-col">
            <h4>Developer Credentials</h4>
            <div class="student-card">
                <p class="student-name"><strong>Group:</strong> 7</p>
                <p><strong>Programme:</strong> BIT2101 (Semester 05)</p>
                <p><strong>Examiner:</strong> Oluwatosin Babarinde Ayorinde</p>
                <p><strong>Verified By:</strong> Sheik Umar Kanu</p>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <p>&copy; <?= date('Y') ?> Django Girls Sierra Leone | Developed by <strong>Group 7</strong>. All Rights Reserved.</p>
    </div>
</footer>

<!-- BACK TO TOP FLOATING BUTTON -->
<button id="backToTop" class="back-to-top" type="button" aria-label="Scroll to top" title="Back to Top">&#8593;</button>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. RESPONSIVE NAVIGATION MENU TOGGLE
    const navToggle = document.getElementById('navToggle');
    const navMenu = document.getElementById('navMenu');
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            navMenu.classList.toggle('active');
            navToggle.classList.toggle('open');
        });

        // Close when clicking outside
        document.addEventListener('click', function(e) {
            if (navMenu.classList.contains('active') && !navMenu.contains(e.target) && !navToggle.contains(e.target)) {
                navMenu.classList.remove('active');
                navToggle.classList.remove('open');
            }
        });

        // Close on Escape key
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && navMenu.classList.contains('active')) {
                navMenu.classList.remove('active');
                navToggle.classList.remove('open');
            }
        });
    }

    // 2. DARK MODE / LIGHT MODE ICON SYNC (Toggle handled globally by toggleDarkMode)
    function syncThemeIcons() {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark' || (document.body && document.body.classList.contains('dark-mode'));
        document.querySelectorAll('#themeIcon, .theme-icon').forEach(icon => {
            icon.innerHTML = isDark ? '&#9728;' : '&#9790;'; // Sun (☀️) in dark mode, Moon (🌙) in light mode
        });
    }
    syncThemeIcons();

    // 3. BACK TO TOP BUTTON
    const backToTopBtn = document.getElementById('backToTop');
    if (backToTopBtn) {
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 280) {
                backToTopBtn.classList.add('show');
            } else {
                backToTopBtn.classList.remove('show');
            }
        });

        backToTopBtn.addEventListener('click', function() {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // 4. SHOW / HIDE PASSWORD TOGGLE BUTTONS
    document.querySelectorAll('.toggle-password').forEach(button => {
        button.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const targetInput = document.getElementById(targetId);
            if (targetInput) {
                if (targetInput.type === 'password') {
                    targetInput.type = 'text';
                    this.innerHTML = '<span class="eye-icon">&#128584;</span>'; // Closed eye/monkey
                    this.setAttribute('title', 'Hide password');
                } else {
                    targetInput.type = 'password';
                    this.innerHTML = '<span class="eye-icon">&#128065;</span>'; // Open eye
                    this.setAttribute('title', 'Show password');
                }
            }
        });
    });

    // 5. SMOOTH SUBMIT BUTTON LOADING SPINNER
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]:not([disabled])');
            if (submitBtn && !submitBtn.classList.contains('no-spin')) {
                // Don't disable immediately to allow form values to send
                setTimeout(() => {
                    submitBtn.classList.add('btn-loading');
                }, 10);
            }
        });
    });

    // 6. AUTO-DISMISS FLASH ALERTS AFTER 5 SECONDS
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-8px)';
            setTimeout(() => alert.remove(), 600);
        }, 5000);
    });

    // 7. SMOOTH PROGRESS BARS FILL
    const progressBars = document.querySelectorAll('.progress-bar-fill');
    progressBars.forEach(bar => {
        const targetWidth = bar.style.width || bar.getAttribute('data-width') || '0%';
        bar.style.width = '0%';
        setTimeout(() => {
            bar.style.transition = 'width 0.8s ease-out';
            bar.style.width = targetWidth;
        }, 150);
    });
});
</script>

</body>
</html>
