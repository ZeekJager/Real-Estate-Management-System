<?php

use PHPUnit\Framework\TestCase;

/**
 * Base class for tests against the seeded MySQL database. Each test creates
 * its own rows and removes them afterwards, so the seed data stays intact.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected static mysqli $db;
    private array $cleanup = [];

    public static function setUpBeforeClass(): void
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            self::$db = new mysqli(
                env('DB_HOST', '127.0.0.1'),
                env('DB_USER', 'root'),
                env('DB_PASSWORD', ''),
                env('DB_NAME', 'ethiohomes_data_base'),
                (int) env('DB_PORT', '3306')
            );
        } catch (mysqli_sql_exception $e) {
            self::markTestSkipped('No test database: ' . $e->getMessage());
        }
        self::$db->set_charset('utf8mb4');
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->cleanup) as [$sql, $params]) {
            mysqli_execute_query(self::$db, $sql, $params);
        }
        $this->cleanup = [];
    }

    /** Registers a statement to run after the test (in reverse order). */
    protected function cleanupWith(string $sql, array $params): void
    {
        $this->cleanup[] = [$sql, $params];
    }

    protected function createUser(string $password = 'secret-password'): array
    {
        $name = 'test_' . bin2hex(random_bytes(4));
        mysqli_execute_query(
            self::$db,
            "INSERT INTO user_table (first_name, last_name, user_name, user_email, user_password, user_phone, user_address, user_national_id, date)
             VALUES ('Test', 'User', ?, ?, ?, ?, '', ?, CURRENT_DATE())",
            [$name, "$name@example.com", password_hash($password, PASSWORD_DEFAULT), '09' . random_int(10000000, 99999999), (string) random_int(100000, 999999999)]
        );
        $id = self::$db->insert_id;
        $this->cleanupWith('DELETE FROM user_table WHERE user_id = ?', [$id]);
        return $this->fetch('SELECT * FROM user_table WHERE user_id = ?', [$id]);
    }

    protected function createHouse(int $owner_id, int $price = 500000, int $for_sale = 1): array
    {
        mysqli_execute_query(
            self::$db,
            "INSERT INTO house_table (house_image, house_name, house_price, house_location, house_bedroom, house_bathroom, house_area, buy_or_sale, date, user_id)
             VALUES ('h1.webp', 'Test house', ?, 'Bole', 3, 2, 120, ?, CURRENT_DATE(), ?)",
            [$price, $for_sale, $owner_id]
        );
        $id = self::$db->insert_id;
        $this->cleanupWith('DELETE FROM house_table WHERE house_id = ?', [$id]);
        return $this->fetch('SELECT * FROM house_table WHERE house_id = ?', [$id]);
    }

    protected function fetch(string $sql, array $params = []): ?array
    {
        return mysqli_fetch_assoc(mysqli_execute_query(self::$db, $sql, $params)) ?: null;
    }
}
