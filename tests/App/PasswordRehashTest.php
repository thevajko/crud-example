<?php

namespace Tests\App;

use Tests\Support\TestDatabase;

/**
 * A password hash with other settings than the dummy hash (e.g. cost 10 from docker/sql/02-data.sql on PHP 8.4+) would
 * let an attacker tell the existing logins by the time of the answer. App\Auth\DbAuthenticator replaces it after
 * a successful login.
 */
class PasswordRehashTest extends AppTestCase
{
    private function hashOf(int $userId): string
    {
        $stmt = TestDatabase::pdo()->prepare('SELECT `password` FROM `users` WHERE `id` = ?');
        $stmt->execute([$userId]);
        return (string)$stmt->fetchColumn();
    }

    public function testHashWithOtherSettingsIsReplacedAfterLogin(): void
    {
        // TestDatabase::insertUser() uses cost 4, not the default one
        $this->assertTrue(password_needs_rehash($this->hashOf($this->alice), PASSWORD_DEFAULT));

        $this->browser('alice');

        $hash = $this->hashOf($this->alice);
        $this->assertFalse(password_needs_rehash($hash, PASSWORD_DEFAULT));
        $this->assertTrue(password_verify('alice-password', $hash));
        $this->assertStatus(200, $this->browser('alice')->get('?c=post'));
    }

    public function testWrongPasswordDoesNotChangeTheHash(): void
    {
        $before = $this->hashOf($this->bob);
        $browser = $this->browser();
        $browser->get('?c=auth&a=login');
        $result = $browser->post('?c=auth&a=login', ['username' => 'bob', 'password' => 'wrong', 'submit' => '']);
        $this->assertNotSame(302, $result->status, 'the wrong password does not log in');
        $this->assertSame($before, $this->hashOf($this->bob));
    }
}
