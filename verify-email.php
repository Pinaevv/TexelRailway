<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/csrf.php';

$flash_messages = function_exists('flash_get_all') ? flash_get_all() : [];
$email = (string)($_SESSION['pending_email'] ?? '');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Подтверждение почты</title>
    <link rel="stylesheet" href="styles.css?v=<?php echo filemtime(__DIR__ . '/styles.css'); ?>">
    <script src="notices.js?v=<?php echo filemtime(__DIR__ . '/notices.js'); ?>" defer></script>
</head>
<body>
<main style="min-height:100vh; display:flex; align-items:center; justify-content:center; padding:40px 16px;">
    <div class="modal-window" style="display:block; position:relative; max-width:420px; width:100%;">
        <h3 class="modal-title">Подтверждение почты</h3>
        <p style="color:var(--text-muted); font-size:13px; margin-bottom:16px;">Введите код, который мы отправили на вашу почту.</p>

        <form action="auth.php?action=verify_email" method="POST" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="email" name="email" class="auth-input" placeholder="Email" required value="<?php echo htmlspecialchars($email); ?>">
            <input type="text" name="code" class="auth-input" placeholder="Код подтверждения" required>
            <button type="submit" class="btn-primary btn-full">Подтвердить</button>
        </form>

        <form action="auth.php?action=resend_verification" method="POST" class="auth-form" style="margin-top:10px;">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
            <button type="submit" class="btn-login btn-full">Отправить код ещё раз</button>
        </form>

        <div class="switch-auth" style="margin-top:16px;">
            <a href="index.php">На главную</a>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const flashes = <?php echo json_encode($flash_messages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    if (window.notify && Array.isArray(flashes)) {
        flashes.forEach((f) => notify(f.type, f.message));
    }
});
</script>
</body>
</html>
