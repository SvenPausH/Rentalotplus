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
use Joomla\CMS\Factory;
use Joomla\CMS\Pagination\Pagination;
use Joomla\CMS\Filter\InputFilter;

class RentalotplusModelBooking extends LARP_model
{
var $_data;
var $email_data;
var $_pagination = null;
var $_sync_error_report;
var $_sync_error_count;
var $_sync_count_total;
var $_sync_count_new;
var $_sync_count_update;
var $_sync_count_nochange;
var $_sync_ignore_count;
var $_sync_detail_report;
var $_sync_summary_line;

//-------------------------------------------------------------------------------
// initialise the data
//
function initData()
{
	$this->_data = new stdClass();
	$this->_data->id = 0;
	$this->_data->unit_id = 0;
	$this->_data->date_from = null;
	$this->_data->date_to = null;
	$this->_data->num_periods = 0;
	$this->_data->state = 0;
	$this->_data->status_details = '';
	$this->_data->source = LARP_BOOKING_SOURCE_ADMIN;
	$this->_data->lid = bin2hex(random_bytes(16));	// long id - a unique id that cannot be guessed
	$this->_data->salutation = '';
	$this->_data->forenames = '';
	$this->_data->surname = '';
	$this->_data->address1 = '';
	$this->_data->address2 = '';
	$this->_data->city = '';
	$this->_data->postcode = '';
	$this->_data->county = '';
	$this->_data->country = '';
	$this->_data->email = '';
	$this->_data->language = '';
	$this->_data->phone_home = '';
	$this->_data->phone_mobile = '';
	$this->_data->date_booked = date('Y-m-d');
	$this->_data->leadsource_id = 0;
	$this->_data->booking_ref = '';
	$this->_data->comments = '';
	$this->_data->currency = '';
	$this->_data->currency_rate = 1;
	$this->_data->base_price = 0;
	$this->_data->uopa_amount = 0;
	$this->_data->extras_price = 0;
	$this->_data->price_notes = '';				// now used for pricing details
	$this->_data->security_price = 0;
	$this->_data->discount = 0;
	$this->_data->tourist_tax = 0;
	$this->_data->tourist_tax_detail = '';
	$this->_data->payment1_due = null;
	$this->_data->payment2_due = null;
	$this->_data->payment3_due = null;
	$this->_data->payment4_due = null;
	$this->_data->checkout_details = '';
	$this->_data->deposit_returned = 0;
	$this->_data->payment1_amount = 0;
	$this->_data->payment1_paid = 0;
	$this->_data->payment2_amount = 0;
	$this->_data->payment2_paid = 0;
	$this->_data->payment3_amount = 0;
	$this->_data->payment3_paid = 0;
	$this->_data->payment4_amount = 0;
	$this->_data->payment4_paid = 0;
	$this->_data->deposit_return_amount = 0;
	$this->_data->deposit_returned = 0;
	$this->_data->accommodation_tax_rate = 0;
	$this->_data->extras_tax_rate = 0;
	$this->_data->payment_ids = '';
	$this->_data->voucher_code = '';
    $this->_data->udf1 = '';
    $this->_data->udf2 = '';
    $this->_data->udf3 = '';
    $this->_data->udf4 = '';
    $this->_data->udf5 = '';
    $this->_data->udl1 = '';
    $this->_data->udl1_value = '';
	$this->_data->num_adults = 1;
	$this->_data->num_reduced = 0;
	$this->_data->num_children = 0;
	$this->_data->num_babies = 0;
	$this->_data->_enq_id = 0;					// not stored in the booking table
	return $this->_data;
}

//-------------------------------------------------------------------------------
// get an existing row
// return false with an error if we couldn't find it
//
// The price list (0 = standard, 1 or 2) of a lead source. The columns are created if they are missing.
//
function get_price_list($leadsource_id)
{
	$leadsource_id = (int) $leadsource_id;
	if (($leadsource_id <= 0) || !LARP_Util::ensure_column('#__rentalot_plus_leadsources', 'price_list', "tinyint(1) NOT NULL DEFAULT 0"))
		return 0;
	$price_list = (int) $this->ladb_loadResult("SELECT `price_list` FROM `#__rentalot_plus_leadsources` WHERE `id` = ".$leadsource_id);
	if (($price_list < 1) || ($price_list > 2))
		return 0;
	if (!LARP_Util::ensure_column('#__rentalot_plus_prices', 'advertised_price_1', "decimal(10,2) NOT NULL DEFAULT 0")
	 || !LARP_Util::ensure_column('#__rentalot_plus_prices', 'advertised_price_2', "decimal(10,2) NOT NULL DEFAULT 0"))
		return 0;
	return $price_list;
}

//-------------------------------------------------------------------------------
function getOne($value, $column='id')
{
	$column = preg_replace('/[^A-Za-z0-9_]/', '', $column);		// a column name, nothing else
	$query = "SELECT * FROM `#__rentalot_plus_bookings` WHERE `$column` = ".$this->_db->Quote($value);
	$this->_data = $this->ladb_loadObject($query);

	if (empty($this->_data))
		{
		if ($this->app->isClient('administrator'))
			$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_RECORD_NOT_FOUND'), 'error');
		return false;
		}

	return $this->_data;
}

//-------------------------------------------------------------------------------
// return true if a booking exists, false if not
//
function bookingExists($value, $column='id')
{
	$query = "SELECT COUNT(*) FROM `#__rentalot_plus_bookings` WHERE `$column` = ".$this->_db->Quote($value);
	$result = $this->ladb_loadResult($query);
	return $result;
}

//-------------------------------------------------------------------------------
// get a booking in email format
// - does not disturb $this->data
// if a language is specified it takes precedence over the booking language
//
function getOneEmail($id, $language = '')
{
	$query = "SELECT B.*, C.`symbol` AS `currency_symbol`, C.`currency_format` 
				FROM `#__rentalot_plus_bookings` as B, `#__rentalot_plus_currencies` as C
				WHERE B.`id` = ".$this->_db->Quote($id)." AND C.`code` = B.`currency`";

	$this->setDbLanguage();
	$booking_data = $this->ladb_loadObject($query);

	if (empty($booking_data))
		{
		if ($this->app->isClient('administrator'))
			$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_RECORD_NOT_FOUND'), 'error');
		else
			LARP_trace::trace("getOneEmail($id): booking not found - ".$this->ladb_error_text);
		$booking_data = false;
		return $booking_data;
		}

	if ($language == '')
		$language = $booking_data->language;
	$booking_data->_language = $language;			// for the names of the items, see LARP_email::merge_items()

	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/unit.php';
	$unit_model = new RentalotplusModelUnit;
    $booking_data->unit_name = $unit_model->getUnitName($booking_data->unit_id, $language);

	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/extra.php';
	$extra_model = new RentalotplusModelExtra;
    $booking_data->_extras_details = $extra_model->getExtraDetails($id, $language);

	if (empty($booking_data->leadsource_id))
		$booking_data->leadsource_name = '';
	else
		{
		require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/leadsource.php';
		$leadsource_model = new RentalotplusModelLeadsource;
		$booking_data->leadsource_name = $leadsource_model->getLeadsourceName($booking_data->leadsource_id, $language);
		}
		
	return $booking_data;
}

//-------------------------------------------------------------------------------
// Get the post data, copy it to our private _data structure, and return it
//
function getPostData($config_data)
{
$this->_data = LARP_admin::get_form_data('booking');		// most fields are in booking.xml
	LARP_Util::clean_contact_fields($this->_data);				// invisible characters, odd blanks, blanks at the ends
	$jinput = Factory::getApplication()->input;
	$this->_data->id = $jinput->get('id', 0, 'int');			// hidden field
	$this->_data->lid = $jinput->get('lid', '', 'string');		// hidden field
	$this->_data->num_periods = $jinput->get('num_periods', 0, 'int');	// hidden field
	$this->_data->_enq_id = $jinput->get('_enq_id', 0, 'int');	// hidden field
	$list_list = str_replace(array("\r","\n"),'',$config_data->udf_list_list);
	$list_array = explode(",",$list_list);
	if (isset($list_array[$this->_data->udl1]))
		$this->_data->udl1_value = $list_array[$this->_data->udl1];		// the list value is stored in the booking record
	else
		$this->_data->udl1_value = '';  
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Get the post data from the email view, copy it to our private _data structure, and return it
//
function getEmailPostData($default_language, $default_email, $default_copy_admin = 0)
{
	$this->email_data = new stdclass();
	$jinput = Factory::getApplication()->input;
	$this->email_data->subject = $jinput->get('subject', '', 'string');
	$this->email_data->body = $jinput->get('body', '', 'raw');
	if (!Factory::getApplication()->getIdentity()->authorise('core.admin'))							// if not Super Admin
		{
		$safeHtmlFilter = InputFilter::getInstance(array(), array(), 1, 1);
		$this->email_data->body = $safeHtmlFilter->clean($this->email_data->body, 'html');
		}
	$this->email_data->template_id = $jinput->get('template_id', 0, 'int');
	$this->email_data->copy_admin = $jinput->get('copy_admin', $default_copy_admin, 'int');
	$this->email_data->email_to = $jinput->get('email_to', $default_email, 'string');
	$this->email_data->language_tag = $jinput->get('language_tag', $default_language, 'string');
	return $this->email_data;
}

//-------------------------------------------------------------------------------
// Get the extras post data
//
function getExtraPostData(&$booked_extras)
{
	$jinput = Factory::getApplication()->input;
	$extra_ids = $jinput->get('extra_id',  array(), 'array');
	foreach ($extra_ids as $extra_id)
		{
		$booked_extras[$extra_id]['equantity'] = $jinput->get('extra_quantity_'.$extra_id, 0, 'int');
		$booked_extras[$extra_id]['total_price'] = $jinput->get('extra_total_price_'.$extra_id, 0, 'float');
		}
}

//-------------------------------------------------------------------------------
// Store a record
// if config_data is passed in, we validate the data
// if not, we don't validate the data (this is used when updating the booking with payment updates)
//
function store($config_data=null)
{
	if ($config_data && (!$this->check(false, $config_data)))
		return false;												// check() may have enqueued an error message
	
    $this->ladb_zero_amounts(array('base_price','security_price','extras_price','payment1_amount','payment2_amount',
		'payment3_amount','payment4_amount','deposit_return_amount','discount','num_periods','extras_tax_rate','accommodation_tax_rate',
		'num_adults','num_reduced','num_children','num_babies','leadsource_id','tourist_tax','uopa_amount','uopa_people',
		'payment1_paid','payment2_paid','payment3_paid','payment4_paid'));
    
    $noquote = $this->ladb_null_dates(array('date_booked','payment1_due','payment2_due','payment3_due','payment4_due'));

	$query = $this->ladb_makeQuery($this->_data, '#__rentalot_plus_bookings', $noquote);

	$result = $this->ladb_execute($query);
	if ($result === false)
		{
		if ($this->app->isClient('administrator'))
			$this->app->enqueueMessage($this->ladb_error_text.'<br>'.$query, 'error');
		else
			LARP_trace::trace($this->ladb_error_text."\n - ".$query);
		return false;
		}

	$new_id = $this->_db->insertId();	// if this was an insert, get the id of the new row

	if ($new_id > 0)					// if it was an insert
        {
        $this->_data->_new = true;      // flag this as a newly created booking
		$this->_data->id = $new_id;		// save the new id in $this->_data
        if (empty($this->_data->booking_ref))
            {
            $this->_data->booking_ref = $new_id;
            $query = "UPDATE `#__rentalot_plus_bookings` SET `booking_ref` = '$new_id' WHERE id = '$new_id'";
            $result = $this->ladb_execute($query);
            if (($result === false) & ($this->app->isClient('administrator')))
                $this->app->enqueueMessage($this->ladb_error_text, 'error');
            }
        }

	return true;
}

//-------------------------------------------------------------------------------
// delete one or more items
//
function delete($cids)
{
	$ret = true;
	foreach ($cids as $cid)
		{
		$query = "DELETE from `#__rentalot_plus_bookings` where `id` = $cid";
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}

// Delete the BookingExtras details

		$query = "DELETE from `#__rentalot_plus_bookingextras` where `booking_id` = $cid";
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}

// Remove the Booking ID from the enquiries table

		$query = "UPDATE `#__rentalot_plus_enquiries` SET `booking_id` = 0 WHERE `booking_id` = '$cid'";
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
	return $ret;
}

//-------------------------------------------------------------------------------
// Calculate one payment amount
//
function calculateOnePaymentAmount($total, $outstanding, $payment_type, $payment_amount, $currency_rate)
{
	$payment = 0;
	switch ($payment_type)
		{
		case PAYMENT_TYPE_PERCENT:
			if ($total > 0)
				$payment = $total * $payment_amount / 100;
			break;
		case PAYMENT_TYPE_FIXED:
			$payment = $payment_amount * $currency_rate;
			break;
		case PAYMENT_TYPE_FULL:
			$payment = $outstanding;
			break;
		}
	if ($payment > $outstanding)	// no payment can ever be > the remaining amount
		$payment = $outstanding;
	return round($payment,2);
}

//-------------------------------------------------------------------------------
// Calculate one payment date
// never allow a payment date to be before today
//
function calculateOnePaymentDate($startdate, $payment_type, $payment_time_type, $payment_time)
{
	if ($payment_type == PAYMENT_TYPE_NONE)
		return '';
		
	switch ($payment_time_type)
		{
		case PAYMENT_TIME_DAYS_BEFORE:
			$payment_date = strtotime($startdate.' - '.$payment_time.' days');
			break;
		case PAYMENT_TIME_WEEKS_BEFORE:
			$payment_date = strtotime($startdate.' - '.$payment_time.' weeks');
			break;
		case PAYMENT_TIME_NOW:
			$payment_date = time();
			break;
		case PAYMENT_TIME_DAYS_AFTER:			// a number of days after the booking
			$payment_date = strtotime('now + '.$payment_time.' days');
			break;
		case PAYMENT_TIME_WEEKS_AFTER:			// a number of weeks after the booking
			$payment_date = strtotime('now + '.$payment_time.' weeks');
			break;
		}
	if ($payment_date < time())
		$payment_date = time();
	
	return date('Y-m-d',$payment_date);
}

//-------------------------------------------------------------------------------
// Calculate the payment schedule for a booking
//
function calculatePaymentSchedule($config_data, $currency_rate)
{
	$date_from = strtotime($this->_data->date_from);
	$date_to = strtotime($this->_data->date_to);
	$sqlstartdate = date("Y-m-d", $date_from);
	$sqlenddate = date("Y-m-d", $date_to);
   	$total = $this->_data->base_price + $this->_data->extras_price + $this->_data->tourist_tax;
    
    if ($config_data->security_deposit_option == LARP_SD_APPORTION_ALL)     // apportion security deposit over all payments
    	$total += $this->_data->security_price;
        
	LARP_trace::trace('calculatePaymentSchedule, arrive: '.$sqlstartdate.', depart: '.$sqlenddate);
	LARP_trace::trace(' base price: '.$this->_data->base_price.', security price: '.$this->_data->security_price.
		', extras price: '.$this->_data->extras_price.', total price: '.$total);

	$remainder = $total;
	$this->_data->payment1_amount = $this->calculateOnePaymentAmount($total, $remainder, $config_data->payment1_type, $config_data->payment1_amount, $currency_rate);
	$this->_data->payment1_due = $this->calculateOnePaymentDate($sqlstartdate, $config_data->payment1_type, $config_data->payment1_time_type, $config_data->payment1_time);
	$remainder = $remainder - $this->_data->payment1_amount;
	
	$this->_data->payment2_amount = $this->calculateOnePaymentAmount($total, $remainder, $config_data->payment2_type, $config_data->payment2_amount, $currency_rate);
	$this->_data->payment2_due = $this->calculateOnePaymentDate($sqlstartdate, $config_data->payment2_type, $config_data->payment2_time_type, $config_data->payment2_time);
	$remainder = $remainder - $this->_data->payment2_amount;

	$this->_data->payment3_amount = $this->calculateOnePaymentAmount($total, $remainder, $config_data->payment3_type, $config_data->payment3_amount, $currency_rate);
	$this->_data->payment3_due = $this->calculateOnePaymentDate($sqlstartdate, $config_data->payment3_type, $config_data->payment3_time_type, $config_data->payment3_time);
	$remainder = $remainder - $this->_data->payment3_amount;

	$this->_data->payment4_amount = $this->calculateOnePaymentAmount($total, $remainder, $config_data->payment4_type, $config_data->payment4_amount, $currency_rate);
	$this->_data->payment4_due = $this->calculateOnePaymentDate($sqlstartdate, $config_data->payment4_type, $config_data->payment4_time_type, $config_data->payment4_time);
	$remainder = $remainder - $this->_data->payment4_amount;
    
    if ($config_data->security_deposit_option == LARP_SD_FIRST_PAYMENT)     // add security deposit to first payment
        $this->_data->payment1_amount += $this->_data->security_price;

    if ($config_data->security_deposit_option == LARP_SD_LAST_PAYMENT)      // add security deposit to last payment
        {                                                                   // first we have to find the last payment
        for ($i = 4; $i > 0; $i --)
            {
            $payment_amount_field = 'payment'.$i.'_amount';
            $payment_type_field = 'payment'.$i.'_type';
            if ( ($this->_data->$payment_amount_field != 0)
            || ($config_data->$payment_type_field == PAYMENT_TYPE_FULL) )   // allows for a final payment amount of zero
                {
                $this->_data->$payment_amount_field += $this->_data->security_price;
                break;
                }
            }        
        }

	LARP_trace::trace('  1: '.$this->_data->payment1_due.' = '.$this->_data->payment1_amount);
	LARP_trace::trace('  2: '.$this->_data->payment2_due.' = '.$this->_data->payment2_amount);
	LARP_trace::trace('  3: '.$this->_data->payment3_due.' = '.$this->_data->payment3_amount);
	LARP_trace::trace('  4: '.$this->_data->payment4_due.' = '.$this->_data->payment4_amount);

// Calculate the total amount due for a new booking
// - this is payment 1 plus any other payments due today

	$total = 0;
	if ($this->_data->payment1_due <= date('Y-m-d'))		// 19.00
		$total += $this->_data->payment1_amount;
	if ($this->_data->payment2_due <= date('Y-m-d'))
		$total += $this->_data->payment2_amount;
	if ($this->_data->payment3_due <= date('Y-m-d'))
		$total += $this->_data->payment3_amount;
	if ($this->_data->payment4_due <= date('Y-m-d'))
		$total += $this->_data->payment4_amount;
	$this->_data->_initial_booking_total = $total;			// not stored in the booking table
	LARP_trace::trace(' due today ('.date('Y-m-d').'): '.$total);
	return true;
}

//-------------------------------------------------------------------------------
// Calculate the pricing information for a booking
// - used in the back AND the front
//
function calculateBookingPrices($config_data, $unit_data, &$message, &$rows, $currency_data)
{
	$unit_id = $this->_data->unit_id;
	$date_from = strtotime($this->_data->date_from);
	$date_to = strtotime($this->_data->date_to);
	$sqlstartdate = date("Y-m-d", $date_from);
	$sqlenddate = date("Y-m-d", $date_to);

	// The price list of the lead source (Configuration > Lead sources): standard price, or the price of list 1 or 2.
	// A list price of 0 means "not set", the standard price is used then.
	$feld = "advertised_price";
	$price_list = $this->get_price_list($this->_data->leadsource_id);
	if ($price_list == 1)
		$feld = "advertised_price_1";
	elseif ($price_list == 2)
		$feld = "advertised_price_2";

	if ($this->app->isClient('administrator'))
		$query_and = " ";							// in the back end we get both published and unpublished prices
	else
		$query_and = " and `published` = '1' ";		// in the front end we only get published prices
	$query = "Select `date_from`, `date_to`, IF(`$feld` > 0, `$feld`, `advertised_price`) as advertised_price, `discountable`
		From `#__rentalot_plus_prices`
		Where `unit_id` = ".$this->_db->Quote($unit_id).$query_and
		."and ( (`date_from` <= '$sqlstartdate' and `date_to` > '$sqlstartdate')
		   or (`date_from` < '$sqlenddate'   and `date_to` >= '$sqlenddate')
		   or (`date_from` >= '$sqlstartdate' and `date_to` <= '$sqlenddate') )
		Order By `date_from`";
		   
