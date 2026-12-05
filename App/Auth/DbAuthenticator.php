<?php

namespace App\Auth;

use App\Models\User;
use Framework\Auth\SessionAuthenticator;
use Framework\Core\IIdentity;

/**
 * Class DbAuthenticator
 *
 * Authenticates users stored in the database table `users` (model App\Models\User). The parent SessionAuthenticator
 * does the rest: it creates a new session ID after the login, stores the ID of the user in the session and logs the
 * user out.
 *
 * @package App\Auth
 */
class DbAuthenticator extends SessionAuthenticator
{
    /**
     * A hash of a random password, verified instead of the hash of a user who does not exist. It gets the default cost
     * of this PHP version (10, since PHP 8.4 12), the same as the hashes created by password_hash().
     */
    private const DUMMY_HASH = '$2y$10$wp4tEysil4lU2i9zTYvikOrHzf7O2g2XzuhCOMByvf/TZrXEJHUmi';

    /**
     * Verifies the login and the password. Returns the same result (null) for an unknown login and a wrong password,
     * and it takes the same time in both cases, so an attacker cannot find out which logins exist.
     */
    protected function authenticate(string $username, #[\SensitiveParameter] string $password): ?IIdentity
    {
        // The login is sent as a parameter (?), never concatenated into the SQL (SQL injection). It is compared exactly,
        // only the letter case is ignored: the default comparison of the database ignores also accents and the width
        // of characters ("ädmin" = "admin"), so different spellings would log in to one account, each with its own
        // counter of failed attempts, and the limit of attempts (LoginThrottle) could be bypassed.
        $user = User::getAll('LOWER(`login`) = ? COLLATE utf8mb4_bin', [mb_strtolower($username)])[0] ?? null;
        // The password is verified also for an unknown login (against the dummy hash). Verifying a hash takes tens of
        // milliseconds, so without it the answer for an unknown login would be faster and the attacker could tell
        // the existing logins by measuring the time.
        $dummyHash = str_replace('$2y$10$', sprintf('$2y$%02d$', PASSWORD_BCRYPT_DEFAULT_COST), self::DUMMY_HASH);
        $hash = $user?->getPassword();
        if (!password_verify($password, $hash ?? $dummyHash) || $user === null) {
            return null;
        }
        // A hash with another cost (an older PHP version, docker/sql/02-data.sql) would take another time to verify than
        // the dummy hash. After a successful login it is replaced by a hash with the default settings.
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            try {
                $user->setPassword(password_hash($password, PASSWORD_DEFAULT));
                $user->save();
            } catch (\Throwable $e) {
                // the login itself succeeded, the old hash stays valid
                error_log('Vaiicko: the password hash of the user could not be updated: ' . $e->getMessage());
            }
        }
        return $user;
    }

    /**
     * Loads the logged-in user in every request by the ID stored in the session, so changes of the user (e.g. a new
     * role) apply immediately. A deleted user is logged out (null).
     */
    protected function loadIdentity(mixed $id): ?IIdentity
    {
        return User::getOne($id);
    }
}
