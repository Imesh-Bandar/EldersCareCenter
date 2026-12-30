<?php

/** One PDO connection per request. All application queries use native MySQL statements. */
final class Database
{
    private PDO $connection;

    public function __construct()
    {
        $host = getenv('DB_HOST') ?: '127.0.0.1';
        $port = getenv('DB_PORT') ?: '8889';
        $database = getenv('DB_NAME') ?: 'suwasewana';
        $password = getenv('DB_PASS');

        $this->connection = new PDO(
            "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4",
            getenv('DB_USER') ?: 'root',
            $password === false ? 'root' : $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ],
        );

        // Match the Colombo timezone used for visit times in PHP.
        $this->connection->exec("SET time_zone = '+05:30'");
    }

    /** Commit related changes together, including image and schedule updates. */
    public function transaction(callable $work): void
    {
        $this->connection->beginTransaction();
        try {
            $work();
            $this->connection->commit();
        } catch (Throwable $error) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }
            throw $error;
        }
    }

    public function lastId(): int
    {
        return (int) $this->connection->lastInsertId();
    }

    /** Reads return rows. For guarded writes, zero changes can indicate a stale visit. */
    public function run(string $sql, array $params = [], bool $allowEmpty = false): array
    {
        $statement = $this->connection->prepare($sql);
        $statement->execute($params);

        if ($statement->columnCount() > 0) {
            return $statement->fetchAll();
        }
        if (!$allowEmpty && $statement->rowCount() === 0) {
            throw new DomainException('No changes made. Check the details and refresh.');
        }
        return [];
    }
}