	LARP_trace::trace('calculateBookingPrices() '.$query);
	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
		$message = $this->ladb_error_text;
		return false;
		}
		
	$count = count($rows);		// count number of prices returned
	if ($count == 0)
		{
		LARP_trace::trace(' - no rows');
		$message = Text::_('COM_RENTALOTPLUS_NO_PRICES_AVAILABLE');
		return false;
		}
		
	if (LARP_trace::tracing())
		foreach ($rows as $row)
			LARP_trace::trace(' => '.$row->date_from.' - '.$row->date_to.' = '.$row->advertised_price.'   ('.$row->discountable.')');

// add up all the prices and make sure we haven't overlapped any un-priced periods

	$check_from = $sqlstartdate;
	$total_base_price = 0;
	$discountable_base_price = 0;
	$discountable_periods = 0;
	foreach ($rows as $row)
		{
		if ($row->date_from > $check_from)
			{
			$message = Text::_('COM_RENTALOTPLUS_SOME_PRICES_NOT_AVAILABLE');
			return false;
			}
		$check_from = $row->date_to;
		$total_base_price += $row->advertised_price;
		if ($row->discountable)
			{
			$discountable_periods ++;			// total number of discountable periods
			$discountable_base_price += $row->advertised_price;	// total discountable base price
			}
		}

