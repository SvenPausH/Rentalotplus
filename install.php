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
 *
 * The calendar acceleration (stored procedure + MySQL event) is optional: not every hosting provider allows
 * stored procedures. Nothing in here may stop the installation if the database objects cannot be created.
 */
class com_rentalotplusInstallerScript
{
    /**
     * Called before any type of action
     */
    function preflight($type, $parent)
    {
        return true;
    }

    /**
     * Called after installation
     */
    function install($parent)
    {
        $this->calendarCache($parent);
        $this->displayPostInstallationMessage();
    }

    /**
     * Called after update
     */
    function update($parent)
    {
        $this->removeObsoleteFiles();
        $this->calendarCache($parent);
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
        if ($this->loadCalCacheHelper($parent)) {
            LARP_cal_cache::drop_event();
            LARP_cal_cache::drop_procedure();
        }
    }

    /**
     * Calendar acceleration: keeps, creates or removes the procedure and the event according to the option
     * "Kalender-Beschleunigung" (Konfiguration > Allgemein). If the server does not allow it, the option is
     * switched off and the calendar works without the cache table.
     */
    private function calendarCache($parent)
    {
        try {
            if (!$this->loadCalCacheHelper($parent)) {
                return;
            }
            foreach (LARP_cal_cache::install_check() as $message) {
                Factory::getApplication()->enqueueMessage($message[0], $message[1]);
            }
        } catch (\Throwable $e) {
            Factory::getApplication()->enqueueMessage('Kalender-Beschleunigung: ' . $e->getMessage(), 'notice');
        }
    }

    /**
     * The helper comes from the installation package (install/update) or from the installed component (uninstall)
     */
    private function loadCalCacheHelper($parent)
    {
        if (class_exists('LARP_cal_cache')) {
            return true;
        }
        $paths = array(JPATH_ADMINISTRATOR . '/components/com_rentalotplus/helpers/cal_cache_helper.php');
        try {
            array_unshift($paths, $parent->getParent()->getPath('source') . '/admin/helpers/cal_cache_helper.php');
        } catch (\Throwable $e) {
            // no installation package (uninstall)
        }
        foreach ($paths as $path) {
            if (is_file($path)) {
                require_once $path;
                return class_exists('LARP_cal_cache');
            }
        }
        return false;
    }

    /**
     * Display post-installation message
     */
    private function displayPostInstallationMessage()
    {
        $app = Factory::getApplication();

        $app->enqueueMessage(
            '<h3>Rentalotplus wurde erfolgreich installiert!</h3>' .
            '<p><strong>Hinweis:</strong> Der Buchungskalender kann mit einer Zwischentabelle beschleunigt werden. ' .
            'Das schalten Sie unter Konfiguration &gt; Allgemein &gt; Kalender-Beschleunigung ein. ' .
            'Dabei wird geprüft, ob Ihr Datenbank-Server gespeicherte Prozeduren erlaubt.</p>',
            'message'
        );
    }
}
