<?php
$c = require __DIR__ . '/config/config.php';
$p = new PDO('sqlite:' . $c['database']);

echo "=== СТОЛБЦЫ user_events ===\n";
foreach ($p->query("PRAGMA table_info(user_events)") as $r) {
    echo $r['name']
        . " | NOT NULL: " . $r['notnull']
        . " | DEFAULT: " . $r['dflt_value']
        . PHP_EOL;
}

echo "\n=== ВНЕШНИЕ КЛЮЧИ ===\n";
foreach ($p->query("PRAGMA foreign_key_list(user_events)") as $r) {
    print_r($r);
}