// after the loop, $check_from is the to_date of the last price period returned
// - its to_date must be >= the proposed booking date

	if ($check_from < $sqlenddate)
		{
		$message = Text::_('COM_RENTALOTPLUS_SOME_PRICES_NOT_AVAILABLE');
		return false;
		}

	LARP_trace::trace(" total_base_price = $total_base_price in base currency");

	$mp_discount = $this->calculateBookingDiscount($config_data, $discountable_periods, $total_base_price, $discountable_base_price);
	LARP_trace::trace(" multi-period discount = $mp_discount in base currency");
	
	$total_base_price = $total_base_price - $mp_discount;
	if ($total_base_price < 0)
		$total_base_price = 0;
	LARP_trace::trace(" discounted total_base_price = $total_base_price in base currency");

	$early_booking_discount = $this->calculateEarlyBookingDiscount($config_data, $total_base_price);
	LARP_trace::trace(" early booking discount = $early_booking_discount");
	
	$voucher_discount = $this->calculateVoucherDiscount($this->_data->voucher_code, $total_base_price);
	LARP_trace::trace(" Voucher discount (".$this->_data->voucher_code.") = $voucher_discount in base currency");

	if ($early_booking_discount != 0)
		{
		$total_base_price = $total_base_price - $early_booking_discount;
		if ($total_base_price < 0)
			$total_base_price = 0;
		LARP_trace::trace(" total_base_price after subtracting early booking discount = $total_base_price in base currency");
		}

	if ($voucher_discount != 0)
		{
		$total_base_price = $total_base_price - $voucher_discount;
		if ($total_base_price < 0)
			$total_base_price = 0;
		LARP_trace::trace(" total_base_price after subtracting voucher discount = $total_base_price in base currency");
		}

	LARP_trace::trace(" booking currency = ".$this->_data->currency.", booking rate = ".$this->_data->currency_rate);
	$currency_base_price = $total_base_price * $this->_data->currency_rate;
	if (!$currency_data->base_currency)
		$currency_base_price = round($currency_base_price, $currency_data->precision);

	LARP_trace::trace(" booking currency base price = $currency_base_price ".$this->_data->currency);
	
	$total_discount = $mp_discount + $early_booking_discount + $voucher_discount;
	$currency_total_discount = round(($total_discount * $this->_data->currency_rate), $currency_data->precision);
	LARP_trace::trace(" booking currency total discount = $currency_total_discount ".$this->_data->currency);
	
	$this->_data->_accommodation_net_amount = $currency_base_price;				// not stored in the booking table
	$this->_data->num_periods = $count;
	$this->_data->base_price = $currency_base_price;
	$this->_data->_multi_period_discount = $mp_discount;						// not stored in the booking table
	$this->_data->_early_booking_discount = $early_booking_discount;			// not stored in the booking table
	$this->_data->_voucher_discount = $voucher_discount;						// not stored in the booking table
	$this->_data->discount = $currency_total_discount;
	$effective_unit_data = LARP_Util::get_effective_unit_data($unit_data, $sqlstartdate, $sqlenddate);
	$effective_security_deposit = $effective_unit_data['security_deposit'];

	$this->_data->security_price = $effective_security_deposit * $this->_data->currency_rate;
	if (!$currency_data->base_currency)
		$this->_data->security_price = round($this->_data->security_price, $currency_data->precision);

	$this->_data->deposit_return_amount = $this->_data->security_price;

	if ($unit_data->uopa_basis != 0)		// if Unit Occupancy Price Adjustment is configured, calculate and store it
		{
	    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/uopa.php';
		$uopa = new LARP_uopa($this->_data, $config_data, $currency_data, $unit_data);
		$this->_data->uopa_amount = $uopa->calculateUopa();
		$this->_data->uopa_people = $uopa->uopa_people;
		$this->_data->_uopa_text = $uopa->uopa_text;
		$this->_data->base_price += $this->_data->uopa_amount;
		}

	if ($config_data->ttax_basis != 0)		// if Tourist Tax is configured, calculate and store it
		{
	    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/tourist_tax.php';
		$ttax = new LARP_ttax($this->_data, $config_data, $currency_data);
		$ttax_total = $ttax->calculateTouristTax();
		$this->_data->tourist_tax = $ttax_total;
		$this->_data->tourist_tax_detail = $ttax->info_text;
		$this->_data->_ttax_info_array = $ttax->info_array;
		}

	return true;
}

//-------------------------------------------------------------------------------
// Calculate the multi-period discount for a booking
// Discounts are stored as T:N:A
// Where T is 0 for a percentage or 1 for a fixed amount in base currency
//       N is the number of periods required to trigger this discount
//       A is the amount of the discount, as a percentage or a fixed amount in base currency
//
function calculateBookingDiscount($config_data, $discountable_periods, $total_base_price, $discountable_base_price)
{
	if ($discountable_periods == 0)
		return 0;
		
	$discount_N = 0;
	for ($i = 0; $i < LARP_MAX_DISCOUNT_NUM; $i ++)
		{
		$field_name = 'discount_'.$i;
		if (!isset($config_data->$field_name))
			continue; // doesn't exist
		if ($config_data->$field_name == '')
			continue; // doesn't exist
		$discount_array = explode(':',$config_data->$field_name);
		if ($discountable_periods < $discount_array[1])
			continue; // doesn't apply
		if ($discount_N < $discount_array[1])
			{
			$discount_T = $discount_array[0];	// (discount type) - found a better discount
			$discount_N = $discount_array[1];	// (number of periods)
			$discount_A = $discount_array[2];	// (amount of discount)
			}
		}
	if ($discount_N == 0)
		{
		LARP_trace::trace(" No multi-period discounts for $discountable_periods periods");
		return 0;								// no discounts apply
		}

	LARP_trace::trace(" Applying discount $discount_T:$discount_N:$discount_A to $discountable_periods discountable periods");
	if ($discount_T == DISCOUNT_PERCENT)
		$discount = (($discountable_base_price * $discount_A) / 100);
	else
		$discount = $discount_A;
		
	if ($discount > $total_base_price)				// discount cannot be > total base price
		$discount = $total_base_price;
		
	return round($discount,2);
}

