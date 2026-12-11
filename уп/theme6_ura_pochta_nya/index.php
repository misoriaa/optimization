<?php
require_once __DIR__ . '/templates/db_connection/db.php';
$stmt = $pdo->query("SELECT setting_value FROM site_settings WHERE setting_key = 'main_banner_url'");
$banner_data = $stmt->fetch();
$banner_url = $banner_data ? $banner_data['setting_value'] : 'default_banner.jpg';
session_start();

try {
    // Достаем услуги, сгруппированные по категориям
    $stmt = $pdo->query("SELECT * FROM services ORDER BY category ASC, price ASC");
    $all_services = $stmt->fetchAll();
    
    $grouped_services = [];
    foreach ($all_services as $service) {
        $cat_name = !empty($service['category']) ? $service['category'] : 'Разное';
        $grouped_services[$cat_name][] = $service;
    }
} catch (PDOException $e) {
    echo "Ошибка базы данных: " . $e->getMessage();
    $grouped_services = [];
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Мимолётом в фотоплёнке — Лаборатория аналоговой эстетики</title>
    <link rel="stylesheet" href="static/css/style.css?v=17">
    <link rel="icon" type="image/svg+xml" href="static/images/favicon.svg">
    <meta name="description" content="Фотолаборатория в Конаково: проявка и сканирование плёнки, печать, реставрация фотографий, онлайн-заказ.">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php require_once __DIR__ . '/templates/includes/metrika.php'; metrika_counter(); ?>
<meta property="og:title" content="Мимолётом в фотоплёнке | Конаково">
<meta property="og:description" content="Проявка и сканирование плёнки, печать и реставрация фотографий. Оформление заказа онлайн.">
<meta property="og:image" content="http://cf169318.tw1.ru/static/images/og-home.jpg">
<meta property="og:url" content="http://cf169318.tw1.ru/">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Мимолётом в фотоплёнке">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<link rel="stylesheet" href="static/css/newsletter.css?v=1">
</head>
<body>

<header>
    
    <h1>Мимолётом в фотоплёнке</h1>
    <p>Ламповость, застывшая во времени. Профессиональная проявка, оцифровка и художественные съёмки.</p>
</header>

<nav style="position: relative; display: flex; justify-content: center; align-items: center; gap: 10px;">
    <a href="index.php">Главная</a>
    <a href="templates/main_pages/catalog.php">Каталог работ</a>
    <a href="templates/main_pages/order.php">Оформить заказ</a>
    <a href="templates/main_pages/about.php">О нас</a>
    <a href="templates/main_pages/film-guide.php">Полезное</a>
    <?php if (isset($_SESSION['user_id'])): ?>
        <a href="templates/account/profile.php">Личный кабинет</a>

        <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1): ?>
            <div class="dropdown">
                <span class="dropdown-toggle" style="color: var(--accent-color); font-weight: bold;">Админ ▼</span>
                <div class="dropdown-menu">
                    <a href="templates/admin/admin.php">Управление заказами</a>
                    <a href="templates/admin/services_manage.php">Управление прейскурантом</a>
                    <a href="templates/admin/portfolio_manage.php">Управление портфолио</a>
                    <a href="templates/admin/admin_dashboard.php">Админ-панель</a>
                </div>
            </div>
        <?php endif; ?>

        <div class="nav-right-zone" style="margin-left: auto; display: flex; align-items: center; gap: 15px;">
            <span class="nav-user-name" style="color: #ede6da; font-size: 14px; opacity: 0.85; font-style: italic;">
                <?php echo htmlspecialchars($_SESSION['user_fio'] ?? 'Пользователь'); ?>
            </span>
            <a href="templates/account/profile.php?logout=1" class="nav-logout-btn" style="color: var(--accent-color);">Выйти</a>
        </div>
    <?php else: ?>
        <a href="templates/account/login.php" style="color: var(--accent-color); margin-left: auto;">Вход / Регистрация</a>
    <?php endif; ?>
</nav>

<div class="container" style="max-width: 1100px; background: transparent; box-shadow: none; border: none; padding: 0;">
<div class="main-banner">
    <img fetchpriority="high" decoding="async" src="<?php echo htmlspecialchars($banner_url); ?>" alt="Студия Мимолётом">
    
    <div class="banner-text">
        <h2>Наши Услуги</h2>
        <p>Выберите интересующее вас направление, чтобы открыть список категорий тарифов и перейти к оформлению.</p>
        <a href="templates/main_pages/order.php" class="btn-card-order" style="display:inline-block; margin-top:12px; padding:12px 28px; font-size:15px;">Оформить заказ онлайн</a>
    </div>
