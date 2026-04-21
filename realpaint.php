<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/csrf.php';
try {
    require 'db_connect.php';
    $db_available = true;
} catch (Exception $e) {
    $db_available = false;
}

$flash_messages = function_exists('flash_get_all') ? flash_get_all() : [];
$open_auth_modal = $_SESSION['open_auth_modal'] ?? '';
unset($_SESSION['open_auth_modal']);

function format_category_label(?string $category): string {
    $category = trim((string)$category);
    if ($category === '') return 'Без категории';
    $map = [
        'Texel Pack' => 'Тексельный пак',
        'Texel Repaint' => 'Тексельный окрас',
        'Realistic Pack' => 'Реалистичный пак',
        'Realistic Repaint' => 'Реалистичный окрас',
        'Voxel Pack' => 'Воксельный пак',
        'Voxel Repaint' => 'Воксельный окрас',
    ];
    return $map[$category] ?? $category;
}

$repaints = [];
if ($db_available && isset($db) && $db instanceof PDO) {
    try {
        $stmt = $db->prepare("SELECT * FROM matoi_repaints WHERE category IN (?, ?) ORDER BY created_at DESC");
        $stmt->execute(['Реалистичный окрас', 'Realistic Repaint']);
        $repaints = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $repaints = [];
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Реалистичные окрасы — TexelRailway</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <script src="notices.js?v=<?php echo filemtime(__DIR__ . '/notices.js'); ?>" defer></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
</head>
<body class="paint-page">

<header>
    <div class="header-inner">
        <a href="index.php" class="logo">
            <img src="images/texel_logo.png" alt="Logo">
            <span>TexelRailway.</span>
        </a>
        <nav class="paint-nav">
            <a href="index.php">Главная</a>
            <a href="texelpaint.php">Каталог окрасов</a>
        </nav>
        <div class="header-actions">
            <?php if(isset($_SESSION['user'])): ?>
                <div class="user-menu-wrapper">
                    <div class="user-menu-trigger" onclick="toggleUserMenu()">
                        <img src="<?php echo htmlspecialchars($_SESSION['user']['avatar']); ?>" alt="Avatar" class="user-avatar">
                        <span class="user-name"><?php echo htmlspecialchars($_SESSION['user']['username']); ?></span>
                        <i class="ph ph-caret-down"></i>
                    </div>
                    <div class="user-dropdown" id="userDropdown">
                        <a href="your-adds.php" class="dropdown-item"><i class="ph ph-package"></i> Ваши дополнения</a>
                        <div class="dropdown-divider"></div>
                        <form action="auth.php?action=logout" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <button type="submit" class="dropdown-item logout-link" style="background:none;border:none;width:100%;text-align:left;cursor:pointer;"><i class="ph ph-sign-out"></i> Выйти</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <button class="btn-login" onclick="openModal('loginModal')">Войти</button>
            <?php endif; ?>
        </div>
    </div>
</header>

<main>
    <div class="paint-toolbar">
        <div>
            <h1>Реалистичные окрасы</h1>
            <p>Подборка реалистичных окрасов для подвижного состава.</p>
        </div>
        <div class="paint-search">
            <input type="text" id="repaintSearch" placeholder="Поиск по названию или автору...">
        </div>
    </div>

    <div class="paints-grid" id="repaintGrid">
        <div id="noResults" style="<?php echo empty($repaints) ? '' : 'display:none;'; ?>">Ничего не найдено</div>
        <?php if(!empty($repaints)): foreach($repaints as $row): ?>
            <div class="paint-card" data-title="<?php echo htmlspecialchars($row['title']); ?>" data-author="<?php echo htmlspecialchars($row['author']); ?>">
                <div class="paint-preview">
                    <img src="<?php echo htmlspecialchars($row['image_path'] ?? 'uploads/repaints/default.jpg'); ?>" alt="cover">
                </div>
                <div class="paint-content">
                    <h3 class="paint-title"><?php echo htmlspecialchars($row['title'] ?? 'Без названия'); ?></h3>
                    <div class="paint-tags">
                        <span class="tag"><?php echo htmlspecialchars(format_category_label($row['category'] ?? '')); ?></span>
                        <?php if(!empty($row['operator'])): ?>
                            <span class="tag"><?php echo htmlspecialchars($row['operator']); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if(!empty($row['description'])): ?>
                        <p class="paint-desc"><?php echo htmlspecialchars($row['description']); ?></p>
                    <?php endif; ?>
                    <div class="paint-author">Автор: <?php echo htmlspecialchars($row['author'] ?? 'Неизвестно'); ?></div>
                    <div class="paint-actions">
                        <a href="<?php echo 'download.php?table=matoi_repaints&id=' . urlencode($row['id']); ?>" class="btn-install">Установить</a>
                    </div>
                </div>
            </div>
        <?php endforeach; endif; ?>
    </div>
</main>

<footer>
        <div class="container">
            <div class="footer-top">
                <div class="footer-info">
                    <div class="logo-wrapper">
                    <img src="images/texel_logo.png" alt="Logo" class="main-logo">
                    <div class="logo">TexelRailway.</div>
                    </div>
                    <p>Инновации в кубическом мире. Мы создаем стандарты качества для железнодорожных модификаций.</p>
                </div>
                <div class="footer-nav">
                    <div class="footer-col">
                        <h4>Навигация</h4>
                        <a href="index.php" class="footer-link footer-link--primary">Главная</a>
                        <a href="#catalog">Каталог</a>
                        <a href="news.php">Новости</a>
                    </div>
                    <div class="footer-col">
                        <h4>Сообщество</h4>
                        <a href="https://discord.gg/M8q4B7yfNM" target="_blank">Discord</a>
                        <a href="https://www.youtube.com/@texelrailway">YouTube</a>
                        <a href="https://t.me/texelrailway" target="_blank" rel="noopener noreferrer">Telegram</a>
                    </div>
                    <div class="footer-col">
                        <h4>Поддержка</h4>
                        <a href="#">Правила</a>
                        <a href="#">FAQ</a>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>© 2026 TexelRailway Team.</p>
                <div class="legal">
                    <a href="privacy-policy.php">Политика конфиденциальности</a>
                    <a href="terms-of-service.php">Условия использования</a>
                </div>
            </div>
        </div>
    </footer>

<div class="modal-overlay" id="loginModal">
    <div class="modal-window">
        <button class="modal-close" onclick="closeModal('loginModal')">×</button>
        <h3 class="modal-title">Вход</h3>
        <form action="auth.php?action=login" method="POST" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="text" name="login" class="auth-input" placeholder="Email или логин" required>
            <input type="password" name="password" class="auth-input" placeholder="Пароль" required>
            <button type="submit" class="btn-primary btn-full">Войти</button>
        </form>
        <div class="divider">или</div>
        <a href="auth.php?action=discord_login" class="btn-discord"><i class="ph ph-discord-logo"></i> Войти через Discord</a>
        <div class="switch-auth">Нет аккаунта? <a onclick="switchModal('loginModal', 'registerModal')">Зарегистрироваться</a></div>
    </div>
</div>

<div class="modal-overlay" id="registerModal">
    <div class="modal-window">
        <button class="modal-close" onclick="closeModal('registerModal')">×</button>
        <h3 class="modal-title">Регистрация</h3>
        <form action="auth.php?action=register" method="POST" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            <input type="text" name="username" class="auth-input" placeholder="Никнейм" required>
            <input type="email" name="email" class="auth-input" placeholder="Email" required>
            <input type="password" name="password" class="auth-input" placeholder="Пароль" required>
            <button type="submit" class="btn-primary btn-full">Создать аккаунт</button>
        </form>
        <div class="divider">или</div>
        <a href="auth.php?action=discord_login" class="btn-discord"><i class="ph ph-discord-logo"></i> Регистрация через Discord</a>
        <div class="switch-auth">Уже есть аккаунт? <a onclick="switchModal('registerModal', 'loginModal')">Войти</a></div>
    </div>
</div>

<script>
    const searchInput = document.getElementById('repaintSearch');
    const cards = document.querySelectorAll('.paint-card');
    const noResults = document.getElementById('noResults');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            let hasVisibleCards = false;
            cards.forEach(card => {
                const title = (card.getAttribute('data-title') || '').toLowerCase();
                const author = (card.getAttribute('data-author') || '').toLowerCase();
                if (title.includes(query) || author.includes(query)) {
                    card.classList.remove('hidden');
                    hasVisibleCards = true;
                } else {
                    card.classList.add('hidden');
                }
            });
            if (noResults) noResults.style.display = hasVisibleCards ? 'none' : 'block';
        });
    }

    function openModal(id){ document.getElementById(id)?.classList.add('active'); }
    function closeModal(id){ document.getElementById(id)?.classList.remove('active'); }
    function switchModal(fromId,toId){ closeModal(fromId); openModal(toId); }
    function toggleUserMenu(){ const d=document.getElementById('userDropdown'); if(d) d.classList.toggle('active'); }

    window.onclick = function(event){
        if (!event.target.closest('.user-menu-wrapper')) {
            const dropdown = document.getElementById('userDropdown');
            if (dropdown && dropdown.classList.contains('active')) dropdown.classList.remove('active');
        }
        if (event.target.classList.contains('modal-overlay')) { event.target.classList.remove('active'); }
    };
</script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const flashes = <?php echo json_encode($flash_messages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        if (window.notify && Array.isArray(flashes)) {
            flashes.forEach((f) => notify(f.type, f.message));
        }
        const modal = <?php echo json_encode((string)$open_auth_modal, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        if (modal === 'login') openModal('loginModal');
        if (modal === 'register') openModal('registerModal');
    });
</script>
</body>
</html>


