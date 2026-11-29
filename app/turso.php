<?php
declare(strict_types=1);

/**
 * Minimal Turso / libSQL client over the Hrana-over-HTTP v2 API (/v2/pipeline).
 *
 * It mirrors the subset of PDO this application uses (prepare/execute/fetch*,
 * query, exec, transactions, lastInsertId) so the rest of the code works
 * unchanged against either a local SQLite file (PDO) or Turso (this class).
 *
 * Streams are stateless (each call ends with a "close" request) except while a
 * transaction is open, when the server's baton is kept so BEGIN ... COMMIT run
 * on the same connection. Turso gives an open transaction about 5 seconds.
 */
final class TursoException extends PDOException
{
    public static function fromError(array $error, string $sql = ''): self
    {
        $code = (string) ($error['code'] ?? 'UNKNOWN');
        $exception = new self(sprintf('Turso error [%s]: %s', $code, (string) ($error['message'] ?? 'unknown error')));
        $exception->errorInfo = ['HY000', $code, (string) ($error['message'] ?? '')];
        return $exception;
    }
}

final class TursoConnection
{
    private string $url;
    private ?string $baton = null;
    private ?string $streamUrl = null;
    private bool $inTransaction = false;
    private ?string $lastInsertId = null;
    /** @var CurlHandle|null */
    private $curl = null;

    public function __construct(string $databaseUrl, private readonly string $authToken = '', private readonly int $timeout = 10)
    {
        // libsql://db-org.turso.io -> https://db-org.turso.io (plain http only for local servers)
        $url = preg_replace('#^(libsql|turso|wss)://#i', 'https://', trim($databaseUrl));
        $url = preg_replace('#^ws://#i', 'http://', (string) $url);
        if (!preg_match('#^https?://#i', (string) $url)) {
            throw new InvalidArgumentException('TURSO_DATABASE_URL must start with libsql://, https:// or http://');
        }
        $this->url = rtrim((string) $url, '/');
    }

    public function __destruct()
    {
        if ($this->baton !== null) {
            try {
                $this->pipeline([['type' => 'close']]);
            } catch (Throwable) {
                // The server closes idle streams by itself.
            }
        }
    }

    public function prepare(string $sql): TursoStatement
    {
        return new TursoStatement($this, $sql);
    }

    public function query(string $sql): TursoStatement
    {
        $statement = $this->prepare($sql);
        $statement->execute();
        return $statement;
    }

    /** Executes one or more statements without returning rows (Hrana "sequence"). */
    public function exec(string $sql): int
    {
        $this->trackTransaction($sql);
        $this->run(['type' => 'sequence', 'sql' => $sql]);
        return 0;
    }

    public function beginTransaction(): bool
    {
        $this->exec('BEGIN IMMEDIATE');
        return true;
    }

    public function commit(): bool
    {
        $this->exec('COMMIT');
        return true;
    }

    public function rollBack(): bool
    {
        $this->exec('ROLLBACK');
        return true;
    }

    public function inTransaction(): bool
    {
        return $this->inTransaction;
    }

    public function lastInsertId(?string $name = null): string|false
    {
        return $this->lastInsertId ?? false;
    }

    /** @internal Executes one statement and returns its Hrana result. */
    public function executeStatement(string $sql, array $params): array
    {
        $this->trackTransaction($sql);
        $stmt = ['sql' => $sql];
        if ($params !== [] && array_is_list($params)) {
            $stmt['args'] = array_map(self::encode(...), $params);
        } elseif ($params !== []) {
            $stmt['named_args'] = [];
            foreach ($params as $name => $value) {
                $stmt['named_args'][] = ['name' => ltrim((string) $name, ':@$'), 'value' => self::encode($value)];
            }
        }

        $response = $this->run(['type' => 'execute', 'stmt' => $stmt], $sql);
        $result = $response['result'] ?? [];
        if (isset($result['last_insert_rowid'])) {
            $this->lastInsertId = (string) $result['last_insert_rowid'];
        }
        return $result;
    }

    private function trackTransaction(string $sql): void
    {
        $keyword = strtoupper(strtok(ltrim($sql), " \t\r\n;") ?: '');
        if ($keyword === 'BEGIN') {
            $this->inTransaction = true;
        }
    }

    /** Sends one request; closes the stream afterwards unless a transaction is open. */
    private function run(array $request, string $sql = ''): array
    {
        $keyword = strtoupper(strtok(ltrim($request['sql'] ?? $request['stmt']['sql'] ?? ''), " \t\r\n;") ?: '');
        $ending = in_array($keyword, ['COMMIT', 'END', 'ROLLBACK'], true);

        $requests = [$request];
        $keepOpen = $this->inTransaction && !$ending;
        if (!$keepOpen) {
            $requests[] = ['type' => 'close'];
        }

        try {
            $results = $this->pipeline($requests);
        } catch (Throwable $exception) {
            $this->inTransaction = false;
            throw $exception;
        }

        if ($ending) {
            $this->inTransaction = false;
        }

        $first = $results[0] ?? null;
        if (!is_array($first) || ($first['type'] ?? '') !== 'ok') {
            if ($keyword === 'ROLLBACK') {
                return []; // nothing to roll back (e.g. the server already ended it)
            }
            if ($this->inTransaction && $this->baton === null) {
                $this->inTransaction = false;
            }
            throw TursoException::fromError(is_array($first) ? ($first['error'] ?? []) : [], $sql);
        }

        return $first['response'] ?? [];
    }

