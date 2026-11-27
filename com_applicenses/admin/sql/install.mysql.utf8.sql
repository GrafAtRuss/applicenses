CREATE TABLE IF NOT EXISTS `#__applicenses_licenses` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `license_key` varchar(64) NOT NULL,
  `title` varchar(255) NOT NULL DEFAULT '',
  `product` varchar(190) NOT NULL DEFAULT '',
  `note` text NULL,
  `issued_to` varchar(255) NOT NULL DEFAULT '',
  `app_id` int unsigned NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `expires_at` datetime NULL DEFAULT NULL,
  `serial` varchar(190) NULL DEFAULT NULL,
  `activated_at` datetime NULL DEFAULT NULL,
  `activation_count` int unsigned NOT NULL DEFAULT 0,
  `last_seen_at` datetime NULL DEFAULT NULL,
  `last_ip` varchar(45) NOT NULL DEFAULT '',
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime NULL DEFAULT NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_applicenses_key` (`license_key`),
  KEY `idx_applicenses_serial` (`serial`),
  KEY `idx_applicenses_status` (`status`),
  KEY `idx_applicenses_product` (`product`),
  KEY `idx_applicenses_app` (`app_id`),
  KEY `idx_applicenses_issued` (`issued_to`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__applicenses_apps` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL DEFAULT '',
  `code` varchar(64) NOT NULL,
  `note` text NULL,
  `created` datetime NOT NULL,
  `created_by` int unsigned NOT NULL DEFAULT 0,
  `modified` datetime NULL DEFAULT NULL,
  `modified_by` int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_applicenses_apps_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `#__applicenses_log` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `license_id` int unsigned NOT NULL DEFAULT 0,
  `action` varchar(32) NOT NULL,
  `code` varchar(32) NOT NULL DEFAULT '',
  `serial` varchar(190) NOT NULL DEFAULT '',
  `message` varchar(500) NOT NULL DEFAULT '',
  `ip` varchar(45) NOT NULL DEFAULT '',
  `created` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_applicenses_log_license` (`license_id`),
  KEY `idx_applicenses_log_created` (`created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
