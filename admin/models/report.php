<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Pagination\Pagination;

class RentalotplusModelReport extends LARP_model
{
var $app = null;
var $list_data = null;
var $chart_data = null;
var $total_data = null;
var $pagination = null;
var $booking_count = 0;
var $limit;
var $limitstart;

//-------------------------------------------------------------------------------
// Get the filter states and construct the where clause
// $stats is true if called by the stats chart
//
// SQL for the report filter "bookings / enquiries / all" (alias B for the bookings table):
// 0 = bookings (reserved, booked, completed), 1 = enquiries, 2 = bookings and enquiries
// $filter_name: every report that offers the filter keeps its own selection
//
function enquiry_filter_sql($filter_name = 'report_filter_enq', $default = 2)
{
	$mode = LARP_admin::getPersistentFilterState($filter_name, $default, 'int');
	if ($mode == 0)
		return " AND B.`state` IN (".STATE_PROVISIONAL.", ".STATE_BOOKED.", ".STATE_COMPLETED.")";
	if ($mode == 1)
		return " AND B.`state` = ".STATE_ENQUIRIES;
	return " AND B.`state` IN (".STATE_PROVISIONAL.", ".STATE_BOOKED.", ".STATE_COMPLETED.", ".STATE_ENQUIRIES.")";		// never cancelled bookings or blocked days
}

//--------------------------------------------------------------------
function make_filters($min_days=0, $stats=false)
{
// get the pagination states

  	$this->limit = $this->app->get('list_limit');
	$this->limitstart = $this->app->getUserStateFromRequest('com_rentalotplus.report_limitstart', 'limitstart', 0, 'int');
	$this->limitstart = ($this->limit != 0 ? (floor($this->limitstart / $this->limit) * $this->limit) : 0); // In case limit has been changed
        
// get the filter states

    $default_start     = date('Y-m-d', strtotime('-6 month'));
    $default_start     = LARP_Util::format_date($default_start, $this->config_data->admin_date_format_input);
    $default_end       = date('Y-m-d', strtotime('+6 month'));
    $default_end       = LARP_Util::format_date($default_end, $this->config_data->admin_date_format_input);
    $filter_start_date = LARP_admin::getPersistentFilterState('report_start_date',$default_start,'string');
    $filter_start_date = LARP_Util::parse_date($filter_start_date, $this->config_data->admin_date_format_input);
    $filter_end_date   = LARP_admin::getPersistentFilterState('report_end_date',$default_end,'string');
    $filter_end_date   = LARP_Util::parse_date($filter_end_date, $this->config_data->admin_date_format_input);
	$filter_unit       = LARP_admin::getPersistentFilterState('report_filter_unit',0,'int');

// if the dates are zero, do not filter by date

    if (!empty($filter_start_date) || !empty($filter_end_date))
        {
        if (!LARP_Util::validDate($filter_start_date))
            {
            $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_START_DATE'), 'error');
            return false;
            }
        if (!LARP_Util::validDate($filter_end_date))
            {
            $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_END_DATE'), 'error');
            return false;
            }
        if ($min_days != 0)
            {
            $start = strtotime($filter_start_date);
            $end = strtotime($filter_end_date);
            $this->days_between = round(abs($end - $start) / 86400);
            if ($this->days_between + 1 < $min_days)			// the last day counts, so 1 to 30 November is 30 days
                {
                $this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_DATE_RANGE_AT_LEAST_X_DAYS',$min_days), 'error');
                return false;
                }
            }
       	$query_where = ' WHERE DATE(`date_to`) >= '.$this->_db->Quote($filter_start_date).' AND DATE(`date_from`) <= '.$this->_db->Quote($filter_end_date);
        }
    else
        $query_where = ' WHERE 1';

// if the filter_unit is zero, do not filter by unit

    if ($filter_unit != 0)
    	$query_where .= " AND `unit_id` = ".$this->_db->Quote($filter_unit);
        
// check we have some data

    if ($stats)
        {
        $query_where = str_replace('date_from', 'date', $query_where);
        $query_where = str_replace('date_to', 'date', $query_where);
        $query = "SELECT count(*) FROM `#__rentalot_plus_stats` ".$query_where;
        }
    else
        $query = "SELECT count(*) FROM `#__rentalot_plus_bookings` ".$query_where;
	$this->booking_count = $this->ladb_loadResult($query);
    LARP_trace::trace("Data check query: $query \n - returned: ".$this->booking_count);
    if ($this->booking_count == 0)
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_NO_DATA_SELECTION'), 'notice');
		return false;
		}
    return $query_where;
}

//--------------------------------------------------------------------
// Get the information for the housekeeping report (for example for the cleaning team)
// - bookings that are provisional or booked, with the number of people (adults, children and babies) and the quantity of every extra that is marked "show in report"
// - report filters: report_filter_guest (1 = with name and phone, 0 = without), report_filter_notes (0 = none, 1 = booking notes, 2-6 = text field 1-5)
//
var $extras_columns = array();

function housekeeping($paginate=true)
{
    $common_where = $this->make_filters();
    if ($common_where === false)
        return false;

	LARP_Util::ensure_extra_report_column();
	$notes_mode = LARP_admin::getPersistentFilterState('report_filter_notes', 0, 'int');
	$notes_columns = array(1 => 'comments', 2 => 'udf1', 3 => 'udf2', 4 => 'udf3', 5 => 'udf4', 6 => 'udf5');
	$notes_sql = isset($notes_columns[$notes_mode]) ? "B.`".$notes_columns[$notes_mode]."`" : "''";

	$query_count = "SELECT count(*) ";
	$query_cols  = "SELECT B.`id`, B.`booking_ref`, B.`state`,
		CONCAT(DATE_FORMAT(B.`date_from`, '%d.%m.'), '-', DATE_FORMAT(B.`date_to`, '%d.%m.')) AS `dates`,
		B.`num_periods`, B.`num_adults` + B.`num_children` + B.`num_babies` AS `num_people`,
		B.`forenames`, B.`surname`, B.`phone_mobile`, ".$notes_sql." AS `notes` ";
	$query_from  = "FROM `#__rentalot_plus_bookings` AS B";
	$query_where = $common_where." AND B.`state` IN (".STATE_PROVISIONAL.", ".STATE_BOOKED.", ".STATE_INACTIVE.")";	// cancelled bookings are listed too
	$query_order = " ORDER BY B.`date_from`";

// get the total row count

	$total = $this->ladb_loadResult($query_count.$query_from.$query_where);
	if ($total === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text,'error');
		return false;
		}

	if ($this->limitstart > $total)
		$this->limitstart = 0;

	$this->pagination = new Pagination($total, $this->limitstart, $this->limit);

