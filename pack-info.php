<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/csrf.php';
require 'db_connect.php';

// Получаем ID и тип пака
$pack_id = (int)($_GET['id'] ?? 0);
$pack_type = $_GET['type'] ?? 'texel'; // texel, voxel, realistic
$table_map = ['texel' => 'texel_packs', 'voxel' => 'voxel_packs', 'realistic' => 'texel_packs'];
$table = $table_map[$pack_type] ?? 'texel_packs';

// Получаем пак
$stmt = $db->prepare("SELECT * FROM {$table} WHERE id = ?");
$stmt->execute([$pack_id]);
$pack = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$pack) {
    header("Location: index.php");
    exit;
}

// Увеличиваем счетчик просмотров
$db->prepare("UPDATE {$table} SET views = views + 1 WHERE id = ?")->execute([$pack_id]);

// Получаем комментарии
$comments = [];
$stmt = $db->prepare("SELECT pc.*, u.username, u.avatar FROM pack_comments pc 
                      LEFT JOIN users u ON pc.user_id = u.id 
                      WHERE pc.pack_id = ? AND pc.pack_table = ? 
                      ORDER BY pc.created_at DESC");
$stmt->execute([$pack_id, $table]);
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Обработка добавления комментария
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
    verify_csrf_token($_POST['csrf_token'] ?? '');
    
    if (!isset($_SESSION['user'])) {
        flash_add('error', 'Войдите в аккаунт для комментария');
        header("Location: pack-info.php?id={$pack_id}&type={$pack_type}");
        exit;
    }

    $comment_text = trim($_POST['comment'] ?? '');
    if (strlen($comment_text) < 3 || strlen($comment_text) > 500) {
        flash_add('error', 'Комментарий должен быть от 3 до 500 символов');
        header("Location: pack-info.php?id={$pack_id}&type={$pack_type}");
        exit;
    }

    $stmt = $db->prepare("INSERT INTO pack_comments (pack_id, pack_table, user_id, comment_text, created_at) 
                          VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([$pack_id, $table, $_SESSION['user']['id'], $comment_text]);
    
    flash_add('success', 'Комментарий добавлен');
    header("Location: pack-info.php?id={$pack_id}&type={$pack_type}");
    exit;
}

// Получаем галерею
$gallery = json_decode($pack['gallery'] ?? '[]', true);
$cover = $pack['image_path'] ?? 'uploads/repaints/default.jpg';
if (is_array($gallery) && !empty($gallery)) {
    $cover = $gallery[0];
}

// Получаем авторов
$authors = [];
if (!empty($pack['pack_authors'])) {
    $authors = array_map('trim', explode(',', $pack['pack_authors']));
} elseif (!empty($pack['pack_author'])) {
    $authors = [$pack['pack_author']];
}

$flash_messages = function_exists('flash_get_all') ? flash_get_all() : [];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pack['title']); ?> — TexelRailway</title>
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <script src="notices.js?v=<?php echo filemtime(__DIR__ . '/notices.js'); ?>" defer></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        .pack-hero {
            background: linear-gradient(135deg, rgba(0,0,0,0.5), rgba(0,0,0,0.8)), 
                        url('<?php echo htmlspecialchars($cover); ?>');
            background-size: cover;
            background-position: center;
            padding: 120px 0 80px;
            text-align: center;
            color: white;
            margin-top: 60px;
        }

        .pack-container { max-width: 1100px; margin: 0 auto; display: grid; grid-template-columns: 2fr 1fr; gap: 40px; padding: 60px 24px; }

        .gallery-main { width: 100%; aspect-ratio: 16/9; background: #000; border-radius: 12px; overflow: hidden; border: 1px solid #222; margin-bottom: 20px; }
        .gallery-main img { width: 100%; height: 100%; object-fit: contain; }

        .gallery-thumbs { display: flex; gap: 10px; overflow-x: auto; padding-bottom: 10px; }
        .gallery-thumb { width: 80px; height: 60px; border-radius: 6px; cursor: pointer; border: 2px solid transparent; object-fit: cover; transition: 0.2s; opacity: 0.6; }
        .gallery-thumb:hover, .gallery-thumb.active { opacity: 1; border-color: white; }

        .pack-info { display: flex; flex-direction: column; gap: 20px; }
        .pack-info h1 { font-size: 40px; margin: 0; color: white; }
        .pack-meta { color: #888; font-size: 14px; }
        .authors { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px; }
        .author-badge { background: #222; padding: 6px 12px; border-radius: 6px; font-size: 13px; }

        .pack-desc { color: #ccc; line-height: 1.6; margin-bottom: 20px; }
        .pack-stats { display: flex; gap: 20px; padding: 20px; background: #181818; border-radius: 10px; border: 1px solid #222; }
        .stat { flex: 1; }
        .stat-value { font-size: 24px; font-weight: 700; color: white; }
        .stat-label { font-size: 12px; color: #666; text-transform: uppercase; }

        .btn-download-main {
            width: 100%;
            background: white;
            color: black;
            padding: 14px;
            border-radius: 10px;
            font-weight: 700;
            text-align: center;
            text-decoration: none;
            margin-bottom: 10px;
            transition: 0.2s;
        }
        .btn-download-main:hover { opacity: 0.9; }

        .comments-section { margin-top: 60px; max-width: 100%; }
        .comments-header { font-size: 24px; font-weight: 700; margin-bottom: 30px; color: white; }
        .comment { background: #181818; padding: 20px; border-radius: 10px; border: 1px solid #222; margin-bottom: 15px; }
        .comment-author { font-weight: 600; color: white; margin-bottom: 5px; }
        .comment-date { font-size: 12px; color: #666; }
        .comment-text { color: #ccc; margin-top: 10px; line-height: 1.6; }

        .comment-form { background: #181818; padding: 20px; border-radius: 10px; border: 1px solid #222; margin-bottom: 30px; }
        .comment-form textarea { width: 100%; background: #1a1a1a; border: 1px solid #222; padding: 12px; border-radius: 6px; color: white; resize: vertical; font-family: var(--font-base); }
        .comment-form button { background: white; color: black; padding: 10px 20px; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; margin-top: 10px; }

        .versions { margin-top: 40px; }
        .version-item { background: #181818; padding: 15px; border-radius: 8px; border: 1px solid #222; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
        .version-info { flex: 1; }
        .version-name { font-weight: 600; color: white; }
        .version-date { font-size: 12px; color: #666; }
        .version-badge { background: #222; padding: 4px 10px; border-radius: 4px; font-size: 11px; margin-right: 10px; }

        @media (max-width: 900px) {
            .pack-container { grid-template-columns: 1fr; }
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
            <a href="texelpack.php">Паки</a>
        </nav>
        <?php if(isset($_SESSION['user'])): ?>
            <div class="user-menu-wrapper">
                <div class="user-menu-trigger" onclick="toggleUserMenu()">
                    <img src="<?php echo htmlspecialchars($_SESSION['user']['avatar']); ?>" alt="Avatar" class="user-avatar">
                    <span class="user-name"><?php echo htmlspecialchars($_SESSION['user']['username']); ?></span>
                </div>
                <div class="user-dropdown" id="userDropdown">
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
    <div class="pack-hero">
        <div class="container">
            <div class="breadcrumbs" style="margin-bottom: 20px; text-align: left;">
                <a href="index.php" style="color: #aaa;">Главная</a> / 
                <a href="texelpack.php" style="color: #aaa;">Паки</a> / 
                <span style="color: #fff;"><?php echo htmlspecialchars($pack['title']); ?></span>
            </div>
            <h1 style="margin-bottom: 10px; font-size: 48px;"><?php echo htmlspecialchars($pack['title']); ?></h1>
            <p style="color: #aaa;">Последнее обновление: <?php echo date('d.m.Y', strtotime($pack['created_at'])); ?></p>
        </div>
    </div>

    <div class="pack-container">
        <!-- Left: Gallery & Info -->
        <div>
            <div class="gallery-main">
                <img id="mainImage" src="<?php echo htmlspecialchars($cover); ?>" alt="Preview">
            </div>
            <div class="gallery-thumbs">
                <?php foreach($gallery as $idx => $img): ?>
                    <img src="<?php echo htmlspecialchars($img); ?>" class="gallery-thumb <?php echo $idx === 0 ? 'active' : ''; ?>" 
                         onclick="changeImage(this)">
                <?php endforeach; ?>
            </div>

            <div class="pack-stats">
                <div class="stat">
                    <div class="stat-value"><?php echo number_format($pack['views'] ?? 0); ?></div>
                    <div class="stat-label">Просмотров</div>
                </div>
                <div class="stat">
                    <div class="stat-value"><?php echo number_format($pack['downloads'] ?? 0); ?></div>
                    <div class="stat-label">Скачиваний</div>
                </div>
                <div class="stat">
                    <div class="stat-value"><?php echo count($comments); ?></div>
                    <div class="stat-label">Комментариев</div>
                </div>
            </div>
        </div>

        <!-- Right: Details -->
        <div class="pack-info">
            <div>
                <h3 style="color: #aaa; font-size: 13px; text-transform: uppercase; margin-bottom: 10px;">Авторы</h3>
                <div class="authors">
                    <?php foreach($authors as $author): ?>
                        <div class="author-badge"><?php echo htmlspecialchars($author); ?></div>
                    <?php endforeach; ?>
                </div>
            </div>

            <p class="pack-desc"><?php echo htmlspecialchars($pack['description'] ?? ''); ?></p>

            <a href="<?php echo 'download.php?table=' . urlencode($table) . '&id=' . urlencode($pack_id); ?>" class="btn-download-main">
                <i class="ph ph-download"></i> Скачать последнюю версию
            </a>

            <div style="background: #181818; padding: 15px; border-radius: 8px; border: 1px solid #222; font-size: 13px; color: #888;">
                <strong style="color: #fff;">Требования:</strong><br>
                Minecraft 1.12.2<br>
                Immersive Railroading
            </div>
        </div>
    </div>

    <!-- Comments Section -->
    <div class="comments-section container">
        <div class="comments-header">
            <i class="ph ph-chat-dots"></i> Комментарии (<?php echo count($comments); ?>)
        </div>

        <?php if(isset($_SESSION['user'])): ?>
            <div class="comment-form">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="add_comment" value="1">
                    <textarea name="comment" placeholder="Ваш комментарий..." rows="4" required></textarea>
                    <button type="submit">Отправить</button>
                </form>
            </div>
        <?php else: ?>
            <div style="background: #222; padding: 20px; border-radius: 10px; text-align: center; margin-bottom: 30px; color: #ccc;">
                <p>Войдите в аккаунт для добавления комментария</p>
                <button class="btn-login" onclick="openModal('loginModal')" style="margin-top: 10px;">Войти</button>
            </div>
        <?php endif; ?>

        <?php if(empty($comments)): ?>
            <div style="text-align: center; color: #666; padding: 40px 0;">
                Комментариев пока нет
            </div>
        <?php else: ?>
            <?php foreach($comments as $comment): ?>
                <div class="comment">
                    <div style="display: flex; gap: 10px; margin-bottom: 10px;">
                        <img src="<?php echo htmlspecialchars($comment['avatar'] ?? 'images/avatar.png'); ?>" 
                             style="width: 32px; height: 32px; border-radius: 50%; object-fit: cover;">
                        <div>
                            <div class="comment-author"><?php echo htmlspecialchars($comment['username'] ?? 'Аноним'); ?></div>
                            <div class="comment-date"><?php echo date('d.m.Y H:i', strtotime($comment['created_at'])); ?></div>
                        </div>
                    </div>
                    <div class="comment-text"><?php echo htmlspecialchars($comment['comment_text']); ?></div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>

<footer>
    <div class="container">
        <div class="footer-bottom">
            <p>© 2026 TexelRailway Team.</p>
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
    </div>
</div>

<script>
    function changeImage(thumb) {
        document.querySelectorAll('.gallery-thumb').forEach(t => t.classList.remove('active'));
        thumb.classList.add('active');
        document.getElementById('mainImage').src = thumb.src;
    }

    function openModal(id) { document.getElementById(id).classList.add('active'); }
    function closeModal(id) { document.getElementById(id).classList.remove('active'); }
    function toggleUserMenu() { 
        const dd = document.getElementById('userDropdown');
        if (dd) dd.classList.toggle('active');
    }

    document.addEventListener('DOMContentLoaded', function() {
        const flashes = <?php echo json_encode($flash_messages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
        if (window.notify && Array.isArray(flashes)) {
            flashes.forEach((f) => notify(f.type, f.message));
        }
    });
</script>
</body>
</html>