//-------------------------------------------------------------------------------
// Calculate the early booking discount for a booking
// There are three config fields: early_discount_days_01, early_discount_amount_01, and early_discount_type_01
//
function calculateEarlyBookingDiscount($config_data, $discountable_price)
{
	if (empty($config_data->early_discount_days_01)) 
		return 0;
	$days = LARP_Util::number_of_nights($this->_data->date_booked, $this->_data->date_from);
	
	LARP_trace::trace(" Early booking discount days is set to $config_data->early_discount_days_01 and date_booked is $days days before the booking");
	
	if ($days < $config_data->early_discount_days_01)
		return 0;

// discount applies - calculate it

	if ($config_data->early_discount_type_01 == DISCOUNT_PERCENT)
		$discount = (($discountable_price * $config_data->early_discount_amount_01) / 100);
	else
		$discount = $config_data->early_discount_amount_01;
		
	if ($discount > $discountable_price)				// discount cannot be > discountable_price
		$discount = $discountable_price;
		
	return round($discount,2);
}

//-------------------------------------------------------------------------------
// Calculate the Voucher discount for a booking
//
function calculateVoucherDiscount($voucher_code, $total_base_price)
{
	if (empty($voucher_code))
		return 0;
	$voucher_data = $this->getVoucherByCode($voucher_code);
	If ($voucher_data === false)
		return 0;	
	if ($voucher_data->voucher_type == VOUCHER_PERCENT)
		$discount = (($total_base_price * $voucher_data->amount) / 100);
	else
		$discount = $voucher_data->amount;		
	if ($discount > $total_base_price)				// discount cannot be > total base price
		$discount = $total_base_price;
	return round($discount,2);
}

//-------------------------------------------------------------------------------
// Validate a booking in the back end
// Returns true for success, false for failure
// $not_schedule is true if we do not need to check the payment schedule
//
function check($not_schedule, $config_data)
{
    $errors = array();
    $warnings = array();
    
	$ret = true;
	if  (!LARP_Util::is_string($this->_data->salutation, 0, LARP_MAX_NAME_LENGTH))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_TITLE');
		
	if (!preg_match(LARP_NAME_REGEX,$this->_data->forenames))	
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_FORENAMES');
	if (strlen($this->_data->forenames) > LARP_MAX_NAME_LENGTH)
  		$errors[] = Text::_('COM_RENTALOTPLUS_FORENAMES').' '.Text::sprintf('COM_RENTALOTPLUS_MAX_LENGTH', LARP_MAX_NAME_LENGTH);
		
	if (!preg_match(LARP_NAME_REGEX,$this->_data->surname))	
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_SURNAME');
	if (strlen($this->_data->surname) > LARP_MAX_NAME_LENGTH)
  		$errors[] = Text::_('COM_RENTALOTPLUS_SURNAME').' '.Text::sprintf('COM_RENTALOTPLUS_MAX_LENGTH', LARP_MAX_NAME_LENGTH);

	if (empty($this->_data->salutation) && empty($this->_data->forenames) && empty($this->_data->surname))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_NAME');

// validate the address fields, in the back end we show errors as warnings

	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/address_helper.php';
	$address_errors = LARP_address::check_address($this->_data, $config_data);
	if (!empty($address_errors))
        {
        $address_warnings = '';
        $comma = ' ';
		foreach ($address_errors as $error)
            {
			$address_warnings .= $comma.Text::_($error['name']).' '.$error['error'];
            $comma = ', ';
            }
        $warnings[] = $address_warnings;
        }

	if (!LARP_Util::validDate($this->_data->date_from))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_ARRIVAL_DATE');	      

	if (!LARP_Util::validDate($this->_data->date_to))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_DEPARTURE_DATE');	      

	$date_from = strtotime($this->_data->date_from);
	$date_to = strtotime($this->_data->date_to);
	if ($date_from >= $date_to)
		$errors[] = Text::_('COM_RENTALOTPLUS_ARRIVAL_BEFORE_DEPARTURE');

	if ($this->_data->voucher_code != '')
		if ($this->getVoucherByCode($this->_data->voucher_code) === false)
			$errors[] = Text::_('COM_RENTALOTPLUS_VOUCHER_CODE_INVALID').' '.$this->_data->voucher_code;	   

	if (mb_strlen($this->_data->booking_ref, 'UTF-8') > LARP_MAX_BOOKING_REF)
		{
		$this->_data->booking_ref = mb_substr($this->_data->booking_ref, 0, LARP_MAX_BOOKING_REF, 'UTF-8');
		$warnings[] = Text::_('COM_RENTALOTPLUS_BOOKING_REF').' '.Text::sprintf('COM_RENTALOTPLUS_MAX_LENGTH', LARP_MAX_BOOKING_REF);
		}


// we can bypass the payment checks for re-pricing or re-scheduling

	if (!$not_schedule)
		for ($i=1; $i <= 4; $i++)
			{
			$payment_due_field = 'payment'.($i).'_due';
			$payment_amount_field = 'payment'.($i).'_amount';
			if (!LARP_Util::validDate($this->_data->$payment_due_field,true))		// can be blank, but if not, must be valid
				$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_DATE').' '.Text::_('COM_RENTALOTPLUS_PAYMENT').' '.$i.' '.$this->_data->$payment_due_field;	      
			if (!LARP_Util::is_number($this->_data->$payment_amount_field))				// can be blank, but if not, must be valid
				$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_PAYMENT').' '.$i;
			else
				if (($this->_data->$payment_amount_field > 0) and ($this->_data->$payment_due_field == '0000-00-00'))
					$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_DATE').' '.Text::_('COM_RENTALOTPLUS_PAYMENT').' '.$i.' '.$this->_data->$payment_due_field;	      
			}

	if (!LARP_Util::is_posint($this->_data->num_adults, false, 1, 999))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_NUMBER_OF_ADULTS');

	if (!LARP_Util::is_posint($this->_data->num_reduced, true, 0, 999))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_NUMBER_REDUCED');
	elseif ((int) $this->_data->num_reduced > (int) $this->_data->num_adults)
		$errors[] = Text::_('COM_RENTALOTPLUS_REDUCED_TOO_MANY');

	if (!LARP_Util::is_posint($this->_data->num_children, true, 0, 999))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_NUMBER_OF_CHILDREN');

	if (!LARP_Util::is_posint($this->_data->num_babies, true, 0, 999))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_NUMBER_OF_BABIES');

	if (!LARP_Util::is_email($this->_data->email))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_EMAIL_ADDRESS');

	// phone numbers are cleaned and converted to +49... ; anything that is not a phone number is an error
	if (!LARP_Util::check_phone_field($this->_data->phone_home))
		$errors[] = Text::sprintf('COM_RENTALOTPLUS_PHONE_INVALID_FIELD', Text::_('COM_RENTALOTPLUS_HOME_PHONE'), htmlspecialchars($this->_data->phone_home));

	if (!LARP_Util::check_phone_field($this->_data->phone_mobile))
		$errors[] = Text::sprintf('COM_RENTALOTPLUS_PHONE_INVALID_FIELD', Text::_('COM_RENTALOTPLUS_MOBILE_PHONE'), htmlspecialchars($this->_data->phone_mobile));

	if (!LARP_Util::validDate($this->_data->date_booked))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_DATE_BOOKED');	      

	if (!LARP_Util::is_number($this->_data->currency_rate))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_AGREED_RATE');	      

	if (!LARP_Util::is_number($this->_data->base_price, true, 0))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_BASE_PRICE');
		
	if (!LARP_Util::is_number($this->_data->extras_price, true))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_TOTAL_EXTRAS');
		
	if (!LARP_Util::is_number($this->_data->security_price, true, 0))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_SECURITY_DEPOSIT');
		
	if (!LARP_Util::is_number($this->_data->deposit_return_amount, true))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_AMOUNT_RETURN');

// user defined fields 1 - 5

	for ($i = 1; $i <= 5; $i++)
		{
		$config_prompt = 'udf_prompt'.$i;
		$field_name = 'udf'.$i;
		if (strlen($this->_data->$field_name) > LARP_MAX_UDF_LENGTH)
			$errors[] = $config_data->$config_prompt.' '.Text::sprintf('COM_RENTALOTPLUS_MAX_LENGTH', LARP_MAX_UDF_LENGTH);
		}

// don't check for overlaps if this booking is cancelled or only an enquiry (neither blocks the unit)

	if (($this->_data->state != STATE_INACTIVE) && ($this->_data->state != STATE_ENQUIRIES))
        {
        $message = '';
        if (!$this->checkForBookingOverlaps($message))
            $errors[] = $message;
        }
	
	if (!empty($warnings))
		$this->app->enqueueMessage(implode('<br>',$warnings), 'notice');
	if (empty($errors))
    	return true;
	$this->app->enqueueMessage(implode('<br>',$errors), 'error');
	return false;
}

// -------------------------------------------------------------------------------
// Check for overlaps with other (non-cancelled) bookings
//
function checkForBookingOverlaps(&$message)
{
	$unit_id = $this->_data->unit_id;
	$date_from = strtotime($this->_data->date_from);
	$date_to = strtotime($this->_data->date_to);
	$sqldate_from = date("Y-m-d", $date_from);
	$sqldate_to = date("Y-m-d", $date_to);
	$query = "Select `id`, `forenames`, `salutation`, `surname`, `date_from`, `date_to`
			  From `#__rentalot_plus_bookings`
			  Where `unit_id` = ".$this->_db->Quote($unit_id)."
              and `state` != ".STATE_INACTIVE."
              and `state` != ".STATE_ENQUIRIES."
              and `id` != ".$this->_data->id."
              and ((('$sqldate_from' >= `date_from` and '$sqldate_from' < `date_to`)
                or ('$sqldate_to' > `date_from` and '$sqldate_to' <= `date_to`))
                or ((`date_from` >= '$sqldate_from' and `date_from` < '$sqldate_to')
                or (`date_to` > '$sqldate_from' and `date_to` <= '$sqldate_to')))";

	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
		$message = $this->ladb_error_text;
		return false;
		}

	$count = count($rows);		// count number of bookings overlapped
	if ($count != 0)
		{
		$row = $rows[0];		// just report the first one
		$name = LARP_Util::full_name($row->salutation, $row->forenames, $row->surname);
		$message = Text::_('COM_RENTALOTPLUS_BOOKING_OVERLAP').' '.$name.', '.$row->date_from.' - '.$row->date_to.' [#'.$row->id.']';
		LARP_trace::trace("checkForBookingOverlaps() found $count overlapped bookings: $message");
		return false;
		}

	return true;
}

