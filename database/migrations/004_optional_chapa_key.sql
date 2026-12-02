-- user_chapa_api_key is UNIQUE, so storing '' for members without a key let
-- only one such member exist. Store NULL instead (UNIQUE allows many NULLs).
ALTER TABLE `user_table` MODIFY `user_chapa_api_key` varchar(100) DEFAULT NULL;
UPDATE `user_table` SET `user_chapa_api_key` = NULL WHERE `user_chapa_api_key` = '';
