CREATE TABLE IF NOT EXISTS `#__stgbuilder_layouts` (
 `article_id` int unsigned NOT NULL,
 `revision` int unsigned NOT NULL DEFAULT 0,
 `draft` mediumtext NOT NULL,
 `published` mediumtext NULL,
 `modified` datetime NOT NULL,
 `modified_by` int unsigned NOT NULL,
 PRIMARY KEY (`article_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `#__stgbuilder_history` (
 `article_id` int unsigned NOT NULL,
 `revision` int unsigned NOT NULL,
 `action` varchar(16) NOT NULL,
 `draft` mediumtext NOT NULL,
 `published` mediumtext NULL,
 `created` datetime NOT NULL,
 `user_id` int unsigned NOT NULL,
 PRIMARY KEY (`article_id`,`revision`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