//-------------------------------------------------------------------------------
// Return a pointer to the pagination object
//
function getPagination()
{
	if ($this->_pagination == Null)
		$this->_pagination = new Pagination(0,0,0);
	return $this->_pagination;
}

//-------------------------------------------------------------------------------
// Get the paginated list of all bookings
//
function getList($config_data)
{
// get the filter states and the pagination variables
		
    $one_month_ago   = date('Y-m-d', strtotime('-1 month'));
    $one_month_ago   = LARP_Util::format_date($one_month_ago, $config_data->admin_date_format_input);
    $one_year_future = date('Y-m-d', strtotime('+1 year'));
    $one_year_future = LARP_Util::format_date($one_year_future, $config_data->admin_date_format_input);
  	$limit = $this->app->get('list_limit');
	$limitstart = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.booking', 'limitstart', 0, 'int');
	$limitstart = ($limit != 0 ? (floor($limitstart / $limit) * $limit) : 0); // In case limit has been changed
	$filter_b_state    = LARP_admin::getPersistentFilterState('booking_filter_b_state',STATE_ALL,'int');
	$filter_unit       = LARP_admin::getPersistentFilterState('booking_filter_unit',0,'int');
    $filter_start_date = LARP_admin::getPersistentFilterState('booking_filter_start_date',$one_month_ago,'STRING');
    $filter_start_date = LARP_Util::parse_date($filter_start_date, $config_data->admin_date_format_input);
    $filter_end_date   = LARP_admin::getPersistentFilterState('booking_filter_end_date',$one_year_future,'STRING');
    $filter_end_date   = LARP_Util::parse_date($filter_end_date, $config_data->admin_date_format_input);
	$search = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.search','search','','STRING');
	$filter_order = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_order', 'filter_order', 'DATE_FROM');
	$filter_order_Dir = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_order_Dir', 'filter_order_Dir', 'ASC');
    $this->list_total = 0;
    
    if (!empty($filter_start_date))
        if (!LARP_Util::validDate($filter_start_date))
            {
            $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_START_DATE'), 'error');
            $this->_data = array();
            return $this->_data;
            }
    if (!empty($filter_end_date))
        if (!LARP_Util::validDate($filter_end_date))
            {
            $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_END_DATE'), 'error');
            $this->_data = array();
            return $this->_data;
            }
    
	$query_count = "SELECT COUNT(*) ";
	$query_cols  = "SELECT B.`id`, date_format(B.`date_from`,'%a %d %M %Y') AS `date_from`, date_format(B.`date_to`,'%a %d %M %Y') AS `date_to`,
		date_format(B.`date_from`,'%Y%m%d') AS `date_from_YMD`, date_format(B.`date_to`,'%Y%m%d') AS `date_to_YMD`,
		B.`num_periods`, B.`state`, B.`status_details`, B.`salutation`, B.`forenames`, B.`surname`, B.`currency`, B.`base_price`, B.`extras_price`,
		B.`security_price`, B.`tourist_tax`, B.`payment1_paid`, B.`payment1_amount`, B.`payment2_paid`, B.`payment2_amount`,
		B.`payment3_paid`, B.`payment3_amount`, B.`payment4_paid`, B.`payment4_amount`,
		U.`unit_name`, C.`currency_format`, C.`symbol` AS `currency_symbol` ";
	$query_from  = "\n  FROM `#__rentalot_plus_bookings` AS B, `#__rentalot_plus_units` AS U, `#__rentalot_plus_currencies` AS C ";
	$query_where = "\n  WHERE B.`unit_id` = U.`id` AND B.`currency` = C.`code` ";

	if ($search != '')
		$query_where .= $this->make_search($search);
        
// Only use these filters if not searching

	if ($search == '')
		{
	    $query_where .= " AND `date_from` >= ".$this->_db->Quote($filter_start_date)." AND `date_from` <= ".$this->_db->Quote($filter_end_date);
		switch ($filter_b_state)
			{
			case STATE_BOOKINGS:
				$query_where .= " AND B.`state` IN (".STATE_PROVISIONAL.", ".STATE_BOOKED.", ".STATE_COMPLETED.")";
				break;
			case STATE_PROV_BOOKED_BLOCKED:
				$query_where .= " AND B.`state` IN (".STATE_PROVISIONAL.", ".STATE_BOOKED.", ".STATE_BLOCKED.")";
				break;
			case STATE_PROVISIONAL:
			case STATE_BOOKED:
			case STATE_ENQUIRIES:
			case STATE_BLOCKED:
			case STATE_INACTIVE:
			case STATE_COMPLETED:
				$query_where .= " AND B.`state` = ".$this->_db->Quote($filter_b_state);
				break;
			default:
			}
		if ($filter_unit > 0)
			$query_where .= " AND U.`id` = ".$this->_db->Quote($filter_unit);
		}

	if (strcasecmp($filter_order_Dir,'ASC') != 0)	// validate 'asc' or 'desc'
		$filter_order_Dir = 'DESC';

	$query_order = "\n  ORDER BY ";
    switch ($filter_order)
        {
        case 'ID':
			$query_order .= 'B.`id` '.$filter_order_Dir;
			break;
        case 'DATE_FROM':
			$query_order .= 'B.`date_from` '.$filter_order_Dir;
			break;
        case 'NAME':
			$query_order .= 'B.`surname` '.$filter_order_Dir.', B.`forenames` ASC ';
			break;
        default:
			$query_order .= 'B.`date_from` '.$filter_order_Dir;
        }

// get the total row count

	$count_query = $query_count.$query_from.$query_where;
	$this->list_total = $this->ladb_loadResult($count_query);
	if ($this->list_total === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
        $this->_data = array();
        return $this->_data;
		}

	if ($limitstart > $this->list_total)
		$limitstart = 0;

	$this->_pagination = new Pagination($this->list_total, $limitstart, $limit);

	$this->setDbLanguage();
	$main_query = $query_cols.$query_from.$query_where.$query_order;
	LARP_trace::trace($main_query);
	$this->_data = $this->ladb_loadObjectList($main_query, $limitstart, $limit);
	if ($this->_data === false)
        {
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
        $this->_data = array();
        return $this->_data;
        }

	return $this->_data;
}

//-------------------------------------------------------------------------------
// Make the where clause for the search string
//
function make_search($search)
{
    if (LARP_Util::is_posint($search))
        return " And B.`id` = $search";

// V= searches the voucher_code field

	if ((substr($search,0,2) == 'V=') || (substr($search,0,3) == 'V ='))
		{
		$pos = strpos($search,'=');
		$search_value = $this->_db->Quote('%'.trim(substr($search,$pos+1)).'%');
		return " AND B.`voucher_code` LIKE $search_value";
		}
            
// any other string searches most of the other fields

	$search_like = $this->_db->Quote('%'.$search.'%');
	$search_columns = array('salutation','forenames','surname','booking_ref','email','address1','address2','city','postcode','phone_home',
		'phone_mobile','county','country','comments','checkout_details','udf1','udf2','udf3','udf4','udf5','udl1_value','status_details');
	$query = "\n   AND (LOWER(CONCAT(B.`salutation`, ' ', B.`forenames`, ' ', B.`surname`)) LIKE LOWER($search_like) \n";
	foreach ($search_columns as $column)
		$query .= "    OR LOWER(B.$column) LIKE LOWER($search_like) \n";
	$query .= ")";
	return $query;
}

//-------------------------------------------------------------------------------
// Get an array of all years with bookings for the year filter
// If $extra is non-blank, it is added as an extra item in the array
//
function getYearArray($extra='')
{
    $years = array();
	$query = 'SELECT DISTINCT(YEAR(`date_from`)) AS `year` FROM `#__rentalot_plus_bookings` ORDER BY `year` DESC';
	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return $years;
		}
	if ($extra != '')
		$years[0] = $extra;
	foreach ($rows as $row)
		$years[$row->year] = $row->year;
	return $years;
}

