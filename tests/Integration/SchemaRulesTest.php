<?php

require_once __DIR__ . '/DatabaseTestCase.php';

/** Rules the handlers rely on the database to enforce. */
final class SchemaRulesTest extends DatabaseTestCase
{
    public function testOneRatingPerMemberPerHouse(): void
    {
        $owner = $this->createUser();
        $rater = $this->createUser();
        $house = $this->createHouse((int) $owner['user_id']);
        $this->cleanupWith('DELETE FROM house_rating_table WHERE house_id = ?', [$house['house_id']]);

        $insert = 'INSERT IGNORE INTO house_rating_table (from_user_id, house_id, rating) VALUES (?, ?, ?)';
        mysqli_execute_query(self::$db, $insert, [$rater['user_id'], $house['house_id'], 5]);
        mysqli_execute_query(self::$db, $insert, [$rater['user_id'], $house['house_id'], 1]);

        $this->assertSame(1, (int) $this->fetch('SELECT COUNT(*) AS n FROM house_rating_table WHERE house_id = ?', [$house['house_id']])['n']);
    }

    public function testPaymentReferencesAreUnique(): void
    {
        $owner = $this->createUser();
        $house = $this->createHouse((int) $owner['user_id']);
        $tx_ref = new_tx_ref();
        $this->cleanupWith('DELETE FROM transaction_table WHERE tx_ref = ?', [$tx_ref]);

        $insert = 'INSERT INTO transaction_table (house_id, house_price, saler_user_id, buyer_user_id, tx_ref) VALUES (?, 1, ?, ?, ?)';
        mysqli_execute_query(self::$db, $insert, [$house['house_id'], $owner['user_id'], $owner['user_id'], $tx_ref]);

        $this->expectException(mysqli_sql_exception::class);
        mysqli_execute_query(self::$db, $insert, [$house['house_id'], $owner['user_id'], $owner['user_id'], $tx_ref]);
    }

    public function testListingsAcceptOnlyTheRequiredColumns(): void
    {
        // MySQL strict mode: optional columns must have defaults.
        $owner = $this->createUser();
        $house = $this->createHouse((int) $owner['user_id'], 98000);

        $this->assertSame('', $house['image_2']);
        $this->assertSame(0.0, (float) $house['house_rating']);
        $this->assertSame(98000, (int) $house['house_price']);
    }

    public function testPhoneNumbersKeepLeadingZeros(): void
    {
        $user = $this->createUser();
        $this->assertStringStartsWith('09', $user['user_phone']);
    }
}