// get the data

	$main_query = $query_cols.$query_from.$query_where.$query_order;
    LARP_trace::trace("Housekeeping report main query: $main_query");
    if ($paginate)
    	$this->list_data = $this->ladb_loadObjectList($main_query, $this->limitstart, $this->limit);
    else
    	$this->list_data = $this->ladb_loadObjectList($main_query);
	if ($this->list_data === false)
        {
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
        }

// the extras that are columns of the report, and their quantities for the bookings in the list

$this->extras_columns = $this->ladb_loadObjectList("SELECT `id`, `extra_name`, `show_in_report` AS `report_mode` FROM `#__rentalot_plus_extras` WHERE `show_in_report` > 0 ORDER BY `ordering`, `id`");
	if ($this->extras_columns === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}

	foreach ($this->list_data as $row)
		$row->extra_quantity = array();
	if ($this->extras_columns && $this->list_data)
		{
		$booking_ids = array();
		foreach ($this->list_data as $row)
			$booking_ids[] = (int) $row->id;
		$extra_ids = array();
		foreach ($this->extras_columns as $extra)
			$extra_ids[] = (int) $extra->id;
		$quantities = $this->ladb_loadObjectList("SELECT `booking_id`, `extra_id`, `quantity` FROM `#__rentalot_plus_bookingextras`
			WHERE `quantity` > 0 AND `booking_id` IN (".implode(',', $booking_ids).") AND `extra_id` IN (".implode(',', $extra_ids).")");
		if ($quantities === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		$by_booking = array();
		foreach ($quantities as $q)
			$by_booking[(int) $q->booking_id][(int) $q->extra_id] = (int) $q->quantity;
		foreach ($this->list_data as $row)
			if (isset($by_booking[(int) $row->id]))
				$row->extra_quantity = $by_booking[(int) $row->id];
		}

	return true;
}

//--------------------------------------------------------------------
// Tourist tax is passed on to the local authority, so it is not revenue.
// Some extras are used to charge it. This is the SQL for their total in booking B.
//
static function ttax_extras_sql()
{
	return "IFNULL((SELECT SUM(X.`total_price`) FROM `#__rentalot_plus_bookingextras` AS X, `#__rentalot_plus_extras` AS Y
		WHERE X.`extra_id` = Y.`id` AND Y.`is_tourist_tax` = 1 AND X.`booking_id` = B.`id`), 0)";
}

//--------------------------------------------------------------------
// The amounts of one booking for the financial report, in the base currency
//
static function financial_amounts($row)
{
	$rate = empty($row->currency_rate) ? 1 : $row->currency_rate;		// shouldn't be zero but just in case
	$a = array();
	$a['base'] = $row->base_price / $rate;
	$a['discount'] = $row->discount / $rate;
	$a['extras'] = ($row->extras_price - $row->ttax_extras) / $rate;
	$a['tourist_tax'] = ($row->tourist_tax + $row->ttax_extras) / $rate;
	$a['deposit'] = $row->security_price / $rate;
	$a['total'] = $a['base'] + $a['extras'] + $a['tourist_tax'] + $a['deposit'];
	$a['received'] = 0;
	$a['returned'] = 0;
	$a['due_in'] = 0;
	$a['due_out'] = 0;
	for ($i = 1; $i <= 4; $i++)
		$a[$row->{'payment'.$i.'_paid'} ? 'received' : 'due_in'] += $row->{'payment'.$i.'_amount'} / $rate;
	$a[$row->deposit_returned ? 'returned' : 'due_out'] = $row->deposit_return_amount / $rate;
	$a['profit'] = $a['total'] - $a['tourist_tax'] - $row->deposit_return_amount / $rate;
	return $a;
}

//--------------------------------------------------------------------	
// Get the information for the Financial Report
//
function financial_report($paginate=true)
{
   	$common_where = $this->make_filters();
    if ($common_where === false)
        return false;
	$query_count = "Select count(*) ";
	$query_cols  = "Select B.`id`, B.`date_from`, B.`date_to`, B.`state`, B.`forenames`, B.`salutation`, B.`surname`, 
		B.`currency`, B.`currency_rate`, B.`base_price`, B.`extras_price`, B.`security_price`, B.`payment1_paid`, 
		B.`payment1_amount`, B.`payment2_paid`, B.`payment2_amount`, B.`payment3_paid`, B.`payment3_amount`, 
		B.`payment4_paid`, B.`payment4_amount`, B.`deposit_return_amount`, B.`deposit_returned`, B.`discount`,
		B.`tourist_tax`, ".self::ttax_extras_sql()." AS `ttax_extras`, U.`unit_name` ";
	$query_from  = "From `#__rentalot_plus_bookings` as B, `#__rentalot_plus_units` as U ";	
    $query_where = $common_where;
	$query_where .= " AND B.`unit_id` = U.`id`  and B.state IN (".STATE_PROVISIONAL.", ".STATE_BOOKED.", ".STATE_COMPLETED.") ";  // nur Reservierte und gebuchte     2 = storniert ;
	$query_order = " Order By B.`date_from`";

// get the total row count

	$count_query = $query_count.$query_from.$query_where;
	$total = $this->ladb_loadResult($count_query);
	if ($total === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text,'error');
		return false;
		}
	if ($this->limitstart > $total)
		$this->limitstart = 0;
	$this->pagination = new Pagination($total, $this->limitstart, $this->limit);

// Get the data

	$main_query = $query_cols.$query_from.$query_where.$query_order;
    LARP_trace::trace("Financial report main query: $main_query");
    if ($paginate)
    	$this->list_data = $this->ladb_loadObjectList($main_query, $this->limitstart, $this->limit);
    else
    	$this->list_data = $this->ladb_loadObjectList($main_query);
	if ($this->list_data === false)
        {
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
        }

