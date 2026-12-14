<?php
declare(strict_types=1);

final class Db
{
    private static ?array $conn = null;

    public static function conn(): array
    {
        if (self::$conn !== null) {
            return self::$conn;
        }
        $cfg = require __DIR__ . '/../config/db.php'; // ['server'=>..., 'database'=>..., 'uid'=>..., 'pwd'=>...]

        $opts = [
            'Database'              => $cfg['database'],
            'Uid'                   => $cfg['uid'],
            'PWD'                   => $cfg['pwd'],
            'CharacterSet'          => 'UTF-8',
            'ReturnDatesAsStrings'  => true,
            'TrustServerCertificate'=> true,
        ];

        $conn = sqlsrv_connect($cfg['server'], $opts);
        if ($conn === false) {
            throw new RuntimeException('DB connect failed: ' . self::errors());
        }
        self::$conn = ['conn' => $conn];
        return self::$conn;
    }

    public static function errors(): string
    {
        return json_encode(sqlsrv_errors(), JSON_PARTIAL_OUTPUT_ON_ERROR);
    }

    /** Run a SELECT and return all rows as assoc arrays. */
    public static function query(string $sql, array $params = []): array
    {
        $stmt = sqlsrv_query(self::conn()['conn'], $sql, $params);
        if ($stmt === false) {
            throw new RuntimeException('Query failed: ' . self::errors());
        }
        $rows = [];
        while ($r = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
            $rows[] = $r;
        }
        sqlsrv_free_stmt($stmt);
        return $rows;
    }

    /** Run INSERT/UPDATE/DELETE; returns affected rows. */
    public static function exec(string $sql, array $params = []): int
    {
        $stmt = sqlsrv_query(self::conn()['conn'], $sql, $params);
        if ($stmt === false) {
            throw new RuntimeException('Exec failed: ' . self::errors());
        }
        $n = sqlsrv_rows_affected($stmt);
        sqlsrv_free_stmt($stmt);
        return $n === false ? 0 : $n;
    }
}