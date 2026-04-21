<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/csrf.php';

// 1. Подключение к БД
$db = null;
$db_available = false;
try {
    require 'db_connect.php';
    $db_available = true;
} catch (Exception $e) {
    $db_available = false;
}

// 2. Проверка авторизации
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$username = $_SESSION['user']['username'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ваши дополнения — TexelRailway</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <script src="notices.js?v=<?php echo filemtime(__DIR__ . '/notices.js'); ?>" defer></script>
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
            position: relative;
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
            gap: 16px;
            margin-bottom: 20px;
            padding-top: 15px;
            border-top: 1px solid #161616;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            color: #666;
        }

        .stat-item svg {
            width: 16px;
            height: 16px;
            fill: #444;
        }

        .stat-item b {
            color: #a1a1a1;
            font-weight: 600;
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
            border: none;
            cursor: pointer;
        }

        .empty-state { 
            text-align: center; 
            padding: 100px 0; 
            color: #666; 
            grid-column: 1 / -1; 
        }
        
        .empty-state i { 
            font-size: 64px; 
            margin-bottom: 20px; 
            color: #333; 
        }

        /* Модальное окно редактирования */
        .edit-modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.9);
            backdrop-filter: blur(5px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 3000;
            animation: fadeIn 0.3s ease;
        }
        
        .edit-modal-overlay.active {
            display: flex;
        }
        
        .edit-modal {
            background: #111;
            border: 1px solid #333;
            border-radius: 20px;
            padding: 40px;
            width: 90%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
            position: relative;
            box-shadow: 0 20px 60px rgba(0,0,0,0.7);
        }
        
        .edit-modal-close {
            position: absolute;
            top: 20px;
            right: 20px;
            background: transparent;
            border: none;
            color: #666;
            font-size: 28px;
            cursor: pointer;
            transition: 0.2s;
        }
        
        .edit-modal-close:hover {
            color: white;
            transform: rotate(90deg);
        }
        
        .edit-modal h2 {
            font-size: 28px;
            margin-bottom: 30px;
            color: white;
        }
        
        .form-group {
            margin-bottom: 24px;
        }
        
        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: #a1a1a1;
            margin-bottom: 8px;
        }
        
        .form-label.required::after {
            content: " *";
            color: #ff4d4d;
        }
        
        .form-input,
        .form-textarea {
            width: 100%;
            background: #1a1a1a;
            border: 1px solid #333;
            padding: 12px 16px;
            border-radius: 10px;
            color: white;
            font-size: 14px;
            font-family: 'Inter', sans-serif;
            outline: none;
            transition: 0.2s;
        }
        
        .form-input:focus,
        .form-textarea:focus {
            border-color: #555;
            background: #222;
        }
        
        .form-textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .form-file {
            display: block;
            width: 100%;
            padding: 12px;
            background: #1a1a1a;
            border: 2px dashed #333;
            border-radius: 10px;
            color: #666;
            cursor: pointer;
            transition: 0.2s;
        }
        
        .form-file:hover {
            border-color: #555;
            background: #222;
        }
        
        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 30px;
        }
        
        .btn-submit {
            flex: 1;
            background: white;
            color: black;
            padding: 14px;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
        }
        
        .btn-submit:hover {
            background: #e0e0e0;
        }
        
        .btn-cancel {
            flex: 1;
            background: transparent;
            color: #666;
            padding: 14px;
            border: 1px solid #333;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
        }
        
        .btn-cancel:hover {
            border-color: #555;
            color: white;
        }
        
        /* Уведомление об успехе */
        .success-notification {
            position: fixed;
            top: 80px;
            left: 50%;
            transform: translateX(-50%) translateY(-100px);
            background: #28a745;
            color: white;
            padding: 16px 32px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 600;
            box-shadow: 0 10px 30px rgba(40, 167, 69, 0.3);
            z-index: 4000;
            display: none;
            align-items: center;
            gap: 12px;
            animation: slideDown 0.4s ease forwards;
        }
        
        .success-notification.show {
            display: flex;
        }
        
        @keyframes slideDown {
            to {
                transform: translateX(-50%) translateY(0);
            }
        }

        @keyframes fadeIn { 
            from { opacity: 0; transform: translateY(-5px); } 
            to { opacity: 1; transform: translateY(0); } 
        }

        /* Navbar User Menu */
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

        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            border: 1px solid #333;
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
            
            <div class="user-menu-wrapper">
                <div class="user-menu-trigger" onclick="toggleUserMenu()">
                    <img src="<?php echo htmlspecialchars($_SESSION['user']['avatar']); ?>" alt="Avatar" class="user-avatar">
                    <span class="user-name"><?php echo htmlspecialchars($username); ?></span>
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
        </div>
    </header>

    <main style="background-color: #111111;">
        <section class="hero-catalog">
            <div class="container">
                <div class="breadcrumbs">
                    <a href="index.php">Главная</a> <span>&gt;</span> Ваши дополнения
                </div>
                <h1>Ваши дополнения</h1>
                <p class="hero-subtitle">
                    Управляйте своими дополнениями через это меню!
                </p>
            </div>
        </section>

        <section class="categories" style="padding-bottom: 100px; background-color: #111111;">
            <div class="container">
                <div class="card-grid">
                    <?php 
                    if ($db_available):
                        // Проверяем существование таблицы texel_packs
                        $tables = $db->query("SHOW TABLES LIKE 'texel_packs'")->fetchAll();
                        $texel_packs_exists = count($tables) > 0;
                        
                        $allItems = [];
                        
                        // Ищем окрасы
                        $stmt1 = $db->prepare("SELECT id, title, image_path, file_path, category, operator, description, author, 'matoi_repaints' as source_table FROM matoi_repaints WHERE author = ? ORDER BY created_at DESC");
                        $stmt1->execute([$username]);
                        $repaints = $stmt1->fetchAll(PDO::FETCH_ASSOC);
                        $allItems = array_merge($allItems, $repaints);
                        
                        // Ищем тексельные паки (только если таблица существует)
                        if ($texel_packs_exists) {
                            $stmt2 = $db->prepare("SELECT id, title, image_path, file_path, description, pack_author as author, 'texel_packs' as source_table, file_size FROM texel_packs WHERE pack_author = ? ORDER BY created_at DESC");
                            $stmt2->execute([$username]);
                            $packs = $stmt2->fetchAll(PDO::FETCH_ASSOC);
                            $allItems = array_merge($allItems, $packs);
                        }
                        
                        // Удаляем дубликаты по названию
                        $unique_items = [];
                        $seen_titles = [];
                        foreach ($allItems as $item) {
                            $title_lower = strtolower($item['title']);
                            if (!in_array($title_lower, $seen_titles)) {
                                $seen_titles[] = $title_lower;
                                $unique_items[] = $item;
                            }
                        }
                        $allItems = $unique_items;

                        if (count($allItems) > 0):
                            foreach($allItems as $row):
                    ?>
                        <div class="card">
                            <div class="pack-cover">
                                <img src="<?php echo htmlspecialchars($row['image_path']); ?>" alt="<?php echo htmlspecialchars($row['title']); ?>">
                            </div>
                            
                            <h3><?php echo htmlspecialchars($row['title']); ?></h3>
                            
                            <div class="pack-author">
                                <img src="<?php echo htmlspecialchars($_SESSION['user']['avatar']); ?>" alt="Avatar" class="author-avatar">
                                <span class="author-name"><?php echo htmlspecialchars($row['author']); ?></span>
                            </div>
                            
                            <p>
                                <?php 
                                if (!empty($row['description'])) {
                                    echo htmlspecialchars($row['description']);
                                } else if (isset($row['category'])) {
                                    echo htmlspecialchars($row['category']);
                                    if (!empty($row['operator'])) echo ", " . htmlspecialchars($row['operator']);
                                }
                                ?>
                            </p>
                            
                            <div class="card-actions">
                                <a href="<?php echo 'download.php?table=' . urlencode($row['source_table']) . '&id=' . urlencode($row['id']); ?>" class="btn-card" style="background: white; color: black;" download>
                                    <i class="ph ph-download-simple"></i> Скачать
                                </a>
                                <button onclick="openEditModal(<?php echo $row['id']; ?>, '<?php echo $row['source_table']; ?>', '<?php echo htmlspecialchars($row['title'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['description'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($row['category'] ?? '', ENT_QUOTES); ?>')" class="btn-card" style="background: transparent; border: 1px solid #333; color: white;">
                                    <i class="ph ph-pencil-simple"></i> Изменить
                                </button>
                                <form action="delete-add.php" method="POST" style="flex:1;" onsubmit="return confirm('Вы уверены, что хотите удалить это дополнение?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                    <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                    <input type="hidden" name="table" value="<?= $row['source_table'] ?>">
                                    <button type="submit" class="btn-card" style="background: transparent; border: 1px solid #ff4d4d; color: #ff4d4d; width: 100%;">
                                        <i class="ph ph-trash"></i> Удалить
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php 
                            endforeach;
                        else: 
                    ?>
                        <div class="empty-state">
                            <i class="ph ph-folder-open"></i>
                            <p>У вас еще нет опубликованных дополнений.<br>Убедитесь, что в базе данных в поле <b>author</b> или <b>pack_author</b> указан ваш ник: <b><?php echo $username; ?></b></p>
                        </div>
                    <?php 
                        endif;
                    else:
                    ?>
                        <div class="empty-state" style="color: #ff4d4d;">
                            <i class="ph ph-warning"></i>
                            <p>Ошибка подключения к базе данных. Проверьте XAMPP.</p>
                        </div>
                    <?php endif; ?>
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

    <!-- Уведомление об успехе -->
    <div class="success-notification" id="successNotification">
        <i class="ph-fill ph-check-circle" style="font-size: 24px;"></i>
        <span>Обновление успешно выполнено!</span>
    </div>

    <!-- Модальное окно редактирования -->
    <div class="edit-modal-overlay" id="editModal">
        <div class="edit-modal">
            <button class="edit-modal-close" onclick="closeEditModal()">×</button>
            <h2>Редактирование дополнения</h2>
            
            <form id="editForm" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" id="edit_id" name="id">
                <input type="hidden" id="edit_table" name="table">
                
                <div class="form-group">
                    <label class="form-label required">Название</label>
                    <input type="text" id="edit_title" name="title" class="form-input" placeholder="Введите название дополнения" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Описание</label>
                    <textarea id="edit_description" name="description" class="form-textarea" placeholder="Опишите ваше дополнение"></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Теги / Категория</label>
                    <input type="text" id="edit_category" name="category" class="form-input" placeholder="Например: грузовые вагоны, ЮКЖД">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Новый файл для скачивания (необязательно)</label>
                    <input type="file" id="edit_file" name="new_file" class="form-file" accept=".zip,.rar">
                    <small style="color: #666; font-size: 12px; margin-top: 8px; display: block;">Оставьте пустым, если не хотите менять файл</small>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-submit">Обновить</button>
                    <button type="button" class="btn-cancel" onclick="closeEditModal()">Отмена</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function toggleUserMenu() {
            const dropdown = document.getElementById('userDropdown');
            if (dropdown) dropdown.classList.toggle('active');
        }

        function openEditModal(id, table, title, description, category) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_table').value = table;
            document.getElementById('edit_title').value = title;
            document.getElementById('edit_description').value = description || '';
            document.getElementById('edit_category').value = category || '';
            document.getElementById('editModal').classList.add('active');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.remove('active');
            document.getElementById('editForm').reset();
        }

        function showSuccess(message) {
            if (window.notify) notify('success', message || 'Успешно!');
        }

        function showError(message) {
            if (window.notify) notify('error', message || 'Ошибка');
        }

        // Обработка отправки формы
        document.getElementById('editForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const submitBtn = this.querySelector('.btn-submit');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Обновление...';
            
            try {
                const response = await fetch('update-add.php', {
                    method: 'POST',
                    body: formData
                });
                
                // Проверяем, что ответ пришел
                if (!response.ok) {
                    throw new Error('Ошибка сервера: ' + response.status);
                }
                
                const result = await response.json();
                
                if (result.success) {
                    closeEditModal();
                    showSuccess(result.message || 'Успешно!');
                    
                    // Перезагружаем страницу через 1 секунду
                    setTimeout(() => location.reload(), 800);
                } else {
                    showError(result.message || 'Неизвестная ошибка');
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Обновить';
                }
            } catch (error) {
                console.error('Детали ошибки:', error);
                showError('Ошибка соединения');
                submitBtn.disabled = false;
                submitBtn.textContent = 'Обновить';
            }
        });

        window.onclick = function(e) {
            if (!e.target.closest('.user-menu-wrapper')) {
                document.getElementById('userDropdown')?.classList.remove('active');
            }
            if (e.target.classList.contains('edit-modal-overlay')) {
                closeEditModal();
            }
        }
        
        // Проверка успешного обновления из URL
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('updated') === 'success') {
            showSuccess('Успешно!');
            // Очищаем URL
            window.history.replaceState({}, document.title, window.location.pathname);
        }
    </script>
</body>
</html>