// the totals are for all the bookings in the selection, not only for the page that is shown

	$all_rows = $this->list_data;
	if ($paginate && ($total > count($this->list_data)))
		$all_rows = $this->ladb_loadObjectList($main_query);
	if ($all_rows === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}
	$this->total_data = array('nights' => 0);
	foreach ($all_rows as $row)
		{
		$this->total_data['nights'] += LARP_Util::number_of_nights($row->date_to, $row->date_from);
		foreach (self::financial_amounts($row) as $key => $amount)
			$this->total_data[$key] = ($this->total_data[$key] ?? 0) + $amount;
		}
	return true;
}

//--------------------------------------------------------------------	
// Format and export the financial report as a tab delimited file
//
function financial_export($base_currency_code, $base_currency_format)
{
	if ($this->config_data->export_format == 0)
		{
		$file_name = 'RP_CSV_Financial_Report.csv';
		$delim = ",";
		}
	else
		{
		$file_name = 'RP_TSV_Financial_Report.tsv';
		$delim = "\t";
		}

// Headings

	$output = Text::_('COM_RENTALOTPLUS_ARRIVAL').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_DEPARTURE').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_STATE').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_UNIT').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_NAME').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_CUR_RATE').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_BASE').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_DISCOUNT').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_EXTRAS').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_TOURIST_TAX').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_DEPOSIT').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_TOTAL').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_RECEIVED').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_RETURNED').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_DUE_IN').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_DUE_OUT').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_PROFIT')."\n";

// Loop through the data

	$bookingState = LARP_admin::bookingState();
	foreach ($this->list_data as $row)
		{
		$state = $bookingState[$row->state];
		if (strcmp($row->currency,$base_currency_code) == 0)
			$currency = $row->currency;
		else
			$currency = $row->currency.'/'.$row->currency_rate;
		$output .= '"'.$row->date_from.'"'.$delim;
		$output .= '"'.$row->date_to.'"'.$delim;
		$output .= '"'.$state.'"'.$delim;
		$output .= '"'.$row->unit_name.'"'.$delim;
		$name = LARP_Util::full_name($row->salutation, $row->forenames, $row->surname);
		$output .= '"'.$name.'"'.$delim;
		$output .= '"'.$currency.'"'.$delim;
		$amounts = array();
		foreach (self::financial_amounts($row) as $amount)
			$amounts[] = '"'.LARP_Util::format_money($amount, $base_currency_format).'"';
		$output .= implode($delim, $amounts)."\n";
		}
	LARP_admin::file_download($output, $file_name, 'text/plain');
	exit;
}

//--------------------------------------------------------------------	
// Get the script for the Financial Bar Chart
//
function financial_bar()
{
   	$common_where = $this->make_filters();
    if ($common_where === false)
        return false;

// a booking counts in the year of its arrival, so a stay that began before the selected period is not included

	$start_date = LARP_Util::parse_date(LARP_admin::getPersistentFilterState('report_start_date', '', 'string'), $this->config_data->admin_date_format_input);
	if (!empty($start_date))
		$common_where .= ' AND DATE(`date_from`) >= '.$this->_db->Quote($start_date);
    $common_where .= " AND B.`state` != ".STATE_INACTIVE." AND B.`state` != ".STATE_ENQUIRIES." AND B.`state` != ".STATE_BLOCKED;

// with several units, every unit that has bookings gets its own bar in each year

	$units = $this->ladb_loadObjectList("SELECT U.`id`, U.`unit_name` FROM `#__rentalot_plus_units` AS U
		WHERE U.`id` IN (SELECT B.`unit_id` FROM `#__rentalot_plus_bookings` AS B ".$common_where.") ORDER BY U.`ordering`, U.`id`");
	if ($units === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text,'error');
		return false;
		}
	if (empty($units))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_NO_DATA_SELECTION'), 'notice');
		return false;
		}
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/plotalot.php';
	$plot_info = new stdclass();
	$plot_info->id = 1;
	$plot_info->back_colour = '';
	$plot_info->chart_type = CHART_TYPE_BAR_H_STACK;
	$plot_info->num_plots = 1;
	$plot_info->legend_type = LEGEND_NONE;
	$plot_info->y_start = 0;
	$plot_info->y_format = FORMAT_NONE;
	$plot_info->y_labels = 10;
	$plot_info->extra_parms = ",bar:{groupWidth:'85%'},chartArea:{left:'15%',top:'10%',width:'85%',height:'70%'}";

// count the years and set the chart size

	$query_count = "SELECT COUNT(DISTINCT(YEAR(date_from))) FROM `#__rentalot_plus_bookings` AS B ".$common_where;
	$number_of_years = $this->ladb_loadResult($query_count);
	if ($number_of_years === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text,'error');
		return false;
		}
	$plot_info->y_size = 50 + ($number_of_years * 50);	// 50 pixels per year plus 50 for the axis
	$plot_info->x_size = 0;								// width will be the size of the container

