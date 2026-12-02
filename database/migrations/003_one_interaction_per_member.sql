-- Store each member's rating so the house score is a real average, and allow
-- only one rating, one like and one report per member.
ALTER TABLE `house_rating_table`
  ADD COLUMN `rating` tinyint(1) NOT NULL DEFAULT 0;

-- Remove duplicates left by the old handlers before adding the unique keys.
DELETE r1 FROM `house_rating_table` r1 JOIN `house_rating_table` r2
  ON r1.from_user_id = r2.from_user_id AND r1.house_id = r2.house_id AND r1.id > r2.id;
DELETE l1 FROM `post_like_table` l1 JOIN `post_like_table` l2
  ON l1.post_id = l2.post_id AND l1.from_user_id = l2.from_user_id AND l1.id > l2.id;
DELETE p1 FROM `user_report_table` p1 JOIN `user_report_table` p2
  ON p1.from_user_id = p2.from_user_id AND p1.to_user_id = p2.to_user_id AND p1.id > p2.id;

ALTER TABLE `house_rating_table` ADD UNIQUE KEY `one_rating_per_member` (`from_user_id`, `house_id`);
ALTER TABLE `post_like_table` ADD UNIQUE KEY `one_like_per_member` (`post_id`, `from_user_id`);
ALTER TABLE `user_report_table` ADD UNIQUE KEY `one_report_per_member` (`from_user_id`, `to_user_id`);

-- Recount cached totals.
UPDATE `post_table` p SET
  number_of_likes = (SELECT COUNT(*) FROM `post_like_table` l WHERE l.post_id = p.post_id),
  number_of_comments = (SELECT COUNT(*) FROM `post_comment_table` c WHERE c.post_id = p.post_id);
UPDATE `user_table` u SET user_report = (SELECT COUNT(*) FROM `user_report_table` r WHERE r.to_user_id = u.user_id);
