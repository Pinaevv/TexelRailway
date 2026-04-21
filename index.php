<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/csrf.php';

try {
    require 'db_connect.php';
} catch (Exception $e) {
    // Если база недоступна, можно либо убить процесс, либо просто создать пустой массив новостей
    $db = null; 
}

$flash_messages = function_exists('flash_get_all') ? flash_get_all() : [];
$open_auth_modal = $_SESSION['open_auth_modal'] ?? '';
unset($_SESSION['open_auth_modal']);
$current_user = $_SESSION['user'] ?? null;
$current_avatar = $current_user['avatar'] ?? 'images/avatar.png';
$current_username = $current_user['username'] ?? '';
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TexelRailway – Инновации в кубическом мире</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <script src="notices.js?v=<?php echo filemtime(__DIR__ . '/notices.js'); ?>" defer></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>

        /* Hero секция */
        .hero {
            position: relative;
            min-height: 85vh; 
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: #050505;
            border-bottom: 1px solid #1f1f1f;
        }

        .hero-video-bg {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 100%;
            height: 100%;
            min-width: 100%;
            min-height: 100%;
            transform: translate(-50%, -50%) scale(1);
            object-fit: cover;
            object-position: center 75%;
            z-index: 1;
            filter: brightness(0.7);
        }

        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(to top, 
        #050505 0%,          /* Полностью черный в самом низу */
             rgba(5, 5, 5, 0.5) 20%, /* Полупрозрачный чуть выше */
             transparent 40%      /* Полностью исчезает к середине */
            );
            z-index: 2;
            pointer-events: none; /* Чтобы оверлей не мешал кликать по кнопкам, если они под ним */
        }

        .hero .container {
            position: relative;
            z-index: 3;
            text-align: center;
        }

        .hero h1 {
            font-size: clamp(40px, 8vw, 72px);
            margin-bottom: 20px;
        }

        /* Стили выпадающего меню пользователя */
        .user-menu-wrapper {
            position: relative;
            cursor: pointer;
            user-select: none;
        }

        .user-menu-trigger {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 12px;
            border-radius: 8px;
            transition: background 0.2s;
        }

        .user-menu-trigger:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        .user-menu-trigger i {
            font-size: 12px;
            color: #666;
        }

        .user-dropdown {
            position: absolute;
            top: calc(100% + 10px);
            right: 0;
            width: 200px;
            background: #111;
            border: 1px solid #222;
            border-radius: 12px;
            padding: 8px;
            display: none;
            flex-direction: column;
            box-shadow: 0 10px 25px rgba(0,0,0,0.5);
            z-index: 1000;
        }

        .user-dropdown.active {
            display: flex;
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            color: #a1a1a1;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            border-radius: 6px;
            transition: all 0.2s;
        }

        .dropdown-item:hover {
            background: rgba(255, 255, 255, 0.05);
            color: white;
        }

        .dropdown-divider {
            height: 1px;
            background: #222;
            margin: 6px 0;
        }

        .logout-link {
            color: #ff4d4d !important;
        }

        .logout-link:hover {
            background: rgba(255, 77, 77, 0.1) !important;
        }

        .visual-separator { display: none !important; }

        /* --- НОВЫЙ СТИЛЬ ДЛЯ БЛОКА НОВОСТЕЙ (GRID Style) --- */
        .simple-news-section {
            background-color: #111111;
            border-top: 1px solid #1f1f1f;
            padding-bottom: 80px;
            padding-top: 60px;
        }

        .simple-news-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 30px;
        }

        .simple-news-header h2 {
            font-size: 24px;
            text-transform: uppercase;
            font-weight: 700;
            margin: 0;
            letter-spacing: 0.5px;
            color: #fff;
        }

        .simple-news-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 20px;
            background: transparent;
            border: 1px solid #333;
            border-radius: 6px;
            color: #a1a1a1;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .simple-news-btn:hover {
            border-color: #fff;
            color: #fff;
            background: rgba(255,255,255,0.05);
        }

        /* Grid Layout */
        .simple-news-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .news-grid-item {
            position: relative;
            /* height: 250px; <--- УДАЛЯЕМ эту строку */
            aspect-ratio: 16 / 9; /* <--- ДОБАВЛЯЕМ пропорции 16:9 */
            width: 100%;
            border-radius: 12px;
            overflow: hidden;
            text-decoration: none;
            border: 1px solid #222;
            transition: transform 0.3s ease, border-color 0.3s ease;
        }

        .news-grid-item:hover {
            transform: translateY(-5px);
            border-color: #444;
        }

        .news-grid-bg {
            position: absolute;
            top: 0; left: 0; width: 100%; height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .news-grid-item:hover .news-grid-bg {
            transform: scale(1.05);
        }

        .news-grid-overlay {
            position: absolute;
            bottom: 0; left: 0; width: 100%;
            background: linear-gradient(to top, rgba(0,0,0,0.9), transparent);
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .news-date-label {
            color: #bbb;
            font-size: 12px;
            font-weight: 500;
            text-transform: uppercase;
        }

        .news-title-label {
            color: #fff;
            font-size: 18px;
            font-weight: 700;
            line-height: 1.3;
        }

    </style>
</head>
<body>

    <header class="navbar">
        <div class="container">
            <div class="logo-wrapper">
            <img src="images/texel_logo.png" alt="Logo" class="main-logo">
            <div class="logo">TexelRailway</div>
            </div>
            <nav class="nav-links">
                <a href="index.php">Главная</a>
                <div class="nav-item dropdown-catalog">
                    <a href="#catalog" class="nav-link catalog-trigger">Каталог <span class="catalog-caret"></span></a>
                    <div class="catalog-dropdown" aria-label="Каталог">
                        <div class="catalog-header">Дополнения</div>
                        <div class="catalog-group">
                            <div class="catalog-title">Воксель</div>
                            <a class="catalog-link" href="voxelpack.php">Ресурс паки</a>
                            <a class="catalog-link" href="voxelpaint.php">Окрасы</a>
                        </div>
                        <div class="catalog-group">
                            <div class="catalog-title">Тексель</div>
                            <a class="catalog-link" href="texelpack.php">Ресурс паки</a>
                            <a class="catalog-link" href="texelpaint.php">Окрасы</a>
                        </div>
                        <div class="catalog-group">
                            <div class="catalog-title">Реалистичный</div>
                            <a class="catalog-link" href="realpack.php">Ресурс паки</a>
                            <a class="catalog-link" href="realpaint.php">Окрасы</a>
                        </div>
                    </div>
                </div>
                <a href="https://discord.gg/M8q4B7yfNM" target="_blank">Discord</a>
                <?php if(isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin'): ?>
                <a href="admin.php" style="color: #ff8c00;">Админка</a>
                <?php endif; ?>
            </nav>
            
            <?php if(isset($_SESSION['user'])): ?>
                <div class="user-menu-wrapper">
                    <div class="user-menu-trigger" onclick="toggleUserMenu()">
                        <img src="<?php echo htmlspecialchars($_SESSION['user']['avatar']); ?>" alt="Avatar" class="user-avatar">
                        <span class="user-name"><?php echo htmlspecialchars($_SESSION['user']['username']); ?></span>
                        <i class="ph ph-caret-down"></i>
                    </div>
                    
                    <div class="user-dropdown" id="userDropdown">
                        <a href="your-adds.php" class="dropdown-item">
                            <i class="ph ph-package"></i> Ваши дополнения
                        </a>
    
                        <a href="javascript:void(0)" class="dropdown-item" onclick="openProfileModal()">
                            <i class="ph ph-user-circle"></i> Изменить профиль
                        </a>
                        
                        <div class="dropdown-divider"></div>
                        <form action="auth.php?action=logout" method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <button type="submit" class="dropdown-item logout-link" style="background:none;border:none;width:100%;text-align:left;cursor:pointer;">
                                <i class="ph ph-sign-out"></i> Выйти
                            </button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <a
                    href="login.php"
                    class="btn-login"
                    onclick="if (typeof openModal === 'function') { openModal('loginModal'); return false; }"
                >Войти</a>
            <?php endif; ?>
        </div>
    </header>

    <main>
        <section class="hero">
            <video autoplay muted loop playsinline class="hero-video-bg">
                <source src="images/video.webm" type="video/webm">
                <source src="images/video.mp4" type="video/mp4">
            </video>
            <div class="hero-overlay"></div>

            <div class="container">
                <h1>TexelRailway</h1>
                <p class="hero-subtitle">
                    Качественные дополнения для игры Minecraft<br>
                    с модом Immersive Railroading.
                </p>
                <div class="hero-actions">
                    <a href="#catalog" class="btn-primary">Смотреть каталог</a>
                    <a href="https://discord.gg/M8q4B7yfNM" target="_blank" class="btn-outline">Наш Discord</a>
                </div>
            </div>
        </section>

        <section class="stats-bar">
            <div class="container">
                <div class="stats-grid">
                    <div class="stat-item">
                        <div class="stat-value">50+</div>
                        <div class="stat-label">РЕСУРС-ПАКОВ</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">1K+</div>
                        <div class="stat-label">СКАЧИВАНИЙ</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-value">24/7</div>
                        <div class="stat-label">ПОДДЕРЖКА</div>
                    </div>
                </div>
            </div>
        </section>

        <section class="categories" id="catalog" style="padding-top: 80px;">
            <div class="container">
                <h2>Категории ресурсов</h2>
                <p class="section-desc">Выберите интересующее вас направление</p>
                
                <div class="card-grid">
                    <div class="card reveal-card">
                        <div class="card-icon"></div>
                        <h3>Воксельные поезда</h3>
                        <p>Классическая кубическая эстетика Minecraft. Polish Voxel Pack, Czech Voxel Pack и другие.</p>
                        <div class="card-actions">
                            <a href="voxelpack.php" class="btn-card">Ресурс паки</a>
                            <a href="voxelpaint.php" class="btn-card">Окрасы</a>
                        </div>
                    </div>

                    <div class="card reveal-card">
                        <div class="card-icon"></div>
                        <h3>Реалистичные поезда</h3>
                        <p>Детализированные модели с 3D-текстурами, стремящиеся к фотографической точности.</p>
                        <div class="card-actions">
                            <a href="realpack.php" class="btn-card">Ресурс паки</a>
                            <a href="realpaint.php" class="btn-card">Окрасы</a>
                        </div>
                    </div>

                    <div class="card reveal-card">
                        <div class="card-icon"></div>
                        <h3>Тексельные поезда</h3>
                        <p>Уникальный художественный стиль, сочетающий детализацию с пиксельной эстетикой.</p>
                        <div class="card-actions">
                            <a href="texelpack.php" class="btn-card">Ресурс паки</a>
                            <a href="matoirepaint.php" class="btn-card">Окрасы</a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="simple-news-section">
            <div class="container">
                <div class="simple-news-header">
                    <h2>Последние новости</h2>
                    <a href="news.php" class="simple-news-btn">
                        Все новости <i class="ph ph-arrow-right"></i>
                    </a>
                </div>

                <div class="simple-news-grid">
                    <?php
                    if ($db) {
                        $latest_news = [];
                        $news_error = false;
                        try {
                            $latest_news = $db->query("SELECT * FROM site_news ORDER BY created_at DESC LIMIT 4")->fetchAll(PDO::FETCH_ASSOC);
                        } catch (Throwable $e) {
                            $news_error = true;
                            error_log('[index.php] Failed to load latest news: ' . $e->getMessage());
                        }

                        if ($latest_news) {
                            foreach($latest_news as $item): ?>
                                <a href="news.php#news-<?= $item['id'] ?>" class="news-grid-item">
                                    <img src="<?= htmlspecialchars($item['image_path']) ?>" alt="News" class="news-grid-bg">
                                    <div class="news-grid-overlay">
                                        <span class="news-date-label"><?= date('d.m.Y', strtotime($item['created_at'])) ?></span>
                                        <span class="news-title-label"><?= htmlspecialchars($item['title']) ?></span>
                                    </div>
                                </a>
                            <?php endforeach;
                        } else {
                            echo $news_error
                                ? "<p>Новости временно недоступны.</p>"
                                : "<p>Новостей пока нет.</p>";
                        }
                    } else {
                        echo "<p>Ошибка подключения к базе данных.</p>";
                    }
                    ?>
                </div>
            </div>
        </section>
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
                <input type="text" name="login" class="auth-input" placeholder="Email или Логин" required>
                <input type="password" name="password" class="auth-input" placeholder="Пароль" required>
                <button type="submit" class="btn-primary btn-full">Войти</button>
            </form>
            <div class="divider">или</div>
            <a href="auth.php?action=discord_login" class="btn-discord">
                <i class="ph ph-discord-logo"></i> Войти через Discord
            </a>
            <div class="switch-auth">
                Нет аккаунта? <a onclick="switchModal('loginModal', 'registerModal')">Зарегистрироваться</a>
            </div>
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
            <a href="auth.php?action=discord_login" class="btn-discord">
                <i class="ph ph-discord-logo"></i> Регистрация через Discord
            </a>
            <div class="switch-auth">
                Есть аккаунт? <a onclick="switchModal('registerModal', 'loginModal')">Войти</a>
            </div>
        </div>
    </div>

    <div id="success-toast" class="success-toast">Изменение профиля успешно выполнено!</div>
    <div class="modal-overlay" id="profileModal">
        <div class="modal-window profile-modal">
            <button class="modal-close" onclick="closeModal('profileModal')">&times;</button>
            <h3 class="modal-title">Редактирование профиля</h3>
            
            <form id="editProfileForm" class="auth-form" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <div class="profile-edit-grid">
                    <div class="avatar-edit-container">
                        <div class="avatar-preview-wrapper">
                            <img src="<?php echo htmlspecialchars($current_avatar); ?>" id="currentAvatarPreview" class="profile-preview-img">
                            <div class="avatar-actions">
                                <label for="avatar_file" class="btn-avatar-edit">Изменить аватарку</label>
                                <button type="button" class="btn-avatar-delete" onclick="deleteAvatar()">Удалить аватарку</button>
                            </div>
                        </div>
                        <input type="file" id="avatar_file" name="avatar_file" hidden accept="image/*" onchange="previewNewAvatar(this)">
                        
                        <input type="hidden" name="avatar_type" id="avatar_type" value="keep">
                        <input type="hidden" name="avatar_url" id="avatar_url" value="">
                    </div>
                    <div class="nickname-edit-container">
                        <label class="input-label">Ваш никнейм</label>
                        <input type="text" name="username" class="auth-input" value="<?php echo htmlspecialchars($current_username); ?>" required>
                    </div>
                </div>
                <div id="profile-error-msg" class="modal-error-text" style="color:red; text-align:center; display:none; margin-bottom:10px;"></div>
                
                <button type="submit" class="btn-primary btn-full">Обновить</button>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) { document.getElementById(id).classList.add('active'); }
        function closeModal(id) { document.getElementById(id).classList.remove('active'); }
        function switchModal(fromId, toId) { closeModal(fromId); openModal(toId); }
        function toggleUserMenu() { document.getElementById('userDropdown').classList.toggle('active'); }

        window.onclick = function(event) {
            if (event.target.classList.contains('modal-overlay')) { event.target.classList.remove('active'); }
            if (!event.target.closest('.user-menu-wrapper')) {
                const dropdown = document.getElementById('userDropdown');
                if (dropdown) dropdown.classList.remove('active');
            }
        }
    </script>

<script>
    /* --- Управление модальными окнами --- */
    function openModal(id) { document.getElementById(id).classList.add('active'); }
    function closeModal(id) { document.getElementById(id).classList.remove('active'); }
    function switchModal(fromId, toId) { closeModal(fromId); openModal(toId); }
    function toggleUserMenu() { document.getElementById('userDropdown').classList.toggle('active'); }

    /* Закрытие по клику вне области */
    window.onclick = function(event) {
        if (event.target.classList.contains('modal-overlay')) { event.target.classList.remove('active'); }
        if (!event.target.closest('.user-menu-wrapper')) {
            const dropdown = document.getElementById('userDropdown');
            if (dropdown) dropdown.classList.remove('active');
        }
    }

    /* --- Логика профиля --- */
    
    // Открытие профиля
    function openProfileModal() {
        document.getElementById('userDropdown').classList.remove('active');
        document.getElementById('profileModal').classList.add('active');
        document.getElementById('profile-error-msg').style.display = 'none';
    }

    // Предпросмотр загружаемого файла
    function previewNewAvatar(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('currentAvatarPreview').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
            // Говорим серверу, что это загрузка файла
            document.getElementById('avatar_type').value = 'upload';
        }
    }

    // Удаление аватарки (сброс на дефолтную)
    function deleteAvatar() {
        // Укажите здесь путь к вашей стандартной картинке, которая лежит на сервере
        const defaultAvatar = 'images/avatar.png'; 
        
        // 1. Визуально меняем
        document.getElementById('currentAvatarPreview').src = defaultAvatar;
        
        // 2. Очищаем инпут файла
        document.getElementById('avatar_file').value = '';
        
        // 3. Говорим серверу использовать URL
        document.getElementById('avatar_type').value = 'url';
        
        // 4. Записываем путь в скрытое поле (которое мы добавили в HTML)
        document.getElementById('avatar_url').value = defaultAvatar;
    }

    // Отправка формы (AJAX)
    document.getElementById('editProfileForm').onsubmit = async function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const errorMsg = document.getElementById('profile-error-msg');

        try {
            const response = await fetch('update-profile.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();
            
            if (result.success) {
                closeModal('profileModal');
                if (window.notify) notify('success', 'Успешно! Профиль обновлен.');
                
                // Обновляем данные в шапке сайта без перезагрузки
                const headerAvatar = document.querySelector('.user-avatar');
                const headerName = document.querySelector('.user-name');
                
                if (headerName) headerName.innerText = result.username;
                
                if (headerAvatar && result.avatar) {
                    // Добавляем timestamp, чтобы сбросить кэш браузера, если картинка обновилась
                    headerAvatar.src = result.avatar; 
                }
            } else {
                errorMsg.innerText = result.message || 'Ошибка обновления';
                errorMsg.style.display = 'block';
            }
        } catch (error) {
            console.error('Error:', error);
            errorMsg.innerText = 'Ошибка соединения с сервером';
            errorMsg.style.display = 'block';
        }
    };
</script>

<script>
    // Reveal animation on scroll
    const revealCards = document.querySelectorAll('.reveal-card');
    
    const revealObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('active');
                revealObserver.unobserve(entry.target); // Stop observing once revealed
            }
        });
    }, {
        threshold: 0.1 // Trigger when 10% of the element is visible
    });
    
    revealCards.forEach(card => {
        revealObserver.observe(card);
    });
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

