<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Pagination\Pagination;
use Joomla\Utilities\ArrayHelper;

class RentalotplusModelPrice extends LARP_model
{
var $_data;
var $_pagination = null;
var $total_number;
var $limit;
var $limitstart;
var $filters;

//-------------------------------------------------------------------------------
// Validate data from the new prices page
//
function validate_new_price_data($new_price_data)
{
    $errors = array();
	if (!LARP_Util::validDate($new_price_data->date_from, false))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_DATE').' ('.Text::_('COM_RENTALOTPLUS_START_DATE').')';
	if (!LARP_Util::validDate($new_price_data->date_to, true))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_DATE').' ('.Text::_('COM_RENTALOTPLUS_REPEAT_UNTIL').')';
	if (LARP_Util::validDate($new_price_data->date_from, false) && !empty($new_price_data->date_to) && ($new_price_data->date_from >= $new_price_data->date_to))
		$errors[] = Text::_('COM_RENTALOTPLUS_START_END_ERROR');
	$count = 0;
	for ($i=1; $i <= 7; $i++)
		{
		$nights_field = 'nights_'.$i;
		$price_field = 'price_'.$i;
		$nights = $new_price_data->$nights_field;
		$price = $new_price_data->$price_field;
		if (!LARP_Util::is_posint($nights, true, 0, 999))
			$errors['nights'] = Text::_('COM_RENTALOTPLUS_INVALID_NIGHTS').": $nights";
		if (!LARP_Util::is_number($price, true))
			$errors['prices'] = Text::_('COM_RENTALOTPLUS_INVALID_PRICE').": $price";
		foreach (array('tariff1_'.$i, 'tariff2_'.$i) as $tariff_field)		// tariff prices: empty = 0 = the standard price is used
			if (isset($new_price_data->$tariff_field) && !LARP_Util::is_number(trim((string) $new_price_data->$tariff_field), true))
				$errors['prices'] = Text::_('COM_RENTALOTPLUS_INVALID_PRICE').": ".$new_price_data->$tariff_field;
		if (!empty($nights))
			$count ++;
		}
	if ($count == 0)
		$errors[] = Text::_('COM_RENTALOTPLUS_ENTER_PRICE_PERIODS');
	if (!empty($errors))
		{
		$this->app->enqueueMessage(implode('<br>',$errors), 'error');
		return false;
		}
    return true;
}

//-------------------------------------------------------------------------------
// Generate price periods from the new prices page
//
function generate_new_prices($new_price_data)
{
	$start_date = $new_price_data->date_from;		// LARP_admin::get_form_data() has already converted these to YYYY-MM-DD
	if (empty($new_price_data->date_to))
		$end_date = date('Y-m-d', strtotime($new_price_data->date_from.' + 1 days'));
	else
		$end_date = $new_price_data->date_to;
	$new_prices = array();
	$tariffs = LARP_Util::tariffs_in_use();
	$date_from = $start_date;
	while ($date_from < $end_date)
		{
		for ($i=1; $i <= 7; $i++)
			{
			$nights_field = 'nights_'.$i;
			$price_field = 'price_'.$i;
			$comment_field = 'comment_'.$i;
			$nights = $new_price_data->$nights_field;
			$price = $new_price_data->$price_field;
			$comment = $new_price_data->$comment_field;
			if (!empty($nights))
				{
				$price_period = array();
				$price_period['unit_id'] = $new_price_data->target_unit_id;
				$price_period['date_from'] = $date_from;
				$date_to = date('Y-m-d', strtotime($date_from.' + '.$nights.' days'));
				$price_period['date_to'] = $date_to;
				$price_period['nights'] = $nights;
				$price_period['price'] = $price;
				$price_period['published'] = $new_price_data->published;
				$price_period['discountable'] = $new_price_data->discountable;
				$price_period['comment'] = $comment;
				if ($tariffs)
					{
					$tariff1_field = 'tariff1_'.$i;
					$tariff2_field = 'tariff2_'.$i;
					$price_period['tariff_1'] = self::tariff_value($new_price_data->$tariff1_field ?? '');
					$price_period['tariff_2'] = self::tariff_value($new_price_data->$tariff2_field ?? '');
					}
				$new_prices[] = $price_period;
				$date_from = $date_to;
				}
			}
		if ($date_from == $start_date)		// if we completed one loop iteration with no date change ...
			return $new_prices;				// .. no nights were defined so to avoid an infinite loop, return an empty array
		if (count($new_prices) > 1000)		// don't generate more than 1000 prices at a time
			return $new_prices;
		}
	return $new_prices;
}

//-------------------------------------------------------------------------------
// A tariff price as entered: empty means 0 (= the standard price is used)
//
static function tariff_value($value)
{
	$value = trim((string) $value);
	if ($value === '')
		return 0;
	return $value;
}

//-------------------------------------------------------------------------------
// Check an array of new prices for overlaps with existing prices
// - checking stops as soon as we find one overlap
// - Date_To is the departure day, so a price may start on the last day of another one
//
function check_for_overlaps($new_prices)
{
    $error = '';
	foreach ($new_prices as $price_period)
		{
		$quoted_unit_id = $this->_db->Quote($price_period['unit_id']);
		$quoted_date_from = $this->_db->Quote($price_period['date_from']);
		$quoted_date_to = $this->_db->Quote($price_period['date_to']);
		$query = "SELECT `date_from`, `date_to` FROM `#__rentalot_plus_prices` WHERE `unit_id` = $quoted_unit_id
			AND `date_from` < $quoted_date_to AND `date_to` > $quoted_date_from";
		$rows = $this->ladb_loadObjectList($query);
		if ($rows === false)
			{
			$error = $this->ladb_error_text;
			break;
			}
		$count = count($rows);
		if ($count != 0)
			{
			$error = Text::_('COM_RENTALOTPLUS_PRICE_OVERLAP').' ('.$rows[0]->date_from." - ".$rows[0]->date_to.')';
			break;
			}
		}
	if ($error != '')
		{
		$this->app->enqueueMessage($error, 'error');
		return false;
		}
    return true;
}

//-------------------------------------------------------------------------------
// Get the periods that already have a price, for the date pickers of the new prices page and the edit price page
// - returns an array of periods per unit, in the same format as LARP_Util::get_booked_ranges()
// - $exclude_id is the price that is being edited
//
function get_price_ranges($exclude_id = 0)
{
	$query = "SELECT `unit_id`, DATE_FORMAT(`date_from`,'%Y-%m-%d') AS `check_in`, DATE_FORMAT(`date_to`,'%Y-%m-%d') AS `check_out`
		FROM `#__rentalot_plus_prices` WHERE `id` != ".(int) $exclude_id." AND `date_to` >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR)
		ORDER BY `unit_id`, `date_from`";
	$rows = $this->ladb_loadObjectList($query);
	$ranges = array();
	if ($rows === false)				// no days are blocked, overlaps are still checked when the price is saved
		return $ranges;
	foreach ($rows as $row)
		$ranges[$row->unit_id][] = array('check_in' => $row->check_in, 'check_out' => $row->check_out);
	return $ranges;
}

