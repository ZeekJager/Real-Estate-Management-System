-- Brings a database created from the original dump in line with database/ethiohomes_data_base.sql.
-- Adds defaults MySQL strict mode needs, widens text columns, stores phone/national id as text
-- and prices as integers. Run once against ethiohomes_data_base.

UPDATE `house_table` SET `house_price` = REPLACE(`house_price`, ',', '');

ALTER TABLE `chat_table`
  MODIFY `message` varchar(1000) NOT NULL;

ALTER TABLE `house_review`
  MODIFY `house_review` varchar(1000) NOT NULL,
  MODIFY `viewed` tinyint(1) NOT NULL DEFAULT 0;

ALTER TABLE `house_table`
  MODIFY `image_1` varchar(100) NOT NULL DEFAULT '',
  MODIFY `image_2` varchar(100) NOT NULL DEFAULT '',
  MODIFY `image_3` varchar(100) NOT NULL DEFAULT '',
  MODIFY `image_4` varchar(100) NOT NULL DEFAULT '',
  MODIFY `image_5` varchar(100) NOT NULL DEFAULT '',
  MODIFY `house_price` int(10) UNSIGNED NOT NULL,
  MODIFY `house_status` tinyint(1) NOT NULL DEFAULT 1,
  MODIFY `house_promotion` tinyint(1) NOT NULL DEFAULT 0,
  MODIFY `house_rating` float NOT NULL DEFAULT 0,
  MODIFY `house_review_number` int(10) NOT NULL DEFAULT 0;

ALTER TABLE `post_comment_table`
  MODIFY `comment` varchar(1000) NOT NULL;

ALTER TABLE `post_table`
  MODIFY `number_of_likes` int(10) NOT NULL DEFAULT 0,
  MODIFY `number_of_comments` int(10) NOT NULL DEFAULT 0;

-- Newsletter subscribers are not users: the old foreign key to user_table made most sign-ups fail.
ALTER TABLE `subscriber_table` DROP FOREIGN KEY `subscriber_table_ibfk_1`;

-- The old column was an unused int; replace it rather than convert its values.
ALTER TABLE `subscriber_table`
  DROP COLUMN `date`,
  ADD COLUMN `date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE `user_report_table`
  MODIFY `report_reason` varchar(1000) NOT NULL;

ALTER TABLE `user_table`
  MODIFY `user_image` varchar(100) NOT NULL DEFAULT '',
  MODIFY `user_phone` varchar(20) NOT NULL,
  MODIFY `user_national_id` varchar(30) NOT NULL,
  MODIFY `user_chapa_api_key` varchar(100) NOT NULL DEFAULT '',
  MODIFY `user_online` tinyint(1) NOT NULL DEFAULT 0,
  MODIFY `house_sold` int(10) NOT NULL DEFAULT 0,
  MODIFY `house_rented` int(10) NOT NULL DEFAULT 0,
  MODIFY `house_bought` int(10) NOT NULL DEFAULT 0,
  MODIFY `house_rented_from_others` int(10) NOT NULL DEFAULT 0,
  MODIFY `total_sales` int(10) NOT NULL DEFAULT 0,
  MODIFY `total_expense` int(10) NOT NULL DEFAULT 0,
  MODIFY `user_report` int(10) NOT NULL DEFAULT 0;