// Build the queries for Plotalot, one for each series

	$query_cols  = "Select date_format(B.`date_from`, '%Y') as Yr, 
					truncate(sum((B.base_price+B.extras_price-".self::ttax_extras_sql()."+B.security_price-B.deposit_return_amount)/B.currency_rate), 2) as Profit";
	$query_from  = " From `#__rentalot_plus_bookings` as B";
	$query_group = " group by date_format(B.date_from, '%Y')";
	$query_order = " order by date_format(B.date_from, '%Y') asc";
	$plot_info->plot_array = array();
	$num_units = count($units);
	if (($num_units > 1) && ($num_units <= CHART_MAX_PLOTS))
		{
		$colours = array('7C78FF', 'F28E2B', '3BA272', 'E15759', '4BB5C1', 'B07AA1', 'EDC948', '9C755F');
		$area_height = $number_of_years * (($num_units * 26) + 24);
		$plot_info->chart_type = CHART_TYPE_BAR_H_GROUP;
		$plot_info->chart_option = 1;					// sort the years, because the first unit may not have bookings in every year
		$plot_info->num_plots = $num_units;
		$plot_info->legend_type = LEGEND_BOTTOM;
		$plot_info->y_size = $area_height + 90;			// plus the axis and the legend
		$plot_info->extra_parms = ",bar:{groupWidth:'85%'},chartArea:{left:'10%',top:10,width:'85%',height:".$area_height."}";
		foreach ($units as $i => $unit)
			{
			$plot_info->plot_array[$i]['enable'] = 1;
			$plot_info->plot_array[$i]['legend'] = $unit->unit_name;
			$plot_info->plot_array[$i]['colour'] = $colours[$i] ?? '';
			$plot_info->plot_array[$i]['query'] = $query_cols.$query_from.$common_where." AND B.`unit_id` = ".((int) $unit->id).$query_group.$query_order;
			}
		}
	else
		{
		$plot_info->plot_array[0]['enable'] = 1;
		$plot_info->plot_array[0]['colour'] = '7C78FF';
		$plot_info->plot_array[0]['query'] = $query_cols.$query_from.$common_where.$query_group.$query_order;
		}
	$plotalot = new Plotalot;
	$this->chart_data = $plotalot->drawChart($plot_info);
	if ($this->chart_data == '')
        {
		$this->app->enqueueMessage($plotalot->error,'error');
		return false;
        }
	return true;
}

//-------------------------------------------------------------------------------
// Get the information for the Payments Due Report
//
function payments_due()
{
// all open payments are shown, whatever the date: only the unit filter applies
	$filter_unit = LARP_admin::getPersistentFilterState('report_filter_unit', 0, 'int');
	$common_where = ' where state != '.STATE_BLOCKED.' ';
	if ($filter_unit > 0)
		$common_where .= ' and unit_id = '.((int) $filter_unit).' ';
	$query_count = "Select count(*)";
	$query_cols = "Select B.*, U.unit_name";
$query_from = " FROM 
        (SELECT id, state, currency, currency_rate, unit_id, date_from, forenames, salutation, surname, payment1_due as payment_due, payment1_amount as amount
            from `#__rentalot_plus_bookings` 
            $common_where AND (payment1_paid = 0 AND payment1_amount > 0 and state != ".STATE_ENQUIRIES." AND state != ".STATE_INACTIVE." AND state != ".STATE_COMPLETED.")
         UNION (SELECT id, state, currency, currency_rate, unit_id, date_from, forenames, salutation, surname, payment2_due as payment_due, payment2_amount as amount
            from `#__rentalot_plus_bookings` 
            $common_where AND (payment2_paid = 0 AND payment2_amount > 0 and state != ".STATE_ENQUIRIES." AND state !=".STATE_INACTIVE." AND state != ".STATE_COMPLETED."))
         UNION (SELECT id, state, currency, currency_rate, unit_id, date_from, forenames, salutation, surname, payment3_due as payment_due, payment3_amount as amount
            from `#__rentalot_plus_bookings` 
            $common_where AND (payment3_paid = 0 AND payment3_amount > 0 and state != ".STATE_ENQUIRIES." AND state !=".STATE_INACTIVE." AND state != ".STATE_COMPLETED."))
         UNION (SELECT id, state, currency, currency_rate, unit_id, date_from, forenames, salutation, surname, payment4_due as payment_due, payment4_amount as amount
            from `#__rentalot_plus_bookings` 
            $common_where AND (payment4_paid = 0 AND payment4_amount > 0 and state != ".STATE_ENQUIRIES." AND state !=".STATE_INACTIVE." AND state != ".STATE_COMPLETED."))
         Order by payment_due) as B";
	$query_join = " LEFT OUTER JOIN `#__rentalot_plus_units` as U on B.unit_id=U.id";
	
// get the total row count

	$count_query = $query_count.$query_from;
	LARP_trace::trace("Payments due report count query: $count_query");
	$total_rows = $this->ladb_loadResult($count_query);
	if ($total_rows === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text,'error');
		return false;
		}
    if ($total_rows == 0)
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_TEMPLATE_PAYMENT_COMPLETE'), 'notice');
		return false;
		}
  	$this->limit = $this->app->get('list_limit');
	$this->limitstart = $this->app->getUserStateFromRequest('com_rentalotplus.report_limitstart', 'limitstart', 0, 'int');
	$this->limitstart = ($this->limit != 0 ? (floor($this->limitstart / $this->limit) * $this->limit) : 0); // In case limit has been changed
	if ($this->limitstart > $total_rows)
		$this->limitstart = 0;
	$this->pagination = new Pagination($total_rows, $this->limitstart, $this->limit);

// Get the data

	$this->setDbLanguage();
	$main_query = $query_cols.$query_from.$query_join;
    LARP_trace::trace("Payments due report main query: $main_query");
	$this->list_data = $this->ladb_loadObjectList($main_query, $this->limitstart, $this->limit);
	if ($this->list_data === false)
        {
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
        }

// Get the total outstanding
	$total_query = "Select sum(T.total) FROM
	 			(Select B.*, U.unit_name FROM 
					(SELECT id, state, currency, currency_rate, unit_id, date_from, forenames, salutation, surname, payment1_due as payment_due, payment1_amount as amount,
					 	(payment1_amount/currency_rate) as total from `#__rentalot_plus_bookings` 
                        $common_where AND (payment1_paid = 0 AND payment1_amount >0 and state != ".STATE_ENQUIRIES." AND state != ".STATE_INACTIVE.")
					 UNION (SELECT id, state, currency, currency_rate, unit_id, date_from, forenames, salutation, surname, payment2_due as payment_due, payment2_amount as amount,
					 	(payment2_amount/currency_rate) as total from `#__rentalot_plus_bookings` 
                        $common_where AND (payment2_paid = 0 AND payment2_amount >0 and state != ".STATE_ENQUIRIES." AND state !=".STATE_INACTIVE."))
					 UNION (SELECT id, state, currency, currency_rate, unit_id, date_from, forenames, salutation, surname, payment3_due as payment_due, payment3_amount as amount,
					 	(payment3_amount/currency_rate) as total from `#__rentalot_plus_bookings` 
                        $common_where AND (payment3_paid = 0 AND payment3_amount >0 and state != ".STATE_ENQUIRIES." AND state !=".STATE_INACTIVE."))
					 UNION (SELECT id, state, currency, currency_rate, unit_id, date_from, forenames, salutation, surname, payment4_due as payment_due, payment4_amount as amount,
					 	(payment4_amount/currency_rate) as total from `#__rentalot_plus_bookings` 
                        $common_where AND (payment4_paid = 0 AND payment4_amount >0 and state != ".STATE_ENQUIRIES." AND state !=".STATE_INACTIVE."))
					 Order by payment_due) as B
					 LEFT OUTER JOIN `#__rentalot_plus_units` as U on B.unit_id=U.id) as T";
                     
	$this->total_data = $this->ladb_loadResult($total_query);
	if ($this->total_data === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text,'error');
		return false;
		}        
	return true;
}

