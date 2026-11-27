<?php
$db = new PDO('sqlite:C:/xampp/GamesJustLike-data/gamesjustlike.sqlite');

$tables = $db->query("
    SELECT name FROM sqlite_master
    WHERE type='table' AND name NOT LIKE 'sqlite_%'
    ORDER BY name
")->fetchAll(PDO::FETCH_COLUMN);

foreach ($tables as $table) {
    $count = $db->query("SELECT COUNT(*) FROM \"$table\"")->fetchColumn();
    echo str_pad($table, 25) . $count . PHP_EOL;
}
