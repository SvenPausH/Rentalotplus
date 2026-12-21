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

class LARP_daily_view
{

//---------------------------------------------------------------------------------------------
// Draw the daily view in the required format
//
static function draw_daily_view($items, $config_data, $currency_data, $unit_id)
{
    LARP_trace::trace("draw_daily_view called with columns: ".$config_data->daily_columns);
	$date_info = LARP_Util::get_date_info();	
	switch ($config_data->daily_columns)
		{
		case 0:
			return self::_draw_daily_selector($items, $config_data, $unit_id, $currency_data, $date_info);
			break;
		case 200:
			return self::_draw_daily_scroll($items, $config_data, $unit_id, $currency_data, $date_info);
		default:  // "Full" mode = 99 in config_avail.xml
			return self::_draw_daily_auto($items, $config_data, $unit_id, $currency_data, $date_info);
		}
}

//---------------------------------------------------------------------------------------------
// Draw a key to the daily availability calendar
//
static function draw_daily_view_key($config_data)
{
	$html = '<table class="rpd_key_table">';
	$html .= '<tr><td class="rpd_available">&nbsp;1&nbsp;</td><td>'.Text::_('COM_RENTALOTPLUS_AVAILABLE').'</td></tr>';
	$html .= '<tr><td class="rpd_unavailable">&nbsp;2&nbsp;</td><td>'.Text::_('COM_RENTALOTPLUS_UNAVAILABLE').'</td></tr>';
	$html .= '<tr><td class="rpd_provisional">&nbsp;3&nbsp;</td><td>'.Text::_('COM_RENTALOTPLUS_PROVISIONALLY_BOOKED').'</td></tr>';
	if ($config_data->daily_changeover > 0)
		$html .= '<tr><td class="rpd_available rpd_changeover"><span>&nbsp;4&nbsp;</span></td><td>'.Text::_('COM_RENTALOTPLUS_CHANGEOVER_DAY').'</td></tr>';
	$html .= "</table>";
	return $html;
}

// -------------------------------------------------------------------------------
// Create a generic calendar structure for a given year and month
//
static function _makeCalendar($unit_id, $year, $month)
{
	$calendar = new stdClass();
	$calendar->unit_id = $unit_id;
	$calendar->year = $year;
	$calendar->month = $month;
	$month_time = gmmktime(0,0,0,$month,1,$year); 	// GMT of first day of month
	$month_name = LARP_Util::month2string($month);	// we use Joomla to translate the month names
	$hdr_month = $month_name.' '.$year;	// get the full month name and year
	$calendar->hdr_month = $hdr_month;
	$calendar->first_weekday = gmdate('w',$month_time);			// get day of week, 0 = Sunday ... 6 = Saturday
	$days_in_month = date('t', mktime(0, 0, 0, $month+1, 0, $year)); 	// get number of days in month

	$calendar->days_in_month = $days_in_month;
	for ($i = 1; $i <= $days_in_month; $i ++)
		{
		$calendar->days[$i]['status'] = STATE_NO_PRICE;
		$calendar->days[$i]['changeover'] = 0;
		$calendar->days[$i]['price'] = 0;
		}
	return $calendar;
}

// -------------------------------------------------------------------------------
// Convert classic availability list to an array of daily calendar structures
//
static function _makeCalendars($items)
{
	$calendar_array = array();			// array of multiple calendars
	$calendar_month = 0;
	$calendar_year = 0;
	$numrows = count($items);
	$previous_day_status = STATE_NO_PRICE;
	for ($row_count=0; $row_count < $numrows; $row_count++)
		{
		$item = $items[$row_count];
		$contiguous = false;				// end date of current period = start date of next?
		if (($row_count + 1) < $numrows)
			{
			if ($item->date_to == $items[$row_count + 1]->date_from)
				$contiguous = true;
			}
		$from_day = intval(substr($item->date_from,8,2));		// date_from is YYYY-MM-DD
		$from_month = intval(substr($item->date_from,5,2));
		$from_year = intval(substr($item->date_from,0,4));
		$to_day = intval(substr($item->date_to,8,2));			// date_to is YYYY-MM-DD
		$to_month = intval(substr($item->date_to,5,2));
		$to_year = intval(substr($item->date_to,0,4));
		$current_date = $item->date_from;
		$current_day = $from_day;
		$current_month = $from_month;
		$current_year = $from_year;
		$state = $item->state;
		if ($state === null)
			$state = STATE_AVAILABLE;

		while ($current_date <= $item->date_to)
			{
			if (($current_month != $calendar_month) || ($current_year != $calendar_year))
				{											// start a new calendar
				$calendar = self::_makeCalendar($item->unit_id, $current_year, $current_month);
				$calendar_array[] = $calendar;
				$calendar_year = $current_year;
				$calendar_month = $current_month;
                $calendar->last_day_of_previous_month_state = $previous_day_status;    // 12.04
				}

// write out a single day of the current price period item
// if it's the start or end of the price period, it's a changeover

			$calendar->days[$current_day]['status'] = $state;
			$calendar->days[$current_day]['price'] = $item->price;
			$calendar->days[$current_day]['comment'] = $item->comment;
			if ($current_date == $item->date_from)
				$calendar->days[$current_day]['changeover'] = 1;		// 1 = "normal" changeover day
			if ($current_date == $item->date_to)
				{
				$calendar->days[$current_day]['changeover'] = 1;		// 1 = "normal" changeover day
				if (!$contiguous)
					{
					$calendar->days[$current_day]['status'] = STATE_NO_PRICE;	// unavailable
					$calendar->days[$current_day]['price'] = 0;
					}
				}
				
			if (($calendar->days[$current_day]['changeover'] == 1)
			&& ($calendar->days[$current_day]['status'] != STATE_AVAILABLE)
			&& ($previous_day_status == STATE_AVAILABLE))
				$calendar->days[$current_day]['changeover'] = 2;		// 2 = checkout only changeover
				
			$previous_day_status = $calendar->days[$current_day]['status'];
			$calendar->days[$current_day]['date_from'] = $item->date_from;
			$calendar->days[$current_day]['date_to'] = $item->date_to;

// prepare the next day

			$new_date = gmmktime(0,0,0,$current_month,$current_day + 1, $current_year);
			$current_date = gmdate('Y-m-d',$new_date);
			$current_day = intval(substr($current_date,8,2));			// current_date is YYYY-MM-DD
			$current_month = intval(substr($current_date,5,2));
			$current_year = intval(substr($current_date,0,4));
			}
		}
//    LARP_trace::trace(print_r($calendar_array,true));
	return $calendar_array;
}

//---------------------------------------------------------------------------------------------
// Draw a single month daily availability calendar with a listbox month selector
//
static function _draw_daily_selector($items, $config_data, $unit_id, $currency_data, $date_info)
{

// get the calendar array, and the array of abbreviated day names in the current language

	$calendar_array = self::_makeCalendars($items);
	$day_names = self::makeDayNames($config_data->avail_daylength);

// get the number of months - max calendars has highest precedence

	$num_months = count($calendar_array);
	if ($config_data->avail_maxcalendars != 0)
		$num_months = min($num_months, $config_data->avail_maxcalendars);

// if we have more than one month, make a select list

	$html = '<div class="rpd_one">';
	if ($num_months > 1)
		{
		for ($i = 0; $i < $num_months; $i++)
			$month_list[$i] = $calendar_array[$i]->hdr_month;
		$html .= '<div class="rpd_select rpj_select_month">';
		$html .= LARP_view::make_list('rp_select_index', 0, $month_list, 'data-unit="'.$unit_id.'"', true);
		$html .= '</div>';
		}

// draw all the months, make all except the first one invisible
// the Javascript rp_select_month() function makes the required months visible one at a time

	if ($config_data->avail_daily_prices)
		$html .= '<div class="rpd_single_month rpd_with_prices">';
	else
		$html .= '<div class="rpd_single_month">';
	$class = '';
	for ($i = 0; $i < $num_months; $i++)
		{
		$html .= '<div class="rpdc_u'.$unit_id.$class.'" id="'.sprintf("rpdc_%d_%d",$unit_id,$i).'">';
		$html .= self::_draw_single_month($calendar_array[$i], $day_names, $config_data, $currency_data, $date_info);
		$html .= '</div>';
		$class = ' rpd_hide';
		}
	$html .= '</div>';  // class="rpd_single_month"
	$html .= '</div>';	// class="rpd_one"
    if ($config_data->daily_show_key)
        $html .= '<div class="rp_daily_key">'.self::draw_daily_view_key($config_data).'</div>';
	return $html;
}

//---------------------------------------------------------------------------------------------
// Draw the full daily availability calendar in a horizontal scrolling container
//
static function _draw_daily_scroll($items, $config_data, $unit_id, $currency_data, $date_info)
{
	$html = '<div class="rp_daily_scroll">';  // optional rp_hide_scrollbar
	$html .= self::_draw_daily_auto($items, $config_data, $unit_id, $currency_data, $date_info);
	$html .= '</div>';
	return $html;

}

//---------------------------------------------------------------------------------------------
// Draw a free wrapping multi-month daily availability calendar
//
static function _draw_daily_auto($items, $config_data, $unit_id, $currency_data, $date_info)
{
	$html = '<div class="rp_daily_auto">';

// get the calendar array, and the array of abbreviated day names in the current language

	$calendar_array = self::_makeCalendars($items);
	$day_names = self::makeDayNames($config_data->avail_daylength);

// get the number of months - max calendars has highest precedence

	$num_months = count($calendar_array);
	if ($config_data->avail_maxcalendars != 0)
		$num_months = min($num_months, $config_data->avail_maxcalendars);

// draw required number of months

	for ($i = 0; $i < $num_months; $i++)
		{
		$calendar = $calendar_array[$i];
		if ($config_data->avail_daily_prices)
			$html .= '<div class="rpd_single_month rpd_with_prices">';
		else
			$html .= '<div class="rpd_single_month">';
		$html .= self::_draw_single_month($calendar, $day_names, $config_data, $currency_data, $date_info);
		$html .= '</div>';
		}

	if ($config_data->daily_show_key)
		{
		$html .= '<div class="rp_daily_key">';
		$html .= self::draw_daily_view_key($config_data);
		$html .= '</div>';
		}

	$html .= '</div>';

	return $html;
}

//---------------------------------------------------------------------------------------------
// Draw a daily availability calendar for a single month
//
static function _draw_single_month($calendar, $day_names, $config_data, $currency_data, $date_info, $header_row='')
{
	$start_day = $config_data->daily_startday;
	$id = sprintf("rpdt_%04d-%02d_%d",$calendar->year,$calendar->month,$calendar->unit_id);	// for the Javascript
	$html  = '<table class="rpd_table" id="'.$id.'">';
	if ($header_row == '')
		$html .= '<tr class="rpd_month"><td colspan="7" id="'.$id.'_hdr">'.$calendar->hdr_month.'</td></tr>';
	else
		$html .= $header_row;
	$html .= "<tr>";
	for ($i = 0; $i < 7; $i++)
		$html .= '<td class="rpd_days" >'.$day_names[($i + $start_day) % 7].'</td>';
	$html .= '</tr>';
	$first_column = ($calendar->first_weekday + 7 - $start_day) % 7;
	$column_count = $first_column;
	$row_count = 1;
	$html .= "<tr>";

	$today_yyyy_mm_dd = date('Y-m-d');					// Get today's local date for the Past Periods comparison

	for ($i = 0; $i < $first_column; $i++) 			    // draw blank columns
		$html .= '<td class="rpd_blank">&nbsp;</td>';
        
    $previous_day_state = $calendar->last_day_of_previous_month_state;
    
	foreach ($calendar->days as $day_num => $day_struct)
		{
//        LARP_trace::trace(" Day $day_num is ".$day_struct['status']." and previous day is $previous_day_state");
		if ($column_count == 7)
			{
			$html .= "</tr><tr>";
			$column_count = 0;
			$row_count ++;
			}

		if ($day_struct['price'] == 0)
			$price_text = '';
		else
			{
			$price = $day_struct['price'];
			if (!$currency_data->base_currency)
				$price = round($price, $currency_data->precision);
			if ($config_data->daily_currency_symbol == 1)
				$price_text = LARP_Util::format_money($price, $currency_data->currency_format, $currency_data->symbol);
			else
				$price_text = LARP_Util::format_money($price, $currency_data->currency_format, '');
			}

		switch ($day_struct['status'])
			{
			case STATE_PROVISIONAL:
                switch($previous_day_state)
                    {
                    case STATE_INACTIVE:
                    case STATE_AVAILABLE:
                        $class_name = 'rpd_available-to-provisional';
                        break;
                    case STATE_PROVISIONAL:
		   				$class_name = 'rpd_provisional';
                        break;
                    case STATE_BOOKED:
                    case STATE_COMPLETED:
                    case STATE_NO_PRICE:
                        $class_name = 'rpd_unavailable-to-provisional';
                    }            
                if ($config_data->avail_clickable)
                    $class_name .= ' rpd_clickable';
				break;
			case STATE_BOOKED:
			case STATE_COMPLETED:
				$class_name = 'rpd_unavailable';
                switch($previous_day_state)
                    {
                    case STATE_INACTIVE:
                    case STATE_AVAILABLE:
                        $class_name = 'rpd_available-to-unavailable';
						if ($config_data->avail_clickable)
							$class_name .= ' rpd_clickable';
                        break;
                    case STATE_PROVISIONAL:
		   				$class_name = 'rpd_provisional-to-unavailable';
						if ($config_data->avail_clickable)
							$class_name .= ' rpd_clickable';
                        break;
                    case STATE_BOOKED:
                    case STATE_COMPLETED:
                    case STATE_NO_PRICE:
                        $class_name = 'rpd_unavailable';
                    }            
				if ($config_data->booked_periods == BOOKED_PERIODS_TEXT)
					$price_text = $config_data->booked_price_text;
				if ($config_data->booked_periods == BOOKED_PERIODS_HIDDEN)
					$price_text = '';
				break;
			case STATE_INACTIVE:
			case STATE_AVAILABLE:
                switch($previous_day_state)
                    {
                    case STATE_INACTIVE:
                    case STATE_AVAILABLE:
                        $class_name = 'rpd_available';
                        break;
                    case STATE_PROVISIONAL:
                        $class_name = 'rpd_provisional_to_available';
                        break;
                    case STATE_BOOKED:
                    case STATE_COMPLETED:
                    case STATE_NO_PRICE:
                        $class_name = 'rpd_unavailable_to_available';
                    }            
                if ($config_data->avail_clickable)
                    $class_name .= ' rpd_clickable';
				break;
			case STATE_NO_PRICE:
				$class_name = 'rpd_unavailable';
                switch($previous_day_state)
                    {
                    case STATE_INACTIVE:
                    case STATE_AVAILABLE:
                        $class_name = 'rpd_available-to-unavailable';	
						if ($config_data->avail_clickable)
							$class_name .= ' rpd_clickable';
                        break;
                    case STATE_PROVISIONAL:
		   				$class_name = 'rpd_provisional-to-unavailable';
						if ($config_data->avail_clickable)
							$class_name .= ' rpd_clickable';
                        break;
                    case STATE_BOOKED:
                    case STATE_COMPLETED:
                    case STATE_NO_PRICE:
                        $class_name = 'rpd_unavailable';
                    }            
			default:
			} // end of switch

		$date_check = sprintf("%04d-%02d-%02d",$calendar->year,$calendar->month,$day_num);	// make YYYY-MM-DD for comparison
		if ($date_check < $today_yyyy_mm_dd)
			{
			$class_name = 'rpd_unavailable rpd_past';
			$day_struct['status'] = STATE_BOOKED;
			}

// show changeovers, if configured

		if (($day_struct['changeover'])
		&& ($config_data->daily_changeover > 0)	
//		&& (($day_struct['status'] == STATE_AVAILABLE) || ($day_struct['status'] == STATE_INACTIVE)) // 18.05
		&& (($day_struct['status'] == STATE_AVAILABLE) || ($previous_day_state == STATE_AVAILABLE) || ($previous_day_state == STATE_INACTIVE)) // 18.05
		&& ($date_check > $today_yyyy_mm_dd))
			{
			$nights = LARP_Util::number_of_nights($day_struct['date_from'], $day_struct['date_to']);
			if (($config_data->daily_changeover == 1) && ($nights > 1))
				$class_name .= ' rpd_changeover';
			if ($config_data->daily_changeover == 2)
				$class_name .= ' rpd_changeover';
			}

// show tooltips, if configured

		if ($config_data->avail_tooltips)
			{
            $cell_title = ' title="'.self::_make_tooltip($day_struct, $config_data, $date_info, $price_text).'"';
            $class_name .= ' rpdTooltip';							// enable RP tooltip
			if ($config_data->show_comments && !empty($day_struct['comment']))
				$class_name .= ' rpd-has-comment';	
            }
        else
    		$cell_title = '';

// show prices, if configured

		if ($config_data->avail_daily_prices)
			{
			if ($price_text == '')
				$cell_price = '<div class="rpd_price">&nbsp;</div>';
			else
				$cell_price = '<div class="rpd_price">'.$price_text.'</div>';
			}
		else
			$cell_price = '';

// if booking is restricted to changeover days, remove clickable from non-changeover days

        if (($day_struct['changeover'] == 0)                                    // not a changeover
        && ($config_data->sb_force_start == 1)                                  // forcing start date
        && ($config_data->sb_force_end == 1))                                   // forcing end date
            $class_name = str_replace('rpd_clickable', '', $class_name);        // remove clickable
            
// the state as text, because the colour alone is not accessible:
// - hidden text for screen readers (after the day number, which the Javascript reads from the first span)
// - a plain title for mouse users, if no tooltip is configured

		if ($date_check < $today_yyyy_mm_dd)
			$status_text = Text::_('COM_RENTALOTPLUS_UNAVAILABLE');
		else
			$status_text = self::_status_text($day_struct, $date_info);
		$status_text = htmlspecialchars($status_text, ENT_QUOTES, 'UTF-8');
		if ($cell_title == '')
			$cell_title = ' title="'.$status_text.'"';
		$cell_status = '<span class="rpd_sr">, '.$status_text.'</span>';

// generate the day cell

		$cell_class = ' class="'.$class_name.'"';
		if ($day_num <= 9)
			$day_num = '&nbsp;'.$day_num.'&nbsp;';
		$html .= '<td'.$cell_class.$cell_title.'><span>'.$day_num.'</span>'.$cell_status.$cell_price.'</td>';
		$column_count ++;
        $previous_day_state = $day_struct['status'];
		} // end foreach

	for ($i = 0; $i < (7 - $column_count); $i++) 			// draw blank columns
		if ($config_data->avail_daily_prices)
			$html .= '<td class="rpd_blank">&nbsp;<div class="rpd_price">&nbsp;</div></td>';
		else
			$html .= '<td class="rpd_blank">&nbsp;</td>';

	for ($i = $row_count; $i < 6; $i++)						// draw blank row if necessary
		{
		$html .= "</tr><tr>";
		for ($j = 0; $j < 7; $j++) 							// draw blank columns
			if ($config_data->avail_daily_prices)
				$html .= '<td class="rpd_blank">&nbsp;<div class="rpd_price">&nbsp;</div></td>';
			else
				$html .= '<td class="rpd_blank">&nbsp;</td>';
		}

	$html .= "</tr></table>";
	return $html;
}

//---------------------------------------------------------------------------------------------
// Make a tooltip for a daily availability calendar
//
static function _make_tooltip($day_struct, $config_data, $date_info, $price_text)
{
	$status_text = self::_status_text($day_struct, $date_info);

	if ((isset($day_struct['date_from'])) && (isset($day_struct['date_to'])) && ($day_struct['price'] > 0))
		{
		$nights = LARP_Util::number_of_nights($day_struct['date_from'], $day_struct['date_to']);
		$formatted_date = LARP_Util::format_date($day_struct['date_from'], $config_data->date_format);
		}
	else
		{
		$nights = 1;
		$formatted_date = '';
		}

	if ($nights == 1)
		$nights_text = $formatted_date;
	else
		$nights_text = Text::sprintf('COM_RENTALOTPLUS_X_DAYS_FROM_XDATE',$nights,$formatted_date);

	$status_text = "<div class='rpd_tt-status'>".$status_text.'</div>';

	if (!empty($price_text))
		$price_text = "<div class='rpd_tt-price'>".$price_text.'</div>';

	if (!empty($nights_text))
		$nights_text = "<div class='rpd_tt-nights'>".$nights_text.'</div>';

	if ($config_data->show_comments && !empty($day_struct['comment']))
		$comment = "<div class='rpd_tt-comment'>".$day_struct['comment'].'</div>';
	else
		$comment = '';

	return $status_text.$nights_text.$price_text.$comment;
}

//---------------------------------------------------------------------------------------------
// The state of a day in the daily availability calendar as plain text (for the tooltip, the title and screen readers)
//
static function _status_text($day_struct, $date_info)
{
	switch ($day_struct['status'])
		{
		case STATE_PROVISIONAL:
			$status_text = Text::_('COM_RENTALOTPLUS_PROVISIONALLY_BOOKED');
			break;
		case STATE_INACTIVE:
		case STATE_AVAILABLE:
			$status_text = Text::_('COM_RENTALOTPLUS_AVAILABLE');
			break;
		case STATE_NO_PRICE:
			$status_text = Text::_('COM_RENTALOTPLUS_UNAVAILABLE');
			break;
		case STATE_BOOKED:
		case STATE_COMPLETED:
			$status_text = Text::_('COM_RENTALOTPLUS_UNAVAILABLE');
			break;
		default:
			$status_text = Text::_('COM_RENTALOTPLUS_UNAVAILABLE');
			break;
		}
    if ($day_struct['changeover'] == 2) {
      if (isset($date_info['depart_only'])) {
          $status_text = Text::_('COM_RENTALOTPLUS_AVAILABLE') . ' (' . Text::_($date_info['depart_only']) . ')';
	  } else {
               $status_text = Text::_('COM_RENTALOTPLUS_AVAILABLE');
             }
	}
	// hier mla schauen was mit depart_only ist.
	//if ($day_struct['changeover'] == 2)
	//	$status_text = Text::_('COM_RENTALOTPLUS_AVAILABLE').' ('.Text::_($date_info['depart_only']).')';

	return $status_text;
}

// -------------------------------------------------------------------------------
// Create an array of day names in the current language, starting at Sunday
// $length is the length of the names
//
static function makeDayNames($length)
{
	$days = array(Text::_('SUNDAY'),Text::_('MONDAY'),Text::_('TUESDAY'),Text::_('WEDNESDAY'),Text::_('THURSDAY'),Text::_('FRIDAY'),Text::_('SATURDAY'));
	for ($i = 0; $i < 7; $i++)
		{
		if ($length != 0)
			$days[$i] = mb_substr($days[$i],0,$length,'UTF-8');
		}
	return $days;
}

}
