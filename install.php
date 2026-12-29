<?php
/********************************************************************
Product		: RentalotPlus
Date        : 15 December 2026
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

// The installation script of the component. Joomla runs the install.php next to the manifest rentalotplus.xml
// (the root of the package), never a copy in another folder: new columns and data changes belong in here.

use Joomla\CMS\Installer\Installer;
use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\HTML\HTMLHelper;

define("CONFIG_CATEGORY_GENERAL",         1);
define("CONFIG_CATEGORY_ENQUIRY",         2);
define("CONFIG_CATEGORY_CLASSIC",         3);
define("CONFIG_CATEGORY_SELFBOOK",        4);
define("CONFIG_CATEGORY_NOTIFIER",        5);
define("CONFIG_CATEGORY_SCHEDULE",        6);
define("CONFIG_CATEGORY_TEMPLATE_USER",   8);
define("CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT",  9);
define("CONFIG_CATEGORY_TEMPLATE_TEXT_NO_MERGE", 11);
define("CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE", 12);
define("CONFIG_CATEGORY_FILTER_STATE", 		  13);
define("CONFIG_CATEGORY_MAP", 		          14);
define("CONFIG_CATEGORY_SYNC", 		          15);
define("CONFIG_CATEGORY_MY_BOOKING_TEMPLATE", 16);
define("CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN", 17);

class com_rentalotplusInstallerScript
{
var $app;
var $_db;
var $previous_component_version;

public function preflight($type, $parent)
{
	if ($type == 'uninstall')
		return;

	$this->app = Factory::getApplication();

    if (defined('JVERSION'))         // JVERSION did not exist before Joomla 2.5
        $joomla_version = JVERSION;
    else
        $joomla_version = '1.x';

	if (version_compare($joomla_version,"4.0","<"))
		{
        $this->app->enqueueMessage("Rentalot Plus requires at least Joomla 4.0. Your version is $joomla_version", 'error');
		return false;
		}

	$dbtype = $this->app->get('dbtype');
	if (!strstr($dbtype,'mysql'))
		{
        $this->app->enqueueMessage("Rentalot Plus currently only supports MYSQL databases. It cannot run with $dbtype", 'error');
		return false;
		}

	if (!function_exists('mb_substr'))
		{
        $this->app->enqueueMessage("Rentalot Plus cannot run on this server because it does not support the PHP Multibyte String Functions", 'error');
		return false;
		}

	$this->_db = Factory::getDBO();
    $db_version = $this->ladb_loadResult('select version()');
	if (version_compare($db_version,"5.5.3","<"))
		{
        $this->app->enqueueMessage("Rentalot Plus requires at least MySql 5.5.3. Your version is $db_version", 'error');
		return false;
		}

	if (version_compare(PHP_VERSION,"7.0","<"))
		{
        $this->app->enqueueMessage("Rentalot Plus requires at least PHP 7.0. Your version is ".PHP_VERSION, 'error');
		return false;
		}

	if (!function_exists('mb_substr'))
		{
        $app->enqueueMessage("Rentalot Plus cannot run on this server because it does not support the PHP Multibyte String Functions", 'error');
		return false;
		}

// if Payage is installed, it must be >= 4.00

    $payage_xml_file = JPATH_ADMINISTRATOR.'/components/com_payage/payage.xml';
    if (file_exists($payage_xml_file))
		{
		$xml_array = Installer::parseXMLInstallFile($payage_xml_file);
		$payage_version = $xml_array['version'];
		if (version_compare($payage_version,"4.00","<"))
			{
			$this->app->enqueueMessage("Rentalot Plus requires at least Payage version 4.00. Please install the latest version of Payage first.", 'error');
			return false;
			}
		}

// get the previously installed Rentalot Plus version, if any

	if (file_exists(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/rentalotplus.xml'))
		{
		$xml_array = Installer::parseXMLInstallFile(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/rentalotplus.xml');
		$this->previous_component_version = $xml_array['version'];
		}

// empty the admin assets directory, the current files will be re-installed

    foreach (glob(JPATH_SITE.'/administrator/components/com_rentalotplus/assets/*.*') as $filename)
        @unlink($filename);
	return true;
}

public function uninstall($parent)
{
	if ($this->loadCalCacheHelper($parent))         // calendar acceleration: procedure and event (the table is dropped by uninstall.mysql.utf8.sql)
		{
		LARP_cal_cache::drop_event();
		LARP_cal_cache::drop_procedure();
		}

	$text = "You uninstalled the Rentalot Plus component. If you want to remove the Rentalot Plus data, execute this query in phpMyAdmin:
	         <br><br>DROP TABLE `#__rentalot_plus_attributes`, `#__rentalot_plus_bookingextras`, `#__rentalot_plus_bookings`, `#__rentalot_plus_config`, `#__rentalot_plus_countries`, `#__rentalot_plus_currencies`, `#__rentalot_plus_enquiries`, `#__rentalot_plus_extras`, `#__rentalot_plus_leadsources`, `#__rentalot_plus_log`, `#__rentalot_plus_odt`, `#__rentalot_plus_prices`, `#__rentalot_plus_stats`, `#__rentalot_plus_sync`, `#__rentalot_plus_ttax`, `#__rentalot_plus_unitattributes`, `#__rentalot_plus_units`, `#__rentalot_plus_vouchers`;
             <br><br>If you DO NOT execute the query, you can install Rentalot Plus again without losing your data.
             <br>Please note that you don't have to uninstall Rentalot Plus to install a new version. Simply install the new version without uninstalling the current version.";
    $app = Factory::getApplication();
	$dbprefix = $app->get('dbprefix');
	$text = str_replace('#__', $dbprefix, $text);
    $app->enqueueMessage($text, 'notice');
	return true;
}

//-------------------------------------------------------------------------------
// The main install function
//
public function postflight($type, $parent)
{
	if ($type == 'uninstall')
		return;

    $this->app = Factory::getApplication();

// check the Joomla version

	if (version_compare(JVERSION, "7.0", ">="))
        $this->app->enqueueMessage("This version of Rentalot Plus has not been tested on this version of Joomla and is unlikely to work correctly", 'notice');

// get the component version from the component manifest xml file

    $component_version = $parent->getManifest()->version;

// delete redundant files from older versions

	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/admin.rentalotplus.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/joomla15.xml');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/joomla16.xml');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/helpers/calendar_helper.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/uninstall.rentalotplus.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/tables/account.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/tables/attribute.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/tables/booking.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/tables/config.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/tables/currency.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/tables/enquiry.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/tables/leadsource.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/tables/payment.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/tables/price.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/install.rentalotplus.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/helpers/paypal.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/helpers/moneybookers.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/helpers/payment_helper.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/controllers/helpcontroller.php');
    @unlink(JPATH_SITE."/administrator/components/com_falang/contentelements/rentalot_plus_accounts.xml");
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/models/account.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/controllers/accountcontroller.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/models/payment.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/controllers/paymentcontroller.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/forms/config_ical.xml');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/helpers/notifier_plugin.php');
	@unlink(JPATH_SITE.'/components/com_rentalotplus/controllers/rentalotplus.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/helpers/rentalot_plus_helper.php');
	@rename(JPATH_SITE.'/media/com_rentalotplus/css/com_rentalotplus.css', JPATH_SITE.'/media/com_rentalotplus/css/OLD_com_rentalotplus.css');
	@unlink(JPATH_SITE.'/components/com_rentalotplus/views/block/metadata.xml');
	@unlink(JPATH_SITE.'/components/com_rentalotplus/views/book/metadata.xml');
	@unlink(JPATH_SITE.'/components/com_rentalotplus/views/check/metadata.xml');
	@unlink(JPATH_SITE.'/components/com_rentalotplus/views/classic/metadata.xml');
	@unlink(JPATH_SITE.'/components/com_rentalotplus/views/daily/metadata.xml');
	@unlink(JPATH_SITE.'/components/com_rentalotplus/views/enquiry/metadata.xml');
	@unlink(JPATH_SITE.'/components/com_rentalotplus/views/mybooking/metadata.xml');
	@unlink(JPATH_SITE.'/components/com_rentalotplus/views/usearch/metadata.xml');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/forms/ladcurrencyformat.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/helpers/csv_helper.php');
	@unlink(JPATH_ROOT.'/administrator/components/com_rentalotplus/tid_notice.txt');		// leftover from the old purchase-ID notice
	foreach ((array) @glob(JPATH_SITE.'/components/com_rentalotplus/trace*.txt') as $trace_file)	// trace.txt and trace_<random>.txt
		@unlink($trace_file);
	@unlink(JPATH_ROOT.'/administrator/components/com_rentalotplus/latest_version.xml');	// re-created by the about view
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/helpers/map_helper.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/fields/laddblist.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/fields/ladurl.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/helpers/hcaptcha.php');
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/helpers/recaptcha_v2.php');
	@unlink(JPATH_SITE.'/media/com_rentalotplus/css/rp-icons.svg');
	@unlink(JPATH_SITE.'/media/com_rentalotplus/css/rp-icons.ttf');
	@unlink(JPATH_SITE.'/media/com_rentalotplus/css/rp-icons.woff');
	@unlink(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/ajax_bookings.php');	// replaced by booking.booked_dates
	self::recurse_delete(JPATH_SITE.'/administrator/components/com_rentalotplus/joomfish');
	self::recurse_delete(JPATH_SITE.'/administrator/components/com_rentalotplus/falang');
	self::recurse_delete(JPATH_SITE.'/media/com_rentalotplus/js/mtcal');	// the old MooTools date pickers
	@unlink(JPATH_SITE.'/media/com_rentalotplus/css/rp_confirm.css');		// only in 22.30-beta7, now in rentalotplus_base.css
	self::recurse_delete(JPATH_SITE.'/media/com_rentalotplus/js/jquery');	// jQuery UI, replaced by js/rp_datepicker.js
	self::recurse_delete(JPATH_SITE."/administrator/components/com_rentalotplus/forms");
	self::recurse_delete(JPATH_SITE."/components/com_rentalotplus/assets");
    self::deleteAdminViews(array('help','accountlist','account_paypal','account_mb','account_bt','attributelist','countrylist','currencylist',
        'extralist','leadsourcelist','templatelist','voucherlist','paymentlist','unitlist','pricelist','import','importconfirm','availcalendar',
        'bookinglist','booking_sync','emailtemplate','enquirylist','bookingreport','reportlist','financial','financialbar',
        'payments_due','schedule','report_all_bookings','leadsourcepie','reportleadsource','extrabar','report_stats_chart',
        'configlist', 'account', 'payment', 'confignotifier', 'config_map', 'configenq', 'configgeneral', 'config_ical', 'config_import',
        'config_udf', 'configselfbook', 'configavail', 'configcss', 'configschedule', 'config_discount', 'file' ));
	self::deleteSiteViews(array('_my_booking','_confirmation','_book1','_book2','_book3','_paymore'));
	@unlink(JPATH_SITE.'/administrator/components/com_rentalotplus/assets/com_rentalotplus_3x.css');
	self::recurse_delete(JPATH_SITE.'/administrator/components/com_rentalotplus/forms_j3');
	self::recurse_delete(JPATH_SITE.'/administrator/components/com_rentalotplus/fields_j3');

// we now install our language files in the component directories,
// so we must remove them from the system-wide directories, since those would take precedence

    $dirs = glob(JPATH_ADMINISTRATOR.'/language/*',GLOB_ONLYDIR);
    foreach ($dirs as $dir)
        {
        $sub_dir = basename($dir);
	@unlink($dir.'/'.$sub_dir.'.com_rentalotplus.ini');
	@unlink($dir.'/'.$sub_dir.'.com_rentalotplus.sys.ini');
        }

    $dirs = glob(JPATH_SITE.'/language/*',GLOB_ONLYDIR);
    foreach ($dirs as $dir)
        {
        $sub_dir = basename($dir);
	@unlink($dir.'/'.$sub_dir.'.com_rentalotplus.ini');
        }

// remove redundant http update sites, if present

	$this->_db = Factory::getDBO();
	$this->ladb_execute_ignore("DELETE FROM `#__update_sites` WHERE `name` LIKE 'Rentalot Plus%' AND SUBSTRING(`location`,1,5) = 'http:'");

// create our database tables

	$this->create_tables();
	if (!$this->table_exists('#__rentalot_plus_config'))
		{
        $this->app->enqueueMessage("Rentalot Plus detected a problem with the database. The installation failed. Please contact support.", 'error');
		return false;
		}
	$this->delete_old_css_files();
	$tables = ['#__rentalot_plus_bookings','#__rentalot_plus_bookingextras','#__rentalot_plus_config','#__rentalot_plus_currencies',
				'#__rentalot_plus_enquiries','#__rentalot_plus_extras','#__rentalot_plus_leadsources','#__rentalot_plus_prices',
				'#__rentalot_plus_units','#__rentalot_plus_attributes','#__rentalot_plus_unitattributes','#__rentalot_plus_stats',
				'#__rentalot_plus_vouchers','#__rentalot_plus_countries','#__rentalot_plus_log','#__rentalot_plus_sync','#__rentalot_plus_ttax','#__rentalot_plus_odt'];
	foreach ($tables as $table)
		$this->ladb_execute_ignore("ALTER TABLE `$table` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");

// Add new columns

	$this->add_column('#__rentalot_plus_currencies', 'currency_format', "SMALLINT(6) NOT NULL DEFAULT '1' AFTER `code`");
	$this->add_column('#__rentalot_plus_units', 'published', "tinyint(1) NOT NULL DEFAULT '1' AFTER `id`");
	$this->add_column('#__rentalot_plus_units', 'description', "TEXT NOT NULL AFTER `unit_name`");
	$this->add_column('#__rentalot_plus_units', 'max_people', "INT(11) NOT NULL DEFAULT 0 AFTER `published`");
	$this->add_column('#__rentalot_plus_prices', 'discountable', "TINYINT(1) NOT NULL DEFAULT 0");
	$this->add_column('#__rentalot_plus_bookings', 'discount', "DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER `security_price`");
	$this->add_column('#__rentalot_plus_config', 'subject', "varchar(255) NOT NULL DEFAULT '' AFTER `description`");		// 4.05
	if (!$this->column_exists('#__rentalot_plus_units', 'ordering')) 					// 4.02
		{
		$this->add_column('#__rentalot_plus_units', 'ordering', "INT(11) NOT NULL DEFAULT 0 AFTER `published`");
		$this->ladb_execute("UPDATE `#__rentalot_plus_units` set ordering = id");
		}
	$this->add_column('#__rentalot_plus_bookings', 'lid', "CHAR( 32 ) NOT NULL DEFAULT '' AFTER `state`"); // 4.05
	$this->add_column('#__rentalot_plus_bookings', 'accommodation_tax_rate',   "decimal(10,2) NOT NULL DEFAULT 0 AFTER `deposit_return_amount`"); // 5.00
	$this->add_column('#__rentalot_plus_bookings', 'extras_tax_rate', "decimal(10,2) NOT NULL DEFAULT 0 AFTER `accommodation_tax_rate`"); // 5.00
	$this->add_column('#__rentalot_plus_extras', 'min_allowed', "int(11) NOT NULL DEFAULT 0 AFTER `max_available`"); // 4.11
	$this->add_column('#__rentalot_plus_extras', 'default_num', "int(11) NOT NULL DEFAULT 0 AFTER `min_allowed`"); // 4.11
	if (!$this->column_exists('#__rentalot_plus_extras', 'ordering')) 					// 4.11
		{
		$this->add_column('#__rentalot_plus_extras', 'ordering', "INT(11) NOT NULL DEFAULT 0 AFTER `id`");
		$this->ladb_execute("UPDATE `#__rentalot_plus_extras` set ordering = id");
		}
	$this->add_column('#__rentalot_plus_extras', 'unit_list', "text NOT NULL AFTER `id`"); // 5.02
	$this->add_column('#__rentalot_plus_bookings', 'payment_ids', "VARCHAR( 255 ) NOT NULL DEFAULT  ''"); // 10.00
	$this->add_column('#__rentalot_plus_bookings', 'voucher_code', "varchar(60) NOT NULL DEFAULT '' AFTER `payment_ids`"); // 4.05
	$this->add_column('#__rentalot_plus_bookings', 'salutation', "varchar(60) NOT NULL DEFAULT '' AFTER `lid`"); // 10.06
	$this->add_column('#__rentalot_plus_bookings', 'surname', "varchar(60) NOT NULL DEFAULT '' AFTER `name`"); // 10.06
	$this->add_column('#__rentalot_plus_bookings', 'address2', "varchar(150) NOT NULL DEFAULT '' AFTER `address`"); // 10.06
	$this->add_column('#__rentalot_plus_bookings', 'city', "varchar(50) NOT NULL DEFAULT '' AFTER `address2`"); // 10.06
	$this->add_column('#__rentalot_plus_bookings', 'postcode', "varchar(15) NOT NULL DEFAULT '' AFTER `city`"); // 10.06
	$this->add_column('#__rentalot_plus_bookings', 'county', "varchar(50) NOT NULL DEFAULT '' AFTER `postcode`"); // 10.06
	$this->add_column('#__rentalot_plus_bookings', 'country', "varchar(50) NOT NULL DEFAULT '' AFTER `county`"); // 10.06
	$this->add_column('#__rentalot_plus_enquiries', 'salutation', "varchar(60) NOT NULL DEFAULT '' AFTER `state`"); // 10.16
	$this->add_column('#__rentalot_plus_enquiries', 'surname', "varchar(60) NOT NULL DEFAULT '' AFTER `name`"); // 10.16

// alter tables

	$this->ladb_execute_ignore('ALTER TABLE `#__rentalot_plus_prices` ADD INDEX `date_from` (`date_from`)');
	$this->ladb_execute_ignore('ALTER TABLE `#__rentalot_plus_prices` ADD INDEX `date_to` (`date_to`)');
	$this->ladb_execute_ignore('ALTER TABLE `#__rentalot_plus_prices` ADD INDEX `unit_id` (`unit_id`)');						// 5.02
	$this->ladb_execute_ignore('ALTER TABLE `#__rentalot_plus_extras` CHANGE `description` `description` text NOT NULL');		// 5.03.01
	$this->ladb_execute_ignore('ALTER TABLE `#__rentalot_plus_bookings` CHANGE `extras_details` `price_notes` TEXT NOT NULL');	// 9.00
	$this->ladb_execute_ignore('ALTER TABLE `#__rentalot_plus_bookings` ADD INDEX  `lidix` (`lid` (32))'); // 10.00
	$this->ladb_execute_ignore('ALTER TABLE `#__rentalot_plus_prices` ADD INDEX `unit_date_from` (`unit_id`, `date_from`)');	// 22.21 calendar
	$this->ladb_execute_ignore('ALTER TABLE `#__rentalot_plus_bookings` ADD INDEX `unit_dates` (`unit_id`, `date_to`, `date_from`, `state`)');	// 22.21 calendar
	$this->create_payage_tables();																							// 22.21
	$this->ladb_execute_ignore('ALTER TABLE `#__rentalot_plus_bookings` CHANGE `name` `forenames` varchar(60) NOT NULL');	// 10.06
	$this->ladb_execute_ignore('ALTER TABLE `#__rentalot_plus_bookings` CHANGE `address` `address1` varchar(150) NOT NULL');	// 10.06
    $this->ladb_execute_ignore('ALTER TABLE `#__rentalot_plus_enquiries` CHANGE `name` `forenames` varchar(60) NOT NULL');	// 10.16

// user defined fields and latitude/longitude for version 11.00

	$this->add_column('#__rentalot_plus_bookings', 'udf1', "VARCHAR(255) NOT NULL DEFAULT ''");
	$this->add_column('#__rentalot_plus_bookings', 'udf2', "VARCHAR(255) NOT NULL DEFAULT ''");
	$this->add_column('#__rentalot_plus_bookings', 'udf3', "VARCHAR(255) NOT NULL DEFAULT ''");
	$this->add_column('#__rentalot_plus_bookings', 'udf4', "VARCHAR(255) NOT NULL DEFAULT ''");
	$this->add_column('#__rentalot_plus_bookings', 'udf5', "VARCHAR(255) NOT NULL DEFAULT ''");
	$this->add_column('#__rentalot_plus_bookings', 'udl1', "VARCHAR(255) NOT NULL DEFAULT ''");
	$this->add_column('#__rentalot_plus_bookings', 'udl1_value', "VARCHAR(255) NOT NULL DEFAULT ''");
	$this->add_column('#__rentalot_plus_enquiries', 'udf1', "VARCHAR(255) NOT NULL DEFAULT ''");
	$this->add_column('#__rentalot_plus_enquiries', 'udf2', "VARCHAR(255) NOT NULL DEFAULT ''");
	$this->add_column('#__rentalot_plus_enquiries', 'udf3', "VARCHAR(255) NOT NULL DEFAULT ''");
	$this->add_column('#__rentalot_plus_enquiries', 'udf4', "VARCHAR(255) NOT NULL DEFAULT ''");
	$this->add_column('#__rentalot_plus_enquiries', 'udf5', "VARCHAR(255) NOT NULL DEFAULT ''");
	$this->add_column('#__rentalot_plus_enquiries', 'udl1', "VARCHAR(255) NOT NULL DEFAULT ''");
	$this->add_column('#__rentalot_plus_enquiries', 'udl1_value', "VARCHAR(255) NOT NULL DEFAULT ''");
	$this->add_column('#__rentalot_plus_enquiries', 'phone', "varchar(30) NOT NULL DEFAULT ''");			// 22.31 contact details, people and extras
	$this->add_column('#__rentalot_plus_enquiries', 'address1', "varchar(150) NOT NULL DEFAULT ''");		// 22.31
	$this->add_column('#__rentalot_plus_enquiries', 'postcode', "varchar(15) NOT NULL DEFAULT ''");			// 22.31
	$this->add_column('#__rentalot_plus_enquiries', 'city', "varchar(50) NOT NULL DEFAULT ''");				// 22.31
	$this->add_column('#__rentalot_plus_enquiries', 'country', "varchar(50) NOT NULL DEFAULT ''");			// 22.31
	$this->add_column('#__rentalot_plus_enquiries', 'num_adults', "smallint(6) NOT NULL DEFAULT 0");		// 22.31
	$this->add_column('#__rentalot_plus_enquiries', 'num_children', "smallint(6) NOT NULL DEFAULT 0");		// 22.31
	$this->add_column('#__rentalot_plus_enquiries', 'num_babies', "smallint(6) NOT NULL DEFAULT 0");		// 22.31
	$this->add_column('#__rentalot_plus_enquiries', 'extras', "text NULL");									// 22.31 quantities as JSON, NULL = not asked
	$this->add_column('#__rentalot_plus_enquiries', 'num_reduced', "smallint(6) NOT NULL DEFAULT 0 AFTER `num_adults`");	// 22.32 how many of the adults pay the reduced tourist tax
	$this->add_column('#__rentalot_plus_units', 'short_description', "text NOT NULL DEFAULT ''");
	$this->add_column('#__rentalot_plus_units', 'latitude', "DECIMAL(18,15) NOT NULL DEFAULT 0");
	$this->add_column('#__rentalot_plus_units', 'longitude', "DECIMAL(18,15) NOT NULL DEFAULT 0");
	$this->add_column('#__rentalot_plus_config', 'auto', "tinyint(1) NOT NULL DEFAULT 0 AFTER `value`"); // 13.00
	$this->add_column('#__rentalot_plus_units', 'min_nights', "INT(11) NOT NULL DEFAULT 0");             // 13.03
	$this->add_column('#__rentalot_plus_units', 'max_nights', "INT(11) NOT NULL DEFAULT 0");             // 13.03
	$this->add_column('#__rentalot_plus_units', 'security_deposit', "float NOT NULL DEFAULT 100");         // 13.03
	$this->add_column('#__rentalot_plus_units', 'bookable_online', "tinyint(1) NOT NULL DEFAULT 1 AFTER `longitude`");     // 14.01
$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_extras` ADD `translations` text NOT NULL");       // 14.00
$this->add_column('#__rentalot_plus_leadsources', 'price_list', "tinyint(1) NOT NULL DEFAULT 0");			// 22.03 price list per lead source
	$this->add_column('#__rentalot_plus_prices', 'advertised_price_1', "decimal(10,2) NOT NULL DEFAULT 0");		// 22.03
	$this->add_column('#__rentalot_plus_prices', 'advertised_price_2', "decimal(10,2) NOT NULL DEFAULT 0");		// 22.03
	$this->add_column('#__rentalot_plus_extras', 'show_in_report',"tinyint(1) NOT NULL DEFAULT 0");			// 22.02 housekeeping report
	$this->add_column('#__rentalot_plus_extras', 'show_in_enquiry',"tinyint(1) NOT NULL DEFAULT 1");		// 22.31 0 = no, 1 = guests can select it, 2 = information only
	$this->add_column('#__rentalot_plus_extras', 'guest_label',"varchar(100) NOT NULL DEFAULT ''");			// 22.32 e.g. Dog|Dogs, for %T_GUESTS%
	$this->add_column('#__rentalot_plus_extras', 'is_tourist_tax',"tinyint(1) NOT NULL DEFAULT 0");			// 22.32 the reports count this extra as tourist tax, not as revenue
	$this->add_column('#__rentalot_plus_extras', 'price_text',"varchar(60) NOT NULL DEFAULT ''");				// 22.32 shown after the price instead of the price type
	$this->add_column('#__rentalot_plus_sync', 'desc_option', "tinyint(2) NOT NULL DEFAULT 0");				// 22.02 iCal export options
	$this->add_column('#__rentalot_plus_sync', 'desc_template_id', "int(11) NOT NULL DEFAULT 0");			// 22.02
	$this->add_column('#__rentalot_plus_sync', 'date_option', "tinyint(2) NOT NULL DEFAULT 0");				// 22.02
	$this->add_column('#__rentalot_plus_sync', 'checkin_time', "varchar(5) NOT NULL DEFAULT '16:00'");		// 22.02
	$this->add_column('#__rentalot_plus_sync', 'checkout_time', "varchar(5) NOT NULL DEFAULT '10:00'");		// 22.02
	$this->add_column('#__rentalot_plus_sync', 'carddav_user', "varchar(60) NOT NULL DEFAULT ''");			// 22.18 CardDAV address book
	$this->add_column('#__rentalot_plus_sync', 'carddav_password', "varchar(255) NOT NULL DEFAULT ''");		// 22.18
	$this->add_column('#__rentalot_plus_sync', 'days_before', "int(11) NOT NULL DEFAULT 0");				// 22.18
	$this->add_column('#__rentalot_plus_sync', 'weeks_after', "int(11) NOT NULL DEFAULT 2");				// 22.18
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_attributes` ADD `translations` text NOT NULL");   // 14.00
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_units` ADD `translations` text NOT NULL");        // 14.00
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_config` ADD `translations` text NOT NULL");       // 14.00
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_leadsources` ADD `translations` text NOT NULL");  // 14.01
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_config` DROP `jf_title`");                                  // 15.00
	$this->add_column('#__rentalot_plus_bookings', 'num_adults', "smallint(6) NOT NULL DEFAULT 0");                       // 14.04
	$this->add_column('#__rentalot_plus_bookings', 'num_reduced', "smallint(6) NOT NULL DEFAULT 0 AFTER `num_adults`");	// 22.32
	$this->add_column('#__rentalot_plus_bookings', 'num_children', "smallint(6) NOT NULL DEFAULT 0");                     // 14.04
	$this->add_column('#__rentalot_plus_bookings', 'num_babies', "smallint(6) NOT NULL DEFAULT 0");                       // 14.04
	$this->add_column('#__rentalot_plus_units',    'account_group', "varchar(60) NOT NULL DEFAULT ''");                   // 14.04
	$this->add_column('#__rentalot_plus_units', 'period_data', "mediumblob NOT NULL AFTER `translations`");               // 14.05
	$this->add_column('#__rentalot_plus_attributes', 'searchable', "tinyint(1) NOT NULL DEFAULT '1' AFTER `published`");  // 15.00
	$this->add_column('#__rentalot_plus_bookings', 'language', "varchar(5) NOT NULL DEFAULT '' AFTER `email`");           // 15.00
	$this->add_column('#__rentalot_plus_enquiries', 'language', "varchar(5) NOT NULL DEFAULT '' AFTER `email`");          // 15.00
	$this->add_column('#__rentalot_plus_bookings', 'source', "tinyint(2) NOT NULL DEFAULT 0 AFTER `state`");              // 16.00
	$this->add_column('#__rentalot_plus_sync', 'timeout', "int(11) NOT NULL DEFAULT 20 AFTER `url`");                     // 16.03
	$this->add_column('#__rentalot_plus_sync', 'multi_cons', "tinyint(1) NOT NULL DEFAULT 1 AFTER `ignore_filter`");      // 21.05.01

	$this->add_column('#__rentalot_plus_currencies', 'precision', "tinyint(2) NOT NULL DEFAULT 2 AFTER `adjust_factor`");                   // 16.03
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_units` MODIFY COLUMN `account_group` varchar(60) NOT NULL DEFAULT ''");       // 15.00
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_vouchers` MODIFY COLUMN `description` varchar(255) NOT NULL DEFAULT ''");     // 15.00
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_enquiries` CHANGE `booking_id` `booking_id` VARCHAR(12) NOT NULL DEFAULT 0"); // 17.10

    $this->map_user_field_configs();    // 11.00
    $this->map_avail_tooltips();        // 12.00
	$this->map_date_picker();			// 15.00

	$this->add_column('#__rentalot_plus_prices', 'comment', "varchar(255) NOT NULL DEFAULT ''");                            // 17.00
	$this->add_column('#__rentalot_plus_sync', 'inc_bookings', "tinyint(2) NOT NULL DEFAULT 0 AFTER `state`");            	// 17.01
	$this->add_column('#__rentalot_plus_bookings', 'status_details', " VARCHAR(255) NOT NULL DEFAULT ''");                  // 18.06
    $this->ladb_execute_ignore('ALTER TABLE `#__rentalot_plus_bookings` CHANGE `county` `county` varchar(50) NOT NULL');	// 18.07
    $this->ladb_execute_ignore('ALTER TABLE `#__rentalot_plus_bookings` CHANGE `country` `country` varchar(50) NOT NULL');	// 18.07
	$this->add_column('#__rentalot_plus_sync', 'ignore_filter', "varchar(60) NOT NULL DEFAULT '' AFTER `name_filter`");     // 18.08
	$this->add_column('#__rentalot_plus_units', 'booking_terms_template', "int(11)  NOT NULL DEFAULT 0 AFTER `account_group`");     // 19.00
	$this->add_column('#__rentalot_plus_bookings', 'tourist_tax', "DECIMAL(10,2) NOT NULL DEFAULT 0 AFTER `discount`");           	// 19.00
	$this->add_column('#__rentalot_plus_bookings', 'tourist_tax_detail', "varchar(255) NOT NULL DEFAULT '' AFTER `tourist_tax`");   // 19.00
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` MODIFY COLUMN `tourist_tax_detail` text NULL");				// 22.32 can be longer with several seasons
	$this->add_column('#__rentalot_plus_units', 'uopa_basis', "tinyint(2) NOT NULL DEFAULT 0");     								// 19.05
	$this->add_column('#__rentalot_plus_units', 'uopa_base', "int(11) NOT NULL DEFAULT 0");     									// 19.05
	$this->add_column('#__rentalot_plus_units', 'uopa_amount', "decimal(10,2) NOT NULL DEFAULT 0");									// 19.05
	$this->add_column('#__rentalot_plus_bookings', 'uopa_amount', "decimal(10,2) NOT NULL DEFAULT 0 AFTER `base_price`");  			// 19.05
	$this->add_column('#__rentalot_plus_bookings', 'uopa_people', "smallint(6) NOT NULL DEFAULT 0 AFTER `uopa_amount`");  			// 19.05
	$this->add_column('#__rentalot_plus_sync', 'del_bookings', "tinyint(2) NOT NULL DEFAULT 0 AFTER `inc_bookings`");            	// 19.05

    $this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` CHANGE `county` `county` varchar(50) NOT NULL DEFAULT ''");	// 20.04
    $this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` CHANGE `salutation` `salutation` varchar(60) NOT NULL DEFAULT ''");	// 20.04
    $this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` CHANGE `forenames` `forenames` varchar(60) NOT NULL DEFAULT ''");	// 20.04
    $this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` CHANGE `surname` `surname` varchar(60) NOT NULL DEFAULT ''");	// 20.04
    $this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` CHANGE `address1` `address1` varchar(150) NOT NULL DEFAULT ''");	// 20.04
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` CHANGE `address2` `address2` varchar(150) NOT NULL DEFAULT ''");	// 20.04
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` CHANGE `city` `city` varchar(50) NOT NULL DEFAULT ''");	// 20.04
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` CHANGE `postcode` `postcode` varchar(15) NOT NULL DEFAULT ''");	// 20.04
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` CHANGE `country` `country` varchar(50) NOT NULL DEFAULT ''");	// 20.04
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` CHANGE `email` `email` varchar(80) NOT NULL DEFAULT ''");	// 20.04
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` CHANGE `phone_home` `phone_home` varchar(30) NOT NULL DEFAULT ''");	// 20.04
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` CHANGE `phone_mobile` `phone_mobile` varchar(30) NOT NULL DEFAULT ''");	// 20.04
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` CHANGE `date_booked` `date_booked` date DEFAULT NULL DEFAULT ''");	// 20.04
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` CHANGE `leadsource_id` `leadsource_id` int(11) NOT NULL DEFAULT 0");	// 20.04
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` CHANGE `booking_ref` `booking_ref` varchar(25) NOT NULL DEFAULT ''");	// 20.07
	$this->ladb_execute_ignore("ALTER TABLE `#__rentalot_plus_bookings` CHANGE `currency` `currency` char(3) NOT NULL DEFAULT ''");	// 20.04

// remove any prices with zero dates - created by a bug in the price import process in an earlier version

	$this->ladb_execute_ignore("DELETE FROM `#__rentalot_plus_prices` WHERE `date_from` = '0000-00-00' OR `date_to` = '0000-00-00'");

// make sure we have the minimum data needed by RentalotPlus

	if (!$this->verifyMinimumData())
		{
        $this->app->enqueueMessage("Rentalot Plus detected a problem while installing configuration data. The installation failed. Please contact support.", 'error');
		return false;
		}

	$this->install_variable_overview();

// create the document directory if it doesn't exist

	$sb_document_dir = $this->getConfig('sb_document_dir');
	$sb_document_dir = str_replace('%SITE_ROOT%', JPATH_ROOT, $sb_document_dir);
	if (!empty($sb_document_dir) && !is_dir($sb_document_dir))
		@mkdir($sb_document_dir);

// .. and block direct access to it from the web

	if (!empty($sb_document_dir))
		{
		require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/document_helper.php';
		if (!LARP_doc::protect_directory($sb_document_dir))
			$this->app->enqueueMessage($this->get_text('COM_RENTALOTPLUS_DOC_DIR_UNPROTECTED').' ('.$sb_document_dir.')', 'warning');
		}

// Fix the bookings table if any currencies are blank (7.04)

	$this->updateBookingCurrency();

// Fix the unit_attribute table for any entries belonging to deleted units (8.01.02)

	$this->ladb_execute_ignore("DELETE A FROM `#__rentalot_plus_unitattributes` as A LEFT JOIN `#__rentalot_plus_units` as U ON A.unit_id = U.id WHERE 1 AND U.id IS NULL");

// Migrate min_nights and security_deposit to unit records

    $this->updateUnits();

// Uninstall the notifier plugin and delete any old lock files and log files (14.01)

    $this->uninstall_notifier();

// At version 16 we moved the iCal sync configs to the sync table

	$this->map_ical_configs();
	$this->setConfig('version', $component_version, CONFIG_CATEGORY_GENERAL);		// remember the latest component version to be installed

// At version 18.02 we switched from using sb_address_fields and sb_address_validation to each field having its own config

	$this->map_address_configs();

// From version 20.00, the old daily slider options 101 - 105 are re-configured to use the daily scrolling layout

	$this->map_avail_options();

// Prior to version 21.03.02, attribute and extra icons were stored relative to <site>/media/com_rentalotplus
// - here we change them to be relative to the site root

	if (isset($this->previous_component_version) && version_compare($this->previous_component_version,'21.03.02',"<"))
		$this->update_icons();

// calendar acceleration (optional, not every server allows stored procedures): keep, create or remove procedure and event

	$this->calendarCache($parent);

// update channel: with the test channel, keep the second update site (Joomla only re-adds the stable one from the manifest)

	$this->updateChannel($parent);

// put the menu item of the optional Danalock add-on back into our branch of the administrator menu

	$this->attachDanalockMenu();

// write an entry to the system log (type 3 = LARP_LOG_INFO)

	$query = "INSERT INTO `#__rentalot_plus_log` (`log_type`, `title`, `detail`) VALUES (3, 'Installed Rentalot Plus version $component_version', '')";
	$this->ladb_execute($query);

// we are done, show the update or install message

	if (isset($this->previous_component_version) && version_compare($this->previous_component_version,$component_version,"<"))
		{
		$url = 'https://github.com/SvenPausH/Rentalotplus';
		$link = HTMLHelper::link($url, $url, 'target="_blank"');
		$this->app->enqueueMessage("Rentalot Plus updated to version $component_version. Here's what changed: $link", 'message');
		$previous_component_major_version = strtok($this->previous_component_version,'.');
		$current_component_major_version = strtok($component_version,'.');
		if ($current_component_major_version > $previous_component_major_version)
			{
			$url = 'https://github.com/SvenPausH/Rentalotplus';
			$link = HTMLHelper::link($url, $url, 'target="_blank"');
			$this->app->enqueueMessage("You just installed a new major version of Rentalot Plus. Please download the Upgrade Guide at $link and check if you need to take any actions.", 'notice');
			}
		}
    else
	    {
	    $this->app->enqueueMessage("Rentalot Plus version $component_version installed.", 'message');
	    if (!isset($this->previous_component_version))
	        $this->app->enqueueMessage("Tip: the availability calendar can be accelerated with a cache table: Configuration > General > Calendar acceleration. Rentalot Plus checks whether your database server allows it.", 'message');
	    }
	return true;
}

//-------------------------------------------------------------------------------
// On every update Joomla deletes our administrator menu and creates it again. The menu item of the optional
// Danalock add-on, which lies below ours, is moved to the top level by that. Here it is moved back.
// Does nothing without the add-on. Never stops the installation.
//
private function attachDanalockMenu()
{
	try
		{
		$query = "SELECT m.`id` FROM `#__menu` m JOIN `#__extensions` e ON e.`extension_id` = m.`component_id`
					WHERE m.`client_id` = 1 AND m.`menutype` = 'main' AND m.`parent_id` = 1 AND e.`type` = 'component' AND e.`element` = ";
		$danalock_id = (int) $this->ladb_loadResult($query."'com_rentalotplus_danalock' ORDER BY m.`id` LIMIT 1", true);
		$parent_id = (int) $this->ladb_loadResult($query."'com_rentalotplus' ORDER BY m.`id` DESC LIMIT 1", true);
		if (!$danalock_id || !$parent_id)
			return;
		$this->_db->setQuery("UPDATE `#__menu` SET `parent_id` = $parent_id, `level` = 2 WHERE `id` = $danalock_id");
		$this->_db->execute();
		$table = new \Joomla\CMS\Table\Menu($this->_db);
		$table->rebuild();			// calculates the order, the level and the path of all items
		}
	catch (\Throwable $e)
		{
		return;
		}
}

//-------------------------------------------------------------------------------
// Calendar acceleration: keeps, creates or removes the stored procedure and the MySQL event according to the
// option cal_cache (Configuration > General). If the server does not allow it, the option is switched off and
// the calendar works without the cache table. Never stops the installation.
//
private function calendarCache($parent)
{
	try
		{
		if (!$this->loadCalCacheHelper($parent))
			return;
		foreach (LARP_cal_cache::install_check() as $message)
			$this->app->enqueueMessage($message[0], $message[1]);
		}
	catch (\Throwable $e)
		{
		$this->app->enqueueMessage('Calendar acceleration: '.$e->getMessage(), 'notice');
		}
}

//-------------------------------------------------------------------------------
// Update channel (Configuration > General > Updates): makes the update sites match the option. Never stops the installation.
//
private function updateChannel($parent)
{
	try
		{
		if (!class_exists('LARP_update_channel'))
			{
			$paths = array(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/update_channel_helper.php');
			try
				{
				array_unshift($paths, $parent->getParent()->getPath('source').'/admin/helpers/update_channel_helper.php');
				}
			catch (\Throwable $e)
				{
				}
			foreach ($paths as $path)
				if (is_file($path))
					{
					require_once $path;
					break;
					}
			}
		if (class_exists('LARP_update_channel') && LARP_update_channel::test_channel())
			LARP_update_channel::apply(true);
		}
	catch (\Throwable $e)
		{
		}
}

//-------------------------------------------------------------------------------
// The helper comes from the installation package (install/update) or from the installed component (uninstall)
//
private function loadCalCacheHelper($parent)
{
	if (class_exists('LARP_cal_cache'))
		return true;
	$paths = array(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/cal_cache_helper.php');
	try
		{
		array_unshift($paths, $parent->getParent()->getPath('source').'/admin/helpers/cal_cache_helper.php');
		}
	catch (\Throwable $e)
		{
		}
	foreach ($paths as $path)
		if (is_file($path))
			{
			require_once $path;
			return class_exists('LARP_cal_cache');
			}
	return false;
}

//-------------------------------------------------------------------------------
// Payage is no longer available. Some queries still read its tables (payments of a booking, data export).
// If Payage is not installed, empty tables with the columns used here are created, so these queries do not fail.
// An installed Payage keeps its own tables.
//
function create_payage_tables()
{
	if (file_exists(JPATH_ADMINISTRATOR.'/components/com_payage/api.php'))
		return;
	$this->ladb_execute_ignore("CREATE TABLE IF NOT EXISTS `#__payage_payments` (
	  `id` int(11) NOT NULL AUTO_INCREMENT,
	  `date_time_initiated` datetime DEFAULT NULL,
	  `app_transaction_id` varchar(255) NOT NULL DEFAULT '',
	  `pg_status_code` int(11) NOT NULL DEFAULT 0,
	  `currency` varchar(3) NOT NULL DEFAULT '',
	  `gross_amount` double NOT NULL DEFAULT 0,
	  PRIMARY KEY (`id`),
	  KEY `app_transaction_id` (`app_transaction_id`(32))
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
	$this->ladb_execute_ignore("CREATE TABLE IF NOT EXISTS `#__payage_accounts` (
	  `id` int(11) NOT NULL AUTO_INCREMENT,
	  PRIMARY KEY (`id`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

//-------------------------------------------------------------------------------
// Delete CSS files that were in the package by mistake until 22.30-beta11.
// A file that is active or that somebody has changed is kept.
//
private function delete_old_css_files()
{
	$old_files = array(
		'test.css' => array('941bf1d7108bc35a0596fce3e301de85', 'ae5bb7162852182e3c26d0d050690479', '41f5d70bbc1e56a7147230c0c8479a4d'),
		'kopieren_rentalotplus_base.css' => array('6365c895b375fc6cf2ab7c1bbec1b6ce'),
		'OLD_com_rentalotplus.css' => array('fd2c4a224b6f08811128a0184d387be3'));
	$active_css_file = $this->ladb_loadResult("SELECT `value` FROM `#__rentalot_plus_config` WHERE `name` = 'active_css_file'");
	foreach ($old_files as $file_name => $hashes)
		{
		$path = JPATH_SITE.'/media/com_rentalotplus/css/'.$file_name;
		if (($file_name != $active_css_file) && file_exists($path) && in_array(md5_file($path), $hashes))
			@unlink($path);
		}
}

//-------------------------------------------------------------------------------
// Create our database tables
// Note that in Renatlot Plus, the 'salutation' column is used to store a person's title, not the entire salutation.
// At version 15 we began to use the term 'salutation' to mean the form of a person's name used to address them in a letter or email.
// But we are not going to change the database columns or field variable names. So 'salutation' really means 'title'.
//
function create_tables()
{
	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_bookingextras` (
		  `booking_id` int(11) NOT NULL DEFAULT 0,
		  `extra_id` int(11) NOT NULL DEFAULT 0,
		  `quantity` int(11) NOT NULL DEFAULT 0,
		  `total_price` decimal(10,2) NOT NULL DEFAULT 0,
		  UNIQUE KEY `bookingextra` (`booking_id`,`extra_id`)
		) DEFAULT CHARSET=utf8mb4;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_bookings` (
		  `id` int(11) NOT NULL AUTO_INCREMENT,
		  `unit_id` int(11) NOT NULL DEFAULT 0,
		  `date_from` date NOT NULL,
		  `date_to` date NOT NULL,
		  `num_periods` smallint(6) NOT NULL DEFAULT 0,
		  `state` tinyint(2) NOT NULL DEFAULT 0,
		  `source` tinyint(2) NOT NULL DEFAULT 0,
		  `lid` char(32) NOT NULL DEFAULT '',
		  `salutation` varchar(60) NOT NULL DEFAULT '',
		  `forenames` varchar(60) NOT NULL DEFAULT '',
		  `surname` varchar(60) NOT NULL DEFAULT '',
		  `address1` varchar(150) NOT NULL DEFAULT '',
		  `address2` varchar(150) NOT NULL DEFAULT '',
		  `city` varchar(50) NOT NULL DEFAULT '',
		  `postcode` varchar(15) NOT NULL DEFAULT '',
		  `county` varchar(50) NOT NULL DEFAULT '',
		  `country` varchar(50) NOT NULL DEFAULT '',
		  `email` varchar(80) NOT NULL DEFAULT '',
		  `language` varchar(5) NOT NULL DEFAULT '',
		  `phone_home` varchar(30) NOT NULL DEFAULT '',
		  `phone_mobile` varchar(30) NOT NULL DEFAULT '',
		  `date_booked` date DEFAULT NULL,
		  `leadsource_id` int(11) NOT NULL DEFAULT 0,
		  `booking_ref` varchar(25) NOT NULL DEFAULT '',
		  `comments` text NOT NULL,
		  `currency` char(3) NOT NULL DEFAULT '',
		  `currency_rate` float NOT NULL DEFAULT '1',
		  `base_price` decimal(10,2) NOT NULL DEFAULT 0,
		  `uopa_amount` decimal(10,2) NOT NULL DEFAULT 0,
		  `uopa_people` smallint(6) NOT NULL DEFAULT 0,
		  `extras_price` decimal(10,2) NOT NULL DEFAULT 0,
		  `price_notes` text NOT NULL,
		  `security_price` decimal(10,2) NOT NULL DEFAULT 0,
		  `discount` decimal(10,2) NOT NULL DEFAULT 0,
		  `tourist_tax` decimal(10,2) NOT NULL DEFAULT 0,
		  `tourist_tax_detail` varchar(255) NOT NULL DEFAULT '',
		  `payment1_due` date DEFAULT NULL,
		  `payment1_amount` decimal(10,2) NOT NULL DEFAULT 0,
		  `payment1_paid` tinyint(1) NOT NULL DEFAULT 0,
		  `payment2_due` date DEFAULT NULL,
		  `payment2_amount` decimal(10,2) NOT NULL DEFAULT 0,
		  `payment2_paid` tinyint(1) NOT NULL DEFAULT 0,
		  `payment3_due` date DEFAULT NULL,
		  `payment3_amount` decimal(10,2) NOT NULL DEFAULT 0,
		  `payment3_paid` tinyint(1) NOT NULL DEFAULT 0,
		  `payment4_due` date DEFAULT NULL,
		  `payment4_amount` double(10,2) NOT NULL DEFAULT 0,
		  `payment4_paid` tinyint(1) NOT NULL DEFAULT 0,
		  `checkout_details` text NOT NULL,
		  `deposit_return_amount` decimal(10,2) NOT NULL DEFAULT 0,
		  `deposit_returned` tinyint(1) NOT NULL DEFAULT 0,
		  `accommodation_tax_rate` decimal(10,2) NOT NULL DEFAULT 0,
		  `extras_tax_rate` decimal(10,2) NOT NULL DEFAULT 0,
		  `payment_ids` varchar(255) NOT NULL DEFAULT '',
		  `voucher_code` varchar(60) NOT NULL DEFAULT '',
		  `udf1` varchar(255) NOT NULL DEFAULT '',
		  `udf2` varchar(255) NOT NULL DEFAULT '',
		  `udf3` varchar(255) NOT NULL DEFAULT '',
		  `udf4` varchar(255) NOT NULL DEFAULT '',
		  `udf5` varchar(255) NOT NULL DEFAULT '',
		  `udl1` varchar(255) NOT NULL DEFAULT '',
		  `udl1_value` varchar(255) NOT NULL DEFAULT '',
		  `num_adults` smallint(6) NOT NULL DEFAULT 0,
		  `num_reduced` smallint(6) NOT NULL DEFAULT 0,
		  `num_children` smallint(6) NOT NULL DEFAULT 0,
		  `num_babies` smallint(6) NOT NULL DEFAULT 0,
		  `status_details` varchar(255) NOT NULL DEFAULT '',
		  PRIMARY KEY (`id`),
		  KEY `lidix` (`lid`)
		)  DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1 ;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_config` (
		  `id` int(11) NOT NULL AUTO_INCREMENT,
		  `category` smallint(6) NOT NULL DEFAULT 0,
		  `name` varchar(60) NOT NULL DEFAULT '',
		  `description` varchar(255) NOT NULL DEFAULT '',
          `subject` varchar(255) NOT NULL DEFAULT '',
		  `value` text,
		  `auto` tinyint(1) NOT NULL DEFAULT 0,
          `translations` text NOT NULL,
		  PRIMARY KEY  (`id`)
		)  DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1 ;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_currencies` (
		  `id` int(11) NOT NULL AUTO_INCREMENT,
		  `base_currency` tinyint(1) NOT NULL DEFAULT 0,
		  `published` tinyint(1) NOT NULL DEFAULT '1',
		  `code` char(3) NOT NULL,
		  `currency_format` smallint(6) NOT NULL DEFAULT '1',
		  `name` varchar(30) NOT NULL,
		  `symbol` varchar(10) NOT NULL,
		  `latest_rate` float NOT NULL DEFAULT '1',
		  `latest_update` datetime DEFAULT NULL,
		  `adjust_factor` float NOT NULL DEFAULT '1',
		  `precision` tinyint(2) NOT NULL DEFAULT 2,
		  `customer_rate` float NOT NULL DEFAULT '1',
		  PRIMARY KEY (`id`)
		)  DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1 ;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_enquiries` (
		  `id` int(11) NOT NULL AUTO_INCREMENT,
		  `actioned` tinyint(1) NOT NULL DEFAULT 0,
		  `unit_id` int(11) NOT NULL DEFAULT 0,
		  `datefrom` date NOT NULL,
		  `dateto` date NOT NULL,
		  `state` tinyint(2) NOT NULL DEFAULT 0,
		  `salutation` varchar(60) NOT NULL,
		  `forenames` varchar(60) NOT NULL,
		  `surname` varchar(60) NOT NULL,
		  `email` varchar(80) NOT NULL,
		  `language` varchar(5) NOT NULL DEFAULT '',
		  `date_enquired` datetime DEFAULT NULL,
		  `leadsource_id` int(255) NOT NULL DEFAULT 0,
		  `booking_id` varchar(12) NOT NULL DEFAULT 0,
		  `comments` text NOT NULL,
		  `udf1` varchar(255) NOT NULL DEFAULT '',
		  `udf2` varchar(255) NOT NULL DEFAULT '',
		  `udf3` varchar(255) NOT NULL DEFAULT '',
		  `udf4` varchar(255) NOT NULL DEFAULT '',
		  `udf5` varchar(255) NOT NULL DEFAULT '',
		  `udl1` varchar(255) NOT NULL DEFAULT '',
		  `udl1_value` varchar(255) NOT NULL DEFAULT '',
		  `phone` varchar(30) NOT NULL DEFAULT '',
		  `address1` varchar(150) NOT NULL DEFAULT '',
		  `postcode` varchar(15) NOT NULL DEFAULT '',
		  `city` varchar(50) NOT NULL DEFAULT '',
		  `country` varchar(50) NOT NULL DEFAULT '',
		  `num_adults` smallint(6) NOT NULL DEFAULT 0,
		  `num_reduced` smallint(6) NOT NULL DEFAULT 0,
		  `num_children` smallint(6) NOT NULL DEFAULT 0,
		  `num_babies` smallint(6) NOT NULL DEFAULT 0,
		  `extras` text NULL,
		  PRIMARY KEY (`id`)
		)  DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1 ;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_extras` (
		  `id` int(11) NOT NULL AUTO_INCREMENT,
		  `unit_list` text NOT NULL,
		  `ordering` int(11)  NOT NULL DEFAULT 0,
		  `price_type` tinyint(4) NOT NULL DEFAULT 0,
		  `extra_name` varchar(60) NOT NULL,
		  `icon` text NOT NULL,
		  `price` decimal(10,2) NOT NULL DEFAULT 0,
		  `published` tinyint(1) NOT NULL DEFAULT '1',
		  `description` text NOT NULL,
		  `max_available` int(11) NOT NULL DEFAULT 0,
		  `min_allowed` int(11) NOT NULL DEFAULT 0,
		  `default_num` int(11) NOT NULL DEFAULT 0,
`translations` text NOT NULL,
		  `show_in_report` tinyint(1) NOT NULL DEFAULT 0,
		  `show_in_enquiry` tinyint(1) NOT NULL DEFAULT 1,
		  `guest_label` varchar(100) NOT NULL DEFAULT '',
		  `is_tourist_tax` tinyint(1) NOT NULL DEFAULT 0,
		  `price_text` varchar(60) NOT NULL DEFAULT '',
		  PRIMARY KEY  (`id`)
		) DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1 ;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_leadsources`(
		  `id` int(11) NOT NULL AUTO_INCREMENT,
		  `leadsource_name` varchar(60) NOT NULL,
		  `published` tinyint(1) NOT NULL DEFAULT '1',
`translations` text NOT NULL,
		  `price_list` tinyint(1) NOT NULL DEFAULT 0,
		  PRIMARY KEY (`id`)
		)  DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1 ;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_prices`(
		  `id` int(11) NOT NULL AUTO_INCREMENT,
		  `published` tinyint(1) NOT NULL DEFAULT 0,
		  `unit_id` int(11) NOT NULL DEFAULT 0,
		  `date_from` date NOT NULL,
		  `date_to` date NOT NULL,
		  `advertised_price` decimal(10,2) NOT NULL DEFAULT 0,
		  `advertised_price_1` decimal(10,2) NOT NULL DEFAULT 0,
		  `advertised_price_2` decimal(10,2) NOT NULL DEFAULT 0,
		  `discountable` tinyint(1) NOT NULL DEFAULT 0,
		  `comment` varchar(255) NOT NULL DEFAULT '',
		  PRIMARY KEY (`id`),
		  KEY `date_from` (`date_from`),
		  KEY `date_to` (`date_to`),
		  KEY `unit_id` (`unit_id`)
		)  DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1 ;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_units` (
		  `id` int(11) NOT NULL AUTO_INCREMENT,
		  `published` tinyint(1) NOT NULL DEFAULT 1,
		  `ordering` int(11)  NOT NULL DEFAULT 0,
		  `max_people` int(11) NOT NULL DEFAULT 0,
		  `unit_name` varchar(60) NOT NULL,
          `description` text NOT NULL,
          `short_description` text NOT NULL,
		  `latitude` DECIMAL(18,15) NOT NULL DEFAULT 0,
		  `longitude` DECIMAL(18,15) NOT NULL DEFAULT 0,
		  `bookable_online` tinyint(1) NOT NULL DEFAULT 1,
		  `min_nights` int(11) NOT NULL DEFAULT 0,
		  `max_nights` int(11) NOT NULL DEFAULT 0,
		  `security_deposit` float NOT NULL DEFAULT 100,
          `translations` text NOT NULL,
          `period_data` mediumblob NOT NULL,
		  `account_group` varchar(60) NOT NULL DEFAULT '',
		  `booking_terms_template` int(11)  NOT NULL DEFAULT 0,
		  `uopa_basis` tinyint(2) NOT NULL DEFAULT 0,
		  `uopa_base` int(11) NOT NULL DEFAULT 0,
		  `uopa_amount` decimal(10,2) NOT NULL DEFAULT 0,
		  PRIMARY KEY (`id`)
		)  DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1 ;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_attributes` (
		  `id` int(11) NOT NULL AUTO_INCREMENT,
		  `published` tinyint(1) NOT NULL DEFAULT '1',
		  `searchable` tinyint(1) NOT NULL DEFAULT '1',
		  `attribute_name` varchar(60) NOT NULL,
		  `icon` text NOT NULL,
          `translations` text NOT NULL,
		  PRIMARY KEY (`id`)
		) DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1 ;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_unitattributes` (
		  `unit_id` int(11) NOT NULL DEFAULT 0,
		  `attribute_id` int(11) NOT NULL DEFAULT 0,
		  UNIQUE KEY `unitattrib` (`unit_id`,`attribute_id`)
		) DEFAULT CHARSET=utf8mb4;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_stats` (
		  `id` int(11) NOT NULL AUTO_INCREMENT,
		  `date` date NOT NULL,
		  `unit_id` int(11) NOT NULL,
		  `hits` int(11) NOT NULL DEFAULT 0,
		  PRIMARY KEY (`id`)
		)  DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1 ;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_vouchers` (
		  `id` int(11) NOT NULL AUTO_INCREMENT,
		  `published` tinyint(1) NOT NULL DEFAULT 0,
		  `voucher_code` varchar(60) NOT NULL,
		  `description` varchar(255) NOT NULL DEFAULT '',
		  `voucher_type` tinyint(4) NOT NULL DEFAULT 0,
		  `date_from` date NOT NULL,
		  `date_to` date NOT NULL,
		  `amount` decimal(10,2) NOT NULL DEFAULT 0,
		  `max_uses` tinyint(1) NOT NULL DEFAULT 0,
		  `times_used` tinyint(1) NOT NULL DEFAULT 0,
		  `booking_ids` mediumtext NOT NULL,
		  PRIMARY KEY (`id`),
		  KEY `date_to` (`date_to`)
		)  DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1 ;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_odt` (
		  `id` int(11) NOT NULL AUTO_INCREMENT,
		  `template_name` varchar(60) NOT NULL DEFAULT '',
		  `file_pattern` varchar(255) NOT NULL DEFAULT '',
		  `language` varchar(10) NOT NULL DEFAULT '',
		  `ttax_details` tinyint(1) NOT NULL DEFAULT 1,
		  `original_name` varchar(255) NOT NULL DEFAULT '',
		  `date_modified` datetime NULL,
		  `file_data` mediumtext NOT NULL,
		  PRIMARY KEY (`id`)
		) DEFAULT CHARSET=utf8mb4;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_ttax` (
		  `id` int(11) NOT NULL AUTO_INCREMENT,
		  `published` tinyint(1) NOT NULL DEFAULT 1,
		  `rule_name` varchar(60) NOT NULL DEFAULT '',
		  `unit_list` text NOT NULL,
		  `rate_type` tinyint(2) NOT NULL DEFAULT 1,
		  `count_mode` tinyint(2) NOT NULL DEFAULT 1,
		  `max_days` int(11) NOT NULL DEFAULT 0,
		  `adults_free` int(11) NOT NULL DEFAULT 0,
		  `children_free` int(11) NOT NULL DEFAULT 0,
		  `babies_free` int(11) NOT NULL DEFAULT 0,
		  `include_tax` tinyint(1) NOT NULL DEFAULT 0,
		  `include_extras` tinyint(1) NOT NULL DEFAULT 0,
		  `seasons` text NOT NULL,
		  PRIMARY KEY (`id`)
		) DEFAULT CHARSET=utf8mb4;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_countries` (
		  `id` int(11) NOT NULL AUTO_INCREMENT,
		  `published` tinyint(1) NOT NULL DEFAULT 0,
		  `country_code` varchar(20) NOT NULL DEFAULT '',
		  `country_name` varchar(60) NOT NULL DEFAULT '',
		  PRIMARY KEY (`id`)
		) DEFAULT CHARSET=utf8mb4;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_log` (
		  `id` int(11) NOT NULL AUTO_INCREMENT,
		  `date_time` timestamp NOT NULL default CURRENT_TIMESTAMP,
		  `log_type` tinyint(2) NOT NULL DEFAULT 0,
		  `title` varchar(255) NOT NULL DEFAULT '',
		  `detail` text NOT NULL,
		  PRIMARY KEY (`id`)
		) DEFAULT CHARSET=utf8mb4;");

	$this->ladb_execute("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_sync` (
		  `id` int(11) NOT NULL AUTO_INCREMENT,
		  `published` tinyint(1) NOT NULL DEFAULT 1,
		  `type` tinyint(2) NOT NULL DEFAULT 0,
		  `sync_name` varchar(60) NOT NULL,
          `notes` text NOT NULL,
		  `state` tinyint(2) NOT NULL DEFAULT 0,
		  `inc_bookings` tinyint(2) NOT NULL DEFAULT 0,
		  `del_bookings` tinyint(2) NOT NULL DEFAULT 0,
		  `unit_list` text NOT NULL,
		  `last_time` datetime DEFAULT NULL,
		  `name_option` tinyint(2) NOT NULL DEFAULT 0,
		  `name_filter` varchar(60) NOT NULL DEFAULT '',
		  `ignore_filter` varchar(60) NOT NULL DEFAULT '',
		  `multi_cons` tinyint(1) NOT NULL DEFAULT 1,
          `url` varchar(255) NOT NULL DEFAULT '',
		  `timeout` int(11) NOT NULL DEFAULT 20,
		  `leadsource_id` int(11) NOT NULL DEFAULT 0,
`secret_key` varchar(60) NOT NULL DEFAULT '',
		  `desc_option` tinyint(2) NOT NULL DEFAULT 0,
		  `desc_template_id` int(11) NOT NULL DEFAULT 0,
		  `date_option` tinyint(2) NOT NULL DEFAULT 0,
		  `checkin_time` varchar(5) NOT NULL DEFAULT '16:00',
		  `checkout_time` varchar(5) NOT NULL DEFAULT '10:00',
		  `carddav_user` varchar(60) NOT NULL DEFAULT '',
		  `carddav_password` varchar(255) NOT NULL DEFAULT '',
		  `days_before` int(11) NOT NULL DEFAULT 0,
		  `weeks_after` int(11) NOT NULL DEFAULT 2,
		  PRIMARY KEY (`id`)
		)  DEFAULT CHARSET=utf8mb4 AUTO_INCREMENT=1 ;");
}

//-------------------------------------------------------------------------------
// version 14.01 eliminated the need for the notifier plugin
//
function uninstall_notifier()
{
	@unlink(JPATH_SITE.'/plugins/system/rentalot_plus_notifier/rentalot_plus_notifier.php');
	@unlink(JPATH_SITE.'/plugins/system/rentalot_plus_notifier/rentalot_plus_notifier.xml');
	@rmdir (JPATH_SITE.'/plugins/system/rentalot_plus_notifier');
	@unlink(JPATH_ADMINISTRATOR.'/language/da-DK/da-DK.plg_system_rentalot_plus_notifier.ini');
	@unlink(JPATH_ADMINISTRATOR.'/language/de-DE/de-DE.plg_system_rentalot_plus_notifier.ini');
	@unlink(JPATH_ADMINISTRATOR.'/language/en-GB/en-GB.plg_system_rentalot_plus_notifier.ini');
	@unlink(JPATH_ADMINISTRATOR.'/language/fr-FR/fr-FR.plg_system_rentalot_plus_notifier.ini');

// remove from database

    $this->ladb_execute_ignore("Delete from `#__extensions` where `element` = 'rentalot_plus_notifier'");
    $update_site_id = $this->ladb_loadResult("SELECT `update_site_id` FROM `#__update_sites` WHERE `name` = 'Rentalot Plus Notifier Plugin'", false);
    if ($update_site_id)
        {
        $this->ladb_execute_ignore("Delete from `#__update_sites` where `update_site_id` = $update_site_id");
        $this->ladb_execute_ignore("Delete from `#__update_sites_extensions` where `update_site_id` = $update_site_id");
        }

// remove any old notifier log files - these haven't been used since version 12.02

	@unlink(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/notifier_log.php');
	@unlink(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/notifier_log_old.php');

// remove any old notifier lock files

	$tmp_path = $this->app->get('tmp_path');
	$handle = opendir($tmp_path);
	while ($filename = readdir($handle))
	if (strstr($filename, 'rentalot_plus_notifier') || strstr($filename, 'rentalot_plus_daily'))
		@unlink($tmp_path.'/'.$filename);
}

//-------------------------------------------------------------------------------
// Prior to version 21.03.02, attribute and extra icons were stored relative to <site>/media/com_rentalotplus
// - here we change them to be relative to the site root
//
function update_icons()
{
	$query = "SELECT `id`,`icon` from `#__rentalot_plus_attributes`";
	$rows = $this->ladb_loadObjectList($query);
	foreach ($rows as $row)
		if (substr($row->icon,0,6) == 'icons/')
			{
			$new_icon = 'media/com_rentalotplus/icons/'.basename($row->icon);
			$query = "UPDATE `#__rentalot_plus_attributes` SET `icon` = '$new_icon' WHERE `id` = ".$row->id;
			$this->ladb_execute($query);
			}
	$query = "SELECT `id`,`icon` from `#__rentalot_plus_extras`";
	$rows = $this->ladb_loadObjectList($query);
	foreach ($rows as $row)
		if (substr($row->icon,0,6) == 'icons/')
			{
			$new_icon = 'media/com_rentalotplus/icons/'.basename($row->icon);
			$query = "UPDATE `#__rentalot_plus_extras` SET `icon` = '$new_icon' WHERE `id` = ".$row->id;
			$this->ladb_execute($query);
			}
}

//-------------------------------------------------------------------------------
// Prior to version 13.03, min_nights and security_deposit were part of global config
// - here we move the config values to the unit records and delete the old config items
//
function updateUnits()
{
    $sb_min_periods = $this->getConfig('sb_min_periods');
    if ($sb_min_periods === false)
        return;                         // already migrated
    $security_deposit = $this->getConfig('security_deposit');
    if ($security_deposit === false)
        return;                         // already migrated

// update all the unit records with the old config values

	$query = "UPDATE `#__rentalot_plus_units` SET `min_nights` = '$sb_min_periods', `security_deposit` = '$security_deposit' ";
	$this->ladb_execute($query);

// delete the old config items

	$this->deleteConfig('sb_min_periods');
	$this->deleteConfig('security_deposit');
}

//-------------------------------------------------------------------------------
// Map the old enquiry optional field configs to the new User Defined Field configs
// e.g. [enq_line1_opt = 'disabled'] => [udf1_opt = 0]
//
function map_user_field_configs()
{
define("LARP_FIELD_DISABLED",       0);
define("LARP_FIELD_ENQ_OPTIONAL",   2);
define("LARP_FIELD_ENQ_MANDATORY",  3);

    $old_value = $this->getConfig('enq_list_opt');
    if ($old_value !== false)
        {
        switch ($old_value)
            {
            case 'disabled':  $new_value = LARP_FIELD_DISABLED;      break;
            case 'optional':  $new_value = LARP_FIELD_ENQ_OPTIONAL;  break;
            case 'mandatory': $new_value = LARP_FIELD_ENQ_MANDATORY; break;
            }
        $this->setConfig('udf_list_opt', $new_value, CONFIG_CATEGORY_GENERAL);
        $this->deleteConfig('enq_list_opt');
        }

    $value = $this->getConfig('enq_list_prompt');
    if ($value !== false)
        {
        $this->setConfig('udf_list_prompt', $value, CONFIG_CATEGORY_GENERAL);
        $this->deleteConfig('enq_list_prompt');
        }

    $value = $this->getConfig('enq_list_list');
    if ($value !== false)
        {
        $this->setConfig('udf_list_list', $value, CONFIG_CATEGORY_GENERAL);
        $this->deleteConfig('enq_list_list');
        }

// the 5 text fields and their options

    for ($i = 1; $i <= 5; $i++)
        {
        $old_config_name = 'enq_prompt'.$i;
        $value = $this->getConfig($old_config_name);
        if ($value === false)
            continue;
        $new_config_name = 'udf_prompt'.$i;
        $this->setConfig($new_config_name, $value, CONFIG_CATEGORY_GENERAL);
        $this->deleteConfig($old_config_name);

// field options

        $old_config_name = 'enq_line'.$i.'_opt';
        $old_value = $this->getConfig($old_config_name);
        if ($old_value === false)
            continue;
        $new_config_name = 'udf_opt'.$i;
        switch ($old_value)
            {
            case 'disabled':  $new_value = LARP_FIELD_DISABLED;      break;
            case 'optional':  $new_value = LARP_FIELD_ENQ_OPTIONAL;  break;
            case 'mandatory': $new_value = LARP_FIELD_ENQ_MANDATORY; break;
            }
        $this->setConfig($new_config_name, $new_value, CONFIG_CATEGORY_GENERAL);
        $this->deleteConfig($old_config_name);
        }
}

//-------------------------------------------------------------------------------
// Prior to version 12.00, avail_tooltips had values of 0=none, 1=show tooltips, 2=show tooltips and clickable
// From version 12.00 avail_tooltips is 0=no tooltips, 1=show tooltips and avail_clickable is 0=not clickable, 1=clickable
//
function map_avail_tooltips()
{
    $avail_tooltips = $this->getConfig('avail_tooltips');
    if ($avail_tooltips === false)
        return;                     // this is a new installation so just let verifyMinimumData() take care of it

    $avail_clickable = $this->getConfig('avail_clickable');
    if ($avail_clickable !== false)
        return;                     // this is an existing installation and avail_clickable has already been configured

    switch ($avail_tooltips)        // this is an existing installation and avail_clickable does not exist yet, so map it
        {
        case 0:
        case 1:
            $avail_clickable = 0;
            break;
        case 2:
            $avail_clickable = 1;
            $avail_tooltips = 1;
        }
    $this->setConfig('avail_tooltips', $avail_tooltips, CONFIG_CATEGORY_CLASSIC);
    $this->setConfig('avail_clickable', $avail_clickable, CONFIG_CATEGORY_CLASSIC);
}

//-------------------------------------------------------------------------------
// Version 15 removed the MooTools date pickers
// 15.03 removed the "None", HTML5 and jQuery lightblue options
//
function map_date_picker()
{
    $front_calendar = $this->getConfig('front_calendar');
    if ($front_calendar === false)
        return;                     // this is a new installation so just let verifyMinimumData() take care of it

	$new_date_picker = '100';
	switch ($front_calendar)
		{
		case '0':						// previously 'none', which is no longer supported
		case '001':						// previously the Joomla MooTools date picker
		case '005':						// previously the HTML date picker, no longer supported
		case '200':						// previously the MooTools grey date picker
			$new_date_picker = '100';	// map to jQuery grey
			break;
		case '201':						// previously the MooTools gold date picker
		case '204':						// previously the MooTools sunny date picker
			$new_date_picker = '101';	// map to jQuery sunny
			break;
		case '203':						// previously the MooTools blue date picker
		case '102':						// previously jQuery lightblue
			$new_date_picker = '103';	// map to jQuery blue
			break;
		case '202':						// previously the MooTools green date picker
			$new_date_picker = '105';	// map to jQuery green
		default:
			return;						// in all other cases do not change the date picker
		}

    $this->setConfig('front_calendar', $new_date_picker, CONFIG_CATEGORY_GENERAL);
}

//-------------------------------------------------------------------------------
// At version 16 we moved the iCal sync configs to the sync table
// - we map the old configs to new sync task instances
//
function map_ical_configs()
{
    $ical_import_url = $this->getConfig('ical_import_url');
    if ($ical_import_url === false)
        return;                     	// nothing to do here

    if (!empty($ical_import_url))		// if iCal import is configured
		{
		$published = $this->getConfig('ical_import_auto');
		$type = 1;					// LARP_SYNC_ICAL_IMPORT
		$sync_name = 'iCal import created from pre-version 16 config';
		$unit_list = $this->getConfig('ical_import_unit_id');
		$name_option = $this->getConfig('ical_import_name_option');
		$name_filter = $this->getConfig('ical_import_name_filter_text');
		$url = $this->getConfig('ical_import_url');
		$query = "INSERT INTO `#__rentalot_plus_sync`
			(`published`, `type`, `sync_name`, `unit_list`, `name_option`, `name_filter`, `notes`, `url`) VALUES
			($published, $type, ".
			$this->_db->Quote($sync_name).', '.
			$this->_db->Quote($unit_list).', '.
			$this->_db->Quote($name_option).', '.
			$this->_db->Quote($name_filter).', '.
			"'', ".
			$this->_db->Quote($url).')';
		$ret = $this->ladb_execute($query);
		$this->deleteConfig('ical_import_unit_id');
		$this->deleteConfig('ical_import_name_option');
		$this->deleteConfig('ical_import_auto');
		$this->deleteConfig('ical_import_url');
		$this->deleteConfig('ical_import_name_filter_text');
		$this->deleteConfig('ical_import_email');
		$this->deleteConfig('ical_last_import_time');
		$this->deleteConfig('past_periods');
		}

    $ical_file_name = $this->getConfig('ical_file_name');
    if (!empty($ical_file_name))		// if iCal export is configured
		{
		$published = $this->getConfig('ical_export_auto');
		$type = 0;					// LARP_SYNC_ICAL_EXPORT
		$sync_name = 'iCal export created from pre-version 16 config';
		$unit_list = $this->getConfig('ical_export_units');
		$name_option = $this->getConfig('ical_export_name');
		$state = $this->getConfig('ical_export_b_state');
		$query = "INSERT INTO `#__rentalot_plus_sync`
			(`published`, `type`, `sync_name`, `unit_list`, `name_option`, `notes`, `state`) VALUES
			($published, $type, ".
			$this->_db->Quote($sync_name).', '.
			$this->_db->Quote($unit_list).', '.
			$this->_db->Quote($name_option).', '.
			"'', ".
			$this->_db->Quote($state).')';
		$ret = $this->ladb_execute($query);
	    $ical_file_name = $this->getConfig('ical_file_name');
		@unlink(JPATH_ROOT.'/'.$ical_file_name);				// delete the old export file
		$this->deleteConfig('ical_last_export');
		$this->deleteConfig('ical_export_name');
		$this->deleteConfig('ical_export_auto');
		$this->deleteConfig('ical_export_b_state');
		$this->deleteConfig('ical_export_units');
		$this->deleteConfig('ical_file_name');
		}
}

//-------------------------------------------------------------------------------
// At version 18.02 we switched from using sb_address_fields and sb_address_validation to each field having its own config
//
function map_address_configs()
{
    $sb_address_fields = $this->getConfig('sb_address_fields');
	if ($sb_address_fields === false)
		return;								// already done or installed since 18.02
    $sb_address_validation = $this->getConfig('sb_address_validation');
	if ($sb_address_validation === false)
		return;
	$sb_address1_opt = 0;			// LARP_FIELD_DISABLED
	$sb_address2_opt = 0;			// LARP_FIELD_DISABLED
	$sb_city_opt = 0;				// LARP_FIELD_DISABLED
	$sb_county_opt = 0;				// LARP_FIELD_DISABLED
	$sb_postcode_opt = 0;			// LARP_FIELD_DISABLED
	$sb_country_opt = 0;			// LARP_FIELD_DISABLED
	if ($sb_address_fields > 0)
		{
		$sb_address1_opt = 4;		// LARP_FIELD_BOOK_OPTIONAL
		$sb_address2_opt = 4;		// LARP_FIELD_BOOK_OPTIONAL
		$sb_city_opt = 4;			// LARP_FIELD_BOOK_OPTIONAL
		$sb_county_opt = 4;			// LARP_FIELD_BOOK_OPTIONAL
		}
	if ($sb_address_fields > 1)
		$sb_postcode_opt = 4;		// LARP_FIELD_BOOK_OPTIONAL
	if ($sb_address_fields > 2)
		$sb_country_opt = 4;		// LARP_FIELD_BOOK_OPTIONAL
	switch ($sb_address_validation)
		{
		case 2:						// No validation
			break;
		case 0:						// Minimal validation
			$sb_address1_opt = 5;	// LARP_FIELD_BOOK_MANDATORY
			$sb_city_opt = 5;		// LARP_FIELD_BOOK_MANDATORY
			break;
		case 3:						// Enhanced validation
			$sb_address1_opt = 5;	// LARP_FIELD_BOOK_MANDATORY
			$sb_address2_opt = 5;	// LARP_FIELD_BOOK_MANDATORY
			$sb_city_opt = 5;		// LARP_FIELD_BOOK_MANDATORY
			$sb_county_opt = 5;		// LARP_FIELD_BOOK_MANDATORY
			break;
		case 1:						// Full validation
			$sb_address1_opt = 5;	// LARP_FIELD_BOOK_MANDATORY
			$sb_address2_opt = 5;	// LARP_FIELD_BOOK_MANDATORY
			$sb_city_opt = 5;		// LARP_FIELD_BOOK_MANDATORY
			$sb_county_opt = 5;		// LARP_FIELD_BOOK_MANDATORY
			$sb_postcode_opt = 5;	// LARP_FIELD_BOOK_MANDATORY
			$sb_country_opt = 5;	// LARP_FIELD_BOOK_MANDATORY
			break;
		}
	$this->setConfig('sb_address1_opt', $sb_address1_opt, CONFIG_CATEGORY_SELFBOOK);
	$this->setConfig('sb_address2_opt', $sb_address2_opt, CONFIG_CATEGORY_SELFBOOK);
	$this->setConfig('sb_city_opt',     $sb_city_opt,     CONFIG_CATEGORY_SELFBOOK);
	$this->setConfig('sb_county_opt',   $sb_county_opt,   CONFIG_CATEGORY_SELFBOOK);
	$this->setConfig('sb_postcode_opt', $sb_postcode_opt, CONFIG_CATEGORY_SELFBOOK);
	$this->setConfig('sb_country_opt',  $sb_country_opt,  CONFIG_CATEGORY_SELFBOOK);
	$this->deleteConfig('sb_address_fields');
	$this->deleteConfig('sb_address_validation');

// switch all remaining configs that use 'disabled', 'optional' and 'mandatory' to use the new constants

	$this->switch_old_field_option('enq_leadsource',      CONFIG_CATEGORY_ENQUIRY);
	$this->switch_old_field_option('enq_salutation_opt',  CONFIG_CATEGORY_ENQUIRY);
	$this->switch_old_field_option('enq_msg_opt',         CONFIG_CATEGORY_ENQUIRY);
	$this->switch_old_field_option('sb_home_phone_opt',   CONFIG_CATEGORY_SELFBOOK);
	$this->switch_old_field_option('sb_mobile_phone_opt', CONFIG_CATEGORY_SELFBOOK);
	$this->switch_old_field_option('sb_notes_opt',        CONFIG_CATEGORY_SELFBOOK);
	$this->switch_old_field_option('sb_leadsource',       CONFIG_CATEGORY_SELFBOOK);
	$this->switch_old_field_option('sb_salutation_opt',   CONFIG_CATEGORY_SELFBOOK);
}

function switch_old_field_option($name, $category)
{
	$old_value = $this->getConfig($name);
	switch ($old_value)
		{
		case 'disabled':
			$new_config = 0;			// LARP_FIELD_DISABLED
			break;
		case 'optional':
			if ($category == CONFIG_CATEGORY_ENQUIRY)
				$new_config = 2;		// LARP_FIELD_ENQ_OPTIONAL
			else
				$new_config = 4;		// LARP_FIELD_BOOK_OPTIONAL
			break;
		case 'mandatory':
			if ($category == CONFIG_CATEGORY_ENQUIRY)
				$new_config = 3;		// LARP_FIELD_ENQ_MANDATORY
			else
				$new_config = 5;		// LARP_FIELD_BOOK_MANDATORY
			break;
		default:
			$new_config = 0;			// shouldn't happen
		}
	$this->setConfig($name, $new_config, $category);
}

//-------------------------------------------------------------------------------
// From version 20.00, the old daily slider options 101 - 105 are mapped to 200 for the daily scrolling layout
//
function map_avail_options()
{
	$daily_columns = $this->getConfig('daily_columns');
	if (($daily_columns >= 101) && ($daily_columns <= 105))
    $this->setConfig('daily_columns', '200', CONFIG_CATEGORY_CLASSIC);
}

//-------------------------------------------------------------------------------
// Get a text from our language files in the default language of the site, or in English
//
function get_text($key)
{
	$site_language = ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
	foreach (array($site_language, 'en-GB') as $tag)
		{
		$file = JPATH_ADMINISTRATOR.'/components/com_rentalotplus/language/'.$tag.'/'.$tag.'.com_rentalotplus.ini';
		if (!file_exists($file))
			continue;
		$strings = LanguageHelper::parseIniFile($file);
		if (!empty($strings[$key]))
			return $strings[$key];
		}
	return $key;
}

//-------------------------------------------------------------------------------
// The full list of config items
// ALL SYSTEM DEFINED CONFIG ITEMS MUST CONTAIN AN UNDERSCORE
// USER DEFINED TEMPLATE NAMES CANNOT CONTAIN UNDERSCORES
//
function initConfigArray()
{
	$config = array(
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'date_selection_option', 'value' => '0'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'date_format', 'value' => '1'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'date_format_input',  'value' => '10'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'date_format_email',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'email_cc', 'value' => ''),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'email_copy_admin', 'value' => '0'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'email_to',  'value' => ''),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'time_zone',  'value' => ''),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'phone_country_code',  'value' => '49'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'cal_cache_after_save',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'update_channel',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'front_extras_name', 'value' => 'Options'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'front_unit_name', 'value' => 'Villa'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'front_calendar',  'value' => '100'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'date_picker_size',  'value' => '12'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'daily_stats',  'value' => '30'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'daily_startday',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'udf_prompt1', 'value' => 'Field 1'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'udf_prompt2', 'value' => 'Field 2'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'udf_prompt3', 'value' => 'Field 3'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'udf_prompt4', 'value' => 'Field 4'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'udf_prompt5', 'value' => 'Field 5'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'udf_opt1',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'udf_opt2',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'udf_opt3',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'udf_opt4',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'udf_opt5',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'udf_list_opt',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'udf_list_prompt', 'value' => 'List Prompt'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'udf_list_list', 'value' => ''),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'button_class',  'value' => 'rp_button'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'last_hourly_check',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'last_daily_check',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'last_enq_email_fail',  'value' => ''),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'admin_date_format_input',  'value' => '10'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'openexchangerates_app_id',  'value' => ''),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'active_css_file',  'value' => 'rentalotplus_base.css'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'site_access',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'export_format',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_GENERAL, 'name' => 'admin_email_language',  'value' => ''),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_area_height',  'value' => '3'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_area_prompt', 'value' => 'Message'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_salutation_opt',  'value' => '2'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_msg_opt',  'value' => '2'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_leadsource',  'value' => '2'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_phone_opt',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_address1_opt',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_postcode_opt',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_city_opt',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_country_opt',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_people',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_select_extras',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_captcha',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_captcha_prompt', 'value' => 'Please enter the characters shown'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_captcha_colour', 'value' => 'ad9c58'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_recaptcha_theme', 'value' => '0'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_recaptcha_site_key', 'value' => ''),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_recaptcha_secret_key', 'value' => ''),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_recaptcha_language', 'value' => ''),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_hcaptcha_theme', 'value' => '0'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_hcaptcha_site_key', 'value' => ''),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_hcaptcha_secret_key', 'value' => ''),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_hcaptcha_language', 'value' => ''),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_privacy_template',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_privacy_link',  'value' => ''),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_show_subtitle',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_show_copy',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_show_description',  'value' => 'n'),
		array('category' => CONFIG_CATEGORY_ENQUIRY, 'name' => 'enq_show_extras',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'booked_periods',  'value' => '2'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'booked_price_text', 'value' => 'Booked'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'from_column',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'state_avail', 'value' => 'Yes'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'state_booked', 'value' => 'No'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'state_prov', 'value' => 'No'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'to_column',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'week_numbers',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'day_offset',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'avail_tooltips',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'avail_clickable',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'avail_daily_prices',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'show_comments',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'avail_daylength',  'value' => '2'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'avail_maxcalendars',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'avail_show_subtitle',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'daily_columns',  'value' => '200'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'daily_show_key',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'daily_currency_symbol',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'daily_changeover',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'daily_show_subtitle',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'daily_show_description',  'value' => 'n'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'daily_show_extras',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'daily_book_button',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'daily_enquiry_button',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'usearch_max_results',  'value' => '100'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'usearch_type',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'usearch_title',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'usearch_enq_button',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'usearch_book_button',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'usearch_show_price',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'usearch_panel_title',  'value' => ''),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'usearch_order',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'block_book_button',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'block_enquiry_button',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'block_book_link',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'block_enquiry_link',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'block_show_description',  'value' => 'n'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'block_show_extras',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'block_layout',  'value' => 'full'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'check_show_description',  'value' => 'n'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'check_show_extras',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'check_book_button',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'check_enquiry_button',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'classic_show_description',  'value' => 'n'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'classic_show_extras',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'classic_book_button',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'classic_enquiry_button',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'classic_book_link',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'classic_enquiry_link',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'sb_show_subtitle',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'extra_icon_size',  'value' => '65'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'attrib_icon_size',  'value' => '32'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'extra_icon_border',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_CLASSIC, 'name' => 'attrib_icon_border',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_new_pending',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_new_type',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_inc_babies',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_people',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_terms_template',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_terms_link',  'value' => ''),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_days_in_advance',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_days_to_keep',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_home_phone_opt',  'value' => '4'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_mobile_phone_opt',  'value' => '4'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_notes_opt',  'value' => '4'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_leadsource',  'value' => '4'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_salutation_opt',  'value' => '4'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_address1_opt',  'value' => '4'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_address2_opt',  'value' => '4'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_city_opt',  'value' => '4'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_county_opt',  'value' => '4'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_postcode_opt',  'value' => '4'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_country_opt',  'value' => '4'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_force_start',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_force_end',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'account_group',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_show_price_detail',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_document_dir',  'value' => '%SITE_ROOT%/documents_'.bin2hex(random_bytes(8))),		// a name that cannot be guessed
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_allow_myb_cancelled',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'sb_button_layout',  'value' => '4'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'accommodation_tax_rate',  'value' => ''),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'accommodation_tax_description', 'value' => 'tax'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'extras_tax_rate',  'value' => ''),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'extras_tax_description', 'value' => 'tax'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'ttax_basis', 'value' => '0'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'early_discount_days_01',  'value' => ''),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'early_discount_amount_01',  'value' => ''),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'early_discount_type_01',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'ttax_name',  'value' => ''),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'ttax_description',  'value' => ''),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'ttax_ask_reduced',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SELFBOOK, 'name' => 'ttax_reduced_hint',  'value' => ''),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'notifier_enabled',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'remind_imported',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'remind_payments_admin',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'remind_payments_admin_days_before',  'value' => '7'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'remind_payments_client',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'remind_payments_client_days_before',  'value' => '7'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'remind_arrival_admin',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'remind_arrival_admin_days_before',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'remind_arrival_client',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'remind_arrival_client_days_before',  'value' => '7'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'remind_departure_admin',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'remind_departure_admin_days_before',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'remind_departure_client',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'remind_departure_client_days_before',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'dr_anonymise_bookings',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'dr_delete_bookings',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'dr_delete_booking_documents',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'dr_anonymise_enquiries',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'dr_delete_enquiries',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'dr_delete_prices',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_NOTIFIER, 'name' => 'dr_delete_logs',  'value' => '365'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'payment1_amount',  'value' => '10'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'payment1_time',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'payment1_time_type',  'value' => '2'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'payment1_type',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'payment2_amount',  'value' => '20'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'payment2_time',  'value' => '6'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'payment2_time_type',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'payment2_type',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'payment3_amount',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'payment3_time',  'value' => '10'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'payment3_time_type',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'payment3_type',  'value' => '3'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'payment4_amount',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'payment4_time',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'payment4_time_type',  'value' => '2'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'payment4_type',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SCHEDULE, 'name' => 'security_deposit_option',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE, 'name' => 'TEMPLATE_SB_SUBSEQUENT_PAYMENT_TEXT', 'value' => '<p>Thank you for your payment for your booking of %T_UNIT_NAME% from %T_START_DATE% to %T_END_DATE%.</p>{<p>You have now paid a total of %T_AMOUNT_PAID%.</p>}<p>Your booking details have been updated and we look forward to meeting you!</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE, 'name' => 'TEMPLATE_SB_THANKS_TEXT', 'value' => '<h3>Thank You</h3><p>Thank you very much for your booking. We are looking forward to seeing you at %T_UNIT_NAME% on %T_START_DATE%.</p><p>You can view your booking details and documents here:</p><p>%T_MYBOOKING_LINK%</p> '),
		array('category' => CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE, 'name' => 'TEMPLATE_SB_THANKS_TEXT_OFFLINE', 'value' => '<h3>Thank You</h3><p>Thank you very much for your booking. We are looking forward to seeing you at %T_UNIT_NAME% on %T_START_DATE%.</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE, 'name' => 'TEMPLATE_PAYMENT_COMPLETE', 'value' => '<h3>Payment Complete</h3><p>Hello %T_NAME%,</p><p>Your booking is fully paid.</p><p>See you at %T_UNIT_NAME% on %T_START_DATE%.</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE, 'name' => 'TEMPLATE_BOOKING_COMPLETE', 'value' => '<h3>Thank You</h3><p>Hello %T_NAME%,</p><p>We hope you enjoyed your stay at %T_UNIT_NAME% and look forward to seeing you again in the future.</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE, 'name' => 'TEMPLATE_BOOKING_INACTIVE', 'value' => '<h3>Booking Inactive</h3><p>Hello %T_NAME%,</p><p>Your booking at %T_UNIT_NAME% is currently on hold. Please contact us for further information.</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE, 'name' => 'TEMPLATE_ENQ_ACKNOWLEDGE_TEXT', 'value' => $this->get_text('COM_RENTALOTPLUS_ENQ_CONFIRM_DEFAULT')),
		array('category' => CONFIG_CATEGORY_TEMPLATE_TEXT_NO_MERGE, 'name' => 'TEMPLATE_SB_THANKS_DOUBLE_BOOKING_TEXT', 'value' => 'Unfortunately those dates have just been booked by another customer. Your booking has not been made.'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_TEXT_NO_MERGE, 'name' => 'TEMPLATE_SB_PAID_DOUBLE_BOOKING_TEXT', 'value' => 'There is a problem with your booking. Please contact us immediately.'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_TEXT_NO_MERGE, 'name' => 'TEMPLATE_SB_PAYMENT_FAILED_TEXT', 'value' => 'There was an error confirming your booking. Please contact us to confirm that we have your booking in our system.'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_TEXT_NO_MERGE, 'name' => 'TEMPLATE_SB_PREPAY_TEXT', 'value' => 'After you have paid you will receive an email from us confirming your booking. If you do not receive your confirmation email please check your spam folder. If you still do not find your confirmation email please contact us.'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN, 'name' => 'TEMPLATE_ENQUIRY_ADMIN', 'subject' => 'Enquiry for Unit %T_UNIT_NAME%', 'value' => '<p>From: %T_NAME% at %T_EMAIL%</p><p>For: %T_UNIT_NAME%, from %T_START_DATE% to %T_END_DATE%</p><p>{Source: %T_LEAD_SOURCE%</p><p>}%T_B_DETAILS%</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT, 'name' => 'TEMPLATE_ENQUIRY_USER', 'subject' => 'Thank you for your enquiry', 'value' => '<p>Thank you for your enquiry about %T_UNIT_NAME% from %T_START_DATE% to %T_END_DATE%.</p><p>We will respond as soon as possible.</p><p>Best Regards,</p><p>%T_SITE_NAME%</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN, 'name' => 'TEMPLATE_ARRIVAL_REMINDER_ADMIN', 'subject' => 'Guests arriving soon', 'value' => '<p>%T_NAME% (%T_EMAIL%) is due to arrive at %T_UNIT_NAME% on the %T_START_DATE% (staying until the %T_END_DATE%).</p><p>Booking details: %T_B_DETAILS%</p><p>Extras Details: %T_EXTRAS%</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT, 'name' => 'TEMPLATE_ARRIVAL_REMINDER_CLIENT', 'subject' => 'We are looking forward to seeing you at %T_UNIT_NAME%', 'value' => '<p>Dear %T_SALUTATION%,</p><p>See you on the %T_START_DATE%.</p><p>Best Regards,</p><p>%T_SITE_NAME%</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN, 'name' => 'TEMPLATE_DEPARTURE_REMINDER_ADMIN', 'subject' => 'Guests leaving soon', 'value' => '<p>%T_NAME% (%T_EMAIL%) is due to leave %T_UNIT_NAME% on the %T_END_DATE%.</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT, 'name' => 'TEMPLATE_DEPARTURE_REMINDER_CLIENT', 'subject' => 'Thank you for staying at %T_UNIT_NAME%', 'value' => '<p>Dear %T_SALUTATION%,</p><p>We hope you enjoyed your stay at %T_UNIT_NAME% and look forward to welcoming you again soon.</p><p>Best Regards,</p><p>%T_SITE_NAME%</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN, 'name' => 'TEMPLATE_PAYMENT_DUE_ADMIN', 'subject' => 'One or more payments are due', 'value' => '<p>Payment due from %T_NAME% for %T_UNIT_NAME%</p><p>Booked from: %T_START_DATE% to %T_END_DATE%</p><p>Amount due: %T_AMOUNT_DUE% on %T_DATE_DUE%.</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT, 'name' => 'TEMPLATE_PAYMENT_DUE_CLIENT', 'subject' => 'Payment due for %T_UNIT_NAME%', 'value' => '<p>Dear %T_SALUTATION%,</p><p>Regarding your booking of %T_UNIT_NAME% from the %T_START_DATE% to the %T_END_DATE%, we would like to remind you that a payment of %T_AMOUNT_DUE% is due on the %T_DATE_DUE%.</p><p>Best regards,</p><p>%T_SITE_NAME%</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN, 'name' => 'TEMPLATE_SUBSEQUENT_PAYMENT_ADMIN', 'subject' => 'Payment from %T_NAME%', 'value' => '<p>%T_NAME% (%T_EMAIL%) has made a further payment for %T_UNIT_NAME% for %T_START_DATE% to %T_END_DATE%</p><p>Booking details:   %T_B_DETAILS%</p><p>Extras Details:  %T_EXTRAS%</p><p>Amount paid to date: %T_AMOUNT_PAID%</p><p>Amount still outstanding: %T_AMOUNT_DUE%</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT, 'name' => 'TEMPLATE_SUBSEQUENT_PAYMENT_CLIENT', 'subject' => 'Thank you for the payment', 'value' => '<p>Dear %T_SALUTATION%,</p><p>Thank you for your payment for your booking of %T_UNIT_NAME% from %T_START_DATE% to %T_END_DATE%.</p><p>If you have any queries at all, please do not hesitate to contact us.</p><p>Best Regards,</p><p>%T_UNIT_NAME%</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN, 'name' => 'TEMPLATE_SUBSEQUENT_PAYMENT_ADMIN_PENDING', 'subject' => 'Pending payment from %T_NAME%', 'value' => '<p>%T_NAME% (%T_EMAIL%) has made a further (pending) payment for %T_UNIT_NAME% for %T_START_DATE% to %T_END_DATE%</p><p>Booking details:   %T_B_DETAILS%</p><p>Extras Details:  %T_EXTRAS%</p><p>Amount paid to date: %T_AMOUNT_PAID%</p><p>Amount still outstanding: %T_AMOUNT_DUE%</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT, 'name' => 'TEMPLATE_SUBSEQUENT_PAYMENT_CLIENT_PENDING', 'subject' => 'Thank you for the payment', 'value' => '<p>Dear %T_SALUTATION%,</p><p>Thank you for your (pending) payment for your booking of %T_UNIT_NAME% from %T_START_DATE% to %T_END_DATE%.</p><p>If you have any queries at all, please do not hesitate to contact us.</p><p>Best Regards,</p><p>%T_SITE_NAME%</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN, 'name' => 'TEMPLATE_BOOKING_ADMIN', 'subject' => 'Booking for %T_UNIT_NAME%', 'value' => '<p>%T_NAME% has booked %T_UNIT_NAME% for %T_START_DATE% to %T_END_DATE%</p><p>Booking details:  %T_B_DETAILS%</p><p>Extras Details:  %T_EXTRAS%</p><p>Amount due: %T_AMOUNT_DUE%</p><p>Email: %T_EMAIL%</p><p>{Lead source: %T_LEAD_SOURCE%}</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT, 'name' => 'TEMPLATE_BOOKING_CLIENT', 'subject' => 'Booking for %T_UNIT_NAME%', 'value' => '<p>Dear %T_SALUTATION%,</p><p>Thank you very much for your booking of %T_UNIT_NAME% from %T_START_DATE% to %T_END_DATE%.</p><p>To make payments online please go to %T_MYBOOKING_LINK%</p><p>If you have any queries at all, please do not hesitate to contact us.</p><p>Best Regards,</p><p>%T_SITE_NAME%</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT, 'name' => 'TEMPLATE_DOUBLE_BOOKING_CLIENT', 'subject' => 'Booking for %T_UNIT_NAME%', 'value' => '<p>Dear %T_SALUTATION%,</p><p>Unfortunately a problem has occurred with your booking of %T_UNIT_NAME% from %T_START_DATE% to %T_END_DATE%.</p><p>Can you please contact us as soon as possible.</p><p>Regards,</p><p>%T_SITE_NAME%</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN, 'name' => 'TEMPLATE_DOUBLE_BOOKING_ADMIN', 'subject' => 'Double Booking for %T_UNIT_NAME%', 'value' => '<p>%T_NAME% has booked %T_UNIT_NAME% from %T_START_DATE% to %T_END_DATE%.</p><p>A double booking has occurred and payment has been taken. You must manually cancel and refund one of the bookings.</p>'),
		array('category' => CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT, 'name' => 'TEMPLATE_BOOKING_CLIENT_BANK', 'subject' => 'Booking for %T_UNIT_NAME%', 'value' => '<p>Dear %T_SALUTATION%,</p><p>Thank you very much for your booking for %T_UNIT_NAME% from %T_START_DATE% to %T_END_DATE%.</p><p>To make payments online please go to %T_MYBOOKING_LINK%</p><p>If you have any queries at all, please do not hesitate to contact us.</p><p>Best Regards,</p><p>%T_SITE_NAME%</p>'),
		array('category' => CONFIG_CATEGORY_MY_BOOKING_TEMPLATE, 'name' => 'Booking Confirmation Letter', 'value' => '<img src="%T_SITE_URL%media/com_rentalotplus/images/tree_green.png" alt="" style="float:left;"><div style="float:right;"><h1>%T_SITE_NAME%</h1><p style="text-align:right;">BUSINESS NAME</p><p style="text-align:right;">BUSINESS ADDRESS</p><p style="text-align:right;">BUSINESS PHONE</p><p style="text-align:right;">%T_DATE_TODAY%</p></div><div style="clear:both"></div><br><br><br><p>%T_TITLE% %T_FORENAME% %T_SURNAME%</p><p>%T_ADDRESS%</p><br><br><p>Dear %T_FORENAME%,</p><p>Thank you very much for the booking{ and we acknowledge receipt of your payment of %T_AMOUNT_PAID%}. We confirm that we have your party booked in for arrival on %T_START_DATE% and leaving on %T_END_DATE%. {We confirm that you have booked the following extras:<p>%T_EXTRAS%</p>}<p>Please note the following payment dates</p>{<p style="margin-left:25px;">%T_PAYMENT_DATE_1% : %T_PAYMENT_AMOUNT_1%</p>}{<p style="margin-left:25px;">%T_PAYMENT_DATE_2% : %T_PAYMENT_AMOUNT_2%</p>}{<p style="margin-left:25px;">%T_PAYMENT_DATE_3% : %T_PAYMENT_AMOUNT_3%</p>}{<p style="margin-left:25px;">%T_PAYMENT_DATE_4% : %T_PAYMENT_AMOUNT_4%</p>}<p>We look forward to meeting you and will do everything we can to ensure that you have a wonderful holiday. </p><p>Please don\'\'t hesitate to contact us at any time with any questions at all.</p><p>Yours faithfully</p><br><br><p>%T_UNIT_NAME%</p>'),
		array('category' => CONFIG_CATEGORY_MY_BOOKING_TEMPLATE, 'name' => 'Your Invoice', 'value' => '<div style="font-family:Arial, sans-serif; font-size:16px;"><h1 style="text-align:center;">INVOICE</h1><hr><img src="%T_SITE_URL%media/com_rentalotplus/images/tree_green.png" alt="" style="float:right"><h2>YOUR BUSINESS NAME</h2><p><strong>Your address 1<br>Your address 2<br>Your address 3<br>Your address 4<br></strong></p><div style="float:right"><strong>DATE: </strong>%T_DATE_TODAY%<br><strong>INVOICE NUMBER: </strong>%T_B_REF%</div><strong>%T_SITE_URL%</strong><br><strong>youremail@yoursite.com</strong><hr><h2>TO:</h2>%T_NAME%<br>%T_ADDRESS%<br><br><table style="border-collapse:collapse; width:100%; margin:50px auto; border:1px solid gray;"><tr>	<th style="padding:10px;border:1px solid gray;vertical-align:top">ACCOMMODATION</th>	<th style="padding:10px;border:1px solid gray;vertical-align:top">PRICE</th>	<th style="padding:10px;border:1px solid gray;vertical-align:top">TAXES</th>	<th style="padding:10px;border:1px solid gray;vertical-align:top">TOTAL PAYABLE</th></tr><tr><td style="padding:10px;border:1px solid gray;vertical-align:top"><strong>%T_UNIT_NAME%</strong><p>Arriving %T_START_DATE%</p><p>Departing %T_END_DATE%</p>{<p>%T_EXTRAS%</p>}</td><td style="padding:10px;border:1px solid gray;vertical-align:top">Accommodation: %T_BASE_PRICE%{<br><span style="font-size:smaller">(Includes discount of %T_DISCOUNT%)</span>}{<p>Security Deposit: %T_DEPOSIT%</p>}{<p>Extras: %T_EXTRAS_PRICE%</p>}</td><td style="padding:10px;border:1px solid gray;vertical-align:top">The following taxes are <strong>included</strong> in the price:{<p>Accommodation tax: %T_BASE_TAX%</p>}{<p>Extras tax: %T_EXTRAS_TAX%</p>}{<p>Tourist tax: %T_TOURIST_TAX% (%T_TOURIST_TAX_DETAIL%)</p>}{<p>Total tax: %T_TOTAL_TAX%</p>}</td><td style="padding:10px;border:1px solid gray;vertical-align:top">%T_TOTAL_COST%</td></tr></table><h3>Payment Terms</h3>{<p style="margin-left:25px">%T_PAYMENT_DATE_1% : %T_PAYMENT_AMOUNT_1%</p>}{<p style="margin-left:25px">%T_PAYMENT_DATE_2% : %T_PAYMENT_AMOUNT_2%</p>}{<p style="margin-left:25px">%T_PAYMENT_DATE_3% : %T_PAYMENT_AMOUNT_3%</p>}{<p style="margin-left:25px">%T_PAYMENT_DATE_4% : %T_PAYMENT_AMOUNT_4%</p>}<br><br><br><hr><h2 style="text-align:center">THANK YOU</h2></div>'),
		array('category' => CONFIG_CATEGORY_MAP, 'name' => 'map_api',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_MAP, 'name' => 'map_api_key',  'value' => ''),
		array('category' => CONFIG_CATEGORY_MAP, 'name' => 'map_x_size',  'value' => '100%'),
		array('category' => CONFIG_CATEGORY_MAP, 'name' => 'map_y_size',  'value' => '400px'),
		array('category' => CONFIG_CATEGORY_MAP, 'name' => 'map_zoom',  'value' => '9'),
		array('category' => CONFIG_CATEGORY_MAP, 'name' => 'map_centre_lat',  'value' => ''),
		array('category' => CONFIG_CATEGORY_MAP, 'name' => 'map_centre_long',  'value' => ''),
		array('category' => CONFIG_CATEGORY_MAP, 'name' => 'map_link_enquire',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_MAP, 'name' => 'map_link_avail',  'value' => '1'),
		array('category' => CONFIG_CATEGORY_MAP, 'name' => 'map_show_price',  'value' => '0'),
		array('category' => CONFIG_CATEGORY_SYNC,'name' => 'last_sync_in',  'value' => '0')
		);

	return $config;
}

//-------------------------------------------------------------------------------
// Make sure we have the minimum data needed to run Rentalot Plus 3.x
// We must have a base currency, one unit and the config entries
//
function verifyMinimumData()
{
// rename some configs

	$this->renameConfig('daily_startday', 'daily_startday', CONFIG_CATEGORY_GENERAL);	                                         // 4.08
	$this->renameConfig('TEMPLATE_ENQ_ACKNOWLEDGE_TEXT', 'TEMPLATE_ENQ_ACKNOWLEDGE_TEXT', CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE);	 // 5.01
	$this->renameConfig('sb_show_subtitle', 'sb_show_subtitle', CONFIG_CATEGORY_CLASSIC);                                        // 7.00
	$this->renameConfig('TEMPLATE_PAYMENT_DUE', 'TEMPLATE_PAYMENT_DUE_CLIENT', CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN);	 // 16.00
	$this->renameConfig('remind_payments', 'remind_payments_admin', CONFIG_CATEGORY_NOTIFIER);                               // 16.00
	$this->renameConfig('rp_days_before', 'remind_payments_admin_days_before', CONFIG_CATEGORY_NOTIFIER);                    // 16.00
	$this->renameConfig('remind_start', 'remind_arrival_admin', CONFIG_CATEGORY_NOTIFIER);                                   // 16.00
	$this->renameConfig('rs_days_before', 'remind_arrival_admin_days_before', CONFIG_CATEGORY_NOTIFIER);                     // 16.00
	$this->renameConfig('remind_end', 'remind_departure_admin', CONFIG_CATEGORY_NOTIFIER);                                   // 16.00
	$this->renameConfig('re_days_before', 'remind_departure_admin_days_before', CONFIG_CATEGORY_NOTIFIER);                   // 16.00
	$this->renameConfig('TEMPLATE_ENQUIRY', 'TEMPLATE_ENQUIRY_ADMIN', CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN);             // 16.03
	$this->renameConfig('TEMPLATE_BOOKING_CANCELLED', 'TEMPLATE_BOOKING_INACTIVE', CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE);     // 18.06
	$this->renameConfig('accommodation_tax_rate', 'accommodation_tax_rate', CONFIG_CATEGORY_SELFBOOK);                       // 19.00
	$this->renameConfig('accommodation_tax_description', 'accommodation_tax_description', CONFIG_CATEGORY_SELFBOOK);         // 19.00
	$this->renameConfig('extras_tax_rate', 'extras_tax_rate', CONFIG_CATEGORY_SELFBOOK);                                     // 19.00
	$this->renameConfig('extras_tax_description', 'extras_tax_description', CONFIG_CATEGORY_SELFBOOK);                       // 19.00
	$this->renameConfig('early_discount_days_01', 'early_discount_days_01', CONFIG_CATEGORY_SELFBOOK);                       // 19.00
	$this->renameConfig('early_discount_amount_01', 'early_discount_amount_01', CONFIG_CATEGORY_SELFBOOK);                   // 19.00
	$this->renameConfig('early_discount_type_01', 'early_discount_type_01', CONFIG_CATEGORY_SELFBOOK);                       // 19.00
	$this->renameConfig('notifier_language', 'admin_email_language', CONFIG_CATEGORY_GENERAL);                               // 19.00

// Alter some more config categories

	$this->ladb_execute("UPDATE `#__rentalot_plus_config` SET `category` = ".CONFIG_CATEGORY_SELFBOOK." WHERE `category` = 10");  // 19.01
	$this->ladb_execute("UPDATE `#__rentalot_plus_config` SET `category` = ".CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN."
		WHERE `category` = ".CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT." and `name` LIKE '%_ADMIN%'");

// delete disused configs

	$old_configs = array('state_cancelled','enq_area_width','block_to_date','TEMPLATE_SB_AUTO_TOP_TEXT','TEMPLATE_SB_AUTO_BOTTOM_TEXT',
		'last_daily_check','last_daily_run_time','TEMPLATE_ENQ_AUTO_TOP_TEXT','TEMPLATE_ENQ_AUTO_BOTTOM_TEXT','TEMPLATE_SEARCH_AUTO_TOP_TEXT',
		'TEMPLATE_REMINDER_START','TEMPLATE_REMINDER_END','sb_return_itemid','classic_comments','avail_daily_comments',
		'usearch_items_per_page','map_api_link','heading','enq_reaptcha_heading','currency_code_link','note2');
	foreach($old_configs as $old_config)
		$this->deleteConfig($old_config);

// add the default base currency

	$count = $this->ladb_loadResult("SELECT COUNT(*) FROM `#__rentalot_plus_currencies` where `base_currency` = 1");
	if ($count == 0)
		{
		$query = "INSERT INTO `#__rentalot_plus_currencies`
			(`base_currency`, `published`, `code`, `currency_format`, `name`, `symbol`, `adjust_factor`) VALUES
			(1, 1, 'XXX', 1, 'Currency name', 'X', 1)";
		$ret = $this->ladb_execute($query);
		if ($ret === false)
			return false;
		}

// check we have at least one unit

	$count = $this->ladb_loadResult("SELECT COUNT(*) FROM `#__rentalot_plus_units`");
	if ($count == 0)
		{
		$query = "INSERT INTO `#__rentalot_plus_units` (`unit_name`, `published`, `description`, `short_description`, `translations`, `period_data`)
			VALUES ('Unit One',1, '', '', '', '')";
		$ret = $this->ladb_execute($query);
		if ($ret === false)
			return false;
		}

// check we have all the config items we should have

	$config_array = $this->initConfigArray();
	foreach ($config_array as $item)
		{
		$query = "SELECT COUNT(*) FROM `#__rentalot_plus_config`
					WHERE `name` = ".$this->_db->Quote($item['name'])." AND `category` = ".$this->_db->Quote($item['category']);
		$count = $this->ladb_loadResult($query);
		if (empty($count))
			{
            if (!isset($item['description']))
                $item['description'] = '';
            if (!isset($item['subject']))
                $item['subject'] = '';
			$query = "INSERT INTO `#__rentalot_plus_config` (`category`, `name`, `description`, `subject`,`value`,`translations`)
				VALUES (".
				$this->_db->Quote($item['category']).','.
				$this->_db->Quote($item['name']).','.
                $this->_db->Quote($item['description']).','.
				$this->_db->Quote($item['subject']).','.
                $this->_db->Quote($item['value']).','.
				"''".							// avoid "Field 'translations' doesn't have a default value" in Joomla 4
				')';
            $ret = $this->ladb_execute($query);
            if ($ret === false)
                return false;
		}
        }

// check that we have all the countries

	$country_array = $this->initCountryArray();
	foreach ($country_array as $item)
		{
		$query = "SELECT COUNT(*) FROM `#__rentalot_plus_countries` WHERE `country_code` = ".$this->_db->Quote($item['code']);
		$count = $this->ladb_loadResult($query);
		if ($count == 0)
			{
			$query = "INSERT INTO `#__rentalot_plus_countries` (`published`, `country_name`, `country_code`) VALUES (".$item['published'].",".
				$this->_db->Quote($item['name']).','.$this->_db->Quote($item['code']).")";
			$ret = $this->ladb_execute($query);
			if ($ret === false)
				return false;
			}
		}

	return true;
}

//-------------------------------------------------------------------------------
// Add the user email template that explains all the variables, in German or English
// - the config item 'variable_overview' remembers the ID of the template and the checksum of its text
// - if the user deleted the template, it does not come back
// - if the user changed the template, we leave it alone, otherwise a new version of Rentalot Plus updates it
//
function install_variable_overview()
{
	$directory = JPATH_ADMINISTRATOR.'/components/com_rentalotplus/assets/templates/';
	$german  = array('name' => 'Variablen-Übersicht', 'subject' => 'Variablen-Übersicht (nur intern)', 'value' => (string) @file_get_contents($directory.'variables.de.html'));
	$english = array('name' => 'Variable overview',   'subject' => 'Variable overview (internal)',     'value' => (string) @file_get_contents($directory.'variables.en.html'));
	if (($german['value'] === '') || ($english['value'] === ''))
		return;
	$site_language = ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
	if (substr($site_language, 0, 2) == 'de')
		{
		$template = $german;
		$translations = array('en-GB' => $english);
		}
	else
		{
		$template = $english;
		$translations = array('de-DE' => $german);
		}
	$checksum = md5($template['value']);
	$description = ($template === $german) ? 'Zeigt in einer Buchung alle Variablen mit Erklärung und Ergebnis' : 'Shows all variables of a booking with explanation and result';

	$marker = $this->getConfig('variable_overview');
	if ($marker)
		{
		list($id, $old_checksum) = array_pad(explode(':', $marker), 2, '');
		$id = (int) $id;
		if ($old_checksum === $checksum)
			return;
		$old_value = $this->ladb_loadResult("SELECT `value` FROM `#__rentalot_plus_config` WHERE `id` = $id AND `category` = ".CONFIG_CATEGORY_TEMPLATE_USER);
		if (!$old_value || (md5($old_value) !== $old_checksum))
			return;
		if ($this->ladb_execute("UPDATE `#__rentalot_plus_config` SET `value` = ".$this->_db->Quote($template['value']).",
			`translations` = ".$this->_db->Quote(serialize($translations))." WHERE `id` = $id") === false)
			return;
		}
	else
		{
		if ($this->ladb_execute("INSERT INTO `#__rentalot_plus_config` (`category`, `name`, `description`, `subject`, `value`, `translations`) VALUES (".
			CONFIG_CATEGORY_TEMPLATE_USER.', '.$this->_db->Quote($template['name']).', '.$this->_db->Quote($description).', '.
			$this->_db->Quote($template['subject']).', '.$this->_db->Quote($template['value']).', '.$this->_db->Quote(serialize($translations)).')') === false)
			return;
		$id = (int) $this->_db->insertid();
		}
	$this->setConfig('variable_overview', $id.':'.$checksum, CONFIG_CATEGORY_SYNC);
}

//-------------------------------------------------------------------------------
// Set a config item
//
function setConfig($name, $value, $category)
{
	$query = "SELECT `id` FROM `#__rentalot_plus_config` WHERE `name` = '$name'";
	$config_row = $this->ladb_loadObject($query);
	if ($config_row === false)
		return false;               // if an error occurs, it has already been reported

// Does the entry already exist?

    if (empty($config_row))
        $query = "Insert into `#__rentalot_plus_config` (`name`, `value`, `category`,`translations`)
                    Values (".$this->_db->Quote($name).", '".$value."', ".$this->_db->Quote($category).", '')
                    On Duplicate Key Update `value` = ".$this->_db->Quote($value);
    else
        $query = "Update `#__rentalot_plus_config` SET `value` = '".$value."', `category` = ".$this->_db->Quote($category)."
                    WHERE `id` = '".$config_row->id."'";

	$ret = $this->ladb_execute($query);
    return $ret;
}

//-------------------------------------------------------------------------------
// Get a config row
//
function getConfig($name)
{
	$query = "SELECT COUNT(*) FROM `#__rentalot_plus_config` WHERE `name` = '$name'";
	$count = $this->ladb_loadResult($query);
	if ($count == 0)
		return false;
	$query = "SELECT `value` FROM `#__rentalot_plus_config` WHERE `name` = '$name'";
	$value = $this->ladb_loadResult($query);
	return $value;  // could be false
}

//-------------------------------------------------------------------------------
// Rename a config row and set its category
//
function renameConfig($oldname, $newname, $category)
{
	$id = $this->ladb_loadResult("SELECT `id` FROM `#__rentalot_plus_config` WHERE `name` = '$oldname'");
	if (!$id)
		return false;
	$this->ladb_execute("UPDATE `#__rentalot_plus_config` SET `name` = '$newname', `category` = '$category' WHERE `id` = $id");
}

//-------------------------------------------------------------------------------
// Delete a config row
//
function deleteConfig($name)
{
	$this->ladb_execute("DELETE FROM `#__rentalot_plus_config` WHERE `name` = '$name'");
}

//-------------------------------------------------------------------------------
// Update all bookings where the currency code is blank and set to the base currency
//
function updateBookingCurrency()
{
	$query = "SELECT `code` FROM `#__rentalot_plus_currencies` WHERE `base_currency`='1'";
	$base_currency = $this->ladb_loadResult($query);
	$query = "UPDATE `#__rentalot_plus_bookings` set `currency` = '".$base_currency."' WHERE `currency`=''";
	$this->ladb_execute_ignore($query);
}

//-------------------------------------------------------------------------------
// Check whether a table exists in the database. Returns TRUE if exists, FALSE if it doesn't
//
function table_exists($table)
{
	$query = "SELECT 1 FROM `$table` LIMIT 1";
	try
		{
		$this->_db->setQuery($query);
		$this->_db->loadResult();
        return true;                // if no error, table exists
		}
	catch (RuntimeException $e)
		{
		$result = false;            // if error, table doesn't exist
		}
	return $result;
}

//-------------------------------------------------------------------------------
// Check whether a column exists in a table. Returns TRUE if exists, FALSE if it doesn't
//
function column_exists($table, $column)
{
	$fields = $this->_db->getTableColumns($table);

	if ($fields === null)
		return false;

	if (array_key_exists($column,$fields))
		return true;
	else
		return false;
}

//-------------------------------------------------------------------------------
// Add a column if it doesn't exist (the table must exist)
//
function add_column($table, $column, $details)
{
    if (!$this->table_exists($table))
        return;
	if ($this->column_exists($table, $column))
		return;
	$query = 'ALTER TABLE `'.$table.'` ADD `'.$column.'` '.$details;;
	return $this->ladb_execute($query);
}

//-------------------------------------------------------------------------------
// Execute a SQL query and return true if it worked, false if it failed
//
function ladb_execute($query)
{
	try
		{
		$this->_db->setQuery($query);
		$this->_db->execute();
		}
	catch (RuntimeException $e)
		{
        $message = $e->getMessage();
        $this->app->enqueueMessage($message.'<br>'.$query, 'error');
		return false;
		}
	return true;
}

//-------------------------------------------------------------------------------
// Execute a SQL query ignoring any errors
//
function ladb_execute_ignore($query)
{
	try
		{
		$this->_db->setQuery($query);
		$this->_db->execute();
		}
	catch (RuntimeException $e)
		{
		return;
		}
	return;
}

//-------------------------------------------------------------------------------
// Get a single value from the database as an object and return it, or false if it failed
//
function ladb_loadResult($query, $ignore_errors=false)
{
	try
		{
		$this->_db->setQuery($query);
		$result = $this->_db->loadResult();
		}
	catch (RuntimeException $e)
		{
        if ($ignore_errors)
            return false;
        $message = $e->getMessage();
        $this->app->enqueueMessage($message.'<br>'.$query, 'error');
		return false;
		}
	return $result;
}

//-------------------------------------------------------------------------------
// Get a row from the database as an object and return it, or false if it failed
//
function ladb_loadObject($query)
{
	try
		{
		$this->_db->setQuery($query);
		$result = $this->_db->loadObject();
		}
	catch (RuntimeException $e)
		{
        $message = $e->getMessage();
        $this->app->enqueueMessage($message.'<br>'.$query, 'error');
		return false;
		}
	return $result;
}

//-------------------------------------------------------------------------------
// Get an array of rows from the database and return it, or false if it failed
//
function ladb_loadObjectList($query)
{
	try
		{
		$this->_db->setQuery($query);
		$result = $this->_db->loadObjectList();
		}
	catch (RuntimeException $e)
		{
        $message = $e->getMessage();
        $this->app->enqueueMessage($message.'<br>'.$query, 'error');
		return false;
		}
	return $result;
}

//-------------------------------------------------------------------------------
// Initialise the Countries
//
function initCountryArray()
{
$countries = array(
    array('code' => "GB", 'name' => "United Kingdom", 'published' => 1),
    array('code' => "AF", 'name' => "Afghanistan", 'published' => 0),
    array('code' => "AX", 'name' => "Aland Islands", 'published' => 0),
    array('code' => "AL", 'name' => "Albania", 'published' => 0),
    array('code' => "DZ", 'name' => "Algeria", 'published' => 0),
    array('code' => "AS", 'name' => "American Samoa", 'published' => 0),
    array('code' => "AD", 'name' => "Andorra", 'published' => 0),
    array('code' => "AO", 'name' => "Angola", 'published' => 0),
    array('code' => "AI", 'name' => "Anguilla", 'published' => 0),
    array('code' => "AQ", 'name' => "Antarctica", 'published' => 0),
    array('code' => "AG", 'name' => "Antigua and Barbuda", 'published' => 0),
    array('code' => "AR", 'name' => "Argentina", 'published' => 0),
    array('code' => "AM", 'name' => "Armenia", 'published' => 0),
    array('code' => "AW", 'name' => "Aruba", 'published' => 0),
    array('code' => "AU", 'name' => "Australia", 'published' => 1),
    array('code' => "AT", 'name' => "Austria", 'published' => 1),
    array('code' => "AZ", 'name' => "Azerbaijan", 'published' => 0),
    array('code' => "BS", 'name' => "Bahamas", 'published' => 0),
    array('code' => "BH", 'name' => "Bahrain", 'published' => 0),
    array('code' => "BD", 'name' => "Bangladesh", 'published' => 0),
    array('code' => "BB", 'name' => "Barbados", 'published' => 0),
    array('code' => "BY", 'name' => "Belarus", 'published' => 0),
    array('code' => "BE", 'name' => "Belgium", 'published' => 1),
    array('code' => "BZ", 'name' => "Belize", 'published' => 0),
    array('code' => "BJ", 'name' => "Benin", 'published' => 0),
    array('code' => "BM", 'name' => "Bermuda", 'published' => 0),
    array('code' => "BT", 'name' => "Bhutan", 'published' => 0),
    array('code' => "BO", 'name' => "Bolivia", 'published' => 0),
    array('code' => "BA", 'name' => "Bosnia and Herzegovina", 'published' => 0),
    array('code' => "BW", 'name' => "Botswana", 'published' => 0),
    array('code' => "BV", 'name' => "Bouvet Island", 'published' => 0),
    array('code' => "BR", 'name' => "Brazil", 'published' => 0),
    array('code' => "IO", 'name' => "British Indian Ocean Territory", 'published' => 0),
    array('code' => "BN", 'name' => "Brunei Darussalam", 'published' => 0),
    array('code' => "BG", 'name' => "Bulgaria", 'published' => 1),
    array('code' => "BF", 'name' => "Burkina Faso", 'published' => 0),
    array('code' => "BI", 'name' => "Burundi", 'published' => 0),
    array('code' => "KH", 'name' => "Cambodia", 'published' => 0),
    array('code' => "CM", 'name' => "Cameroon", 'published' => 0),
    array('code' => "CA", 'name' => "Canada", 'published' => 1),
    array('code' => "CV", 'name' => "Cape Verde", 'published' => 0),
    array('code' => "KY", 'name' => "Cayman Islands", 'published' => 0),
    array('code' => "CF", 'name' => "Central African Republic", 'published' => 0),
    array('code' => "TD", 'name' => "Chad", 'published' => 0),
    array('code' => "CL", 'name' => "Chile", 'published' => 0),
    array('code' => "CN", 'name' => "China", 'published' => 0),
    array('code' => "CX", 'name' => "Christmas Island", 'published' => 0),
    array('code' => "CC", 'name' => "Cocos (Keeling) Islands", 'published' => 0),
    array('code' => "CO", 'name' => "Colombia", 'published' => 0),
    array('code' => "KM", 'name' => "Comoros", 'published' => 0),
    array('code' => "CG", 'name' => "Congo", 'published' => 0),
    array('code' => "CD", 'name' => "Congo, The Democratic Republic of the", 'published' => 0),
    array('code' => "CK", 'name' => "Cook Islands", 'published' => 0),
    array('code' => "CR", 'name' => "Costa Rica", 'published' => 0),
    array('code' => "CI", 'name' => "Cote d'Ivoire", 'published' => 0),
    array('code' => "HR", 'name' => "Croatia", 'published' => 1),
    array('code' => "CU", 'name' => "Cuba", 'published' => 0),
    array('code' => "CY", 'name' => "Cyprus", 'published' => 1),
    array('code' => "CZ", 'name' => "Czech Republic", 'published' => 1),
    array('code' => "DK", 'name' => "Denmark", 'published' => 1),
    array('code' => "DJ", 'name' => "Djibouti", 'published' => 0),
    array('code' => "DM", 'name' => "Dominica", 'published' => 0),
    array('code' => "DO", 'name' => "Dominican Republic", 'published' => 0),
    array('code' => "EC", 'name' => "Ecuador", 'published' => 0),
    array('code' => "EG", 'name' => "Egypt", 'published' => 0),
    array('code' => "SV", 'name' => "El Salvador", 'published' => 0),
    array('code' => "GQ", 'name' => "Equatorial Guinea", 'published' => 0),
    array('code' => "ER", 'name' => "Eritrea", 'published' => 0),
    array('code' => "EE", 'name' => "Estonia", 'published' => 1),
    array('code' => "ET", 'name' => "Ethiopia", 'published' => 0),
    array('code' => "FK", 'name' => "Falkland Islands (Malvinas)", 'published' => 0),
    array('code' => "FO", 'name' => "Faroe Islands", 'published' => 0),
    array('code' => "FJ", 'name' => "Fiji", 'published' => 0),
    array('code' => "FI", 'name' => "Finland", 'published' => 1),
    array('code' => "FR", 'name' => "France", 'published' => 1),
    array('code' => "GF", 'name' => "French Guiana", 'published' => 0),
    array('code' => "PF", 'name' => "French Polynesia", 'published' => 0),
    array('code' => "TF", 'name' => "French Southern Territories", 'published' => 0),
    array('code' => "GA", 'name' => "Gabon", 'published' => 0),
    array('code' => "GM", 'name' => "Gambia", 'published' => 0),
    array('code' => "GE", 'name' => "Georgia", 'published' => 0),
    array('code' => "DE", 'name' => "Germany", 'published' => 1),
    array('code' => "GH", 'name' => "Ghana", 'published' => 0),
    array('code' => "GI", 'name' => "Gibraltar", 'published' => 1),
    array('code' => "GR", 'name' => "Greece", 'published' => 1),
    array('code' => "GL", 'name' => "Greenland", 'published' => 0),
    array('code' => "GD", 'name' => "Grenada", 'published' => 0),
    array('code' => "GP", 'name' => "Guadeloupe", 'published' => 0),
    array('code' => "GU", 'name' => "Guam", 'published' => 0),
    array('code' => "GT", 'name' => "Guatemala", 'published' => 0),
    array('code' => "GG", 'name' => "Guernsey", 'published' => 0),
    array('code' => "GN", 'name' => "Guinea", 'published' => 0),
    array('code' => "GW", 'name' => "Guinea-Bissau", 'published' => 0),
    array('code' => "GY", 'name' => "Guyana", 'published' => 0),
    array('code' => "HT", 'name' => "Haiti", 'published' => 0),
    array('code' => "HM", 'name' => "Heard Island and McDonald Islands", 'published' => 0),
    array('code' => "VA", 'name' => "Holy See (Vatican City State)", 'published' => 0),
    array('code' => "HN", 'name' => "Honduras", 'published' => 0),
    array('code' => "HK", 'name' => "Hong Kong", 'published' => 0),
    array('code' => "HU", 'name' => "Hungary", 'published' => 1),
    array('code' => "IS", 'name' => "Iceland", 'published' => 1),
    array('code' => "IN", 'name' => "India", 'published' => 0),
    array('code' => "ID", 'name' => "Indonesia", 'published' => 0),
    array('code' => "IR", 'name' => "Iran, Islamic Republic of", 'published' => 0),
    array('code' => "IQ", 'name' => "Iraq", 'published' => 0),
    array('code' => "IE", 'name' => "Ireland", 'published' => 1),
    array('code' => "IM", 'name' => "Isle of Man", 'published' => 1),
    array('code' => "IL", 'name' => "Israel", 'published' => 0),
    array('code' => "IT", 'name' => "Italy", 'published' => 1),
    array('code' => "JM", 'name' => "Jamaica", 'published' => 0),
    array('code' => "JP", 'name' => "Japan", 'published' => 0),
    array('code' => "JE", 'name' => "Jersey", 'published' => 1),
    array('code' => "JO", 'name' => "Jordan", 'published' => 0),
    array('code' => "KZ", 'name' => "Kazakhstan", 'published' => 0),
    array('code' => "KE", 'name' => "Kenya", 'published' => 0),
    array('code' => "KI", 'name' => "Kiribati", 'published' => 0),
    array('code' => "KP", 'name' => "Korea, Democratic People's Republic of", 'published' => 0),
    array('code' => "KR", 'name' => "Korea, Republic of", 'published' => 0),
    array('code' => "KW", 'name' => "Kuwait", 'published' => 0),
    array('code' => "KG", 'name' => "Kyrgyzstan", 'published' => 0),
    array('code' => "LA", 'name' => "Lao People's Democratic Republic", 'published' => 0),
    array('code' => "LV", 'name' => "Latvia", 'published' => 1),
    array('code' => "LB", 'name' => "Lebanon", 'published' => 0),
    array('code' => "LS", 'name' => "Lesotho", 'published' => 0),
    array('code' => "LR", 'name' => "Liberia", 'published' => 0),
    array('code' => "LY", 'name' => "Libyan Arab Jamahiriya", 'published' => 0),
    array('code' => "LI", 'name' => "Liechtenstein", 'published' => 0),
    array('code' => "LT", 'name' => "Lithuania", 'published' => 1),
    array('code' => "LU", 'name' => "Luxembourg", 'published' => 1),
    array('code' => "MO", 'name' => "Macao", 'published' => 0),
    array('code' => "MK", 'name' => "Macedonia, The Former Yugoslav Republic of", 'published' => 0),
    array('code' => "MG", 'name' => "Madagascar", 'published' => 0),
    array('code' => "MW", 'name' => "Malawi", 'published' => 0),
    array('code' => "MY", 'name' => "Malaysia", 'published' => 0),
    array('code' => "MV", 'name' => "Maldives", 'published' => 0),
    array('code' => "ML", 'name' => "Mali", 'published' => 0),
    array('code' => "MT", 'name' => "Malta", 'published' => 1),
    array('code' => "MH", 'name' => "Marshall Islands", 'published' => 0),
    array('code' => "MQ", 'name' => "Martinique", 'published' => 0),
    array('code' => "MR", 'name' => "Mauritania", 'published' => 0),
    array('code' => "MU", 'name' => "Mauritius", 'published' => 0),
    array('code' => "YT", 'name' => "Mayotte", 'published' => 0),
    array('code' => "MX", 'name' => "Mexico", 'published' => 0),
    array('code' => "FM", 'name' => "Micronesia, Federated States of", 'published' => 0),
    array('code' => "MD", 'name' => "Moldova", 'published' => 0),
    array('code' => "MC", 'name' => "Monaco", 'published' => 0),
    array('code' => "MN", 'name' => "Mongolia", 'published' => 0),
    array('code' => "ME", 'name' => "Montenegro", 'published' => 0),
    array('code' => "MS", 'name' => "Montserrat", 'published' => 0),
    array('code' => "MA", 'name' => "Morocco", 'published' => 0),
    array('code' => "MZ", 'name' => "Mozambique", 'published' => 0),
    array('code' => "MM", 'name' => "Myanmar", 'published' => 0),
    array('code' => "NA", 'name' => "Namibia", 'published' => 0),
    array('code' => "NR", 'name' => "Nauru", 'published' => 0),
    array('code' => "NP", 'name' => "Nepal", 'published' => 0),
    array('code' => "NL", 'name' => "Netherlands", 'published' => 1),
    array('code' => "AN", 'name' => "Netherlands Antilles", 'published' => 0),
    array('code' => "NC", 'name' => "New Caledonia", 'published' => 0),
    array('code' => "NZ", 'name' => "New Zealand", 'published' => 0),
    array('code' => "NI", 'name' => "Nicaragua", 'published' => 0),
    array('code' => "NE", 'name' => "Niger", 'published' => 0),
    array('code' => "NG", 'name' => "Nigeria", 'published' => 0),
    array('code' => "NU", 'name' => "Niue", 'published' => 0),
    array('code' => "NF", 'name' => "Norfolk Island", 'published' => 0),
    array('code' => "MP", 'name' => "Northern Mariana Islands", 'published' => 0),
    array('code' => "NO", 'name' => "Norway", 'published' => 1),
    array('code' => "OM", 'name' => "Oman", 'published' => 0),
    array('code' => "PK", 'name' => "Pakistan", 'published' => 0),
    array('code' => "PW", 'name' => "Palau", 'published' => 0),
    array('code' => "PS", 'name' => "Palestinian Territory, Occupied", 'published' => 0),
    array('code' => "PA", 'name' => "Panama", 'published' => 0),
    array('code' => "PG", 'name' => "Papua New Guinea", 'published' => 0),
    array('code' => "PY", 'name' => "Paraguay", 'published' => 0),
    array('code' => "PE", 'name' => "Peru", 'published' => 0),
    array('code' => "PH", 'name' => "Philippines", 'published' => 0),
    array('code' => "PN", 'name' => "Pitcairn", 'published' => 0),
    array('code' => "PL", 'name' => "Poland", 'published' => 1),
    array('code' => "PT", 'name' => "Portugal", 'published' => 1),
    array('code' => "PR", 'name' => "Puerto Rico", 'published' => 0),
    array('code' => "QA", 'name' => "Qatar", 'published' => 0),
    array('code' => "RE", 'name' => "Reunion", 'published' => 0),
    array('code' => "RO", 'name' => "Romania", 'published' => 1),
    array('code' => "RU", 'name' => "Russian Federation", 'published' => 0),
    array('code' => "RW", 'name' => "Rwanda", 'published' => 0),
    array('code' => "BL", 'name' => "Saint Barthelemy", 'published' => 0),
    array('code' => "SH", 'name' => "Saint Helena", 'published' => 0),
    array('code' => "KN", 'name' => "Saint Kitts and Nevis", 'published' => 0),
    array('code' => "LC", 'name' => "Saint Lucia", 'published' => 0),
    array('code' => "MF", 'name' => "Saint Martin", 'published' => 0),
    array('code' => "PM", 'name' => "Saint Pierre and Miquelon", 'published' => 0),
    array('code' => "VC", 'name' => "Saint Vincent and the Grenadines", 'published' => 0),
    array('code' => "WS", 'name' => "Samoa", 'published' => 0),
    array('code' => "SM", 'name' => "San Marino", 'published' => 0),
    array('code' => "ST", 'name' => "Sao Tome and Principe", 'published' => 0),
    array('code' => "SA", 'name' => "Saudi Arabia", 'published' => 0),
    array('code' => "SN", 'name' => "Senegal", 'published' => 0),
    array('code' => "RS", 'name' => "Serbia", 'published' => 0),
    array('code' => "SC", 'name' => "Seychelles", 'published' => 0),
    array('code' => "SL", 'name' => "Sierra Leone", 'published' => 0),
    array('code' => "SG", 'name' => "Singapore", 'published' => 1),
    array('code' => "SK", 'name' => "Slovakia", 'published' => 1),
    array('code' => "SI", 'name' => "Slovenia", 'published' => 1),
    array('code' => "SB", 'name' => "Solomon Islands", 'published' => 0),
    array('code' => "SO", 'name' => "Somalia", 'published' => 0),
    array('code' => "ZA", 'name' => "South Africa", 'published' => 0),
    array('code' => "GS", 'name' => "South Georgia and the South Sandwich Islands", 'published' => 0),
    array('code' => "ES", 'name' => "Spain", 'published' => 1),
    array('code' => "LK", 'name' => "Sri Lanka", 'published' => 0),
    array('code' => "SD", 'name' => "Sudan", 'published' => 0),
    array('code' => "SR", 'name' => "Suriname", 'published' => 0),
    array('code' => "SJ", 'name' => "Svalbard and Jan Mayen", 'published' => 0),
    array('code' => "SZ", 'name' => "Swaziland", 'published' => 0),
    array('code' => "SE", 'name' => "Sweden", 'published' => 1),
    array('code' => "CH", 'name' => "Switzerland", 'published' => 1),
    array('code' => "SY", 'name' => "Syrian Arab Republic", 'published' => 0),
    array('code' => "TW", 'name' => "Taiwan, Province of China", 'published' => 0),
    array('code' => "TJ", 'name' => "Tajikistan", 'published' => 0),
    array('code' => "TZ", 'name' => "Tanzania, United Republic of", 'published' => 0),
    array('code' => "TH", 'name' => "Thailand", 'published' => 0),
    array('code' => "TL", 'name' => "Timor-Leste", 'published' => 0),
    array('code' => "TG", 'name' => "Togo", 'published' => 0),
    array('code' => "TK", 'name' => "Tokelau", 'published' => 0),
    array('code' => "TO", 'name' => "Tonga", 'published' => 0),
    array('code' => "TT", 'name' => "Trinidad and Tobago", 'published' => 0),
    array('code' => "TN", 'name' => "Tunisia", 'published' => 0),
    array('code' => "TR", 'name' => "Turkey", 'published' => 1),
    array('code' => "TM", 'name' => "Turkmenistan", 'published' => 0),
    array('code' => "TC", 'name' => "Turks and Caicos Islands", 'published' => 0),
    array('code' => "TV", 'name' => "Tuvalu", 'published' => 0),
    array('code' => "UG", 'name' => "Uganda", 'published' => 0),
    array('code' => "UA", 'name' => "Ukraine", 'published' => 0),
    array('code' => "AE", 'name' => "United Arab Emirates", 'published' => 0),
    array('code' => "GB", 'name' => "United Kingdom", 'published' => 1),
    array('code' => "US", 'name' => "United States", 'published' => 1),
    array('code' => "UM", 'name' => "United States Minor Outlying Islands", 'published' => 1),
    array('code' => "UY", 'name' => "Uruguay", 'published' => 0),
    array('code' => "UZ", 'name' => "Uzbekistan", 'published' => 0),
    array('code' => "VU", 'name' => "Vanuatu", 'published' => 0),
    array('code' => "VE", 'name' => "Venezuela", 'published' => 0),
    array('code' => "VN", 'name' => "Vietnam", 'published' => 0),
    array('code' => "VG", 'name' => "Virgin Islands, British", 'published' => 0),
    array('code' => "VI", 'name' => "Virgin Islands, U.S.", 'published' => 0),
    array('code' => "WF", 'name' => "Wallis and Futuna", 'published' => 0),
    array('code' => "EH", 'name' => "Western Sahara", 'published' => 0),
    array('code' => "YE", 'name' => "Yemen", 'published' => 0),
    array('code' => "ZM", 'name' => "Zambia", 'published' => 0),
    array('code' => "ZW", 'name' => "Zimbabwe", 'published' => 0)
    );

    return $countries;
}

static function recurse_copy($src, $dst)
{
	if (!file_exists($src))
		{
		$app = Factory::getApplication();
	    $app->enqueueMessage("Directory $src not found",'error');
		return;
		}
    $dir = opendir($src);
    @mkdir($dst);
    while (($file = readdir($dir)) !== false)
        if (($file != '.') && ($file != '..'))
            if (is_dir($src.'/'.$file) )
                self::recurse_copy($src.'/'.$file, $dst.'/'.$file);
            else
                copy($src.'/'.$file, $dst.'/'.$file);
    closedir($dir);
}

//-------------------------------------------------------------------------------
// Delete one or more back end views
//
static function deleteAdminViews($views)
{
    foreach ($views as $view)
		self::recurse_delete(JPATH_SITE."/administrator/components/com_rentalotplus/views/$view");
}

//-------------------------------------------------------------------------------
// Delete one or more front end views
//
static function deleteSiteViews($views)
{
    foreach ($views as $view)
		self::recurse_delete(JPATH_SITE."/components/com_rentalotplus/views/$view");
}

//-------------------------------------------------------------------------------
// Recursively delete a folder and all its contents
//
static function recurse_delete($dir)
{
	if (!file_exists($dir))
		return;
    $files = array_diff(scandir($dir), array('.','..'));
    foreach ($files as $file)
        if (is_dir($dir.'/'.$file))
            self::recurse_delete($dir.'/'.$file);
        else
            unlink($dir.'/'.$file);
    rmdir($dir);
}

}