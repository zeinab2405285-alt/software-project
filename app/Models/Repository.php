<?php
declare(strict_types=1);

namespace SIS\Models;

use PDO;

/** Base class of the Repository pattern: every subclass talks to MySQL only through prepared statements. */
abstract class Repository
{
    public function __construct(protected PDO $db)
    {
    }

    protected function rows(string $sql, array $params = []): array
    {
        $s = $this->db->prepare($sql);
        $s->execute($params);
        return $s->fetchAll();
    }

    protected function row(string $sql, array $params = []): ?array
    {
        $s = $this->db->prepare($sql);
        $s->execute($params);
        return $s->fetch() ?: null;
    }

    protected function value(string $sql, array $params = []): mixed
    {
        $s = $this->db->prepare($sql);
        $s->execute($params);
        $v = $s->fetchColumn();
        return $v === false ? null : $v;
    }

    protected function run(string $sql, array $params = []): int
    {
        $s = $this->db->prepare($sql);
        $s->execute($params);
        return $s->rowCount();
    }

    protected function lastId(): int
    {
        return (int)$this->db->lastInsertId();
    }
}
