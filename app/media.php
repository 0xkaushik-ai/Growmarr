<?php
declare(strict_types=1);

/**
 * Uploaded images are stored in the database (in 1 MB chunks, to stay well
 * under per-value limits of hosted libSQL) instead of on disk, because
 * serverless filesystems are not persistent. They are served by
 * public/image.php with long-lived, versioned cache URLs.
 */
const MEDIA_CHUNK_BYTES = 1048576;

function media_store(string $bytes, string $mime, int $width, int $height): string
{
    $pdo = db();
    $sha = hash('sha256', $bytes);

    $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT INTO media (mime, size, sha256, width, height) VALUES (:mime, :size, :sha, :width, :height)')
            ->execute(['mime' => $mime, 'size' => strlen($bytes), 'sha' => $sha, 'width' => $width, 'height' => $height]);
        $id = (int) $pdo->lastInsertId();

        foreach (str_split($bytes, MEDIA_CHUNK_BYTES) as $seq => $chunk) {
            $statement = $pdo->prepare('INSERT INTO media_chunks (media_id, seq, data) VALUES (:id, :seq, :data)');
            $statement->bindValue(':id', $id, PDO::PARAM_INT);
            $statement->bindValue(':seq', $seq, PDO::PARAM_INT);
            $statement->bindValue(':data', $chunk, PDO::PARAM_LOB);
            $statement->execute();
        }
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }

    return '/image.php?id=' . $id . '&v=' . substr($sha, 0, 12);
}

/** Returns the media id referenced by a stored image URL, or null. */
function media_id_from_url(?string $url): ?int
{
    if ($url !== null && preg_match('#^/image\.php\?id=(\d+)(&|$)#', $url, $match)) {
        return (int) $match[1];
    }
    return null;
}

function media_delete(int $id): void
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM media_chunks WHERE media_id = :id')->execute(['id' => $id]);
        $pdo->prepare('DELETE FROM media WHERE id = :id')->execute(['id' => $id]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

/** @return array{mime: string, sha256: string, bytes: string}|null */
function media_fetch(int $id): ?array
{
    $statement = db()->prepare('SELECT mime, sha256, size FROM media WHERE id = :id');
    $statement->execute(['id' => $id]);
    $meta = $statement->fetch();
    if ($meta === false) {
        return null;
    }

    $statement = db()->prepare('SELECT data FROM media_chunks WHERE media_id = :id ORDER BY seq');
    $statement->execute(['id' => $id]);
    $bytes = '';
    while (($chunk = $statement->fetchColumn()) !== false) {
        $bytes .= is_resource($chunk) ? stream_get_contents($chunk) : (string) $chunk;
    }

    return ['mime' => (string) $meta['mime'], 'sha256' => (string) $meta['sha256'], 'bytes' => $bytes];
}
