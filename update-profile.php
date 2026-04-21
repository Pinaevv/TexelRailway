<?php
require_once __DIR__ . '/bootstrap.php';
header('Content-Type: application/json');

try {
    require 'db_connect.php';
    require 'csrf.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            echo json_encode(['success' => false, 'message' => 'Ошибка CSRF']);
            exit;
        }
    }

    if (!isset($_SESSION['user'])) {
        echo json_encode(['success' => false, 'message' => 'Не авторизован']);
        exit;
    }

    $user_id = $_SESSION['user']['id'];
    $new_username = trim($_POST['username'] ?? '');
    $avatar_type = $_POST['avatar_type'] ?? 'keep';
    $new_avatar = $_SESSION['user']['avatar'];

    if (empty($new_username)) {
        echo json_encode(['success' => false, 'message' => 'Никнейм пуст']);
        exit;
    }

    if ($avatar_type === 'url' && !empty($_POST['avatar_url'])) {
        $new_avatar = trim($_POST['avatar_url']);
    } elseif ($avatar_type === 'upload' && isset($_FILES['avatar_file']) && $_FILES['avatar_file']['error'] === 0) {
        $ext = strtolower(pathinfo($_FILES['avatar_file']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($ext, $allowed, true)) {
            $max_size = 5 * 1024 * 1024;
            if ($_FILES['avatar_file']['size'] > $max_size) {
                echo json_encode(['success' => false, 'message' => 'Файл слишком большой']);
                exit;
            }

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $_FILES['avatar_file']['tmp_name']);
            finfo_close($finfo);
            $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!in_array($mime, $allowed_mimes, true)) {
                echo json_encode(['success' => false, 'message' => 'Недопустимый тип файла']);
                exit;
            }

            $upload_dir = 'uploads/avatars/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }

            $new_filename = 'avatar_' . $user_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $upload_path = $upload_dir . $new_filename;

            if (move_uploaded_file($_FILES['avatar_file']['tmp_name'], $upload_path)) {
                $new_avatar = $upload_path;
            }
        }
    }

    $old_username = $_SESSION['user']['username'];

    $stmt = $pdo->prepare("UPDATE users SET username = ?, avatar = ? WHERE id = ?");
    $result = $stmt->execute([$new_username, $new_avatar, $user_id]);

    if ($result) {
        if ($old_username !== $new_username) {
            $upd1 = $pdo->prepare("UPDATE matoi_repaints SET author = ? WHERE author = ?");
            $upd1->execute([$new_username, $old_username]);
            try {
                $upd2 = $pdo->prepare("UPDATE texel_packs SET pack_author = ? WHERE pack_author = ?");
                $upd2->execute([$new_username, $old_username]);
            } catch (Exception $e) {
                // Ignore if table missing
            }
        }

        $_SESSION['user']['username'] = $new_username;
        $_SESSION['user']['avatar'] = $new_avatar;
        echo json_encode(['success' => true, 'username' => $new_username, 'avatar' => $new_avatar]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка БД']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка сервера']);
}
