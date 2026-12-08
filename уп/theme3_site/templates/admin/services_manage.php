<?php
require_once '../db_connection/db.php';
require_once '../includes/functions.php';
session_start();

// Проверка доступа
require_admin('services_manage.php');

// 1. Обработка добавления новой услуги
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_service'])) {
    $category = trim($_POST['category']);
    $title = trim($_POST['title']);
    $price = (float)$_POST['price'];
    $description = trim($_POST['description']);
    
    if (!empty($title) && $price >= 0) {
        $stmt = $pdo->prepare("INSERT INTO services (category, title, price, description) VALUES (?, ?, ?, ?)");
        $stmt->execute([$category, $title, $price, $description]);
        header("Location: services_manage.php");
        exit;
    }
}

// 2. Обработка быстрого изменения цены
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_price'])) {
    $id = (int)$_POST['id'];
    if (!isset($_POST['new_price']) || !is_numeric($_POST['new_price']) || (float)$_POST['new_price'] < 0) {
        app_log("update_price: отклонена некорректная цена (id=$id)");
        http_response_code(400);
        die("Цена должна быть неотрицательным числом.");
    }
    $new_price = (float)$_POST['new_price'];
    $stmt = $pdo->prepare("UPDATE services SET price = ? WHERE id = ?");
    $stmt->execute([$new_price, $id]);
    header("Location: services_manage.php");
    exit;
}

// 3. Удаление
if (isset($_GET['delete_id'])) {
    $stmt = $pdo->prepare("DELETE FROM services WHERE id = ?");
    $stmt->execute([(int)$_GET['delete_id']]);
    header("Location: services_manage.php");
    exit;
}

// Загрузка данных
$services = $pdo->query("SELECT * FROM services ORDER BY category, title")->fetchAll();
$categories = $pdo->query("SELECT DISTINCT category FROM services ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Управление прейскурантом</title>
    <link rel="stylesheet" href="../../static/css/style.css">
    <link rel="icon" type="image/svg+xml" href="../../static/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>

<header>
    <h1>Управление услугами и ценами</h1>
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

<div class="container" style="max-width: 1000px; margin: 20px auto;">
    
    <div class="form-section" style="background: #fff; padding: 20px; border: 1px solid #ede6da; margin-bottom: 20px;">
        <h3>Добавить новую услугу:</h3>
        <form method="POST" style="display: flex; gap: 10px; flex-wrap: wrap;">
            <input type="text" name="category" placeholder="Категория" list="cat-list" required>
            <datalist id="cat-list">
                <?php foreach($categories as $c): ?><option value="<?php echo htmlspecialchars($c); ?>"><?php endforeach; ?>
            </datalist>
            <input type="text" name="title" placeholder="Название (Тариф)" required>
            <input type="number" name="price" step="0.01" placeholder="Цена" required>
            <input type="text" name="description" placeholder="Описание">
            <button type="submit" name="add_service" class="btn">Добавить</button>
        </form>
    </div>

    <table class="cart-table">
        <thead>
            <tr>
                <th>Категория</th>
                <th>Название</th>
                <th>Цена (₽)</th>
                <th>Действие</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($services as $s): ?>
            <tr>
                <td><?php echo htmlspecialchars($s['category']); ?></td>
                <td><?php echo htmlspecialchars($s['title']); ?></td>
                <td>
                    <form method="POST" style="display: flex; gap: 5px;">
                        <input type="hidden" name="id" value="<?php echo $s['id']; ?>">
                        <input type="number" name="new_price" step="0.01" value="<?php echo (float)$s['price']; ?>" style="width: 80px;">
                        <button type="submit" name="update_price" class="btn-secondary">ОК</button>
                    </form>
                </td>
                <td>
                    <a href="?delete_id=<?php echo $s['id']; ?>" class="btn-danger" onclick="return confirm('Удалить?')">✕</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

</body>
</html>