//--------------------------------------------------------------------	
// Get the information for the Schedule Report
//
function schedule_report($units='')
{
	if (Factory::getApplication()->isClient('administrator'))
		{
		$query_where = $this->make_filters(0);
		if ($query_where === false)
			return false;
		$limit = '';
		}
	else
		{
		$query_where = " WHERE DATE(`date_to`) >= '".date('Y-m-d')."'";
		if (($units != '') && ($units != '0'))
			$query_where .= " AND `unit_id` IN ($units)";
		$limit = ' LIMIT 200';
		}

// We will populate extras_details later

	$query_cols  = "SELECT B.`id`, B.`unit_id`,
				date_format(B.`date_from`,'%a %d %M %Y') as `date_from`, 
				date_format(B.`date_to`,'%a %d %M %Y') as `date_to`, 
				B.`date_from` as `date_from_ymd`, 
				B.`date_to` as `date_to_ymd`,
				current_date() as `today_ymd`,
				B.`num_periods`, B.`state`, B.`forenames`, B.`salutation`, B.`surname`, B.`phone_mobile`, B.`comments`, '' as `extras_details`,
				B.`checkout_details`, B.`num_adults`, B.`num_children`, B.`num_babies`, U.`unit_name`";
	$query_from  = " FROM `#__rentalot_plus_bookings` as B, `#__rentalot_plus_units` as U ";    
    //$query_where .= " AND B.`unit_id` = U.`id` AND `state` != ".STATE_INACTIVE;
    $query_where .= " AND B.`unit_id` = U.`id` AND `state` != ".STATE_INACTIVE." and state != ".STATE_ENQUIRIES." and state != ".STATE_BLOCKED;
	$query_order = " ORDER BY B.`date_from`";
	$this->setDbLanguage();
	$query = $query_cols.$query_from.$query_where.$query_order.$limit;
    LARP_trace::trace("Schedule report query: $query");
	$this->list_data = $this->ladb_loadObjectList($query);
	if ($this->list_data === false)
        {
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
        return false;
        }		
    if (empty($this->list_data))
        return true;

// Get the Booked Extras data for these bookings
// First generate the list of relevant booking-ids

	$booking_id_list = '';
	foreach ($this->list_data as $row)
		$booking_id_list .= $row->id.',';
	$booking_id_list = substr($booking_id_list,0,(strlen($booking_id_list)-1)); // Remove the trailing comma
		
// Get the list of extras for these bookings
    
    $query = "Select B.`booking_id`, E.`extra_name` as name, B.`quantity`".
                " FROM `#__rentalot_plus_extras` as E".
                " RIGHT OUTER JOIN (select * from `#__rentalot_plus_bookingextras`".
                " WHERE `booking_id` IN (".$booking_id_list.")) as B".
                " ON E.`id` = B.`extra_id` ORDER BY B.`booking_id`";
    $extra_list = $this->ladb_loadObjectList($query);
    if ($extra_list === false)
        {
        $this->app->enqueueMessage($this->ladb_error_text, 'error');
        return false;
        }
	
// Re-arrange the extras array indexed by booking ID

	$extra_array = array();
	foreach ($extra_list as $row) 
		{
		if (!isset($extra_array[$row->booking_id]))
			$extra_array[$row->booking_id] = '';
		$extra_array[$row->booking_id] .= $row->quantity.' '.$row->name.'; ';
		}

// Update the main list to show the extras
	
	foreach ($this->list_data as &$row)
		if (isset($extra_array[$row->id]))
			$row->extras_details = $extra_array[$row->id];

// Detect arrivals, staying, departures and same-day turnarounds 

	$last_date_ymd = [];
	foreach ($this->list_data as &$row) 
		{
		$row->flag = 0;
		if (isset($last_date_ymd[$row->unit_id]) && ($last_date_ymd[$row->unit_id] == $row->date_from_ymd))
			$row->flag = 1;		// same day turnaround
		if ($row->date_from_ymd == $row->today_ymd)
			$row->flag = 2; 	// arriving today
		if ($row->date_to_ymd == $row->today_ymd)
			$row->flag = 3; 	// leaving today
		if (($row->date_from_ymd < $row->today_ymd) && ($row->date_to_ymd > $row->today_ymd))
			$row->flag = 4; 	// staying today
		$last_date_ymd[$row->unit_id] = $row->date_to_ymd;
		}
	return true;
}
	
//--------------------------------------------------------------------	
// Format and export the schedule report as a tab delimited file
//
function schedule_export()
{
	if ($this->config_data->export_format == 0)
		{
		$file_name = 'RP_CSV_Schedule_Report.csv';
		$delim = ",";
		}
	else
		{
		$file_name = 'RP_TSV_Schedule_Report.tsv';
		$delim = "\t";
		}

// Headings

	$output = Text::_('COM_RENTALOTPLUS_DATES').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_STATE').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_UNIT').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_NAME').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_BOOKING_NOTES').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_EXTRAS').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_CHECKOUT_DETAILS')."\n";
	
