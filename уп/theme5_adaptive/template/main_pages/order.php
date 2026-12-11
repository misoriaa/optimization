<?php
require_once '../db_connection/db.php';
require_once '../includes/functions.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../account/login.php");
    exit;
}

$services = $pdo->query("SELECT * FROM services ORDER BY category, price")->fetchAll();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['final_submit_order'])) {
    $items = json_decode($_POST['cart_items'] ?? '[]', true);
    $comment = trim($_POST['comment']);

    if (!empty($items) && is_array($items)) {
        try {
            create_order($pdo, (int)$_SESSION['user_id'], $items, $comment);
            $message = "<div class='alert success'><b>Заказ оформлен!</b></div>";
            $order_done = true;
        } catch (InvalidArgumentException $e) {
            app_log("order: заказ отклонён - " . $e->getMessage());
            http_response_code(400);
            $message = "<div class='alert error'>Ошибка: " . htmlspecialchars($e->getMessage()) . "</div>";
        } catch (Exception $e) {
            $message = "<div class='alert error'>Ошибка: " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Оформить заказ — Мимолётом</title>
    <link rel="stylesheet" href="../../static/css/style.css?v=17">
    <link rel="icon" type="image/svg+xml" href="../../static/images/favicon.svg">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once '../includes/metrika.php'; metrika_counter(); ?>
</head>
<body>

<header>
    <h1>Онлайн-заказ</h1>
    <p>Добавляйте любые категории услуг в список и отправляйте общую заявку</p>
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
<div class="container order-container">
    <?php echo $message; ?>
    <?php if (!empty($order_done)) { metrika_goal('order_submit'); } ?>
    <div class="order-grid">
        <div class="card">
            <h3>1. Выберите услугу</h3>
            <select id="service_category" aria-label="Категория услуги" onchange="populateTitles()">
                <option value="" disabled selected>-- Выберите категорию --</option>
                <?php 
                $categories = array_unique(array_column($services, 'category'));
                foreach ($categories as $cat) echo "<option value='$cat'>$cat</option>";
                ?>
            </select>
            <div id="title_block" style="display:none; margin-top:15px;">
                <select id="service_id" aria-label="Тариф"></select>
            </div>
            <input type="number" id="quantity" inputmode="numeric" aria-label="Количество" value="1" min="1" style="margin-top:15px; width:100%;">
            <button class="btn-secondary" onclick="addToCart()" style="width:100%; margin-top:15px;">Добавить</button>
        </div>

        <div class="card">
            <h3>2. Список услуг</h3>
            <table class="cart-table" id="cart_table">
                <thead><tr><th>Услуга</th><th>Кол-во</th><th>Сумма</th><th>X</th></tr></thead>
                <tbody id="cart_tbody"></tbody>
            </table>
            <div class="total-price">Итого: <span id="cart_total">0</span> ₽</div>
            <form action="../main_pages/order.php" method="POST" onsubmit="return prepareFormSubmission()">
                <input type="hidden" name="cart_items" id="hidden_cart_items">
                <textarea name="comment" aria-label="Пожелания к заказу" placeholder="Пожелания..."></textarea>
                <button type="submit" name="final_submit_order" class="btn">Оформить</button>
            </form>
        </div>
    </div>
</div>
<script>
    // Передаем данные об услугах из PHP в JS
    const allServices = <?php echo json_encode($services); ?>;
</script>
<script src="../../JS/order_logic.js"></script>
</body>
</html>