//-------------------------------------------------------------------------------
// Save price periods from the new prices page
// - we have already checked for overlaps so just insert the new rows
//
function save_new_prices($new_price_data, $new_prices)
{
	$count = 0;
	foreach ($new_prices as $price_period)
		{
		$quoted_unit_id = $this->_db->Quote($price_period['unit_id']);
		$quoted_date_from = $this->_db->Quote($price_period['date_from']);
		$quoted_date_to = $this->_db->Quote($price_period['date_to']);
		$quoted_price = $this->_db->Quote($price_period['price']);
		$quoted_published = $this->_db->Quote($price_period['published']);
		$quoted_discountable = $this->_db->Quote($price_period['discountable']);
		$quoted_comment = $this->_db->Quote($price_period['comment']);
$tariff_columns = '';
		$tariff_values = '';
		if (isset($price_period['tariff_1']))
			{
			$tariff_columns = ', `advertised_price_1`, `advertised_price_2`';
			$tariff_values = ', '.$this->_db->Quote($price_period['tariff_1']).', '.$this->_db->Quote($price_period['tariff_2']);
			}
		$query = "INSERT INTO `#__rentalot_plus_prices` 
			(`published`, `unit_id`, `date_from`, `date_to`, `advertised_price`, `discountable`, `comment`".$tariff_columns.")
			VALUES ($quoted_published, $quoted_unit_id, $quoted_date_from, $quoted_date_to, $quoted_price, $quoted_discountable, $quoted_comment".$tariff_values.")";
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text.'<br>'.$query, 'error');
			return false;
			}
		$count ++;
		}
	$this->app->enqueueMessage($count.' '.Text::_('COM_RENTALOTPLUS_PRICE_CREATED').
		' ('.$new_price_data->date_from.' - '.$new_price_data->date_to.')');
	return true;
}

//-------------------------------------------------------------------------------
// Validate data from the edit single price page
//
function check($price_data)
{
    $errors = array();

	if (!LARP_Util::validDate($price_data->date_from))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_DATE').' ('.Text::_('COM_RENTALOTPLUS_ARRIVAL_DATE').')';

	if (!LARP_Util::validDate($price_data->date_to))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_DATE').' ('.Text::_('COM_RENTALOTPLUS_DEPARTURE_DATE').')';

	if ($price_data->date_from >= $price_data->date_to)
		$errors[] = Text::_('COM_RENTALOTPLUS_ARRIVAL_BEFORE_DEPARTURE');

if (!LARP_Util::is_number($price_data->advertised_price))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_PRICE');

	foreach (array('advertised_price_1', 'advertised_price_2') as $tariff_field)		// a tariff price that is empty is 0 (= the standard price is used)
		if (isset($price_data->$tariff_field))
			{
			if (trim((string) $price_data->$tariff_field) === '')
				$price_data->$tariff_field = 0;
			elseif (!LARP_Util::is_number($price_data->$tariff_field))
				$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_PRICE').' ('.$tariff_field.')';
			}

// don't continue unless valid so far

	if (!empty($errors))
		{
		$this->app->enqueueMessage(implode('<br>',$errors), 'error');
		return false;
		}

	$quoted_sql_date_from = $this->_db->Quote($price_data->date_from);
	$quoted_sql_date_to = $this->_db->Quote($price_data->date_to);

// check for overlaps (exclude the price record we are updating)

	$query = "SELECT `date_from`, `date_to` FROM `#__rentalot_plus_prices` WHERE `unit_id` = ".$this->_db->Quote($price_data->unit_id)."
            AND `id` != ".(int) $price_data->id."
			AND `date_from` < $quoted_sql_date_to AND `date_to` > $quoted_sql_date_from";
                
	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		$errors[] = $this->ladb_error_text;

	$count = count($rows);
	if ($count != 0)
		$errors[] = Text::_('COM_RENTALOTPLUS_PRICE_OVERLAP').' ('.$rows[0]->date_from." - ".$rows[0]->date_to.')';

	if (!empty($errors))
		{
		$this->app->enqueueMessage(implode('<br>',$errors), 'error');
		return false;
		}
    return true;
}

//-------------------------------------------------------------------------------
// Validate data from the clone prices page
//
function validate_clone_price_data($clone_data)
{
    $errors = array();

	if (!LARP_Util::validDate($clone_data->date_from, false))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_DATE').' ('.Text::_('COM_RENTALOTPLUS_SOURCE').' '.Text::_('COM_RENTALOTPLUS_START_DATE').')';

	if (!LARP_Util::validDate($clone_data->date_to, false))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_DATE').' ('.Text::_('COM_RENTALOTPLUS_SOURCE').' '.Text::_('COM_RENTALOTPLUS_END_DATE').')';

	if (LARP_Util::validDate($clone_data->date_from, false) && LARP_Util::validDate($clone_data->date_to, false) && ($clone_data->date_from >= $clone_data->date_to))
		$errors[] = Text::_('COM_RENTALOTPLUS_START_END_ERROR');

	if (!LARP_Util::validDate($clone_data->target_date, false))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_DATE').' ('.Text::_('COM_RENTALOTPLUS_TARGET').' '.Text::_('COM_RENTALOTPLUS_START_DATE').')';

	if (!LARP_Util::is_number($clone_data->price_multiplier))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_PRICE_MULTIPLIER');	      

	if (!empty($errors))
		{
		$this->app->enqueueMessage(implode('<br>',$errors), 'error');
		return false;
		}

    return true;
}