// Loop through the data

	$bookingState = LARP_admin::bookingState();
	foreach ($this->list_data as $row)
		{
		$state = $bookingState[$row->state];
		$details = str_replace("\r\n","\n",$row->comments);
        if (!empty($row->num_adults))       // old records from pre-14.04 have this column empty and the numbers are already in the comments
            $details .=	"; ".Text::_('COM_RENTALOTPLUS_NUMBER_OF_ADULTS').': '.$row->num_adults.
                "; ".Text::_('COM_RENTALOTPLUS_NUMBER_OF_CHILDREN').': '.$row->num_children.
                "; ".Text::_('COM_RENTALOTPLUS_NUMBER_OF_BABIES').': '.$row->num_babies;
		$extras = str_replace("\r\n","\n",$row->extras_details);
		$extras = LARP_Util::br2nl($extras);	// strip <br> tags
		$checkout = str_replace("\r\n","\n",$row->checkout_details);
		if ($row->phone_mobile == '')
			$phone_mobile = '';
		else
			$phone_mobile = "\n".'('.$row->phone_mobile.')';
		$output .= '"'.$row->date_from." -> \n".$row->date_to." (".$row->num_periods.")".'"'.$delim;
		$output .= '"'.$state.'"'.$delim;
		$output .= '"'.$row->unit_name.'"'.$delim;
		$name = LARP_Util::full_name($row->salutation, $row->forenames, $row->surname);
		$output .= '"'.$name." ".$phone_mobile.'"'.$delim;
		$output .= '"'.$details.'"'.$delim;
		$output .= '"'.$extras.'"'.$delim;
		$output .= '"'.$checkout.'"'."\n";
		}
	LARP_admin::file_download($output, $file_name, 'text/plain');
	exit;
}

//--------------------------------------------------------------------	
// Get the script for the Booking Overview Timeline Chart
//
function booking_timeline()
{
   	$query_where = $this->make_filters(30);
    if ($query_where === false)
        return false;
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/plotalot.php';
	$plot_info = new stdclass();
	$plot_info->id = 1;
	$plot_info->back_colour = '';
	$plot_info->chart_type = CHART_TYPE_TIMELINE;
	$plot_info->x_size = 0;							// will take size of container
	$plot_info->y_size = 100 + ($this->unit_count * 42);
	$plot_info->num_plots = 1;
	if ($this->unit_count > 1)
		$plot_info->extra_parms = ",tooltip:{isHtml:true},timeline:{colorByRowLabel:true, rowLabelStyle:{color:'#003090'}}";
	else
		$plot_info->extra_parms = ",tooltip:{isHtml:true},timeline:{rowLabelStyle:{color:'#003090'}}";
	$plot_info->extra_columns = 'tooltip';
	$plot_info->plot_array = array();
	$plot_info->plot_array[0]['enable'] = 1;

// Build the query

	$date_format = constant("LARP_DATE_FORMAT_".$this->config_data->date_format);
	$tooltip_column = "CONCAT('<div class=\"rpbo_tip\"><span class=\"rpbo_tip_name\">',
		B.`salutation`, ' ', B.`forenames`, ' ', 
		B.`surname`,'</span><span class=\"rpbo_tip_date_from\">',
		DATE_FORMAT(CONVERT_TZ(`date_from`, '+00:00', @@global.time_zone),'".$date_format."'),
		'</span> - <span class=\"rpbo_tip_date_to\">',
		DATE_FORMAT(CONVERT_TZ(`date_to`, '+00:00', @@global.time_zone),'".$date_format."'),
		'</span></div>')";
	$query_cols =  "SELECT U.`unit_name` , CONCAT(B.`salutation`, ' ', B.`forenames`, ' ', B.`surname` ) AS name, 
						UNIX_TIMESTAMP(CONVERT_TZ(`date_from`, '+00:00', @@global.time_zone)) , 
						UNIX_TIMESTAMP(CONVERT_TZ(`date_to`, '+00:00', @@global.time_zone)) ,
						$tooltip_column
							FROM `#__rentalot_plus_bookings` as B
							LEFT OUTER JOIN `#__rentalot_plus_units` as U ON B.`unit_id` = U.`id`";
$query_where = $query_where." AND B.`unit_id` = U.`id`".$this->enquiry_filter_sql('report_filter_enq_timeline', 0);
	$query_order = " ORDER BY B.`unit_id`";
	$query = $query_cols.$query_where.$query_order;
    LARP_trace::trace("Booking Overview query: $query");
	$plot_info->plot_array[0]['query'] = $query;
	$plotalot = new Plotalot;
	$this->chart_data = $plotalot->drawChart($plot_info);
	if ($this->chart_data == '')
        {
		$this->app->enqueueMessage($plotalot->error,'error');
		return false;
        }
	return true;
}
	
//--------------------------------------------------------------------	
// Get the script and data for the hybrid Lead Source Pie Chart/List
//
function leadsource_pie()
{
   	$query_where = $this->make_filters(30);
    if ($query_where === false)
        return false;
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/plotalot.php';
	$plot_info = new stdclass();
	$plot_info->id = 1;
	$plot_info->back_colour = '';
	$plot_info->chart_type = CHART_TYPE_PIE_3D_V;
	$plot_info->x_size = 0;								// width will be the size of the container
	$plot_info->y_size = 300;
	$plot_info->num_plots = 1;
	$plot_info->legend_type = LEGEND_RIGHT;
	$plot_info->x_format = FORMAT_NUM_UK_0;
	$plot_info->extra_parms = ",chartArea:{height:'98%', left:'1%',top:'10%',width:'90%'},legend:{position:'right',textStyle: {color:'red'}}";
	$plot_info->plot_array = array();
	$plot_info->plot_array[0]['enable'] = 1;
	$plot_info->plot_array[0]['colour'] = '7C78FF';
	$plot_info->plot_array[0]['style'] = PIE_MULTI_COLOUR;

// Build the chart query

   	$filter_basis = LARP_admin::getPersistentFilterState('report_basis',0,'int');
	if ($filter_basis == 0)
        {
    	$query_cols =  "SELECT L.`leadsource_name`, count(*) AS `number`";
    	$query_order = " ORDER BY `number` DESC";
        }
	else
        {
    	$query_cols =  "SELECT L.`leadsource_name`, TRUNCATE(SUM(`base_price`/`currency_rate`), 2) AS `amount`";
    	$query_order = " ORDER BY `amount` DESC";
        }
    $query_from = " FROM `#__rentalot_plus_bookings` AS B, 
					(SELECT `id`, `leadsource_name` FROM `#__rentalot_plus_leadsources`
					 UNION SELECT 0 AS `id`, '".Text::_('COM_RENTALOTPLUS_UNKNOWN')."' AS `leadsource_name`) AS L";
$query_where .= " AND L.`id` = B.`leadsource_id`".$this->enquiry_filter_sql();
	$query_group = " GROUP BY `leadsource_name`";
	$query = $query_cols.$query_from.$query_where.$query_group.$query_order;
	$plot_info->plot_array[0]['query'] = $query;
	$plotalot = new Plotalot;
	$this->chart_data = $plotalot->drawChart($plot_info);
	if ($this->chart_data == '')
        {
		$this->app->enqueueMessage($plotalot->error,'error');
		return false;
        }
        
// Build the list query

	$query_cols =  "SELECT L.`leadsource_name`, count(*) as number, truncate(sum(`base_price`/`currency_rate`), 2) as `amount`";
	$query = $query_cols.$query_from.$query_where.$query_group.$query_order;
	$this->list_data = $this->ladb_loadObjectList($query);
	if ($this->list_data === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text,'error');
		return false;
		}
	return true;
}
	
