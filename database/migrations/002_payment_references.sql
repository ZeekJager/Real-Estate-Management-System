-- Payment references are random strings checked against Chapa, and each may be recorded only once.
ALTER TABLE `transaction_table`
  MODIFY `tx_ref` varchar(64) NOT NULL,
  ADD COLUMN `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD UNIQUE KEY `tx_ref` (`tx_ref`);
