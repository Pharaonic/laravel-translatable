<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Translatable\Support;

use Closure;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\Events\TransactionRolledBack;

/**
 * Callbacks that run once the outermost transaction commits, and are dropped
 * when the level they were registered at rolls back. Laravel's own
 * after-commit support starts at 8.19, so the lines share this one.
 *
 * Laravel lowers the transaction level without an event when a commit fails,
 * so an entry above the level a transaction ends at is dropped before anything
 * else runs: it never reaches a later, unrelated commit.
 *
 * Entries are keyed by connection name and removed when they run or are
 * dropped, so nothing outlives the transaction that registered it.
 *
 * A transaction opened without an event, as the one a test's RefreshDatabase
 * opens and never commits, does not count: the outermost transaction is the
 * first one opened above it, as with Laravel's own after-commit handling.
 *
 * @internal
 */
final class Transactions
{
    /**
     * @var array<string, list<array{level: int, callback: Closure}>>
     */
    private array $pending = [];

    /**
     * The levels opened without an event, per connection.
     *
     * @var array<string, int>
     */
    private array $base = [];

    /**
     * The level each connection was at after its last transaction event.
     *
     * @var array<string, int>
     */
    private array $seen = [];

    /**
     * Run the callback after the outermost transaction commits, or now when none is open.
     */
    public function afterCommit(ConnectionInterface $connection, Closure $callback): void
    {
        $name = self::name($connection);
        $level = $connection->transactionLevel();

        if ($level > ($this->seen[$name] ?? 0)) {
            // The levels opened since the last event began without one.
            $this->base[$name] = $level;
            $this->seen[$name] = $level;
        }

        $this->discardAbove($name, $level);

        if ($level <= ($this->base[$name] ?? 0)) {
            $callback();

            return;
        }

        $this->pending[$name][] = ['level' => $level, 'callback' => $callback];
    }

    /**
     * A transaction beginning at a level means the earlier ones at that level or above have ended.
     */
    public function began(TransactionBeginning $event): void
    {
        $name = (string) $event->connectionName;
        $level = $event->connection->transactionLevel();
        $below = $level - 1;

        if ($below > ($this->seen[$name] ?? 0)) {
            // The levels opened since the last event began without one.
            $this->base[$name] = $below;
        } else {
            $this->lower($name, $below);
        }

        $this->seen[$name] = $level;
        $this->discardAbove($name, $below);
    }

    public function committed(TransactionCommitted $event): void
    {
        $name = (string) $event->connectionName;
        $level = $event->connection->transactionLevel();
        $base = $this->ended($name, $level);

        // The transaction that committed was at $level + 1; anything above it ended unnoticed.
        $this->discardAbove($name, $level + 1);

        if (! isset($this->pending[$name])) {
            return;
        }

        if ($level > $base) {
            // A savepoint committed: its callbacks now belong to the enclosing transaction.
            $this->pending[$name] = array_map(
                fn (array $entry): array => ['level' => min($entry['level'], $level), 'callback' => $entry['callback']],
                $this->pending[$name],
            );

            return;
        }

        $entries = $this->pending[$name];
        unset($this->pending[$name]);

        foreach ($entries as $entry) {
            ($entry['callback'])();
        }
    }

    public function rolledBack(TransactionRolledBack $event): void
    {
        $name = (string) $event->connectionName;
        $level = $event->connection->transactionLevel();

        $this->ended($name, $level);
        $this->discardAbove($name, $level);
    }

    /**
     * The number of callbacks still waiting for a commit.
     */
    public function pending(): int
    {
        return array_sum(array_map('count', $this->pending));
    }

    private function discardAbove(string $name, int $level): void
    {
        if (! isset($this->pending[$name])) {
            return;
        }

        $kept = array_values(array_filter($this->pending[$name], fn (array $entry): bool => $entry['level'] <= $level));

        if ($kept === []) {
            unset($this->pending[$name]);
        } else {
            $this->pending[$name] = $kept;
        }
    }

    /**
     * The connection is at a level: the levels opened without an event above it ended.
     */
    private function lower(string $name, int $level): int
    {
        if (! isset($this->base[$name])) {
            return 0;
        }

        return $this->base[$name] = min($this->base[$name], $level);
    }

    /**
     * A transaction ended at a level.
     */
    private function ended(string $name, int $level): int
    {
        $this->seen[$name] = $level;

        return $this->lower($name, $level);
    }

    private static function name(ConnectionInterface $connection): string
    {
        return $connection instanceof Connection ? (string) $connection->getName() : '';
    }
}
