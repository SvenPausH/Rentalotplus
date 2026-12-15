<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 15 December 2026
Copyright   : Sven (fork of original by Chris)
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

//-------------------------------------------------------------------------------
// Season price table for the article plugin: {rentalot_plus view=prices ...}
//
// - a season is a run of consecutive published price days with the same price per night
//   and the same comment; the comment is shown as the season name
// - a day without a price, or a price of 0, ends a season and is not shown
// - min nights come from the unit (Mindestbuchung) or from the unit's period overrides
//   (period_data), which depend on the arrival date
// - a season is only shown from its first arrival date that is today or later AND still
//   allows a stay of min nights inside the season; if there is no such date it is not shown
// - "price for the minimum stay" = price per night * min nights + the given extras
//   (priced for that stay with the normal extras pricing, for 1 adult)
//
class LARP_prices_view
{

//-------------------------------------------------------------------------------
// Get the rows of the table
// $date_from: first arrival date to consider, $date_to: last night to consider (both YYYY-MM-DD)
// $extra_ids: array of extra IDs to include in the minimum stay price
// $extra_names: returns the (translated) names of these extras
// Returns array of objects(name, date_from, date_last, min_nights, price_min_stay, price_night)
// or a string with an error message
//
static function get_rows($unit_id, $date_from, $date_to, $currency_rate, $extra_ids = array(), &$extra_names = array())
{
	$extra_names = array();
	$db = Factory::getDbo();
	$rate = (float) $currency_rate;
	if ($rate <= 0)
		$rate = 1;

	$today = date('Y-m-d');
	if ($date_from < $today)
		$date_from = $today;
	$period_end = date('Y-m-d', strtotime($date_to.' + 1 days'));		// exclusive

// the unit - read directly so that we don't count a page hit like the unit model does

	$unit_data = $db->setQuery('SELECT `id`, `min_nights`, `max_nights`, `security_deposit`, `period_data` FROM `#__rentalot_plus_units` WHERE `id` = '.(int) $unit_id)->loadObject();
	if (empty($unit_data))
		return 'Unit '.(int) $unit_id.' not found';

// the extras, already converted to the customer's currency

	$extras_list = array();
	$extra_model = null;
	if (!empty($extra_ids))
		{
		require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/extra.php';
		$extra_model = new RentalotplusModelExtra;
		$all_extras = $extra_model->getOneBookingExtras(0, $rate, 0, $unit_id);
		if ($all_extras === false)
			$all_extras = array();
		foreach ($extra_ids as $extra_id)
			{
			if (!isset($all_extras[$extra_id]))
				return Text::_('COM_RENTALOTPLUS_INVALID').' extra_id='.$extra_id;
			$extras_list[$extra_id] = $all_extras[$extra_id];
			$extras_list[$extra_id]['equantity'] = 1;
			$extra_names[] = $all_extras[$extra_id]['extra_name'];		// already translated
			}
		}

// the published prices; one price row can cover several nights, so we work with the price per night

	$query = "SELECT DATE_FORMAT(`date_from`,'%Y-%m-%d') AS `date_from`, DATE_FORMAT(`date_to`,'%Y-%m-%d') AS `date_to`, `advertised_price`, `comment`
		FROM `#__rentalot_plus_prices`
		WHERE `unit_id` = ".(int) $unit_id." AND `published` = 1
		  AND `date_to` > ".$db->quote($date_from)." AND `date_from` < ".$db->quote($period_end)."
		ORDER BY `date_from`, `date_to`";
	$price_rows = $db->setQuery($query)->loadObjectList();

	$seasons = array();
	$season = null;
	$cursor = '';								// first night not yet covered
	foreach ($price_rows as $row)
		{
		$row_nights = LARP_Util::number_of_nights($row->date_from, $row->date_to);
		if ($row_nights < 1)
			continue;
		$start = ($cursor === '') ? $row->date_from : max($row->date_from, $cursor);	// overlapping prices: the first one wins
		$end = min($row->date_to, $period_end);
		if ($end <= $start)
			continue;
		$night_price = round((float) $row->advertised_price / $row_nights, 2);
		$comment = trim($row->comment);
		if ($night_price <= 0)					// no price: ends the season, like a gap
			{
			if ($season !== null)
				$seasons[] = $season;
			$season = null;
			$cursor = $end;
			continue;
			}
		if (($season !== null) && ($season->date_end == $start) && ($season->price == $night_price) && ($season->name == $comment))
			$season->date_end = $end;			// same season goes on
		else
			{
			if ($season !== null)
				$seasons[] = $season;
			$season = new stdClass();
			$season->name = $comment;
			$season->price = $night_price;
			$season->date_from = $start;
			$season->date_end = $end;
			}
		$cursor = $end;
		}
	if ($season !== null)
		$seasons[] = $season;

// find the first valid arrival date of each season and build the table rows

	$rows = array();
	foreach ($seasons as $season)
		{
		$arrival = max($season->date_from, $date_from);
		$found = false;
		while ($arrival < $season->date_end)
			{
			$effective = LARP_Util::get_effective_unit_data($unit_data, $arrival, $season->date_end);
			$min_nights = max(1, (int) $effective['min_nights']);
			$departure = date('Y-m-d', strtotime($arrival.' + '.$min_nights.' days'));
			if ($departure <= $season->date_end)
				{
				$found = true;
				break;
				}
			$arrival = date('Y-m-d', strtotime($arrival.' + 1 days'));
			}
		if (!$found)
			{
			LARP_trace::trace("Prices view: season ".$season->date_from." - ".$season->date_end." [".$season->name."] has no valid arrival date, not shown");
			continue;
			}

		$extras_total = 0;
		if (!empty($extras_list))
			{
			$priced_extras = $extras_list;
			$extras_total = $extra_model->priceExtras($priced_extras, $arrival, $departure, 1, 0, 0);
			}

		$item = new stdClass();
		$item->name = $season->name;
		$item->date_from = $arrival;
		$item->date_last = date('Y-m-d', strtotime($season->date_end.' - 1 days'));
		$item->min_nights = $min_nights;
		$item->price_night = round($season->price * $rate, 2);
		$item->price_min_stay = $item->price_night * $min_nights + $extras_total;
		$rows[] = $item;
		}

	LARP_trace::trace("Prices view for unit $unit_id: ".count($rows)." rows");
	return $rows;
}

//-------------------------------------------------------------------------------
// Draw the table
// $extra_names: names of the included extras, for the heading
//
static function draw_table($rows, $config_data, $currency_data, $extra_names = array())
{
	$show_name = false;
	foreach ($rows as $row)
		if ($row->name !== '')
			$show_name = true;

	if (empty($extra_names))
		$heading_min_stay = Text::_('COM_RENTALOTPLUS_PRICES_MIN_STAY');
	else
		$heading_min_stay = Text::sprintf('COM_RENTALOTPLUS_PRICES_MIN_STAY_INCL', htmlspecialchars(implode(', ', $extra_names)));

	$html = "\n".'<div class="rpc_container rpp_container">';
	$html .= "\n".'<table class="rpc_table rpp_table">';
	$html .= "\n".'<thead><tr>';
	if ($show_name)
		$html .= '<th class="rpp_h_name"><span>'.Text::_('COM_RENTALOTPLUS_PRICES_SEASON').'</span></th>';
	$html .= '<th class="rpp_h_period" colspan="3"><span>'.Text::_('COM_RENTALOTPLUS_PRICES_PERIOD').'</span></th>';
	$html .= '<th class="rpp_h_min"><span>'.Text::_('COM_RENTALOTPLUS_PRICES_MIN_NIGHTS').'</span></th>';
	$html .= '<th class="rpp_h_min_stay"><span>'.$heading_min_stay.'</span></th>';
	$html .= '<th class="rpp_h_night"><span>'.Text::_('COM_RENTALOTPLUS_PRICES_EXTRA_NIGHT').'</span></th>';
	$html .= '</tr></thead>';

	$html .= "\n<tbody>";
	$odd = true;
	foreach ($rows as $row)
		{
		$class = $odd ? 'odd' : 'even';
		$odd = !$odd;
		$html .= "\n".'<tr class="'.$class.'">';
		if ($show_name)
			$html .= '<td class="rpp_name">'.htmlspecialchars($row->name).'</td>';
		$html .= '<td class="rpp_from">'.LARP_Util::format_date($row->date_from, $config_data->date_format).'</td>';
		$html .= '<td class="rpp_dash">-</td>';
		$html .= '<td class="rpp_to">'.LARP_Util::format_date($row->date_last, $config_data->date_format).'</td>';
		$html .= '<td class="rpp_min">'.$row->min_nights.' '.Text::_('COM_RENTALOTPLUS_NIGHTS').'</td>';
		$html .= '<td class="rpp_price rpp_min_stay">'.LARP_Util::format_money($row->price_min_stay, $currency_data->currency_format, $currency_data->symbol).'</td>';
		$html .= '<td class="rpp_price rpp_night">'.LARP_Util::format_money($row->price_night, $currency_data->currency_format, $currency_data->symbol).'</td>';
		$html .= '</tr>';
		}
	$html .= "\n</tbody></table></div>";
	return $html;
}

}