// -------------------------------------------------------------------------------
// Make the base price detail list
// - a text version for the booking record price_notes
// - and an HTML version for the front end
//
function base_price_detail($price_rows, $date_format, $currency_rate, $currency_symbol, $currency_format)
{
	if (count($price_rows) == 0)
		return '';

	$text = '';
	$html = '<table class="rp_price_detail_list">';
	foreach ($price_rows as $row)
		{
		$date_from = LARP_Util::format_date($row->date_from, $date_format);
		$date_from_nbsp = str_replace(' ', '&nbsp;', $date_from);
		$date_to = LARP_Util::format_date($row->date_to, $date_format);
		$date_to_nbsp = str_replace(' ', '&nbsp;', $date_to);
		$price = $row->advertised_price * $currency_rate;
		$text .= $date_from.' - '.$date_to.' = '.LARP_Util::format_money($price, $currency_format, $currency_symbol)."\n";
		$html .= '<tr><td>'.$date_from_nbsp.' -&nbsp;'.$date_to_nbsp.'</td><td>'.LARP_Util::format_money($price, $currency_format, $currency_symbol).'</td></tr>';
		}

// if there is a multi-period discount, add a multi-period discount row

	if ($this->_data->_multi_period_discount != 0)
		{
		$discount = $this->_data->_multi_period_discount * $currency_rate;
		$text .= Text::_('COM_RENTALOTPLUS_MULTI_DISCOUNT').': '.LARP_Util::format_money($discount, $currency_format, $currency_symbol)."\n";
		$html .= '<tr><td>'.Text::_('COM_RENTALOTPLUS_MULTI_DISCOUNT').'</td><td> - '.LARP_Util::format_money($discount, $currency_format, $currency_symbol).'</td></tr>';
		}
		
// if there is an early booking discount, add another discount row		

	if ($this->_data->_early_booking_discount != 0)
		{
		$early_booking_discount = $this->_data->_early_booking_discount * $currency_rate;
		$text .= Text::_('COM_RENTALOTPLUS_EARLY_DISCOUNT').': '.LARP_Util::format_money($early_booking_discount, $currency_format, $currency_symbol)."\n";
		$html .= '<tr><td>'.Text::_('COM_RENTALOTPLUS_EARLY_DISCOUNT').'</td><td> - '.LARP_Util::format_money($early_booking_discount, $currency_format, $currency_symbol).'</td></tr>';
		}
	
// if there is a Discount Voucher, add another discount row		

	if ($this->_data->_voucher_discount != 0)
		{
		$voucher_discount = $this->_data->_voucher_discount * $currency_rate;
		$text .= Text::_('COM_RENTALOTPLUS_VOUCHER').': ('.$this->_data->voucher_code.') '.LARP_Util::format_money($voucher_discount, $currency_format, $currency_symbol)."\n";
		$html .= '<tr><td>'.Text::_('COM_RENTALOTPLUS_VOUCHER').' ('.$this->_data->voucher_code.')'.'</td><td> - '.LARP_Util::format_money($voucher_discount, $currency_format, $currency_symbol).'</td></tr>';
		}

	$html .= '</table>';
        
// copy the text into the price_notes

	$this->_data->price_notes = $text;
	
	return $html;
}

//-------------------------------------------------------------------------------
// get a count of all bookings for a given Currency Code
//
function currencyExists($code)
{
	if (empty($code))
		return 0;
	$query = "SELECT count(*) FROM `#__rentalot_plus_bookings` WHERE `currency` = ".$this->_db->Quote($code);
	return $this->ladb_loadResult($query);
}

//-------------------------------------------------------------------------------
// return true if the date is the start/end of a period, false if not
// default is start date, anything else is the end date
//
function checkForceDate($type='start')
{
	if ($type == 'start')
		{
		$date = $this->_data->date_from;
		$date_column = 'date_from';
		}
	else
		{
		$date = $this->_data->date_to;
		$date_column = 'date_to';
		}
		
	$query = "SELECT COUNT(*) FROM `#__rentalot_plus_prices` 
		WHERE `unit_id` = ".$this->_db->Quote($this->_data->unit_id)." AND `$date_column` = ".$this->_db->Quote($date)." AND `published` = 1";
	return $this->ladb_loadResult($query);
}

//-------------------------------------------------------------------------------
// get future bookings for export to an external calendar
// - don't disturb $this->_data
//
function get_sync_export_list($sync_object, $sync_unit_list)
{
	$query_cols  = "Select B.`id`, B.`lid`, `date_from`, `date_to`, `date_booked`,
					B.`state`, B.`source`, B.`forenames`, B.`salutation`, B.`surname`,
					B.`booking_ref`, U.`unit_name` ";
	$query_from  = "From `#__rentalot_plus_bookings` as B, `#__rentalot_plus_units` as U ";
	$query_where = "Where B.`unit_id` = U.`id` AND B.`date_to` >= CURRENT_DATE() ";
    switch ($sync_object->state)
        {
case STATE_PROV_BOOKED_BLOCKED:
            $query_where .= " And ((B.`state` = ".STATE_PROVISIONAL.") or (B.`state` = ".STATE_BOOKED.") or (B.`state` = ".STATE_BLOCKED."))";	// blocked days are exported as booked
            break;
        case STATE_PROVISIONAL:
        case STATE_BOOKED:
			case STATE_ENQUIRIES:
			case STATE_BLOCKED:
        case STATE_INACTIVE:
        case STATE_COMPLETED:
            $query_where .= " And B.`state` = '".$sync_object->state."'";
            break;
        default:											// all statuses, but an enquiry is not a booking
            $query_where .= " And B.`state` != ".STATE_ENQUIRIES;
        }
    if ($sync_unit_list > 0)
        $query_where .= ' And U.id IN ('.$sync_unit_list.')';
    if ($sync_object->inc_bookings == LARP_SYNC_EXPORT_RP_BOOKINGS)
		$query_where .= " And B.`source` != ".LARP_BOOKING_SOURCE_ICAL.' ';
	$query_order = " Order by B.`date_from`";
	$query = $query_cols.$query_from.$query_where.$query_order;
    LARP_trace::trace("get_sync_export_list query: $query");
	$data = $this->ladb_loadObjectList($query);
	if ($data === false)
		{
		if ($this->app->isClient('administrator'))
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
		else
		    LARP_trace::trace("get_sync_export_list error: ".$this->ladb_error_text);
        $data = array();
		}
    LARP_trace::trace("get_sync_export_list returning: ".count($data)." rows");
    return $data;
}

//-------------------------------------------------------------------------------
// get all data as defined by current selection criteria
//
function get_selected($config_data)
{
// get the filter states

    $one_month_ago   = date('Y-m-d', strtotime('-1 month'));
    $one_month_ago   = LARP_Util::format_date($one_month_ago, $config_data->admin_date_format_input);
    $one_year_future = date('Y-m-d', strtotime('+1 year'));
    $one_year_future = LARP_Util::format_date($one_year_future, $config_data->admin_date_format_input);
    
	$filter_b_state    = LARP_admin::getPersistentFilterState('booking_filter_b_state',STATE_ALL,'int');
	$filter_unit       = LARP_admin::getPersistentFilterState('booking_filter_unit',0,'int');
    $filter_start_date = LARP_admin::getPersistentFilterState('booking_filter_start_date',$one_month_ago,'STRING');
    $filter_start_date = LARP_Util::parse_date($filter_start_date, $config_data->admin_date_format_input);
    $filter_end_date   = LARP_admin::getPersistentFilterState('booking_filter_end_date',$one_year_future,'STRING');
    $filter_end_date   = LARP_Util::parse_date($filter_end_date, $config_data->admin_date_format_input);

	$search = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.search','search','','STRING');
	$filter_order_Dir = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_order_Dir', 'filter_order_Dir', 'ASC');

	$query_cols  = "Select B.id, B.lid,
					date_format(B.date_from,'%Y-%m-%d') as date_from,
					date_format(B.date_to,'%Y-%m-%d') as date_to,
					date_format(B.date_booked, '%Y-%m-%d') as date_booked,
					B.base_price, B.extras_price, B.security_price,
					B.payment1_paid, B.payment1_amount, 
					B.payment2_paid, B.payment2_amount, 
					B.payment3_paid, B.payment3_amount, 
					B.payment4_paid, B.payment4_amount, 
					B.state, B.forenames, B.salutation, B.surname, B.status_details,
					B.address1, B.address2, B.city, B.postcode, B.county, B.country,
					B.email, B.phone_home, B.phone_mobile,
					B.comments, B.checkout_details, B.booking_ref,
					U.unit_name, C.code ";
	$query_from  = "From `#__rentalot_plus_bookings` as B,
						`#__rentalot_plus_units` as U ,
						`#__rentalot_plus_currencies` as C ";
	$query_where = "Where B.unit_id = U.id 
						AND B.Currency = C.code";

    $query_where .= " AND `date_from` >= ".$this->_db->Quote($filter_start_date)." AND `date_from` <= ".$this->_db->Quote($filter_end_date);
    
	if ($search != '')
		$query_where .= $this->make_search($search);
        
// Only use the state and unit filters if NOT searching

	if ($search == '')
		{
		switch ($filter_b_state)
			{
			case STATE_BOOKINGS:
				$query_where .= " AND B.`state` IN (".STATE_PROVISIONAL.", ".STATE_BOOKED.", ".STATE_COMPLETED.")";
				break;
			case STATE_PROV_BOOKED_BLOCKED:
				$query_where .= " AND B.`state` IN (".STATE_PROVISIONAL.", ".STATE_BOOKED.", ".STATE_BLOCKED.")";
				break;
			case STATE_PROVISIONAL:
			case STATE_BOOKED:
			case STATE_ENQUIRIES:
			case STATE_BLOCKED:
			case STATE_INACTIVE:
			case STATE_COMPLETED:
				$query_where .= " And B.state = ".$this->_db->Quote($filter_b_state);
				break;
			default:
			}

		if ($filter_unit > 0)
			$query_where .= " And U.id = ".$this->_db->Quote($filter_unit);
		}

// order by	(we only order by date_from here, but in either order)

	if (strcasecmp($filter_order_Dir,'ASC') != 0)	// validate 'asc' or 'desc'
		$filter_order_Dir = 'DESC';

	$query_order = " Order by B.`date_from` ".$filter_order_Dir;

// Get the data

	$this->setDbLanguage();
	$main_query = $query_cols.$query_from.$query_where.$query_order;
    LARP_trace::trace("get_selected() main query: ".$main_query);

	$this->_data = $this->ladb_loadObjectList($main_query);
	if ($this->_data === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		$this->_data = false;
		return $this->_data;
		}
    $count = count($this->_data);
    LARP_trace::trace(" - returned $count rows");
    return $this->_data;
}

