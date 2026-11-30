<?php

namespace App;

use PDO;

/**
 * Creates one shared PDO connection from the DATABASE_URL environment variable.
 * Example: postgresql://user:password@host:5432/dbname?sslmode=require
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = self::connect(getenv('DATABASE_URL') ?: 'postgresql://gamevault:gamevault@127.0.0.1:5432/gamevault');
        }
        return self::$pdo;
    }

    public static function connect(string $url): PDO
    {
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['host'], $parts['path'])) {
            throw new \RuntimeException('DATABASE_URL is not a valid PostgreSQL URL');
        }
        parse_str($parts['query'] ?? '', $query);

        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s',
            $parts['host'],
            $parts['port'] ?? 5432,
            ltrim($parts['path'], '/')
        );
        if (!empty($query['sslmode'])) {
            $dsn .= ';sslmode=' . $query['sslmode'];
        }

        return new PDO($dsn, urldecode($parts['user'] ?? ''), urldecode($parts['pass'] ?? ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // every SQL error throws
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,                  // real prepared statements
        ]);
    }

    /** Used by tests to point the app at the test database. */
    public static function setConnection(PDO $pdo): void
    {
        self::$pdo = $pdo;
    }
}
