<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

class RentalotplusModelClassic extends LARP_model
{

// -------------------------------------------------------------------------------
// Load the availability data
//
function getData($unit_id, $date_from, $date_to, $date_format, $week_number_option, $currency_rate, $day_offset=0)
{
	if (!LARP_Util::is_posint($unit_id, false, 1, 9999999))
		{
        LARP_trace::trace("Non-numeric unit_id loading classic availability [$unit_id]");
		return false;
		}

	$this->stats_hit($unit_id);			// update daily stats
	
	if (!$currency_rate)				// shouldn't happen but would be ugly if it did
		$currency_rate = 1;
		
	if ($date_format < 1)
		$date_format = 1;
	$date_format_string = constant("LARP_DATE_FORMAT_".$date_format);
	if ($week_number_option == null)	// this can happen in certain upgrade situations
		$week_number_option = 0;
	
// set the database date language

	$this->setDbLanguage();

// get prices and availability
// - with the calendar acceleration on, from the cache table that rentalot_plus_sp_refresh_cal() fills, otherwise directly
//   (see admin/helpers/cal_cache_helper.php)
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/cal_cache_helper.php';
	$query = '';
	$error = '';
	$rows = LARP_cal_cache::get_rows($unit_id, $date_from, $date_to, $date_format_string, $week_number_option, $currency_rate, $day_offset, $error, $query);
	if ($rows === false)
		{
        LARP_trace::trace("Database error loading classic availability: ".$error."\n - Query: ".$query);
		$ret = false;
		return $ret;
		}
	foreach ($rows as $row)
		if ($row->state == STATE_BLOCKED)
			$row->state = STATE_BOOKED;		// blocked days look like booked days in the calendars
	if (LARP_trace::tracing())
		{
		LARP_trace::trace($query);
		LARP_trace::trace("Classic query for unit $unit_id returned ".count($rows)." rows");
		foreach ($rows as $row)
			LARP_trace::trace("  $row->date_from - $row->date_to @ $row->price -> $row->state");
		}
	return $rows;
}

// ---------------------------------------------------------------------------
// Create or increment a stats record 
// - identical to the function of the same name in the back end unit model
//
function stats_hit($unit_id)
{
	if (!LARP_Util::is_posint($unit_id, false, 1, 9999999))
		return;

// get the stats config item

	$query = "Select `value` from `#__rentalot_plus_config` where `name` = 'daily_stats'";
	$daily_stats_config = $this->ladb_loadResult($query);
	if ($daily_stats_config == DAILY_STATS_NONE)
		return;

	$query = "UPDATE `#__rentalot_plus_stats` SET `hits` = ( `hits` + 1 ) WHERE `unit_id` = ".((int) $unit_id)." AND `date` = current_date()";
		
	$this->ladb_execute($query);
	
// if a row was updated, we are done

	$rows_affected = $this->db->getAffectedRows();
	if ($rows_affected > 0)
		return;
		
// we will only get here once per day per unit
// create a new daily row

	$hits = 1;
		
	$query = "INSERT INTO `#__rentalot_plus_stats` (`date`, `unit_id`, `hits`) 
		VALUES (current_date(), $unit_id, '$hits')";

	$this->ladb_execute($query);

// purge any old rows for any unit

	switch ($daily_stats_config)
		{
		case DAILY_STATS_FOREVER:
			return;
		case DAILY_STATS_1_MONTH:
			$query = "DELETE FROM `#__rentalot_plus_stats` WHERE `date` < (CURDATE() - INTERVAL 1 MONTH)";
			break;
		case DAILY_STATS_1_YEAR:
			$query = "DELETE FROM `#__rentalot_plus_stats` WHERE `date` < (CURDATE() - INTERVAL 1 YEAR)";
			break;
		case DAILY_STATS_2_YEAR:
			$query = "DELETE FROM `#__rentalot_plus_stats` WHERE `date` < (CURDATE() - INTERVAL 2 YEAR)";
			break;
		}

	$this->ladb_execute($query);
}

}
