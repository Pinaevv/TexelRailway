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

function format_category_label(string $category): string {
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
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Matoi Vanilla Pack — Окрасы | TexelRailway</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <script src="notices.js?v=<?php echo filemtime(__DIR__ . '/notices.js'); ?>" defer></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        .breadcrumbs { margin-bottom: 40px; font-size: 14px; color: #666; text-align: left; }
        .breadcrumbs a { color: #a1a1a1; text-decoration: none; transition: color 0.3s; }
        .breadcrumbs a:hover { color: white; }
        .breadcrumbs span { margin: 0 8px; color: #444; }

        .hero-catalog { padding: 60px 0 20px; text-align: center; }
        .hero-catalog h1 { font-size: 48px; font-weight: 800; margin-bottom: 16px; letter-spacing: -1px; margin-top: 0; }

        .search-container { max-width: 500px; margin: 20px auto 50px; }
        #repaintSearch {
            width: 100%; background: #111; border: 1px solid #1f1f1f;
            padding: 14px 20px; border-radius: 12px; color: white;
            font-family: var(--font-base); outline: none; transition: all 0.3s;
        }
        #repaintSearch:focus { border-color: #444; background: #161616; }

        .card-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 25px; }
        .card { 
            background: #181818; border: 1px solid #1f1f1f; border-radius: 16px; 
            padding: 16px; transition: all 0.4s ease; display: flex; flex-direction: column; 
        }
        .card:hover { transform: translateY(-6px); border-color: #444; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .card.hidden { display: none; }

        .pack-cover {
            width: 100%; aspect-ratio: 16 / 9; background-color: #1a1a1a;
            border-radius: 10px; overflow: hidden; margin-bottom: 16px; border: 1px solid #1f1f1f;
        }
        .pack-cover img { width: 100%; height: 100%; object-fit: cover; }

        .pack-meta { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .author-tag {
            font-size: 10px; text-transform: uppercase; letter-spacing: 0.5px;
            background: #1f1f1f; padding: 4px 8px; border-radius: 4px; color: #888;
        }

        .card h3 { font-size: 18px; margin: 0 0 8px 0; color: white; }
        .card p { font-size: 13px; color: #a1a1a1; line-height: 1.5; margin-bottom: 20px; flex-grow: 1; }

        #noResults { text-align: center; color: #444; padding: 50px 0; display: none; width: 100%; grid-column: 1 / -1; }

        @media (max-width: 992px) { .card-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 768px) { 
            .card-grid { grid-template-columns: 1fr; } 
            .hero-catalog h1 { font-size: 32px; }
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
    .user-menu-trigger:hover { background: rgba(255, 255, 255, 0.05); }
    .user-menu-trigger i { font-size: 12px; color: #666; }
    .user-avatar { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; }
    .user-name { font-weight: 500; font-size: 14px; }
    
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
    .user-dropdown.active { display: flex; }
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
    .dropdown-item:hover { background: rgba(255, 255, 255, 0.05); color: white; }
    .dropdown-divider { height: 1px; background: #222; margin: 6px 0; }
    .logout-link { color: #ff4d4d !important; }
    .logout-link:hover { background: rgba(255, 77, 77, 0.1) !important; }

    </style>
</head>
<body>

<header class="navbar">
    <div class="container">
        <a href="index.php" style="text-decoration: none; color: inherit;">
            <div class="logo">TexelRailway.</div>
        </a>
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
            <a href="https://discord.gg/M8q4B7yfNM" target="_blank">Discord</a>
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

    <main>
        <section class="hero-catalog">
            <div class="container">
                <div class="breadcrumbs">
                    <a href="index.php">Главная</a> <span>&gt;</span> <a href="texelpack.php">Тексельные паки</a> <span>&gt;</span> Matoi Repaints
                </div>
                <h1>Окрасы Matoi Pack</h1>
                <div class="search-container">
                    <input type="text" id="repaintSearch" placeholder="Поиск по названию или автору...">
                </div>
            </div>
        </section>

        <section class="categories" style="padding-bottom: 100px;">
            <div class="container">
                <div class="card-grid" id="repaintGrid">
                    <div id="noResults">Ничего не найдено</div>
                    
                    <?php 
                    if ($db_available):
                        // Filter out "Packs" (Voxel Pack, Realistic Pack) as this page is for repaints
                        $stmt = $db->prepare("SELECT * FROM matoi_repaints WHERE category IN (?, ?) ORDER BY created_at DESC");
                        $stmt->execute(['Тексельный окрас', 'Texel Repaint']);
                        $query = $stmt;
                        while($row = $query->fetch(PDO::FETCH_ASSOC)): 
                    ?>
                        <div class="card" 
                             data-title="<?php echo htmlspecialchars($row['title']); ?>" 
                             data-author="<?php echo htmlspecialchars($row['author']); ?>">
                            <div class="pack-cover"><img src="<?php echo htmlspecialchars($row['image_path']); ?>"></div>
                            <div class="pack-meta">
                                <span class="author-tag">Автор: <?php echo htmlspecialchars($row['author']); ?></span>
                            </div>
                            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                            <p>
                                <?php echo htmlspecialchars(format_category_label($row['category'])); ?><?php if(!empty($row['operator'])) echo ", " . htmlspecialchars($row['operator']); ?>
                                <?php if(!empty($row['description'])) echo "<br>" . htmlspecialchars($row['description']); ?>
                            </p>
                            <a href="<?php echo 'download.php?table=matoi_repaints&id=' . urlencode($row['id']); ?>" class="btn-download">Установить</a>
                        </div>
                    <?php endwhile; endif; ?>

                    <?php
                    $static_repaints = [
                        ['title' => 'Аммендорф ГСЭ', 'image' => 'images/repaint-amndrf-gse.png'],
                        ['title' => 'Аммендорф Закарпаття', 'image' => 'images/repaint-amndrf-zakarpattya.png'],
                        ['title' => 'Аммендорф Красная стрела', 'image' => 'images/repaint-amndrf-red-strela.png'],
                        ['title' => 'Аммендорф ТКС', 'image' => 'images/repaint-amndrf-tks.png'],
                        ['title' => 'Аммендорф ЮКЖД', 'image' => 'images/repaint-amndrf-ukzd.png'],
                        ['title' => 'ВЛ80К-724', 'image' => 'images/repaint-vl80k-724.png'],
                        ['title' => 'ВЛ80р-1584', 'image' => 'images/repaint-vl80r-1584.png'],
                        ['title' => 'ВЛ80с-1147 НТС', 'image' => 'images/repaint-vl80c-1147.png'],
                        ['title' => 'Полувагон Aurum Group', 'image' => 'images/repaint-poluwagon-kzd.png'],
                        ['title' => 'Полувагон ОМЗ Жёлто-Голубой', 'image' => 'images/repaint-poluwagon-omz-yellow-blue.png'],
                        ['title' => 'Полувагон ОМЗ Зеленый', 'image' => 'images/repaint-poluwagon-omz-green.png'],
                        ['title' => 'Полувагон Ржавый Серый', 'image' => 'images/repaint-poluwagon-rzhaviy1.png'],
                        ['title' => 'Полувагон Ржавый Зеленый', 'image' => 'images/repaint-poluwagon-rzhaviy2.png'],
                        ['title' => 'ЧС4т-212', 'image' => 'images/repaint-chs4t-212.png'],
                        ['title' => 'ДГКУ-4454', 'image' => 'images/repaint-dgku-4454.png'],
                        ['title' => 'Дизельный вагон 16-3001', 'image' => 'images/repaint-dizel-163001.png'],
                        ['title' => 'ДР1А-250', 'image' => 'images/repaint-dr1a-250.png'],
                        ['title' => 'ЭР2-341', 'image' => 'images/repaint-er2-341.png'],
                        ['title' => 'ЭР2-983', 'image' => 'images/repaint-er2-983.png'],
                        ['title' => 'М62-1546', 'image' => 'images/repaint-m62-1546.png'],
                        ['title' => 'ВЛ80К-139', 'image' => 'images/repaint-vl80k-139.png'],
                        ['title' => 'ВЛ82-018', 'image' => 'images/repaint-vl82-018.png'],
                    ];

                    foreach ($static_repaints as $item):
                        $file_path = 'files/repaint/matoivanilla/' . $item['title'] . '.zip';
                    ?>
                        <div class="card" data-title="<?php echo htmlspecialchars($item['title']); ?>" data-author="Matoi">
                            <div class="pack-cover"><img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['title']); ?>"></div>
                            <div class="pack-meta"><span class="author-tag">Автор: Matoi</span></div>
                            <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                            <p>Тексельный окрас</p>
                            <a href="<?php echo 'download.php?file=' . rawurlencode($file_path); ?>" class="btn-download">Установить</a>
                        </div>
                    <?php endforeach; ?>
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
                <input type="text" name="login" class="auth-input" placeholder="Email или логин" required>
                <input type="password" name="password" class="auth-input" placeholder="Пароль" required>
                <button type="submit" class="btn-primary btn-full">Войти</button>
            </form>
            
            <?php if(isset($_SESSION['login_error'])): ?>
                <p style="color: red; text-align: left; margin-top: 10px; font-size: 12px;"><?php echo $_SESSION['login_error']; ?></p>
            <?php endif; ?>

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
            
            <?php if(isset($_SESSION['register_error'])): ?>
                <p style="color: red; text-align: left; margin-top: 10px; font-size: 12px;"><?php echo $_SESSION['register_error']; ?></p>
            <?php endif; ?>

            <div class="divider">или</div>

            <a href="auth.php?action=discord_login" class="btn-discord">
                <i class="ph ph-discord-logo"></i> Регистрация через Discord
            </a>

            <div class="switch-auth">
                Уже есть аккаунт? <a onclick="switchModal('registerModal', 'loginModal')">Войти</a>
            </div>
        </div>
    </div>

    <script>
        const searchInput = document.getElementById('repaintSearch');
        const cards = document.querySelectorAll('.card');
        const noResults = document.getElementById('noResults');

        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase().trim();
            let hasVisibleCards = false;

            cards.forEach(card => {
                const title = card.getAttribute('data-title').toLowerCase();
                const author = card.getAttribute('data-author').toLowerCase();
                
                if (title.includes(query) || author.includes(query)) {
                    card.classList.remove('hidden');
                    hasVisibleCards = true;
                } else {
                    card.classList.add('hidden');
                }
            });

            noResults.style.display = hasVisibleCards ? 'none' : 'block';
        });
        function openModal(id) {
    document.getElementById(id).classList.add('active');
}
function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}
function switchModal(fromId, toId) {
    closeModal(fromId);
    openModal(toId);
}
function toggleUserMenu() {
    const dropdown = document.getElementById('userDropdown');
    if (dropdown) dropdown.classList.toggle('active');
}

// Закрытие при клике вне меню
window.onclick = function(event) {
    if (!event.target.closest('.user-menu-wrapper')) {
        const dropdown = document.getElementById('userDropdown');
        if (dropdown && dropdown.classList.contains('active')) {
            dropdown.classList.remove('active');
        }
    }
    if (event.target.classList.contains('modal-overlay')) {
        event.target.classList.remove('active');
    }
}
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



