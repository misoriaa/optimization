<?php
require_once '../db_connection/db.php';
session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: profile.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action_login'])) {
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);

        if (!empty($email) && !empty($password)) {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND password = ?");
            $stmt->execute([$email, $password]);
            $user = $stmt->fetch();

            if ($user) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_fio'] = $user['fio'];
                $_SESSION['is_admin'] = $user['is_admin'];
                header("Location: ../account/profile.php");
                exit;
            } else {
                $error = "Неверный Email или Пароль!";
            }
        } else {
            $error = "Заполните все поля!";
        }
    }

    if (isset($_POST['action_register'])) {
        $fio = trim($_POST['fio']);
        $email = trim($_POST['email']);
        $password = trim($_POST['password']);

        if (!empty($fio) && !empty($email) && !empty($password)) {
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$email]);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                app_log("register: отклонён некорректный email '$email'");
                http_response_code(400);
                $error = "Некорректный формат Email!";
            } elseif ($check->fetch()) {
                $error = "Пользователь с таким Email уже существует!";
            } else {
                $insert = $pdo->prepare("INSERT INTO users (fio, email, password, is_admin) VALUES (?, ?, ?, 0)");
                $insert->execute([$fio, $email, $password]);
                $success = "Регистрация успешна! Теперь вы можете войти.";
            }
        } else {
            $error = "Заполните все поля!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Авторизация — Мимолётом в фотоплёнке</title>
    <link rel="stylesheet" href="../../static/css/style.css">
    <link rel="icon" type="image/svg+xml" href="../../static/images/favicon.svg">
    <?php require_once '../includes/metrika.php'; metrika_counter(); ?>
</head>
<body>

<header>
    <h1>Личный кабинет фотоцентра</h1>
    <p>Вход в систему «Мимолётом в фотоплёнке»</p>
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
<div class="auth-container">
    <?php if(!empty($error)): ?>
        <div class="alert" style="background:#f2dede; color:#a94442; border:1px solid #ebccd1; margin-bottom:15px;"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if(!empty($success)): ?>
        <div class="alert success" style="margin-bottom:15px;"><?php echo $success; ?></div>
        <?php metrika_goal('register_success'); ?>
    <?php endif; ?>

    <div class="auth-tabs">
        <button type="button" class="auth-tab active" id="tab-login" onclick="switchTab('login')">Вход</button>
        <button type="button" class="auth-tab" id="tab-reg" onclick="switchTab('reg')">Регистрация</button>
    </div>

    <form action="login.php" method="POST" id="form-login">
        <div class="form-group">
            <label>Ваш Email:</label>
            <input type="email" name="email" required placeholder="example@mail.ru">
        </div>
        <div class="form-group">
            <label>Пароль:</label>
            <input type="password" name="password" required placeholder="******">
        </div>
        <button type="submit" name="action_login" class="btn">Войти в кабинет</button>
    </form>

    <form action="login.php" method="POST" id="form-reg" style="display: none;">
        <div class="form-group">
            <label>ФИО полностью:</label>
            <input type="text" name="fio" required placeholder="Иванов Иван Иванович">
        </div>
        <div class="form-group">
            <label>Email:</label>
            <input type="email" name="email" required placeholder="user@mail.ru">
        </div>
        <div class="form-group">
            <label>Придумайте пароль:</label>
            <input type="password" name="password" required placeholder="******">
        </div>
        <button type="submit" name="action_register" class="btn" style="background: var(--accent-color);">Зарегистрироваться</button>
    </form>
</div>

<script>
function switchTab(type) {
    const tl = document.getElementById('tab-login'), tr = document.getElementById('tab-reg');
    const fl = document.getElementById('form-login'), fr = document.getElementById('form-reg');
    if (type === 'login') {
        tl.classList.add('active'); tr.classList.remove('active');
        fl.style.display = 'block'; fr.style.display = 'none';
    } else {
        tr.classList.add('active'); tl.classList.remove('active');
        fl.style.display = 'none'; fr.style.display = 'block';
    }
}
</script>
</body>
</html>