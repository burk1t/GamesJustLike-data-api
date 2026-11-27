<?php
require 'C:/xampp/htdocs/GamesJustLike-site/config/api_client.php';

try {
    $result = apiRequest('visitor-recommendations.php', 'POST', [
        'event_key' => 'test_visitor_2026_003',
        'product_id' => 22,
        'event_type' => 'click'
    ]);
    print_r($result);
} catch (Throwable $e) {
    echo 'ОШИБКА: ' . $e->getMessage() . PHP_EOL;
}
