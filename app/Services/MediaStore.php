<?php

namespace App\Services;

use App\Core\DB;

/** Writes and reads image bytes in media_contents. */
class MediaStore
{
    public static function put(int $mediaId, string $bytes): void
    {
        $stmt = DB::pdo()->prepare('INSERT INTO media_contents (media_id, data) VALUES (?, ?)');
        $stmt->bindValue(1, $mediaId, \PDO::PARAM_INT);
        $stmt->bindValue(2, $bytes, \PDO::PARAM_LOB);
        $stmt->execute();
    }

    /** Reads a value from the binary data column as a string. */
    public static function bytes(mixed $value): ?string
    {
        if (is_resource($value)) {
            $value = stream_get_contents($value);
        }

        return $value === null || $value === false ? null : (string) $value;
    }
}
