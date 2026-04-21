<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/csrf.php';
try {
    require 'db_connect.php';
} catch (Exception $e) {
    $db = null;
}

// Fetch all news
$all_news = [];
if ($db instanceof PDO) {
    try {
        $all_news = $db->query("SELECT * FROM site_news ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('[news.php] Failed to load news: ' . $e->getMessage());
        $all_news = [];
    }
}

$flash_messages = function_exists('flash_get_all') ? flash_get_all() : [];
$open_auth_modal = $_SESSION['open_auth_modal'] ?? '';
unset($_SESSION['open_auth_modal']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Новости — TexelRailway</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <script src="notices.js?v=<?php echo filemtime(__DIR__ . '/notices.js'); ?>" defer></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        .news-page {
            padding-top: 80px;
            min-height: 100vh;
            background: #111111;
        }

        .news-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .news-header {
            text-align: center;
            margin-bottom: 60px;
        }

        .news-header h1 {
            font-size: 48px;
            font-weight: 800;
            margin-bottom: 10px;
            color: #fff;
        }

        .news-feed {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        /* Horizontal Card Style */
        .news-card-horizontal {
            display: flex;
            flex-direction: column;
            background: #111;
            border: 1px solid #1f1f1f;
            border-radius: 12px;
            overflow: hidden;
            /* "Card should not be wide or tall" - we limit width via container, height via content/collapsing */
        }

        .news-image-col {
            width: 100%; /* Full width */
            aspect-ratio: 16 / 9; /* Enforce 16:9 for 1920x1080 style */
            flex-shrink: 0;
            background: #000;
            position: relative;
        }

        .news-image-col img {
            width: 100%;
            height: 100%;
            object-fit: cover; /* Keeps the aspect ratio filled */
            position: absolute;
            top: 0;
            left: 0;
        }

        .news-content-col {
            flex-grow: 1;
            padding: 24px;
            display: flex;
            flex-direction: column;
            min-width: 0; /* Fix flex text wrap */
        }

        .news-date {
            font-size: 13px;
            color: #666;
            margin-bottom: 8px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .news-title {
            font-size: 22px;
            font-weight: 700;
            color: #fff;
            margin-bottom: 16px;
            line-height: 1.3;
        }

        .news-text-wrapper {
            position: relative;
        }

        .news-text-content {
            color: #ccc;
            font-size: 15px;
            line-height: 1.6;
            white-space: pre-line; /* Handle line breaks from DB */
        }

        .news-text-content.collapsed {
            max-height: 160px; /* Roughly 6-7 lines */
            overflow: hidden;
            mask-image: linear-gradient(to bottom, black 50%, transparent 100%);
            -webkit-mask-image: linear-gradient(to bottom, black 50%, transparent 100%);
        }

        .btn-expand {
            background: rgba(255, 255, 255, 0.05);
            border: none;
            color: #a1a1a1;
            width: 100%;
            padding: 8px;
            margin-top: 10px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: background 0.2s, color 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .btn-expand:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #fff;
        }

        @media (max-width: 768px) {
            .news-image-col {
                width: 100%;
                height: auto;
                aspect-ratio: 16 / 9;
            }
            .news-image-col img {
                position: absolute;
            }
        }
    </style>
</head>
<body>

    <!-- Header -->
    <header class="navbar" style="background-color: rgba(9, 9, 9, 0.95); border-bottom: 1px solid var(--border);">
        <div class="container">
            <div class="logo-wrapper">
                <img src="images/texel_logo.png" alt="Logo" class="main-logo">
                <a href="index.php" style="text-decoration: none; color: inherit;"><div class="logo">TexelRailway</div></a>
            </div>
            <nav class="nav-links">
                <a href="index.php">Главная</a>
                <div class="nav-item dropdown-catalog">
                    <a href="index.php#catalog" class="nav-link catalog-trigger">Каталог <span class="catalog-caret"></span></a>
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
                <a href="news.php" style="color:white;">Новости</a>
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
                <button class="btn-login" onclick="openModal('loginModal')">Войти</button>
            <?php endif; ?>
        </div>
    </header>

    <main class="news-page">
        <div class="news-container">
            <div class="news-header">
                <h1>Новости</h1>
                <p style="color: #888; font-size: 18px;">Последние обновления и события проекта</p>
            </div>

            <div class="news-feed">
                <?php if (isset($db) && !empty($all_news)): ?>
                    <?php foreach ($all_news as $item): ?>
                        <article class="news-card-horizontal" id="news-<?php echo $item['id']; ?>">
                            <?php if (!empty($item['image_path'])): ?>
                                <div class="news-image-col">
                                    <img src="<?php echo htmlspecialchars($item['image_path']); ?>" alt="News Image">
                                </div>
                            <?php endif; ?>
                            
                            <div class="news-content-col">
                                <div class="news-date">
                                    <?php echo date('d.m.Y', strtotime($item['created_at'])); ?>
                                </div>
                                <h2 class="news-title"><?php echo htmlspecialchars($item['title']); ?></h2>
                                
                                <div class="news-text-wrapper">
                                    <div class="news-text-content">
                                        <?php echo htmlspecialchars($item['full_text']); ?>
                                    </div>
                                    <!-- Button will be injected via JS if needed -->
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #666;">Новостей пока нет.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- Footer from Index -->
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

    <!-- Modals -->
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
                Уже есть аккаунт? <a onclick="switchModal('registerModal', 'loginModal')">Войти</a>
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
                            <img src="<?php echo htmlspecialchars($_SESSION['user']['avatar'] ?? 'images/avatar.png'); ?>" id="currentAvatarPreview" class="profile-preview-img">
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
                        <input type="text" name="username" class="auth-input" value="<?php echo htmlspecialchars($_SESSION['user']['username'] ?? ''); ?>" required>
                    </div>
                </div>
                <div id="profile-error-msg" class="modal-error-text" style="color:red; text-align:center; display:none; margin-bottom:10px;"></div>
                
                <button type="submit" class="btn-primary btn-full">Обновить</button>
            </form>
        </div>
    </div>

    <script>
        /* --- Управление модальными окнами --- */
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

        /* --- Логика профиля --- */
        function openProfileModal() {
            document.getElementById('userDropdown').classList.remove('active');
            document.getElementById('profileModal').classList.add('active');
            document.getElementById('profile-error-msg').style.display = 'none';
        }

        function previewNewAvatar(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('currentAvatarPreview').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
                document.getElementById('avatar_type').value = 'upload';
            }
        }

        function deleteAvatar() {
            const defaultAvatar = 'images/avatar.png'; 
            document.getElementById('currentAvatarPreview').src = defaultAvatar;
            document.getElementById('avatar_file').value = '';
            document.getElementById('avatar_type').value = 'url';
            document.getElementById('avatar_url').value = defaultAvatar;
        }

        document.getElementById('editProfileForm').onsubmit = async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const errorMsg = document.getElementById('profile-error-msg');

            try {
                const response = await fetch('update-profile.php', { method: 'POST', body: formData });
                const result = await response.json();
                
                if (result.success) {
                    closeModal('profileModal');
                    if (window.notify) notify('success', 'Успешно! Профиль обновлен.');
                    const headerAvatar = document.querySelector('.user-avatar');
                    const headerName = document.querySelector('.user-name');
                    if (headerName) headerName.innerText = result.username;
                    if (headerAvatar && result.avatar) { headerAvatar.src = result.avatar; }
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

        /* --- Expandable News Logic --- */
        document.addEventListener('DOMContentLoaded', function() {
            const threshold = 180; // px height
            
            document.querySelectorAll('.news-text-content').forEach(content => {
                if (content.scrollHeight > threshold + 20) {
                    content.classList.add('collapsed');
                    
                    const btn = document.createElement('button');
                    btn.className = 'btn-expand';
                    btn.innerHTML = 'Развернуть <i class="ph ph-caret-down"></i>';
                    
                    btn.onclick = function() {
                        if (content.classList.contains('collapsed')) {
                            content.classList.remove('collapsed');
                            btn.innerHTML = 'Свернуть <i class="ph ph-caret-up"></i>';
                        } else {
                            content.classList.add('collapsed');
                            btn.innerHTML = 'Развернуть <i class="ph ph-caret-down"></i>';
                        }
                    };
                    
                    content.parentNode.appendChild(btn);
                }
            });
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