//-------------------------------------------------------------------------------
// Export all selected bookings to a tab delimited text file
//
function export_book($config_data)
{
	$this->get_selected($config_data);
	$count = count($this->_data);
	if ($config_data->export_format == 0)
		{
		$file_name = 'RP_CSV_Bookings_Export.csv';
		$delim = ",";
		}
	else
		{
		$file_name = 'RP_TSV_Bookings_Export.tsv';
		$delim = "\t";
		}
	$booking_states = LARP_admin::bookingStateFilterList();

// Headings

	$output = Text::_('COM_RENTALOTPLUS_UNIT').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_ARRIVAL').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_DEPARTURE').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_NAME').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_CURRENCY').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_TOTAL_COST').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_PAID').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_ADDRESS').$delim;
	$output .= Text::_('JGLOBAL_EMAIL').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_HOME_PHONE').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_MOBILE_PHONE').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_DATE_BOOKED').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_BOOKING_STATE').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_BOOKING_NOTES').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_CHECKOUT_DETAILS').$delim;
	$output .= Text::_('COM_RENTALOTPLUS_BOOKING_REF')."\n";
		
// Data
	
	for ($i=0; $i < $count; $i++) 
		{
		$row = $this->_data[$i];
		// Work out the totals and amount paid
		$d_total = $row->base_price + $row->extras_price + $row->security_price;
		$d_total = number_format($d_total, 2, '.', '');
		
		$p_total = 0;
		if ($row->payment1_paid)
			$p_total += $row->payment1_amount;
		if ($row->payment2_paid)
			$p_total += $row->payment2_amount;
		if ($row->payment3_paid)
			$p_total += $row->payment3_amount;
		if ($row->payment4_paid)
			$p_total += $row->payment4_amount;
		$p_total = number_format($p_total, 2, '.', '');

		$name = LARP_Util::full_name($row->salutation, $row->forenames, $row->surname);
		require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/address_helper.php';
		$fulladdress = LARP_address::full_address($row->address1, $row->address2, $row->city, $row->county, $row->postcode, $row->country);

		$output .= '"'.$row->unit_name.'"'.$delim;
		$output .= '"'.$row->date_from.'"'.$delim;
		$output .= '"'.$row->date_to.'"'.$delim;
		$output .= '"'.$name.'"'.$delim;
		$output .= '"'.$row->code.'"'.$delim;
		$output .= '"'.$d_total.'"'.$delim;
		$output .= '"'.$p_total.'"'.$delim;
		$output .= '"'.$fulladdress.'"'.$delim;
		$output .= '"'.$row->email.'"'.$delim;
		$output .= '"'.$row->phone_home.'"'.$delim;
		$output .= '"'.$row->phone_mobile.'"'.$delim;
		$output .= '"'.$row->date_booked.'"'.$delim;
		$output .= '"'.$booking_states[$row->state].'"'.$delim;
		$output .= '"'.$row->comments.'"'.$delim;
		$output .= '"'.$row->checkout_details.'"'.$delim;
		$output .= '"'.$row->booking_ref.'"'."\r\n";
		}

	LARP_admin::file_download($output, $file_name, 'text/plain')	;
	exit;
}

//-------------------------------------------------------------------------------
// Used by the front and back end so no error generated
// get an existing voucher row by name
//
function getVoucherByCode($code)
{
	if (empty($code))
		return false;
	$query_count = "Select count(*) FROM `#__rentalot_plus_vouchers` ";
	$query = "SELECT * FROM `#__rentalot_plus_vouchers` WHERE (LOWER(`voucher_code`) = LOWER(".$this->_db->Quote($code)."))
		AND published = 1
		AND (date_from <= DATE(NOW())) AND (date_to >= DATE(NOW()))";
	$row = $this->ladb_loadObject($query);
	if (!$row)
		{
		LARP_trace::trace("getVoucherByCode($code) for booking ".$this->_data->id." - not found or not published or out of date range");
		return false;
		}
	LARP_trace::trace("getVoucherByCode($code) for booking ".$this->_data->id." - found voucher with max_uses = ".$row->max_uses." and times_used = ".$row->times_used);
	if ($row->max_uses == 0)		
		{
		LARP_trace::trace("getVoucherByCode($code) OK (max_uses = 0)");				// voucher allows unlimited usage
		return $row;
		}
	if ($row->times_used < $row->max_uses)
		{
		LARP_trace::trace("getVoucherByCode($code) OK (times_used < max_uses)");	// voucher still has unused uses
		return $row;
		}

// times_used >= max_uses (> can happen if admin reduces max_uses below times_used)
// voucher cannot be used for new bookings but is valid when saving an existing booking that is already assigned to the voucher

	if ($this->_data->id == 0)
		{
		LARP_trace::trace("getVoucherByCode($code) NOT OK (new booking and times_used >= max_uses)");   // voucher is used up
		return false;
		}
	$booking_ids = explode(',', $row->booking_ids);	
	if (in_array($this->_data->id, $booking_ids))
		{
		LARP_trace::trace("getVoucherByCode($code) OK (voucher already assigned to this booking)");
		return $row;
		}
	LARP_trace::trace("getVoucherByCode($code) NOT OK (cannot assign another booking)");
	return false;
}

//-------------------------------------------------------------------------------
// Match bookings from an external calendar to bookings already in Rentalot Plus
// The $incoming_bookings array is enhanced with ['id'], ['unit_id'], ['action'] and ['message'] elements
//
function sync_match(&$incoming_bookings, $system_unit_list, $sync_object)
{
    LARP_trace::trace("sync_match() starting for ".$sync_object->sync_name);
    $this->_sync_count_total = count($incoming_bookings);
    $this->_sync_count_new = 0;
    $this->_sync_count_nochange = 0;
    $this->_sync_count_update = 0;
    $this->_sync_error_count = 0;
    $this->_sync_error_report = '';
    $this->_sync_ignore_count = 0;
    $this->_sync_detail_report = '';
    $this->_sync_summary_line = '';
    foreach ($incoming_bookings as &$booking)
		{
		LARP_trace::trace("Matching incoming booking: ".print_r($booking,true));
		$booking['id'] = 0;
		$booking['unit_id'] = 0;
		$booking['action'] = 0;
		$booking['message'] = '';

// try to find a matching unit

		$unit_id = array_search($booking['unit'],$system_unit_list);
		if ($unit_id === false)
			{
			$booking['action'] = LARP_SYNC_ACTION_ERROR;
			$booking['message'] = Text::_('COM_RENTALOTPLUS_UNKNOWN').' '.Text::_('COM_RENTALOTPLUS_UNIT').' ['.$booking['unit'].']';
			$this->_sync_error_report .= $booking['message'].'<br>';
			$this->_sync_error_count ++;
			continue;
			}
		$booking['unit_id'] = $unit_id;

// check the number of nights

		$nights = LARP_Util::number_of_nights($booking['date_from'], $booking['date_to']);
		if ($nights < 1)
			{
			$booking['action'] = LARP_SYNC_ACTION_ERROR;
			$booking['message'] = Text::_('COM_RENTALOTPLUS_ARRIVAL_BEFORE_DEPARTURE').': '.$booking['date_from'].' - '.$booking['date_to'].' ['.$booking['unit'].']';
			$this->_sync_error_report .= $booking['message'].'<br>';
			$this->_sync_error_count ++;
			continue;
			}

// does the name match the ignore filter?

		if (!empty($sync_object->ignore_filter))
			{
			if (substr($sync_object->ignore_filter,0,1) == '/')        // is ignore_filter a regular expression?
				{
				if (@preg_match($sync_object->ignore_filter, $booking['name']) === 1)
					{
					$booking['action'] = LARP_SYNC_ACTION_IGNORE;
					LARP_trace::trace(' Ignore filter '.$sync_object->ignore_filter.' matches '.$booking['name']);
					}
				}
			else
				{
				if ($sync_object->ignore_filter == $booking['name'])
					{
					$booking['action'] = LARP_SYNC_ACTION_IGNORE;
					LARP_trace::trace(' Ignore filter '.$sync_object->ignore_filter.' = '.$booking['name']);
					}
				}
			}
		if ($booking['action'] == LARP_SYNC_ACTION_IGNORE)
			{
			$this->_sync_ignore_count ++;
			$booking['message'] = Text::_('COM_RENTALOTPLUS_BOOKING_IGNORED');
    		LARP_trace::trace("Booking ignored, name: ".$booking['name']);
			}
		else // see if the incoming booking matches an existing booking
			$this->match_one($booking);
		}
    LARP_trace::trace("Matching complete: ".print_r($incoming_bookings,true));
}

