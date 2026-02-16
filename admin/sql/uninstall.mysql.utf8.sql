-- Rentalotplus Deinstallation
-- Entfernt alle benutzerdefinierten Datenbankobjekte

-- Cache-Tabelle löschen
DROP TABLE IF EXISTS `#__rentalot_plus_cal`;

-- Event löschen (wird auch in install.php gemacht, aber zur Sicherheit)
DROP EVENT IF EXISTS `rentalot_plus_evt_refresh_cal`;

-- Stored Procedure löschen
DROP PROCEDURE IF EXISTS `rentalot_plus_sp_refresh_cal`;

