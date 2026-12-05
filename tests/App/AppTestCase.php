<?php

namespace Tests\App;

use PHPUnit\Framework\TestCase;
use Tests\Support\Browser;
use Tests\Support\HttpResult;
use Tests\Support\TestDatabase;
use Tests\Support\TestServer;

/**
 * The base of the tests of the application: the application runs in the built-in PHP server with the test database,
 * the tests send requests to it like a browser (see Browser) and check the response and the data in the database.
 *
 * Before every test the database contains the same data: users alice and bob (role user) and admin, every user has
 * one post. Without the test database, the tests are skipped (see TestDatabase).
 */
abstract class AppTestCase extends TestCase
{
    private static ?TestServer $server = null;

    protected int $alice;
    protected int $bob;
    protected int $admin;
    protected int $alicePost;
    protected int $bobPost;
    protected int $adminPost;

    public static function setUpBeforeClass(): void
    {
        try {
            TestDatabase::createSchema();
        } catch (\PDOException $e) {
            // In CI (TESTS_REQUIRE_DB=1) a missing database is an error. A skip in setUpBeforeClass() is not caught
            // by phpunit --fail-on-skipped, so the tests of the application would be silently not run.
            if (getenv('TESTS_REQUIRE_DB')) {
                self::fail('The test database ' . TestDatabase::name() . ' is not available: ' . $e->getMessage());
            }
            self::markTestSkipped('The test database ' . TestDatabase::name() . ' is not available ('
                . $e->getMessage() . '). See the section Tests in README.md.');
        }
        self::$server = new TestServer(TestDatabase::environment());
    }

    public static function tearDownAfterClass(): void
    {
        self::$server?->stop();
        self::$server = null;
    }

    protected function setUp(): void
    {
        $pdo = TestDatabase::pdo();
        $pdo->exec('DELETE FROM `posts`');
        $pdo->exec('DELETE FROM `users`');

        $this->alice = TestDatabase::insertUser('alice', 'alice-password');
        $this->bob = TestDatabase::insertUser('bob', 'bob-password');
        $this->admin = TestDatabase::insertUser('admin', 'admin-password', 'admin');
        $this->alicePost = TestDatabase::insertPost($this->alice, 'Post of Alice');
        $this->bobPost = TestDatabase::insertPost($this->bob, 'Post of Bob');
        $this->adminPost = TestDatabase::insertPost($this->admin, 'Post of the admin');
    }

    /**
     * A new browser (a new session), logged in as the given user, or anonymous if $login is null.
     */
    protected function browser(?string $login = null): Browser
    {
        $browser = new Browser(self::$server->getBaseUrl());
        if ($login !== null) {
            $browser->login($login, "$login-password");
        }
        return $browser;
    }

    /**
     * Checks the status code; on failure the message contains the log of the server (e.g. a PHP error).
     */
    protected function assertStatus(int $expected, HttpResult $result): void
    {
        $this->assertSame($expected, $result->status, "Unexpected status code. Server log:\n" . self::$server->getLog());
    }

    /**
     * Checks the redirect to the login page (an anonymous user wanted to do something that requires the login).
     */
    protected function assertRedirectToLogin(HttpResult $result): void
    {
        $this->assertStatus(302, $result);
        $this->assertStringContainsString('c=auth&a=login', (string)$result->location);
    }
}