//-------------------------------------------------------------------------------
// Generate clone periods from the clone prices page
//
function generate_clone_prices($clone_data, $precision)
{
// get the source prices

	$query_count = "SELECT count(*) ";
	$query_cols  = "SELECT date_format(`date_from`,'%Y-%m-%d') as `date_from`,
					date_format(`date_to`,'%Y-%m-%d') as `date_to`,
`published`, `advertised_price`, `discountable`, `comment` ".(LARP_Util::tariffs_in_use() ? ", `advertised_price_1`, `advertised_price_2` " : "");
	$query_from  = "FROM `#__rentalot_plus_prices` ";
	$query_where = "WHERE `unit_id` = ".$this->_db->Quote($clone_data->source_unit_id);
    $query_where .= " AND `date_from` >= ".$this->_db->Quote($clone_data->date_from)." AND `date_from` <= ".$this->_db->Quote($clone_data->date_to);
	$query_order = " ORDER BY `date_from`";

// get the total row count

	$count_query = $query_count.$query_from.$query_where;
	$this->total_number = $this->ladb_loadResult($count_query);
	if ($this->total_number === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return array();
		}

// get the data, limited to 500 rows

	$main_query = $query_cols.$query_from.$query_where.$query_order;
	$source_prices = $this->ladb_loadObjectList($main_query, 0, 500);

	if ($source_prices === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return array();
		}

// iterate through the source prices, creating new prices

	$new_prices = array();
	$new_start_date = $clone_data->target_date;		// LARP_admin::get_form_data() has already converted these to YYYY-MM-DD
	LARP_trace::trace("generate_clone_prices: multiplier = ".$clone_data->price_multiplier.", precision = $precision");
	foreach ($source_prices as $i => $source_price)
		{
		$source_nights = LARP_Util::number_of_nights($source_price->date_from, $source_price->date_to);
		$price_period['unit_id'] = $clone_data->target_unit_id;
		$price_period['date_from'] = $new_start_date;
		$price_period['date_to'] = date('Y-m-d', strtotime($new_start_date.' + '.$source_nights.' days'));
		$price_period['nights'] = $source_nights;
		$new_price = floatval($source_price->advertised_price) * floatval($clone_data->price_multiplier);
$price_period['price'] = round($new_price, $precision);
		if (isset($source_price->advertised_price_1))		// the tariff prices
			{
			$price_period['tariff_1'] = round(floatval($source_price->advertised_price_1) * floatval($clone_data->price_multiplier), $precision);
			$price_period['tariff_2'] = round(floatval($source_price->advertised_price_2) * floatval($clone_data->price_multiplier), $precision);
			}
		LARP_trace::trace(" ".$price_period['date_from']." to ".$price_period['date_to']." old price ".$source_price->advertised_price." => ".$new_price." => ".$price_period['price']);
		if ($clone_data->published == 3)        // 3 = copy
			$price_period['published'] = $source_price->published;
		else
			$price_period['published'] = $clone_data->published;
		if ($clone_data->discountable == 3)     // 3 = copy
			$price_period['discountable'] = $source_price->discountable;
		else
			$price_period['discountable'] = $clone_data->discountable;
		if ($clone_data->comment == 3)          // 3 = copy
			$price_period['comment'] = $source_price->comment;
		else
			$price_period['comment'] = '';
		$new_prices[] = $price_period;
		$new_start_date = $price_period['date_to'];		// normal case, with no gaps
		if (isset($source_prices[$i+1]))					// if there is a next row
			if ($source_prices[$i+1]->date_from != $source_price->date_to)		// and if there is a gap
				{
				$gap_nights = LARP_Util::number_of_nights($source_prices[$i+1]->date_from, $source_price->date_to);
				$new_start_date = date('Y-m-d', strtotime($new_start_date.' + '.$gap_nights.' days'));	// replicate the gap
				}
		}
	return $new_prices;
}

//-------------------------------------------------------------------------------
// Get an existing row
// return false with an error if we couldn't find it
//
function getOne($id)
{
	$query = 'SELECT * FROM `#__rentalot_plus_prices` WHERE id = '.$this->_db->Quote($id);
	$this->_data = $this->ladb_loadObject($query);

	if (empty($this->_data))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_NO_PRICE'), 'error');
		return false;
		}
        
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Store a record - this is only used when editing an individual price record
//
function store($price_data)
{
	$query = $this->ladb_makeQuery($price_data, '#__rentalot_plus_prices');
	$result = $this->ladb_execute($query);
	if ($result === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}
	return true;
}

//-------------------------------------------------------------------------------
// Delete one or more prices
//
function delete()
{
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get( 'cid', array(), 'ARRAY' );
	$cids = ArrayHelper::toInteger($cids);
	foreach ($cids as $cid)
		{
		$query = "delete from #__rentalot_plus_prices where id = $cid";
		$result = $this->ladb_execute($query);

		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
	return true;
}

//-------------------------------------------------------------------------------
// Get the filter states and construct the where clause for the various lists
//
function make_filters($config_data)
{
    $one_week_ago      = date('Y-m-d', strtotime('-1 week'));
    $one_week_ago      = LARP_Util::format_date($one_week_ago, $config_data->admin_date_format_input);
    $one_year_future   = date('Y-m-d', strtotime('+1 year'));
    $one_year_future   = LARP_Util::format_date($one_year_future, $config_data->admin_date_format_input);
	$filter_state      = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
	$filter_unit       = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_unit','filter_unit',0,'int');
    $filter_start_date = LARP_admin::getPersistentFilterState('price_filter_start_date',$one_week_ago,'string');
    $filter_start_date = LARP_Util::parse_date($filter_start_date, $config_data->admin_date_format_input);
    $filter_end_date   = LARP_admin::getPersistentFilterState('price_filter_end_date',$one_year_future,'string');
    $filter_end_date   = LARP_Util::parse_date($filter_end_date, $config_data->admin_date_format_input);
  	$this->limit       = $this->app->get('list_limit');
	$this->limitstart  = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.price', 'limitstart', 0, 'int');
	$this->limitstart  = ($this->limit != 0 ? (floor($this->limitstart / $this->limit) * $this->limit) : 0); // In case limit has been changed
    $this->total_number = 0;

    if (!empty($filter_start_date) && !LARP_Util::validDate($filter_start_date))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_START_DATE'), 'error');
		return "Where 1 = 0";
		}
    if (!empty($filter_end_date) && !LARP_Util::validDate($filter_end_date))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_END_DATE'), 'error');
		return "Where 1 = 0";
		}
    
	$query_where = "Where P.unit_id = U.id";
    $query_where .= " AND `date_from` >= ".$this->_db->Quote($filter_start_date)." AND `date_from` <= ".$this->_db->Quote($filter_end_date);
	if ($filter_unit > 0)
		$query_where .= " And U.`id` = '$filter_unit'";
	if ($filter_state == 'P')
		$query_where .= " And P.`published` = '1'";
	if ($filter_state == 'U')
		$query_where .= " And P.`published` = '0'";
	LARP_trace::trace("Price make_filters: $query_where");
	return $query_where;
}

//-------------------------------------------------------------------------------
// The filter values of the price list (dates as YYYY-MM-DD)
// - used by the gap check and the price report, so they work on the selected period and unit
//
function get_filter_values($config_data)
{
    $one_week_ago    = LARP_Util::format_date(date('Y-m-d', strtotime('-1 week')), $config_data->admin_date_format_input);
    $one_year_future = LARP_Util::format_date(date('Y-m-d', strtotime('+1 year')), $config_data->admin_date_format_input);
	$filters = new stdClass();
	$filters->state     = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
	$filters->unit_id   = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_unit','filter_unit',0,'int');
	$filters->date_from = LARP_Util::parse_date(LARP_admin::getPersistentFilterState('price_filter_start_date',$one_week_ago,'string'), $config_data->admin_date_format_input);
	$filters->date_to   = LARP_Util::parse_date(LARP_admin::getPersistentFilterState('price_filter_end_date',$one_year_future,'string'), $config_data->admin_date_format_input);
	return $filters;
}

