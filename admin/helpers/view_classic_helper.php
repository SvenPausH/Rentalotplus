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

class LARP_classic_view
{

//-----------------------------------------------------------------------------------
// Draw the classic availability table
// - will always draw the headings so should only be called if there are rows to draw
//
static function draw_classic_table($items, $config_data, $currency_data, $unit_id)
{
	$show_book_link = $config_data->classic_book_link;
	$show_enquiry_link = $config_data->classic_enquiry_link;
	$date_info = LARP_Util::get_date_info();
	$html = '';

// headings

	$date_info = LARP_Util::get_date_info();
	
    $html .= "\n".'<div class="rpc_container">';
	$html .= "\n".'<table class="rpc_table">';
	$html .= "\n".'<thead><tr>';
	if ($config_data->week_numbers > 0)
		$html .= '<th class="rpc_h_week"><span>'.Text::_('COM_RENTALOTPLUS_WEEK').'</span></th>';

	if (!empty($config_data->from_column))
		{
		$html .= '<th class="rpc_h_from"><span>'.Text::_($date_info['label_1']).'</span>';
		if (!empty($config_data->to_column))
			$html .= '<span class="rpc-xs-date-to"><br>'.ucfirst(Text::_($date_info['label_2_short'])).'</span>';
		$html .= '</th>';
		}

	if (!empty($config_data->to_column))
		$html .= '<th class="rpc_h_to"><span>'.ucfirst(Text::_($date_info['label_2_short'])).'</span></th>';

	$html .= '<th class="rpc_h_price"><span>'.Text::_('COM_RENTALOTPLUS_PRICE').'</span></th>';

	$html .= '<th class="rpc_h_avail"><span>'.Text::_('COM_RENTALOTPLUS_AVAILABLE').'</span></th>';

	if ($show_book_link)
		$html .= '<th class="rpc_h_book"><span>'.Text::_('COM_RENTALOTPLUS_BOOK').'</span></th>';

	if ($show_enquiry_link)
		$html .= '<th class="rpc_h_enq"><span>'.Text::_('COM_RENTALOTPLUS_ENQUIRE').'</span></th>';

	$html .= "</tr></thead>";

// rows

	$html .= "\n<tbody>";
	$odd = true;
	foreach ($items as $row)
		{
    	if ($odd)
    		$class = "odd";
    	else
    		$class = "even";
	    $odd = !$odd;			// next row is opposite

		$today = date('Y-m-d');

// Rows without bookings have state null, provisional bookings have state '0'		

		if (is_null($row->state))
			$row->state = STATE_AVAILABLE;

		if ($row->date_to < $today)				// if period end date is in the past relative to the local date ..
			$row->state = STATE_BOOKED;		// show it as unavailable

		if ((($row->state == STATE_BOOKED) or ($row->state == STATE_COMPLETED))
			&& ($config_data->booked_periods == BOOKED_PERIODS_HIDDEN))
				continue;						// do not show this row at all

		switch ($row->state)
			{
			case STATE_PROVISIONAL:
				$html .= "\n".'<tr class="rpc_row_provisional '.$class.'">';
				break;
			case STATE_BOOKED:
			case STATE_COMPLETED:
				$html .= "\n".'<tr class="rpc_row_booked '.$class.'">';
				break;
			case STATE_INACTIVE:
			default:				// no booking row exists, so available
				$html .= "\n".'<tr class="rpc_row_available '.$class.'">';
			}

		if ($config_data->week_numbers > 0)
			$html .= '<td class="rpc_week">'.$row->week_number.'</td>';

		if ($date_info['using_num_nights'])
			$date_to = LARP_Util::number_of_nights($row->date_from, $row->date_to);
		else
			$date_to = $row->formatted_date_to;

		if (!empty($config_data->from_column))
			{
			$html .= '<td class="rpc_from">'.$row->formatted_date_from;
			if (!empty($config_data->to_column))
				$html .= '<span class="rpc-xs-date-to"><br>'.$date_to.'</span>';
			$html .= '</td>';
			}

		if (!empty($config_data->to_column))
			$html .= '<td class="rpc_to">'.$date_to.'</td>';

// price

		$html .= '<td class="rpc_price">';
		if ((($row->state == STATE_BOOKED) or ($row->state == STATE_COMPLETED)) and ($config_data->booked_periods == BOOKED_PERIODS_TEXT))
			$html .= $config_data->booked_price_text;
		else
			{
			$price = $row->price;
			if (!$currency_data->base_currency)
				$price = round($price, $currency_data->precision);
			$formatted_price = LARP_Util::format_money($price, $currency_data->currency_format, $currency_data->symbol);
			$html .= $formatted_price;
			}
		$html .= '</td>';

// if we are showing links, we need the dates in their input format to pass to the next view

		if (($show_book_link) or ($show_enquiry_link))
			{
			$i_date_from = LARP_Util::format_date($row->date_from, $config_data->date_format_input);
			$i_date_to = LARP_Util::format_date($row->date_to, $config_data->date_format_input);
			}

// status description

		if ($config_data->show_comments && !empty($row->comment))
			$comment = '<span class="rpc_comment">'.$row->comment.'</span>';
		else
			$comment = '';

		switch ($row->state)
			{
			case STATE_PROVISIONAL:
				$html .= '<td class="rpc_provisional"><span class="rpc_avtext">'.$config_data->state_prov.'</span>'.$comment.'</td>';
				if ($show_book_link)
					$html .= '<td class="rpc_book_cell"></td>';
				if ($show_enquiry_link)
					{
					$html .= '<td class="rpc_enq_cell">';
					if ($row->date_to > $today)
						{
						$data = 'data-page="enq" data-unit="'.$unit_id.'" data-from="'.$i_date_from.'" data-to="'.$i_date_to.'"';
						$html .= '<span class="rpc_enq_icon rpdTooltip rpj_button" title="'.Text::_('COM_RENTALOTPLUS_ENQUIRE').'"'.$data.'>&nbsp;</span>';
						}
					$html .= '</td>';
					}
				break;
			case STATE_BOOKED:
			case STATE_COMPLETED:
				$html .= '<td class="rpc_booked"><span class="rpc_avtext">'.$config_data->state_booked.'</span>'.$comment.'</td>';
				if ($show_book_link)
					$html .= '<td class="rpc_book_cell"></td>';
				if ($show_enquiry_link)
					$html .= '<td class="rpc_enq_cell"></td>';
				break;
			case STATE_INACTIVE:
			default:				// no booking row exists, so available
				$html .= '<td class="rpc_available"><span class="rpc_avtext">'.$config_data->state_avail.'</span>'.$comment.'</td>';
				if ($show_book_link)
					{
					$html .= '<td class="rpc_book_cell">';
					if ($row->date_to > $today)
						{
						$data = 'data-page="book" data-unit="'.$unit_id.'" data-from="'.$i_date_from.'" data-to="'.$i_date_to.'"';
						$html .= '<span class="rpc_book_icon rpdTooltip rpj_button" title="'.Text::_('COM_RENTALOTPLUS_P_BOOK_NOW').'"'.$data.'>&nbsp;</span>';
						}
					$html .= '</td>';
					}
				if ($show_enquiry_link)
					{
					$html .= '<td class="rpc_enq_cell">';
					if ($row->date_to > $today)
						{
						$data = 'data-page="enq" data-unit="'.$unit_id.'" data-from="'.$i_date_from.'" data-to="'.$i_date_to.'"';
						$html .= '<span class="rpc_enq_icon rpdTooltip rpj_button" title="'.Text::_('COM_RENTALOTPLUS_ENQUIRE').'"'.$data.'>&nbsp;</span>';
						}
					$html .= '</td>';
					}
			}
		$html .= "\n</tr>";
		}
	$html .= "\n</tbody></table>";
	$html .= "\n</div>";
	return $html;
}

}