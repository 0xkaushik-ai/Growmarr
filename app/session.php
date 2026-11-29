<?php
declare(strict_types=1);

/**
 * Stores PHP sessions in the application database. Required on serverless
 * hosts (Vercel), where each request may run on a different instance and the
 * filesystem is not shared. Writes are skipped when nothing changed, so a page
 * view normally costs a single read.
 */
final class DatabaseSessionHandler implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private array $loaded = [];

    public function __construct(private readonly int $lifetime)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function validateId(string $id): bool
    {
        return $this->load($id) !== null;
    }

    public function read(string $id): string|false
    {
        return $this->load($id)['data'] ?? '';
    }

    public function write(string $id, string $data): bool
    {
        $existing = $this->loaded[$id] ?? null;
        // Unchanged and not close to expiring: nothing to do.
        if ($existing !== null && $existing['data'] === $data && $existing['expires_at'] - time() > $this->lifetime / 2) {
            return true;
        }
        // Don't persist empty sessions for anonymous visitors that never had one.
        if ($existing === null && $data === '') {
            return true;
        }

        $expires = time() + $this->lifetime;
        db()->prepare('INSERT INTO sessions (id, data, expires_at) VALUES (:id, :data, :expires)
                       ON CONFLICT(id) DO UPDATE SET data = excluded.data, expires_at = excluded.expires_at')
            ->execute(['id' => $id, 'data' => $data, 'expires' => $expires]);
        $this->loaded[$id] = ['data' => $data, 'expires_at' => $expires];
        return true;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    public function destroy(string $id): bool
    {
        db()->prepare('DELETE FROM sessions WHERE id = :id')->execute(['id' => $id]);
        unset($this->loaded[$id]);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        $statement = db()->prepare('DELETE FROM sessions WHERE expires_at < :now');
        $statement->execute(['now' => time()]);
        return $statement->rowCount();
    }

    private function load(string $id): ?array
    {
        if (array_key_exists($id, $this->loaded)) {
            return $this->loaded[$id];
        }
        $statement = db()->prepare('SELECT data, expires_at FROM sessions WHERE id = :id AND expires_at > :now');
        $statement->execute(['id' => $id, 'now' => time()]);
        $row = $statement->fetch();
        if ($row === false) {
            return null; // not cached, so a newly written session id is still created
        }
        return $this->loaded[$id] = ['data' => (string) $row['data'], 'expires_at' => (int) $row['expires_at']];
    }
}