//--------------------------------------------------------------------	
// Get the information for the Lead Source Report
//
function leadsource_report()
{
   	$common_where = $this->make_filters(30);
    if ($common_where === false)
        return false;
	$query_count = "Select count(*) ";
	$query_cols  = "Select B.id, B.date_from, B.date_to, B.state, B.forenames, B.salutation, B.surname, L.leadsource_name as lead_source, B.date_booked, B.num_periods, 
				(B.base_price / B.currency_rate) as base_currency_amount, U.unit_name ";
	$query_from  = "From `#__rentalot_plus_bookings` as B, 
					`#__rentalot_plus_units` as U, 
					(Select `id`, `leadsource_name` FROM `#__rentalot_plus_leadsources`
					Union select 0 as `id`, ".'"'.Text::_('COM_RENTALOTPLUS_UNKNOWN').'"'." as `leadsource_name`) as L";
$query_where = $common_where." AND B.`unit_id` = U.`id` AND B.`leadsource_id` = L.`id`".$this->enquiry_filter_sql();
	$query_order = " ORDER BY `lead_source`, B.`unit_id`, B.`date_booked`";

// get the total row count

	$count_query = $query_count.$query_from.$query_where;
	$total = $this->ladb_loadResult($count_query);
	if ($total === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text,'error');
		return false;
		}
	if ($this->limitstart > $total)
		$this->limitstart = 0;
	$this->pagination = new Pagination($total, $this->limitstart, $this->limit);

// Get the data

	$main_query = $query_cols.$query_from.$query_where.$query_order;
    LARP_trace::trace("Lead source report main query: $main_query");
	$this->list_data = $this->ladb_loadObjectList($main_query, $this->limitstart, $this->limit);
	if ($this->list_data === false)
        {
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
        return false;
        }

// Create the summary information

	$query_count = "SELECT count(*) AS `count`, L.`leadsource_name` AS `lead_source`, SUM(`base_price` / `currency_rate`) AS `amount` 
						FROM `#__rentalot_plus_bookings` AS B,
						(SELECT `id`, `leadsource_name` FROM `#__rentalot_plus_leadsources`
							UNION SELECT 0 AS `id`, ".'"'.Text::_('COM_RENTALOTPLUS_UNKNOWN').'"'." AS `leadsource_name`) AS L";
$query_where = $common_where." AND B.`leadsource_id` = L.`id`".$this->enquiry_filter_sql();
	$query_group = " GROUP BY `lead_source` ORDER BY `count` DESC";	
	$query = $query_count.$query_where.$query_group;
	$totals = $this->ladb_loadObjectList($query);
	if ($totals === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text,'error');
		return false;
		}
    $this->total_data = array();
	foreach ($totals as $k => $v)
		$this->total_data[$k] = $v;
	return true;
}

//--------------------------------------------------------------------	
// Get the script for the Extras Bar Chart
//
function extra_bar()
{
$query_where = $this->make_filters(30);
    if ($query_where === false)
        return false;
	$query_where .= $this->enquiry_filter_sql();

// the chart of the amounts has one series for all the tourist tax: from the tourist tax field and from the extras that are used for it

   	$filter_basis = LARP_admin::getPersistentFilterState('report_basis',0,'int');
	$ttax_filter = ($filter_basis == 0) ? '' : ' AND C.`is_tourist_tax` = 0';
	$ttax_column = "TRUNCATE(SUM((B.`tourist_tax` + ".self::ttax_extras_sql().") / B.`currency_rate`), 2)";
	$has_ttax = ($filter_basis != 0) && ($this->ladb_loadResult("SELECT ".$ttax_column." FROM `#__rentalot_plus_bookings` AS B ".$query_where) > 0);

// get a list of extras in descending order of number ordered

	$query = "SELECT C.`id`, C.`extra_name`, SUM(E.`quantity`) AS `amount`
		FROM `#__rentalot_plus_bookingextras` AS E, `#__rentalot_plus_bookings` AS B, `#__rentalot_plus_extras` AS C
WHERE E.`booking_id` = B.`id` AND C.`id` = E.`extra_id`".$ttax_filter.$this->enquiry_filter_sql()."
		GROUP BY  C.`id`
		ORDER BY `amount` DESC LIMIT 10";	// for now we limit the chart to 10 extras
	$extra_array = $this->ladb_loadObjectList($query);	
	if ($extra_array === false)
        {
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
        }
	$num_extras = count($extra_array);

// count the years and set the chart size

	$query_count = "SELECT COUNT(DISTINCT(YEAR(B.`date_from`))) FROM `#__rentalot_plus_bookings` AS B ".$query_where;
	$number_of_years = $this->ladb_loadResult($query_count);
	if ($number_of_years === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text,'error');
		return false;
		}
	$this->booking_count = $this->ladb_loadResult("SELECT COUNT(*) FROM `#__rentalot_plus_bookings` AS B ".$query_where);	// the number shown above the chart follows the filter
	$y_size = 150 + ($number_of_years * 50);	// 50 pixels per year plus 150 for the axis and legend
	if ($filter_basis == 0)
		$numeric_column = 'SUM(E.`quantity`) AS `amount`';
	else
		$numeric_column = 'TRUNCATE(SUM(E.`total_price` / B.`currency_rate`), 2) AS `amount`';
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/plotalot.php';
	$plot_info = new stdclass();
	$plot_info->id = 1;
	$plot_info->back_colour = '';
	$plot_info->chart_type = CHART_TYPE_BAR_H_STACK;
	$plot_info->num_plots = $num_extras + ($has_ttax ? 1 : 0);
	$plot_info->legend_type = LEGEND_BOTTOM;
	$plot_info->y_start = 0;
	$plot_info->y_format = FORMAT_NUM_FR_0;
	$plot_info->y_labels = 10;
	$plot_info->extra_parms = ",bar:{groupWidth: '85%'}";
	$plot_info->y_size = $y_size;						// calculated above
	$plot_info->x_size = 0;								// width will be the size of the container
	$plot_info->extra_parms = ",chartArea:{left:'5%',top:'5%',width:'95%',height:'75%'}";
	$plot_info->plot_array = array();

