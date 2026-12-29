<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 12 April 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;

define("T_NAME",             "%T_NAME%");
define("T_SALUTATION",       "%T_SALUTATION%");
define("T_TITLE",            "%T_TITLE%");
define("T_FORENAME",         "%T_FORENAME%");
define("T_FORENAMES",        "%T_FORENAMES%");
define("T_SURNAME",          "%T_SURNAME%");
define("T_ADDRESS",          "%T_ADDRESS%");
define("T_HOME_PHONE",       "%T_HOME_PHONE%");
define("T_MOBILE_PHONE",     "%T_MOBILE_PHONE%");
define("T_BASE_PRICE",       "%T_BASE_PRICE%");
define("T_PAYMENT_AMOUNT_1", "%T_PAYMENT_AMOUNT_1%");
define("T_PAYMENT_DATE_1",   "%T_PAYMENT_DATE_1%");
define("T_PAYMENT_AMOUNT_2", "%T_PAYMENT_AMOUNT_2%");
define("T_PAYMENT_DATE_2",   "%T_PAYMENT_DATE_2%");
define("T_PAYMENT_AMOUNT_3", "%T_PAYMENT_AMOUNT_3%");
define("T_PAYMENT_DATE_3",   "%T_PAYMENT_DATE_3%");
define("T_PAYMENT_AMOUNT_4", "%T_PAYMENT_AMOUNT_4%");
define("T_PAYMENT_DATE_4",   "%T_PAYMENT_DATE_4%");
define("T_AMOUNT_DUE",       "%T_AMOUNT_DUE%");
define("T_DATE_DUE",         "%T_DATE_DUE%");
define("T_START_DATE",       "%T_START_DATE%");
define("T_END_DATE",         "%T_END_DATE%");
define("T_START_DAY",        "%T_START_DAY%");
define("T_END_DAY",          "%T_END_DAY%");
define("T_UNIT_NAME",        "%T_UNIT_NAME%");
define("T_B_REF",            "%T_B_REF%");
define("T_EMAIL",            "%T_EMAIL%");
define("T_B_DETAILS",        "%T_B_DETAILS%");
define("T_EXTRAS_PRICE",     "%T_EXTRAS_PRICE%");
define("T_EXTRAS",           "%T_EXTRAS%");
define("T_TOTAL_COST",       "%T_TOTAL_COST%");
define("T_TOTAL_DUE",        "%T_TOTAL_DUE%");
define("T_PAYMENT_LINK",     "%T_PAYMENT_LINK%");       // superceded at v13.00 by %T_MYBOOKING_LINK% but will remain here forever
define("T_MYBOOKING_LINK",   "%T_MYBOOKING_LINK%");     // 13.00
define("T_AMOUNT_PAID",      "%T_AMOUNT_PAID%");
define("T_LEAD_SOURCE",      "%T_LEAD_SOURCE%");
define("T_VOUCHER_CODE",     "%T_VOUCHER_CODE%");
define("T_TOTAL_DUE_NOW",    "%T_TOTAL_DUE_NOW%");
define("T_B_NOTES",          "%T_B_NOTES%");
define("T_UDF1",             "%T_UDF1%");
define("T_UDF2",             "%T_UDF2%");
define("T_UDF3",             "%T_UDF3%");
define("T_UDF4",             "%T_UDF4%");
define("T_UDF5",             "%T_UDF5%");
define("T_UDL1",             "%T_UDL1%");
define("T_EXTRAS_NET",       "%T_EXTRAS_NET%");         // 13.00
define("T_EXTRAS_TAX",       "%T_EXTRAS_TAX%");         // 13.00
define("T_BASE_NET",         "%T_BASE_NET%");           // 13.00
define("T_BASE_TAX",         "%T_BASE_TAX%");           // 13.00
define("T_DISCOUNT",         "%T_DISCOUNT%");           // 13.00
define("T_DEPOSIT",          "%T_DEPOSIT%");            // 13.00
define("T_SITE_URL",         "%T_SITE_URL%");           // 13.00
define("T_SITE_NAME",        "%T_SITE_NAME%");          // 13.00
define("T_DATE_TODAY",       "%T_DATE_TODAY%");         // 13.00
define("T_TOTAL_NET",        "%T_TOTAL_NET%");          // 13.00
define("T_TOTAL_TAX",        "%T_TOTAL_TAX%");          // 13.00
define("T_ADDRESS1",         "%T_ADDRESS1%");           // 14.01
define("T_ADDRESS2",         "%T_ADDRESS2%");           // 14.01
define("T_CITY",             "%T_CITY%");               // 14.01
define("T_POSTCODE",         "%T_POSTCODE%");           // 14.01
define("T_COUNTY",           "%T_COUNTY%");             // 14.01
define("T_COUNTRY",          "%T_COUNTRY%");            // 14.01
define("T_NUM_ADULTS",       "%T_NUM_ADULTS%");         // 14.04
define("T_NUM_CHILDREN",     "%T_NUM_CHILDREN%");       // 14.04
define("T_NUM_REDUCED",      "%T_NUM_REDUCED%");        // 22.32
define("T_INITIAL",          "%T_INITIAL%");            // 22.32
define("T_GUESTS",           "%T_GUESTS%");             // 22.32
define("T_NIGHT_PRICE",      "%T_NIGHT_PRICE%");        // 22.32
define("T_NUM_BABIES",       "%T_NUM_BABIES%");         // 14.04
define("T_NUM_PEOPLE",       "%T_NUM_PEOPLE%");         // 14.05
define("T_NIGHTS",           "%T_NIGHTS%");             // 14.05
define("T_DAYS",             "%T_DAYS%");               // 14.05
define("T_BOOKING_DATE",     "%T_BOOKING_DATE%");       // 14.05
define("T_TOTAL_PRICE",      "%T_TOTAL_PRICE%");        // 17.00
define("T_FULL_PRICE",       "%T_FULL_PRICE%");         // 17.00
define("T_FULL_NET",         "%T_FULL_NET%");           // 17.00
define("T_FULL_TAX",         "%T_FULL_TAX%");           // 17.00
define("T_TOURIST_TAX",      "%T_TOURIST_TAX%");        // 19.00
define("T_TOURIST_TAX_DETAIL","%T_TOURIST_TAX_DETAIL%"); // 19.00
define("T_UOPA_AMOUNT",      "%T_UOPA_AMOUNT%");         // 19.05
define("T_UOPA_PEOPLE",      "%T_UOPA_PEOPLE%");         // 19.05
define("T_PG_INV_LINK",      "%T_PG_INVOICE_LINK%");     // 20.07
define("T_DATE_TIME",        "%T_DATE_TIME%");           // 21.04

