<?php
ini_set('log_errors', '1');
ini_set('error_log', 'C:/OSPanel/domains/localhost/server_debug.log');
$host = 'localhost';
$port = '3307';       // Если не сработает, поменяйте на '3306'
$db   = 'photofilm_db';
$user = 'root'; 
$pass = '';       // Если не сработает, поменяйте на '' (просто пустые кавычки)
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     die("Ошибка подключения к БД: " . $e->getMessage());
}
?>