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
use Joomla\CMS\Language\Text;

//-------------------------------------------------------------------------------
// Season price table for the article plugin: {rentalot_plus view=prices ...}
//
// - a season is a run of consecutive published price days with the same price per night
//   and the same comment; the comment is shown as the season name
// - a day without a price, or a price of 0, ends a season and is not shown
// - min nights come from the unit (Mindestbuchung) or from the unit's period overrides
//   (period_data), which depend on the arrival date; overrides without a year use day and month
//   only, so they often don't match a season exactly. The table shows the min nights that apply to most
//   arrival days of the season (if equal: the larger value)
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

// for each season: check every arrival day, count the min nights of the valid ones

	$rows = array();
	foreach ($seasons as $season)
		{
		$first_arrival = '';
		$min_counts = array();					// min nights => number of valid arrival days
		for ($day = max($season->date_from, $date_from); $day < $season->date_end; $day = date('Y-m-d', strtotime($day.' + 1 days')))
			{
			$effective = LARP_Util::get_effective_unit_data($unit_data, $day, $season->date_end);
			$day_min = max(1, (int) $effective['min_nights']);
			if (date('Y-m-d', strtotime($day.' + '.$day_min.' days')) > $season->date_end)
				continue;						// a stay of min nights doesn't fit into the season
			if ($first_arrival === '')
				$first_arrival = $day;
			$min_counts[$day_min] = ($min_counts[$day_min] ?? 0) + 1;
			}
		if ($first_arrival === '')
			{
			LARP_trace::trace("Prices view: season ".$season->date_from." - ".$season->date_end." [".$season->name."] has no valid arrival date, not shown");
			continue;
			}
		krsort($min_counts);					// larger values first, so they win a tie
		$min_nights = 0;
		$best_count = 0;
		foreach ($min_counts as $value => $count)
			if ($count > $best_count)
				{
				$min_nights = $value;
				$best_count = $count;
				}
		if (count($min_counts) > 1)
			LARP_trace::trace("Prices view: season ".$season->date_from." - ".$season->date_end." [".$season->name."] has different min nights ".print_r($min_counts, true).", showing $min_nights");
		$arrival = $first_arrival;
		$departure = date('Y-m-d', strtotime($arrival.' + '.$min_nights.' days'));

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
// $table_class: CSS class of the table; empty = the look of the classic view (rpc_table)
// Every cell has a data-label with its heading, so a template can show the table as cards on small screens
//
static function draw_table($rows, $config_data, $currency_data, $extra_names = array(), $table_class = '')
{
	$show_name = false;
	foreach ($rows as $row)
		if ($row->name !== '')
			$show_name = true;

	if (empty($extra_names))
		$heading_min_stay = Text::_('COM_RENTALOTPLUS_PRICES_MIN_STAY');
	else
		$heading_min_stay = Text::sprintf('COM_RENTALOTPLUS_PRICES_MIN_STAY_INCL', htmlspecialchars(implode(', ', $extra_names)));
	$headings = array(
		'name'     => Text::_('COM_RENTALOTPLUS_PRICES_SEASON'),
		'period'   => Text::_('COM_RENTALOTPLUS_PRICES_PERIOD'),
		'min'      => Text::_('COM_RENTALOTPLUS_PRICES_MIN_NIGHTS'),
		'min_stay' => $heading_min_stay,
		'night'    => Text::_('COM_RENTALOTPLUS_PRICES_EXTRA_NIGHT'));
	$labels = array();
	foreach ($headings as $key => $heading)
		$labels[$key] = htmlspecialchars(trim(preg_replace('/\s+/', ' ', strip_tags(str_ireplace(array('<br>', '<br/>', '<br />'), ' ', $heading)))));

	if ($table_class === '')
		$table_class = 'rpc_table';
	$html = "\n".'<div class="rpc_container rpp_container table-responsive">';
	$html .= "\n".'<table class="'.htmlspecialchars($table_class).' rpp_table">';
	$html .= "\n".'<thead><tr>';
	if ($show_name)
		$html .= '<th scope="col" class="rpp_h_name"><span>'.$headings['name'].'</span></th>';
	$html .= '<th scope="col" class="rpp_h_period"><span>'.$headings['period'].'</span></th>';
	$html .= '<th scope="col" class="rpp_h_min"><span>'.$headings['min'].'</span></th>';
	$html .= '<th scope="col" class="rpp_h_min_stay"><span>'.$headings['min_stay'].'</span></th>';
	$html .= '<th scope="col" class="rpp_h_night"><span>'.$headings['night'].'</span></th>';
	$html .= '</tr></thead>';

	$html .= "\n<tbody>";
	$odd = true;
	foreach ($rows as $row)
		{
		$class = $odd ? 'odd' : 'even';
		$odd = !$odd;
		$html .= "\n".'<tr class="'.$class.'">';
		if ($show_name)
			$html .= '<td class="rpp_name" data-label="'.$labels['name'].'">'.htmlspecialchars($row->name).'</td>';
		$html .= '<td class="rpp_period" data-label="'.$labels['period'].'"><span class="rpp_from">'.LARP_Util::format_date($row->date_from, $config_data->date_format).'</span>'.
			' <span class="rpp_dash">&ndash;</span> <span class="rpp_to">'.LARP_Util::format_date($row->date_last, $config_data->date_format).'</span></td>';
		$html .= '<td class="rpp_min" data-label="'.$labels['min'].'">'.$row->min_nights.' '.Text::_('COM_RENTALOTPLUS_NIGHTS').'</td>';
		$html .= '<td class="rpp_price rpp_min_stay" data-label="'.$labels['min_stay'].'">'.LARP_Util::format_money($row->price_min_stay, $currency_data->currency_format, $currency_data->symbol).'</td>';
		$html .= '<td class="rpp_price rpp_night" data-label="'.$labels['night'].'">'.LARP_Util::format_money($row->price_night, $currency_data->currency_format, $currency_data->symbol).'</td>';
		$html .= '</tr>';
		}
	$html .= "\n</tbody></table></div>";
	return $html;
}

}
