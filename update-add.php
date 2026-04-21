<?php
require_once __DIR__ . '/bootstrap.php';
header('Content-Type: application/json');

require 'csrf.php';

function returnError($message) {
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

function log_server_error($message) {
    $logPath = getenv('APP_ERROR_LOG') ?: (__DIR__ . DIRECTORY_SEPARATOR . 'app_errors.log');
    error_log(date('c') . ' ' . $message . PHP_EOL, 3, $logPath);
}

if (!isset($_SESSION['user'])) {
    returnError('Не авторизован');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    returnError('Метод не поддерживается');
}

$token = $_POST['csrf_token'] ?? '';
if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
    returnError('Ошибка CSRF');
}

$current_user = $_SESSION['user']['username'];
$user_role = $_SESSION['user']['role'];

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$table = isset($_POST['table']) ? $_POST['table'] : '';
$title = isset($_POST['title']) ? trim($_POST['title']) : '';
$description = isset($_POST['description']) ? trim($_POST['description']) : '';
$category = isset($_POST['category']) ? trim($_POST['category']) : '';

if ($id <= 0) {
    returnError('Неверный ID записи');
}
if (empty($table)) {
    returnError('Не указана таблица');
}
if (empty($title)) {
    returnError('Название не может быть пустым');
}

$allowed_tables = ['matoi_repaints', 'texel_packs'];
if (!in_array($table, $allowed_tables, true)) {
    returnError('Недопустимая таблица');
}

try {
    require 'db_connect.php';
    $config = $config ?? require 'config.php';

    $author_column = ($table === 'texel_packs') ? 'pack_author' : 'author';
    $stmt = $db->prepare("SELECT $author_column as author FROM $table WHERE id = ?");
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        returnError('Запись не найдена');
    }

    if ($item['author'] !== $current_user && $user_role !== 'admin') {
        returnError('У вас нет прав на редактирование этой записи');
    }

    $new_file_path = null;
    if (isset($_FILES['new_file']) && $_FILES['new_file']['error'] === UPLOAD_ERR_OK) {
        $max_size = $config['uploads']['max_archive_size'] ?? (100 * 1024 * 1024);
        if ($_FILES['new_file']['size'] > $max_size) {
            returnError('Файл слишком большой');
        }

        $file_ext = strtolower(pathinfo($_FILES['new_file']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['zip', 'rar', '7z'];
        if (!in_array($file_ext, $allowed_extensions, true)) {
            returnError('Разрешены только архивы: .zip, .rar, .7z');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['new_file']['tmp_name']);
        finfo_close($finfo);
        $allowed_mimes = [
            'application/zip',
            'application/x-zip-compressed',
            'application/x-rar',
            'application/x-rar-compressed',
            'application/x-7z-compressed'
        ];
        if (!in_array($mime, $allowed_mimes, true)) {
            returnError('Недопустимый тип файла');
        }

        $private_base = $config['uploads']['private_base'] ?? 'C:\\xampp\\private_uploads';
        $upload_dir = rtrim($private_base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'user_files';
        if (!file_exists($upload_dir)) {
            if (!mkdir($upload_dir, 0755, true)) {
                returnError('Не удалось создать директорию для загрузки');
            }
        }

        $safe_filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($_FILES['new_file']['name'], PATHINFO_FILENAME));
        $new_filename = $safe_filename . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $file_ext;
        $new_file_path = $upload_dir . DIRECTORY_SEPARATOR . $new_filename;

        if (!move_uploaded_file($_FILES['new_file']['tmp_name'], $new_file_path)) {
            returnError('Ошибка загрузки файла на сервер');
        }
        $new_file_path = 'private/user_files/' . $new_filename;
    }

    $check_author = ($user_role !== 'admin' && $user_role !== 'moderator');

    if ($table === 'matoi_repaints') {
        if ($new_file_path) {
            $sql = "UPDATE matoi_repaints SET title = ?, description = ?, category = ?, file_path = ? WHERE id = ?";
            $params = [$title, $description, $category, $new_file_path, $id];
        } else {
            $sql = "UPDATE matoi_repaints SET title = ?, description = ?, category = ? WHERE id = ?";
            $params = [$title, $description, $category, $id];
        }

        if ($check_author) {
            $sql .= " AND author = ?";
            $params[] = $current_user;
        }

        $stmt = $db->prepare($sql);
        $result = $stmt->execute($params);

    } else {
        if ($new_file_path) {
            $sql = "UPDATE texel_packs SET title = ?, description = ?, category = ?, file_path = ? WHERE id = ?";
            $params = [$title, $description, $category, $new_file_path, $id];
        } else {
            $sql = "UPDATE texel_packs SET title = ?, description = ?, category = ? WHERE id = ?";
            $params = [$title, $description, $category, $id];
        }

        if ($check_author) {
            $sql .= " AND pack_author = ?";
            $params[] = $current_user;
        }

        $stmt = $db->prepare($sql);
        $result = $stmt->execute($params);
    }

    if ($result) {
        log_action($db, 'content_update', $table, $id, [
            'title' => $title,
            'category' => $category,
            'replaced_file' => (bool)$new_file_path,
        ]);
        echo json_encode([
            'success' => true,
            'message' => 'Дополнение успешно обновлено',
            'updated_file' => $new_file_path
        ]);
    } else {
        returnError('Не удалось обновить запись');
    }

} catch (PDOException $e) {
    log_server_error('DB error in update-add.php: ' . $e->getMessage());
    returnError('Internal server error');
} catch (Exception $e) {
    log_server_error('Error in update-add.php: ' . $e->getMessage());
    returnError('Internal server error');
}
