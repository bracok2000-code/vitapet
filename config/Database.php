<?php

declare(strict_types=1);

/**
 * Clase de conexión a la base de datos MySQL (vitapet_db) usando PDO.
 * Estándar de codificación: PSR-12, PascalCase para clases, camelCase para métodos y variables.
 */
class Database
{
    private string $host = 'localhost';
    private string $dbName = 'vitapet_db';
    private string $username = 'root';
    private string $password = '';
    private string $charset = 'utf8mb4';
    private ?PDO $connection = null;

    /**
     * Retorna una instancia activa de PDO conectada a vitapet_db.
     */
    public function getConnection(): PDO
    {
        if ($this->connection !== null) {
            return $this->connection;
        }

        $dsn = "mysql:host={$this->host};dbname={$this->dbName};charset={$this->charset}";

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $this->connection = new PDO($dsn, $this->username, $this->password, $options);

        return $this->connection;
    }
}
