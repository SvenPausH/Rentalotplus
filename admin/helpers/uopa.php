<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 1 January 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;

define("LARP_UOPA_PERCENT_PER_BOOKING", 1);
define("LARP_UOPA_PERCENT_PER_PERSON", 2);
define("LARP_UOPA_PERCENT_PER_PERSON_PER_NIGHT", 3);
define("LARP_UOPA_FIXED_PER_BOOKING", 4);
define("LARP_UOPA_FIXED_PER_NIGHT", 5);
define("LARP_UOPA_FIXED_PER_PERSON", 6);
define("LARP_UOPA_FIXED_PER_PERSON_PER_NIGHT", 7);
define("LARP_UOPA_PERCENT_PER_NIGHT", 8);

#[\AllowDynamicProperties]
class LARP_uopa
{
function __construct($booking_data, $config_data, $currency_data, $unit_data)
{
    $this->booking_data = $booking_data;
    $this->config_data = $config_data;
    $this->currency_data = $currency_data;
    $this->unit_data = $unit_data;
    $this->uopa_people = 0;
	$this->uopa_text = '';
}

//-------------------------------------------------------------------------------
// Calculate the Unit Occupancy Price Adjustment for a booking
//
function calculateUopa()
{
	if ($this->unit_data->uopa_basis == 0)
		return 0;

	LARP_trace::trace("UOPA basis: ".$this->unit_data->uopa_basis);
    $booking_data = $this->booking_data;
    $unit_data = $this->unit_data;
	LARP_trace::trace(" Booking adults: ".$booking_data->num_adults.", children: ".$booking_data->num_children.", babies: ".$booking_data->num_babies);
	$num_people = $booking_data->num_adults + $booking_data->num_children;
	if ($this->config_data->sb_inc_babies)
		{
		$num_people += $booking_data->num_babies;
		LARP_trace::trace(" Booking people (including babies): $num_people");
		}
	else
		LARP_trace::trace(" Booking people (not including babies): $num_people");

	if (!is_numeric($unit_data->uopa_base))
		$unit_data->uopa_base = $num_people;
	$uopa_people = $num_people - $unit_data->uopa_base;
	if ($uopa_people <= 0)
		{
		LARP_trace::trace(" uopa_people <= 0 so no adjustment");
		return 0;
		}

	$this->uopa_people = $uopa_people;
	$currency_rate = $booking_data->currency_rate;
	$currency_format = $this->currency_data->currency_format;
	$currency_symbol = $this->currency_data->symbol;
	$nights = LARP_Util::number_of_nights($booking_data->date_from, $booking_data->date_to);
	$booking_cost = $booking_data->base_price;
	if (!is_numeric($unit_data->uopa_amount))
		$unit_data->uopa_amount = 0;
	LARP_trace::trace(" people: $uopa_people, booking cost: $booking_cost, nights: $nights, amount: ".$unit_data->uopa_amount.", Currency_rate = $currency_rate");

	$calculated_amount = 0;
	switch ($unit_data->uopa_basis)
		{
		case LARP_UOPA_PERCENT_PER_BOOKING:
			LARP_trace::trace(" PERCENT_PER_BOOKING");
			$calculated_amount = $booking_cost * $unit_data->uopa_amount / 100;
			break;

		case LARP_UOPA_PERCENT_PER_PERSON:
			LARP_trace::trace(" PERCENT_PER_PERSON");
			$calculated_amount = $booking_cost * $uopa_people * $unit_data->uopa_amount / 100;
			break;

		case LARP_UOPA_PERCENT_PER_NIGHT:
			LARP_trace::trace(" PERCENT_PER_NIGHT");
			$calculated_amount = $booking_cost * $nights * $unit_data->uopa_amount / 100;
			break;

		case LARP_UOPA_PERCENT_PER_PERSON_PER_NIGHT:
			LARP_trace::trace(" PERCENT_PER_PERSON_PER_NIGHT");
			$calculated_amount = $booking_cost * $uopa_people * $nights * $unit_data->uopa_amount / 100;
			break;

		case LARP_UOPA_FIXED_PER_BOOKING:
			LARP_trace::trace(" FIXED_PER_BOOKING");
			$calculated_amount = $unit_data->uopa_amount * $currency_rate;
			break;

		case LARP_UOPA_FIXED_PER_NIGHT:
			LARP_trace::trace(" FIXED_PER_NIGHT");
			$calculated_amount = $nights * $unit_data->uopa_amount * $currency_rate;
			break;

		case LARP_UOPA_FIXED_PER_PERSON:
			LARP_trace::trace(" FIXED_PER_PERSON");
			$calculated_amount = $uopa_people * $unit_data->uopa_amount * $currency_rate;
			break;

		case LARP_UOPA_FIXED_PER_PERSON_PER_NIGHT:
			LARP_trace::trace(" FIXED_PER_PERSON_PER_NIGHT");
			$calculated_amount = $uopa_people * $nights * $unit_data->uopa_amount * $currency_rate;
			break;
		}

	$calculated_amount = round($calculated_amount,2);
	$formatted_amount = LARP_Util::format_money($calculated_amount, $currency_format, $currency_symbol);
	LARP_trace::trace(" UOPA amount: $calculated_amount => $formatted_amount");
	if ($calculated_amount != 0)
		$this->uopa_text = ' ('.Text::sprintf('COM_RENTALOTPLUS_WITH_OCCUPANCY_SUPPLEMENT_X', $formatted_amount).')';

	return $calculated_amount;
}

}