<?php

namespace Tests\Support;

use PDO;

/**
 * The database for the tests of the application (tests/App).
 *
 * The tests delete and insert data, so they never use the database of the application: the name is taken from
 * the variable TEST_DATABASE, by default "<MARIADB_DATABASE>_test" (in Docker it is created by
 * docker/sql/03-test-database.sh). A database whose name does not end with "_test" is refused.
 */
class TestDatabase
{
    private static ?PDO $pdo = null;

    /**
     * The name of the test database.
     */
    public static function name(): string
    {
        $name = getenv('TEST_DATABASE') ?: (getenv('MARIADB_DATABASE') ?: 'vaiicko') . '_test';
        if (!str_ends_with($name, '_test')) {
            throw new \LogicException("The test database '$name' must end with '_test', the tests delete its data.");
        }
        return $name;
    }

    /**
     * The variables of the environment for the application under test: the same as for the application, only
     * the database is the test one.
     *
     * @return array<string, string>
     */
    public static function environment(): array
    {
        return [
            'DB_HOST' => getenv('DB_HOST') ?: 'localhost',
            'MARIADB_DATABASE' => self::name(),
            'MARIADB_USER' => (string)getenv('MARIADB_USER'),
            'MARIADB_PASSWORD' => (string)getenv('MARIADB_PASSWORD'),
        ];
    }

    /**
     * The connection to the test database (the tests use it to prepare the data and to check the result).
     *
     * @throws \PDOException If the database is not available.
     */
    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $env = self::environment();
            self::$pdo = new PDO(
                "mysql:host={$env['DB_HOST']};dbname={$env['MARIADB_DATABASE']};charset=utf8mb4",
                $env['MARIADB_USER'],
                $env['MARIADB_PASSWORD'],
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        }
        return self::$pdo;
    }

    /**
     * Creates the tables by the same script as the database of the application (docker/sql/01-schema.sql), so the
     * tests cannot use a different structure.
     */
    public static function createSchema(): void
    {
        $pdo = self::pdo();
        $pdo->exec('DROP TABLE IF EXISTS `posts`, `users`');
        $pdo->exec(file_get_contents(__DIR__ . '/../../docker/sql/01-schema.sql'));
    }

    /**
     * Inserts a user with the given password, returns its id.
     */
    public static function insertUser(string $login, string $password, string $role = 'user'): int
    {
        // The lowest cost of the hash is enough for the tests and makes them faster
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 4]);
        self::pdo()->prepare('INSERT INTO `users` (`login`, `password`, `role`) VALUES (?, ?, ?)')
            ->execute([$login, $hash, $role]);
        return (int)self::pdo()->lastInsertId();
    }

    /**
     * Inserts a post of the user, returns its id.
     */
    public static function insertPost(int $userId, string $text): int
    {
        self::pdo()->prepare('INSERT INTO `posts` (`userId`, `text`) VALUES (?, ?)')->execute([$userId, $text]);
        return (int)self::pdo()->lastInsertId();
    }

    /**
     * Returns the row of the post, or null if it does not exist.
     *
     * @return array<string, mixed>|null
     */
    public static function findPost(int $id): ?array
    {
        $statement = self::pdo()->prepare('SELECT * FROM `posts` WHERE `id` = ?');
        $statement->execute([$id]);
        return $statement->fetch() ?: null;
    }

    /**
     * Returns the number of posts.
     */
    public static function countPosts(): int
    {
        return (int)self::pdo()->query('SELECT COUNT(*) FROM `posts`')->fetchColumn();
    }
}