define("T_ANREDE",             "%T_ANREDE%");

class LARP_email
{

//-------------------------------------------------------------------------------
// Make the link to the "My Booking" page
//
static function makeMyBookingLink($booking_data)
{
	$id_param = 'id='.$booking_data->lid;
	$link = LARP_Util::get_view_url('mybooking', $id_param, $booking_data->language);
	return $link;
}

// -------------------------------------------------------------------------------
// Calculate the next payment due
// Returns 1, 2, 3, or 4, or 0 if no payment is due
//
static function getNextPaymentDue($booking_data)
{
	$index = 0;
	if (($booking_data->payment4_amount > 0) and (!$booking_data->payment4_paid))
		$index = 4;
	if (($booking_data->payment3_amount > 0) and (!$booking_data->payment3_paid))
		$index = 3;
	if (($booking_data->payment2_amount > 0) and (!$booking_data->payment2_paid))
		$index = 2;
	if (($booking_data->payment1_amount > 0) and (!$booking_data->payment1_paid))
		$index = 1;
	return $index;
}

// -------------------------------------------------------------------------------
// Calculate the total amount paid to date
//
static function getTotalPaid($booking_data)
{
	$total_paid = 0;
	for ($i=1; $i < 5; $i++)
		{
		$payment_check = 'payment'.$i.'_paid';
		$payment_amount = 'payment'.$i.'_amount';
		if ($booking_data->$payment_check == 1)
			$total_paid += $booking_data->$payment_amount;
		}
	return $total_paid;
}

//-------------------------------------------------------------------------------
// Resolve an email variable
//
static function email_resolve(&$booking_data, $variable, $date_format)
{
	if (empty($booking_data))
        {
        LARP_trace::trace("Error: email_resolve() called without booking data");
		return '***';
        }
        
// a date variable can have its own format, e.g. %T_START_DATE:Y.m.d%

	if (preg_match('/^(%T_[A-Z0-9_]*DATE[A-Z0-9_]*):([^;%]+)(.*)$/', $variable, $matches))
		{
		$variable = $matches[1].$matches[3];
		$date_format = trim($matches[2]);
		}

// if the variable has a default value, extract it
// e.g %T_PAYMENT_AMOUNT_1;Already Paid%

    $parts = explode(';', $variable);
    if (!empty($parts[1]))
        {
        $new_variable = $parts[0].'%';
        $default_value = trim($parts[1], ' %');
        LARP_trace::trace("Variable $variable splits to $new_variable with default value $default_value");
        $variable = $new_variable;
        }
		
	$value = '';
	switch ($variable)
		{
		case T_NAME:
			$value = LARP_Util::full_name($booking_data->salutation, $booking_data->forenames, $booking_data->surname);
            break;
            
		case T_SALUTATION:
			if (empty($booking_data->salutation))
				{
				if (empty($booking_data->forenames))
					$value = $booking_data->surname;
				else
					$value = strtok($booking_data->forenames,' ');  // just the first forename
				}
			else
				$value = LARP_Util::full_name($booking_data->salutation, $booking_data->forenames, $booking_data->surname, 0);
            break;
            
		case T_TITLE:
			$value = $booking_data->salutation;		// the 'salutation' contains the person's title
            break;
            
		case T_FORENAME:
            $words = explode(' ',$booking_data->forenames);     // 13.01.03 - str_word_count() didn't work in Russian
            if (count($words) > 0)
    			$value = $words[0];
            break;
            
		case T_INITIAL:
			$initial = mb_substr(trim((string) $booking_data->forenames), 0, 1, 'UTF-8');
			$value = ($initial === '') ? '' : $initial.'.';
            break;

		case T_FORENAMES:
			$value = $booking_data->forenames;
            break;
            
		case T_SURNAME:
			$value = $booking_data->surname;
            break;
            
		case T_ADDRESS:
			require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/address_helper.php';
			$value = LARP_address::full_address($booking_data->address1, $booking_data->address2, $booking_data->city, $booking_data->county, $booking_data->postcode, $booking_data->country);
            break;
            
        case T_ADDRESS1: 
			$value = $booking_data->address1;
            break;
        case T_ADDRESS2:
			$value = $booking_data->address2;
            break;
        case T_CITY:
			$value = $booking_data->city;
            break;
        case T_POSTCODE:
			$value = $booking_data->postcode;
            break;
        case T_COUNTY:
			$value = $booking_data->county;
            break;
        case T_COUNTRY:
			if (strlen($booking_data->country) == 2)
				{
				require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/address_helper.php';
				$value = LARP_address::get_country_name($booking_data->country);
				}
			else
				$value = $booking_data->country;
            break;
            
		case T_HOME_PHONE:
			$value = $booking_data->phone_home;
            break;
            
		case T_MOBILE_PHONE:
			$value = $booking_data->phone_mobile;
            break;
            
		case T_PAYMENT_AMOUNT_1:
   			$value = LARP_Util::format_money($booking_data->payment1_amount, $booking_data->currency_format, $booking_data->currency_symbol);
            break;
            
		case T_PAYMENT_DATE_1:
            $value = LARP_Util::format_date($booking_data->payment1_due, $date_format);
            break;
            
		case T_PAYMENT_AMOUNT_2:
   			$value = LARP_Util::format_money($booking_data->payment2_amount, $booking_data->currency_format, $booking_data->currency_symbol);
            break;
            
		case T_PAYMENT_DATE_2:
			$value = LARP_Util::format_date($booking_data->payment2_due, $date_format);
            break;
            
		case T_PAYMENT_AMOUNT_3:
   			$value = LARP_Util::format_money($booking_data->payment3_amount, $booking_data->currency_format, $booking_data->currency_symbol);
            break;
            
		case T_PAYMENT_DATE_3:
  			$value = LARP_Util::format_date($booking_data->payment3_due, $date_format);
            break;
            
		case T_PAYMENT_AMOUNT_4:
   			$value = LARP_Util::format_money($booking_data->payment4_amount, $booking_data->currency_format, $booking_data->currency_symbol);
            break;
            
		case T_PAYMENT_DATE_4:
			$value = LARP_Util::format_date($booking_data->payment4_due, $date_format);
            break;
            
		case T_AMOUNT_DUE:
			$i = self::getNextPaymentDue($booking_data);
			if ($i == 0)
				$value = '0';
			else
				{
				$payment_amount_field = 'payment'.$i.'_amount';
				$value = LARP_Util::format_money($booking_data->$payment_amount_field, $booking_data->currency_format, $booking_data->currency_symbol);
				}
            break;
                
		case T_DATE_DUE:
			$i = self::getNextPaymentDue($booking_data);
			if ($i == 0)
				$value = 0;
			else
				{
				$payment_due_field = 'payment'.$i.'_due';
				$value = LARP_Util::format_date($booking_data->$payment_due_field, $date_format);
				}
            break;
                
		case T_START_DATE:
			$value = LARP_Util::format_date($booking_data->date_from, $date_format);
            break;
            
		case T_START_DAY:
			$value = LARP_Util::format_date($booking_data->date_from, 17);
            break;
            
		case T_END_DATE:
			$value = LARP_Util::format_date($booking_data->date_to, $date_format);
            break;
            
		case T_END_DAY:
			$value = LARP_Util::format_date($booking_data->date_to, 17);
            break;
            
		case T_UNIT_NAME:
			$value = $booking_data->unit_name;
            break;
            
		case T_B_REF:
			$value = $booking_data->booking_ref;
            break;
            
		case T_EMAIL:
			$value = $booking_data->email;
            break;
            
		case T_B_DETAILS:
            if (isset($booking_data->_combined_comments))       // only set if called from the front end enquiry controller
                $value = $booking_data->_combined_comments;
            else
    			$value = $booking_data->comments;
            break;

        case T_B_NOTES:
            $value = $booking_data->comments;
            break;

		case T_EXTRAS_PRICE:
   			$value = LARP_Util::format_money($booking_data->extras_price, $booking_data->currency_format, $booking_data->currency_symbol);
            break;
            
        case T_EXTRAS_NET:
            $extras_tax_rate = self::getConfigItem('extras_tax_rate');
			$parts = LARP_Util::splitGross($booking_data->extras_price, $extras_tax_rate);
			$value = LARP_Util::format_money($parts['net'], $booking_data->currency_format, $booking_data->currency_symbol);
            break;
            
        case T_EXTRAS_TAX:
            $extras_tax_rate = self::getConfigItem('extras_tax_rate');
			$parts = LARP_Util::splitGross($booking_data->extras_price, $extras_tax_rate);
			$value = LARP_Util::format_money($parts['tax'], $booking_data->currency_format, $booking_data->currency_symbol);
            break;
            
		case T_NIGHT_PRICE:
			$nights = max(1, LARP_Util::number_of_nights($booking_data->date_from, $booking_data->date_to));
			$value = LARP_Util::format_money($booking_data->base_price / $nights, $booking_data->currency_format, $booking_data->currency_symbol);
            break;

		case T_BASE_PRICE:
			$value = LARP_Util::format_money($booking_data->base_price, $booking_data->currency_format, $booking_data->currency_symbol);
            break;
            
        case T_BASE_NET:
			$accommodation_tax_rate = self::getConfigItem('accommodation_tax_rate');
			$parts = LARP_Util::splitGross($booking_data->base_price, $accommodation_tax_rate);
			$value = LARP_Util::format_money($parts['net'], $booking_data->currency_format, $booking_data->currency_symbol);
            break;
            
        case T_BASE_TAX:
            $accommodation_tax_rate = self::getConfigItem('accommodation_tax_rate');
			$parts = LARP_Util::splitGross($booking_data->base_price, $accommodation_tax_rate);
			$value = LARP_Util::format_money($parts['tax'], $booking_data->currency_format, $booking_data->currency_symbol);
            break;

		case T_FULL_PRICE:
			$full_price = $booking_data->base_price + $booking_data->discount;
			$value = LARP_Util::format_money($full_price, $booking_data->currency_format, $booking_data->currency_symbol);
			break;
            
		case T_FULL_NET:
			$full_price = $booking_data->base_price + $booking_data->discount;
			$accommodation_tax_rate = self::getConfigItem('accommodation_tax_rate');
			$parts = LARP_Util::splitGross($full_price, $accommodation_tax_rate);
			$value = LARP_Util::format_money($parts['net'], $booking_data->currency_format, $booking_data->currency_symbol);
			break;

		case T_FULL_TAX:
			$full_price = $booking_data->base_price + $booking_data->discount;
			$accommodation_tax_rate = self::getConfigItem('accommodation_tax_rate');
			$parts = LARP_Util::splitGross($full_price, $accommodation_tax_rate);
			$value = LARP_Util::format_money($parts['tax'], $booking_data->currency_format, $booking_data->currency_symbol);
			break;

		case T_TOTAL_PRICE:
			$total = $booking_data->base_price + $booking_data->extras_price + $booking_data->tourist_tax;
			$value = LARP_Util::format_money($total, $booking_data->currency_format, $booking_data->currency_symbol);
			break;

        case T_TOTAL_NET:
            $extras_tax_rate = self::getConfigItem('extras_tax_rate');
            $extras_parts = LARP_Util::splitGross($booking_data->extras_price, $extras_tax_rate);
            $accommodation_tax_rate = self::getConfigItem('accommodation_tax_rate');
            $accommodation_parts = LARP_Util::splitGross($booking_data->base_price, $accommodation_tax_rate);
            $total_net = $accommodation_parts['net'] + $extras_parts['net'];
   			$value = LARP_Util::format_money($total_net, $booking_data->currency_format, $booking_data->currency_symbol);
            break;
            
        case T_TOTAL_TAX:
            $extras_tax_rate = self::getConfigItem('extras_tax_rate');
            $extras_parts = LARP_Util::splitGross($booking_data->extras_price, $extras_tax_rate);
            $accommodation_tax_rate = self::getConfigItem('accommodation_tax_rate');
            $accommodation_parts = LARP_Util::splitGross($booking_data->base_price, $accommodation_tax_rate);
            $total_tax = $accommodation_parts['tax'] + $extras_parts['tax'] + $booking_data->tourist_tax;
   			$value = LARP_Util::format_money($total_tax, $booking_data->currency_format, $booking_data->currency_symbol);
            break;
            
		case T_EXTRAS:
			if (isset($booking_data->_extras_details))
				$value = $booking_data->_extras_details;		// not a real database column but should have been setup
			else
				$value = '';									// just in case
            break;
        case T_ANREDE:				// the greeting for the guest's title: %T_ANREDE% %T_SALUTATION%
            $male_titles = array_filter(array_map('trim', explode(',', mb_strtolower(Text::_('COM_RENTALOTPLUS_SALUTATION_MALE_TITLES'), 'UTF-8'))));
            $title = mb_strtolower(trim((string) $booking_data->salutation), 'UTF-8');
            $value = in_array($title, $male_titles, true) ? Text::_('COM_RENTALOTPLUS_SALUTATION_MALE') : Text::_('COM_RENTALOTPLUS_SALUTATION_FEMALE');
            break;

        case T_DISCOUNT:
   			$value = LARP_Util::format_money($booking_data->discount, $booking_data->currency_format, $booking_data->currency_symbol);
            break;
                
        case T_DEPOSIT:
   			$value = LARP_Util::format_money($booking_data->security_price, $booking_data->currency_format, $booking_data->currency_symbol);
            break;
                
		case T_TOTAL_COST:
            $total_cost = $booking_data->base_price + $booking_data->security_price + $booking_data->extras_price + $booking_data->tourist_tax;
			$value = LARP_Util::format_money($total_cost, $booking_data->currency_format, $booking_data->currency_symbol);
            break;
            
		case T_TOTAL_DUE:
			$balance = 0;
			if (($booking_data->payment1_amount > 0) && (!$booking_data->payment1_paid))
				$balance += $booking_data->payment1_amount;
			if (($booking_data->payment2_amount > 0) && (!$booking_data->payment2_paid))
				$balance += $booking_data->payment2_amount;
			if (($booking_data->payment3_amount > 0) && (!$booking_data->payment3_paid))
				$balance += $booking_data->payment3_amount;
			if (($booking_data->payment4_amount > 0) && (!$booking_data->payment4_paid))
				$balance += $booking_data->payment4_amount;
   			$value = LARP_Util::format_money($balance, $booking_data->currency_format, $booking_data->currency_symbol);
            break;
            
		case T_TOTAL_DUE_NOW:
			$balance = 0;
			if (($booking_data->payment1_amount > 0) && ($booking_data->payment1_due <= date('Y-m-d')) && (!$booking_data->payment1_paid))
				$balance += $booking_data->payment1_amount;
			if (($booking_data->payment2_amount > 0) && ($booking_data->payment2_due <= date('Y-m-d')) && (!$booking_data->payment2_paid))
				$balance += $booking_data->payment2_amount;
			if (($booking_data->payment3_amount > 0) && ($booking_data->payment3_due <= date('Y-m-d')) && (!$booking_data->payment3_paid))
				$balance += $booking_data->payment3_amount;
			if (($booking_data->payment4_amount > 0) && ($booking_data->payment4_due <= date('Y-m-d')) && (!$booking_data->payment4_paid))
				$balance = $booking_data->payment4_amount;
   			$value = LARP_Util::format_money($balance, $booking_data->currency_format, $booking_data->currency_symbol);
            break;
            
		case T_PAYMENT_LINK:    // makes a "new window" link
			$link = self::makeMyBookingLink($booking_data);
			$value = '<a href="'.htmlspecialchars($link).'" target="_blank">'.htmlspecialchars($link).'</a>';
            break;
        
        case T_MYBOOKING_LINK:  // normal link
			$link = self::makeMyBookingLink($booking_data);
			$value = '<a href="'.htmlspecialchars($link).'">'.htmlspecialchars($link).'</a>';
            break;
            
		case T_AMOUNT_PAID:
            $amount = self::getTotalPaid($booking_data);
   			$value = LARP_Util::format_money($amount, $booking_data->currency_format, $booking_data->currency_symbol);
            break;
            
		case T_LEAD_SOURCE:
			if (isset($booking_data->leadsource_name))
				$value = $booking_data->leadsource_name;
            break;
            
        case T_VOUCHER_CODE:
            $value = $booking_data->voucher_code;
            break;
            
        case T_UDF1:
            $value = $booking_data->udf1;
            break;
            
        case T_UDF2:
            $value = $booking_data->udf2;
            break;
            
        case T_UDF3:
            $value = $booking_data->udf3;
            break;
            
        case T_UDF4:
            $value = $booking_data->udf4;
            break;
            
        case T_UDF5:
            $value = $booking_data->udf5;
            break;
            
        case T_UDL1:
            if (empty($booking_data->udl1_value))
                $value = '';
            else
                $value = $booking_data->udl1_value;
            break;
                
        case T_NUM_ADULTS:
            $value = $booking_data->num_adults;
            break;
            
        case T_NUM_REDUCED:
            $value = (int) ($booking_data->num_reduced ?? 0);
            break;

        case T_NUM_CHILDREN:
            $value = $booking_data->num_children;
            break;

        case T_NUM_BABIES:
            $value = $booking_data->num_babies;
            break;

		case T_NUM_PEOPLE:
            $value = $booking_data->num_adults + $booking_data->num_children + $booking_data->num_babies;
            break;
            
        case T_GUESTS:
            $value = self::getGuestsText($booking_data);
            break;

        case T_SITE_URL:
            $value = Uri::root();
            break;
            
        case T_DATE_TODAY:
            $value = LARP_Util::format_date(date('Y-m-d'), $date_format);
            break;

		case T_DATE_TIME:
            $value = LARP_Util::format_date(date('Y-m-d'), $date_format).' '.date('H:i');
			break;
            
        case T_SITE_NAME:
            $app = Factory::getApplication();
            $value = $app->get('sitename');
            break;

		case T_NIGHTS:
			$value = LARP_Util::number_of_nights($booking_data->date_from, $booking_data->date_to);
            break;

		case T_DAYS:
			$value = LARP_Util::number_of_nights($booking_data->date_from, $booking_data->date_to);
			$value ++;
            break;

		case T_BOOKING_DATE:
			$value = LARP_Util::format_date($booking_data->date_booked, $date_format);
            break;

		case T_TOURIST_TAX:
   			$value = LARP_Util::format_money($booking_data->tourist_tax, $booking_data->currency_format, $booking_data->currency_symbol);
            break;

		case T_TOURIST_TAX_DETAIL:
			$value = str_replace("\n", ", ", trim(str_replace("\r", '', (string) $booking_data->tourist_tax_detail)));
            break;

		case T_UOPA_AMOUNT:
   			$value = LARP_Util::format_money($booking_data->uopa_amount, $booking_data->currency_format, $booking_data->currency_symbol);
            break;

		case T_UOPA_PEOPLE:
			if (empty($booking_data->uopa_people))
				$value = 0;
			else
	   			$value = $booking_data->uopa_people;
            break;

		case T_PG_INV_LINK:
			if (empty($booking_data->payment_ids))
				{
				$value = '';
				break;
				}
			$tids = explode(',', $booking_data->payment_ids);
			$tid = end($tids);
			require_once JPATH_ADMINISTRATOR.'/components/com_payage/api.php';
			$value = PayageApi::get_invoice_link($tid);
			$value = ($value) ? $value : '';
			break;

		default: $value = '';
		}
        
    if (empty($value) && isset($default_value))
        $value = $default_value;

    return $value;
}

//-------------------------------------------------------------------------------
// Get a config item when we don't have the config model
//
static function getConfigItem($name)
{
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/config_base.php';
    $config_model = new RentalotplusModelConfig_Base;
    return $config_model->getData($name);
}

//-------------------------------------------------------------------------------
// Get the number of guests as text, e.g. "4 people and 2 dogs"
// An extra is counted if it has a guest label. This is the singular and the plural: "dog|dogs"
//
static function getGuestsText($booking_data)
{
	$num_people = (int) $booking_data->num_adults + (int) $booking_data->num_children + (int) $booking_data->num_babies;
	$parts = array($num_people.' '.Text::plural('COM_RENTALOTPLUS_GUESTS', $num_people));
	if (!empty($booking_data->id))
		{
		require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/extra.php';
		$extra_model = new RentalotplusModelExtra;
		foreach ($extra_model->getBookedExtras($booking_data->id) as $extra)
			{
			$labels = array_map('trim', explode('|', $extra->guest_label));
			if ($labels[0] !== '')
				$parts[] = ((int) $extra->quantity).' '.(($extra->quantity == 1) ? $labels[0] : ($labels[1] ?? $labels[0]));
			}
		}
	$last = array_pop($parts);
	return empty($parts) ? $last : implode(', ', $parts).' '.Text::_('COM_RENTALOTPLUS_AND').' '.$last;
}

//-------------------------------------------------------------------------------
// Merge an email template with booking data
// The booking data should be in getOneEmail() format, i.e. including unit and currency information
// Anything in curly brackets is removed if any variable within the curly brackets resolves to blank	
// For example {Pay online at %T_PAYMENT_LINK%} is completely removed if %T_PAYMENT_LINK% resolves blank
// $booking_data must be augmented with: currency_symbol, currency_format, unit_name
//  + optional: leadsource_name, _extras_details
//
static function email_merge(&$booking_data, $template_text, $date_format)
{
    LARP_trace::trace("email_merge ".$template_text);
	$text = $template_text;
	$curly_regex = "#{(.*?)}#s";            // anything between { and }, case insensitive
	$variable_regex = "#%T_*(.*?)%#s";      // anything between %T_ and %, case insensitive

// repeat the table rows for the items of the booking

	if (strpos($text, '%T_ITEM_') !== false)
		$text = self::merge_items($booking_data, $text);

// get a list of all conditional texts, i.e. anything inside { ... }

	preg_match_all($curly_regex, $text, $curly_matches, PREG_SET_ORDER);
	foreach ($curly_matches as $curly_match)		// iterate conditional blocks
		{
		$keepit = true;
		preg_match_all($variable_regex, $curly_match[0], $variable_matches, PREG_SET_ORDER);
        $num_variable_matches = count($variable_matches);
		foreach ($variable_matches as $variable_match)
			{
			$resolved_text = self::email_resolve($booking_data, $variable_match[0], $date_format);
			$currency_symbol = (empty($booking_data->currency_symbol)?'':$booking_data->currency_symbol);  // we don't have this for enquiries
			if (empty($resolved_text) || LARP_Util::is_money_zero($resolved_text, $currency_symbol))
				{
				$keepit = false;			// if any variable is blank, don't keep this conditional text
				break;						// no point resolving any more
				}
			}
		if ($keepit)
			{
            if ($num_variable_matches == 0)
                $keep_text = $curly_match[0];               // if there were no variables, keep the text and keep the { } brackets
            else
    			$keep_text = trim($curly_match[0],'{}');    // if there were variables, keep the text and strip the { } brackets
			$text = str_replace($curly_match[0], $keep_text, $text);
			}
		else
			$text = str_replace($curly_match[0], '', $text); // if there were any empty variables, strip the entire { block }
		}

// resolve variables

	preg_match_all($variable_regex, $text, $variable_matches, PREG_SET_ORDER);
	foreach ($variable_matches as $match)
		{
		$resolved_text = self::email_resolve($booking_data, $match[0], $date_format);
        LARP_trace::trace('   '.$match[0].' => '.$resolved_text);
		$text = str_replace($match[0], $resolved_text, $text);
		}

// resolve conditional text	using %IF("First operand", "Condition", "Second operand", "True value", "False value")%	

   	$if_regex = "#%IF\((.*?)\)%#s";
	preg_match_all($if_regex, $text, $matches, PREG_SET_ORDER);
	foreach ($matches as $match)
        {
        $resolved_text = self::resolve_if($booking_data, $match[1]);
		LARP_trace::trace('   '.$match[0].' => '.$resolved_text);			
        $pos = strpos($text, $match[0]);
        if ($pos !== false)
            $text = substr_replace($text, $resolved_text, $pos, strlen($match[0]));
        }

// %!T_NAME% is not a variable, it shows the name of the variable: %T_NAME%

	$text = preg_replace('/%!(?=T_|IF\()/', '%', $text);

    LARP_trace::trace("Merged text:\n".$text);
	return $text;
}

//-------------------------------------------------------------------------------
// Repeat each table row with %T_ITEM_NAME% or %T_ITEM_PRICE% for each item of the booking, as in the ODT templates
// The row is removed if there are no items
//
static function merge_items($booking_data, $text)
{
	$items = array();
	if (!empty($booking_data->id))					// an enquiry has no items yet
		{
		require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/odt_helper.php';
		$items = LARP_odt::get_booking_items($booking_data, $booking_data->_language ?? $booking_data->language);
		}
	$row_regex = '#<tr\b[^>]*+>(?:[^<]++|<(?!/?tr\b))*+</tr\s*>#i';		// a table row without another table inside
	$new_text = preg_replace_callback($row_regex, function($match) use ($items)
		{
		if (!preg_match('/%T_ITEM_(NAME|PRICE)%/', $match[0]))
			return $match[0];
		$rows = '';
		foreach ($items as $item)
			$rows .= strtr($match[0], array('%T_ITEM_NAME%' => LARP_Util::h($item['name']), '%T_ITEM_PRICE%' => LARP_Util::h($item['price'])));
		return $rows;
		}, $text);
	return ($new_text === null) ? $text : $new_text;
}

//-------------------------------------------------------------------------------
// Resolve one %IF(...)% block
// The input to this function is everything inside the (...) brackets
//
static function resolve_if($booking_data, $params)
{
    LARP_trace::trace("    - resolve_if: $params");
    $parsed = str_getcsv($params);
    if (count($parsed) != 5)
        {
        LARP_trace::trace("    ERROR: Cannot resolve $params - wrong number of parameters, check your quotes and commas carefully");
        return '';  // shouldn't happen because we checked the format when the template was saved
        }
    $operand1 = $parsed[0];
	if (preg_match('#[0-9]+#', $operand1))
		$operand1 = LARP_Util::unformat_money($operand1, $booking_data->currency_format, $booking_data->currency_symbol);
    $operator = $parsed[1];
    $operand2 = $parsed[2];
	if (preg_match('#[0-9]+#', $operand2))
		$operand2 = LARP_Util::unformat_money($operand2, $booking_data->currency_format, $booking_data->currency_symbol);
    $true_result = $parsed[3];
    $false_result = $parsed[4];
    LARP_trace::trace("    - resolve_if params: [$operand1] $operator [$operand2] => [$true_result]:[$false_result]");
    $result = false;
    switch (strtoupper($operator))
        {
        case '=': if ($operand1 == $operand2) $result = true; break;
        case '!=': if ($operand1 != $operand2) $result = true; break;
        case '>': if ($operand1 > $operand2) $result = true; break;
        case '>=': if ($operand1 >= $operand2) $result = true; break;
        case '<': if ($operand1 < $operand2) $result = true; break;
        case '<=': if ($operand1 <= $operand2) $result = true; break;
        case 'IN': if (stristr($operand2, $operand1)) $result = true; break;
        case '!IN': if (!stristr($operand2, $operand1)) $result = true; break;
        default: 
            LARP_trace::trace("    ERROR: Cannot resolve $params - unknown operator $operator");
            return '';  // shouldn't happen because we checked the format when the template was saved
        }
    if ($result)
        $out_text = $true_result;
    else
        $out_text = $false_result;

    LARP_trace::trace("    - resolve_if returning [$out_text]");
    return $out_text;
}

//-------------------------------------------------------------------------------
// Send an email. Requires an associative array with:
//	  ['email_to'] ['subject'] ['body']
// Optional:
//    ['reply_to'] ['email_cc'] ['email_bcc'] 
// Returns true or false (with an error message in $message)
//
static function sendEmail($email_info, &$message)
{
	if (empty($email_info))
		return false;

    if (file_exists(JPATH_ROOT.'/demo_mode.txt'))			// used on our demo site
		{
		LARP_trace::trace('sendEmail - demo mode so returning true');		
		return true;	// return true to best simulate a real site
		}

	LARP_trace::trace('sendEmail: '.print_r($email_info, true));
		
	$app = Factory::getApplication();
    $mailonline = $app->get('mailonline');
    if (!$mailonline)
		{
		$message = Text::_('COM_RENTALOTPLUS_MAIL_DISABLED');
		return false;
		}
	
// Check TO address

	if (!LARP_Util::is_email($email_info['email_to'], false))
		{
		$message = Text::_('COM_RENTALOTPLUS_INVALID_EMAIL_ADDRESS').' (email_to)';
		LARP_trace::trace("Cannot send email [".$email_info['subject']."] -> ".$message);
		return false;
		}
		
// Check REPLY-TO address (optional)

	if (!empty($email_info['reply_to']))
		if (!LARP_Util::is_email($email_info['reply_to']))
			{
			$message = Text::_('COM_RENTALOTPLUS_INVALID_EMAIL_ADDRESS').' (reply_to)';
			return false;
			}
		
// Check CC address (optional)

	if (!empty($email_info['email_cc']))
		if (!LARP_Util::is_email($email_info['email_cc']))
			{
			$message = Text::_('COM_RENTALOTPLUS_INVALID_EMAIL_ADDRESS').' (email_cc)';
			return false;
			}
												
// Check BCC address (optional)

	if (!empty($email_info['email_bcc']))
		if (!LARP_Util::is_email($email_info['email_bcc']))
			{
			$message = Text::_('COM_RENTALOTPLUS_INVALID_EMAIL_ADDRESS').' (email_bcc)';
			return false;
			}

// all ok - send it

    try {
		$mail = Factory::getMailer();
		$mail->IsHTML(true);
		$mail->setSubject($email_info['subject']);
		$mail->setBody($email_info['body']);
		$mail->addRecipient($email_info['email_to']);
		if (!empty($email_info['reply_to']))
			$mail->addReplyTo($email_info['reply_to'], ''); // critical fix for Joomla 3.5.1
		if (!empty($email_info['email_cc']))
			$mail->addCC($email_info['email_cc']);
		if (!empty($email_info['email_bcc']))
			$mail->AddBCC($email_info['email_bcc']);
		if (LARP_trace::tracing())
			LARP_trace::trace("=====> Sending email: ".print_r($mail,true));
		$ret = $mail->Send();
		}

	catch (Exception $e)
		{
		$e_msg = $e->getMessage();
		$e_code = $e->getCode();
		LARP_trace::trace("Joomla Mail exception: [$e_msg] [$e_code] \nStack Trace:\n".$e->getTraceAsString());
		$ret = false;   // continue and populate $message
		}
	
	if ($ret === true)
		{
		$message = Text::_('COM_RENTALOTPLUS_ADMIN_EMAIL_SENT');	// $message is a reference parameter
		LARP_trace::trace("=====> Email sent successfully");
		return true;	// make sure we return boolean true
		}
	else
		{
		$message = Text::_('COM_RENTALOTPLUS_MESSAGE_NOT_SENT').': '.$mail->ErrorInfo;
		LARP_trace::trace("=====> Email send error: ".$mail->ErrorInfo);
		return false;	// make sure we return boolean false
		}
}

}
