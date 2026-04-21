<?php
require_once __DIR__ . '/bootstrap.php';

// 1. Проверка авторизации
if (!isset($_SESSION['user'])) {
    die("Ошибка доступа: Вы не авторизованы.");
}

// 2. CSRF Проверка
require 'csrf.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Метод не поддерживается.");
}
$token = $_POST['csrf_token'] ?? '';
verify_csrf_token($token);

// 3. Получение данных
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$table = isset($_POST['table']) ? $_POST['table'] : '';
$current_user = $_SESSION['user']['username'];
$user_role = $_SESSION['user']['role'];

// Разрешенные таблицы (защита от SQL инъекций через имя таблицы)
$allowed_tables = ['matoi_repaints', 'texel_packs'];

if ($id > 0 && in_array($table, $allowed_tables)) {
    try {
        require 'db_connect.php';

        // 4. Определяем колонку автора в зависимости от таблицы
        $author_column = ($table === 'texel_packs') ? 'pack_author' : 'author';

        // 5. Проверка: принадлежит ли файл этому пользователю?
        $stmt = $db->prepare("SELECT $author_column as author, image_path, file_path FROM $table WHERE id = ?");
        $stmt->execute([$id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($item && ($item['author'] === $current_user || $user_role === 'admin')) {
            // 6. Удаление файлов с сервера (Опционально)
            // if (!empty($item['image_path']) && file_exists($item['image_path'])) {
            //     unlink($item['image_path']);
            // }
            // if (!empty($item['file_path']) && file_exists($item['file_path'])) {
            //     unlink($item['file_path']);
            // }

            // 7. Удаление записи из БД
            $deleteStmt = $db->prepare("DELETE FROM $table WHERE id = ?");
            $deleteStmt->execute([$id]);

            // Редирект обратно с успехом
            header("Location: your-adds.php?status=deleted");
            exit;
        } else {
            die("Ошибка: Вы не являетесь автором этого дополнения или оно не найдено.");
        }

    } catch (PDOException $e) {
        die("Ошибка базы данных: " . $e->getMessage());
    }
} else {
    die("Неверный запрос.");
}
?>
