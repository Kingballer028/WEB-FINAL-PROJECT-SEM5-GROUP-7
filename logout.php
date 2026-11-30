<?php
/**
 * DJANGO GIRLS SIERRA LEONE - COMMUNITY MANAGEMENT PLATFORM
 * Secure Logout Handler
 */
require_once 'config.php';

// Unset all session variables
$_SESSION = [];

// Clear the session cookie from client browser
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy session entirely
session_destroy();

// Start fresh session for safe clean state
session_start();

$pageTitle = 'Logged Out Successfully';
require_once 'includes/header.php';
?>

<main class="form-page" style="min-height: 60vh; display: flex; align-items: center; justify-content: center;">
    <div class="form-card" style="text-align: center; max-width: 480px; width: 100%; padding: 40px 30px; animation: fadeInUp 0.4s ease-out;">
        
        <!-- Animated Success Checkmark -->
        <div style="width: 72px; height: 72px; border-radius: 50%; background: #ecfdf5; border: 2px solid #a7f3d0; color: #10b981; font-size: 36px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px auto; animation: pulseSuccess 1.5s infinite alternate;">
            &#10003;
        </div>

        <h1 style="font-size: 22px; color: var(--ink); margin-bottom: 10px;">
            You have successfully logged out.
        </h1>
        
        <p style="color: var(--muted); font-size: 14px; line-height: 1.6; margin-bottom: 25px;">
            Your active session has been securely closed and all browser credentials cleared. Thank you for participating in Django Girls Sierra Leone!
        </p>

        <div style="display: flex; flex-direction: column; gap: 10px; margin-bottom: 20px;">
            <a href="login.php" class="button button-large button-full">
                Return to Login Screen &rarr;
            </a>
            <a href="index.php" class="button button-outline button-full">
                Go to Homepage
            </a>
        </div>

        <p style="font-size: 12px; color: var(--muted);">
            Auto-redirecting in <strong id="logoutTimer" style="color: var(--purple);">5</strong> seconds...
        </p>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let secondsLeft = 5;
    const timerEl = document.getElementById('logoutTimer');
    const interval = setInterval(function() {
        secondsLeft--;
        if (timerEl) timerEl.textContent = secondsLeft;
        if (secondsLeft <= 0) {
            clearInterval(interval);
            window.location.href = 'login.php';
        }
    }, 1000);
});
</script>

<?php require_once 'includes/footer.php'; ?>