//-------------------------------------------------------------------------------
// Build the price seasons of the selected period, per unit
// - a new season starts whenever one of the prices (standard, tariff 1, tariff 2) changes
// - days without a price are returned as gaps; a gap always ends a season, so the same price
//   before and after a gap (or in January and December) gives two separate seasons
// - $unit_list is id => name of all units; if a unit is selected in the filter, only that one is used
// - returns false with an error message if the period is not valid
//
// Returns array(unit_id => object(unit_name, seasons => array(object(type, date_from, date_last, nights, price, price_1, price_2)), gaps))
// date_last is the last night of the season (not the departure date)
//
function get_seasons($config_data, $unit_list)
{
	$filters = $this->get_filter_values($config_data);
	if (!LARP_Util::validDate($filters->date_from) || !LARP_Util::validDate($filters->date_to) || ($filters->date_from > $filters->date_to))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_PRICE_SEASONS_PERIOD_ERROR'), 'error');
		return false;
		}
	$this->filters = $filters;
	$tariffs = LARP_Util::tariffs_in_use();
	$period_end = date('Y-m-d', strtotime($filters->date_to.' + 1 days'));		// exclusive: the last night of the period is date_to

	if ($filters->unit_id > 0)
		{
		if (!isset($unit_list[$filters->unit_id]))
			return array();
		$units = array($filters->unit_id => $unit_list[$filters->unit_id]);
		}
	else
		$units = $unit_list;

	$result = array();
	foreach ($units as $unit_id => $unit_name)
		{
		if ($unit_id == 0)
			continue;
		$query = "SELECT date_format(`date_from`,'%Y-%m-%d') AS `date_from`, date_format(`date_to`,'%Y-%m-%d') AS `date_to`, `advertised_price`, `comment`".
			($tariffs ? ", `advertised_price_1`, `advertised_price_2`" : "").
			" FROM `#__rentalot_plus_prices` WHERE `unit_id` = ".$this->_db->Quote($unit_id).
			" AND `date_to` > ".$this->_db->Quote($filters->date_from)." AND `date_from` < ".$this->_db->Quote($period_end);
		if ($filters->state == 'P')
			$query .= " AND `published` = 1";
		if ($filters->state == 'U')
			$query .= " AND `published` = 0";
		$query .= " ORDER BY `date_from`, `date_to`";
		$rows = $this->ladb_loadObjectList($query);
		if ($rows === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}

		$seasons = array();
		$season = null;								// the season we are building
		$cursor = $filters->date_from;				// the first night that is not yet covered
		$gaps = 0;
		foreach ($rows as $row)
			{
			$start = max($row->date_from, $cursor);		// overlapping prices: the first one wins
			$end = min($row->date_to, $period_end);
			if ($end <= $start)
				continue;
			if ($start > $cursor)						// days without a price
				{
				if ($season !== null)
					$seasons[] = $season;
				$season = null;
				$seasons[] = self::make_season('gap', $cursor, $start);
				$gaps ++;
				}
			$price   = round((float) $row->advertised_price, 2);
			$price_1 = $tariffs ? round((float) $row->advertised_price_1, 2) : 0;
			$price_2 = $tariffs ? round((float) $row->advertised_price_2, 2) : 0;
			$comment = trim((string) $row->comment);
			if (($season !== null) && ($season->date_end == $start) && ($season->price == $price) && ($season->price_1 == $price_1) && ($season->price_2 == $price_2) && ($season->comment === $comment))
				self::extend_season($season, $end);		// same prices and comment: the season goes on
			else
				{
				if ($season !== null)
					$seasons[] = $season;
				$season = self::make_season('price', $start, $end, $price, $price_1, $price_2, $comment);
				}
			$cursor = $end;
			}
		if ($season !== null)
			$seasons[] = $season;
		if ($cursor < $period_end)						// no prices up to the end of the period
			{
			$seasons[] = self::make_season('gap', $cursor, $period_end);
			$gaps ++;
			}

		$unit_result = new stdClass();
		$unit_result->unit_name = $unit_name;
		$unit_result->seasons = $seasons;
		$unit_result->gaps = $gaps;
		$result[$unit_id] = $unit_result;
		}
	return $result;
}

//-------------------------------------------------------------------------------
// A season or a gap from $start (first night) to $end (exclusive, = departure date)
//
static function make_season($type, $start, $end, $price = 0, $price_1 = 0, $price_2 = 0, $comment = '')
{
	$season = new stdClass();
	$season->type = $type;
	$season->date_from = $start;
	$season->price = $price;
	$season->price_1 = $price_1;
	$season->price_2 = $price_2;
	$season->comment = $comment;
	self::extend_season($season, $end);
	return $season;
}

static function extend_season($season, $end)
{
	$season->date_end = $end;
	$season->date_last = date('Y-m-d', strtotime($end.' - 1 days'));
	$season->nights = LARP_Util::number_of_nights($season->date_from, $end);
}

//-------------------------------------------------------------------------------
// Check the selected period for days without a price and enqueue the result
//
function check_gaps($config_data, $unit_list)
{
	$seasons = $this->get_seasons($config_data, $unit_list);
	if ($seasons === false)
		return false;
	$date_format = $config_data->admin_date_format_input;
	$period = LARP_Util::format_date($this->filters->date_from, $date_format).' - '.LARP_Util::format_date($this->filters->date_to, $date_format);
	$messages = array();
	$total_gaps = 0;
	foreach ($seasons as $unit_id => $unit_result)
		{
		if ($unit_result->gaps == 0)
			continue;
		$lines = array();
		foreach ($unit_result->seasons as $season)
			if ($season->type == 'gap')
				{
				$total_gaps ++;
				if (count($lines) >= 50)
					continue;
				$lines[] = LARP_Util::format_date($season->date_from, $date_format).' - '.LARP_Util::format_date($season->date_last, $date_format).
					' ('.$season->nights.' '.Text::_('COM_RENTALOTPLUS_NIGHTS').')';
				}
		if ($unit_result->gaps > 50)
			$lines[] = '...';
		$messages[] = '<b>'.htmlspecialchars($unit_result->unit_name).'</b>: '.Text::sprintf('COM_RENTALOTPLUS_PRICE_GAPS_X', $unit_result->gaps).'<br>'.implode('<br>', $lines);
		}
	if ($total_gaps == 0)
		$this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_PRICE_GAPS_NONE', $period), 'message');
	else
		$this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_PRICE_GAPS_FOUND', $period).'<br>'.implode('<br><br>', $messages), 'warning');
	return true;
}

//-------------------------------------------------------------------------------
// Return a pointer to the pagination object
//
function getPagination()
{
	if ($this->_pagination == Null)
		$this->_pagination = new Pagination(0,0,0);
	return $this->_pagination;
}

