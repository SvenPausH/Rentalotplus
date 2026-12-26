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

if (!defined('LARP_TTAX_PERCENT_PER_BOOKING'))
	{
	define("LARP_TTAX_PERCENT_PER_BOOKING", 1);
	define("LARP_TTAX_PERCENT_PER_PERSON", 2);
	define("LARP_TTAX_PERCENT_PER_PERSON_PER_NIGHT", 3);
	define("LARP_TTAX_FIXED_PER_BOOKING", 4);
	define("LARP_TTAX_FIXED_PER_NIGHT", 5);
	define("LARP_TTAX_FIXED_PER_PERSON", 6);
	define("LARP_TTAX_FIXED_PER_PERSON_PER_NIGHT", 7);
	define("LARP_TTAX_PERCENT_PER_NIGHT", 8);
    }

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/ttax_rules.php';

#[\AllowDynamicProperties]
class LARP_ttax
{
function __construct($booking_data, $config_data, $currency_data)
{
    $this->booking_data = $booking_data;
    $this->config_data = $config_data;
    $this->currency_data = $currency_data;
    $this->info_array = array();
    $this->info_text = '';
}

//-------------------------------------------------------------------------------
// Calculate the tourist tax for a booking
//
function calculateTouristTax()
{
	// Settings that are missing in the config table (a row only exists once the Tax page was saved with that field):
	// use neutral values instead of PHP warnings
	foreach (array('ttax_basis' => 0, 'ttax_adults_free' => 0, 'ttax_children_free' => 0, 'ttax_babies_free' => 0,
		'ttax_max_nights' => 0, 'ttax_include_tax' => 0, 'ttax_include_extras' => 0,
		'ttax_booking_rate' => 0, 'ttax_adult_rate' => 0, 'ttax_child_rate' => 0, 'ttax_baby_rate' => 0,
		'accommodation_tax_rate' => '', 'extras_tax_rate' => '') as $setting => $default)
		if (!isset($this->config_data->$setting))
			$this->config_data->$setting = $default;
	$total = 0;								// stays 0 if the basis is not one of the known ones

	if ($this->config_data->ttax_basis == 0)
		return 0;

	if ($this->config_data->ttax_basis == LARP_TTAX_RULES)
		return $this->calculateByRule();

	LARP_trace::trace("TOURIST TAX basis ".$this->config_data->ttax_basis);
    $booking_data = $this->booking_data;
    $config_data = $this->config_data;
	$currency_rate = $booking_data->currency_rate;
	$currency_format = $this->currency_data->currency_format;
	$currency_symbol = $this->currency_data->symbol;
	LARP_trace::trace(" Currency_rate = $currency_rate, format $currency_format, symbol $currency_symbol");
	LARP_trace::trace(" Booked adults: ".$booking_data->num_adults.", children: ".$booking_data->num_children.", babies: ".$booking_data->num_babies);
	$num_adults = $booking_data->num_adults;
	if ($num_adults >= intval($config_data->ttax_adults_free))
		$num_adults -= intval($config_data->ttax_adults_free);
	$num_children = $booking_data->num_children;
	if ($num_children >= intval($config_data->ttax_children_free))
		$num_children -= intval($config_data->ttax_children_free);
	$num_babies = $booking_data->num_babies;
	if ($num_babies >= intval($config_data->ttax_babies_free))
		$num_babies -= intval($config_data->ttax_babies_free);
	LARP_trace::trace(" Effective adults: $num_adults, children: $num_children, babies: $num_babies");

	$raw_nights = LARP_Util::number_of_nights($booking_data->date_from, $booking_data->date_to);
	$nights = $raw_nights;
	if (($config_data->ttax_max_nights > 0) && ($raw_nights > $config_data->ttax_max_nights))
		$nights = $config_data->ttax_max_nights;
	LARP_trace::trace(" Booked nights: $raw_nights, Effective nights: $nights");

	if ($config_data->ttax_include_tax)
		{
		$booking_cost = $booking_data->base_price;
		$extras_cost = $booking_data->extras_price;
		LARP_trace::trace(" Tax included, gross booking cost: $booking_cost, Gross extras cost: $extras_cost");
		}
	else
		{
		$parts = LARP_Util::splitGross($booking_data->base_price, $config_data->accommodation_tax_rate);
		$booking_cost = $parts['net'];
		$parts = LARP_Util::splitGross($booking_data->extras_price, $config_data->extras_tax_rate);
		$extras_cost = $parts['net'];
		LARP_trace::trace(" Tax not included, net booking cost: $booking_cost, Net extras cost: $extras_cost");
		}

	if ($config_data->ttax_include_extras)
		$booking_cost += $extras_cost;
	
	LARP_trace::trace(" Effective booking cost: $booking_cost");

	if (!is_numeric($config_data->ttax_booking_rate))
		$config_data->ttax_booking_rate = 0;
	if (!is_numeric($config_data->ttax_adult_rate))
		$config_data->ttax_adult_rate = 0;
	if (!is_numeric($config_data->ttax_child_rate))
		$config_data->ttax_child_rate = 0;
	if (!is_numeric($config_data->ttax_baby_rate))
		$config_data->ttax_baby_rate = 0;

	switch ($config_data->ttax_basis)
		{
		case LARP_TTAX_PERCENT_PER_BOOKING:
			LARP_trace::trace(" PERCENT_PER_BOOKING");
			$this->add_info(Text::_('COM_RENTALOTPLUS_TAXABLE_AMOUNT'),LARP_Util::format_money($booking_cost, $currency_format, $currency_symbol));
			$total = $booking_cost * $config_data->ttax_booking_rate / 100;
            $this->add_info($config_data->ttax_booking_rate.Text::_('COM_RENTALOTPLUS_PERCENT_PER_BOOKING'), 
                LARP_Util::format_money($total, $currency_format, $currency_symbol));
			break;

		case LARP_TTAX_PERCENT_PER_PERSON:
			LARP_trace::trace(" PERCENT_PER_PERSON");
			$this->add_info(Text::_('COM_RENTALOTPLUS_TAXABLE_AMOUNT'),LARP_Util::format_money($booking_cost, $currency_format, $currency_symbol));
			$ttax_adults = $booking_cost * $num_adults * $config_data->ttax_adult_rate / 100;
			$ttax_children = $booking_cost * $num_children * $config_data->ttax_child_rate / 100;
			$ttax_babies = $booking_cost * $num_babies * $config_data->ttax_baby_rate / 100;
			$total = $ttax_adults + $ttax_children + $ttax_babies;
			if ($ttax_adults > 0)
				$this->add_info($num_adults.' '.Text::plural('COM_RENTALOTPLUS_ADULTS',$num_adults).' @ '.$config_data->ttax_adult_rate.Text::_('COM_RENTALOTPLUS_PERCENT_PER_BOOKING'), 
                    LARP_Util::format_money($ttax_adults, $currency_format, $currency_symbol));
			if ($ttax_children > 0)
				$this->add_info($num_children.' '.Text::plural('COM_RENTALOTPLUS_CHILDREN',$num_children).' @ '.$config_data->ttax_child_rate.Text::_('COM_RENTALOTPLUS_PERCENT_PER_BOOKING'),
                    LARP_Util::format_money($ttax_children, $currency_format, $currency_symbol));
			if ($ttax_babies > 0)
				$this->add_info($num_babies.' '.Text::plural('COM_RENTALOTPLUS_BABIES',$num_babies).' @ '.$config_data->ttax_baby_rate.Text::_('COM_RENTALOTPLUS_PERCENT_PER_BOOKING'),
                    LARP_Util::format_money($ttax_babies, $currency_format, $currency_symbol));
            $this->add_info_total($total);
			break;

		case LARP_TTAX_PERCENT_PER_NIGHT:
			LARP_trace::trace(" PERCENT_PER_NIGHT");
			$this->add_info(Text::_('COM_RENTALOTPLUS_TAXABLE_AMOUNT'),LARP_Util::format_money($booking_cost, $currency_format, $currency_symbol));
			$ttax_per_night = $booking_cost * $config_data->ttax_booking_rate / 100;
			$total = $ttax_per_night * $nights;
            $this->add_info($config_data->ttax_booking_rate.Text::_('COM_RENTALOTPLUS_PERCENT_PER_NIGHT').', '.$nights.' '.Text::_('COM_RENTALOTPLUS_NIGHTS'), 
                LARP_Util::format_money($total, $currency_format, $currency_symbol));
            $this->add_info_total($total);
			break;

		case LARP_TTAX_PERCENT_PER_PERSON_PER_NIGHT:
			LARP_trace::trace(" PERCENT_PER_PERSON_PER_NIGHT");
			$this->add_info(Text::_('COM_RENTALOTPLUS_TAXABLE_AMOUNT'),LARP_Util::format_money($booking_cost, $currency_format, $currency_symbol));
			$ttax_adults = $booking_cost * $num_adults * $nights * $config_data->ttax_adult_rate / 100;
			$ttax_children = $booking_cost * $num_children * $nights * $config_data->ttax_child_rate / 100;
			$ttax_babies = $booking_cost * $num_babies * $nights * $config_data->ttax_baby_rate / 100;
			$total = $ttax_adults + $ttax_children + $ttax_babies;
			if ($ttax_adults > 0)
				$this->add_info($num_adults.' '.Text::plural('COM_RENTALOTPLUS_ADULTS',$num_adults).' @ '.$config_data->ttax_adult_rate.'% '.Text::_('COM_RENTALOTPLUS_PER_NIGHT').', '.$nights.' '.Text::_('COM_RENTALOTPLUS_NIGHTS'),
                    LARP_Util::format_money($ttax_adults, $currency_format, $currency_symbol));
			if ($ttax_children > 0)
				$this->add_info($num_children.' '.Text::plural('COM_RENTALOTPLUS_CHILDREN',$num_children).' @ '.$config_data->ttax_child_rate.'% '.Text::_('COM_RENTALOTPLUS_PER_NIGHT').', '.$nights.' '.Text::_('COM_RENTALOTPLUS_NIGHTS'),
                    LARP_Util::format_money($ttax_children, $currency_format, $currency_symbol));
			if ($ttax_babies > 0)
				$this->add_info($num_babies.' '.Text::plural('COM_RENTALOTPLUS_BABIES',$num_babies).' @ '.$config_data->ttax_baby_rate.'% '.Text::_('COM_RENTALOTPLUS_PER_NIGHT').', '.$nights.' '.Text::_('COM_RENTALOTPLUS_NIGHTS'),
                    LARP_Util::format_money($ttax_babies, $currency_format, $currency_symbol));
            $this->add_info_total($total);
			break;

		case LARP_TTAX_FIXED_PER_BOOKING:
			LARP_trace::trace(" FIXED_PER_BOOKING");
			$total = $config_data->ttax_booking_rate * $currency_rate;
            $this->add_info(Text::_('COM_RENTALOTPLUS_FIXED_PER_BOOKING'), 
                LARP_Util::format_money($total, $currency_format, $currency_symbol));
			break;

		case LARP_TTAX_FIXED_PER_NIGHT:
			LARP_trace::trace(" FIXED_PER_NIGHT");
			$ttax_per_night = $config_data->ttax_booking_rate * $currency_rate;
			$total = $ttax_per_night * $nights;
            $this->add_info($nights.' '.Text::_('COM_RENTALOTPLUS_NIGHTS').' @ '.LARP_Util::format_money($ttax_per_night, $currency_format, $currency_symbol),
                LARP_Util::format_money($total, $currency_format, $currency_symbol));
			break;

		case LARP_TTAX_FIXED_PER_PERSON:
			LARP_trace::trace(" FIXED_PER_PERSON");
			$ttax_adults_each = $config_data->ttax_adult_rate * $currency_rate;
			$ttax_children_each = $config_data->ttax_child_rate * $currency_rate;
			$ttax_babies_each = $config_data->ttax_baby_rate * $currency_rate;
			$ttax_adults = $ttax_adults_each * $num_adults;
			$ttax_children = $ttax_children_each * $num_children;
			$ttax_babies = $ttax_babies_each * $num_babies;
			$total = $ttax_adults + $ttax_children + $ttax_babies;
			if ($ttax_adults > 0)
				$this->add_info($num_adults.' '.Text::plural('COM_RENTALOTPLUS_ADULTS',$num_adults).' @ '.LARP_Util::format_money($ttax_adults_each, $currency_format, $currency_symbol),
                    LARP_Util::format_money($ttax_adults, $currency_format, $currency_symbol));
			if ($ttax_children > 0)
				$this->add_info($num_children.' '.Text::plural('COM_RENTALOTPLUS_CHILDREN',$num_children).' @ '.LARP_Util::format_money($ttax_children_each, $currency_format, $currency_symbol),
                    LARP_Util::format_money($ttax_children, $currency_format, $currency_symbol));
			if ($ttax_babies > 0)
				$this->add_info($num_babies.' '.Text::plural('COM_RENTALOTPLUS_BABIES',$num_babies).' @ '.LARP_Util::format_money($ttax_babies_each, $currency_format, $currency_symbol),
                    LARP_Util::format_money($ttax_babies, $currency_format, $currency_symbol));
            $this->add_info_total($total);
			break;

		case LARP_TTAX_FIXED_PER_PERSON_PER_NIGHT:
			LARP_trace::trace(" FIXED_PER_PERSON_PER_NIGHT");
			$ttax_adults_each = $config_data->ttax_adult_rate * $currency_rate;
			$ttax_children_each = $config_data->ttax_child_rate * $currency_rate;
			$ttax_babies_each = $config_data->ttax_baby_rate * $currency_rate;
			$ttax_adults = $ttax_adults_each * $num_adults * $nights;
			$ttax_children = $ttax_children_each * $num_children * $nights;
			$ttax_babies = $ttax_babies_each * $num_babies * $nights;
			$total = $ttax_adults + $ttax_children + $ttax_babies;
			if ($ttax_adults > 0)
				$this->add_info($num_adults.' '.Text::plural('COM_RENTALOTPLUS_ADULTS',$num_adults).' @ '.LARP_Util::format_money($ttax_adults_each, $currency_format, $currency_symbol).' '.Text::_('COM_RENTALOTPLUS_PER_NIGHT').', '.$nights.' '.Text::_('COM_RENTALOTPLUS_NIGHTS'),
                    LARP_Util::format_money($ttax_adults, $currency_format, $currency_symbol));
			if ($ttax_children > 0)
				$this->add_info($num_children.' '.Text::plural('COM_RENTALOTPLUS_CHILDREN',$num_children).' @ '.LARP_Util::format_money($ttax_children_each, $currency_format, $currency_symbol).' '.Text::_('COM_RENTALOTPLUS_PER_NIGHT').', '.$nights.' '.Text::_('COM_RENTALOTPLUS_NIGHTS'),
                    LARP_Util::format_money($ttax_children, $currency_format, $currency_symbol));
			if ($ttax_babies > 0)
				$this->add_info($num_babies.' '.Text::plural('COM_RENTALOTPLUS_BABIES',$num_babies).' @ '.LARP_Util::format_money($ttax_babies_each, $currency_format, $currency_symbol).' '.Text::_('COM_RENTALOTPLUS_PER_NIGHT').', '.$nights.' '.Text::_('COM_RENTALOTPLUS_NIGHTS'),
                    LARP_Util::format_money($ttax_babies, $currency_format, $currency_symbol));
            $this->add_info_total($total);
			break;
		}
	LARP_trace::trace("Tourist Tax info_text: \n$this->info_text");
	return round($total,2);
}

//-------------------------------------------------------------------------------
// Calculate the tourist tax with the rule for the unit, see ttax_rules.php
//
function calculateByRule()
{
	$booking_data = $this->booking_data;
	$rule = LARP_ttax_rules::get_rule($booking_data->unit_id ?? 0);
	if (!$rule)
		{
		LARP_trace::trace("TOURIST TAX: no rule for unit ".($booking_data->unit_id ?? 0));
		return 0;
		}
	LARP_trace::trace("TOURIST TAX rule $rule->id ($rule->rule_name), rate type $rule->rate_type, count mode $rule->count_mode");
	$seasons = LARP_ttax_rules::get_seasons($rule->seasons);
	$currency_rate = $booking_data->currency_rate;
	$is_percent = ($rule->rate_type == LARP_TTAX_RATE_PERCENT);
	$count_mode = $is_percent ? LARP_TTAX_COUNT_NIGHTS : $rule->count_mode;		// the rental price is per night
	$days = LARP_ttax_rules::charged_days($booking_data->date_from, $booking_data->date_to, $count_mode, $rule->max_days);
	$parts = LARP_ttax_rules::split_days($days, $seasons);
	$unit_text = ($count_mode == LARP_TTAX_COUNT_NIGHTS) ? 'COM_RENTALOTPLUS_TTAX_NIGHTS' : 'COM_RENTALOTPLUS_TTAX_DAYS';

// the number of people in each group. "Reduced" are some of the adults

	$adults = (int) $booking_data->num_adults;
	$reduced = min($adults, max(0, (int) ($booking_data->num_reduced ?? 0)));
	$groups = array(
		'a' => array('COM_RENTALOTPLUS_ADULTS', max(0, $adults - $reduced - (int) $rule->adults_free)),
		'r' => array('COM_RENTALOTPLUS_REDUCED', $reduced),
		'c' => array('COM_RENTALOTPLUS_CHILDREN', max(0, (int) $booking_data->num_children - (int) $rule->children_free)),
		'b' => array('COM_RENTALOTPLUS_BABIES', max(0, (int) $booking_data->num_babies - (int) $rule->babies_free)));

	$total = 0;
	foreach ($parts as $part)
		{
		$season = $seasons[$part['season']];
		$prefix = ($count_mode == LARP_TTAX_COUNT_ONCE) ? '' : $this->format_range($part['from'], $part['to']).': ';
		$days_text = ($count_mode == LARP_TTAX_COUNT_ONCE) ? '' : $part['days'].' '.Text::plural($unit_text, $part['days']).' × ';
		if ($rule->rate_type == LARP_TTAX_RATE_PERSON)
			{
			if ($season['r'] === '')							// no reduced rate: they pay the full rate
				$season['r'] = $season['a'];
			foreach ($groups as $key => $group)
				{
				$rate = (float) $season[$key] * $currency_rate;
				$amount = round($rate * $group[1] * $part['days'], 2);
				if ($amount == 0)
					continue;
				$total += $amount;
				$this->add_info($prefix.$group[1].' '.Text::plural($group[0], $group[1]).' × '.$days_text.$this->money($rate), $this->money($amount));
				}
			continue;
			}
		$rate = (float) $season['x'];
		if ($is_percent)
			{
			$nights = max(1, LARP_Util::number_of_nights($booking_data->date_from, $booking_data->date_to));
			$price = round($this->taxable_price($rule) * $part['days'] / $nights, 2);
			$amount = round($price * $rate / 100, 2);
			$text = $prefix.str_replace('.', Text::_('DECIMALS_SEPARATOR') == ',' ? ',' : '.', (string) $rate).' % × '.$this->money($price);
			}
		else
			{
			$rate = $rate * $currency_rate;
			$amount = round($rate * $part['days'], 2);
			$text = $prefix.$days_text.$this->money($rate);
			if ($count_mode == LARP_TTAX_COUNT_ONCE)
				$text = Text::_('COM_RENTALOTPLUS_FIXED_PER_BOOKING');
			}
		if ($amount == 0)
			continue;
		$total += $amount;
		$this->add_info($text, $this->money($amount));
		}
	if (count($this->info_array) > 1)
		$this->add_info_total($total);
	LARP_trace::trace("Tourist Tax info_text: \n$this->info_text");
	return round($total, 2);
}

// The price for a rate in per cent, in the currency of the booking
function taxable_price($rule)
{
	$rental = $this->booking_data->base_price;
	$extras = $this->booking_data->extras_price;
	if (!$rule->include_tax)
		{
		$rental = LARP_Util::splitGross($rental, $this->config_data->accommodation_tax_rate)['net'];
		$extras = LARP_Util::splitGross($extras, $this->config_data->extras_tax_rate)['net'];
		}
	return $rule->include_extras ? $rental + $extras : $rental;
}

function format_range($from, $to)
{
	$date_format = $this->config_data->date_format_input ?? 10;
	$text = LARP_Util::format_date($from, $date_format);
	if ($to != $from)
		$text .= ' – '.LARP_Util::format_date($to, $date_format);
	return $text;
}

function money($amount)
{
	return LARP_Util::format_money($amount, $this->currency_data->currency_format, $this->currency_data->symbol);
}

function add_info($left, $right = '')
{
    $this->info_array[] = array('left' => $left, 'right' => $right);
    $this->info_text .= $left;
    if (!empty($right))
        $this->info_text .= ' = '.$right;
    $this->info_text .= "\n";
}

function add_info_total($total)
{
    $formatted_total = LARP_Util::format_money($total, $this->currency_data->currency_format, $this->currency_data->symbol);
    $this->info_array[] = array('left' => Text::_('COM_RENTALOTPLUS_TOTAL'), 'right' => $formatted_total);
    $this->info_text .= Text::_('COM_RENTALOTPLUS_TOTAL').' = '.$formatted_total;
}

}