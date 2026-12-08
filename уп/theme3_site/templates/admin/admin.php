<?php
require_once '../db_connection/db.php';
require_once '../includes/functions.php';
session_start();

// Защита админки: если не залогинен или не админ — выгоняем
require_admin('admin.php', 'Доступ запрещен. Эта страница только для администратора.');

// Обработка обновления статуса заказа
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    update_order_status($pdo, (int)$_POST['order_id'], trim($_POST['status'] ?? ''));
    header("Location: admin.php");
    exit;
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? trim($_GET['status']) : '';

$orders = fetch_orders($pdo, $search, $status_filter);

// Подсчет общей выручки со всех заказов
$total_revenue = array_sum(array_column($orders, 'total_price'));
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Панель администратора — Мимолётом в фотоплёнке</title>
    <link rel="stylesheet" href="../../static/css/style.css">
    <link rel="icon" type="image/svg+xml" href="../../static/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body>

<header>
    <h1>Панель управления заказами</h1>
    <p>Просмотр поступающих заявок, фильтрация и изменение статусов</p>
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
<div class="admin-container">
    
    <div class="revenue-box">
        Общая сумма по отображаемым заказам: <?php echo number_format($total_revenue, 2, '.', ' '); ?> ₽
    </div>

    <!-- Красивая форма фильтрации через CSS-классы -->
    <form method="GET" action="admin.php" class="filter-form">
        <input type="text" name="search" class="filter-input-new" value="<?php echo htmlspecialchars($search); ?>" placeholder="Поиск по ФИО или названию услуги...">
        
        <select name="status" class="filter-select-new">
            <option value="">Все доступные статусы</option>
            <?php echo status_options_html($status_filter); ?>
        </select>
        
        <button type="submit" class="btn-filter-submit">Применить фильтр</button>
        
        <?php if(!empty($search) || !empty($status_filter)): ?>
            <a href="admin.php" class="btn-filter-reset">Сбросить настройки</a>
        <?php endif; ?>
    </form>

    <!-- Таблица заказов в обертке -->
    <div class="admin-table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Клиент</th>
                    <th>Услуга (Вариант)</th>
                    <th>Кол-во</th>
                    <th>Сумма</th>
                    <th>Комментарий</th>
                    <th>Статус</th>
                    <th>Действие</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($orders)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 30px;" class="text-muted">Заказы не найдены. Скорректируйте фильтр.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><?php echo $order['id']; ?></td>
                            <td>
                                <b><?php echo htmlspecialchars($order['fio']); ?></b><br>
                                <small class="text-muted"><?php echo htmlspecialchars($order['email']); ?></small>
                            </td>
                            <td>
                                <b><?php echo htmlspecialchars($order['service_title']); ?></b><br>
                                <small style="color: var(--accent-color);">(<?php echo htmlspecialchars($order['service_category'] ? $order['service_category'] : 'Стандарт'); ?>)</small>
                            </td>
                            <td><?php echo $order['quantity']; ?> шт.</td>
                            <td><b><?php echo number_format($order['total_price'], 2, '.', ' '); ?> ₽</b></td>
                            <td style="max-width: 200px; font-size: 13px;">
                                <?php echo !empty($order['comment']) ? htmlspecialchars($order['comment']) : '<span class="text-none">нет</span>'; ?>
                            </td>
                            <td>
                                <?php 
                                $badgeClass = str_replace(' ', '', $order['status']); 
                                echo "<span class='status-badge status-{$badgeClass}'>{$order['status']}</span>"; 
                                ?>
                            </td>
                            <td>
                                <form method="POST" class="admin-action-inline">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <select name="status" class="select-status-inline">
                                        <?php echo status_options_html($order['status']); ?>
                                    </select>
                                    <button type="submit" name="update_status" class="btn-status-ok">ОК</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>