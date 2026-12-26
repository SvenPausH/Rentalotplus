<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 26 December 2026
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Factory;

if (!defined('LARP_TTAX_RULES'))
	{
	define("LARP_TTAX_RULES", 9);				// value of ttax_basis: use the rules in the table #__rentalot_plus_ttax

	define("LARP_TTAX_RATE_PERSON", 1);			// rates per person: adults, reduced, children, babies
	define("LARP_TTAX_RATE_BOOKING", 2);		// one amount for the whole booking
	define("LARP_TTAX_RATE_PERCENT", 3);		// per cent of the rental price

	define("LARP_TTAX_COUNT_NIGHTS", 1);		// arrival and departure day are one day, charged at the rate of the arrival day
	define("LARP_TTAX_COUNT_DAYS", 2);			// arrival and departure day are two days
	define("LARP_TTAX_COUNT_NO_ARRIVAL", 3);	// as LARP_TTAX_COUNT_NIGHTS, but it is the arrival day that is free
	define("LARP_TTAX_COUNT_ONCE", 4);			// once per stay, at the rate of the arrival day
	}

//-------------------------------------------------------------------------------
// Tourist tax rules: which rule applies to a unit, which season applies to a day.
// The seasons of a rule are stored as a JSON list of rows:
//   fd, fm, fy = from (day, month, year), td, tm, ty = to, the years are '' if the row applies every year
//   a, r, c, b = rates for adults, reduced, children, babies ('' = no rate of their own), x = the rate if it is not per person
//
class LARP_ttax_rules
{

//-------------------------------------------------------------------------------
// Get the published rule for a unit. A rule for certain units takes precedence over a rule for all units
//
static function get_rule($unit_id)
{
	try
		{
		$db = Factory::getDbo();
		$rules = $db->setQuery("SELECT * FROM `#__rentalot_plus_ttax` WHERE `published` = 1 ORDER BY `id`")->loadObjectList();
		}
	catch (\Throwable $e)
		{
		LARP_trace::trace("Tourist tax rules: ".$e->getMessage());
		return null;
		}
	$default_rule = null;
	foreach ($rules as $rule)
		{
		$units = self::unit_array($rule->unit_list);
		if (in_array((int) $unit_id, $units))
			return $rule;
		if (empty($units) && !$default_rule)
			$default_rule = $rule;
		}
	return $default_rule;
}

static function unit_array($unit_list)
{
	return array_values(array_filter(array_map('intval', explode(',', (string) $unit_list))));
}

static function get_seasons($json)
{
	$seasons = json_decode((string) $json, true);
	return is_array($seasons) ? $seasons : array();
}

//-------------------------------------------------------------------------------
// Does a season include a day? $date is yyyy-mm-dd
//
static function season_matches($season, $date)
{
	$day = (int) str_replace('-', '', $date);
	if ($season['fy'] !== '')
		return ($day >= self::day_number($season, 'f')) && ($day <= self::day_number($season, 't'));
	$day = $day % 10000;
	$from = self::day_number($season, 'f');
	$to = self::day_number($season, 't');
	if ($to == 228)									// "until 28 February" includes the leap day
		$to = 229;
	if ($from <= $to)
		return ($day >= $from) && ($day <= $to);
	return ($day >= $from) || ($day <= $to);		// this season includes New Year
}

// yyyymmdd, or mmdd if there is no year. $which is 'f' (from) or 't' (to)
static function day_number($season, $which)
{
	return ((int) $season[$which.'y']) * 10000 + ((int) $season[$which.'m']) * 100 + (int) $season[$which.'d'];
}

//-------------------------------------------------------------------------------
// Get the index of the season for a day, or -1. A season with a year takes precedence
//
static function find_season($seasons, $date)
{
	foreach (array(true, false) as $with_year)
		foreach ($seasons as $index => $season)
			if ((($season['fy'] !== '') == $with_year) && self::season_matches($season, $date))
				return $index;
	return -1;
}

//-------------------------------------------------------------------------------
// Get the days of a stay that are charged. $max_days = 0 means no limit
//
static function charged_days($date_from, $date_to, $count_mode, $max_days)
{
	$day = new DateTime($date_from);
	$last = new DateTime($date_to);
	if ($count_mode == LARP_TTAX_COUNT_ONCE)
		return array($day->format('Y-m-d'));
	if ($count_mode == LARP_TTAX_COUNT_NO_ARRIVAL)
		$day->modify('+1 day');
	if ($count_mode == LARP_TTAX_COUNT_NIGHTS)
		$last->modify('-1 day');
	$days = array();
	while (($day <= $last) && (($max_days <= 0) || (count($days) < $max_days)))
		{
		$days[] = $day->format('Y-m-d');
		$day->modify('+1 day');
		}
	return $days;
}

//-------------------------------------------------------------------------------
// Split days into parts that are in the same season: array of array('season' => index, 'from' => , 'to' => , 'days' => )
// Days without a season are left out
//
static function split_days($days, $seasons)
{
	$parts = array();
	$previous = -1;
	foreach ($days as $day)
		{
		$index = self::find_season($seasons, $day);
		if (($index != -1) && ($index == $previous))
			{
			$last = count($parts) - 1;
			$parts[$last]['to'] = $day;
			$parts[$last]['days'] ++;
			}
		elseif ($index != -1)
			$parts[] = array('season' => $index, 'from' => $day, 'to' => $day, 'days' => 1);
		$previous = $index;
		}
	return $parts;
}

//-------------------------------------------------------------------------------
// Get the parts of the year that no yearly season covers: array of array(from, to), both mm-dd
//
static function get_gaps($seasons)
{
	$gaps = array();
	$previous = false;
	$day = new DateTime('2000-01-01');				// a leap year
	while ($day->format('Y') == '2000')
		{
		$mm_dd = $day->format('m-d');
		$covered = false;
		foreach ($seasons as $season)
			if (($season['fy'] === '') && self::season_matches($season, '2000-'.$mm_dd))
				$covered = true;
		if (!$covered)
			{
			if ($previous)
				$gaps[count($gaps) - 1][1] = $mm_dd;
			else
				$gaps[] = array($mm_dd, $mm_dd);
			}
		$previous = !$covered;
		$day->modify('+1 day');
		}
	if ((count($gaps) > 1) && ($gaps[0][0] == '01-01') && ($gaps[count($gaps) - 1][1] == '12-31'))		// join them over New Year
		{
		$last = array_pop($gaps);
		$gaps[0][0] = $last[0];
		}
	return $gaps;
}

//-------------------------------------------------------------------------------
// Do two seasons include the same day? Only for two yearly seasons, or two seasons with a year
//
static function seasons_overlap($season_1, $season_2)
{
	if (($season_1['fy'] === '') != ($season_2['fy'] === ''))
		return false;								// the one with the year takes precedence
	if ($season_1['fy'] !== '')
		return (self::day_number($season_1, 'f') <= self::day_number($season_2, 't')) && (self::day_number($season_2, 'f') <= self::day_number($season_1, 't'));
	$day = new DateTime('2001-01-01');				// not a leap year, because "until 28 February" includes the leap day
	while ($day->format('Y') == '2001')
		{
		$date = $day->format('Y-m-d');
		if (self::season_matches($season_1, $date) && self::season_matches($season_2, $date))
			return true;
		$day->modify('+1 day');
		}
	return false;
}

}
