<?php
session_start();
require_once '../db_connection/db.php';
require_once '../includes/functions.php';

require_admin('admin_dashboard.php');

// Получаем статистику
$status_counts = $pdo->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$revenue = $pdo->query("SELECT SUM(total_price) FROM orders WHERE status = 'Выдан'")->fetchColumn();

// Получаем выручку по категориям
$revenue_data = $pdo->query("
    SELECT s.category, SUM(o.total_price) as sum_price 
    FROM orders o
    JOIN services s ON o.service_id = s.id
    WHERE o.status = 'Выдан'
    GROUP BY s.category 
    ORDER BY sum_price DESC
")->fetchAll(PDO::FETCH_ASSOC);

$total_revenue_val = array_sum(array_column($revenue_data, 'sum_price'));
$recent_orders = $pdo->query("SELECT o.*, u.fio FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5")->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>АДмин-панель</title>
    <link rel="stylesheet" href="../../static/css/style.css">
    <link rel="icon" type="image/svg+xml" href="../../static/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>
<header>
    <h1>Админ-панель</h1>
    <p>Добро пожаловать в админ-панель!</p>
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
    <h1 style="color: #3C342F;">Аналитическая панель</h1>
    <a href="admin.php">← Назад к заказам</a>

    <div class="status-grid">
        <?php 
        $status_map = ['Новый' => 'status-new', 'В работе' => 'status-work', 'Готов' => 'status-ready', 'Выдан' => 'status-done'];
        foreach ($status_map as $s => $css_class): 
        ?>
        <div class="status-card <?php echo $css_class; ?>">
            <h4><?php echo $s; ?></h4>
            <p><?php echo $status_counts[$s] ?? 0; ?></p>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="revenue-card">
        <h3>Общая выручка</h3>
        <p style="font-size: 32px; font-weight: bold; margin: 10px 0 0 0;"><?php echo number_format($revenue ?? 0, 0, ',', ' '); ?> ₽</p>
    </div>

    <h2>Выручка по категориям</h2>
    <table class="cart-table" style="width: 100%; border-collapse: collapse;">
        <tr style="background: #3C342F; color: #fff;">
            <th style="padding: 10px; text-align: left;">Категория</th>
            <th style="padding: 10px; text-align: left;">Выручка</th>
            <th style="padding: 10px; text-align: left;">Доля</th>
        </tr>
        <?php foreach ($revenue_data as $row): 
            $percent = ($total_revenue_val > 0) ? ($row['sum_price'] / $total_revenue_val * 100) : 0;
        ?>
        <tr>
            <td style="padding: 10px; border-bottom: 1px solid #ddd;"><?php echo htmlspecialchars($row['category']); ?></td>
            <td style="padding: 10px; border-bottom: 1px solid #ddd;"><?php echo number_format($row['sum_price'], 0, ',', ' '); ?> ₽</td>
            <td style="padding: 10px; border-bottom: 1px solid #ddd;"><?php echo round($percent, 1); ?>%</td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>

</body>
</html>