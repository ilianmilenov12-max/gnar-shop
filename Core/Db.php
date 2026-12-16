<?php

namespace Core;

use PDO;
use PDOException;

class Db
{
    private static ?PDO $instance = null;

    public static function load(): PDO
    {
        if (self::$instance === null) {
            $c = Config::get('db');
            if (!is_array($c) || empty($c['db_host'])) {
                throw new \Exception('Липсва db конфигурация в configs/app/config.json');
            }

            try {
                self::$instance = new PDO(
                    'mysql:host=' . $c['db_host'] . ';port=' . ($c['db_port'] ?? 3306) . ';dbname=' . $c['db_name'],
                    $c['db_user'],
                    $c['db_pass'],
                    [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
                    ]
                );
            } catch (PDOException $e) {
                throw new \Exception('Връзката с базата пропадна: ' . $e->getMessage());
            }
        }

        return self::$instance;
    }
}
