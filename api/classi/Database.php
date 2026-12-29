<?php

class Database
{
    private static $pdo;

    public static function connessione()
    {
        if (!self::$pdo) {
            $c = require __DIR__ . '/../config.php';
            self::$pdo = new PDO(
                "mysql:host={$c['host']};dbname={$c['nome']};charset=utf8mb4",
                $c['utente'],
                $c['password'],
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        }
        return self::$pdo;
    }
}
