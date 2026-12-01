<?php
/* Chapa payments: checkout details, server-side verification and recording a completed purchase. */
require_once __DIR__ . '/../config.php';

/**
 * Demo mode lets the app run without third-party accounts (no Chapa keys,
 * SMTP or SMS): payments can be simulated and verification codes are shown
 * on screen. Never enable it in production.
 */
function demo_mode(): bool
{
    return filter_var(env('APP_DEMO_MODE', 'false'), FILTER_VALIDATE_BOOLEAN);
}

/** Absolute URL for a path inside the app (used for Chapa callbacks). */
function absolute_url(string $path): string
{
    $base = rtrim((string) env('APP_URL', ''), '/');
    if ($base === '') {
        $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        $base = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }
    return $base . app_url($path);
}

function chapa_public_key(): ?string
{
    return env('CHAPA_PUBLIC_KEY');
}

/** A new unguessable transaction reference. */
function new_tx_ref(): string
{
    return 'eh-' . bin2hex(random_bytes(12));
}

/**
 * Asks Chapa whether a transaction succeeded. Returns the verified amount,
 * or null when it is not a successful payment (or Chapa is not configured).
 */
function chapa_verified_amount(string $tx_ref): ?float
{
    $secret = env('CHAPA_SECRET_KEY');
    if (!$secret) {
        return null;
    }
    $ch = curl_init('https://api.chapa.co/v1/transaction/verify/' . rawurlencode($tx_ref));
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $secret],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
    ]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $response = is_string($body) ? json_decode($body, true) : null;
    if ($status !== 200 || ($response['status'] ?? '') !== 'success' || ($response['data']['status'] ?? '') !== 'success') {
        return null;
    }
    if (($response['data']['tx_ref'] ?? '') !== $tx_ref || ($response['data']['currency'] ?? '') !== 'ETB') {
        return null;
    }
    return (float) $response['data']['amount'];
}

/**
 * Records a completed purchase exactly once: the transaction row, both
 * members' totals and removal of the listing, in one database transaction.
 * Returns false if this tx_ref was already recorded or the listing is gone.
 */
function record_purchase(mysqli $connection, array $payment): bool
{
    mysqli_begin_transaction($connection);
    try {
        $house = mysqli_fetch_assoc(mysqli_execute_query(
            $connection,
            'SELECT * FROM house_table WHERE house_id = ? FOR UPDATE',
            [$payment['house_id']]
        ));
        if (!$house) {
            mysqli_rollback($connection);
            return false;
        }

        // tx_ref is UNIQUE, so a replayed confirmation fails here.
        mysqli_execute_query(
            $connection,
            'INSERT INTO transaction_table (house_id, house_price, saler_user_id, buyer_user_id, tx_ref) VALUES (?, ?, ?, ?, ?)',
            [$house['house_id'], $house['house_price'], $house['user_id'], $payment['buyer_id'], $payment['tx_ref']]
        );

        $is_sale = (int) $house['buy_or_sale'] === 1;
        mysqli_execute_query(
            $connection,
            $is_sale
                ? 'UPDATE user_table SET house_bought = house_bought + 1, total_expense = total_expense + ? WHERE user_id = ?'
                : 'UPDATE user_table SET house_rented_from_others = house_rented_from_others + 1, total_expense = total_expense + ? WHERE user_id = ?',
            [$house['house_price'], $payment['buyer_id']]
        );
        mysqli_execute_query(
            $connection,
            $is_sale
                ? 'UPDATE user_table SET house_sold = house_sold + 1, total_sales = total_sales + ? WHERE user_id = ?'
                : 'UPDATE user_table SET house_rented = house_rented + 1, total_sales = total_sales + ? WHERE user_id = ?',
            [$house['house_price'], $house['user_id']]
        );
        mysqli_execute_query($connection, 'DELETE FROM house_table WHERE house_id = ?', [$house['house_id']]);

        mysqli_commit($connection);
        return true;
    } catch (mysqli_sql_exception $exception) {
        mysqli_rollback($connection);
        if ($exception->getCode() === 1062) { // duplicate tx_ref
            return false;
        }
        throw $exception;
    }
}
