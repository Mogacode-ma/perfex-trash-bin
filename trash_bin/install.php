<?php
defined('BASEPATH') or exit('No direct script access allowed');
$CI = &get_instance();
$prefix = db_prefix();

$CI->db->query("CREATE TABLE IF NOT EXISTS `{$prefix}trash` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `entity_type` VARCHAR(40) NOT NULL,
  `original_id` INT UNSIGNED NOT NULL,
  `label` VARCHAR(255) DEFAULT NULL,
  `payload` LONGTEXT NOT NULL,
  `child_payloads` LONGTEXT DEFAULT NULL,
  `deleted_by` INT UNSIGNED DEFAULT NULL,
  `deleted_by_name` VARCHAR(120) DEFAULT NULL,
  `deleted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `restored_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_type_origin` (`entity_type`, `original_id`),
  KEY `idx_deleted_at` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

if (!get_option(TRASHBIN_RETENTION_OPTION)) {
    add_option(TRASHBIN_RETENTION_OPTION, (string) TRASHBIN_RETENTION_DEFAULT);
}