//-------------------------------------------------------------------------------
// Get the list of Prices for the main Price list screen
//
function getList($config_data)
{   
	$query_count = "Select count(*) ";
	$query_cols  = "Select P.`id`, date_format(P.`date_from`,'%a %d %M %Y') as `date_from`,
					date_format(P.`date_to`,'%a %d %M %Y') as `date_to`,
P.`published`, P.`advertised_price`, P.`discountable`, P.`comment`, U.`unit_name` ".(LARP_Util::tariffs_in_use() ? ", P.`advertised_price_1`, P.`advertised_price_2` " : "");
	$query_from  = "From `#__rentalot_plus_prices` as P, `#__rentalot_plus_units` as U ";
	$query_where = $this->make_filters($config_data);
	$query_order = " Order By P.date_from";

// get the total row count

	$count_query = $query_count.$query_from.$query_where;
	$this->total_number = $this->ladb_loadResult($count_query);
	if ($this->total_number === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
        $this->_data = array();
		return $this->_data;
		}

	if ($this->limitstart > $this->total_number)
		$this->limitstart = 0;

// setup the pagination object

	$this->_pagination = new Pagination($this->total_number, $this->limitstart, $this->limit);

// get the data

	$this->setDbLanguage();
	$main_query = $query_cols.$query_from.$query_where.$query_order;
	$this->_data = $this->ladb_loadObjectList($main_query, $this->limitstart, $this->limit);
	if ($this->_data === false)
        {
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
        $this->_data = array();
		return $this->_data;
        }
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Get the list of Prices for the Edit All function
//
function getAll($config_data)
{
	$query_count = "SELECT count(*) ";
	$query_cols  = "SELECT P.`id`, P.`unit_id`, date_format(P.`date_from`,'%Y-%m-%d') AS date_from,
					date_format(P.`date_to`,'%Y-%m-%d') AS date_to,
P.`published`, P.`advertised_price`, P.`discountable`, P.`comment`, U.`unit_name` ".(LARP_Util::tariffs_in_use() ? ", P.`advertised_price_1`, P.`advertised_price_2` " : "");
	$query_from  = "FROM `#__rentalot_plus_prices` AS P, `#__rentalot_plus_units` AS U ";
	$query_where = $this->make_filters($config_data);
	$query_order = " ORDER BY U.`id`, P.`date_from`";

// get the total row count

	$count_query = $query_count.$query_from.$query_where;
	$this->total_number = $this->ladb_loadResult($count_query);
	if ($this->total_number === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return $this->total_number;
		}

// get the data, limited to 500 rows

	$main_query = $query_cols.$query_from.$query_where.$query_order;
	$this->_data = $this->ladb_loadObjectList($main_query, 0, 500);

	if ($this->_data === false)
		$this->app->enqueueMessage($this->ladb_error_text, 'error');

	return $this->_data;
}

//-------------------------------------------------------------------------------
// Save an array of prices from the Edit All page
//
function save_all()
{
    LARP_trace::trace("price model save_all()");
	$jinput = Factory::getApplication()->input;
	$prices = $jinput->get( 'price', array(), 'ARRAY' );
	$comments = $jinput->get( 'comment', array(), 'ARRAY' );
    LARP_trace::trace("got prices: ".print_r($prices,true));
    
// validate all the prices before we save any, and quit on the first error

	$tariffs = LARP_Util::tariffs_in_use();
    $prices_1 = $tariffs ? $jinput->get('price1', array(), 'ARRAY') : array();
    $prices_2 = $tariffs ? $jinput->get('price2', array(), 'ARRAY') : array();
    foreach ($prices_1 as $id => $price)		// an empty tariff price is 0 (= the standard price is used)
        $prices_1[$id] = self::tariff_value($price);
    foreach ($prices_2 as $id => $price)
        $prices_2[$id] = self::tariff_value($price);
    foreach ($prices as $price)
        if (!LARP_Util::is_number($price, false))
            {
            $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_INVALID_PRICE').' ('.$price.')', 'error');
            return false;
            }
    foreach (array_merge(array_values($prices_1), array_values($prices_2)) as $price)
        if (!LARP_Util::is_number($price))
            {
            $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_INVALID_PRICE').' ('.$price.')', 'error');
            return false;
            }

// all ok so save all the prices

    $count = 0;
    foreach ($prices as $id => $price)
        {
		$set = "`advertised_price` = ".$this->_db->Quote($price);
        if ($tariffs && isset($prices_1[$id]) && isset($prices_2[$id]))
            $set .= ", `advertised_price_1` = ".$this->_db->Quote($prices_1[$id]).", `advertised_price_2` = ".$this->_db->Quote($prices_2[$id]);
        if (isset($comments[$id]))
            $set .= ", `comment` = ".$this->_db->Quote(mb_substr(trim((string) $comments[$id]), 0, 255));
		$result = $this->ladb_execute("UPDATE `#__rentalot_plus_prices` SET ".$set." WHERE `id` = ".$this->_db->Quote($id));
        $count ++;
        }

    $this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_X_PRICES_UPDATED',$count), 'message');
            
    return true;
}

//-------------------------------------------------------------------------------
// $p is 0 if unpublishing, 1 if publishing
//
function publish($p)
{
	if (($p != 0) && ($p != 1))
		return;
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get( 'cid', array(), 'ARRAY' );
	$cids = ArrayHelper::toInteger($cids);
	foreach($cids as $cid)
		{
		$result = $this->ladb_execute("UPDATE `#__rentalot_plus_prices` SET `published` = $p WHERE `id` = ".$cid);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
	return true;
}

//-------------------------------------------------------------------------------
// Get the total number of price records
//
function getCount()
{
	$count = $this->ladb_loadResult('Select Count(*) From `#__rentalot_plus_prices`');
	if ($count === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}
	return $count;
}

//-------------------------------------------------------------------------------
// $p is 0 if undiscounting, 1 if discounting
//
function discount($p)
{
	if (($p != 0) && ($p != 1))
		return;
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get( 'cid', array(), 'ARRAY' );
	$cids = ArrayHelper::toInteger($cids);
	$ret = true;
	foreach ($cids as $cid)
		{
		$result = $this->ladb_execute("Update `#__rentalot_plus_prices` Set `discountable` = $p Where `id` = $cid");
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
	
	return $ret;
}

//-------------------------------------------------------------------------------
// Export all selected prices to a tab or comma delimited text file
//
function export_csv($config_data)
{
	$query_cols  = "Select P.`id`, date_format(P.`date_from`,'%Y-%m-%d') as `date_from`,
					date_format(P.`date_to`,'%Y-%m-%d') as `date_to`,
					P.`published`, P.`advertised_price`, P.`discountable`, P.`comment`, P.`unit_id`, U.`unit_name` ";
	$tariffs = LARP_Util::tariffs_in_use();
	if ($tariffs)
		$query_cols .= ", P.`advertised_price_1`, P.`advertised_price_2` ";
	$query_from  = "From `#__rentalot_plus_prices` as P, `#__rentalot_plus_units` as U ";
	$query_where = $this->make_filters($config_data);
	$query_order = " Order By U.`unit_name`, P.`date_from`";
	$main_query = $query_cols.$query_from.$query_where.$query_order;

	$this->setDbLanguage();
	$price_list = $this->ladb_loadObjectList($main_query);
	if ($price_list === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}

	if ($config_data->export_format == 0)
		{
		$file_name = 'RP_CSV_Prices_Export.csv';
		$delim = ",";
		}
	else
		{
		$file_name = 'RP_TSV_Prices_Export.tsv';
		$delim = "\t";
		}

	$output = "\xEF\xBB\xBF";									// UTF-8 BOM, so that Excel shows accented characters correctly
	$output .= '"'.IMPORT_HEADING_UNIT.'"'.$delim;
	$output .= '"'.IMPORT_HEADING_PUBLISHED.'"'.$delim;
	$output .= '"'.IMPORT_HEADING_DATE_FROM.'"'.$delim;
	$output .= '"'.IMPORT_HEADING_DATE_TO.'"'.$delim;
	$output .= '"'.IMPORT_HEADING_PRICE.'"'.$delim;
	$output .= '"'.IMPORT_HEADING_DISCOUNTABLE.'"'.$delim;
	$output .= '"'.IMPORT_HEADING_UNIT_NAME.'"';
	if ($tariffs)
		$output .= $delim.'"'.IMPORT_HEADING_PRICE_1.'"'.$delim.'"'.IMPORT_HEADING_PRICE_2.'"';
	$output .= $delim.'"'.IMPORT_HEADING_COMMENT.'"';
	$output .= "\r\n";
	
	foreach($price_list as $row) 
		{
		$output .= '"'.$row->unit_id.'"'.$delim;
		$output .= '"'.$row->published.'"'.$delim;
		$output .= '"'.$row->date_from.'"'.$delim;
		$output .= '"'.$row->date_to.'"'.$delim;
		$output .= '"'.$row->advertised_price.'"'.$delim;
		$output .= '"'.$row->discountable.'"'.$delim;
		$output .= '"'.$row->unit_name.'"';
		if ($tariffs)
			$output .= $delim.'"'.$row->advertised_price_1.'"'.$delim.'"'.$row->advertised_price_2.'"';
		$comment = preg_replace('/[\r\n\t]+/', ' ', (string) $row->comment);
		$output .= $delim.'"'.str_replace('"', '""', $comment).'"';
		$output .= "\r\n";
		}

	LARP_admin::file_download($output, $file_name, 'text/plain')	;
	exit;
}

//-------------------------------------------------------------------------------
// Check the CSV Import file
// Return a $import_data structure if all ok
// Enqueues error message and returns false if fails
// Import_data is changed during validation and returned back to controller to pass to confirm view
//
function check_csv($unit_list)
{
	$jinput = Factory::getApplication()->input;
	$file = $jinput->files->get('import_file');
	LARP_trace::trace("check_csv: file: ".print_r($file,true));
	if (empty($file['name']))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_UPLOAD_NO_FILE'), 'error');
		return false;
		}

	if ($file['error'] > 0)
		{
		$this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_ERROR_UPLOAD', $file['error']), 'error');
		return false;
		}

	if ($file['size'] < 20)
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_UPLOAD_EMPTY_FILE'), 'error');
		return false;
		}

	if ($file['size'] > 2097152)
		{
		$this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_MAX_SIZE_X_MB',2), 'error');
		return false;
		}

	$fileinfo = finfo_open(FILEINFO_MIME_TYPE);
	if ($fileinfo)
		$filetype = finfo_file($fileinfo, $file['tmp_name']);
	else
		$filetype = $file['type'];
	$file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
	LARP_trace::trace("check_csv: filetype = $filetype, file_ext = $file_ext");
	$allowed_types = array('text/csv', 'application/csv', 'text/plain', 'text/tab-separated-values');
	$allowed_extensions = array('csv', 'txt', 'tsv');
	if (!in_array($filetype, $allowed_types) || !in_array($file_ext, $allowed_extensions))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_PRICE_IMPORT_FILE_TYPE_INVALID')."<br>".$file['name']." = $filetype, .$file_ext", 'error');
		return false;
		}

	$date_format = LARP_admin::getPersistentFilterState('filter_imp_date',10,'int');
	$currency_format = LARP_admin::getPersistentFilterState('filter_imp_currency',0,'int');
	LARP_trace::trace("check_csv: file type OK, currency_format = $currency_format, date_format = $date_format");
		
// get the first line of the file to determine if it's csv or tsv

	$f = fopen($file['tmp_name'], 'r');
	$first_line = fgets($f);
	fclose($f);
	if (strstr($first_line,"\t"))
		$field_delimiter = "\t";
	else
		$field_delimiter = ",";

// get the file as an array of arrays

	$handle = fopen($file['tmp_name'], "r");
	if (fread($handle, 3) !== "\xEF\xBB\xBF")		// skip the UTF-8 BOM, if there is one
		rewind($handle);
	while (($line = fgetcsv($handle, 0, $field_delimiter, '"', '')) !== false)
	    $rows[] = $line;
	fclose($handle);

	LARP_trace::trace("check_csv - first 3 rows before checks: ".print_r(array_slice($rows, 0, 3), true));

	if (empty($rows))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_UPLOAD_EMPTY_FILE'), 'error');
		return false;
		}
	
