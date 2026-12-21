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

class RentalotplusModelCheck extends LARP_model
{

// -------------------------------------------------------------------------------
// Returns a response code and a message
// Response codes are:
//  GA_DATE_ERROR
//  GA_NOT_START_OF_PERIOD
//  GA_NOT_END_OF_PERIOD
//  GA_LESS_THAN_MIN_DAYS
//  GA_NOT_AVAILABLE
//  GA_AVAILABLE
//
function get_availability(&$response_message, &$price_rows, $context, $currency_data, $config_data, $unit_data, $backend_booking_model)
{
// commented out at 18.03, so we now show "Please enter ... date" on forms with empty context
//	if (empty($context['datefrom_yyyy_mm_dd']) && empty($context['dateto_yyyy_mm_dd']))
//		return GA_VALID;

	$response_message = LARP_Util::validate_dates($context, false);
	if (!empty($response_message))
		return GA_DATE_ERROR;

// validate the earliest booking date

	$today_yyyy_mm_dd = date('Y-m-d');
	$days_from_now = LARP_Util::number_of_nights($today_yyyy_mm_dd, $context['datefrom_yyyy_mm_dd']);
	if ($days_from_now < $config_data->sb_days_in_advance)
        {
		if ($config_data->sb_days_in_advance == 1)
			$response_message = Text::_('COM_RENTALOTPLUS_MIN_1DAY_IN_ADVANCE');
		else
	        $response_message = Text::sprintf('COM_RENTALOTPLUS_MIN_DAYS_IN_ADVANCE', $config_data->sb_days_in_advance);
        return GA_TOO_CLOSE;
        }

// validate the minimum number of days

	$effective_unit_data = LARP_Util::get_effective_unit_data($unit_data, $context['datefrom_yyyy_mm_dd'], $context['dateto_yyyy_mm_dd']);
	$effective_min_nights = $effective_unit_data['min_nights'];
	$effective_max_nights = $effective_unit_data['max_nights'];

	$number_of_days = LARP_Util::number_of_nights($context['datefrom_yyyy_mm_dd'], $context['dateto_yyyy_mm_dd']);
	if ( ($effective_min_nights > 0) && ($number_of_days < $effective_min_nights) )
        {
        $response_message = Text::sprintf('COM_RENTALOTPLUS_MIN_DATES_INVALID', $effective_min_nights);
        return GA_LESS_THAN_MIN_DAYS;
        }
	
// validate the maximum number of days

	if ( ($effective_max_nights > 0) && ($number_of_days > $effective_max_nights) )
        {
        $response_message = Text::sprintf('COM_RENTALOTPLUS_MAX_DAYS_INVALID', $effective_max_nights);
        return GA_MORE_THAN_MAX_DAYS;
        }

// validate voucher code if we have one

	if (!empty($backend_booking_model->_data->voucher_code))
		if ($backend_booking_model->getVoucherByCode($backend_booking_model->_data->voucher_code) == false)
			{
			$response_code = GA_BAD_VOUCHER;
			$response_message = Text::_('COM_RENTALOTPLUS_VOUCHER_CODE_INVALID');
			return $response_code;
			}

// The next checks need some initialisation in the back end booking model

	$backend_booking_model->_data->unit_id = $context['unit_id'];
	$backend_booking_model->_data->date_from = $context['datefrom_yyyy_mm_dd'];
	$backend_booking_model->_data->date_to = $context['dateto_yyyy_mm_dd'];
	$backend_booking_model->_data->currency = $currency_data->code;
	$backend_booking_model->_data->currency_rate = $currency_data->customer_rate;
	
// Check the start and end dates against the price period start and end

	if ($config_data->sb_force_start == 1)
		if (!$backend_booking_model->checkForceDate('start'))
			{
			LARP_trace::trace("get_availability() for Unit: ".$context['unit_id']. " returning GA_NOT_START_OF_PERIOD: Arrival date not start of price period");
			$date_info = LARP_util::get_date_info();
			$response_message = Text::_($date_info['force_arrive_error']);
			return GA_NOT_START_OF_PERIOD;
			}
			
	if ($config_data->sb_force_end == 1)
		if (!$backend_booking_model->checkForceDate('end'))
			{
			LARP_trace::trace("get_availability() for Unit: ".$context['unit_id']. " returning GA_NOT_END_OF_PERIOD: Departure date not end of price period");
			$date_info = LARP_util::get_date_info();
			$response_message = Text::_($date_info['force_depart_error']);
			return GA_NOT_END_OF_PERIOD;
			}

// Check we have prices for all the requested dates and calculate the total price

	$check = $backend_booking_model->calculateBookingPrices($config_data, $unit_data, $response_message, $price_rows, $currency_data);
	if (!$check)
		return GA_NOT_AVAILABLE;		// prices missing - calculateBookingPrices() has set the response_message

// Check for booking overlaps

	$check = $backend_booking_model->checkForBookingOverlaps($response_message);
	if (!$check)
		{
		$response_message = Text::_('COM_RENTALOTPLUS_DATES_BOOKED'); // overwrite the detailed message
		return GA_NOT_AVAILABLE;		// booked
		}

// Return the formatted price

	$response_message = LARP_Util::format_money($backend_booking_model->_data->base_price, $currency_data->currency_format, $currency_data->symbol);
	return GA_AVAILABLE;
}
	
}