<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/csrf.php';

// 1. ПРОВЕРКА ДОСТУПА
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] !== 'admin' && $_SESSION['user']['role'] !== 'moderator')) {
    die("Доступ запрещен.");
}

try {
    require 'db_connect.php';

    // ПОЛУЧАЕМ ВСЕ ДАННЫЕ СРАЗУ
    
    // А. Статистика
    $stats_repaints = $db->query("SELECT COUNT(*) as c, IFNULL(SUM(views),0) as v, IFNULL(SUM(downloads),0) as d FROM matoi_repaints")->fetch(PDO::FETCH_ASSOC);
    
    // Check if texel_packs exists + columns
    $texel_packs_exists = count($db->query("SHOW TABLES LIKE 'texel_packs'")->fetchAll()) > 0;
    $has_pack_views = false;
    $has_pack_downloads = false;
    $has_pack_category = false;
    if ($texel_packs_exists) {
        $cols = $db->query("SHOW COLUMNS FROM texel_packs")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($cols as $col) {
            if (!empty($col['Field']) && $col['Field'] === 'views') {
                $has_pack_views = true;
            }
            if (!empty($col['Field']) && $col['Field'] === 'downloads') {
                $has_pack_downloads = true;
            }
            if (!empty($col['Field']) && $col['Field'] === 'category') {
                $has_pack_category = true;
            }
        }
    }
    
    $stats_packs = ['c' => 0, 'v' => 0, 'd' => 0];
    if ($texel_packs_exists) {
        $select = "COUNT(*) as c";
        if ($has_pack_views) { $select .= ", IFNULL(SUM(views),0) as v"; }
        if ($has_pack_downloads) { $select .= ", IFNULL(SUM(downloads),0) as d"; }
        $stats_packs = $db->query("SELECT {$select} FROM texel_packs")->fetch(PDO::FETCH_ASSOC);
    }

    $stats = [
        'total_items' => $stats_repaints['c'] + ($stats_packs['c'] ?? 0),
        'v' => $stats_repaints['v'] + ($stats_packs['v'] ?? 0),
        'd' => $stats_repaints['d'] + ($stats_packs['d'] ?? 0)
    ];

    // Site-wide totals
    $site_total_views = 0;
    $site_total_downloads = 0;
    $site_views_has_data = false;
    $site_downloads_has_data = false;
    try {
        if (function_exists('ensure_site_visits_table')) {
            ensure_site_visits_table($db);
        }
        $q = $db->query("SELECT COUNT(*) as c, IFNULL(SUM(visits), 0) as s FROM site_visits");
        if ($q) {
            $row = $q->fetch(PDO::FETCH_ASSOC);
            $site_views_has_data = ((int)($row['c'] ?? 0)) > 0;
            $site_total_views = (int)($row['s'] ?? 0);
        }
    } catch (Exception $e) {
        $site_total_views = 0;
        $site_views_has_data = false;
    }
    try {
        if (function_exists('ensure_site_downloads_table')) {
            ensure_site_downloads_table($db);
        }
        $q = $db->query("SELECT COUNT(*) as c, IFNULL(SUM(downloads), 0) as s FROM site_downloads");
        if ($q) {
            $row = $q->fetch(PDO::FETCH_ASSOC);
            $site_downloads_has_data = ((int)($row['c'] ?? 0)) > 0;
            $site_total_downloads = (int)($row['s'] ?? 0);
        }
    } catch (Exception $e) {
        $site_total_downloads = 0;
        $site_downloads_has_data = false;
    }

    // Prefer site-wide counters when they exist, otherwise keep content counters.
    if ($site_views_has_data) {
        $stats['v'] = $site_total_views;
    }
    if ($site_downloads_has_data) {
        $stats['d'] = $site_total_downloads;
    }

    // Б. Контент
    $repaints = $db->query("SELECT id, title, category, description, views, downloads, created_at, image_path, 'matoi_repaints' as source_table FROM matoi_repaints")->fetchAll(PDO::FETCH_ASSOC);
    
    $packs = [];
    if ($texel_packs_exists) {
        $pack_views_select = $has_pack_views ? "views" : "0 as views";
        $pack_downloads_select = $has_pack_downloads ? "downloads" : "0 as downloads";
        $pack_category_select = $has_pack_category ? "category" : "'Пак' as category";
        $packs = $db->query("SELECT id, title, {$pack_category_select}, description, {$pack_views_select}, {$pack_downloads_select}, created_at, image_path, 'texel_packs' as source_table FROM texel_packs")->fetchAll(PDO::FETCH_ASSOC);
    }
    
    $content = array_merge($repaints, $packs);
    usort($content, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });

    // В. Пользователи (не тащим пароль/лишние поля в HTML)
    $users = $db->query("SELECT id, username, email, discord_id, avatar, role, created_at FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

    // Список авторов и юзеров для подсказок в форме добавления
    $author_suggestions = [];
    try {
        $author_suggestions = $db->query("
            SELECT DISTINCT author AS name FROM matoi_repaints
            UNION
            SELECT DISTINCT pack_author AS name FROM texel_packs
        ")->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) {
        $author_suggestions = [];
    }

    $usernames_suggestions = [];
    try {
        $usernames_suggestions = $db->query("SELECT username FROM users ORDER BY username ASC")->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) {
        $usernames_suggestions = [];
    }

    // Г. Посещаемость (365 дней)
    $vis_dates = [];
    $vis_counts = [];
    $vis_days = 365;
    try {
        $vis_q = $db->query("SELECT DATE(created_at) as d, SUM(visits) as c FROM site_visits WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 365 DAY) GROUP BY DATE(created_at) ORDER BY DATE(created_at) ASC");
        $rows = $vis_q ? $vis_q->fetchAll(PDO::FETCH_ASSOC) : [];
        $map = [];
        foreach ($rows as $r) { $map[$r['d']] = (int)$r['c']; }
        for ($i = $vis_days - 1; $i >= 0; $i--) {
            $dt = date('Y-m-d', strtotime("-{$i} days"));
            $vis_dates[] = $dt;
            $vis_counts[] = $map[$dt] ?? 0;
        }
    } catch (Exception $e) {
        for ($i = $vis_days - 1; $i >= 0; $i--) {
            $vis_dates[] = date('Y-m-d', strtotime("-{$i} days"));
            $vis_counts[] = 0;
        }
    }
    $vis_labels = array_map(function($d){ return date('d.m', strtotime($d)); }, $vis_dates);
    $vis_range_max = max(1, count($vis_labels));
    $vis_range_default = min(7, $vis_range_max);
    $vis_today = $vis_counts[count($vis_counts) - 1] ?? 0;
    $vis_yesterday = $vis_counts[count($vis_counts) - 2] ?? 0;
    $vis_change_pct = null;
    if ($vis_yesterday > 0) {
        $vis_change_pct = round((($vis_today - $vis_yesterday) / $vis_yesterday) * 100, 2);
    }

    // Д. Статистика по пользователям
    $user_stats = $db->query("SELECT COUNT(*) as total_users, SUM(CASE WHEN role='admin' THEN 1 ELSE 0 END) as admins, SUM(CASE WHEN role='moderator' THEN 1 ELSE 0 END) as mods FROM users")->fetch(PDO::FETCH_ASSOC);

    // Е. Распределение файлов
    $category_stats = $db->query("SELECT category, COUNT(*) as count FROM matoi_repaints GROUP BY category")->fetchAll(PDO::FETCH_ASSOC);
    $cat_labels = [];
    $cat_counts = [];
    foreach ($category_stats as $cat) {
        $cat_labels[] = $cat['category'];
        $cat_counts[] = (int)$cat['count'];
    }
    if ($texel_packs_exists && ($stats_packs['c'] ?? 0) > 0) {
        $cat_labels[] = 'Packs';
        $cat_counts[] = (int)$stats_packs['c'];
    }

    // Ж. Логи действий
    $action_logs = [];
    try {
        $action_logs = $db->query("SELECT * FROM action_logs ORDER BY created_at DESC LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $action_logs = [];
    }

} catch (PDOException $e) {
    die("Ошибка БД: " . $e->getMessage());
}

$flash_messages = function_exists('flash_get_all') ? flash_get_all() : [];

function format_category_label(?string $category): string {
    $category = trim((string)$category);
    if ($category === '') {
        return 'Без категории';
    }
    $map = [
        'Texel Pack' => 'Тексельный пак',
        'Тексельный пак' => 'Тексельный пак',
        'Texel Repaint' => 'Тексельный окрас',
        'Тексельный окрас' => 'Тексельный окрас',
        'Realistic Pack' => 'Реалистичный пак',
        'Реалистичный пак' => 'Реалистичный пак',
        'Realistic Repaint' => 'Реалистичный окрас',
        'Реалистичный окрас' => 'Реалистичный окрас',
        'Voxel Pack' => 'Воксельный пак',
        'Воксельный пак' => 'Воксельный пак',
        'Voxel Repaint' => 'Воксельный окрас',
        'Воксельный окрас' => 'Воксельный окрас',
        'Pack' => 'Ресурс-пак'
    ];
    return $map[$category] ?? $category;
}

function json_for_js($value, int $flags = 0, string $fallback = 'null'): string {
    $json_flags = $flags | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $json_flags |= JSON_INVALID_UTF8_SUBSTITUTE;
    }
    $encoded = json_encode($value, $json_flags);
    return $encoded !== false ? $encoded : $fallback;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel</title>
    <link rel="stylesheet" href="admin-style.css?v=<?php echo filemtime(__DIR__ . '/admin-style.css'); ?>">
    <script src="notices.js?v=<?php echo filemtime(__DIR__ . '/notices.js'); ?>" defer></script>
    <script src="https://unpkg.com/@phosphor-icons/web"></script>
    <style>
        /* Calendar Styles */
        .calendar-wrapper {
            background: var(--bg-card);
            padding: 24px;
            border-radius: 16px;
            border: 1px solid var(--border);
        }
        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 10px;
            text-align: center;
        }
        .calendar-day-name {
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 10px;
        }
        .calendar-day {
            padding: 10px;
            border-radius: 8px;
            background: #222;
            color: var(--text-muted);
            min-height: 80px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            border: 1px solid transparent;
        }
        .calendar-day.today {
            border-color: #ef4444;
            color: #fff;
            background: rgba(239, 68, 68, 0.1);
        }
        .calendar-day.weekend {
            background: #2a2a2a;
        }
        .calendar-date {
            font-weight: 700;
            font-size: 14px;
        }

        /* Visits Chart Card */
        .visits-card {
            background: #161616;
            border-radius: 16px;
            padding: 20px;
            border: 1px solid #262626;
        }
        .visits-price {
            font-size: 32px;
            font-weight: 800;
            color: #fff;
        }
        .visits-change {
            color: #ef4444;
            margin-bottom: 10px;
            font-size: 13px;
        }
        .visits-change.positive {
            color: #22c55e;
        }
        .visits-range {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 15px;
        }
        .visits-range-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            color: #a1a1aa;
            font-size: 12px;
        }
        .visits-range input[type="range"] {
            -webkit-appearance: none;
            width: 100%;
            height: 6px;
            border-radius: 999px;
            background: #262626;
            outline: none;
        }
        .visits-range input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: none;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #ef4444;
            border: 2px solid #111;
            cursor: pointer;
        }
        .visits-range input[type="range"]::-moz-range-thumb {
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #ef4444;
            border: 2px solid #111;
            cursor: pointer;
        }
    </style>
