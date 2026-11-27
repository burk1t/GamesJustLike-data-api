<?php
require __DIR__ . '/config/database.php';

try {
    $pdo = getDatabaseConnection();

    echo "MySQL: " . $pdo->query("SELECT VERSION()")->fetchColumn() . PHP_EOL;
    echo "База: " . $pdo->query("SELECT DATABASE()")->fetchColumn() . PHP_EOL;
    echo "Игры: " . $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn() . PHP_EOL;
} catch (Throwable $e) {
    echo "ОШИБКА: " . $e->getMessage() . PHP_EOL;
    exit(1);
}
