<?php
session_start();
require_once '../db_connection/db.php';

// Получаем все работы из таблицы портфолио
try {
    $stmt = $pdo->query("SELECT * FROM portfolio ORDER BY id DESC");
    $portfolio_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $portfolio_items = [];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Наши работы — Мимолётом в фотоплёнке</title>
    <link rel="stylesheet" href="../../static/css/style.css?v=17">
    <link rel="icon" type="image/svg+xml" href="../../static/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once '../includes/metrika.php'; metrika_counter(); ?>
</head>
<body>

<header>
    <h1>Наши работы</h1>
    <p>Примеры наших работ: проявка, сканирование и реставрация плёночных снимков.</p>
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
    <h2>Галерея наших фоторабот</h2>
    <p>Примеры наших работ: проявка, сканирование и реставрация плёночных снимков.</p>
    
    <div class="gallery">
        <?php if (count($portfolio_items) > 0): ?>
            <?php foreach ($portfolio_items as $item): ?>
            <div class="gallery-item">
                <img loading="lazy" decoding="async" width="600" height="300" src="<?php echo htmlspecialchars($item['image_url']); ?>" 
                    alt="<?php echo htmlspecialchars($item['title']); ?>">
                
                <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                <p><?php echo htmlspecialchars($item['description']); ?></p>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>В галерее пока нет работ. Добавьте их через админ-панель.</p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>