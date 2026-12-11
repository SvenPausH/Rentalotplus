<?php
/**
 * Rentalotplus Component Installation Script
 *
 * @package    Rentalotplus
 * @subpackage com_rentalotplus
 * @author     Sven (fork of original by Chris Wessels)
 * @copyright  2026 Sven
 * @license    GNU General Public License version 2 or later
 * @link       https://github.com/SvenPausH/Rentalotplus
 */

defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * Installation/Update Script for Rentalotplus
 */
class com_rentalotplusInstallerScript
{
    /**
     * Called before any type of action
     */
    function preflight($type, $parent) 
    {
        if ($type === 'install' || $type === 'update') {
            $this->checkEventScheduler();
        }
    }

    /**
     * Called after installation
     */
    function install($parent) 
    {
        $this->createDatabaseObjects();
        $this->displayPostInstallationMessage();
    }
    
    /**
     * Called after update
     */
    function update($parent) 
    {
        $this->removeObsoleteFiles();
        $this->createDatabaseObjects();
        Factory::getApplication()->enqueueMessage(
            Text::_('Rentalotplus wurde erfolgreich aktualisiert.'),
            'message'
        );
    }
    
    /**
     * Removes files that are no longer part of the component
     * (ajax_bookings.php bypassed the Joomla entry point and was replaced by booking.booked_dates)
     */
    private function removeObsoleteFiles()
    {
        $files = array(JPATH_ADMINISTRATOR . '/components/com_rentalotplus/ajax_bookings.php');
        foreach ($files as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    /**
     * Called on uninstallation
     */
    function uninstall($parent) 
    {
        $this->removeDatabaseObjects();
    }

    /**
     * Creates or updates database objects (Stored Procedures, Events)
     */
    private function createDatabaseObjects()
    {
        $this->createStoredProcedure();
        $this->createEvent();
        $this->initialRefresh();
    }

/**
 * Creates the Stored Procedure for cache refresh
 */
private function createStoredProcedure()
{
    $db = Factory::getDbo();
	$connection = $db->getConnection();
    
    // Drop if exists - mit direkter Connection
    try {
        if ($connection instanceof mysqli) {
            $connection->query("DROP PROCEDURE IF EXISTS rentalot_plus_sp_refresh_cal");
        } else {
            $db->setQuery("DROP PROCEDURE IF EXISTS rentalot_plus_sp_refresh_cal");
            $db->execute();
        }
    } catch (Exception $e) {
        // Ignore
    }
    
    // Kurz warten (MySQL kann manchmal langsam sein)
    usleep(100000); // 0.1 Sekunden
	    
    // Get connection for multi_query (bypass PDO prepared statements)
    //$connection = $db->getConnection();
    
    // Create Procedure - direkt als String OHNE quoteName für Procedure-Body
    $p = $db->getPrefix();
    $sql = "
    CREATE PROCEDURE rentalot_plus_sp_refresh_cal()
    MODIFIES SQL DATA
    BEGIN
        -- The new data is built in a separate table and swapped in with one atomic RENAME,
        -- so visitors never see an empty table while the (slow) SELECT runs.
        -- GET_LOCK makes sure that only one refresh runs at a time (a second call waits up to 10 seconds, then rebuilds with the newest data).
        DECLARE EXIT HANDLER FOR SQLEXCEPTION
        BEGIN
            DO RELEASE_LOCK('rentalot_plus_refresh_cal');
            RESIGNAL;
        END;

        IF GET_LOCK('rentalot_plus_refresh_cal', 10) = 1 THEN
            DROP TABLE IF EXISTS `{$p}rentalot_plus_cal_new`;
            CREATE TABLE `{$p}rentalot_plus_cal_new` LIKE `{$p}rentalot_plus_cal`;

            INSERT INTO `{$p}rentalot_plus_cal_new`
            (date_from, date_to, week_number, formatted_date_from, formatted_date_to,
             unit_id, price, comment, state, last_updated)
            SELECT DISTINCT
                P1.date_from,
                P1.date_to,
                WEEK(DATE_ADD(P1.date_from, INTERVAL 0 DAY), 3) as week_number,
                DATE_FORMAT(P1.date_from, '%d.%m.%Y') as formatted_date_from,
                DATE_FORMAT(P1.date_to, '%d.%m.%Y') as formatted_date_to,
                P1.unit_id,
                P1.advertised_price * 1 as price,
                P1.comment,
                B1.state,
                NOW() as last_updated
            FROM `{$p}rentalot_plus_prices` as P1
            LEFT OUTER JOIN (
                SELECT
                    P.date_from,
                    P.date_to,
                    P.advertised_price,
                    B.state,
                    B.unit_id
                FROM `{$p}rentalot_plus_prices` as P
                INNER JOIN `{$p}rentalot_plus_bookings` as B
                    ON P.unit_id = B.unit_id
                    AND (
                        (P.date_from <= B.date_from AND P.date_to > B.date_from)
                        OR (P.date_from < B.date_to AND P.date_to >= B.date_to)
                        OR (P.date_from >= B.date_from AND P.date_to <= B.date_to)
                    )
                    AND B.state NOT IN (2, 9)
            ) as B1
                ON P1.date_from = B1.date_from
                AND P1.unit_id = B1.unit_id
            WHERE P1.date_to >= CURDATE()
              AND P1.date_to <= '3000-12-31'
              AND P1.published = 1
            ORDER BY P1.date_from;

            DROP TABLE IF EXISTS `{$p}rentalot_plus_cal_old`;
            RENAME TABLE `{$p}rentalot_plus_cal` TO `{$p}rentalot_plus_cal_old`,
                         `{$p}rentalot_plus_cal_new` TO `{$p}rentalot_plus_cal`;
            DROP TABLE IF EXISTS `{$p}rentalot_plus_cal_old`;

            DO RELEASE_LOCK('rentalot_plus_refresh_cal');
        END IF;
    END
    ";
    
    try {
        // Nutze mysqli direkt statt PDO
        if ($connection instanceof mysqli) {
            $result = $connection->query($sql);
            if (!$result) {
                throw new Exception($connection->error);
            }
        } else {
            // Fallback für PDO - versuche exec
            $connection->exec($sql);
        }
        
        Factory::getApplication()->enqueueMessage(
            Text::_('Stored Procedure "rentalot_plus_sp_refresh_cal" wurde erfolgreich erstellt.'),
            'message'
        );
    } catch (Exception $e) {
        Factory::getApplication()->enqueueMessage(
            Text::sprintf('Fehler beim Erstellen der Stored Procedure: %s', $e->getMessage()),
            'warning'
        );
    }
}

/**
 * Creates MySQL Event for automatic cache refresh
 */
private function createEvent()
{
    $db = Factory::getDbo();
    
    // Drop if exists
    try {
        $db->setQuery("DROP EVENT IF EXISTS rentalot_plus_evt_refresh_cal");
        $db->execute();
    } catch (Exception $e) {
        // Ignore
    }
    
    // Get connection
    $connection = $db->getConnection();
    
    // Create Event
    $sql = "
    CREATE EVENT IF NOT EXISTS rentalot_plus_evt_refresh_cal
    ON SCHEDULE EVERY 60 MINUTE 
    STARTS CURRENT_TIMESTAMP
    ON COMPLETION PRESERVE
    ENABLE 
    DO CALL rentalot_plus_sp_refresh_cal()
    ";
    
    try {
        if ($connection instanceof mysqli) {
            $result = $connection->query($sql);
            if (!$result) {
                throw new Exception($connection->error);
            }
        } else {
            $connection->exec($sql);
        }
        
        Factory::getApplication()->enqueueMessage(
            Text::_('MySQL Event "rentalot_plus_evt_refresh_cal" wurde erfolgreich erstellt. Cache wird alle 60 Minuten aktualisiert.'),
            'message'
        );
    } catch (Exception $e) {
        Factory::getApplication()->enqueueMessage(
            Text::sprintf('Fehler beim Erstellen des Events: %s', $e->getMessage()),
            'warning'
        );
        Factory::getApplication()->enqueueMessage(
            Text::_('Hinweis: Der Event Scheduler muss in MySQL aktiviert sein: SET GLOBAL event_scheduler = ON;'),
            'info'
        );
    }
}

    /**
     * Initial cache table population
     */
    private function initialRefresh()
    {
        $db = Factory::getDbo();
        
        try {
            $db->setQuery("CALL rentalot_plus_sp_refresh_cal()");
            $db->execute();
            Factory::getApplication()->enqueueMessage(
                Text::_('Cache-Tabelle wurde initial befüllt.'),
                'message'
            );
        } catch (Exception $e) {
            Factory::getApplication()->enqueueMessage(
                Text::sprintf('Hinweis: Cache-Tabelle konnte nicht initial befüllt werden: %s', $e->getMessage()),
                'notice'
            );
        }
    }

    /**
     * Checks if MySQL Event Scheduler is enabled
     */
    private function checkEventScheduler()
    {
        $db = Factory::getDbo();
        
        try {
            $db->setQuery("SHOW VARIABLES LIKE 'event_scheduler'");
            $result = $db->loadObject();
            
            if ($result && strtolower($result->Value) === 'off') {
                Factory::getApplication()->enqueueMessage(
                    Text::_('WARNUNG: MySQL Event Scheduler ist DEAKTIVIERT. Die automatische Cache-Aktualisierung funktioniert nicht. Bitte aktivieren Sie den Event Scheduler: SET GLOBAL event_scheduler = ON;'),
                    'warning'
                );
            } elseif ($result && strtolower($result->Value) === 'on') {
                Factory::getApplication()->enqueueMessage(
                    Text::_('MySQL Event Scheduler ist aktiviert.'),
                    'message'
                );
            }
        } catch (Exception $e) {
            // Ignore - not all MySQL versions support events
        }
    }

    /**
     * Removes all custom database objects
     */
    private function removeDatabaseObjects()
    {
        $db = Factory::getDbo();
        
        try {
            $db->setQuery("DROP EVENT IF EXISTS rentalot_plus_evt_refresh_cal");
            $db->execute();
            
            $db->setQuery("DROP PROCEDURE IF EXISTS rentalot_plus_sp_refresh_cal");
            $db->execute();
            
            Factory::getApplication()->enqueueMessage(
                Text::_('Stored Procedure und Event wurden erfolgreich entfernt.'),
                'message'
            );
        } catch (Exception $e) {
            // Ignore on uninstall
        }
    }

    /**
     * Display post-installation message
     */
    private function displayPostInstallationMessage()
    {
        $app = Factory::getApplication();
        
        $app->enqueueMessage(
            '<h3>Rentalotplus wurde erfolgreich installiert!</h3>' .
            '<p><strong>Wichtige Hinweise:</strong></p>' .
            '<ul>' .
            '<li>Die Cache-Tabelle für den Buchungskalender wurde erstellt und initial befüllt.</li>' .
            '<li>Ein MySQL Event wurde eingerichtet, das die Cache-Tabelle alle 60 Minuten aktualisiert.</li>' .
            '<li>Stellen Sie sicher, dass der MySQL Event Scheduler aktiviert ist.</li>' .
            '</ul>' .
            '<p><strong>Neue Features in dieser Version:</strong></p>' .
            '<ul>' .
            '<li>Smart Datepicker mit Wochenstart-Konfiguration</li>' .
            '<li>Gebuchte Zeiträume werden im Kalender automatisch gesperrt</li>' .
            '<li>Check-in/Check-out Logik für überlappende Buchungen</li>' .
            '<li>Optimierte Performance durch Cache-Tabelle</li>' .
            '</ul>',
            'message'
        );
    }
}