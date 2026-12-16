<?php
/**
 * Мигратор — прилага db/*.sql по ред и помни какво е минало в таблица migrations.
 *
 * Пуска се вътре в php контейнера:
 *   docker exec sites-php-apache-1 php /var/www/html/gnarshop/bin/migrate.php
 */

chdir(dirname(__DIR__));
require __DIR__ . '/../autoload.php';

use Core\Config;

$c = Config::get('db');
$dsnNoDb = 'mysql:host=' . $c['db_host'] . ';port=' . ($c['db_port'] ?? 3306);

$pdo = new PDO($dsnNoDb, $c['db_user'], $c['db_pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$c['db_name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$c['db_name']}`");
echo "База `{$c['db_name']}` е налична.\n";

$pdo->exec("CREATE TABLE IF NOT EXISTS migrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    filename VARCHAR(160) NOT NULL UNIQUE,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$applied = $pdo->query("SELECT filename FROM migrations")->fetchAll(PDO::FETCH_COLUMN);

$files = glob(__DIR__ . '/../db/*.sql');
sort($files);

$ran = 0;
foreach ($files as $file) {
    $name = basename($file);
    if (in_array($name, $applied, true)) {
        echo "· $name — вече е приложена\n";
        continue;
    }

    $sql = file_get_contents($file);

    // Махаме редовете-коментари преди сплитването — иначе коментар над CREATE TABLE
    // залепва за следващия statement и той бива пропуснат като „коментар".
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);

    $statements = array_filter(array_map('trim', preg_split('/;\s*\n/', $sql)));

    // Без транзакция: DDL-ът в MySQL прави implicit commit и я разваля.
    try {
        foreach ($statements as $stmt) {
            if ($stmt === '') continue;
            $pdo->exec($stmt);
        }
    } catch (Throwable $e) {
        echo "✗ $name пропадна: " . $e->getMessage() . "\n";
        exit(1);
    }

    $pdo->prepare("INSERT INTO migrations (filename) VALUES (?)")->execute([$name]);
    echo "✓ $name\n";
    $ran++;
}

echo $ran ? "\nПриложени: $ran миграции.\n" : "\nНяма нови миграции.\n";
