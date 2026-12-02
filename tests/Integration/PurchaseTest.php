<?php

require_once __DIR__ . '/DatabaseTestCase.php';

final class PurchaseTest extends DatabaseTestCase
{
    public function testAPurchaseIsRecordedOnceWithTotalsAndTheListingRemoved(): void
    {
        $seller = $this->createUser();
        $buyer = $this->createUser();
        $house = $this->createHouse((int) $seller['user_id'], 750000, 1);
        $tx_ref = new_tx_ref();
        $this->cleanupWith('DELETE FROM transaction_table WHERE tx_ref = ?', [$tx_ref]);

        $payment = ['tx_ref' => $tx_ref, 'house_id' => (int) $house['house_id'], 'amount' => 750000, 'buyer_id' => (int) $buyer['user_id']];

        $this->assertTrue(record_purchase(self::$db, $payment));
        $this->assertFalse(record_purchase(self::$db, $payment), 'the same payment must not be recorded twice');

        $transaction = $this->fetch('SELECT * FROM transaction_table WHERE tx_ref = ?', [$tx_ref]);
        $this->assertSame(750000, (int) $transaction['house_price']);
        $this->assertSame((int) $seller['user_id'], (int) $transaction['saler_user_id']);

        $seller_after = $this->fetch('SELECT house_sold, total_sales FROM user_table WHERE user_id = ?', [$seller['user_id']]);
        $buyer_after = $this->fetch('SELECT house_bought, total_expense FROM user_table WHERE user_id = ?', [$buyer['user_id']]);
        $this->assertSame(['house_sold' => 1, 'total_sales' => 750000], array_map('intval', $seller_after));
        $this->assertSame(['house_bought' => 1, 'total_expense' => 750000], array_map('intval', $buyer_after));

        $this->assertNull($this->fetch('SELECT house_id FROM house_table WHERE house_id = ?', [$house['house_id']]));
    }

    public function testRentalsUpdateTheRentalCounters(): void
    {
        $owner = $this->createUser();
        $tenant = $this->createUser();
        $house = $this->createHouse((int) $owner['user_id'], 12000, 0);
        $tx_ref = new_tx_ref();
        $this->cleanupWith('DELETE FROM transaction_table WHERE tx_ref = ?', [$tx_ref]);

        $this->assertTrue(record_purchase(self::$db, ['tx_ref' => $tx_ref, 'house_id' => (int) $house['house_id'], 'amount' => 12000, 'buyer_id' => (int) $tenant['user_id']]));

        $this->assertSame(1, (int) $this->fetch('SELECT house_rented FROM user_table WHERE user_id = ?', [$owner['user_id']])['house_rented']);
        $this->assertSame(1, (int) $this->fetch('SELECT house_rented_from_others FROM user_table WHERE user_id = ?', [$tenant['user_id']])['house_rented_from_others']);
    }

    public function testAMissingListingRecordsNothing(): void
    {
        $buyer = $this->createUser();
        $tx_ref = new_tx_ref();

        $this->assertFalse(record_purchase(self::$db, ['tx_ref' => $tx_ref, 'house_id' => 0, 'amount' => 1, 'buyer_id' => (int) $buyer['user_id']]));
        $this->assertNull($this->fetch('SELECT id FROM transaction_table WHERE tx_ref = ?', [$tx_ref]));
    }
}
