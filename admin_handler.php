<?php
require_once __DIR__ . '/bootstrap.php';

require 'db_connect.php';
require 'csrf.php';

$config = $config ?? require 'config.php';

// Access control
if (!isset($_SESSION['user']) || ($_SESSION['user']['role'] !== 'admin' && $_SESSION['user']['role'] !== 'moderator')) {
    header("Location: index.php");
    exit;
}

$action = $_POST['action'] ?? '';
$mutating_actions = ['create_news', 'delete_news', 'update_news', 'create_file', 'delete_content', 'update_user'];

if (!empty($action) && in_array($action, $mutating_actions, true) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_token($_POST['csrf_token'] ?? '');
}

function ensure_dir($dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

function is_valid_upload($file, $allowed_exts, $allowed_mimes, $max_size) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    if ($file['size'] > $max_size) {
        return false;
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_exts, true)) {
        return false;
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    return in_array($mime, $allowed_mimes, true);
}

function upload_image($fileInputName, $targetSubdir, $prefix, $config) {
    if (!isset($_FILES[$fileInputName])) {
        return null;
    }
    $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
    $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
    $max_size = $config['uploads']['max_image_size'] ?? (5 * 1024 * 1024);

    if (!is_valid_upload($_FILES[$fileInputName], $allowed_exts, $allowed_mimes, $max_size)) {
        return null;
    }

    $public_base = $config['uploads']['public_base'] ?? (__DIR__ . DIRECTORY_SEPARATOR . 'uploads');
    $targetDir = $public_base . DIRECTORY_SEPARATOR . $targetSubdir;
    ensure_dir($targetDir);

    $ext = strtolower(pathinfo($_FILES[$fileInputName]['name'], PATHINFO_EXTENSION));
    $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

    if (move_uploaded_file($_FILES[$fileInputName]['tmp_name'], $targetPath)) {
        return 'uploads/' . $targetSubdir . '/' . $filename;
    }
    return null;
}

/**
 * Upload multiple images from a multi-file input (name="gallery_images[]").
 * Returns array of relative paths (uploads/...). Skips invalid files.
 */
function upload_gallery_images(string $fileInputName, string $targetSubdir, string $prefix, array $config, int $max = 5): array {
    if (!isset($_FILES[$fileInputName]) || !is_array($_FILES[$fileInputName]['name'])) {
        return [];
    }

    $allowed_exts = ['jpg', 'jpeg', 'png', 'webp'];
    $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
    $max_size = $config['uploads']['max_image_size'] ?? (5 * 1024 * 1024);

    $public_base = $config['uploads']['public_base'] ?? (__DIR__ . DIRECTORY_SEPARATOR . 'uploads');
    $targetDir = $public_base . DIRECTORY_SEPARATOR . $targetSubdir;
    ensure_dir($targetDir);

    $paths = [];
    $total = count($_FILES[$fileInputName]['name']);
    for ($i = 0; $i < $total && count($paths) < $max; $i++) {
        $file = [
            'name' => $_FILES[$fileInputName]['name'][$i],
            'type' => $_FILES[$fileInputName]['type'][$i],
            'tmp_name' => $_FILES[$fileInputName]['tmp_name'][$i],
            'error' => $_FILES[$fileInputName]['error'][$i],
            'size' => $_FILES[$fileInputName]['size'][$i],
        ];
        if (!is_valid_upload($file, $allowed_exts, $allowed_mimes, $max_size)) {
            continue;
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;
        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            $paths[] = 'uploads/' . $targetSubdir . '/' . $filename;
        }
    }

    return $paths;
}