    private function pipeline(array $requests): array
    {
        $this->curl ??= curl_init();
        $endpoint = ($this->streamUrl ?? $this->url) . '/v2/pipeline';
        $headers = ['Content-Type: application/json', 'Accept: application/json'];
        if ($this->authToken !== '') {
            $headers[] = 'Authorization: Bearer ' . $this->authToken;
        }

        curl_setopt_array($this->curl, [
            CURLOPT_URL => $endpoint,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode(['baton' => $this->baton, 'requests' => $requests], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_ENCODING => '',
        ]);

        $body = curl_exec($this->curl);
        $status = (int) curl_getinfo($this->curl, CURLINFO_RESPONSE_CODE);
        if ($body === false || $status < 200 || $status >= 300) {
            $this->baton = null;
            $this->streamUrl = null;
            $detail = $body === false ? curl_error($this->curl) : 'HTTP ' . $status . ': ' . substr((string) $body, 0, 300);
            $exception = new TursoException('Turso request failed (' . $detail . ')');
            $exception->errorInfo = ['HY000', 'HTTP_' . $status, $detail];
            throw $exception;
        }

        $decoded = json_decode((string) $body, true, 512, JSON_THROW_ON_ERROR);
        $this->baton = isset($decoded['baton']) && is_string($decoded['baton']) ? $decoded['baton'] : null;
        $this->streamUrl = $this->baton !== null && !empty($decoded['base_url']) ? rtrim((string) $decoded['base_url'], '/') : null;

        return is_array($decoded['results'] ?? null) ? $decoded['results'] : [];
    }

    private static function encode(mixed $value): array
    {
        return match (true) {
            $value === null => ['type' => 'null'],
            is_bool($value) => ['type' => 'integer', 'value' => $value ? '1' : '0'],
            is_int($value) => ['type' => 'integer', 'value' => (string) $value],
            is_float($value) => ['type' => 'float', 'value' => $value],
            $value instanceof TursoBlob => ['type' => 'blob', 'base64' => base64_encode($value->bytes)],
            default => ['type' => 'text', 'value' => (string) $value],
        };
    }

    /** @internal */
    public static function decode(array $value): mixed
    {
        return match ($value['type'] ?? 'null') {
            'integer' => (int) $value['value'],
            'float' => (float) $value['value'],
            'text' => (string) $value['value'],
            'blob' => base64_decode((string) ($value['base64'] ?? ''), true) ?: '',
            default => null,
        };
    }
}

/** Wraps binary data so it is sent as a BLOB (PDO equivalent: PDO::PARAM_LOB). */
final class TursoBlob
{
    public function __construct(public readonly string $bytes)
    {
    }
}

final class TursoStatement
{
    private array $rows = [];
    private array $columns = [];
    private int $position = 0;
    private int $affected = 0;
    private array $bound = [];

    public function __construct(private readonly TursoConnection $connection, private readonly string $sql)
    {
    }

    public function bindValue(string|int $param, mixed $value, int $type = PDO::PARAM_STR): bool
    {
        $value = match (true) {
            $value === null || $type === PDO::PARAM_NULL => null,
            $type === PDO::PARAM_LOB => new TursoBlob(is_resource($value) ? (string) stream_get_contents($value) : (string) $value),
            $type === PDO::PARAM_INT => (int) $value,
            $type === PDO::PARAM_BOOL => (bool) $value,
            default => $value,
        };
        if (is_int($param)) {
            $this->bound[$param - 1] = $value; // PDO positions are 1-based
            ksort($this->bound);
        } else {
            $this->bound[ltrim($param, ':@$')] = $value;
        }
        return true;
    }

    public function execute(?array $params = null): bool
    {
        $result = $this->connection->executeStatement($this->sql, $params ?? $this->bound);
        $this->columns = array_map(static fn (array $column): string => (string) ($column['name'] ?? ''), $result['cols'] ?? []);
        $this->rows = $result['rows'] ?? [];
        $this->position = 0;
        $this->affected = (int) ($result['affected_row_count'] ?? 0);
        return true;
    }

    public function fetch(): array|false
    {
        if (!isset($this->rows[$this->position])) {
            return false;
        }
        $row = [];
        foreach ($this->rows[$this->position++] as $index => $value) {
            $row[$this->columns[$index] ?? (string) $index] = TursoConnection::decode($value);
        }
        return $row;
    }

    public function fetchAll(): array
    {
        $all = [];
        while (($row = $this->fetch()) !== false) {
            $all[] = $row;
        }
        return $all;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        if (!isset($this->rows[$this->position])) {
            return false;
        }
        $value = $this->rows[$this->position++][$column] ?? null;
        return $value === null ? false : TursoConnection::decode($value);
    }

    public function rowCount(): int
    {
        return $this->affected;
    }
}