// Validate

	$date_format = LARP_admin::getPersistentFilterState('filter_imp_date',10,'int');
	$currency_format = LARP_admin::getPersistentFilterState('filter_imp_currency',0,'int');
	$header_row = $rows[0];
	$count_cols = count($header_row);
	$count_rows = count($rows);
	
	if ($count_rows > IMPORT_MAX_ROWS)
		{
		$this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_UPLOAD_MAX_ROWS', $count_rows, IMPORT_MAX_ROWS), 'error');
		return false;
		}
	
	if ($count_rows < 2)
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_UPLOAD_EMPTY_FILE'), 'error');
		return false;
		}

	if ($count_cols < 6)
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_UPLOAD_INVALID_HEADER').' (1)', 'error');
		return false;
		}

// check the headings

	$headings = array(IMPORT_HEADING_UNIT, IMPORT_HEADING_PUBLISHED, IMPORT_HEADING_DATE_FROM, IMPORT_HEADING_DATE_TO, IMPORT_HEADING_PRICE, IMPORT_HEADING_DISCOUNTABLE, IMPORT_HEADING_UNIT_NAME);
	$i = 0;
	foreach ($headings as $heading)
		if (trim($header_row[$i++]) != $heading)
			{
			LARP_trace::trace("Headings check fail at index ".($i - 1).' ['.$header_row[$i - 1]."] != [$heading]");
			$error_msg = Text::_('COM_RENTALOTPLUS_UPLOAD_INVALID_HEADER').' ['.implode(', ',$header_row).']';
			$this->app->enqueueMessage($error_msg, 'error');
			return false;
			}

// the tariff prices are optional: either both columns or none

	$with_tariffs = false;
	if (($count_cols > IMPORT_COLUMN_PRICE_1) && (trim($header_row[IMPORT_COLUMN_PRICE_1]) != IMPORT_HEADING_COMMENT))
		{
		if ((trim($header_row[IMPORT_COLUMN_PRICE_1]) != IMPORT_HEADING_PRICE_1)
		 || !isset($header_row[IMPORT_COLUMN_PRICE_2]) || (trim($header_row[IMPORT_COLUMN_PRICE_2]) != IMPORT_HEADING_PRICE_2))
			{
			$error_msg = Text::_('COM_RENTALOTPLUS_UPLOAD_INVALID_HEADER').' ['.implode(', ',$header_row).']';
			$this->app->enqueueMessage($error_msg, 'error');
			return false;
			}
		$with_tariffs = true;
		LARP_Util::tariffs_in_use();		// makes sure that the tariff columns exist
		}

