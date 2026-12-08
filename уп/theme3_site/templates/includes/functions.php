<?php
// Общие функции серверной части (вынесены из страниц для снижения сложности и дублирования)

const ORDER_STATUSES = ['Новый', 'В работе', 'Готов', 'Выдан'];

// Проверка прав администратора: при отказе - код 403 и завершение работы
function require_admin(string $source, string $message = 'Доступ запрещен.'): void {
    if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
        app_log("$source: доступ запрещён (нет прав администратора)");
        http_response_code(403);
        die($message);
    }
}

// HTML-список вариантов статуса с отметкой выбранного
function status_options_html(string $current): string {
    $html = '';
    foreach (ORDER_STATUSES as $status) {
        $selected = ($status === $current) ? ' selected' : '';
        $html .= "<option value=\"$status\"$selected>$status</option>\n";
    }
    return $html;
}

// Обновление статуса заказа с проверкой статуса и существования заказа
function update_order_status(PDO $pdo, int $order_id, string $new_status): void {
    if (!in_array($new_status, ORDER_STATUSES, true)) {
        app_log("update_status: отклонён недопустимый статус '$new_status' (order_id=$order_id)");
        http_response_code(400);
        die("Недопустимый статус заказа.");
    }

    $check = $pdo->prepare("SELECT id FROM orders WHERE id = ?");
    $check->execute([$order_id]);
    if (!$check->fetch()) {
        app_log("update_status: заказ не найден (order_id=$order_id)");
        http_response_code(404);
        die("Заказ не найден.");
    }

    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$new_status, $order_id]);
    app_log("update_status: заказ $order_id получил статус $new_status");
}

// Выборка заказов с поиском и фильтром по статусу
function fetch_orders(PDO $pdo, string $search, string $status_filter): array {
    $sql = "SELECT o.id, u.fio, u.email, s.title AS service_title, s.category AS service_category, o.quantity, o.total_price, o.status, o.created_at, o.comment
            FROM orders o
            JOIN users u ON o.user_id = u.id
            JOIN services s ON o.service_id = s.id";
    $where_clauses = [];
    $params = [];

    if (!empty($search)) {
        $where_clauses[] = "(u.fio LIKE ? OR s.title LIKE ? OR s.category LIKE ?)";
        array_push($params, "%$search%", "%$search%", "%$search%");
    }
    if (!empty($status_filter)) {
        $where_clauses[] = "o.status = ?";
        $params[] = $status_filter;
    }
    if (!empty($where_clauses)) {
        $sql .= " WHERE " . implode(" AND ", $where_clauses);
    }
    $sql .= " ORDER BY o.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Создание заказа из списка позиций корзины (в одной транзакции)
function create_order(PDO $pdo, int $user_id, array $items, string $comment): void {
    $pdo->beginTransaction();
    try {
        foreach ($items as $item) {
            $service_id = (int)($item['id'] ?? 0);
            $quantity = (int)($item['quantity'] ?? 0);

            if ($quantity < 1) {
                throw new InvalidArgumentException('Количество должно быть целым числом не меньше 1.');
            }

            $stmt = $pdo->prepare("SELECT price FROM services WHERE id = ?");
            $stmt->execute([$service_id]);
            $service = $stmt->fetch();
            if (!$service) {
                throw new InvalidArgumentException('Услуга не найдена.');
            }

            $total_price = $service['price'] * $quantity;
            $insert = $pdo->prepare("INSERT INTO orders (user_id, service_id, quantity, total_price, comment) VALUES (?, ?, ?, ?, ?)");
            $insert->execute([$user_id, $service_id, $quantity, $total_price, $comment]);
            app_log("order: создана позиция service_id=$service_id, quantity=$quantity, total_price=$total_price");
        }
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}