//-------------------------------------------------------------------------------
// Try to match a single booking
//
function match_one(&$booking)
{
// is there a booking for the unit and dates?
// if not, it's a new booking, which can be ok, or not

	$query = "SELECT `id`,`unit_id`,`date_from`,`date_to`,`salutation`,`forenames`,`surname`, `state` FROM `#__rentalot_plus_bookings`
		WHERE `date_from` = '".$booking['date_from']."' AND `date_to` = '".$booking['date_to']."' AND `unit_id` = '".$booking['unit_id']."'";
	$data = $this->ladb_loadObject($query);
	if (empty($data))                       // there is no booking for these dates for this unit
		{
		LARP_trace::trace(" - this is a new booking");
		$this->_data = new stdClass();		// check for overlaps
		$this->_data->id = 0;
		$this->_data->unit_id = $booking['unit_id'];
		$this->_data->date_from = $booking['date_from'];
		$this->_data->date_to = $booking['date_to'];
		if ($this->checkForBookingOverlaps($message))
			{
			$booking['action'] = LARP_SYNC_ACTION_NEW;
			$booking['message'] = Text::_('COM_RENTALOTPLUS_BOOKING_NEW');
			$this->_sync_detail_report .= $booking['message'].' '.$booking['unit'].' '.$booking['date_from'].' - '.$booking['date_to'].'<br>';
			$this->_sync_count_new ++;
			}
		else
			{
			$booking['action'] = LARP_SYNC_ACTION_ERROR;    // booking overlaps an existing booking
			$booking['message'] = $booking['name'].': '.$message.' ['.$booking['unit'].']';
			$this->_sync_error_report .= $booking['message'].'<br>';
			$this->_sync_error_count ++;
			}
		return;
		}

// there is a booking for the unit and dates
// does the incoming name match the existing booking?

	LARP_trace::trace(" - unit and dates match booking: ".$data->id);
	$booking_name = LARP_Util::full_name($data->salutation, $data->forenames, $data->surname);
	$percent = 0;
	similar_text(strtoupper($booking_name),strtoupper($booking['name']),$percent);
	LARP_trace::trace(" - booking name: $booking_name, incoming name: ".$booking['name'].", match: $percent");
	if ($percent > 50)
		{
		$booking['id'] = $data->id;
		if ($booking['status'] == $data->state)
			{
			LARP_trace::trace(" - name matches and same status so no update");
			$booking['action'] = LARP_SYNC_ACTION_NO_CHANGE;
			$booking['message'] = Text::_('COM_RENTALOTPLUS_BOOKING').' '.$data->id.' - '.Text::_('COM_RENTALOTPLUS_EXISTING_NO_UPDATE');
			$this->_sync_count_nochange ++;
			}
		else
			{
			LARP_trace::trace(" - name matches but different status so updating booking id ".$data->id);
			$booking['action'] = LARP_SYNC_ACTION_UPDATE_STATUS;
			$current_status = LARP_Util::getBookingState($data->state);
			$new_status = LARP_Util::getBookingState($booking['status']);
			$booking['message'] = Text::_('COM_RENTALOTPLUS_BOOKING').' '.$data->id.' - '.Text::sprintf('COM_RENTALOTPLUS_STATUS_CHANGE', $current_status, $new_status);
			$this->_sync_detail_report .= $booking['message'].' ('.$booking['unit'].' '.$booking['date_from'].' - '.$booking['date_to'].')<br>';
			$this->_sync_count_update ++;
			}
		return;
		}

// there is a booking for the unit and dates
// but the incoming name does not match the existing booking so we don't know what to do with it

	LARP_trace::trace(" - name does not match ");
	$booking['action'] = LARP_SYNC_ACTION_ERROR;
	$booking['message'] = Text::_('COM_RENTALOTPLUS_BOOKING').' '.$data->id.' ['.$data->forenames.' '.$data->surname.'] - '.Text::_('COM_RENTALOTPLUS_NAME_MISMATCH').': '.$booking['name'];
	$this->_sync_error_report .= $booking['message'].'<br>';
	$this->_sync_error_count ++;
}

//-------------------------------------------------------------------------------
// Import bookings from an array
// - this can update the bookings array if one imported booking overlaps with another
//
function sync_import(&$incoming_bookings, $base_currency, $sync_object)
{
    LARP_trace::trace("sync_import() starting for ".$sync_object->sync_name);
    foreach ($incoming_bookings as &$booking)
        {
        LARP_trace::trace("Action ".$booking['action'].' '.$booking['message']);
        switch ($booking['action'])
            {
			case LARP_SYNC_ACTION_IGNORE:
                LARP_trace::trace("... ignoring booking: ".$booking['name']." due to ignore filter");
                continue 2;                                       // skip inserting this booking
            case LARP_SYNC_ACTION_NEW:
                LARP_trace::trace("... creating new booking: ".print_r($booking,true));
                $this->initData();                  // forces an insert by setting id = 0
                $this->_data->unit_id = $booking['unit_id'];
                $this->_data->date_from = $booking['date_from'];
                $this->_data->date_to = $booking['date_to'];
                $this->_data->state = $booking['status'];
				$this->_data->source = LARP_BOOKING_SOURCE_ICAL;
                $raw_name_array = explode(' ',$booking['name']);    // separate the name into words
                $name_array = array();
                foreach ($raw_name_array as $name_part)             // build a new array without empty parts
                    if (!empty($name_part))
                        $name_array[] = $name_part;
                $name_count = count($name_array);
                switch ($name_count)
                    {
                    case 0:
                        break;
                    case 1:
                        $this->_data->surname = $name_array[0];
                        break;
                    case 2:
                        $this->_data->forenames = $name_array[0];
                        $this->_data->surname = $name_array[1];
                        break;
                    case 3:
                        $this->_data->salutation = $name_array[0];
                        $this->_data->forenames = $name_array[1];
                        $this->_data->surname = $name_array[2];
                        break;
                    default:
                        $this->_data->salutation = $name_array[0];
						for ($i = 1; $i < ($name_count - 1); $i++)
                        	$this->_data->forenames .= $name_array[$i].' ';
						trim($this->_data->forenames);
                        $this->_data->surname = $name_array[$name_count - 1];
                        break;
                    }
                $this->_data->currency = $base_currency;
				$this->_data->leadsource_id = $sync_object->leadsource_id;
                $this->_data->comments = date('Y-m-d').': '.Text::_('COM_RENTALOTPLUS_IMPORTED_FROM').' '.$sync_object->sync_name;
                if ($booking['date_booked'] != '')
                    $this->_data->date_booked = $booking['date_booked'];
                $message = '';
                if (!$this->checkForBookingOverlaps($message))      // in case an imported booking creates an overlap
                    {
                    $booking['action'] = LARP_SYNC_ACTION_OVERLAP;
                    $booking['message'] = $message;
                    $this->_sync_error_report .= $booking['message'].'<br>';
                    $this->_sync_error_count ++;
                    continue 2;                                       // skip inserting this booking
                    }
                break;
            case LARP_SYNC_ACTION_UPDATE_STATUS:
                LARP_trace::trace("... updating booking: ".print_r($booking,true));
                $this->_data = new stdClass();
                $this->_data->id = $booking['id'];          // force an update
                $this->_data->state = $booking['status'];   // only update the status
                break;
            default:
                continue 2;                                 // for all other cases, end the loop, i.e. do nothing
            }
        $this->store();         // insert or update, don't validate
        }
}

//-------------------------------------------------------------------------------
// Delete bookings as specified by the sync object config
//
function sync_delete_bookings($sync_object)
{
	switch ($sync_object->del_bookings)
		{
		case 0: return;
		case 1: 		// all bookings
			$where = ''; 
			break;                                                              
		case 2:         // all future bookings
			$where = "WHERE `date_to` > ".$this->_db->Quote(date('Y-m-d')); 
			break;
		case 3:         // all bookings for the selected unit
			$where = "WHERE `unit_id` = ".$this->_db->Quote($sync_object->unit_list); 
			break;  
		case 4:         // all future bookings for the selected unit
			$where = "WHERE `unit_id` = ".$this->_db->Quote($sync_object->unit_list)." AND `date_to` > ".$this->_db->Quote(date('Y-m-d')); 
			break;  
		}
	$query = "SELECT `id` FROM `#__rentalot_plus_bookings` $where";
	LARP_trace::trace("sync_delete_bookings $query");
	$list = $this->ladb_loadObjectList($query);
	if ($list === false)
		{
		LARP_trace::trace("sync_delete_bookings: ".$this->ladb_error_text);
		return;
		}
	$count = count($list);
	LARP_trace::trace("sync_delete_bookings deleting $count bookings");
	foreach ($list as $item)
		{
		$id = $item->id;
		$query = "DELETE FROM `#__rentalot_plus_bookings` WHERE `id` = $id";
		$this->ladb_execute($query);
		$query = "DELETE FROM `#__rentalot_plus_bookingextras` WHERE `booking_id` = $id";
		$this->ladb_execute($query);
		$query = "UPDATE `#__rentalot_plus_enquiries` SET `booking_id` = 0 WHERE `booking_id` = '$id'";
		$this->ladb_execute($query);
		}
}

//-------------------------------------------------------------------------------
// Get the total number of booking records
//
function getCount()
{
	$count = $this->ladb_loadResult('Select Count(*) From `#__rentalot_plus_bookings`');

	if ($count === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}

	return $count;
}

//-------------------------------------------------------------------------------
// Get the Payage payments associated with the current booking
//
function getPayments()
{
	$query = "SELECT `id`,`date_time_initiated`,`pg_status_code`,`currency`,`gross_amount`
		FROM `#__payage_payments` WHERE `app_transaction_id` = ".$this->_db->Quote($this->_data->lid)." AND `pg_status_code` != 0
		ORDER BY `id`";
	$payment_list = $this->ladb_loadObjectList($query);
	if ($payment_list === false)
		{
		LARP_trace::trace($this->ladb_error_text);
		return array();
		}
	return $payment_list;
}

}