// Build a plot for each extra

	$i = 0;
	foreach ($extra_array as $extra_row)
		{
		$extra_id = $extra_row->id;
		$plot_info->plot_array[$i]['legend'] = $extra_row->extra_name;
		$plot_info->plot_array[$i]['enable'] = 1;
		$plot_info->plot_array[$i]['colour'] = '';
		$query_cols = "SELECT YEAR(MIN(B.`date_from`)), ".$numeric_column;
		$query_from = " FROM `#__rentalot_plus_bookingextras` as E, `#__rentalot_plus_bookings` as B, `#__rentalot_plus_extras` as C";
		$query_where2 = " AND C.`id` = $extra_id AND E.`booking_id` = B.`id` AND C.`id` = E.`extra_id`";
		$query_group = " GROUP BY YEAR(B.`date_from`)";
		$query_order = " ORDER BY YEAR(B.`date_from`)";
		$query = $query_cols.$query_from.$query_where.$query_where2.$query_group.$query_order;
		$plot_info->plot_array[$i]['query'] = $query;
		$i++;
		}
	if ($has_ttax)
		{
		$plot_info->plot_array[$i]['legend'] = Text::_('COM_RENTALOTPLUS_TOURIST_TAX');
		$plot_info->plot_array[$i]['enable'] = 1;
		$plot_info->plot_array[$i]['colour'] = '';
		$plot_info->plot_array[$i]['query'] = "SELECT YEAR(MIN(B.`date_from`)), ".$ttax_column." AS `amount` FROM `#__rentalot_plus_bookings` AS B".
			$query_where." GROUP BY YEAR(B.`date_from`) ORDER BY YEAR(B.`date_from`)";
		}
	$plotalot = new Plotalot;
	$this->chart_data = $plotalot->drawChart($plot_info);
	if ($this->chart_data == '')
        {
		$this->app->enqueueMessage($plotalot->error,'error');
		return false;
        }
	return true;
}

//--------------------------------------------------------------------	
// Get the script for the Daily Stats Chart
//
function stats_chart()
{
   	$query_where = $this->make_filters(10, true);
    if ($query_where === false)
        return false;
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/plotalot.php';
	$plot_info = new stdclass();
	$plot_info->id = 1;
	$plot_info->back_colour = '';
	$plot_info->chart_type = CHART_TYPE_BAR_V_STACK;
	$plot_info->x_size = 0;							// will take size of container
	$plot_info->y_size = 400;
	$plot_info->num_plots = 1;
	$plot_info->legend_type = LEGEND_BOTTOM;
	$plot_info->y_format = FORMAT_NUM_UK_0;
	$plot_info->y_labels = 10;
	$plot_info->y_start = 0;
	$plot_info->extra_parms = ",chartArea:{height:'80%', left:'10%',top:'5%',width:'85%'},bar:{groupWidth: '85%'}";
	$plot_info->plot_array = array();

// 15.00: added MIN() to work with ONLY_FULL_GROUP_BY in Joomla 4 

    $query_cols = "SELECT DATE_FORMAT(MIN(`date`),'%d-%b'), sum(`hits`)";
	$query_from = ' FROM `#__rentalot_plus_stats`';
    $query_group = ' GROUP BY `date`';
    if ($this->days_between > 90)
        {
        $query_cols = "SELECT DATE_FORMAT(MIN(`date`),'%b-%y'), sum(`hits`)";
        $query_group = " GROUP BY YEAR(`date`), MONTH(`date`)";
        }
    if ($this->days_between > 365)
        {
        $plot_info->x_format = FORMAT_CUSTOM_DATE;
    	$plot_info->chart_type = CHART_TYPE_LINE;
    	$plot_info->extra_parms = ",chartArea:{height:'80%', left:'8%',top:'5%',width:'90%'}";
        $plot_info->x_format = FORMAT_CUSTOM_DATE;
        $plot_info->custom_x_format = "MMM-yy";
    	$plot_info->x_labels = 10;
        $query_cols = 'SELECT UNIX_TIMESTAMP(MIN(`date`)), sum(`hits`)';
        $query_group = " GROUP BY YEARWEEK(`date`)";
        }

// make sure there are at least two data points

    $check_query = $query_cols.$query_from.$query_where.$query_group.' ORDER by date';;
    $check_data = $this->ladb_loadObjectList($check_query);
	$count = count($check_data);
    LARP_trace::trace("Daily Stats check_query: $check_query returned $count");
    if ($count < 2)
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_NOT_ENOUGH_DATA'), 'notice');
		return false;
		}        
	$plot_info->plot_array[0]['query'] = $query_cols.$query_from.$query_where.$query_group.' ORDER by date';
	$plot_info->plot_array[0]['enable'] = 1;
	$plot_info->plot_array[0]['legend'] = Text::_('COM_RENTALOTPLUS_HITS');
	$plotalot = new Plotalot;
	$this->chart_data = $plotalot->drawChart($plot_info);
	if ($this->chart_data == '')
        {
		$this->app->enqueueMessage($plotalot->error,'error');
		return false;
        }
	return true;
}

//-------------------------------------------------------------------------------
// Return a pointer to our pagination object
//
function getPagination()
{
	if ($this->pagination == Null)
		$this->pagination = new Pagination(0,0,0);
	return $this->pagination;
}

}
