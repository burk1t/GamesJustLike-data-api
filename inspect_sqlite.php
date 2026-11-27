<?php
$db = new PDO('sqlite:C:/xampp/GamesJustLike-data/gamesjustlike.sqlite');
$tables = $db->query("SELECT name, sql FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

foreach ($tables as $table) {
    echo "\n========== " . $table['name'] . " ==========\n";
    echo $table['sql'] . "\n";
}
