<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/csrf.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Политика конфиденциальности — TexelRailway</title>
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
            <h1>Политика конфиденциальности</h1>
            
            <div class="legal-content">
                <p>В TexelRailway мы бережно относимся к вашей приватности. Ниже — какие данные мы собираем, зачем используем и как вы можете ими управлять.</p>

                <h2>1. Какие данные мы собираем</h2>
                <ul>
                    <li><strong>Аккаунт:</strong> никнейм, email, а также Discord ID и аватар при входе через Discord.</li>
                    <li><strong>Контент:</strong> сведения о загруженных вами файлах и описаниях.</li>
                    <li><strong>Технические данные:</strong> IP, тип браузера, действия на сайте (для защиты и аналитики).</li>
                    <li><strong>Cookies:</strong> для авторизации и работы интерфейса.</li>
                </ul>

                <h2>2. Зачем мы используем данные</h2>
                <ul>
                    <li>Предоставление доступа к аккаунту и функциям сайта.</li>
                    <li>Публикация вашего контента и отображение авторства.</li>
                    <li>Поддержка и связь с пользователем.</li>
                    <li>Безопасность, предотвращение злоупотреблений и аналитика.</li>
                </ul>

                <h2>3. Discord-авторизация</h2>
                <p>При входе через Discord мы получаем только базовые данные профиля (ID, ник, аватар, email). Мы не имеем доступа к личным сообщениям или спискам серверов.</p>

                <h2>4. Хранение и защита</h2>
                <p>Мы применяем разумные технические меры защиты. Пароли хранятся в зашифрованном виде. Доступ к данным ограничен.</p>

                <h2>5. Передача третьим лицам</h2>
                <p>Мы не продаем и не передаем ваши данные третьим лицам, кроме случаев, предусмотренных законом.</p>

                <h2>6. Сроки хранения</h2>
                <p>Данные хранятся, пока активен ваш аккаунт и пока это необходимо для работы сервиса или выполнения законных требований.</p>

                <h2>7. Ваши права</h2>
                <p>Вы можете обновить данные профиля, а также запросить удаление аккаунта и данных через поддержку.</p>

                <h2>8. Изменения политики</h2>
                <p>Мы можем обновлять эту политику. Актуальная версия всегда доступна на этой странице.</p>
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