// the comment is optional and always the last column

	$comment_column = $count_cols - 1;
	if (trim($header_row[$comment_column]) != IMPORT_HEADING_COMMENT)
		$comment_column = false;

// check the data and format the dates and prices

	$errors = array();
	for ($i = 1; $i < $count_rows; $i++)
		{
 		$row = $rows[$i];
		if (empty($row[IMPORT_COLUMN_DATE_FROM]))
			$errors[] = Text::_('COM_RENTALOTPLUS_ERROR_BLANK').' ('.IMPORT_HEADING_DATE_FROM.')';
		if (empty($row[IMPORT_COLUMN_DATE_TO]))
			$errors[] = Text::_('COM_RENTALOTPLUS_ERROR_BLANK').' ('.IMPORT_HEADING_DATE_TO.')';
		if ($row[IMPORT_COLUMN_PRICE] == '')
			$errors[] = Text::_('COM_RENTALOTPLUS_ERROR_BLANK').' ('.IMPORT_HEADING_PRICE.')';
		if (!empty($errors))
			break;
 		
		$unit_id = $row[IMPORT_COLUMN_UNIT];
		if ((!LARP_Util::is_posint($unit_id, false)) || ($unit_id == 0) || !array_key_exists($unit_id, $unit_list))
			$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_UNIT_ID')." ($unit_id)";

		if (($row[IMPORT_COLUMN_PUBLISHED] !== '0') && ($row[IMPORT_COLUMN_PUBLISHED] !=='1'))
			$errors[] = Text::_('COM_RENTALOTPLUS_UPLOAD_INVALID_CHECK').' ('.IMPORT_HEADING_PUBLISHED.')';
		
		if (($row[IMPORT_COLUMN_DISCOUNTABLE] !== '0') && ($row[IMPORT_COLUMN_DISCOUNTABLE] !=='1'))
			$errors[] = Text::_('COM_RENTALOTPLUS_UPLOAD_INVALID_CHECK').' ('.IMPORT_HEADING_DISCOUNTABLE.')';
		
		$price = LARP_Util::unformat_money($row[IMPORT_COLUMN_PRICE], $currency_format);
		if (!LARP_Util::is_number($price, false))
			$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_PRICE').' ('.$row[IMPORT_COLUMN_PRICE].')';
				
		if ($with_tariffs)
			foreach (array(IMPORT_COLUMN_PRICE_1 => IMPORT_HEADING_PRICE_1, IMPORT_COLUMN_PRICE_2 => IMPORT_HEADING_PRICE_2) as $column => $heading)
				{
				$tariff = trim((string) ($row[$column] ?? ''));		// empty = 0 = the standard price is used
				$tariff = ($tariff === '') ? 0 : LARP_Util::unformat_money($tariff, $currency_format);
				if (!LARP_Util::is_number($tariff, false))
					$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_PRICE').' ('.$heading.': '.$row[$column].')';
				}

		$date_from = LARP_Util::parse_date($row[IMPORT_COLUMN_DATE_FROM], $date_format);
		$date_to = LARP_Util::parse_date($row[IMPORT_COLUMN_DATE_TO], $date_format);
		if (!LARP_Util::validDate($date_from) || !LARP_Util::validDate($date_to))
			$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_DATE').' ('.Text::sprintf('COM_RENTALOTPLUS_EXPECTED_FORMAT', LARP_Util::format_date(date('Y-m-3'), $date_format)).')';
		
		$unix_date_from = strtotime($date_from);
		$unix_date_to = strtotime($date_to);
		if ($unix_date_from >= $unix_date_to)
			$errors[] = Text::_('COM_RENTALOTPLUS_ARRIVAL_BEFORE_DEPARTURE');

		if (!empty($errors))
			break;

		// if we pass all validation checks, modify the data row
		$rows[$i][IMPORT_COLUMN_UNIT_NAME] = '';     // Remove because accented names have been known to corrupt the session
		$rows[$i][IMPORT_COLUMN_DATE_FROM] = LARP_Util::parse_date($row[IMPORT_COLUMN_DATE_FROM], $date_format);
		$rows[$i][IMPORT_COLUMN_DATE_TO] = LARP_Util::parse_date($row[IMPORT_COLUMN_DATE_TO], $date_format);
		$rows[$i][IMPORT_COLUMN_PRICE] = LARP_Util::unformat_money($row[IMPORT_COLUMN_PRICE], $currency_format);
		if ($with_tariffs)
			foreach (array(IMPORT_COLUMN_PRICE_1, IMPORT_COLUMN_PRICE_2) as $column)
				{
				$tariff = trim((string) ($row[$column] ?? ''));
				$rows[$i][$column] = ($tariff === '') ? 0 : LARP_Util::unformat_money($tariff, $currency_format);
				}
		if ($comment_column !== false)
			{
			$comment = trim((string) ($row[$comment_column] ?? ''));
			if (!mb_check_encoding($comment, 'UTF-8'))				// e.g. saved by Excel as "CSV", not as "CSV UTF-8"
				$comment = mb_convert_encoding($comment, 'UTF-8', 'Windows-1252');
			$rows[$i][$comment_column] = mb_substr($comment, 0, 255);
			}
		}
		
	if (!empty($errors))
		{
        $invalid_row_msg = Text::sprintf('COM_RENTALOTPLUS_UPLOAD_INVALID_DATA', $i+1).' ['.implode(', ',$row).']<br>'.implode('<br>',$errors);
		$this->app->enqueueMessage($invalid_row_msg, 'error');
		LARP_trace::trace("CSV check failed on row $i \n".implode("\n",$errors));
		return false;
		}

	LARP_trace::trace("check_csv - first 3 rows after checks: ".print_r(array_slice($rows, 0, 3), true));