</head>
<body>

    <aside class="sidebar">
        <!-- 1. Header: Logo + Profile -->
        <div class="sidebar-header">
            <div class="logo">
                <img src="images/texel_logo.png" style="width: 32px; height: 32px; border-radius: 8px; object-fit: cover;" alt="Logo"> <span>Texel</span>
            </div>
        </div>

        <!-- 2. Search -->
        <div class="sidebar-search">
            <i class="ph ph-magnifying-glass"></i>
            <input type="text" placeholder="Search">
        </div>

        <!-- 3. Navigation -->
        <ul class="nav-menu">
            <li>
                <a href="admin.php?tab=dashboard" onclick="if (typeof switchTab === 'function') { switchTab('dashboard'); return false; }" id="nav-dashboard" class="nav-link active">
                    <i class="ph ph-squares-four"></i> Dashboard
                </a>
            </li>
            <li>
                <a href="admin.php?tab=add-file" onclick="if (typeof switchTab === 'function') { switchTab('add-file'); return false; }" id="nav-add-file" class="nav-link">
                    <i class="ph ph-plus-circle"></i> Add File
                </a>
            </li>
            <li>
                <a href="admin.php?tab=users" onclick="if (typeof switchTab === 'function') { switchTab('users'); return false; }" id="nav-users" class="nav-link">
                    <i class="ph ph-users"></i> Users
                </a>
            </li>
            <li>
                <a href="admin.php?tab=news" onclick="if (typeof switchTab === 'function') { switchTab('news'); return false; }" id="nav-news" class="nav-link">
                    <i class="ph ph-newspaper"></i> News
                </a>
            </li>
            <li>
                <a href="admin.php?tab=logs" onclick="if (typeof switchTab === 'function') { switchTab('logs'); return false; }" id="nav-logs" class="nav-link">
                    <i class="ph ph-clock-counter-clockwise"></i> Logs
                </a>
            </li>
            <li>
                <a href="admin.php?tab=calendar" onclick="if (typeof switchTab === 'function') { switchTab('calendar'); return false; }" id="nav-calendar" class="nav-link">
                    <i class="ph ph-calendar-blank"></i> Calendar
                </a>
            </li>
        </ul>

        <!-- 4. User Profile Card (Replaces System Status) -->
        <div class="upgrade-card" style="text-align: center; margin-top: auto;">
            <img src="<?php echo htmlspecialchars($_SESSION['user']['avatar'] ?? 'uploads/avatars/default.png', ENT_QUOTES); ?>" style="width: 48px; height: 48px; border-radius: 50%; margin-bottom: 10px; object-fit: cover;">
            <h4 style="margin-bottom: 5px; color: var(--text-primary);"><?php echo htmlspecialchars($_SESSION['user']['username'] ?? 'User'); ?></h4>
            <a href="index.php" class="upgrade-btn">Exit to index.php</a>
        </div>
    </aside>

    <main class="main-content">
        
        <!-- ============== ДАШБОРД ============== -->
        <div id="view-dashboard">
            <div class="breadcrumb">
                <span>Project</span> / <span class="current">Finance Dashboard</span>
            </div>

            <div class="content-header">
                <div class="content-title-icon"><i class="ph-fill ph-folder-open"></i></div>
                <h1>Overview Dashboard</h1>
            </div>

            <!-- Fake Tabs inside content (Visual only) -->
            <div class="view-tabs">
                <div class="view-tab active" data-dashboard-view="kanban"><i class="ph ph-kanban"></i> Kanban</div>
                <div class="view-tab" data-dashboard-view="list"><i class="ph ph-list-dashes"></i> List</div>
                <div class="view-tab" data-dashboard-view="timeline"><i class="ph ph-chart-bar"></i> Timeline</div>
            </div>

            <div id="dashboard-kanban">

            <!-- Core Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-info">
                        <div class="label">Total Items</div>
                        <div class="value"><?php echo $stats['total_items']; ?></div>
                    </div>
                    <div class="stat-icon"><i class="ph ph-folder-notch"></i></div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <div class="label">Total Views</div>
                        <div class="value"><?php echo number_format($stats['v']); ?></div>
                    </div>
                    <div class="stat-icon"><i class="ph ph-eye"></i></div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <div class="label">Downloads</div>
                        <div class="value"><?php echo number_format($stats['d']); ?></div>
                    </div>
                    <div class="stat-icon"><i class="ph ph-download-simple"></i></div>
                </div>
                <div class="stat-card">
                    <div class="stat-info">
                        <div class="label">Users</div>
                        <div class="value"><?php echo $user_stats['total_users']; ?></div>
                    </div>
                    <div class="stat-icon"><i class="ph ph-users"></i></div>
                </div>
            </div>

            <!-- Charts Row -->
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px; margin-bottom: 30px;">
                <div class="visits-card">
                    <div class="section-header" style="padding:0; margin-bottom:12px;">
                        <h3>Посещаемость сайта</h3>
                    </div>
                    <div class="visits-price"><?php echo number_format($vis_today); ?></div>
                    <?php if ($vis_change_pct !== null): ?>
                        <div class="visits-change <?php echo $vis_change_pct >= 0 ? 'positive' : ''; ?>">
                            <?php echo ($vis_change_pct >= 0 ? '+' : '') . $vis_change_pct; ?>% vs вчера
                        </div>
                    <?php else: ?>
                        <div class="visits-change">Нет данных для сравнения</div>
                    <?php endif; ?>

                    <div class="visits-range">
                        <div class="visits-range-top">
                            <span>Диапазон: <strong id="visitsRangeLabel"><?php echo $vis_range_default; ?> дней</strong></span>
                            <span>Макс: <?php echo $vis_range_max; ?> дн.</span>
                        </div>
                        <input type="range" id="visitsRange" min="1" max="<?php echo $vis_range_max; ?>" value="<?php echo $vis_range_default; ?>" step="1">
                    </div>

                    <div style="position: relative; height: 300px;">
                        <canvas id="visitsChart"></canvas>
                    </div>
                </div>
                <div class="section-card chart-container">
                    <div class="section-header"><h3>Categories</h3></div>
                    <div style="position: relative; height: 250px;">
                        <canvas id="categoryChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Recent Files Table -->
            <div class="section-card">
                <div class="section-header"><h3>Recent Uploads</h3></div>
                <table class="data-table">
                    <thead><tr><th>File</th><th>Metrics</th><th>Date</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php foreach(array_slice($content, 0, 5) as $post): ?>
                        <tr>
                            <td style="display: flex; align-items: center; gap: 12px;">
                                <img src="<?php echo htmlspecialchars($post['image_path']); ?>" style="width: 40px; height: 40px; border-radius: 6px; object-fit: cover;">
                                <div>
                                    <div style="font-weight:600; color:var(--text-primary);"><?php echo htmlspecialchars($post['title']); ?></div>
                                    <div style="font-size:12px; color:var(--text-muted);"><?php echo htmlspecialchars(format_category_label($post['category'])); ?></div>
                                </div>
                            </td>
                            <td>
                                <span style="margin-right:10px; color:var(--text-muted); font-size:13px;"><i class="ph ph-eye"></i> <?php echo $post['views']; ?></span>
                                <span style="color:var(--text-muted); font-size:13px;"><i class="ph ph-download"></i> <?php echo $post['downloads']; ?></span>
                            </td>
                            <td style="color:var(--text-muted);"><?php echo date('d.m.Y', strtotime($post['created_at'])); ?></td>
                            <td>
                                <button type="button" title="Edit" onclick="openEditContentModal(<?php echo $post['id']; ?>, '<?php echo $post['source_table']; ?>', '<?php echo htmlspecialchars($post['title'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($post['description'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($post['category'] ?? '', ENT_QUOTES); ?>')" class="btn-icon">
                                    <i class="ph ph-pencil-simple"></i>
                                </button>
                                <form action="admin_handler.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="delete_content">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                    <input type="hidden" name="id" value="<?php echo $post['id']; ?>">
                                    <input type="hidden" name="table" value="<?php echo $post['source_table']; ?>">
                                    <button type="submit" class="btn-icon" title="Delete" style="color:#ef4444;" onclick="return confirm('Delete?')">
                                        <i class="ph ph-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            </div><!-- /#dashboard-kanban -->

            <div id="dashboard-list" class="d-none">
                <div class="section-card">
                    <div class="section-header"><h3>All Content</h3></div>
                    <table class="data-table">
                        <thead><tr><th>File</th><th>Metrics</th><th>Date</th><th>Actions</th></tr></thead>
                        <tbody>
                            <?php foreach($content as $post): ?>
                            <tr>
                                <td style="display: flex; align-items: center; gap: 12px;">
                                    <img src="<?php echo htmlspecialchars($post['image_path']); ?>" style="width: 40px; height: 40px; border-radius: 6px; object-fit: cover;">
                                    <div>
                                        <div style="font-weight:600; color:var(--text-primary);"><?php echo htmlspecialchars($post['title']); ?></div>
                                        <div style="font-size:12px; color:var(--text-muted);">
                                            <?php echo htmlspecialchars(format_category_label($post['category'])); ?> · <?php echo htmlspecialchars($post['source_table']); ?>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span style="margin-right:10px; color:var(--text-muted); font-size:13px;"><i class="ph ph-eye"></i> <?php echo $post['views']; ?></span>
                                    <span style="color:var(--text-muted); font-size:13px;"><i class="ph ph-download"></i> <?php echo $post['downloads']; ?></span>
                                </td>
                                <td style="color:var(--text-muted);"><?php echo date('d.m.Y', strtotime($post['created_at'])); ?></td>
                                <td>
                                    <button type="button" title="Edit" onclick="openEditContentModal(<?php echo $post['id']; ?>, '<?php echo $post['source_table']; ?>', '<?php echo htmlspecialchars($post['title'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($post['description'] ?? '', ENT_QUOTES); ?>', '<?php echo htmlspecialchars($post['category'] ?? '', ENT_QUOTES); ?>')" class="btn-icon">
                                        <i class="ph ph-pencil-simple"></i>
                                    </button>
                                    <form action="admin_handler.php" method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="delete_content">
                                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                        <input type="hidden" name="id" value="<?php echo $post['id']; ?>">
                                        <input type="hidden" name="table" value="<?php echo $post['source_table']; ?>">
                                        <button type="submit" class="btn-icon" title="Delete" style="color:#ef4444;" onclick="return confirm('Delete?')">
                                            <i class="ph ph-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div><!-- /#dashboard-list -->

            <div id="dashboard-timeline" class="d-none">
                <div class="section-card">
                    <div class="section-header"><h3>Timeline</h3></div>
                    <?php if (empty($action_logs)): ?>
                        <div style="color:var(--text-muted);">No actions yet.</div>
                    <?php else: ?>
                        <?php foreach(array_slice($action_logs, 0, 50) as $log): ?>
                            <?php
                                $action = $log['action'] ?? '';
                                $icon = 'ph-dot-outline';
                                $color = 'var(--text-muted)';
                                if (stripos($action, 'delete') !== false) { $icon = 'ph-trash'; $color = '#ef4444'; }
                                elseif (stripos($action, 'create') !== false) { $icon = 'ph-plus-circle'; $color = '#22c55e'; }
                                elseif (stripos($action, 'update') !== false) { $icon = 'ph-pencil-simple'; $color = '#3b82f6'; }
                            ?>
                            <div style="display:flex; gap:12px; padding: 12px 0; border-bottom: 1px solid var(--border-color);">
                                <div style="width:34px; height:34px; border-radius: 12px; background: var(--bg-body); border:1px solid var(--border-color); display:flex; align-items:center; justify-content:center;">
                                    <i class="ph <?php echo htmlspecialchars($icon); ?>" style="color: <?php echo htmlspecialchars($color, ENT_QUOTES); ?>;"></i>
                                </div>
                                <div style="flex:1; min-width:0;">
                                    <div style="font-weight:600; color:var(--text-primary);">
                                        <?php echo htmlspecialchars($log['actor_username'] ?? 'unknown'); ?>
                                        <span style="color:var(--text-muted); font-weight:500;">· <?php echo htmlspecialchars($action); ?></span>
                                    </div>
                                    <div style="font-size:12px; color:var(--text-muted);">
                                        <?php echo date('d.m.Y H:i', strtotime($log['created_at'] ?? 'now')); ?>
                                        <?php if (!empty($log['entity_table'])): ?>
                                            · <?php echo htmlspecialchars($log['entity_table']); ?> #<?php echo htmlspecialchars((string)($log['entity_id'] ?? '')); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div><!-- /#dashboard-timeline -->

        </div>

        <!-- ============== ADD FILE ============== -->
        <div id="view-add-file" class="d-none">
            <div class="breadcrumb">
                 <span>Project</span> / <span class="current">Content Manager</span>
            </div>
            <div class="content-header">
                <div class="content-title-icon"><i class="ph-fill ph-plus-circle"></i></div>
                <h1>Add New File</h1>
            </div>

            <!-- Selection Step 1 -->
            <div id="add-step-1" class="section-card">
                <div class="section-header"><h3>Выберите категорию</h3></div>
                <div class="stats-grid">
                    <div class="stat-card" onclick="selectType('Voxel')" style="cursor: pointer;">
                        <div class="stat-info"><div class="label">Категория</div><div class="value">Воксельные поезда</div></div>
                        <div class="stat-icon"><i class="ph ph-cube"></i></div>
                    </div>
                    <div class="stat-card" onclick="selectType('Realistic')" style="cursor: pointer;">
                        <div class="stat-info"><div class="label">Категория</div><div class="value">Реалистичные поезда</div></div>
                        <div class="stat-icon"><i class="ph ph-train"></i></div>
                    </div>
                    <div class="stat-card" onclick="selectType('Texel')" style="cursor: pointer;">
                        <div class="stat-info"><div class="label">Категория</div><div class="value">Тексельные поезда</div></div>
                        <div class="stat-icon"><i class="ph ph-paint-brush"></i></div>
                    </div>
                </div>
            </div>

            <!-- Selection Step 2 -->
            <div id="add-step-2" class="section-card d-none">
                <div class="section-header">
                    <h3>Выберите тип</h3>
                    <button type="button" class="btn-icon" onclick="resetAddFile()"><i class="ph ph-arrow-left"></i> Назад</button>
                </div>
                <div class="stats-grid">
                    <div class="stat-card" onclick="selectSubtype('Repaint')" style="cursor: pointer;">
                        <div class="stat-info"><div class="label">Тип</div><div class="value">Окрас</div></div>
                        <div class="stat-icon"><i class="ph ph-palette"></i></div>
                    </div>
                    <div class="stat-card" onclick="selectSubtype('Pack')" style="cursor: pointer;">
                        <div class="stat-info"><div class="label">Тип</div><div class="value">Ресурс пак</div></div>
                        <div class="stat-icon"><i class="ph ph-package"></i></div>
                    </div>
                </div>
            </div>

            <!-- Upload Form -->
            <div id="add-step-form" class="section-card d-none" style="max-width: 600px;">
                <div class="section-header">
                    <h3>Upload Details</h3>
                    <button type="button" class="btn-icon" onclick="resetAddFile()"><i class="ph ph-arrow-left"></i> Start Over</button>
                </div>
                <form action="admin_handler.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="create_file">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="content_group" id="form-content-group">
                    <input type="hidden" name="content_kind" id="form-content-kind">
                    
                    <div class="form-group">
                        <label style="font-size: 13px; color: var(--text-muted);">Title</label>
                        <input type="text" name="title" class="form-control" placeholder="Enter title" required>
                    </div>

                    <div class="form-group">
                        <label style="font-size: 13px; color: var(--text-muted);">Authors (разделенные запятыми)</label>
                        <div style="display:flex; flex-direction:column; gap:8px;">
                            <input type="text" name="pack_authors" id="form-authors" class="form-control" 
                                   list="authors-list" placeholder="Автор1, Автор2, Автор3" required>
                            <datalist id="authors-list">
                                <?php foreach(array_merge($author_suggestions, $usernames_suggestions) as $a): if(trim($a)==='') continue; ?>
                                    <option value="<?php echo htmlspecialchars($a); ?>"><?php echo htmlspecialchars($a); ?></option>
                                <?php endforeach; ?>
                            </datalist>
                            <small style="color: var(--text-muted);">
                                Введите авторов через запятую. Если автор зарегистрирован на сайте, он сможет редактировать пак.
                            </small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label style="font-size: 13px; color: var(--text-muted);">Синхронизация с пользователями</label>
                        <select id="form-sync-user" class="form-control" onchange="applyUserAuthor(this.value)">
                            <option value="">Добавить автора из пользователей...</option>
                            <?php foreach($usernames_suggestions as $u): ?>
                                <option value="<?php echo htmlspecialchars($u); ?>"><?php echo htmlspecialchars($u); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small style="color: var(--text-muted);">Пользователь сможет редактировать этот пак в своем профиле.</small>
                    </div>

                    <div class="form-group">
                        <label style="font-size: 13px; color: var(--text-muted);">Category</label>
                        <input type="text" name="category" id="form-category" class="form-control" readonly>
                    </div>

                    <div class="form-group d-none" id="form-description-group">
                        <label style="font-size: 13px; color: var(--text-muted);">Описание (только для паков)</label>
                        <textarea name="description" id="form-description" class="form-control" rows="3" placeholder="Краткое описание ресурса"></textarea>
                    </div>

                    <div class="form-group d-none" id="form-subject-group">
                        <label style="font-size: 13px; color: var(--text-muted);">Тип для новости</label>
                        <select name="news_subject" id="form-subject" class="form-control">
                            <option value="Электровоз">Электровоз</option>
                            <option value="Тепловоз">Тепловоз</option>
                            <option value="Электропоезд">Электропоезд</option>
                            <option value="Дизель-поезд">Дизель-поезд</option>
                            <option value="Пассажирский вагон">Пассажирский вагон</option>
                            <option value="Грузовой вагон">Грузовой вагон</option>
                            <option value="Маневровый локомотив">Маневровый локомотив</option>
                            <option value="Инфраструктура">Инфраструктура</option>
                        </select>
                        <small style="color: var(--text-muted);">Используется в заголовке новости для паков.</small>
                    </div>

                    <div class="form-group">
                        <label style="font-size: 13px; color: var(--text-muted);">Cover Image</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                    </div>

                    <div class="form-group">
                        <label style="font-size: 13px; color: var(--text-muted);">Галерея (до 5 скриншотов)</label>
                        <div id="gallery-wrapper" style="display:flex; flex-direction:column; gap:8px;">
                            <div class="gallery-row">
                                <input type="file" name="gallery_images[]" accept="image/*" class="form-control">
                            </div>
                        </div>
                        <button type="button" class="btn-primary" style="margin-top:8px; width:auto;" onclick="addGalleryInput()">+ Ещё скрин</button>
                        <small style="color: var(--text-muted);">Первый скрин станет обложкой. Максимум 5 изображений.</small>
                    </div>

                    <div class="form-group">
                        <label style="font-size: 13px; color: var(--text-muted);">Скриншоты (1920x1080, макс 5)</label>
                        <div id="screenshots-wrapper">
                            <input type="file" name="screenshots[]" accept="image/*" class="form-control" data-req="true">
                        </div>
                        <button type="button" class="btn-primary" style="margin-top: 8px; width: auto;" onclick="addScreenshot()">
                            + Добавить скриншот
                        </button>
                        <small style="color: var(--text-muted); display: block; margin-top: 8px;">
                            Требования: 1920×1080 (16:9). Первый скриншот = обложка.
                        </small>
                    </div>

                    <div class="form-group">
                        <label style="font-size: 13px; color: var(--text-muted);" id="form-file-label">File</label>
                        <input type="file" name="file" id="form-file-input" class="form-control" required>
                        <small style="color: var(--text-muted);" id="form-file-hint"></small>
                    </div>

                    <button type="submit" class="btn-primary" style="width: 100%; justify-content: center; margin-top: 20px;">
                        <i class="ph ph-cloud-arrow-up"></i> Upload
                    </button>
                </form>
            </div>
        </div>

        <!-- ============== USERS ============== -->
        <div id="view-users" class="d-none">
            <div class="breadcrumb">
                 <span>System</span> / <span class="current">Users</span>
            </div>
            <div class="content-header">
                <div class="content-title-icon"><i class="ph-fill ph-users"></i></div>
                <h1>User Management</h1>
            </div>

            <div class="section-card">
                 <div class="section-header"><h3>All Users</h3></div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email / Discord</th>
                            <th>Role</th>
                            <th>Date</th>
                            <th>Edit</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $usr): ?>
                        <tr>
                            <td style="display: flex; align-items: center;">
                                <img src="<?php echo $usr['avatar'] ? htmlspecialchars($usr['avatar']) : 'uploads/avatars/default.png'; ?>" style="width:32px; height:32px; border-radius:50%; margin-right:10px;">
                                <span style="font-weight:500; color:var(--text-primary);"><?php echo htmlspecialchars($usr['username']); ?></span>
                            </td>
                            <td style="color:var(--text-muted);">
                                <?php 
                                if (!empty($usr['discord_id'])) {
                                    echo '<span style="color:#5865F2"><i class="ph-fill ph-discord-logo"></i> ' . htmlspecialchars($usr['discord_id']) . '</span>';
                                } else {
                                    echo htmlspecialchars($usr['email']);
                                }
                                ?>
                            </td>
                            <td>
                                <?php $role_safe = in_array($usr['role'], ['admin', 'moderator', 'user'], true) ? $usr['role'] : 'user'; ?>
                                <span class="role-badge role-<?php echo htmlspecialchars($role_safe, ENT_QUOTES); ?>"><?php echo htmlspecialchars(ucfirst($role_safe)); ?></span>
                            </td>
                            <td style="color:var(--text-muted);"><?php echo date('d.m.Y', strtotime($usr['created_at'] ?? 'now')); ?></td>
                            <td>
                                <button type="button" class="btn-icon" title="Edit" onclick='openUserModal(<?php echo json_for_js($usr, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP, '{}'); ?>)'>
                                    <i class="ph ph-pencil-simple"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ============== NEWS ============== -->
        <div id="view-news" class="d-none">
            <div class="breadcrumb">
                 <span>Project</span> / <span class="current">News</span>
            </div>
            <div class="content-header">
                <div class="content-title-icon"><i class="ph-fill ph-newspaper"></i></div>
                <h1>News & Updates</h1>
            </div>
            
            <div class="section-card">
                 <div class="section-header">
                     <h3>Latest News</h3>
                     <button type="button" class="btn-primary" onclick="document.getElementById('addNewsModal').classList.add('active')">
                        <i class="ph ph-plus"></i> New Post
                    </button>
                 </div>
                <table class="data-table">
                    <thead><tr><th>Date</th><th>Title</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php 
                        $news_list = $db->query("SELECT * FROM site_news ORDER BY created_at DESC")->fetchAll();
                        foreach($news_list as $news): ?>
                        <tr>
                            <td><?= date('d.m.Y', strtotime($news['created_at'])) ?></td>
                            <td><?= htmlspecialchars($news['title']) ?></td>
                            <td>
                                <button type="button" class="btn-icon" title="Edit" onclick='openEditNewsModal(<?php echo json_for_js($news, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP, '{}'); ?>)'>
                                    <i class="ph ph-pencil-simple"></i>
                                </button>
                                <form action="admin_handler.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="delete_news">
                                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                    <input type="hidden" name="id" value="<?= $news['id'] ?>">
                                    <button type="submit" class="btn-icon" title="Delete" style="color:#ef4444;" onclick="return confirm('Delete news?');">
                                        <i class="ph ph-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ============== LOGS ============== -->
        <div id="view-logs" class="d-none">
            <div class="breadcrumb">
                 <span>System</span> / <span class="current">Logs</span>
            </div>
            <div class="content-header">
                <div class="content-title-icon"><i class="ph-fill ph-clock-counter-clockwise"></i></div>
                <h1>Action Logs</h1>
            </div>

            <div class="section-card">
                <div class="section-header"><h3>Recent Actions</h3></div>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Actor</th>
                            <th>Action</th>
                            <th>Target</th>
                            <th>Details</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($action_logs)): ?>
                            <tr>
                                <td colspan="6" style="color:var(--text-muted); padding-top: 16px;">No actions yet.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($action_logs as $log): ?>
                                <tr>
                                    <td style="color:var(--text-muted);"><?php echo date('d.m.Y H:i', strtotime($log['created_at'] ?? 'now')); ?></td>
                                    <td>
                                        <div style="font-weight:600; color:var(--text-primary);">
                                            <?php echo htmlspecialchars($log['actor_username'] ?? 'unknown'); ?>
                                        </div>
                                        <div style="font-size:12px; color:var(--text-muted);">
                                            <?php echo htmlspecialchars($log['actor_role'] ?? ''); ?>
                                        </div>
                                    </td>
                                    <td style="color:var(--text-primary);"><?php echo htmlspecialchars($log['action'] ?? ''); ?></td>
                                    <td style="color:var(--text-muted);">
                                        <?php
                                            $target = trim(($log['entity_table'] ?? '') . ' #' . ($log['entity_id'] ?? ''));
                                            echo htmlspecialchars(trim($target, ' #'));
                                        ?>
                                    </td>
                                    <td style="color:var(--text-muted); max-width: 280px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                        <?php echo htmlspecialchars($log['details'] ?? ''); ?>
                                    </td>
                                    <td style="color:var(--text-muted);"><?php echo htmlspecialchars($log['ip'] ?? ''); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ============== CALENDAR ============== -->
        <div id="view-calendar" class="d-none">
            <div class="breadcrumb">
                 <span>Project</span> / <span class="current">Calendar</span>
            </div>
            <div class="content-header">
                <div class="content-title-icon"><i class="ph-fill ph-calendar-blank"></i></div>
                <h1>Calendar</h1>
            </div>

            <div class="calendar-wrapper">
                <div class="calendar-header">
                    <h2 id="currentMonth"></h2>
                </div>
                <div class="calendar-grid">
                    <div class="calendar-day-name">Mon</div>
                    <div class="calendar-day-name">Tue</div>
                    <div class="calendar-day-name">Wed</div>
                    <div class="calendar-day-name">Thu</div>
                    <div class="calendar-day-name">Fri</div>
                    <div class="calendar-day-name">Sat</div>
                    <div class="calendar-day-name">Sun</div>
                </div>
                <div id="calendarDays" class="calendar-grid"></div>
            </div>
        </div>
    </main>

    <!-- ============== MODALS ============== -->
    <!-- Add News -->
    <div id="addNewsModal" class="modal-overlay">
        <div class="modal">
            <div class="section-header">
                <h3>New Post</h3>
                <button type="button" class="btn-icon" onclick="document.getElementById('addNewsModal').classList.remove('active')"><i class="ph ph-x"></i></button>
            </div>
            <form action="admin_handler.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="create_news">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            
                <div class="form-group">
                    <label style="color:var(--text-muted); font-size:13px;">Title</label>
                    <input type="text" name="title" class="form-control" required placeholder="Header">
                </div>
            
                <div class="form-group">
                    <label style="color:var(--text-muted); font-size:13px;">Short Description</label>
                    <textarea name="short_text" class="form-control" rows="2" required></textarea>
                </div>
    
                <div class="form-group">
                    <label style="color:var(--text-muted); font-size:13px;">Full Text</label>
                    <textarea name="full_text" class="form-control" rows="5" required></textarea>
                </div>
    
                <div class="form-group">
                    <label style="color:var(--text-muted); font-size:13px;">Image</label>
                    <input type="file" name="news_image" class="form-control">
                </div>
    
                <button type="submit" class="btn-primary" style="width: 100%;">Publish</button>
            </form>
        </div>
    </div>

    <!-- Edit News -->
    <div id="editNewsModal" class="modal-overlay">
        <div class="modal">
            <div class="section-header">
                <h3>Edit Post</h3>
                <button type="button" class="btn-icon" onclick="document.getElementById('editNewsModal').classList.remove('active')"><i class="ph ph-x"></i></button>
            </div>
            <form action="admin_handler.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update_news">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="id" id="edit_news_id">
            
                <div class="form-group">
                    <label style="color:var(--text-muted); font-size:13px;">Title</label>
                    <input type="text" name="title" id="edit_news_title" class="form-control" required>
                </div>
            
                <div class="form-group">
                    <label style="color:var(--text-muted); font-size:13px;">Short Description</label>
                    <textarea name="short_text" id="edit_news_short" class="form-control" rows="2" required></textarea>
                </div>
    
                <div class="form-group">
                    <label style="color:var(--text-muted); font-size:13px;">Full Text</label>
                    <textarea name="full_text" id="edit_news_full" class="form-control" rows="5" required></textarea>
                </div>
    
                <div class="form-group">
                    <label style="color:var(--text-muted); font-size:13px;">Image (Optional)</label>
                    <input type="file" name="news_image" class="form-control">
                </div>
    
                <button type="submit" class="btn-primary" style="width: 100%;">Save Changes</button>
            </form>
        </div>
    </div>

    <!-- Edit Content -->
    <div id="editContentModal" class="modal-overlay">
        <div class="modal">
            <div class="section-header">
                <h3>Edit Content</h3>
                <button type="button" class="btn-icon" onclick="closeEditContentModal()"><i class="ph ph-x"></i></button>
            </div>
            <form id="editContentForm">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="id" id="content_id">
                <input type="hidden" name="table" id="content_table">
                
                <div class="form-group">
                    <label style="color:var(--text-muted); font-size:13px;">Title</label>
                    <input type="text" name="title" id="content_title" class="form-control" required>
                </div>
                <div class="form-group">
                    <label style="color:var(--text-muted); font-size:13px;">Category</label>
                    <input type="text" name="category" id="content_category" class="form-control">
                </div>
                <div class="form-group">
                    <label style="color:var(--text-muted); font-size:13px;">Description</label>
                    <textarea name="description" id="content_description" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label style="color:var(--text-muted); font-size:13px;">Replace File (zip/rar)</label>
                    <input type="file" name="new_file" class="form-control">
                </div>

                <button type="submit" class="btn-primary" style="width:100%; justify-content:center; margin-top: 20px;">
                    <i class="ph ph-check"></i> Save
                </button>
            </form>
        </div>
    </div>

    <!-- Edit User -->
    <div id="editUserModal" class="modal-overlay">
        <div class="modal">
            <div class="section-header">
                <h3>Edit User</h3>
                <button type="button" class="btn-icon" onclick="closeUserModal()"><i class="ph ph-x"></i></button>
            </div>
            <form action="admin_handler.php" method="POST">
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                <input type="hidden" name="user_id" id="modal_user_id">
                
                <div class="form-group">
                    <label style="color:var(--text-muted); font-size:13px;">Username</label>
                    <input type="text" name="username" id="modal_username" class="form-control" required>
                </div>
                <div class="form-group">
                    <label style="color:var(--text-muted); font-size:13px;">Email</label>
                    <input type="email" id="modal_email" class="form-control" disabled style="opacity: 0.6;">
                </div>
                <div class="form-group">
                    <label style="color:var(--text-muted); font-size:13px;">Role</label>
                    <select name="role" id="modal_role" class="form-control">
                        <option value="user">User</option>
                        <option value="moderator">Moderator</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <button type="submit" class="btn-primary" style="width:100%; justify-content:center; margin-top: 20px;">
                    <i class="ph ph-check"></i> Save
                </button>
            </form>
        </div>
    </div>

    <script>
        // Sidebar Search
        const searchInput = document.querySelector('.sidebar-search input');
        if (searchInput) {
            searchInput.addEventListener('input', function(e) {
                const term = e.target.value.toLowerCase();
                const activeTab = document.querySelector('.nav-link.active').id.replace('nav-', '');
                
                // Determine which view is active and find tables within it
                const view = document.getElementById('view-' + activeTab);
                if (view) {
                    const rows = view.querySelectorAll('.data-table tbody tr');
                    rows.forEach(row => {
                        const text = row.innerText.toLowerCase();
                        row.style.display = text.includes(term) ? '' : 'none';
                    });
                }
            });
        }

        let selectedCategory = null;

        function selectType(type) {
            selectedCategory = type;
            document.getElementById('add-step-1').classList.add('d-none');
            document.getElementById('add-step-2').classList.remove('d-none');
        }

        function selectSubtype(subtype) {
            if (!selectedCategory) return;
            showForm(selectedCategory, subtype);
        }

        function showForm(category, subtype) {
            document.getElementById('add-step-1').classList.add('d-none');
            document.getElementById('add-step-2').classList.add('d-none');
            document.getElementById('add-step-form').classList.remove('d-none');

            const groupLabels = {
                Texel: 'Тексельный',
                Realistic: 'Реалестичный',
                Voxel: 'Воксельный'
            };
            const kindLabels = {
                Repaint: 'окрас',
                Pack: 'пак'
            };
            const groupLabel = groupLabels[category] || category;
            const kindLabel = kindLabels[subtype] || subtype;
            document.getElementById('form-category').value = groupLabel + ' ' + kindLabel;
            document.getElementById('form-content-group').value = category;
            document.getElementById('form-content-kind').value = subtype;
            
            const fileLabel = document.getElementById('form-file-label');
            const fileInput = document.getElementById('form-file-input');
            const fileHint = document.getElementById('form-file-hint');
            const descGroup = document.getElementById('form-description-group');
            const descField = document.getElementById('form-description');
            const subjectGroup = document.getElementById('form-subject-group');
            const subjectSelect = document.getElementById('form-subject');
            
            if (subtype === 'Repaint') {
                fileLabel.textContent = 'Файл текстуры (PNG/JPG)';
                fileInput.accept = 'image/*';
                fileHint.textContent = 'Загрузите изображение текстуры.';
                if (descGroup) descGroup.classList.add('d-none');
                if (subjectGroup) subjectGroup.classList.add('d-none');
                if (descField) { descField.value = ''; descField.required = false; }
                if (subjectSelect) { subjectSelect.required = false; }
            } else {
                fileLabel.textContent = 'Ресурс-пак (ZIP/RAR)';
                fileInput.accept = '.zip,.rar,.7z';
                fileHint.textContent = 'Загрузите архив ресурс-пака.';
                if (descGroup) descGroup.classList.remove('d-none');
                if (subjectGroup) subjectGroup.classList.remove('d-none');
                if (descField) descField.required = true;
                if (subjectSelect) subjectSelect.required = true;
            }
        }

        function resetAddFile() {
            document.getElementById('add-step-1').classList.remove('d-none');
            document.getElementById('add-step-2').classList.add('d-none');
            document.getElementById('add-step-form').classList.add('d-none');
            document.querySelector('#add-step-form form').reset();
            const descGroup = document.getElementById('form-description-group');
            const subjectGroup = document.getElementById('form-subject-group');
            const descField = document.getElementById('form-description');
            const subjectSelect = document.getElementById('form-subject');
            if (descGroup) descGroup.classList.add('d-none');
            if (subjectGroup) subjectGroup.classList.add('d-none');
            if (descField) descField.required = false;
            if (subjectSelect) subjectSelect.required = false;
            const authorSelect = document.getElementById('form-sync-user');
            if (authorSelect) authorSelect.value = '';
            selectedCategory = null;

            // Reset gallery inputs back to a single empty field
            const galleryWrapper = document.getElementById('gallery-wrapper');
            if (galleryWrapper) {
                galleryWrapper.innerHTML = '';
                const row = document.createElement('div');
                row.className = 'gallery-row';
                const input = document.createElement('input');
                input.type = 'file';
                input.name = 'gallery_images[]';
                input.accept = 'image/*';
                input.className = 'form-control';
                row.appendChild(input);
                galleryWrapper.appendChild(row);
            }
        }

        function applyUserAuthor(value) {
            if (!value) return;
            const authorInput = document.getElementById('form-authors');
            if (authorInput) {
                const current = authorInput.value.trim();
                if (current === '') {
                    authorInput.value = value;
                } else {
                    const authors = current.split(',').map((item) => item.trim()).filter(Boolean);
                    if (!authors.includes(value)) {
                        authors.push(value);
                    }
                    authorInput.value = authors.join(', ');
                }
            }
            const select = document.getElementById('form-sync-user');
            if (select) select.value = '';
        }

        function addGalleryInput() {
            const wrapper = document.getElementById('gallery-wrapper');
            if (!wrapper) return;
            const inputs = wrapper.querySelectorAll('input[type="file"]');
            if (inputs.length >= 5) {
                return;
            }
            const row = document.createElement('div');
            row.className = 'gallery-row';
            const input = document.createElement('input');
            input.type = 'file';
            input.name = 'gallery_images[]';
            input.accept = 'image/*';
            input.className = 'form-control';
            row.appendChild(input);
            wrapper.appendChild(row);
        }

        function addScreenshot() {
            const wrapper = document.getElementById('screenshots-wrapper');
            if (!wrapper) return;
            const inputs = wrapper.querySelectorAll('input[type="file"]');
            if (inputs.length >= 5) {
                return;
            }
            const input = document.createElement('input');
            input.type = 'file';
            input.name = 'screenshots[]';
            input.accept = 'image/*';
            input.className = 'form-control';
            wrapper.appendChild(input);
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Переключение вкладок
        function switchTab(tabName) {
            const views = ['dashboard', 'add-file', 'users', 'news', 'logs', 'calendar'];
            views.forEach(view => {
                const element = document.getElementById('view-' + view);
                if (element) element.classList.add('d-none');
        
                const navLink = document.getElementById('nav-' + view);
                if (navLink) navLink.classList.remove('active');
            });

            const targetView = document.getElementById('view-' + tabName);
            const targetNav = document.getElementById('nav-' + tabName);
            
            if (targetView) targetView.classList.remove('d-none');
            if (targetNav) targetNav.classList.add('active');
            
            const url = new URL(window.location);
            url.searchParams.set('tab', tabName);
            window.history.pushState({}, '', url);

            if (tabName === 'calendar') {
                renderCalendar();
            }
            if (tabName === 'dashboard') {
                try {
                    const saved = localStorage.getItem('dashboard_view') || 'kanban';
                    switchDashboardView(saved);
                } catch (e) {
                    switchDashboardView('kanban');
                }
            }
        }

        function switchDashboardView(view) {
            const v = (view === 'list' || view === 'timeline' || view === 'kanban') ? view : 'kanban';
            const mapping = {
                kanban: 'dashboard-kanban',
                list: 'dashboard-list',
                timeline: 'dashboard-timeline'
            };

            Object.values(mapping).forEach((id) => {
                const el = document.getElementById(id);
                if (el) el.classList.add('d-none');
            });
            const target = document.getElementById(mapping[v]);
            if (target) target.classList.remove('d-none');

            document.querySelectorAll('#view-dashboard .view-tab[data-dashboard-view]').forEach((tab) => {
                tab.classList.toggle('active', tab.dataset.dashboardView === v);
            });

            try { localStorage.setItem('dashboard_view', v); } catch (e) {}
        }

        function initDashboardTabs() {
            document.querySelectorAll('#view-dashboard .view-tab[data-dashboard-view]').forEach((tab) => {
                tab.addEventListener('click', () => switchDashboardView(tab.dataset.dashboardView));
            });

            // Apply last view on first load.
            try {
                const saved = localStorage.getItem('dashboard_view') || 'kanban';
                switchDashboardView(saved);
            } catch (e) {
                switchDashboardView('kanban');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            const urlParams = new URLSearchParams(window.location.search);
            const tab = urlParams.get('tab');
            if (tab) {
                switchTab(tab);
            }
            initDashboardTabs();

            const flashes = <?php echo json_for_js($flash_messages, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP, '[]'); ?>;
            if (window.notify && Array.isArray(flashes)) {
                flashes.forEach((f) => notify(f.type, f.message));
            }
        });

        // Модалки
        function openUserModal(data) {
            document.getElementById('modal_user_id').value = data.id;
            document.getElementById('modal_username').value = data.username || data.nickname || '';
            document.getElementById('modal_email').value = data.email;
            document.getElementById('modal_role').value = data.role;
            document.getElementById('editUserModal').classList.add('active');
        }

        function closeUserModal() {
            document.getElementById('editUserModal').classList.remove('active');
        }

        function openEditNewsModal(data) {
            document.getElementById('edit_news_id').value = data.id;
            document.getElementById('edit_news_title').value = data.title;
            document.getElementById('edit_news_short').value = data.short_text;
            document.getElementById('edit_news_full').value = data.full_text;
            document.getElementById('editNewsModal').classList.add('active');
        }

        function openEditContentModal(id, table, title, description, category) {
            document.getElementById('content_id').value = id;
            document.getElementById('content_table').value = table;
            document.getElementById('content_title').value = title;
            document.getElementById('content_description').value = description;
            document.getElementById('content_category').value = category;
            document.getElementById('editContentModal').classList.add('active');
        }

        function closeEditContentModal() {
            document.getElementById('editContentModal').classList.remove('active');
        }

        document.getElementById('editContentForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            const btn = this.querySelector('button[type="submit"]');
            btn.innerHTML = 'Saving...';
            btn.disabled = true;

            try {
                const response = await fetch('update-add.php', { method: 'POST', body: formData });
                const result = await response.json();
                if (result.success) {
                    notify('success', result.message || 'Успешно!');
                    setTimeout(() => location.reload(), 800);
                } else {
                    notify('error', result.message || 'Ошибка');
                }
            } catch (error) {
                console.error(error);
                notify('error', 'Ошибка соединения');
            } 
            finally { btn.innerHTML = 'Save'; btn.disabled = false; }
        });
        
        window.onclick = function(event) {
            if (event.target.classList.contains('modal-overlay')) {
                event.target.classList.remove('active');
            }
        }

        // Calendar Logic
        function renderCalendar() {
            const now = new Date();
            const year = now.getFullYear();
            const month = now.getMonth();
            const today = now.getDate();
            
            const monthNames = ["January", "February", "March", "April", "May", "June",
              "July", "August", "September", "October", "November", "December"
            ];
            
            document.getElementById('currentMonth').innerText = monthNames[month] + ' ' + year;
            
            const firstDay = new Date(year, month, 1);
            const lastDay = new Date(year, month + 1, 0);
            
            // 0 = Sunday, 1 = Monday. We want 1 = Monday.
            let startDay = firstDay.getDay() || 7; 
            startDay--; // make it 0-6 where 0 is Monday
            
            const daysContainer = document.getElementById('calendarDays');
            daysContainer.innerHTML = '';
            
            // Empty slots
            for (let i = 0; i < startDay; i++) {
                const div = document.createElement('div');
                div.className = 'calendar-day';
                daysContainer.appendChild(div);
            }
            
            // Days
            for (let i = 1; i <= lastDay.getDate(); i++) {
                const div = document.createElement('div');
                div.className = 'calendar-day';
                
                const dateDiv = document.createElement('div');
                dateDiv.className = 'calendar-date';
                dateDiv.innerText = i;
                div.appendChild(dateDiv);
                
                if (i === today) {
                    div.classList.add('today');
                }
                
                const dayOfWeek = new Date(year, month, i).getDay();
                if (dayOfWeek === 0 || dayOfWeek === 6) {
                    div.classList.add('weekend');
                }
                
                daysContainer.appendChild(div);
            }
        }

        // Charts
        (function(){
            const allLabels = <?php echo json_for_js($vis_labels, 0, '[]'); ?>;
            const allData = <?php echo json_for_js($vis_counts, 0, '[]'); ?>;
            const ctx = document.getElementById('visitsChart');
            const rangeInput = document.getElementById('visitsRange');
            const rangeLabel = document.getElementById('visitsRangeLabel');

            function getMaxValue(arr) {
                let max = 0;
                for (const v of arr) {
                    const n = Number(v);
                    if (Number.isFinite(n) && n > max) max = n;
                }
                return max;
            }

            function applyNiceYAxis(chart, series) {
                const max = getMaxValue(series);
                let step = 10;
                if (max > 50 && max <= 250) step = 50;
                else if (max > 250 && max <= 500) step = 100;
                else if (max > 500 && max <= 2000) step = 200;
                else if (max > 2000) step = 500;

                const suggestedMax = (max <= 50)
                    ? 50
                    : (max > 0 ? Math.ceil(max / step) * step : step);

                chart.options.scales.y.beginAtZero = true;
                chart.options.scales.y.suggestedMax = suggestedMax;
                chart.options.scales.y.ticks.stepSize = step;
                chart.options.scales.y.ticks.precision = 0;
                chart.options.scales.y.ticks.callback = (value) => (Number(value) === 0 ? '' : value);
            }

            function buildRange(days) {
                const start = Math.max(allLabels.length - days, 0);
                return {
                    labels: allLabels.slice(start),
                    data: allData.slice(start)
                };
            }

            function pluralDays(n) {
                const abs = Math.abs(n) % 100;
                const n1 = abs % 10;
                if (abs > 10 && abs < 20) return 'дней';
                if (n1 > 1 && n1 < 5) return 'дня';
                if (n1 === 1) return 'день';
                return 'дней';
            }

            if (ctx && typeof Chart === 'function') {
                const maxDays = Math.max(1, allLabels.length);
                const initialDaysRaw = rangeInput ? Number(rangeInput.value) : 7;
                const initialDays = Math.min(Math.max(1, initialDaysRaw || 1), maxDays);
                if (rangeInput) {
                    rangeInput.max = String(maxDays);
                    rangeInput.value = String(initialDays);
                }

                const chart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: buildRange(initialDays).labels,
                        datasets: [{
                            label: 'Daily Visitors',
                            data: buildRange(initialDays).data,
                            fill: true,
                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239, 68, 68, 0.15)',
                            tension: 0.4,
                            pointRadius: 0,
                            pointHoverRadius: 5,
                            pointHitRadius: 18,
                            borderWidth: 2
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: (context) => {
                                        const value = Number(context.parsed.y || 0);
                                        return 'Visits: ' + value.toLocaleString('ru-RU');
                                    }
                                }
                            }
                        },
                        scales: {
                            x: { grid: { display: false }, ticks: { color: '#a1a1aa' } },
                            y: { grid: { color: '#27272a' }, ticks: { color: '#a1a1aa' } }
                        }
                    }
                });

                function applyRange(days) {
                    const range = buildRange(days);
                    chart.data.labels = range.labels;
                    chart.data.datasets[0].data = range.data;
                    applyNiceYAxis(chart, range.data);
                    chart.update();
                    if (rangeLabel) {
                        rangeLabel.textContent = days + ' ' + pluralDays(days);
                    }
                }

                applyRange(initialDays);

                if (rangeInput) {
                    rangeInput.addEventListener('input', () => {
                        const days = Math.min(Math.max(1, Number(rangeInput.value) || 1), maxDays);
                        applyRange(days);
                    });
                }
            }
        })();

        (function(){
            const labels = <?php echo json_for_js($cat_labels, 0, '[]'); ?>;
            const data = <?php echo json_for_js($cat_counts, 0, '[]'); ?>;
            const ctx = document.getElementById('categoryChart');
            if (ctx && typeof Chart === 'function' && labels.length > 0) {
                new Chart(ctx, {
                    type: 'doughnut',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: data,
                            backgroundColor: ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'],
                            borderColor: '#1c1c1f',
                            borderWidth: 4
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { position: 'right', labels: { color: '#a1a1aa' } } }
                    }
                });
            }
        })();
    </script>
</body>
</html>
