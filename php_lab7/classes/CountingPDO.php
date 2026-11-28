<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/profiler.php';

/**
 * Обгортка над PDOStatement: рахує кожен виклик execute().
 */
class CountingStatement extends PDOStatement
{
    public function execute(?array $params = null): bool
    {
        Profiler::countQuery();

        return parent::execute($params);
    }
}

/**
 * Обгортка над PDO: рахує виклики query() та exec();
 * виклики prepare()+execute() рахуються через CountingStatement.
 */
class CountingPDO extends PDO
{
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        Profiler::countQuery();

        return $fetchMode === null
            ? parent::query($query)
            : parent::query($query, $fetchMode, ...$fetchModeArgs);
    }

    public function exec(string $statement): int|false
    {
        Profiler::countQuery();

        return parent::exec($statement);
    }
}
