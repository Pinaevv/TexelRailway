<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/csrf.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Условия использования — TexelRailway</title>
    <link rel="stylesheet" href="styles.css?v=<?php echo time(); ?>">
    <style>
        .legal-container { max-width: 800px; margin: 0 auto; padding: 100px 24px; text-align: center; }
        .update-date { color: #666; font-size: 14px; margin-bottom: 40px; text-transform: uppercase; letter-spacing: 1px; }
        .legal-content { line-height: 1.8; color: #a1a1a1; text-align: left; display: inline-block; width: 100%; }
        .legal-container h1 { font-size: 48px; font-weight: 800; color: #fff; margin-bottom: 10px; }
        .legal-content h2 { color: #fff; margin-top: 40px; margin-bottom: 15px; font-size: 24px; }
        .legal-content p { margin-bottom: 20px; font-size: 16px; }
        ul { margin-bottom: 20px; padding-left: 20px; }
        li { margin-bottom: 10px; }
    </style>
</head>
<body>

    <header class="navbar">
        <div class="container">
            <div class="logo-wrapper">
                <img src="images/texel_logo.png" alt="Logo" class="main-logo">
                <div class="logo">TexelRailway</div>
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
                <a href="https://discord.gg/M8q4B7yfNM" target="_blank">Discord</a>
            </nav>
            <?php if(!isset($_SESSION['user'])): ?>
                <a href="login.php" class="btn-login">Войти</a>
            <?php endif; ?>
        </div>
    </header>

    <main>
        <div class="legal-container">
            <p class="update-date">Последнее обновление: 3 февраля 2026</p>
            <h1>Условия использования</h1>
            
            <div class="legal-content">
                <p>Пользуясь TexelRailway, вы соглашаетесь с этими условиями.</p>

                <h2>1. Аккаунт и доступ</h2>
                <p>Вы несете ответственность за сохранность доступа к аккаунту и за действия, совершенные с вашего профиля.</p>

                <h2>2. Пользовательский контент</h2>
                <p>Загружая материалы (моды, текстуры, описания), вы подтверждаете, что имеете право на их публикацию. Вы предоставляете TexelRailway право отображать этот контент на сайте и в связанных разделах.</p>

                <h2>3. Запрещенные действия</h2>
                <ul>
                    <li>Загрузка вредоносных файлов или попытки взлома.</li>
                    <li>Массовые автоматические скачивания или парсинг.</li>
                    <li>Публикация чужого контента без разрешения правообладателя.</li>
                    <li>Оскорбления, спам и токсичное поведение.</li>
                </ul>

                <h2>4. Авторские права</h2>
                <p>Все материалы принадлежат их авторам. Запрещено перепубликовать файлы без указания прямой ссылки на TexelRailway и согласия автора.</p>

                <h2>5. Совместимость и ответственность</h2>
                <p>Проект не гарантирует работоспособность модификаций на всех версиях игры. Вы используете контент на свой риск.</p>

                <h2>6. Модерация</h2>
                <p>Администрация может удалять контент или блокировать аккаунты при нарушении правил.</p>

                <h2>7. Изменения условий</h2>
                <p>Мы можем обновлять правила. Актуальная версия всегда доступна на этой странице.</p>
            </div>
        </div>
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

</body>
</html>
