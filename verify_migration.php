<?php

$sourcePath = 'C:/xampp/GamesJustLike-data/gamesjustlike.sqlite';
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

$epsilon = 0.000001;

function quoteIdentifier(string $name): string
{
    return '`' . str_replace('`', '``', $name) . '`';
}

function typeClass(string $type): string
{
    $type = strtoupper($type);

    if (preg_match('/INT|BOOL/', $type)) {
        return 'int';
    }

    if (preg_match('/REAL|FLOAT|DOUBLE|NUMERIC|DECIMAL/', $type)) {
        return 'number';
    }

    return 'string';
}

function sqliteInfo(PDO $pdo, string $table): array
{
    $stmt = $pdo->query('PRAGMA table_info(' . quoteIdentifier($table) . ')');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $columns = [];
    $primary = [];

    foreach ($rows as $row) {
        $name = $row['name'];
        $columns[$name] = ['type' => $row['type'] ?? ''];

        if ((int)$row['pk'] > 0) {
            $primary[(int)$row['pk']] = $name;
        }
    }

    ksort($primary);

    return [
        'columns' => $columns,
        'primary' => array_values($primary)
    ];
}

function mysqlInfo(PDO $pdo, string $table): array
{
    $stmt = $pdo->prepare(
        'SELECT COLUMN_NAME, DATA_TYPE
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = ?
         ORDER BY ORDINAL_POSITION'
    );

    $stmt->execute([$table]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $columns = [];

    foreach ($rows as $row) {
        $columns[$row['COLUMN_NAME']] = [
            'type' => $row['DATA_TYPE']
        ];
    }

    $stmt = $pdo->prepare(
        "SELECT COLUMN_NAME
         FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = ?
           AND CONSTRAINT_NAME = 'PRIMARY'
         ORDER BY ORDINAL_POSITION"
    );

    $stmt->execute([$table]);
    $primary = $stmt->fetchAll(PDO::FETCH_COLUMN);

    return [
        'columns' => $columns,
        'primary' => $primary
    ];
}

function canonicalValue(mixed $value, string $type): array
{
    if ($value === null) {
        return ['null'];
    }

    $class = typeClass($type);

    if ($class === 'int') {
        return ['int', (string)(int)$value];
    }

    if ($class === 'number') {
        return ['number', sprintf('%.12g', (float)$value)];
    }

    return ['string', (string)$value];
}

function rowKey(array $row, array $primary, array $columns): string
{
    $parts = [];

    foreach ($primary as $column) {
        $parts[] = canonicalValue(
            $row[$column] ?? null,
            $columns[$column]['type'] ?? ''
        );
    }

    return json_encode($parts, JSON_UNESCAPED_UNICODE);
}

function valuesEqual(
    mixed $a,
    mixed $b,
    string $typeA,
    string $typeB,
    float $epsilon
): bool {
    if ($a === null || $b === null) {
        return $a === $b;
    }

    $classA = typeClass($typeA);
    $classB = typeClass($typeB);

    if ($classA === 'int' && $classB === 'int') {
        return (string)(int)$a === (string)(int)$b;
    }

    if (
        in_array($classA, ['int', 'number'], true) &&
        in_array($classB, ['int', 'number'], true) &&
        is_numeric($a) &&
        is_numeric($b)
    ) {
        return abs((float)$a - (float)$b) <= $epsilon;
    }

    return (string)$a === (string)$b;
}

try {
    if (!is_file($sourcePath)) {
        throw new RuntimeException('Исходная SQLite-база не найдена.');
    }

    $src = new PDO(
        'sqlite:' . $sourcePath,
        null,
        null,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $src->exec('PRAGMA query_only = ON');

    require_once __DIR__ . '/config/database.php';
    $dst = getDatabaseConnection();

    $allOk = true;
    $report = [];
    $totalMissing = 0;
    $totalExtra = 0;
    $totalFieldErrors = 0;
    $totalStructureErrors = 0;
    $totalPostMigrationEvents = 0;
    $postMigrationEvents = [];
    $postMigrationAdminChanges = [];

    echo "ПОЛНАЯ ПРОВЕРКА МИГРАЦИИ SQLITE -> MYSQL\n";
    echo "Погрешность чисел: $epsilon\n\n";

    foreach ($tables as $table) {
        $sourceInfo = sqliteInfo($src, $table);
        $targetInfo = mysqlInfo($dst, $table);

        $errors = 0;
        $missing = 0;
        $extra = 0;
        $fieldErrors = 0;
        $details = [];

        if (!$sourceInfo['columns'] || !$targetInfo['columns']) {
            $errors++;
            $allOk = false;

            $report[$table] = [
                'status' => 'FAIL',
                'error' => 'Таблица отсутствует'
            ];

            echo "$table: FAIL — таблица отсутствует\n";
            continue;
        }

        $sourceColumns = array_keys($sourceInfo['columns']);
        $targetColumns = array_keys($targetInfo['columns']);

        sort($sourceColumns);
        sort($targetColumns);

        if ($sourceColumns !== $targetColumns) {
            $errors++;
            $details[] = 'Различается набор столбцов';
        }

        if ($sourceInfo['primary'] !== $targetInfo['primary']) {
            $errors++;
            $details[] = 'Различаются первичные ключи';
        }

        if (!$sourceInfo['primary']) {
            $errors++;
            $details[] = 'Не найден первичный ключ';
        }

        if ($errors === 0) {
            $sourceRows = $src->query(
                'SELECT * FROM ' . quoteIdentifier($table)
            )->fetchAll(PDO::FETCH_ASSOC);

            $targetRows = $dst->query(
                'SELECT * FROM ' . quoteIdentifier($table)
            )->fetchAll(PDO::FETCH_ASSOC);

            $sourceMap = [];
            $targetMap = [];

            foreach ($sourceRows as $row) {
                $key = rowKey(
                    $row,
                    $sourceInfo['primary'],
                    $sourceInfo['columns']
                );
                $sourceMap[$key] = $row;
            }

            foreach ($targetRows as $row) {
                $key = rowKey(
                    $row,
                    $targetInfo['primary'],
                    $sourceInfo['columns']
                );
                $targetMap[$key] = $row;
            }

            $missingKeys = array_diff_key($sourceMap, $targetMap);
            $extraKeys = array_diff_key($targetMap, $sourceMap);

            $missing = count($missingKeys);
            $extra = 0;
            $postMigrationEventCount = 0;
            $adminChanges = [];

            $sourceMaxId = 0;
            if ($table === 'user_events' && count($sourceRows) > 0) {
                $sourceMaxId = max(array_map(
                    fn($row) => (int)$row['id'],
                    $sourceRows
                ));
            }

            foreach ($extraKeys as $extraRow) {
                if (
                    $table === 'user_events' &&
                    (int)$extraRow['id'] > $sourceMaxId
                ) {
                    $postMigrationEventCount++;

                    $postMigrationEvents[] = [
                        'id' => (int)$extraRow['id'],
                        'product_id' => $extraRow['product_id'] ?? null,
                        'event_type' => $extraRow['event_type'] ?? null,
                        'created_at' => $extraRow['created_at'] ?? null
                    ];
                } else {
                    $extra++;
                }
            }

            foreach (array_intersect_key($sourceMap, $targetMap) as $key => $sourceRow) {
                $targetRow = $targetMap[$key];

                foreach ($sourceColumns as $column) {
                    if (!valuesEqual(
                        $sourceRow[$column],
                        $targetRow[$column],
                        $sourceInfo['columns'][$column]['type'],
                        $targetInfo['columns'][$column]['type'],
                        $epsilon
                    )) {
                        $expectedAdminChange = false;

                        if (
                            $table === 'users' &&
                            (int)$sourceRow['id'] === 1 &&
                            $column === 'role_id' &&
                            (int)$sourceRow[$column] === 3 &&
                            (int)$targetRow[$column] === 1
                        ) {
                            $expectedAdminChange = true;
                        }

                        if (
                            $table === 'users' &&
                            (int)$sourceRow['id'] === 1 &&
                            $column === 'is_admin' &&
                            (int)$sourceRow[$column] === 0 &&
                            (int)$targetRow[$column] === 1
                        ) {
                            $expectedAdminChange = true;
                        }

                        if ($expectedAdminChange) {
                            $adminChanges[] = [
                                'user_id' => 1,
                                'field' => $column,
                                'original_value' => $sourceRow[$column],
                                'current_value' => $targetRow[$column]
                            ];

                            $postMigrationAdminChanges[] = [
                                'user_id' => 1,
                                'field' => $column,
                                'original_value' => $sourceRow[$column],
                                'current_value' => $targetRow[$column]
                            ];
                        } else {
                            $fieldErrors++;

                            if (count($details) < 10) {
                                $details[] = [
                                    'key' => $key,
                                    'field' => $column
                                ];
                            }
                        }
                    }
                }
            }
        }

        $totalMissing += $missing;
        $totalExtra += $extra;
        $totalPostMigrationEvents += $postMigrationEventCount;
        $totalFieldErrors += $fieldErrors;
        $totalStructureErrors += $errors;

        $ok = (
            $missing === 0 &&
            $extra === 0 &&
            $fieldErrors === 0 &&
            $errors === 0 &&
            (count($sourceRows ?? []) + $postMigrationEventCount) === count($targetRows ?? [])
        );

        if (!$ok) {
            $allOk = false;
        }

        $report[$table] = [
            'sqlite_rows' => count($sourceRows ?? []),
            'mysql_rows' => count($targetRows ?? []),
            'missing_keys' => $missing,
            'extra_keys' => $extra,
            'post_migration_additions' => $postMigrationEventCount,
            'post_migration_admin_changes' => $adminChanges,
            'field_mismatches' => $fieldErrors,
            'structure_errors' => $errors,
            'details' => $details,
            'status' => $ok ? 'PASS' : 'FAIL'
        ];

        printf(
            "%-24s SQLite: %5d | MySQL: %5d | missing: %d | extra: %d | fields: %d | %s\n",
            $table,
            count($sourceRows ?? []),
            count($targetRows ?? []),
            $missing,
            $extra,
            $fieldErrors,
            $ok ? 'PASS' : 'FAIL'
        );

        foreach ($details as $detail) {
            if (is_array($detail)) {
                echo "  Отличие: ключ {$detail['key']}, поле {$detail['field']}\n";
            } else {
                echo "  $detail\n";
            }
        }
    }

    echo "\nПРОВЕРКА ВНЕШНИХ КЛЮЧЕЙ MYSQL\n";

    $fkRows = $dst->query(
        "SELECT CONSTRAINT_NAME, TABLE_NAME, COLUMN_NAME,
                REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME,
                ORDINAL_POSITION
         FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE()
           AND REFERENCED_TABLE_NAME IS NOT NULL
         ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION"
    )->fetchAll(PDO::FETCH_ASSOC);

    $groups = [];

    foreach ($fkRows as $row) {
        $key = $row['TABLE_NAME'] . '.' . $row['CONSTRAINT_NAME'];
        $groups[$key][] = $row;
    }

    $orphanCount = 0;

    foreach ($groups as $parts) {
        $child = $parts[0]['TABLE_NAME'];
        $parent = $parts[0]['REFERENCED_TABLE_NAME'];

        $joins = [];
        $notNull = [];

        foreach ($parts as $part) {
            $joins[] = 'c.' . quoteIdentifier($part['COLUMN_NAME']) .
                ' = p.' . quoteIdentifier($part['REFERENCED_COLUMN_NAME']);

            $notNull[] = 'c.' . quoteIdentifier($part['COLUMN_NAME']) . ' IS NOT NULL';
        }

        $sql = 'SELECT COUNT(*) FROM ' . quoteIdentifier($child) . ' c ' .
            'LEFT JOIN ' . quoteIdentifier($parent) . ' p ON ' .
            implode(' AND ', $joins) .
            ' WHERE ' . implode(' AND ', $notNull) .
            ' AND p.' . quoteIdentifier($parts[0]['REFERENCED_COLUMN_NAME']) . ' IS NULL';

        $bad = (int)$dst->query($sql)->fetchColumn();

        echo "$child -> $parent: $bad нарушенных связей\n";
        $orphanCount += $bad;
    }

    if ($orphanCount > 0) {
        $allOk = false;
    }

    echo "\nИТОГОВАЯ СВОДКА\n";
    echo "Отсутствующие ключи: $totalMissing\n";
    echo "Лишние ключи: $totalExtra\n";
    echo "Несовпадающие поля: $totalFieldErrors\n";
    echo "Ошибки структуры: $totalStructureErrors\n";
    echo "Нарушенные внешние связи: $orphanCount\n";

    $overallStatus = $allOk
        ? (($totalPostMigrationEvents + count($postMigrationAdminChanges)) > 0
            ? 'PASS_WITH_POST_MIGRATION_CHANGES'
            : 'PASS')
        : 'FAIL';

    $result = [
        'result' => $overallStatus,
        'post_migration_events' => $postMigrationEvents,
        'post_migration_admin_changes' => $postMigrationAdminChanges,
        'epsilon' => $epsilon,
        'tables' => $report,
        'total_missing_keys' => $totalMissing,
        'total_extra_keys' => $totalExtra,
        'total_field_mismatches' => $totalFieldErrors,
        'total_structure_errors' => $totalStructureErrors,
        'foreign_key_violations' => $orphanCount,
        'note' => 'Таблица messages создана после миграции и отсутствует в исходной SQLite.'
    ];

    file_put_contents(
        __DIR__ . '/migration_verification_report.json',
        json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    );

    echo "\nРЕЗУЛЬТАТ: " . $result['result'] . "\n";
    echo "Отчёт: migration_verification_report.json\n";

    exit($allOk ? 0 : 1);

} catch (Throwable $e) {
    fwrite(STDERR, "ОШИБКА ПРОВЕРКИ: " . $e->getMessage() . "\n");
    exit(2);
}