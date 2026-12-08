<?php
require_once '../db_connection/db.php';
session_start();

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Обработка выхода из сессии
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Получаем актуальные данные пользователя
$user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$user_id]);
$userData = $user->fetch();

// Получаем историю заказов
$orders_stmt = $pdo->prepare("
    SELECT o.id, s.title AS service_title, s.category AS service_category, o.quantity, o.total_price, o.status, o.created_at 
    FROM orders o
    JOIN services s ON o.service_id = s.id
    WHERE o.user_id = ? 
    ORDER BY o.id DESC
");
$orders_stmt->execute([$user_id]);
$my_orders = $orders_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Личный профиль — Мимолётом в фотоплёнке</title>
    <link rel="stylesheet" href="../../static/css/style.css">
    <link rel="icon" type="image/svg+xml" href="../../static/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>

<header>
    <h1>Личный кабинет клиента</h1>
    <p>Добро пожаловать, <?php echo htmlspecialchars($userData['fio']); ?>!</p>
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
    
    <!-- Карточка пользователя с использованием твоего класса .profile-info -->
    <div class="profile-info">
        <h3>Ваши учетные данные:</h3>
        <p><strong>ФИО:</strong> <?php echo htmlspecialchars($userData['fio']); ?></p>
        <p><strong>Email (логин):</strong> <?php echo htmlspecialchars($userData['email']); ?></p>
        <p><strong>Статус в системе:</strong> <?php echo ($userData['is_admin'] == 1) ? '<span style="color:#2ecc71; font-weight:bold;">Администратор системы</span>' : 'Клиент'; ?></p>
    </div>

    <h2>История ваших заказов</h2>
    
    <?php if (empty($my_orders)): ?>
        <p style="text-align: center; padding: 25px;" class="text-muted">Вы еще не оформили ни одного заказа.</p>
    <?php else: ?>
        <div class="admin-table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>№ Заказа</th>
                        <th>Услуга (Вариант выполнения)</th>
                        <th>Количество</th>
                        <th>Итоговая сумма</th>
                        <th>Статус</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($my_orders as $order): ?>
                        <tr>
                            <td>#<?php echo $order['id']; ?></td>
                            <td>
                                <b><?php echo htmlspecialchars($order['service_title']); ?></b>
                                <br><small class="text-muted">(<?php echo htmlspecialchars($order['service_category'] ? $order['service_category'] : 'Стандартный вариант'); ?>)</small>
                            </td>
                            <td><?php echo $order['quantity']; ?> шт.</td>
                            <td><span class="price" style="font-size: 16px;"><?php echo number_format($order['total_price'], 2, '.', ' '); ?> ₽</span></td>
                            <td>
                                <?php 
                                    $badgeClass = str_replace(' ', '', $order['status']);
                                    echo "<span class='status-badge status-{$badgeClass}'>{$order['status']}</span>"; 
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
</body>
</html>