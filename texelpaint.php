<?php
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/csrf.php';
  require 'db_connect.php'; 
  
  // Helper function to check login status
  function isLoggedIn() {
      return isset($_SESSION['user']);
  }
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Тексельные окрасы | TexelRailway</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="styles.css">
</head>
<body class="paint-page fade-in">

  <header>
    <div class="header-inner">
      <a href="index.php" class="logo">
        <img src="images/texel_logo.png" alt="Logo">
        <span>TexelRailway.</span>
      </a>
      <nav class="paint-nav">
        <a href="index.php">Главная</a>
        <a href="texelpaint.php">Каталог окрасов</a>
      </nav>
      <div class="header-actions">
        <?php if (isLoggedIn()): ?>
           <div class="user-trigger">
              <img src="<?php echo htmlspecialchars($_SESSION['user']['avatar']); ?>" class="user-avatar-min">
           </div>
        <?php else: ?>
          <a href="login.php" class="btn-login">Войти</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main>
    <div class="paint-toolbar">
      <div>
        <h1>Тексельные окрасы</h1>
        <p>Подборка авторских текстур для подвижного состава в стиле Texel.</p>
      </div>
    </div>
    <div class="paints-grid">
      
      <div class="paint-card">
        <div class="paint-preview">
          <img src="images/paint1.jpg" alt="Preview">
        </div>
        <div class="paint-content">
          <h3 class="paint-title">Аммендорф Экспресс «Астра»</h3>
          <div class="paint-tags">
            <span class="tag">Пассажирские</span>
            <span class="tag">ЮКЖД</span>
          </div>
          <div class="paint-author">Автор: Аноним</div>
          
          <div class="paint-actions">
            <button class="btn-install">Установить</button>
            <div class="paint-stats">
              <span class="heart-icon">❤️</span> 15
            </div>
          </div>
        </div>
      </div>

      <div class="paint-card">
        <div class="paint-preview">
          <img src="images/paint2.jpg" alt="Preview">
        </div>
        <div class="paint-content">
          <h3 class="paint-title">Цистерна ТЦ-4, грузовая компания</h3>
          <div class="paint-tags">
            <span class="tag">Грузовые</span>
          </div>
          <div class="paint-author">Автор: Ilyxa</div>
          
          <div class="paint-actions">
            <button class="btn-install">Установить</button>
            <div class="paint-stats">
              <span class="heart-icon">❤️</span> 8
            </div>
          </div>
        </div>
      </div>

      <div class="paint-card">
        <div class="paint-preview">
          <img src="images/paint3.jpg" alt="Preview">
        </div>
        <div class="paint-content">
          <h3 class="paint-title">ЭР2-983 Электропоезд</h3>
          <div class="paint-tags">
            <span class="tag">Моторвагонные</span>
            <span class="tag">СССР</span>
          </div>
          <div class="paint-author">Автор: Verix777</div>
          
          <div class="paint-actions">
            <button class="btn-install">Установить</button>
            <div class="paint-stats">
              <span class="heart-icon">❤️</span> 42
            </div>
          </div>
        </div>
      </div>

       <div class="paint-card">
        <div class="paint-preview">
          <img src="images/paint4.jpg" alt="Preview">
        </div>
        <div class="paint-content">
          <h3 class="paint-title">Дизельный вагон 16-3001</h3>
          <div class="paint-tags">
            <span class="tag">Спецсостав</span>
          </div>
          <div class="paint-author">Автор: zd_main</div>
          
          <div class="paint-actions">
            <button class="btn-install">Установить</button>
            <div class="paint-stats">
              <span class="heart-icon">❤️</span> 5
            </div>
          </div>
        </div>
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


