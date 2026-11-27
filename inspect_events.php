<?php
$c = require __DIR__ . '/config/config.php';
$p = new PDO('sqlite:' . $c['database']);
foreach ($p->query("PRAGMA table_info(user_events)") as $r) {
    echo $r['name'] . ' | ' . $r['type'] . PHP_EOL;
}
