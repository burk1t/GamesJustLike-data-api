<?php
$c = require __DIR__ . '/config/config.php';
$p = new PDO('sqlite:' . $c['database']);

$r = $p->query("
    SELECT sql
    FROM sqlite_master
    WHERE type = 'table' AND name = 'user_events'
")->fetchColumn();

echo $r . PHP_EOL;