</div>

    <div class="services-grid">
        <?php if (empty($grouped_services)): ?>
            <p style="grid-column: 1/-1; text-align: center; color: #7a716a;">Прейскурант пуст.</p>
        <?php else: $index = 0; foreach ($grouped_services as $main_service => $items): $index++; ?>
            
            <div class="main-service-card" onclick="openModal('modal-group-<?php echo $index; ?>')">
                <div>
                    <span class="main-service-cat">Услуга</span>
                    <h3 class="main-service-title" style="margin-bottom: 15px;"><?php echo htmlspecialchars($main_service); ?></h3>
                    <p class="main-service-desc">
                        Доступно категорий и вариантов тарифов: <b><?php echo count($items); ?></b>. Нажмите для просмотра цен.
                    </p>
                </div>
                <div class="main-service-footer">
                    <span class="main-service-price" style="font-size: 14px; color: var(--accent-color);">Посмотреть варианты →</span>
                </div>
            </div>

            <div id="modal-group-<?php echo $index; ?>" class="custom-modal">
                <div class="modal-content">
                    <button type="button" class="close-modal-btn" aria-label="Закрыть" onclick="closeModal('modal-group-<?php echo $index; ?>')">&times;</button>
                    <h3 class="modal-service-title"><?php echo htmlspecialchars($main_service); ?></h3>
                    <p style="color: #7a716a; font-size: 14px; margin-bottom: 20px;">Доступные варианты выполнения тарифа:</p>
                    
                    <div class="modal-table-wrapper">
                        <table class="modal-services-table">
                            <thead>
                                <tr>
                                    <th>Категория / Спецификация тарифа</th>
                                    <th>Стоимость</th>
                                    <th>Действие</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td data-label="Тариф">
                                            <strong><?php echo htmlspecialchars($item['title']); ?></strong>
                                            <?php if (!empty($item['description'])): ?>
                                                <br><small style="color: #7a716a; font-weight: normal;"><?php echo htmlspecialchars($item['description']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Стоимость" style="font-weight: bold; color: var(--accent-color); white-space: nowrap;">
                                            <?php echo number_format($item['price'], 0, '.', ' '); ?> ₽
                                        </td>
                                        <td data-label="Действие"><a href="templates/main_pages/order.php" class="btn-card-order" style="padding: 6px 14px; font-size: 12px; display: inline-block; width: auto;">Выбрать</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        <?php endforeach; endif; ?>
    </div>

    <div class="checklist-box">
        <h2>Шпаргалка для идеального снимка</h2>
        <p style="color: #615853; margin-top: -5px; font-size: 14px;">Отметьте галочками эффекты, которые вы хотите видеть в вашем заказе, и мы покажем, как правильно указать это пожелание в комментарии.</p>
        <div class="checklist-ui">
            <div class="checklist-items">
                <label class="check-item"><input type="checkbox" id="chk-grain" onchange="updateChecklist()"><span>Хочу винтажную зернистость (Grain)</span></label>
                <label class="check-item"><input type="checkbox" id="chk-flash" onchange="updateChecklist()"><span>Хочу жесткую фотовспышку «в лоб»</span></label>
                <label class="check-item"><input type="checkbox" id="chk-blur" onchange="updateChecklist()"><span>Хочу легкое размытие движения (Motion blur)</span></label>
                <label class="check-item"><input type="checkbox" id="chk-curtain" onchange="updateChecklist()"><span>Нужен фон «белая занавеска»</span></label>
            </div>
            <div class="checklist-result">
                <h4>Скопируйте это в поле «Общие пожелания к заказу»:</h4>
                <div class="result-placeholder" id="checklist-text">Выберите пункты слева...</div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . "/templates/includes/newsletter_form.php"; ?>
<script>
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if(modal) modal.style.display = "flex";
}
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if(modal) modal.style.display = "none";
}
window.onclick = function(event) {
    if (event.target.classList.contains('custom-modal')) {
        event.target.style.display = "none";
    }
}
function updateChecklist() {
    const grain = document.getElementById('chk-grain').checked;
    const flash = document.getElementById('chk-flash').checked;
    const blur = document.getElementById('chk-blur').checked;
    const curtain = document.getElementById('chk-curtain').checked;
    let phrases = [];
    if (grain) phrases.push("добавьте аналоговую зернистость в стиле Polaroid");
    if (flash) phrases.push("направьте свет от вспышки в темную область для равномерного распределения");
    if (blur) phrases.push("сделайте легкое размытие движения для динамики кадра");
    if (curtain) phrases.push("в качестве фона используйте белую занавеску");
    const resultDiv = document.getElementById('checklist-text');
    if (phrases.length === 0) {
        resultDiv.innerText = "Выберите пункты слева...";
        resultDiv.style.color = "#a1958d";
    } else {
        resultDiv.innerText = "Здравствуйте! Пожалуйста, " + phrases.join(", а также ") + ".";
        resultDiv.style.color = "var(--main-color)";
    }
}
</script>
</body>
</html>