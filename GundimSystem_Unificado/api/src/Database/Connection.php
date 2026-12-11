<?php
declare(strict_types=1);

namespace App\Database;

use App\Config\Config;
use PDO;

final class Connection
{
    public static function create(): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;dbname=%s;charset=utf8mb4',
            Config::dbHost(),
            Config::dbName()
        );

        $pdo = new PDO($dsn, Config::dbUser(), Config::dbPass(), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS clientes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                pessoa_id INT UNSIGNED NULL,
                nome VARCHAR(191),
                cpf VARCHAR(20),
                telefone VARCHAR(50),
                email VARCHAR(191),
                rg VARCHAR(20),
                nome_genitora VARCHAR(120),
                observacao TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS pessoas (
                id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                nome VARCHAR(120) NOT NULL,
                cpf VARCHAR(11) NOT NULL UNIQUE,
                rg VARCHAR(20) NOT NULL,
                nome_genitora VARCHAR(120) NOT NULL,
                criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        $columns = $pdo->query('SHOW COLUMNS FROM clientes')->fetchAll();
        $names = array_column($columns, 'Field');
        if (!in_array('pessoa_id', $names, true)) $pdo->exec('ALTER TABLE clientes ADD COLUMN pessoa_id INT UNSIGNED NULL AFTER id');
        if (!in_array('rg', $names, true)) $pdo->exec('ALTER TABLE clientes ADD COLUMN rg VARCHAR(20) NULL AFTER email');
        if (!in_array('nome_genitora', $names, true)) $pdo->exec('ALTER TABLE clientes ADD COLUMN nome_genitora VARCHAR(120) NULL AFTER rg');

        return $pdo;
    }
}