function upload_archive_private($fileInputName, $targetSubdir, $prefix, $config) {
    if (!isset($_FILES[$fileInputName])) {
        return null;
    }
    $allowed_exts = ['zip', 'rar', '7z'];
    $allowed_mimes = [
        'application/zip',
        'application/x-zip-compressed',
        'application/x-rar',
        'application/x-rar-compressed',
        'application/x-7z-compressed'
    ];
    $max_size = $config['uploads']['max_archive_size'] ?? (100 * 1024 * 1024);

    if (!is_valid_upload($_FILES[$fileInputName], $allowed_exts, $allowed_mimes, $max_size)) {
        return null;
    }

    $private_base = $config['uploads']['private_base'] ?? 'C:\\xampp\\private_uploads';
    $targetDir = rtrim($private_base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $targetSubdir;
    ensure_dir($targetDir);

    $ext = strtolower(pathinfo($_FILES[$fileInputName]['name'], PATHINFO_EXTENSION));
    $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

    if (move_uploaded_file($_FILES[$fileInputName]['tmp_name'], $targetPath)) {
        return 'private/' . $targetSubdir . '/' . $filename;
    }
    return null;
}

function upload_archive_public($fileInputName, $targetSubdir, $prefix, $config) {
    if (!isset($_FILES[$fileInputName])) {
        return null;
    }
    $allowed_exts = ['zip', 'rar', '7z'];
    $allowed_mimes = [
        'application/zip',
        'application/x-zip-compressed',
        'application/x-rar',
        'application/x-rar-compressed',
        'application/x-7z-compressed'
    ];
    $max_size = $config['uploads']['max_archive_size'] ?? (100 * 1024 * 1024);

    if (!is_valid_upload($_FILES[$fileInputName], $allowed_exts, $allowed_mimes, $max_size)) {
        return null;
    }

    $public_base = $config['uploads']['public_base'] ?? (__DIR__ . DIRECTORY_SEPARATOR . 'uploads');
    $targetDir = rtrim($public_base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $targetSubdir;
    ensure_dir($targetDir);

    $ext = strtolower(pathinfo($_FILES[$fileInputName]['name'], PATHINFO_EXTENSION));
    $filename = $prefix . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;

    if (move_uploaded_file($_FILES[$fileInputName]['tmp_name'], $targetPath)) {
        return 'uploads/' . $targetSubdir . '/' . $filename;
    }
    return null;
}

function normalize_content_meta($category, $group, $kind): array {
    $group = trim((string)$group);
    $kind = trim((string)$kind);
    $category = trim((string)$category);

    if ($group === '' || $kind === '') {
        $cat_lower = function_exists('mb_strtolower') ? mb_strtolower($category, 'UTF-8') : strtolower($category);
        if ($group === '') {
            if (strpos($cat_lower, 'texel') !== false || strpos($cat_lower, 'тексел') !== false) {
                $group = 'Texel';
            } elseif (strpos($cat_lower, 'real') !== false || strpos($cat_lower, 'реал') !== false) {
                $group = 'Realistic';
            } elseif (strpos($cat_lower, 'voxel') !== false || strpos($cat_lower, 'вокс') !== false) {
                $group = 'Voxel';
            }
        }
        if ($kind === '') {
            if (strpos($cat_lower, 'pack') !== false || strpos($cat_lower, 'пак') !== false) {
                $kind = 'Pack';
            } elseif (strpos($cat_lower, 'repaint') !== false || strpos($cat_lower, 'окрас') !== false) {
                $kind = 'Repaint';
            }
        }
    }

    $group_labels = [
        'Texel' => 'Тексельный',
        'Realistic' => 'Реалестичный',
        'Voxel' => 'Воксельный',
    ];
    $kind_labels = [
        'Pack' => 'пак',
        'Repaint' => 'окрас',
    ];

    if (!isset($group_labels[$group])) {
        $group = 'Texel';
    }
    if (!isset($kind_labels[$kind])) {
        $kind = 'Pack';
    }

    $group_label = $group_labels[$group];
    $kind_label = $kind_labels[$kind];
    $category_label = $group_label . ' ' . $kind_label;

    return [$group, $kind, $category_label];
}

function format_file_size($bytes): string {
    $bytes = (int)$bytes;
    if ($bytes <= 0) {
        return '';
    }
    $mb = $bytes / (1024 * 1024);
    if ($mb >= 1) {
        return number_format($mb, 1, '.', '') . ' MB';
    }
    $kb = $bytes / 1024;
    return number_format($kb, 1, '.', '') . ' KB';
}

function ensure_texel_packs_columns(PDO $db): void {
    $cols = $db->query("SHOW COLUMNS FROM texel_packs")->fetchAll(PDO::FETCH_ASSOC);
    $existing = [];
    foreach ($cols as $col) {
        if (!empty($col['Field'])) {
            $existing[$col['Field']] = true;
        }
    }
    $alter = [];
    if (!isset($existing['category'])) {
        $alter[] = "ADD COLUMN `category` varchar(50) DEFAULT NULL";
    }
    if (!isset($existing['views'])) {
        $alter[] = "ADD COLUMN `views` int(11) DEFAULT 0";
    }
    if (!isset($existing['downloads'])) {
        $alter[] = "ADD COLUMN `downloads` int(11) DEFAULT 0";
    }
    if (!isset($existing['gallery'])) {
        $alter[] = "ADD COLUMN `gallery` text DEFAULT NULL";
    }
    if (!empty($alter)) {
        $db->exec("ALTER TABLE `texel_packs` " . implode(', ', $alter));
    }
}

// 1. CREATE NEWS
if ($action === 'create_news') {
    $title = trim($_POST['title']);
    $short = trim($_POST['short_text']);
    $full = trim($_POST['full_text']);

    $img_path = upload_image('news_image', 'news', 'news', $config) ?? 'uploads/news/default.jpg';

    $stmt = $db->prepare("INSERT INTO site_news (title, short_text, full_text, image_path, created_at) VALUES (?, ?, ?, ?, NOW())");
    $stmt->execute([$title, $short, $full, $img_path]);

    $news_id = (int)$db->lastInsertId();
    flash_add('success', 'Успешно! Новость добавлена.');
    log_action($db, 'news_create', 'site_news', $news_id, ['title' => $title]);

    header("Location: admin.php?tab=news");
    exit;
}

// 2. DELETE NEWS
if ($action === 'delete_news') {
    $id = (int)$_POST['id'];
    $stmt = $db->prepare("DELETE FROM site_news WHERE id = ?");
    $stmt->execute([$id]);
    flash_add('success', 'Успешно! Новость удалена.');
    log_action($db, 'news_delete', 'site_news', $id);
    header("Location: admin.php?tab=news");
    exit;
}

// 2.1 UPDATE NEWS
if ($action === 'update_news') {
    $id = (int)$_POST['id'];
    $title = trim($_POST['title']);
    $short = trim($_POST['short_text']);
    $full = trim($_POST['full_text']);

    $img_path = null;
    if (isset($_FILES['news_image']) && $_FILES['news_image']['error'] === 0) {
        $img_path = upload_image('news_image', 'news', 'news', $config);
    }

    if ($img_path) {
        $stmt = $db->prepare("UPDATE site_news SET title = ?, short_text = ?, full_text = ?, image_path = ? WHERE id = ?");
        $stmt->execute([$title, $short, $full, $img_path, $id]);
    } else {
        $stmt = $db->prepare("UPDATE site_news SET title = ?, short_text = ?, full_text = ? WHERE id = ?");
        $stmt->execute([$title, $short, $full, $id]);
    }

    flash_add('success', 'Успешно! Новость обновлена.');
    log_action($db, 'news_update', 'site_news', $id, ['title' => $title]);

    header("Location: admin.php?tab=news");
    exit;
}

// 3. CREATE FILE (PACK/REPAINT)
if ($action === 'create_file') {
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['pack_authors'] ?? ($_POST['author'] ?? ''));
    $category_raw = $_POST['category'] ?? '';
    $group_input = $_POST['content_group'] ?? '';
    $kind_input = $_POST['content_kind'] ?? '';
    $description = '';
    $news_subject = '';

    [$group, $kind, $category_label] = normalize_content_meta($category_raw, $group_input, $kind_input);

    if ($kind === 'Pack') {
        $description = trim($_POST['description'] ?? '');
        $news_subject = trim($_POST['news_subject'] ?? '');
        if ($description === '') {
            $description = 'Описание будет добавлено позже';
        }
        $allowed_subjects = [
            'Электровоз',
            'Тепловоз',
            'Электропоезд',
            'Дизель-поезд',
            'Пассажирский вагон',
            'Грузовой вагон',
            'Маневровый локомотив',
            'Инфраструктура'
        ];
        if (!in_array($news_subject, $allowed_subjects, true)) {
            $news_subject = 'Ресурс-пак';
        }
    }

    $gallery_paths = upload_gallery_images('gallery_images', 'repaints', 'gal', $config, 5);
    $img_path = null;
    if (!empty($gallery_paths)) {
        $img_path = $gallery_paths[0];
    }
    if (!$img_path) {
        $img_path = upload_image('image', 'repaints', 'img', $config) ?? 'uploads/repaints/default.jpg';
    }
    $file_path = upload_archive_private('file', 'files', 'archive', $config)
        ?? upload_archive_public('file', 'files/texel', 'archive', $config)
        ?? '';
    $file_size = format_file_size($_FILES['file']['size'] ?? 0);

    if ($file_path === '') {
        flash_add('error', 'Файл не загружен: проверьте формат и размер архива (zip/rar/7z).');
        header("Location: admin.php?tab=add-file");
        exit;
    }

    if ($kind === 'Pack') {
        ensure_texel_packs_columns($db);
        $gallery_json = !empty($gallery_paths) ? json_encode($gallery_paths, JSON_UNESCAPED_SLASHES) : null;
        $stmt = $db->prepare("INSERT INTO texel_packs (title, description, pack_author, image_path, file_path, file_size, category, gallery, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$title, $description, $author, $img_path, $file_path, $file_size, $category_label, $gallery_json]);
        $content_id = (int)$db->lastInsertId();
        $source_table = 'texel_packs';
    } else {
        $stmt = $db->prepare("INSERT INTO matoi_repaints (title, author, category, image_path, file_path, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        $stmt->execute([$title, $author, $category_label, $img_path, $file_path]);
        $content_id = (int)$db->lastInsertId();
        $source_table = 'matoi_repaints';
    }

    flash_add('success', 'Успешно! Файл добавлен.');
    log_action($db, 'content_create', $source_table, $content_id, ['title' => $title, 'category' => $category_label]);

    try {
        if ($kind === 'Pack') {
            $subject_word = $news_subject !== '' ? $news_subject : 'Ресурс-пак';
            $news_title = $subject_word . ' ' . trim($title);
        } else {
            $news_title = 'Окрас на ' . trim($title);
        }
        if ($author !== '') {
            $news_title .= ' от ' . $author;
        }
        $news_short = $news_title;
        $news_full = $news_title;
        $news_img = $img_path ?: 'uploads/repaints/default.jpg';

        $stmt = $db->prepare("INSERT INTO site_news (title, short_text, full_text, image_path, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$news_title, $news_short, $news_full, $news_img]);
        $news_id = (int)$db->lastInsertId();
        log_action($db, 'news_create_auto', 'site_news', $news_id, [
            'title' => $news_title,
            'source' => $source_table,
            'content_id' => $content_id,
            'group' => $group,
            'kind' => $kind
        ]);
    } catch (Throwable $e) {
        error_log('[admin_handler.php] Auto news insert failed: ' . $e->getMessage());
    }

    header("Location: admin.php?tab=dashboard");
    exit;
}

// 4. DELETE FILE
if ($action === 'delete_content') {
    $id = (int)$_POST['id'];
    $table = $_POST['table'] ?? 'matoi_repaints';

    $allowed_tables = ['matoi_repaints', 'texel_packs'];
    if (!in_array($table, $allowed_tables, true)) {
        $table = 'matoi_repaints';
    }

    $stmt = $db->prepare("DELETE FROM $table WHERE id = ?");
    $stmt->execute([$id]);
    flash_add('success', 'Успешно! Запись удалена.');
    log_action($db, 'content_delete', $table, $id);
    header("Location: admin.php?tab=dashboard");
    exit;
}

// 5. UPDATE USER
if ($action === 'update_user') {
    $id = (int)$_POST['user_id'];
    $username = trim($_POST['username'] ?? ($_POST['nickname'] ?? ''));
    $role = $_POST['role'] ?? 'user';
    $allowed_roles = ['user', 'moderator', 'admin'];
    if (!in_array($role, $allowed_roles, true)) {
        $role = 'user';
    }

    if ($id <= 0 || $username === '') {
        flash_add('error', 'Ошибка: неверные данные пользователя');
        header("Location: admin.php?tab=users");
        exit;
    }

    // Enforce username uniqueness (DB has UNIQUE KEY; this gives a cleaner redirect behavior).
    $stmt = $db->prepare("SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1");
    $stmt->execute([$username, $id]);
    if ($stmt->fetch()) {
        flash_add('error', 'Ошибка: Username уже занят');
        log_action($db, 'user_update_failed', 'users', $id, ['reason' => 'username_exists', 'username' => $username]);
        header("Location: admin.php?tab=users");
        exit;
    }

    $stmt = $db->prepare("UPDATE users SET username = ?, role = ? WHERE id = ?");
    $stmt->execute([$username, $role, $id]);

    if (isset($_SESSION['user']['id']) && (int)$_SESSION['user']['id'] === $id) {
        $_SESSION['user']['username'] = $username;
        $_SESSION['user']['role'] = $role;
    }

    flash_add('success', 'Успешно! Пользователь обновлен.');
    log_action($db, 'user_update', 'users', $id, ['username' => $username, 'role' => $role]);

    header("Location: admin.php?tab=users");
    exit;
}

header("Location: admin.php");
exit;
?>
