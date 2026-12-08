<?php
require_once '../db_connection/db.php';
require_once '../includes/functions.php';
session_start();

// Проверка прав
require_admin('portfolio_manage.php');

// Добавление новой работы
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_work'])) {
    $title = trim($_POST['title']);
    $desc = trim($_POST['description']);
    $url = trim($_POST['image_url']) ?: 'placeholder_work.jpg';

    if ($title === '') {
        app_log("add_work: отклонено пустое название работы");
        http_response_code(400);
        die("Название работы не может быть пустым.");
    }
    
    $stmt = $pdo->prepare("INSERT INTO portfolio (title, description, image_url) VALUES (?, ?, ?)");
    $stmt->execute([$title, $desc, $url]);
    header("Location: portfolio_manage.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Управление портфолио</title>
    <link rel="stylesheet" href="../../static/css/style.css">
    <link rel="icon" type="image/svg+xml" href="../../static/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
    <header>
    <h1>Панель управления портфолио</h1>
    <p>Добавление, редактирование и удаление работ из портфолио</p>
</header>
<nav style="position: relative; display: flex; justify-content: center; align-items: center; gap: 10px;">
    <a href="../main_pages/index.php">Главная</a>
    <a href="../main_pages/catalog.php">Каталог работ</a>
    <a href="../main_pages/order.php">Оформить заказ</a>
    <a href="../main_pages/about.php">О нас</a>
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
        <h1 style="color: var(--main-color);">Управление работами портфолио</h1>
        <form method="POST" style="margin-bottom: 30px;">
            <input type="text" name="title" placeholder="Название работы" required>
            <input type="text" name="description" placeholder="Описание">
            <input type="text" name="image_url" placeholder="Ссылка на фото (оставь пустым для заглушки)">
            <button type="submit" name="add_work" class="btn">Добавить в портфолио</button>
        </form>
    </div>
</body>
</html>