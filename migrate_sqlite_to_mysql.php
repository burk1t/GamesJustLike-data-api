<?php
$sourcePath = 'C:/xampp/GamesJustLike-data/gamesjustlike.sqlite';
$password = getenv('GJL_DB_PASSWORD');

if (!$password) {
    die("ERROR: РќРµ Р·Р°РґР°РЅ РїР°СЂРѕР»СЊ MySQL.\n");
}

$tables = [
    'roles',
    'categories',
    'customer_groups',
    'preferences',
    'subcategories',
    'users',
    'products',
    'cart_items',
    'group_categories',
    'group_preferences',
    'product_preferences',
    'product_relations',
    'user_events',
    'user_preferences'
];

$schema = [];

$schema[] = "CREATE TABLE roles (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$schema[] = "CREATE TABLE categories (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$schema[] = "CREATE TABLE customer_groups (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL UNIQUE,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$schema[] = "CREATE TABLE preferences (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(100) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$schema[] = "CREATE TABLE subcategories (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    UNIQUE KEY uq_subcategory (category_id, name),
    CONSTRAINT fk_sub_category FOREIGN KEY (category_id)
        REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$schema[] = "CREATE TABLE users (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(191) NOT NULL UNIQUE,
    email VARCHAR(191) UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    group_id INT NOT NULL,
    is_admin TINYINT NOT NULL DEFAULT 0,
    is_active TINYINT NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    role_id INT DEFAULT 3,
    CONSTRAINT fk_user_group FOREIGN KEY (group_id)
        REFERENCES customer_groups(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$schema[] = "CREATE TABLE products (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    subcategory_id INT NOT NULL,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    developer VARCHAR(255),
    release_year INT,
    price DOUBLE NOT NULL DEFAULT 0,
    stock INT NOT NULL DEFAULT 0,
    age_rating VARCHAR(30),
    image_url TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    genre_text TEXT,
    tags TEXT,
    game_type VARCHAR(255),
    platforms TEXT,
    rating DOUBLE NOT NULL DEFAULT 0,
    publisher VARCHAR(255),
    languages TEXT,
    is_free TINYINT NOT NULL DEFAULT 0,
    steam_url TEXT,
    epic_url TEXT,
    gog_url TEXT,
    steam_price DOUBLE,
    epic_price DOUBLE,
    gog_price DOUBLE,
    currency VARCHAR(10) NOT NULL DEFAULT 'USD',
    CONSTRAINT fk_product_subcategory FOREIGN KEY (subcategory_id)
        REFERENCES subcategories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$schema[] = "CREATE TABLE cart_items (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_cart_user_product (user_id, product_id),
    CONSTRAINT fk_cart_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_cart_product FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$schema[] = "CREATE TABLE group_categories (
    group_id INT NOT NULL,
    category_id INT NOT NULL,
    coefficient DOUBLE NOT NULL,
    PRIMARY KEY (group_id, category_id),
    CONSTRAINT fk_gc_group FOREIGN KEY (group_id)
        REFERENCES customer_groups(id) ON DELETE CASCADE,
    CONSTRAINT fk_gc_category FOREIGN KEY (category_id)
        REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$schema[] = "CREATE TABLE group_preferences (
    group_id INT NOT NULL,
    preference_id INT NOT NULL,
    coefficient DOUBLE NOT NULL,
    PRIMARY KEY (group_id, preference_id),
    CONSTRAINT fk_gp_group FOREIGN KEY (group_id)
        REFERENCES customer_groups(id) ON DELETE CASCADE,
    CONSTRAINT fk_gp_preference FOREIGN KEY (preference_id)
        REFERENCES preferences(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$schema[] = "CREATE TABLE product_preferences (
    product_id INT NOT NULL,
    preference_id INT NOT NULL,
    coefficient DOUBLE NOT NULL,
    PRIMARY KEY (product_id, preference_id),
    CONSTRAINT fk_pp_product FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_pp_preference FOREIGN KEY (preference_id)
        REFERENCES preferences(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$schema[] = "CREATE TABLE product_relations (
    source_product_id INT NOT NULL,
    target_product_id INT NOT NULL,
    relation_type VARCHAR(100) NOT NULL,
    coefficient DOUBLE NOT NULL,
    PRIMARY KEY (source_product_id, target_product_id, relation_type),
    CONSTRAINT fk_pr_source FOREIGN KEY (source_product_id)
        REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_pr_target FOREIGN KEY (target_product_id)
        REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$schema[] = "CREATE TABLE user_events (
    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    product_id INT NULL,
    event_type VARCHAR(32) NOT NULL,
    event_key VARCHAR(191) UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_event_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_event_product FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$schema[] = "CREATE TABLE user_preferences (
    user_id INT NOT NULL,
    preference_id INT NOT NULL,
    value DOUBLE NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, preference_id),
    CONSTRAINT fk_up_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_up_preference FOREIGN KEY (preference_id)
        REFERENCES preferences(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$journalPath = __DIR__ . '/migration_journal.json';
$journal = [
    'started_at' => date(DATE_ATOM),
    'finished_at' => null,
    'status' => 'RUNNING',
    'tables' => [],
    'total_read' => 0,
    'total_inserted' => 0,
    'total_rejected' => 0
];
try {
    if (!file_exists($sourcePath)) {
        throw new Exception("SQLite-С„Р°Р№Р» РЅРµ РЅР°Р№РґРµРЅ: $sourcePath");
    }

    $src = new PDO('sqlite:' . $sourcePath);
    $src->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $broken = $src->query('PRAGMA foreign_key_check')->fetchAll(PDO::FETCH_ASSOC);
    if ($broken) {
        throw new Exception("Р’ SQLite РЅР°Р№РґРµРЅС‹ РЅР°СЂСѓС€РµРЅРёСЏ РІРЅРµС€РЅРёС… РєР»СЋС‡РµР№. РџРµСЂРµРЅРѕСЃ РѕСЃС‚Р°РЅРѕРІР»РµРЅ.");
    }

    $dst = new PDO(
        'mysql:host=127.0.0.1;port=3307;dbname=gamesjustlike;charset=utf8mb4',
        'gamesjustlike_api',
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $existing = $dst->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    if (count($existing) > 0) {
        throw new Exception(
            "Целевая база не пустая. Найдены таблицы: " . implode(', ', $existing)
        );
    }

    echo "Создание структуры MySQL...\n";
    foreach ($schema as $sql) {
        $dst->exec($sql);
    }

    echo "РЎС‚СЂСѓРєС‚СѓСЂР° СЃРѕР·РґР°РЅР°. РџРµСЂРµРЅРѕСЃ РґР°РЅРЅС‹С…...\n";

    $dst->beginTransaction();

    $total = 0;

    foreach ($tables as $table) {
        $journal['tables'][$table] = [
            'read' => 0,
            'inserted' => 0,
            'rejected' => 0,
            'committed' => 0
        ];
        $columns = $src->query("PRAGMA table_info(`$table`)")->fetchAll(PDO::FETCH_ASSOC);
        if (!$columns) {
            throw new Exception("РўР°Р±Р»РёС†Р° SQLite РЅРµ РЅР°Р№РґРµРЅР°: $table");
        }

        $names = array_column($columns, 'name');
        $quoted = array_map(fn($name) => '`' . str_replace('`', '``', $name) . '`', $names);
        $select = $src->query("SELECT * FROM `$table`");
        $insert = "INSERT INTO `$table` (" . implode(',', $quoted) .
                  ") VALUES (" . implode(',', array_fill(0, count($names), '?')) . ")";
        $stmt = $dst->prepare($insert);

        $count = 0;
        while ($row = $select->fetch(PDO::FETCH_NUM)) {
            $journal['tables'][$table]['read']++;

            try {
                $stmt->execute($row);
                $count++;
                $journal['tables'][$table]['inserted']++;
            } catch (Throwable $rowError) {
                $journal['tables'][$table]['rejected']++;
                throw new RuntimeException(
                    "Ошибка вставки в таблицу $table. Выполняется откат.",
                    0,
                    $rowError
                );
            }
        }

        $total += $count;
        $journal['total_read'] = array_sum(
            array_column($journal['tables'], 'read')
        );
        $journal['total_inserted'] = array_sum(
            array_column($journal['tables'], 'inserted')
        );
        $journal['total_rejected'] = array_sum(
            array_column($journal['tables'], 'rejected')
        );

        file_put_contents(
            $journalPath,
            json_encode($journal, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
        echo str_pad($table, 25) . $count . " записей\n";
    }

    $dst->commit();
    foreach ($journal['tables'] as &$entry) {
        $entry['committed'] = $entry['inserted'];
    }
    unset($entry);

    $journal['status'] = 'COMMIT';
    $journal['finished_at'] = date(DATE_ATOM);

    file_put_contents(
        $journalPath,
        json_encode($journal, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    );

    echo "\nУСПЕХ: перенесено $total записей.\n";
} catch (Throwable $e) {
    if (isset($dst) && $dst->inTransaction()) {
        $dst->rollBack();
    }
    echo "\nОШИБКА: " . $e->getMessage() . "\n";
    foreach ($journal['tables'] as &$entry) {
        $entry['committed'] = 0;
    }
    unset($entry);

    $journal['status'] = 'ROLLED_BACK';
    $journal['finished_at'] = date(DATE_ATOM);
    $journal['error'] = 'Миграция отменена из-за ошибки.';

    file_put_contents(
        $journalPath,
        json_encode($journal, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    );
    exit(1);
}

