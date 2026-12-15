-- Rentalotplus Deinstallation
-- Entfernt die Zwischentabelle des Kalenders.
-- Prozedur und Event (Kalender-Beschleunigung) entfernt install.php, weil nicht jeder Anbieter
-- dafür Rechte vergibt und ein Fehler hier die Deinstallation abbrechen würde.

DROP TABLE IF EXISTS `#__rentalot_plus_cal`;
