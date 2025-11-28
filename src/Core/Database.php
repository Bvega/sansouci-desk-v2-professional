<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Database Connection and Operations
 * PDO wrapper with prepared statements
 */
class Database
{
    private \PDO $pdo;

    public function __construct(array $config)
    {
        $dsn = "mysql:host={$config['host']};dbname={$config['database']};charset=utf8mb4";
        
        $this->pdo = new \PDO(
            $dsn,
            $config['username'],
            $config['password'],
            [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }

    public function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public function find(string $table, array $where = []): array
    {
        $sql = "SELECT * FROM {$table}";
        $params = [];

        if ($where) {
            $conditions = [];
            foreach ($where as $key => $value) {
                $conditions[] = "{$key} = ?";
                $params[] = $value;
            }
            $sql .= " WHERE " . implode(' AND ', $conditions);
        }

        return $this->query($sql, $params)->fetchAll();
    }

    public function findOne(string $table, array $where): ?array
    {
        $result = $this->find($table, $where);
        return $result[0] ?? null;
    }

    public function insert(string $table, array $data): int
    {
        $keys = array_keys($data);
        $placeholders = str_repeat('?,', count($keys) - 1) . '?';
        
        $sql = "INSERT INTO {$table} (" . implode(',', $keys) . ") VALUES ({$placeholders})";
        
        $this->query($sql, array_values($data));
        return (int) $this->pdo->lastInsertId();
    }

    public function update(string $table, array $data, array $where): int
    {
        $setParts = [];
        $params = [];

        foreach ($data as $key => $value) {
            $setParts[] = "{$key} = ?";
            $params[] = $value;
        }

        $whereParts = [];
        foreach ($where as $key => $value) {
            $whereParts[] = "{$key} = ?";
            $params[] = $value;
        }

        $sql = "UPDATE {$table} SET " . implode(', ', $setParts) . " WHERE " . implode(' AND ', $whereParts);
        
        return $this->query($sql, $params)->rowCount();
    }

    public function delete(string $table, array $where): int
    {
        $whereParts = [];
        $params = [];

        foreach ($where as $key => $value) {
            $whereParts[] = "{$key} = ?";
            $params[] = $value;
        }

        $sql = "DELETE FROM {$table} WHERE " . implode(' AND ', $whereParts);
        
        return $this->query($sql, $params)->rowCount();
    }

    public function getPdo(): \PDO
    {
        return $this->pdo;
    }
}
