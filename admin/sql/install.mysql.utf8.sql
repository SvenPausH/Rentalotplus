-- Rentalotplus Cache-Tabelle für optimierte Kalenderabfragen
-- Wird nur genutzt, wenn die Kalender-Beschleunigung eingeschaltet ist (Konfiguration > Allgemein);
-- dann füllt sie die Stored Procedure rentalot_plus_sp_refresh_cal (siehe admin/helpers/cal_cache_helper.php)

CREATE TABLE IF NOT EXISTS `#__rentalot_plus_cal` (
  `date_from` DATE DEFAULT NULL COMMENT 'Anreisedatum',
  `date_to` DATE DEFAULT NULL COMMENT 'Abreisedatum',
  `week_number` TINYINT UNSIGNED DEFAULT NULL COMMENT 'Kalenderwoche',
  `formatted_date_from` VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Formatiertes Anreisedatum (DD.MM.YYYY)',
  `formatted_date_to` VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Formatiertes Abreisedatum (DD.MM.YYYY)',
  `unit_id` INT UNSIGNED NOT NULL DEFAULT '0' COMMENT 'Objekt-ID',
  `price` DECIMAL(11,2) NOT NULL DEFAULT '0.00' COMMENT 'Preis',
  `comment` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'Kommentar',
  `state` TINYINT DEFAULT NULL COMMENT 'Buchungsstatus',
  `last_updated` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Letztes Update',
  INDEX idx_unit_date (unit_id, date_from),
  INDEX idx_dates (date_from, date_to),
  INDEX idx_state (state)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Cache-Tabelle für Kalenderansicht';

