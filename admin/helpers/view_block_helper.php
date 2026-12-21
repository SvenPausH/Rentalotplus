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

class LARP_block_view
{

//-----------------------------------------------------------------------------------
// Draw the block availability view
//
static function draw_block_view($items, $config_data, $currency_data, $unit_id)
{
    LARP_trace::trace("draw_block_view called with layout: ".$config_data->block_layout);
	switch ($config_data->block_layout)
		{
		case 'scroll':
			return self::_draw_block_scroll($items, $config_data, $currency_data, $unit_id);
		default:
			return self::_draw_block_auto($items, $config_data, $currency_data, $unit_id);
		}
}

//---------------------------------------------------------------------------------------------
// Draw the block view in a horizontal scrolling container
//
static function _draw_block_scroll($items, $config_data, $currency_data, $unit_id)
{
	$html = "\n".'<div class="rp_block_scroll">';  // optional rp_hide_scrollbar
	$html .= self::_draw_block_auto($items, $config_data, $currency_data, $unit_id);
	$html .= '</div>';
	return $html;

}

//---------------------------------------------------------------------------------------------
// Draw a free wrapping block view
//
static function _draw_block_auto($items, $config_data, $currency_data, $unit_id)
{
	$show_book_link = $config_data->block_book_link;
	$show_enquiry_link = $config_data->block_enquiry_link;
	$date_info = LARP_Util::get_date_info();
	$html = '';

	$numrows = count($items);
	if ($numrows == 0)
		return '<p>'.Text::_('COM_RENTALOTPLUS_NO_PRICE_UNIT').'</p>';

// do we have any comments?

	$comments_exist = false;
	foreach ($items as $row)
		if (!empty($row->comment))
			$comments_exist = true;
		
	$html .= "\n".'<div class="rp_block_auto">';

	foreach ($items as $row)
		{
		$today = date('Y-m-d');
		if (is_null($row->state))
			$row->state = STATE_AVAILABLE;

		if ($row->date_to < $today)				// if period end date is in the past relative to the local date ..
			$row->state = STATE_BOOKED;			// show it as unavailable

		if ((($row->state == STATE_BOOKED) || ($row->state == STATE_COMPLETED))
			&& ($config_data->booked_periods == BOOKED_PERIODS_HIDDEN))
				continue;						// do not show this row at all
		$html .= self::_draw_cell($row, $config_data, $currency_data, $unit_id, $show_book_link, $show_enquiry_link, $date_info, $comments_exist);
		}

	$html .= "\n</div>";

	return $html;
}

//-----------------------------------------------------------------------------------
// Draw a single availability cell
//
static function _draw_cell($row, $config_data, $currency_data, $unit_id, $show_book_link, $show_enquiry_link, $date_info, $comments_exist)
{
	$today = date('Y-m-d');		// gets YYYY-MM-DD

// the cell class depends on the state

	switch ($row->state)
		{
		case STATE_PROVISIONAL:
			$class = "rp_block_prov";
			$state_txt = $config_data->state_prov;
			break;
		case STATE_BOOKED:
		case STATE_COMPLETED:
			$class = "rp_block_booked";
			$state_txt = $config_data->state_booked;
			break;
		case STATE_INACTIVE:
		default:							// no booking row exists, so available
			$class = "rp_block_available";
			$state_txt = $config_data->state_avail;
		}

	$html = '<div class="rp_block_cell '.$class.'">';
    LARP_trace::trace("draw_block_view: ".$row->date_from.' to '.$row->date_to.' state <'.$row->state.'> class '.$class);

// from date

	$html .= '<span class="rp_block_from">'.$row->formatted_date_from.'</span>';

// to date, or number of days

	if ($date_info['using_num_nights'])
		{
		$nights = LARP_Util::number_of_nights($row->date_from, $row->date_to);
		if ($nights == 1)
			$nights_text = Text::_('COM_RENTALOTPLUS_NIGHT');
		else
			$nights_text = Text::_('COM_RENTALOTPLUS_NIGHTS');
		$html .= '<span class="rp_block_to">'.$nights.' '.$nights_text.'</span>';
		}
	else
		$html .= '<span class="rp_block_to"> - '.$row->formatted_date_to.'</span>';

// price

	if ((($row->state == STATE_BOOKED) || ($row->state == STATE_COMPLETED)) && ($config_data->booked_periods == BOOKED_PERIODS_TEXT))
		{
		if ($config_data->booked_price_text == '')
			$html .= '<span class="rp_block_price">&nbsp;</span>';
		else
			$html .= '<span class="rp_block_price">'.$config_data->booked_price_text.'</span>';
		}
	else
		{
		$price = $row->price;
		if (!$currency_data->base_currency)
			$price = round($price, $currency_data->precision);
		$formatted_price = LARP_Util::format_money($price, $currency_data->currency_format, $currency_data->symbol);
		$html .= '<span class="rp_block_price">'.$formatted_price.'</span>';
		}

// availability status text - the base css hides this, but it could be made visible by overriding class "rp_block_text"

	$html .= '<div class="rp_block_text">'.$state_txt.'</div>'; 

// if we have comments, show them	

	if ($config_data->show_comments && $comments_exist)
		if (!empty($row->comment))
			$html .= '<div class="rp_block_comment">'.$row->comment.'</div>';
		else
			$html .= '<div class="rp_block_comment">&nbsp;</div>';

// if we are showing buttons, we need the dates in their input format

	if (($show_book_link) or ($show_enquiry_link))
		{
		$i_date_from = LARP_Util::format_date($row->date_from, $config_data->date_format_input);
		$i_date_to = LARP_Util::format_date($row->date_to, $config_data->date_format_input);
		}

// buttons

	$buttons = '';
	switch ($row->state)
		{
		case STATE_PROVISIONAL:
			if ($show_enquiry_link)
				if ($row->date_to > $today)
					{
					$data = 'data-page="enq" data-unit="'.$unit_id.'" data-from="'.$i_date_from.'" data-to="'.$i_date_to.'"';
					$buttons .= '<span class="rpb_button rpb_enq_icon rpdTooltip rpj_button" title="'.Text::_('COM_RENTALOTPLUS_ENQUIRE').'"'.$data.'>&nbsp;</span>';
					}
			break;
		case STATE_BOOKED:
		case STATE_COMPLETED:
			$buttons .= '&nbsp;';
			break;				// not available so no links
		case STATE_INACTIVE:
		default:				// no booking row exists, so available
			if ($show_book_link)
				if ($row->date_to > $today)
					{
					$data = 'data-page="book" data-unit="'.$unit_id.'" data-from="'.$i_date_from.'" data-to="'.$i_date_to.'"';
					$buttons .= '<span class="rpb_button rpb_book_icon rpdTooltip rpj_button" title="'.Text::_('COM_RENTALOTPLUS_P_BOOK_NOW').'"'.$data.'>&nbsp;</span>';
					}
			if ($show_enquiry_link)
				if ($row->date_to > $today)
					{
					$data = 'data-page="enq" data-unit="'.$unit_id.'" data-from="'.$i_date_from.'" data-to="'.$i_date_to.'"';
					$buttons .= '<span class="rpb_button rpb_enq_icon rpdTooltip rpj_button" title="'.Text::_('COM_RENTALOTPLUS_ENQUIRE').'"'.$data.'>&nbsp;</span>';
					}
		}
	$html .= '<div class="rp_block_iconrow"><div class="rp_block_links">'.$buttons.'</div></div>';

	$html .= '</div>'; // class="rp_block_cell
	return $html;
}

}