// Make sure that there are no overlapping dates
// Date_To (row n) must be <= Date_From (row n+1)
// The logic here assumes dates are in ascending order per unit - we capture the first and last date for each unit
	
	$unit_id = $rows[1][IMPORT_COLUMN_UNIT];
	$summary = array();
	$summary[$unit_id]['date_from'] = $rows[1][IMPORT_COLUMN_DATE_FROM];
	$summary[$unit_id]['date_to'] = $rows[1][IMPORT_COLUMN_DATE_TO];
	$summary[$unit_id]['delete_count'] = 0;
	$summary[$unit_id]['insert_count'] = 1;
	
	for ($i = 1; $i < $count_rows-1; $i++)		                                    // don't check the last row
		{
		if ($rows[$i][IMPORT_COLUMN_UNIT] == $rows[$i+1][IMPORT_COLUMN_UNIT])		// if same unit, check for price overlap
			{
			$summary[$unit_id]['date_to'] = $rows[$i+1][IMPORT_COLUMN_DATE_TO];
			if ($rows[$i][IMPORT_COLUMN_DATE_TO] > $rows[$i+1][IMPORT_COLUMN_DATE_FROM])
				{
				$row1_details = ($i + 1).' ('.$rows[$i][IMPORT_COLUMN_DATE_FROM].' - '.$rows[$i][IMPORT_COLUMN_DATE_TO].')';
				$row2_details = ($i + 2).' ('.$rows[$i+1][IMPORT_COLUMN_DATE_FROM].' - '.$rows[$i+1][IMPORT_COLUMN_DATE_TO].')';
				$this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_UPLOAD_PRICE_OVERLAP', $row1_details, $row2_details), 'error');
				return false;
				}
			$summary[$unit_id]['insert_count'] ++;
			}
		else
			{
			$unit_id = $rows[$i+1][IMPORT_COLUMN_UNIT];
			$summary[$unit_id]['date_from'] = $rows[$i+1][IMPORT_COLUMN_DATE_FROM];
			$summary[$unit_id]['date_to'] = $rows[$i+1][IMPORT_COLUMN_DATE_TO];
			$summary[$unit_id]['insert_count'] = 1;			
			}
		}
		
// All ok so ready to read the database and get number of deletion rows per unit
// A price is replaced if it overlaps the imported period. Date_To is the departure day, so a price that starts on the last
// Date_To (or ends on the first Date_From) only adjoins the period and must be kept. upload_csv() uses the same condition.

	foreach ($summary as $unit_id => $unit_summary)
		{
		$quoted_unit_id = $this->_db->Quote($unit_id);
		$quoted_sql_date_from = $this->_db->Quote($unit_summary['date_from']);
		$quoted_sql_date_to = $this->_db->Quote($unit_summary['date_to']);
		$query = "SELECT COUNT(*) FROM `#__rentalot_plus_prices` WHERE `unit_id` = $quoted_unit_id
			AND `date_from` < $quoted_sql_date_to AND `date_to` > $quoted_sql_date_from";
		$total = $this->ladb_loadResult($query);
		if ($total === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		LARP_trace::trace("Delete query: $query \n - returned $total");
		$summary[$unit_id]['delete_count'] = $total;
		}

	LARP_trace::trace("summary: ".print_r($summary,true));	

// Store the parsed file data and summary array in the session and pass it back to the controller

	$import_data = new stdclass();
	$import_data->rows = $rows;
	$import_data->summary = $summary;
	$import_data->with_tariffs = $with_tariffs;
	$import_data->comment_column = $comment_column;
	$this->app->setUserState(LARP_COMPONENT."price_import", $import_data);
	LARP_trace::trace("CSV check complete");
	return $import_data;
}

//-------------------------------------------------------------------------------
// Upload $data into the prices table
//
function upload_csv()
{
	$data = $this->app->getUserState(LARP_COMPONENT."price_import");
	if ($data === null)
		{
		$this->app->enqueueMessage(Text::_('JINVALID_TOKEN'), 'error');
		return;
		}
	LARP_trace::trace("\n---- upload_csv() ----\n");

// delete the overlapped prices

	$deleted=0;
	foreach ($data->summary as $unit_id => $unit_summary)
		if ($unit_summary['delete_count'] > 0)				// Deletions for this unit?
			{
			$quoted_unit_id = $this->_db->Quote($unit_id);
			$quoted_sql_date_from = $this->_db->Quote($unit_summary['date_from']);
			$quoted_sql_date_to = $this->_db->Quote($unit_summary['date_to']);
			$query = "DELETE FROM `#__rentalot_plus_prices` WHERE `unit_id` = $quoted_unit_id
			AND `date_from` < $quoted_sql_date_to AND `date_to` > $quoted_sql_date_from";
			LARP_trace::trace($query);
			$result = $this->ladb_execute($query);
			if ($result === false)
				{
				$this->app->enqueueMessage("$query - ".$this->ladb_error_text, 'error');
				return false;
				}
			$deleted += $this->db->getAffectedRows();
			}
		
	LARP_trace::trace(" - Deleted $deleted rows");
	if ($deleted > 0)
		$this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_UPLOAD_PRICE_DELETED', $deleted));
	
// insert the new prices, 500 entries per query (default MySQL setting is 8Mb for bulk inserts)
	
	$with_tariffs = !empty($data->with_tariffs);
	$comment_column = $data->comment_column ?? false;		// false if the file has no comments
	$query_base = "Insert into `#__rentalot_plus_prices` (`published`, `unit_id`, `date_from`, `date_to`, `advertised_price`, `discountable`".
		($with_tariffs ? ", `advertised_price_1`, `advertised_price_2`" : "").
		(($comment_column !== false) ? ", `comment`" : "").") VALUES \n";
	$inserted = 0;
	$query = '';
	$count_rows = count($data->rows);
	$counter = 1;						
	for ($i = 1; $i < $count_rows; $i++)					// omit the header row
		{
 		$row = $data->rows[$i];
		if ($query == '')
			$query = $query_base;
		else
			$query .= ",\n";
		$query .= "(".$this->_db->Quote($row[IMPORT_COLUMN_PUBLISHED]).", ".
			$this->_db->Quote($row[IMPORT_COLUMN_UNIT]).", ".
			$this->_db->Quote($row[IMPORT_COLUMN_DATE_FROM]).", ".
			$this->_db->Quote($row[IMPORT_COLUMN_DATE_TO]).", ".
			$this->_db->Quote($row[IMPORT_COLUMN_PRICE]).", ".
			$this->_db->Quote($row[IMPORT_COLUMN_DISCOUNTABLE]).
			($with_tariffs ? ", ".$this->_db->Quote($row[IMPORT_COLUMN_PRICE_1]).", ".$this->_db->Quote($row[IMPORT_COLUMN_PRICE_2]) : "").
			(($comment_column !== false) ? ", ".$this->_db->Quote($row[$comment_column]) : "").")";
		if (($counter % 500) == 0)
			{
			$query .= ';';									// terminate current query and run it
			LARP_trace::trace($query);
			$result = $this->ladb_execute($query);
			if ($result === false)
				{
				LARP_trace::trace("Insert failed: ".$this->ladb_error_text);
				$this->app->enqueueMessage($this->ladb_error_text, 'error');
				$query = '';
				break;
				}
			$inserted += $this->db->getAffectedRows();
			$query = '';									// start a new query
			}
		$counter++;
		}

// run the last query

	if ($query != '')
		{
		$query .= ';';
		LARP_trace::trace($query);
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
			LARP_trace::trace("Insert failed: ".$this->ladb_error_text);
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			}
		$inserted += $this->db->getAffectedRows();
		}
	LARP_trace::trace(" - Inserted $inserted rows");

	if ($inserted > 0)	
		$this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_PRICE_IMPORTED', $inserted));
	if (($deleted == 0) && ($inserted == 0))
		$this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_PRICE_NO_CHANGE', $inserted));
}

}