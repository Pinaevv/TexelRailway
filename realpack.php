<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/csrf.php';
try {
    require 'db_connect.php';
} catch (Exception $e) {
    // Если БД недоступна, страница все равно отрисуется
}

$dynamic_packs = [];
$real_has_category = false;
$real_has_downloads = false;
if (isset($db) && $db instanceof PDO) {
    try {
        $cols = $db->query("SHOW COLUMNS FROM texel_packs")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $col) {
            if (!empty($col['Field']) && $col['Field'] === 'category') {
                $real_has_category = true;
            }
            if (!empty($col['Field']) && $col['Field'] === 'downloads') {
                $real_has_downloads = true;
            }
        }
        try {
            $db->exec("UPDATE texel_packs SET category='Реалистичный пак' WHERE title LIKE '%ВЛ8%' OR title LIKE '%VL8%'");
        } catch (Exception $e) {
            // ignore
        }
        if ($real_has_category) {
            $stmt = $db->prepare("SELECT * FROM texel_packs WHERE category IN (?, ?) ORDER BY created_at DESC");
            $stmt->execute(['Реалистичный пак', 'Realistic Pack']);
            $dynamic_packs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        $dynamic_packs = [];
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Реалистичные ресурс-паки — TexelRailway</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        .breadcrumbs {
            margin-bottom: 40px;
            font-size: 14px;
            color: #666;
            text-align: left;
        }
        .breadcrumbs a {
            color: #a1a1a1;
            text-decoration: none;
            transition: color 0.3s;
        }
        .breadcrumbs a:hover { color: white; }
        .breadcrumbs span { margin: 0 8px; color: #444; }

        .hero-catalog {
            background-color: #111111;
            padding: 100px 0 0px;
            text-align: center;
        }
        .hero-catalog h1 {
            font-size: 56px;
            font-weight: 800;
            margin-bottom: 16px;
            letter-spacing: -1px;
        }
        .hero-catalog .hero-subtitle {
            color: #a1a1a1;
            font-size: 18px;
            max-width: 600px;
            margin: 0 auto;
        }

        .card-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }

        .card {
            background: #181818;
            border: 1px solid #1f1f1f;
            border-radius: 20px;
            padding: 20px;
            transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275), 
                        box-shadow 0.4s ease, 
                        border-color 0.4s ease;
        }
        
        .card:hover {
            transform: translateY(-6px); 
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.4);
            border-color: #333;
        }

        .pack-cover {
            width: 100%;
            aspect-ratio: 16 / 9;
            background-color: #1a1a1a;
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 18px;
            border: 1px solid #1f1f1f;
        }
        
        .pack-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }
        
        .card:hover .pack-cover img {
            transform: scale(1.03);
        }

        .pack-author {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
        }

        .author-avatar {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #333;
        }

        .author-name {
            font-size: 14px;
            font-weight: 600;
            color: #eee;
        }

        .card h3 {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 6px;
            color: #fff;
        }

        .card p {
            font-size: 13px;
            color: #888;
            line-height: 1.6;
            margin-bottom: 20px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            height: 60px;
        }

        .pack-stats {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 12px;
            margin-bottom: 16px;
            padding-top: 0;
            border-top: none;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: #cfcfcf;
            background: #101010;
            border: 1px solid #222;
            border-radius: 10px;
            padding: 6px 10px;
        }

        .stat-item svg {
            width: 14px;
            height: 14px;
            fill: #777;
        }

        .stat-item b {
            color: #ffffff;
            font-weight: 700;
        }

        .card-actions {
            display: flex;
            gap: 10px;
        }

        .btn-card {
            flex: 1;
            text-align: center;
            padding: 12px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            transition: 0.3s;
        }

        /* Стили выпадающего меню пользователя из index.php */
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

        @media (max-width: 992px) {
            .card-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 768px) {
            .card-grid { grid-template-columns: 1fr; }
            .hero-catalog h1 { font-size: 36px; }
            .breadcrumbs { text-align: center; }
        }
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
                        <a href="#" class="dropdown-item">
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

    <main style="background-color: #111111;">
        <section class="hero-catalog">
            <div class="container">
                <div class="breadcrumbs">
                    <a href="index.php">Главная</a> <span>&gt;</span> Реалистичные ресурс-паки
                </div>
                <h1>Реалистичные паки</h1>
                <p class="hero-subtitle">
                    Эксклюзивные наборы текстур высокого качества для вашей железной дороги.
                </p>
            </div>
        </section>

        <section class="categories" style="padding-bottom: 100px; background-color: #111111;">
            <div class="container">
                <div class="card-grid">
                    <?php if (!empty($dynamic_packs)): ?>
                        <?php foreach ($dynamic_packs as $pack): ?>
                            <?php
                                $gallery = json_decode($pack['gallery'] ?? '[]', true);
                                $cover = $pack['image_path'] ?? 'uploads/repaints/default.jpg';
                                if (is_array($gallery) && !empty($gallery) && !empty($gallery[0])) {
                                    $cover = $gallery[0];
                                }
                                $downloads = $real_has_downloads ? (int)($pack['downloads'] ?? 0) : 0;
                                $file_size = $pack['file_size'] ?? '—';
                            ?>
                            <div class="card">
                                <div class="pack-cover">
                                    <img src="<?php echo htmlspecialchars($cover); ?>" alt="Pack cover">
                                </div>
                                <h3><?php echo htmlspecialchars($pack['title'] ?? 'Без названия'); ?></h3>
                                <div class="pack-author">
                                    <img src="images/avatar.png" alt="Avatar" class="author-avatar">
                                    <span class="author-name"><?php echo htmlspecialchars($pack['pack_author'] ?? 'Неизвестно'); ?></span>
                                </div>
                                <p><?php echo htmlspecialchars($pack['description'] ?? 'Описание отсутствует.'); ?></p>
                                <div class="pack-stats">
                                    <div class="stat-item" title="Загрузок">
                                        <svg viewBox="0 0 24 24"><path d="M5 20h14v-2H5v2zM19 9h-4V3H9v6H5l7 7 7-7z"/></svg>
                                        <b><?php echo $downloads; ?></b>
                                    </div>
                                    <div class="stat-item" title="Вес файла">
                                        <svg viewBox="0 0 24 24"><path d="M20 6h-8l-2-2H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-1 11H5V9h14v8z"/></svg>
                                        <b><?php echo htmlspecialchars($file_size); ?></b>
                                    </div>
                                </div>
                                <div class="card-actions">
                                    <a href="<?php echo 'download.php?table=texel_packs&id=' . urlencode($pack['id']); ?>" class="btn-card" style="background: white; color: black;" download>Скачать</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <!-- 1. Тепловоз маневровый ЧМЭ3 -->
                    <div class="card">
                        <div class="pack-cover">
                            <img src="images/realistic-chme3.jpg" alt="MatoiVanillaPack">
                        </div>
                        <h3>Тепловоз маневровый ЧМЭ3</h3>
                        <div class="pack-author">
                            <img src="images/avatars/ipv2007.png" alt="Avatar" class="author-avatar">
                            <span class="author-name">ipv2007</span>
                        </div>
                        <p>Маневровый тепловоз, предназначен для работы на станциях.</p>
                        <div class="pack-stats">
                            <div class="stat-item" title="Загрузок">
                                <svg viewBox="0 0 24 24"><path d="M5 20h14v-2H5v2zM19 9h-4V3H9v6H5l7 7 7-7z"/></svg>
                                <b>0</b>
                            </div>
                            <div class="stat-item" title="Вес файла">
                                <svg viewBox="0 0 24 24"><path d="M20 6h-8l-2-2H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-1 11H5V9h14v8z"/></svg>
                                <b>4.4 MB</b>
                            </div>
                        </div>
                        <div class="card-actions">
                            <a href="<?php echo 'download.php?file=' . rawurlencode('uploads/realistic/CHM3_LIGHT.zip'); ?>" class="btn-card" style="background: white; color: black;" download>Скачать</a>
                            <a href="matoipack.php" class="btn-card" style="border: 1px solid #333; color: white;">Инфо</a>
                        </div>
                    </div>

                    <!-- 2. Тепловоз маневровый ТЭМ7 -->
                    <div class="card">
                        <div class="pack-cover">
                            <img src="images/realistic-tem7.jpg" alt="MatoiVanillaPack">
                        </div>
                        <h3>Маневровый тепловоз ТЭМ7</h3>
                        <div class="pack-author">
                            <img src="images/avatars/ipv2007.png" alt="Avatar" class="author-avatar">
                            <span class="author-name">ipv2007</span>
                        </div>
                        <p>Маневровый тепловоз, предназначен для работы на станциях.</p>
                        <div class="pack-stats">
                            <div class="stat-item" title="Загрузок">
                                <svg viewBox="0 0 24 24"><path d="M5 20h14v-2H5v2zM19 9h-4V3H9v6H5l7 7 7-7z"/></svg>
                                <b>0</b>
                            </div>
                            <div class="stat-item" title="Вес файла">
                                <svg viewBox="0 0 24 24"><path d="M20 6h-8l-2-2H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-1 11H5V9h14v8z"/></svg>
                                <b>8.4 MB</b>
                            </div>
                        </div>
                        <div class="card-actions">
                            <a href="<?php echo 'download.php?file=' . rawurlencode('uploads/realistic/TEM7.zip'); ?>" class="btn-card" style="background: white; color: black;" download>Скачать</a>
                            <a href="matoipack.php" class="btn-card" style="border: 1px solid #333; color: white;">Инфо</a>
                        </div>
                    </div>

                     <!-- 3. Магистральный электровоз 2ЭС4К -->
                    <div class="card">
                        <div class="pack-cover">
                            <img src="images/realistic-2es4k.jpg" alt="MatoiVanillaPack">
                        </div>
                        <h3>Электровоз 2ЭС4К</h3>
                        <div class="pack-author">
                            <img src="images/avatars/ipv2007.png" alt="Avatar" class="author-avatar">
                            <span class="author-name">ipv2007</span>
                        </div>
                        <p>Грузовой электровоз постоянного тока, предназначен для перевозки грузовых поездов.</p>
                        <div class="pack-stats">
                            <div class="stat-item" title="Загрузок">
                                <svg viewBox="0 0 24 24"><path d="M5 20h14v-2H5v2zM19 9h-4V3H9v6H5l7 7 7-7z"/></svg>
                                <b>0</b>
                            </div>
                            <div class="stat-item" title="Вес файла">
                                <svg viewBox="0 0 24 24"><path d="M20 6h-8l-2-2H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-1 11H5V9h14v8z"/></svg>
                                <b>9 MB</b>
                            </div>
                        </div>
                        <div class="card-actions">
                            <a href="<?php echo 'download.php?file=' . rawurlencode('uploads/realistic/3ES4K_texel_ipv2007_GUI_animatrix.zip'); ?>" class="btn-card" style="background: white; color: black;" download>Скачать</a>
                            <a href="matoipack.php" class="btn-card" style="border: 1px solid #333; color: white;">Инфо</a>
                        </div>
                    </div>


                     <!-- 4. Дизель-поезд ДР1А -->
                    <div class="card">
                        <div class="pack-cover">
                            <img src="images/realistic-dr1a.jpg" alt="MatoiVanillaPack">
                        </div>
                        <h3>Дизель-поезд ДР1А</h3>
                        <div class="pack-author">
                            <img src="images/avatars/ipv2007.png" alt="Avatar" class="author-avatar">
                            <span class="author-name">ipv2007</span>
                        </div>
                        <p>Пригородный дизель-поезд, предназначен для пассажирских перевозок на неэлектрифицированных линиях.</p>
                        <div class="pack-stats">
                            <div class="stat-item" title="Загрузок">
                                <svg viewBox="0 0 24 24"><path d="M5 20h14v-2H5v2zM19 9h-4V3H9v6H5l7 7 7-7z"/></svg>
                                <b>0</b>
                            </div>
                            <div class="stat-item" title="Вес файла">
                                <svg viewBox="0 0 24 24"><path d="M20 6h-8l-2-2H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-1 11H5V9h14v8z"/></svg>
                                <b>5.4 MB</b>
                            </div>
                        </div>
                        <div class="card-actions">
                            <a href="<?php echo 'download.php?file=' . rawurlencode('uploads/realistic/DR1A.zip'); ?>" class="btn-card" style="background: white; color: black;" download>Скачать</a>
                            <a href="matoipack.php" class="btn-card" style="border: 1px solid #333; color: white;">Инфо</a>
                        </div>
                    </div>

                     <!-- 5. Мотовоз МПТ-4 -->
                    <div class="card">
                        <div class="pack-cover">
                            <img src="images/realistic-mpt4.jpg" alt="MatoiVanillaPack">
                        </div>
                        <h3>Мотовоз МПТ-4</h3>
                        <div class="pack-author">
                            <img src="images/avatars/ipv2007.png" alt="Avatar" class="author-avatar">
                            <span class="author-name">ipv2007</span>
                        </div>
                        <p>Погрузочно-транспортный мотовоз, предназначен для погрузки, выгрузки и перевозки грузов, а также маневровых работ.</p>
                        <div class="pack-stats">
                            <div class="stat-item" title="Загрузок">
                                <svg viewBox="0 0 24 24"><path d="M5 20h14v-2H5v2zM19 9h-4V3H9v6H5l7 7 7-7z"/></svg>
                                <b>0</b>
                            </div>
                            <div class="stat-item" title="Вес файла">
                                <svg viewBox="0 0 24 24"><path d="M20 6h-8l-2-2H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-1 11H5V9h14v8z"/></svg>
                                <b>1.3 MB</b>
                            </div>
                        </div>
                        <div class="card-actions">
                            <a href="<?php echo 'download.php?file=' . rawurlencode('uploads/realistic/MPT-4.zip'); ?>" class="btn-card" style="background: white; color: black;" download>Скачать</a>
                            <a href="matoipack.php" class="btn-card" style="border: 1px solid #333; color: white;">Инфо</a>
                        </div>
                    </div>

                     <!-- 6. Пассажирский купейный вагон Аммендорф -->
                    <div class="card">
                        <div class="pack-cover">
                            <img src="images/realistic-amndrf.jpg" alt="MatoiVanillaPack">
                        </div>
                        <h3>Пассажирский купейный вагон Аммендорф</h3>
                        <div class="pack-author">
                            <img src="images/avatars/ipv2007.png" alt="Avatar" class="author-avatar">
                            <span class="author-name">ipv2007</span>
                        </div>
                        <p>Комфортабельный вагон дальнего следования, предназначенный для перевозки пассажиров в купе дальнего следования.</p>
                        <div class="pack-stats">
                            <div class="stat-item" title="Загрузок">
                                <svg viewBox="0 0 24 24"><path d="M5 20h14v-2H5v2zM19 9h-4V3H9v6H5l7 7 7-7z"/></svg>
                                <b>0</b>
                            </div>
                            <div class="stat-item" title="Вес файла">
                                <svg viewBox="0 0 24 24"><path d="M20 6h-8l-2-2H4c-1.1 0-1.99.9-1.99 2L2 18c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-1 11H5V9h14v8z"/></svg>
                                <b>12.9 MB</b>
                            </div>
                        </div>
                        <div class="card-actions">
                            <a href="<?php echo 'download.php?file=' . rawurlencode('uploads/realistic/vagon_ammendorf.zip'); ?>" class="btn-card" style="background: white; color: black;" download>Скачать</a>
                            <a href="matoipack.php" class="btn-card" style="border: 1px solid #333; color: white;">Инфо</a>
                        </div>
                    </div>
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
    <!-- Модальные окна -->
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

    <script>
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

        window.onclick = function(event) {
            if (event.target.classList.contains('modal-overlay')) {
                event.target.classList.remove('active');
            }
            
            if (!event.target.closest('.user-menu-wrapper')) {
                const dropdown = document.getElementById('userDropdown');
                if (dropdown && dropdown.classList.contains('active')) {
                    dropdown.classList.remove('active');
                }
            }
        }
    </script>
</body>
</html>











