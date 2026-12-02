<?php

require_once __DIR__ . '/DatabaseTestCase.php';

final class AuthTest extends DatabaseTestCase
{
    public function testHashedPasswordsVerify(): void
    {
        $user = $this->createUser('correct horse');

        $this->assertTrue(verify_user_password(self::$db, $user, 'correct horse'));
        $this->assertFalse(verify_user_password(self::$db, $user, 'wrong horse'));
    }

    public function testLegacyPlaintextPasswordIsUpgradedOnLogin(): void
    {
        $user = $this->createUser();
        mysqli_execute_query(self::$db, 'UPDATE user_table SET user_password = ? WHERE user_id = ?', ['plain12345', $user['user_id']]);
        $user = $this->fetch('SELECT * FROM user_table WHERE user_id = ?', [$user['user_id']]);

        $this->assertFalse(verify_user_password(self::$db, $user, 'not-it'));
        $this->assertTrue(verify_user_password(self::$db, $user, 'plain12345'));

        $stored = $this->fetch('SELECT user_password FROM user_table WHERE user_id = ?', [$user['user_id']])['user_password'];
        $this->assertStringStartsWith('$2y$', $stored);
        $this->assertTrue(password_verify('plain12345', $stored));
    }

    public function testCurrentUserRowLoadsTheSessionUser(): void
    {
        $user = $this->createUser();
        $_SESSION['user_id'] = $user['user_id'];
        $this->assertSame($user['user_name'], current_user_row(self::$db)['user_name']);

        unset($_SESSION['user_id']);
        $this->assertNull(current_user_row(self::$db));
    }

    public function testSeedUsersHaveHashedPasswords(): void
    {
        $plain = $this->fetch("SELECT COUNT(*) AS n FROM user_table WHERE user_password NOT LIKE '$2y$%'");
        $this->assertSame(0, (int) $plain['n']);
    }
}
