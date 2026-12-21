<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 15 December 2026
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Factory;

//-------------------------------------------------------------------------------
// Optional calendar acceleration ("Kalender-Beschleunigung")
//
// The query behind the availability calendar is slow. If the option cal_cache is on, the stored procedure
// rentalot_plus_sp_refresh_cal() copies its result into the table #__rentalot_plus_cal and the calendar reads that table.
// Not every hosting provider allows stored procedures (or MySQL events), so the option is off by default and the calendar
// then runs the query directly. Everything here catches its own errors: nothing may stop the installer or a page.
//
// The cache is rebuilt
// - after back end changes of bookings and prices, if the option cal_cache_after_save is on (LARP_Util::refresh_calendar_cache_after;
//   under PHP-FPM after the page is sent),
// - every 60 minutes by the MySQL event rentalot_plus_evt_refresh_cal, if the provider allows events,
// - when the calendar is shown and the last rebuild is older than 60 minutes (so it also works without the event).
//
// This file must not use other Rentalot Plus classes: the installer loads it from the installation package.
//
class LARP_cal_cache
{
const PROCEDURE  = 'rentalot_plus_sp_refresh_cal';
const EVENT      = 'rentalot_plus_evt_refresh_cal';
const LOCK       = 'rentalot_plus_refresh_cal';
const CONFIG     = 'cal_cache';                  // '1' = on
const LAST_RUN   = 'cal_cache_last_run';         // UTC time of the last rebuild (Y-m-d H:i:s), written by the procedure
const MAX_AGE    = 3600;                         // seconds
const CATEGORY   = 1;                            // CONFIG_CATEGORY_GENERAL

//-------------------------------------------------------------------------------
// Is the option switched on?
//
static function enabled()
{
	return self::get_config(self::CONFIG) === '1';
}

//-------------------------------------------------------------------------------
// The rows of the availability calendar of one unit
// - the same columns as before: date_from, date_to, week_number, formatted_date_from, formatted_date_to, unit_id, price, comment, state
// - reads the cache table if the option is on, otherwise (or if the cache cannot be used) runs the query directly
// - returns false on a database error, the error text is in $error
//
static function get_rows($unit_id, $date_from, $date_to, $date_format_string, $week_number_option, $currency_rate, $day_offset, &$error, &$query = null)
{
	$error = '';
	$use_cache = self::enabled() && ($date_from >= gmdate('Y-m-d'));		// the cache only holds periods that end today or later
	if ($use_cache)
		$use_cache = self::refresh_if_old();
	if ($use_cache)
		{
		$query = self::query_cache($unit_id, $date_from, $date_to, $date_format_string, $week_number_option, $currency_rate, $day_offset);
		$rows = self::load_rows($query, $error);
		if ($rows !== false)
			return $rows;
		self::trace("Calendar cache cannot be read, using the direct query: ".$error);
		}
	$query = self::query_direct($unit_id, $date_from, $date_to, $date_format_string, $week_number_option, $currency_rate, $day_offset);
	return self::load_rows($query, $error);
}

//-------------------------------------------------------------------------------
// The periods with prices of the units and the state of an overlapping booking (not inactive, not an enquiry).
// One definition for the direct query and for the stored procedure. $p is the table prefix ('#__' or the real one).
//
static function base_select($p, $unit_id = 0, $date_from = '', $date_to = '')
{
	$db = Factory::getDbo();
	$unit_inner = '';
	$where = '';
	if ($unit_id > 0)
		{
		$unit_inner = " AND P.`unit_id` = ".(int) $unit_id;
		$where .= " AND P1.`unit_id` = ".(int) $unit_id;
		}
	if ($date_from == '')
		$where .= " AND P1.`date_to` >= CURDATE()";
	else
		$where .= " AND P1.`date_to` >= ".$db->quote($date_from);
	if ($date_to == '')
		$where .= " AND P1.`date_to` <= '3000-12-31'";
	else
		$where .= " AND P1.`date_to` <= ".$db->quote($date_to);

	// The prices P with the same start as P1 are joined directly (no derived table), so the database can use the
	// indexes (unit_id, date_from) on the prices and (unit_id, date_to) on the bookings instead of comparing every price
	// with every booking. The first two booking conditions follow from the three overlap cases, the result is unchanged.
	return "SELECT DISTINCT P1.`date_from`, P1.`date_to`, P1.`unit_id`, P1.`advertised_price` AS `price`, P1.`comment`, B.`state`
		FROM `{$p}rentalot_plus_prices` AS P1
		LEFT OUTER JOIN (
			`{$p}rentalot_plus_prices` AS P
			INNER JOIN `{$p}rentalot_plus_bookings` AS B
				ON P.`unit_id` = B.`unit_id`
				AND B.`date_to` >= P.`date_from` AND B.`date_from` <= P.`date_to`
				AND ((P.`date_from` <= B.`date_from` AND P.`date_to` > B.`date_from`)
				  OR (P.`date_from` < B.`date_to` AND P.`date_to` >= B.`date_to`)
				  OR (P.`date_from` >= B.`date_from` AND P.`date_to` <= B.`date_to`))
				AND B.`state` NOT IN (2, 9)".$unit_inner."
			)
			ON P.`date_from` = P1.`date_from` AND P.`unit_id` = P1.`unit_id`
		WHERE P1.`published` = 1".$where;
}

//-------------------------------------------------------------------------------
// The columns the calendar needs, built from date_from, date_to, price ... of a source (cache table or base_select)
//
static function output_columns($date_format_string, $week_number_option, $currency_rate, $day_offset)
{
	$db = Factory::getDbo();
	$format = $db->quote($date_format_string);
	$rate = (float) $currency_rate;
	if ($rate <= 0)
		$rate = 1;
	return "DATE_FORMAT(C.`date_from`, '%Y-%m-%d') AS `date_from`, DATE_FORMAT(C.`date_to`, '%Y-%m-%d') AS `date_to`,
		WEEK(DATE_ADD(C.`date_from`, INTERVAL ".(int) $day_offset." DAY), ".(int) $week_number_option.") AS `week_number`,
		DATE_FORMAT(C.`date_from`, $format) AS `formatted_date_from`, DATE_FORMAT(C.`date_to`, $format) AS `formatted_date_to`,
		C.`unit_id`, C.`price` * $rate AS `price`, C.`comment`, C.`state`";
}

static function query_direct($unit_id, $date_from, $date_to, $date_format_string, $week_number_option, $currency_rate, $day_offset)
{
	return "SELECT ".self::output_columns($date_format_string, $week_number_option, $currency_rate, $day_offset)."
		FROM (".self::base_select('#__', $unit_id, $date_from, $date_to).") AS C
		ORDER BY C.`date_from`";
}

static function query_cache($unit_id, $date_from, $date_to, $date_format_string, $week_number_option, $currency_rate, $day_offset)
{
	$db = Factory::getDbo();
	return "SELECT ".self::output_columns($date_format_string, $week_number_option, $currency_rate, $day_offset)."
		FROM `#__rentalot_plus_cal` AS C
		WHERE C.`unit_id` = ".(int) $unit_id." AND C.`date_to` >= ".$db->quote($date_from)." AND C.`date_to` <= ".$db->quote($date_to)."
		ORDER BY C.`date_from`";
}

//-------------------------------------------------------------------------------
// Rebuild the cache now (only if the option is on). Returns true if it worked.
//
static function refresh()
{
	if (!self::enabled())
		return false;
	return self::call_procedure($error);
}

//-------------------------------------------------------------------------------
// Rebuild the cache if the last rebuild is older than MAX_AGE (e.g. no MySQL event on this server)
// - if another request is rebuilding it right now, the existing data is used
// - returns false if the cache cannot be used (then the calendar runs the query directly)
//
static function refresh_if_old()
{
	$age = self::age();
	if (($age !== false) && ($age < self::MAX_AGE))
		return true;
	try
		{
		$free = Factory::getDbo()->setQuery("SELECT IS_FREE_LOCK('".self::LOCK."')")->loadResult();
		}
	catch (\Throwable $e)
		{
		$free = 1;
		}
	if (($free !== null) && ((int) $free === 0) && ($age !== false))
		return true;
	if (self::call_procedure($error))
		return true;
	self::trace("Calendar cache could not be rebuilt: ".$error);
	return false;
}

//-------------------------------------------------------------------------------
// Seconds since the last rebuild, false if unknown
//
static function age()
{
	$last_run = self::last_run();
	if ($last_run == '')
		return false;
	$time = strtotime($last_run.' UTC');
	if ($time === false)
		return false;
	return time() - $time;
}

static function last_run()
{
	return (string) self::get_config(self::LAST_RUN);
}

//-------------------------------------------------------------------------------
// Switch the acceleration on
// - this is also the check whether the server allows it: the table, the procedure and a first rebuild must work,
//   otherwise everything is undone and $error says why
// - the MySQL event is optional: without it the cache is rebuilt by page requests ($notes says so)
//
static function enable(&$error, &$notes)
{
	$error = '';
	$notes = array();
	$db = Factory::getDbo();

	if (!self::create_table($error))
		return false;

	if (!self::create_procedure($error))
		{
		self::drop_procedure();
		return false;
		}

	self::set_config(self::LAST_RUN, '');            // the procedure writes the time of the rebuild into this row

	if (!self::call_procedure($error))
		{
		self::drop_procedure();
		return false;
		}
	self::set_config(self::CONFIG, '1');

	$event_error = '';
	if (self::create_event($event_error))
		{
		if (!self::event_scheduler_on())
			$notes[] = 'event_scheduler_off';
		}
	else
		{
		$notes[] = 'no_event';
		self::trace("MySQL event could not be created: ".$event_error);
		}
	return true;
}

//-------------------------------------------------------------------------------
// Switch the acceleration off: remove the event and the procedure and empty the table
// - never fails: if the provider does not allow dropping, the calendar does not use the objects anyway
//
static function disable()
{
	self::set_config(self::CONFIG, '0');
	self::drop_event();
	self::drop_procedure();
	try
		{
		Factory::getDbo()->setQuery("TRUNCATE TABLE `#__rentalot_plus_cal`")->execute();
		}
	catch (\Throwable $e)
		{
		}
	self::set_config(self::LAST_RUN, '');
}

//-------------------------------------------------------------------------------
// Status for the configuration page
//
static function status()
{
	$status = new stdClass();
	$status->enabled = self::enabled();
	$status->procedure = self::routine_exists();
	$status->event = self::event_exists();
	$status->event_scheduler = self::event_scheduler_on();
	$status->last_run = self::last_run();
	$status->rows = null;
	try
		{
		$status->rows = (int) Factory::getDbo()->setQuery("SELECT COUNT(*) FROM `#__rentalot_plus_cal`")->loadResult();
		}
	catch (\Throwable $e)
		{
		}
	return $status;
}

//-------------------------------------------------------------------------------
// Speed test: the calendar query of each unit (at most 5) once without and once with the cache table
// - only reads, the cache table is not rebuilt
// - returns an object with ->enabled and ->units (unit_name, ms_direct, rows_direct, ms_cache, rows_cache)
//
static function speedtest($date_format_string)
{
	$db = Factory::getDbo();
	$result = new stdClass();
	$result->enabled = self::enabled();
	$result->units = array();

	try
		{
		$units = $db->setQuery("SELECT U.`id`, U.`unit_name` FROM `#__rentalot_plus_units` AS U
			WHERE EXISTS (SELECT 1 FROM `#__rentalot_plus_prices` AS P WHERE P.`unit_id` = U.`id` AND P.`published` = 1)
			ORDER BY U.`ordering`, U.`id` LIMIT 5")->loadObjectList();
		}
	catch (\Throwable $e)
		{
		$result->error = $e->getMessage();
		return $result;
		}

	$date_from = gmdate('Y-m-d');
	$date_to = '3000-12-31';
	foreach ($units as $unit)
		{
		$line = new stdClass();
		$line->unit_name = $unit->unit_name;
		$query = self::query_direct($unit->id, $date_from, $date_to, $date_format_string, 0, 1, 0);
		self::measure($query, $line->ms_direct, $line->rows_direct);
		$line->ms_cache = null;
		$line->rows_cache = null;
		if ($result->enabled)
			{
			$query = self::query_cache($unit->id, $date_from, $date_to, $date_format_string, 0, 1, 0);
			self::measure($query, $line->ms_cache, $line->rows_cache);
			}
		$result->units[] = $line;
		}
	return $result;
}

private static function measure($query, &$ms, &$rows)
{
	$ms = null;
	$rows = null;
	try
		{
		$start = microtime(true);
		$list = Factory::getDbo()->setQuery($query)->loadObjectList();
		$ms = (microtime(true) - $start) * 1000;
		$rows = count($list);
		}
	catch (\Throwable $e)
		{
		self::trace("Speed test query failed: ".$e->getMessage());
		}
}

//-------------------------------------------------------------------------------
// Installer: create, keep or remove the objects according to the option
// - if the option was never set (update from a version that always used the procedure), it stays on if the procedure exists
// - returns a list of array(message, type) for the installer; never throws
//
static function install_check()
{
	$messages = array();
	try
		{
		self::create_table($error);
		$value = self::get_config(self::CONFIG);
		if ($value === null)
			{
			if (!self::config_table_exists())
				return $messages;
			$value = self::routine_exists() ? '1' : '0';
			}
		if ($value !== '1')
			{
			self::disable();
			return $messages;
			}
		if (self::enable($error, $notes))
			{
			$messages[] = array('Kalender-Beschleunigung (Zwischentabelle) ist eingeschaltet.', 'message');
			if (in_array('no_event', $notes))
				$messages[] = array('Das stündliche MySQL-Event konnte nicht angelegt werden. Die Zwischentabelle wird beim Aufruf des Kalenders aktualisiert, wenn sie älter als 60 Minuten ist.', 'notice');
			}
		else
			{
			self::disable();
			$messages[] = array('Die Kalender-Beschleunigung wurde ausgeschaltet, weil der Datenbank-Server sie nicht zulässt ('.$error.'). Der Kalender funktioniert weiter, nur ohne Zwischentabelle.', 'warning');
			}
		}
	catch (\Throwable $e)
		{
		$messages[] = array('Kalender-Beschleunigung: '.$e->getMessage(), 'notice');
		}
	return $messages;
}

//===============================================================================
// Database objects
//

static function create_table(&$error)
{
	try
		{
		Factory::getDbo()->setQuery("CREATE TABLE IF NOT EXISTS `#__rentalot_plus_cal` (
		  `date_from` DATE DEFAULT NULL,
		  `date_to` DATE DEFAULT NULL,
		  `week_number` TINYINT UNSIGNED DEFAULT NULL,
		  `formatted_date_from` VARCHAR(10) DEFAULT NULL,
		  `formatted_date_to` VARCHAR(10) DEFAULT NULL,
		  `unit_id` INT UNSIGNED NOT NULL DEFAULT '0',
		  `price` DECIMAL(11,2) NOT NULL DEFAULT '0.00',
		  `comment` VARCHAR(255) NOT NULL DEFAULT '',
		  `state` TINYINT DEFAULT NULL,
		  `last_updated` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
		  INDEX idx_unit_date (unit_id, date_from),
		  INDEX idx_dates (date_from, date_to),
		  INDEX idx_state (state)
		) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")->execute();
		return true;
		}
	catch (\Throwable $e)
		{
		$error = $e->getMessage();
		return false;
		}
}

static function create_procedure(&$error)
{
	$db = Factory::getDbo();
	$p = $db->getPrefix();
	self::drop_procedure();
	$select = self::base_select($p);
	$sql = "CREATE PROCEDURE ".self::PROCEDURE."()
	MODIFIES SQL DATA
	BEGIN
		-- The new data is built in a separate table and swapped in with one atomic RENAME,
		-- so visitors never see an empty table while the (slow) SELECT runs.
		-- GET_LOCK makes sure that only one refresh runs at a time (a second call waits up to 10 seconds, then rebuilds with the newest data).
		DECLARE EXIT HANDLER FOR SQLEXCEPTION
		BEGIN
			DO RELEASE_LOCK('".self::LOCK."');
			RESIGNAL;
		END;

		IF GET_LOCK('".self::LOCK."', 10) = 1 THEN
			DROP TABLE IF EXISTS `{$p}rentalot_plus_cal_new`;
			CREATE TABLE `{$p}rentalot_plus_cal_new` LIKE `{$p}rentalot_plus_cal`;

			INSERT INTO `{$p}rentalot_plus_cal_new`
			(date_from, date_to, week_number, formatted_date_from, formatted_date_to, unit_id, price, comment, state, last_updated)
			SELECT C.date_from, C.date_to, WEEK(C.date_from, 3), DATE_FORMAT(C.date_from, '%d.%m.%Y'), DATE_FORMAT(C.date_to, '%d.%m.%Y'),
				C.unit_id, C.price, C.comment, C.state, NOW()
			FROM ($select) AS C
			ORDER BY C.date_from;

			DROP TABLE IF EXISTS `{$p}rentalot_plus_cal_old`;
			RENAME TABLE `{$p}rentalot_plus_cal` TO `{$p}rentalot_plus_cal_old`,
						 `{$p}rentalot_plus_cal_new` TO `{$p}rentalot_plus_cal`;
			DROP TABLE IF EXISTS `{$p}rentalot_plus_cal_old`;

			UPDATE `{$p}rentalot_plus_config` SET `value` = DATE_FORMAT(UTC_TIMESTAMP(), '%Y-%m-%d %H:%i:%s') WHERE `name` = '".self::LAST_RUN."';

			DO RELEASE_LOCK('".self::LOCK."');
		END IF;
	END";
	return self::raw_execute($sql, $error);
}

static function create_event(&$error)
{
	self::drop_event();
	$sql = "CREATE EVENT ".self::EVENT."
		ON SCHEDULE EVERY 60 MINUTE STARTS CURRENT_TIMESTAMP
		ON COMPLETION PRESERVE ENABLE
		DO CALL ".self::PROCEDURE."()";
	return self::raw_execute($sql, $error);
}

static function drop_procedure()
{
	if (self::routine_exists() !== false)
		self::raw_execute("DROP PROCEDURE IF EXISTS ".self::PROCEDURE, $error);
}

static function drop_event()
{
	if (self::event_exists() !== false)
		self::raw_execute("DROP EVENT IF EXISTS ".self::EVENT, $error);
}

static function call_procedure(&$error)
{
	$error = '';
	try
		{
		Factory::getDbo()->setQuery("CALL ".self::PROCEDURE."()")->execute();
		return true;
		}
	catch (\Throwable $e)
		{
		$error = $e->getMessage();
		return false;
		}
}

// true / false, null if the server does not tell us
static function routine_exists()
{
	return self::exists("SELECT COUNT(*) FROM information_schema.ROUTINES
		WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_TYPE = 'PROCEDURE' AND ROUTINE_NAME = '".self::PROCEDURE."'");
}

static function event_exists()
{
	return self::exists("SELECT COUNT(*) FROM information_schema.EVENTS
		WHERE EVENT_SCHEMA = DATABASE() AND EVENT_NAME = '".self::EVENT."'");
}

static function event_scheduler_on()
{
	try
		{
		$value = Factory::getDbo()->setQuery("SELECT @@GLOBAL.event_scheduler")->loadResult();
		return in_array(strtoupper((string) $value), array('ON', '1'), true);
		}
	catch (\Throwable $e)
		{
		return null;
		}
}

private static function exists($query)
{
	try
		{
		return ((int) Factory::getDbo()->setQuery($query)->loadResult()) > 0;
		}
	catch (\Throwable $e)
		{
		return null;
		}
}

//-------------------------------------------------------------------------------
// CREATE/DROP PROCEDURE and EVENT are sent over the plain connection (not as a prepared statement)
//
private static function raw_execute($sql, &$error)
{
	$error = '';
	$connection = Factory::getDbo()->getConnection();
	try
		{
		if ($connection instanceof \mysqli)
			{
			if (!$connection->query($sql))
				throw new \Exception($connection->error);
			}
		elseif ($connection instanceof \PDO)
			$connection->exec($sql);
		else
			throw new \Exception('Unknown database connection');
		return true;
		}
	catch (\Throwable $e)
		{
		$error = $e->getMessage();
		return false;
		}
}

//===============================================================================
// Config values (the table #__rentalot_plus_config, category General)
//

static function get_config($name)
{
	try
		{
		$db = Factory::getDbo();
		return $db->setQuery("SELECT `value` FROM `#__rentalot_plus_config` WHERE `name` = ".$db->quote($name))->loadResult();
		}
	catch (\Throwable $e)
		{
		return null;
		}
}

static function set_config($name, $value)
{
	try
		{
		$db = Factory::getDbo();
		$count = (int) $db->setQuery("SELECT COUNT(*) FROM `#__rentalot_plus_config` WHERE `name` = ".$db->quote($name))->loadResult();
		if ($count > 0)
			$query = "UPDATE `#__rentalot_plus_config` SET `value` = ".$db->quote($value)." WHERE `name` = ".$db->quote($name);
		else
			$query = "INSERT INTO `#__rentalot_plus_config` (`category`, `name`, `value`, `translations`)
				VALUES (".self::CATEGORY.", ".$db->quote($name).", ".$db->quote($value).", '')";
		$db->setQuery($query)->execute();
		return true;
		}
	catch (\Throwable $e)
		{
		return false;
		}
}

private static function config_table_exists()
{
	try
		{
		Factory::getDbo()->setQuery("SELECT 1 FROM `#__rentalot_plus_config` LIMIT 1")->loadResult();
		return true;
		}
	catch (\Throwable $e)
		{
		return false;
		}
}

private static function load_rows($query, &$error)
{
	try
		{
		return Factory::getDbo()->setQuery($query)->loadObjectList();
		}
	catch (\Throwable $e)
		{
		$error = $e->getMessage();
		return false;
		}
}

private static function trace($text)
{
	if (class_exists('LARP_trace'))
		LARP_trace::trace($text);
}

}
