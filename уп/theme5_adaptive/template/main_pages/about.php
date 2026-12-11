<?php
session_start();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>О нас — Мимолётом в фотоплёнке</title>
    <link rel="stylesheet" href="../../static/css/style.css?v=17">
    <link rel="icon" type="image/svg+xml" href="../../static/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once '../includes/metrika.php'; metrika_counter(); ?>
</head>
<body>

<header>
    <h1>О нашей фотостудии</h1>
    <p>Мы — команда профессионалов, влюбленных в аналоговую фотографию. Наша студия была создана для тех, кто ценит «живой» кадр, неповторимую зернистость плёнки и магию ожидания готового снимка.</p>
</header>

<nav style="position: relative; display: flex; justify-content: center; align-items: center; gap: 10px;">
    <a href="../../index.php">Главная</a>
    <a href="../main_pages/catalog.php">Каталог работ</a>
    <a href="../main_pages/order.php">Оформить заказ</a>
    <a href="../main_pages/about.php">О нас</a>
    <a href="../main_pages/film-guide.php">Полезное</a>
    <?php if (isset($_SESSION['user_id'])): ?>
        <a href="../account/profile.php">Личный кабинет</a>

        <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
            <div class="dropdown">
                <span class="dropdown-toggle" style="color: var(--accent-color); font-weight: bold;">Админ ▼</span>
                <div class="dropdown-menu">
                    <a href="../admin/admin.php">Управление заказами</a>
                    <a href="../admin/services_manage.php">Управление прейскурантом</a>
                    <a href="../admin/portfolio_manage.php">Управление портфолио</a>
                    <a href="../admin/admin_dashboard.php">Админ-панель</a>
                </div>
            </div>
        <?php endif; ?>

        <div class="nav-right-zone" style="margin-left: auto; display: flex; align-items: center; gap: 15px;">
            <span class="nav-user-name" style="color: #ede6da; font-size: 14px; opacity: 0.85; font-style: italic;">
                <?php echo htmlspecialchars($_SESSION['user_fio'] ?? 'Пользователь'); ?>
            </span>
            <a href="../account/profile.php?logout=1" class="nav-logout-btn" style="color: var(--accent-color);">Выйти</a>
        </div>
    <?php else: ?>
        <a href="../account/login.php" style="color: var(--accent-color); margin-left: auto;">Вход / Регистрация</a>
    <?php endif; ?>
</nav>
<div class="container">
    <div class="contact-bar">
        <a href="https://yandex.com/maps/10812/konakovo/house/ulitsa_energetikov_19a/Z08YcQBmQEwFQFtsfXtwcHhqZw==/?from=mapframe&ll=36.776991%2C56.711493&z=16" target="_blank" rel="noopener noreferrer"> Конаково, ул. Энергетиков, д. 19</a>
        <a href="tel:+74950000000">+7 (495) 000-00-00</a>
        <a href="mailto:info@photofilm.ru">info@photofilm.ru</a>
        <a href="https://t.me/mimoletfoto">Telegram</a>
    </div>
<div class="map-container" style="margin-top: 30px; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
    <iframe loading="lazy" title="Карта проезда к фотолаборатории" src="https://yandex.ru/map-widget/v1/?um=constructor%3Af155eb984d7661d75694bcec080efa4cf28b66c5ddcbf1da9199adc15b3bc649&amp;source=constructor" width="500" height="400" frameborder="0"></iframe>
</div>
    <div class="about-section">
        <h2>Мимолётом в фотоплёнке</h2>
        <p>Мы — команда профессионалов, влюбленных в аналоговую фотографию. Наша студия была создана для тех, кто ценит «живой» кадр, неповторимую зернистость плёнки и магию ожидания готового снимка.</p>
        
        <h3>Почему выбирают нас?</h3>
        <ul>
            <li><strong>Профессиональная техника:</strong> используем только проверенное оборудование для проявки и сканирования.</li>
            <li><strong>Индивидуальный подход:</strong> от простой печати документов до художественной реставрации старых семейных архивов.</li>
            <li><strong>Любовь к деталям:</strong> мы понимаем, как важно сохранить атмосферу момента, поэтому бережно относимся к каждому негативу.</li>
        </ul>

        <p>Приходите к нам, чтобы вдохнуть новую жизнь в ваши воспоминания или создать серию кадров, которые останутся в истории.</p>
    </div>
</div>

</body>
</html>