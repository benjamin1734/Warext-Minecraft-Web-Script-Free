<?php
declare(strict_types=1);

namespace Warext\MinecraftWeb\Database;

final class DatabaseManager
{
    private ?\PDO $pdo = null;

    /** @param array{host:string,port:int,database:string,username:string,password:string,charset:string} $config */
    public function __construct(private readonly array $config)
    {
    }

    public function connection(): \PDO
    {
        if ($this->pdo instanceof \PDO) {
            return $this->pdo;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $this->config['host'],
            $this->config['port'],
            $this->config['database'],
            $this->config['charset'],
        );

        $this->pdo = new \PDO(
            $dsn,
            $this->config['username'],
            $this->config['password'],
            [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                \PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        $this->pdo->exec("SET time_zone = '+00:00'");

        return $this->pdo;
    }
}
