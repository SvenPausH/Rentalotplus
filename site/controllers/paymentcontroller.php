<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 12 April 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/email_helper.php';
require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/view_helper.php';

class RentalotplusControllerPayment extends BaseController
{
var $config_model;

function __construct()
{
	parent::__construct();
	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
	$this->config_model = $this->getModel('config');	// uses getTemplateList()
}

//-------------------------------------------------------------------------------
// Process a return from a payment gateway
// The user is sitting in front of the browser
//
function payment_return()
{
	$tid = $this->input->get('tid','', 'STRING');
	LARP_trace::trace('payment_return for tid '.$tid);

// get the details of the payment from Payage

	require_once JPATH_ADMINISTRATOR.'/components/com_payage/api.php';
	$payment_data = PayageApi::get_payment_data($tid);
	if ($payment_data === false)	// shouldn't happen
		{
		LARP_trace::trace('payment_return, transaction not found: '.$tid);
		$this->setRedirect(Uri::root());
		return;
		}
	LARP_trace::trace("payment_return, transaction $tid, Payage status ".$payment_data->pg_status_code);

// if there was nothing to pay, set the status to success

	if ($payment_data->gross_amount == 0)
		$payment_data->pg_status_code = LAPG_STATUS_SUCCESS;

	$date_format = $this->config_model->getData('date_format');
	$booking_data = $payment_data->app_transaction_details['Booking_data'];

// if the user cancelled out of the payment gateway, show the template

	if (($payment_data->pg_status_code == LAPG_STATUS_NONE) or ($payment_data->pg_status_code == LAPG_STATUS_CANCELLED))
		{
		LARP_trace::trace("payment_return, status cancelled");
		$template = $this->config_model->getData('TEMPLATE_SB_PAYMENT_FAILED_TEXT');
		$message = LARP_email::email_merge($booking_data, $template, $date_format);
		$view = $this->getView('postpay','html');	
		$view->message = $message;
		$view->display();
		return;
		}
        
// if we have already processed this payment, don't process it again

    if (!empty($payment_data->processed))
		{
		$this->setRedirect(Uri::root());
		return;
		}

// if the payment failed, show the payment failed text

	if ($payment_data->pg_status_code == LAPG_STATUS_FAILED)
		{
		LARP_trace::trace("payment_return, status failed");
		$template = $this->config_model->getData('TEMPLATE_SB_PAYMENT_FAILED_TEXT');
		$message = LARP_email::email_merge($booking_data, $template, $date_format);
		$view = $this->getView('postpay','html');	
		$view->message = $message;
		$view->display();
		return;
		}

// the status is SUCCESS or PENDING
// set the payment to processed in Payage

    PayageApi::set_payment_processed($tid,'1');

// log the payment in the system log

    $status_description = PayageApi::get_status_description($payment_data->pg_status_code);
    $log_title = Text::_('COM_RENTALOTPLUS_PAYMENT').' ['.$status_description.'] '.$payment_data->currency.' '.$payment_data->gross_amount.' '.
        $payment_data->app_transaction_details['Name'].' '.$payment_data->app_transaction_details['Unit_name'].' '.$payment_data->app_transaction_details['Date_from'].' - '.$payment_data->app_transaction_details['Date_to'];
    $log_details = 'Payage '.Text::_('COM_RENTALOTPLUS_PAYMENT').' ID: '.$tid;
	$log_model = $this->getModel('log');
    $log_model->create_new(LARP_LOG_PAYMENT_EVENT, $log_title, $log_details);

// is this a payment for a new booking or an additional payment?

	if ($payment_data->app_transaction_details['New_booking'] == 'Y')
		{
		$double_booking = false;
		$booking_id = $this->create_booking($payment_data, $double_booking);
		if ($double_booking)
			{
			if ($payment_data->gw_pending_reason == 'offline')		// offline payment has a different template
				$template = $this->config_model->getData('TEMPLATE_SB_THANKS_DOUBLE_BOOKING_TEXT');
			else
				$template = $this->config_model->getData('TEMPLATE_SB_PAID_DOUBLE_BOOKING_TEXT');
			}
		else
			{
			if ($payment_data->gw_pending_reason == 'offline')		// offline payment has a different template
				$template = $this->config_model->getData('TEMPLATE_SB_THANKS_TEXT_OFFLINE');
			else
				$template = $this->config_model->getData('TEMPLATE_SB_THANKS_TEXT');
			}
		}
	else
		{
		$booking_id = $this->additional_payment($payment_data);
		$template = $this->config_model->getData('TEMPLATE_SB_SUBSEQUENT_PAYMENT_TEXT');
		}

// both create_booking() and additional_payment() return the Booking ID or false

    if ($booking_id === false)
		$message = $this->config_model->getData('TEMPLATE_SB_PAYMENT_FAILED_TEXT');
    else
        {
		$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
		$booking_model = $this->getModel('booking');
        $booking_data = $booking_model->getOneEmail($booking_id);
        $message = LARP_email::email_merge($booking_data, $template, $date_format);
        }
    
	$view = $this->getView('postpay','html');	
	$view->message = $message;
	$view->display();
}		
		
//------------------------------------------------------------------------
// This function is called when a payment update arrives
// This thread was started by the payment gateway, not by any user's browser
// - we cannot echo anything - there is no user
// - we are running in the context of the Payage component here so cannot use JPATH_COMPONENT_ADMINISTRATOR
// - the payment is probably already marked as processed
//
function payment_update($tid)
{
// get the details of the payment from Payage

	require_once JPATH_ADMINISTRATOR.'/components/com_payage/api.php';
	$payment_data = PayageApi::get_payment_data($tid);
	if ($payment_data === false)
		{
		LARP_trace::trace('payment_update: payment not found: '.$tid);
		return;
		}
    $status_description = PayageApi::get_status_description($payment_data->pg_status_code);
        
// get some models and the RentalotPlus language file

	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
	$log_model = $this->getModel('log');
	$booking_model = $this->getModel('booking');
    LARP_Util::load_language('');       // default site language 
	LARP_trace::trace("Payment_update for payment $tid, status ".$payment_data->pg_status_code);

// possible statuses are NONE, CANCELLED, SUCCESS, PENDING, FAILED or REFUNDED
// we shouldn't get a NONE or a CANCELLED, and there is nothing we can or need to do with failed payments
// we don't currently handle refunds
// 

	if (($payment_data->pg_status_code == LAPG_STATUS_NONE) 
	|| ($payment_data->pg_status_code == LAPG_STATUS_CANCELLED) 
	|| ($payment_data->pg_status_code == LAPG_STATUS_REFUNDED)
	|| ($payment_data->pg_status_code == LAPG_STATUS_FAILED))
        {
        $log_title = Text::_('COM_RENTALOTPLUS_PAYMENT_UPDATED_NOT_BOOKING');
        $log_details = 'Payage '.Text::_('COM_RENTALOTPLUS_PAYMENT').' ID: '.$tid.'<br>'.Text::_('COM_RENTALOTPLUS_PAYMENT_STATUS').' => '.$status_description;
		$log_details .= '<br>'.Text::_('COM_RENTALOTPLUS_AMOUNT').': '.$payment_data->formatted_gross_amount;
		$log_details .= '<br>'.Text::_('COM_RENTALOTPLUS_UNIT_NAME').': '.$payment_data->app_transaction_details['Unit_name'];
		$log_details .= '<br>'.Text::_('COM_RENTALOTPLUS_GUEST_NAME').': '.$payment_data->app_transaction_details['Name'];
		$log_details .= '<br>'.Text::_('COM_RENTALOTPLUS_ARRIVAL_DATE').': '.$payment_data->app_transaction_details['Booking_data']->date_from;
		$log_details .= '<br>'.Text::_('COM_RENTALOTPLUS_DEPARTURE_DATE').': '.$payment_data->app_transaction_details['Booking_data']->date_to;
        $log_model->create_new(LARP_LOG_OTHER_ERROR, $log_title, $log_details);     // it's not really an error but we want to draw attention to it
		return;
        }

// the status is SUCCESS or PENDING
// log the payment update

    $log_title = Text::_('COM_RENTALOTPLUS_PAYMENT').' ==>> '.$status_description.': '.$payment_data->currency.' '.$payment_data->gross_amount.' '.
        $payment_data->app_transaction_details['Name'].' '.$payment_data->app_transaction_details['Unit_name'].' '.$payment_data->app_transaction_details['Date_from'].' - '.$payment_data->app_transaction_details['Date_to'];
    $log_details = 'Payage '.Text::_('COM_RENTALOTPLUS_PAYMENT').' ID: '.$tid;
    $log_details .= '<br><pre>app_transaction_details '.print_r($payment_data->app_transaction_details,true).'</pre>';
	$log_model = $this->getModel('log');
    $log_model->create_new(LARP_LOG_PAYMENT_EVENT, $log_title, $log_details);

// if this is an additional payment, handle it here
// additional_payment() will create the appropriate log entry

	if ($payment_data->app_transaction_details['New_booking'] == 'N')
		{
		$booking_id = $this->additional_payment($payment_data);
		return;
		}

// app_transaction_details['New_booking'] == 'Y'    
//  - this is either a first payment for a new booking
//  - or an update to a first payment for an existing booking

	LARP_trace::trace("app_transaction_details['New_booking'] == 'Y'");

// first we'll try to create the booking
// - if we do create it, emails will be sent and logged to the system log
// - this returns false if a real database problem occurs (the error has already been logged)
// - if the booking is created or already existed, create_booking() returns the booking id

	$double_booking = false;
	$booking_id = $this->create_booking($payment_data, $double_booking);
    if ($booking_id === false)
		{
		LARP_trace::trace("** booking creation error - payment_update stops");
		return;
		}

// if the new status is SUCCESS and the old status is PENDING, update it

	if ($payment_data->pg_status_code != LAPG_STATUS_SUCCESS) 
		return;

// get the booking record

	if (!$booking_model->getOne($payment_data->app_transaction_id, 'lid'))
		{
        $log_title = "Payment update but could not find booking record for payment ".$tid;
		LARP_trace::trace($log_title);
        $log_details = '<pre>'.print_r($payment_data,true).'</pre>';
        $log_model->create_new(LARP_LOG_OTHER_ERROR, $log_title, $log_details);
		return;
		}
        
    $booking_data = $booking_model->_data;
    
// log the payment status change, and the booking it relates to

    $full_name = LARP_Util::full_name($booking_data->salutation, $booking_data->forenames, $booking_data->surname);
    $log_title = Text::_('COM_RENTALOTPLUS_BOOKING').' '.$booking_data->id.' '.$full_name.' '.$booking_data->date_from.' - '.$booking_data->date_to;
	$log_title .= ', '.Text::_('COM_RENTALOTPLUS_PAYMENT').' = '.$payment_data->currency.' '.$payment_data->gross_amount;
    $log_details = Text::_('COM_RENTALOTPLUS_PAYMENT_STATUS').' '.$status_description;
	$log_details .= "<br>Payage transaction ID $tid";
    $log_model->create_new(LARP_LOG_PAYMENT_EVENT, $log_title, $log_details);
	LARP_trace::trace("$log_title, $log_details");

// if the booking is already in state booked or completed, there is nothing more to do
// - continue processing for state provisional or inactive

	if (($booking_data->state == STATE_BOOKED) || ($booking_data->state == STATE_COMPLETED))
		return;

	LARP_trace::trace("Processing payment update for booking ".$booking_data->id." in state ".$booking_data->state);

// we have a payment update with success status and a provisional or inactive booking
// we need to update the payment in the booking, and possibly the booking status

	$allocation_notes = '';
	LARP_trace::trace('calling allocate()');
	$this->allocate($payment_data, $booking_data, $allocation_notes);	        // mark the payment(s) as paid

// now update the status
// - we cannot change the state of inactive bookings, because the dates might no longer be available
// - but we can change a provisional booking to a booked booking, depending on sb_new_type (the initial state of online bookings)

	$sb_new_type = $this->config_model->getData('sb_new_type');
	LARP_trace::trace("payment_update: sb_new_type = $sb_new_type");
	if (($booking_data->state == STATE_PROVISIONAL) && ($sb_new_type == STATE_BOOKED))
		{
		LARP_trace::trace('payment_update: updating booking to booked');
		$booking_model->_data->state = STATE_BOOKED;
        $old_status_description = Text::_('COM_RENTALOTPLUS_PROVISIONAL');
        $new_status_description = Text::_('COM_RENTALOTPLUS_BOOKED');
        $log_title = Text::_('COM_RENTALOTPLUS_BOOKING').' '.$booking_data->id.' '.Text::sprintf('COM_RENTALOTPLUS_STATUS_CHANGE',$old_status_description,$new_status_description);
		}
	else
		$log_title = Text::_('COM_RENTALOTPLUS_PAYMENT_ALLOCATION_DETAILS');

	$log_details .= '<br>'.$allocation_notes;
	
	$ret = $booking_model->store();
	if ($ret)
        {
		LARP_trace::trace('payment_update: updated booking '.$booking_data->id.' successfully');
        $log_model->create_new(LARP_LOG_PAYMENT_EVENT, $log_title, $log_details);
        }
	else
        {
		LARP_trace::trace('payment_update: update failed');
		$log_details .= '<br>'.$booking_model->ladb_error_text;
        $log_model->create_new(LARP_LOG_DATABASE_ERROR, $log_title, $log_details);
        }
}

//------------------------------------------------------------------------
// Potentially create the booking record and the extras records
// We never know if the return or the update will arrive first, or if either will arrive multiple times.
// The first notification to arrive must create the booking record. Subsequent notifications must not. 
// We use the following algorithm:
// - Lock the booking table
// - If a booking exists for this payment, quit
// - Double check the availability
// - Create the booking
// - Unlock the booking table
// Returns the booking record id, or false if a database error occurs
// The payment has already been logged
//
function create_booking($payment_data, &$double_booking)
{
	LARP_trace::trace('Creating booking record for payment '.$payment_data->pg_transaction_id);
	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
	$log_model = $this->getModel('log');
	
// get the config data we need before we lock the booking table
// while the booking table is locked, we can't access any other tables

	$sb_new_type = $this->config_model->getData('sb_new_type');
	$sb_new_pending = $this->config_model->getData('sb_new_pending');
	
// lock the booking table while we check if the booking has already been created
// if we don't have lock permission we'll continue anyway, although it's better if we do

	$booking_model = $this->getModel('booking');
	$result = $booking_model->ladb_lockTable('#__rentalot_plus_bookings');
	if ($result === false)
		LARP_trace::trace('Failed to lock booking table: '.$booking_model->ladb_error_text);
		
// has the booking record already been created?
// the app_transaction_id on the payment is the booking long id

	$booking_data = $booking_model->getOne($payment_data->app_transaction_id, 'lid');
	
	if ($booking_data)
		{
		$booking_model->ladb_unlock();
		LARP_trace::trace(' Booking already exists');
		return $booking_data->id;
		}

// get the booking data back from Payage and set the status

	$booking_model->_data = $payment_data->app_transaction_details['Booking_data'];
	if ($payment_data->pg_status_code == LAPG_STATUS_SUCCESS)							// payment fully completed
		$booking_model->_data->state = $sb_new_type;
	if ($payment_data->pg_status_code == LAPG_STATUS_PENDING)							// payment pending
		$booking_model->_data->state = $sb_new_pending;

// double check the availability

	$double_booking = false;
	$message = '';
	$response = $booking_model->checkForBookingOverlaps($message);
	if ($response === false)
		{
		LARP_trace::trace(' * Double booking detected and payment received:'.$message);
		$double_booking = true;
		$booking_model->_data->state = STATE_INACTIVE;  // create the new booking but in state inactive
		}
	
// the booking does not exist and we have the booking table locked so we can create the record
// allocate the payment_amount to one or more of the unpaid payments in the booking

	$allocation_notes = '';
	$this->allocate($payment_data, $booking_model->_data, $allocation_notes);
		
// store the record

	$booking_model->_data->language = $payment_data->app_transaction_details['language'];
	$ret_code = $booking_model->store();
	$booking_model->ladb_unlock();
	if ($ret_code === false)
		{
		$log_detail = 'Failed to store new booking<br>'.$booking_model->ladb_error_text.'<br><pre>'.print_r($booking_model->_data,true).'</pre>';
		LARP_trace::trace($log_detail);
		$booking_model->ladb_unlock();
		$log_model->create_new(LARP_LOG_DATABASE_ERROR, 'Online booking error', $log_detail);
		return false;
		}

// log the payment allocation notes

	$booking_id = $booking_model->_data->id;
	LARP_trace::trace(' Created booking id '.$booking_id);
	$log_title = Text::_('COM_RENTALOTPLUS_PAYMENT_ALLOCATION_DETAILS');
	$log_model->create_new(LARP_LOG_PAYMENT_EVENT, $log_title, $allocation_notes);

// store the extras from the app_transaction_details

	$extra_data = $payment_data->app_transaction_details['Extra_data'];;

	if ($extra_data != null)
		{
		$extra_model = $this->getModel('extra');
		$extra_model->storeExtras($booking_id, $extra_data);
		}
		
// update the Discount Voucher usage

	$voucher_model = $this->getModel('voucher');
	$voucher_model->UpdateUsage($booking_model->_data->voucher_code, $booking_model->_data->id);
	LARP_trace::trace(' Updated Voucher usage ('.$booking_model->_data->voucher_code.') for booking '.$booking_model->_data->id);

// send the emails

	$message = '';
	$msg = '';
	$template = 'TEMPLATE_BOOKING_CLIENT';					// the default client booking template
	if ($payment_data->gw_pending_reason == 'offline')		// offline payment has a different template
		$template = 'TEMPLATE_BOOKING_CLIENT_BANK';
	if ($double_booking)
		$template = 'TEMPLATE_DOUBLE_BOOKING_CLIENT';		// double booking overrrides any other template
		
	$this->send_email($booking_model->_data->id, $msg, 'client', $template);

	if ($msg != '')
		$message = $msg.'<br>';
	if ($double_booking)
		$template = 'TEMPLATE_DOUBLE_BOOKING_ADMIN';
	else
		$template = 'TEMPLATE_BOOKING_ADMIN';
	$this->send_email($booking_model->_data->id, $msg, 'admin',  $template);
	if ($msg != '')
		$message .= $msg.'<br>';
		
	LARP_trace::trace('send_email returned: '.$message);
        
// Create any automatic My Booking documents        

    $this->config_model->getTemplateList(CONFIG_CATEGORY_MY_BOOKING_TEMPLATE, true, $booking_model->_data->language);
    if (!empty($this->config_model->template_list))
        {
    	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_SELFBOOK);		
        $booking_data = $booking_model->getOneEmail($booking_model->_data->id);
	    LARP_Util::load_language($booking_data->language);
        require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/document_helper.php';
        LARP_doc::make_documents($this->config_model->template_list, $booking_data, $config_data, $log_model);
        }
    
	return $booking_id;
}

//------------------------------------------------------------------------
// Potentially update the booking record with an additional payment
// We never know if the return or the update will arrive first, or if either will arrive multiple times.
// The first notification to arrive must update the booking record. Subsequent notifications must not. 
// We use the following algorithm:
// - Lock the booking table
// - If the booking that this payment relates to already has the id of this payment, quit
// - Update the booking with the new payment data and the payment id
// - Unlock the booking table
// Returns the booking record id, or false if a database error occurs
// The payment has already been logged so we only need to log errors here
//
function additional_payment($payment_data)
{
	LARP_trace::trace('Processing additional payment id '.$payment_data->pg_transaction_id);
   	$log_model = $this->getModel('log');
    
// get the booking - the app_transaction_id on the payment is the booking long id
	
	$booking_model = $this->getModel('booking');
	if (!$booking_model->getOne($payment_data->app_transaction_id, 'lid'))
		{
        $log_title = "Additional payment but could not find booking record for payment ".$payment_data->pg_transaction_id;
        $log_details = $booking_model->ladb_error_text;
        $log_details .= '<br><pre>'.print_r($payment_data,true).'</pre>';
        $log_model->create_new(LARP_LOG_OTHER_ERROR, $log_title, $log_details);
		LARP_trace::trace($log_details);
		return false;
		}
        
    $booking_data = &$booking_model->_data;     // 12.04 must get a pointer as we will modify the data here
    $name = LARP_Util::full_name($booking_data->salutation, $booking_data->forenames, $booking_data->surname);
	
// if it's a pending payment, we don't want to mark the payment as paid on the booking record
// but we do want to send emails to the client and the admin

	if ($payment_data->pg_status_code == LAPG_STATUS_PENDING)
		{
		$message = '';
		$msg = '';
		$this->send_email($booking_data->id, $msg, 'client', 'TEMPLATE_SUBSEQUENT_PAYMENT_CLIENT_PENDING');
		if ($msg != '')
			$message = $msg.'<br>';
		$this->send_email($booking_data->id, $msg, 'admin',  'TEMPLATE_SUBSEQUENT_PAYMENT_ADMIN_PENDING');
		if ($msg != '')
			$message .= $msg.'<br>';
		LARP_trace::trace('pending additional_payment, email statuses: '.$message);
		$allocation_notes = '';		// call allocate() only to generate the allocation_notes
		$this->allocate($payment_data, $booking_data, $allocation_notes);
		$log_title = Text::_('COM_RENTALOTPLUS_PAYMENT_ALLOCATION_DETAILS');
		$log_model->create_new(LARP_LOG_PAYMENT_EVENT, $log_title, $allocation_notes);
		return $booking_data->id;
		}        
	
// lock the booking table while we check if the payment has already been processed
// if we don't have lock permission we'll continue anyway, but it's better if we do

	$result = $booking_model->ladb_lockTable('#__rentalot_plus_bookings');
	if ($result === false)
		LARP_trace::trace('Failed to lock booking table: '.$booking_model->ladb_error_text);

// make sure we can get the booking record with the table locked
	
	if (!$booking_model->getOne($payment_data->app_transaction_id, 'lid'))
		{
		$booking_model->ladb_unlock();
        $log_title = "Additional_payment but could not get booking record for payment ".$payment_data->pg_transaction_id;
        $log_details = $booking_model->ladb_error_text;
        $log_details .= '<br><pre>'.print_r($payment_data,true).'</pre>';
        $log_model->create_new(LARP_LOG_OTHER_ERROR, $log_title, $log_details);
		LARP_trace::trace($log_details);
		return false;
		}

// if the booking already has the current payment id, don't process it again
// this is not an error, the payment has been processed, we just don't want to process it (or log it) again

	if (strstr($booking_data->payment_ids, $payment_data->pg_transaction_id))
		{
		$booking_model->ladb_unlock();
		LARP_trace::trace(" additional_payment already processed ");
		return $booking_data->id;
		}
	
// allocate the payment_amount to one or more of the unpaid payments in the booking

	$allocation_notes = '';
	$this->allocate($payment_data, $booking_data, $allocation_notes);
	
// update the booking record

	$ret_code = $booking_model->store();
	$booking_model->ladb_unlock();
	if ($ret_code === false)
		{
    	$log_model = $this->getModel('log');
        $log_title = "Additional_payment but failed to store booking record for payment ".$payment_data->pg_transaction_id;
        $log_details = $booking_model->ladb_error_text;
        $log_details .= '<br><pre>'.print_r($payment_data,true).'</pre>';
        $log_model->create_new(LARP_LOG_DATABASE_ERROR, '', $log_details);
		LARP_trace::trace($log_details);
		return false;
		}

// log the payment allocation notes

	$log_title = Text::_('COM_RENTALOTPLUS_PAYMENT_ALLOCATION_DETAILS');
	$log_model->create_new(LARP_LOG_PAYMENT_EVENT, $log_title, $allocation_notes);

// send the emails

	$message = '';
	$msg = '';
	$this->send_email($booking_data->id, $msg, 'client', 'TEMPLATE_SUBSEQUENT_PAYMENT_CLIENT');
	if ($msg != '')
		$message = $msg.'<br>';
	$this->send_email($booking_data->id, $msg, 'admin',  'TEMPLATE_SUBSEQUENT_PAYMENT_ADMIN');
	if ($msg != '')
		$message .= $msg.'<br>';
	LARP_trace::trace('additional_payment, email statuses: '.$message);
	return $booking_data->id;
}

//-------------------------------------------------------------------------------
// allocate a payment_amount to one or more of the unpaid payments in the booking
// it should be an exact match to one or more payments
// - we return $allocation_notes to be added to the log
//
function allocate($payment_data, &$booking_data, &$allocation_notes)
{
	LARP_trace::trace('allocate payment '.$payment_data->pg_transaction_id.' for '.$booking_data->surname);
	if (!empty($booking_data->id))
		$allocation_notes = '<h4>Payment '.$payment_data->pg_transaction_id.' for booking '.$booking_data->id.' '.$booking_data->surname.'</h4>';
	else
		$allocation_notes = '<h4>Payment '.$payment_data->pg_transaction_id.' for '.$booking_data->surname.'</h4>';
	$allocation_notes .= 'Payment amount is '.$payment_data->currency.' '.$payment_data->gross_amount;

	if ($payment_data->gross_amount == 0)
		{
		$allocation_notes .= '<br>Nothing to allocate';
		return;																// make sure we never process a payment twice
		}

	if ($payment_data->pg_status_code != LAPG_STATUS_SUCCESS)
		{
		$allocation_notes .= '<br>Payment not allocated because payment status is '.$payment_data->pg_status_text;
		return;																// make sure we never allocate pending or failed payments
		}

	if (strstr($booking_data->payment_ids, $payment_data->pg_transaction_id))
		{
		$allocation_notes .= '<br>Payment not allocated because it has already been alocated to the booking';
		return;																// make sure we never process a payment twice
		}

	for ($i=1; $i <= 4; $i++)
		{
		$payment_paid_field = 'payment'.$i.'_paid';
		$payment_amount_field = 'payment'.$i.'_amount';
		$payment_due_field = 'payment'.$i.'_due';
		$allocation_notes .= "<br>Payment $i due [".$booking_data->$payment_due_field.'] amount ['.$booking_data->$payment_amount_field.'] paid ['.$booking_data->$payment_paid_field.']';
		}

	$remaining_amount = number_format($payment_data->gross_amount,2,'.','');	// Payage stores payment amounts as float
	for ($i=1; $i <= 4; $i++)
		{
		$payment_paid_field = 'payment'.$i.'_paid';
		$payment_amount_field = 'payment'.$i.'_amount';
		if ($booking_data->$payment_paid_field != 1)						// if not paid
			{
			$payment_amount_field_value = number_format($booking_data->$payment_amount_field,2,'.','');	// RP stores payment amounts as decimal(10,2)
			$allocation_notes .= "<br>Checking [$remaining_amount] against payment $i of [".$payment_amount_field_value.']';

			if ($remaining_amount >= $payment_amount_field_value)			// if we have enough
				{
				$booking_data->$payment_paid_field = 1;						// mark it as paid
				$remaining_amount -= $booking_data->$payment_amount_field;	// and subtract it from what we have left
				$allocation_notes .= '<br>Allocated '.$booking_data->$payment_amount_field.' to payment '.$i;
				if ($remaining_amount == 0)									// if nothing left
					{
					$allocation_notes .= ' (fully allocated)';				// same line
					break;													// .. don't look for more
					}
				}
			}
		}
		
	if ($remaining_amount != 0)
		{
		$allocation_notes .= '<br>Payment amount was not an exact match for outstanding payments on the booking';
		$allocation_notes .= '<br> and '.$remaining_amount.' remains unallocated';
		return;																// make sure we never allocate pending or failed payments
		}

// add the payment id to the list of payments processed

	if (!empty($booking_data->payment_ids))
		$booking_data->payment_ids .= ', ';
	$booking_data->payment_ids .= $payment_data->pg_transaction_id;

	$allocation_notes .= '<h4>Payment was fully allocated</h4>';
}

//-------------------------------------------------------------------------------
// Send emails 
// $who = 'client' or 'admin'
//
function send_email($booking_id, &$message, $who, $template)
{
	LARP_trace::trace("send_email for booking $booking_id to $who with template $template");
	$log_model = $this->getModel('log');
	$booking_model = $this->getModel('booking');
	$booking_data = $booking_model->getOneEmail($booking_id);
    
	if ($booking_data === false)
		{
		LARP_trace::trace("send_email failed to retrieve booking $booking_id");
        $log_title = "Failed to retrieve booking $booking_id for email to $who";
        $log_detail = $booking_model->ladb_error_text.'<br><br>EMAIL TEXT: '.$template;
        $log_model->create_new(LARP_LOG_OTHER_ERROR, $log_title, $log_detail);
		return;
		}

	$email_admin_to = $this->config_model->getData('email_to');
	$email_admin_cc = $this->config_model->getData('email_cc');
	$date_format = $this->config_model->getData('date_format_email');
	
	if ($who == 'client')
		{
	    LARP_Util::load_language($booking_data->language);
		$template_details = $this->config_model->getOne($template, 'name', $booking_data->language);
		$subject = LARP_email::email_merge($booking_data, $template_details->subject, $date_format);
		$email_text = LARP_email::email_merge($booking_data, $template_details->value, $date_format);
		$email_info = array();
		$email_info['email_to'] = $booking_data->email;		// client
		$email_info['reply_to'] = $email_admin_to;			// Admin
		$email_info['subject'] = $subject;
		$email_info['body'] = $email_text;
        $log_title = $email_info['subject'].' -> '.$email_info['email_to'];
		if (LARP_email::sendEmail($email_info, $message))
			{
	        $log_detail = $email_text.'<br>['.Text::_('COM_RENTALOTPLUS_EMAIL_ACCEPTED').']';
            $log_model->create_new(LARP_LOG_CLIENT_EMAIL_OK, $log_title, $log_detail);
			$message = '';	
			}
		else
			{
			$log_detail = '<h4 class="lad_error_msg">'.$message.'</h4>'.$email_text;
            $log_model->create_new(LARP_LOG_EMAIL_FAIL, $log_title, $log_detail);
			}
		return;
		}

	if ($who == 'admin')
		{
		if ($template != '')
			{
			$admin_language = $this->config_model->getData('admin_email_language');
            LARP_Util::load_language($admin_language);        
			$template_details = $this->config_model->getOne($template, 'name', $admin_language);
			$subject = LARP_email::email_merge($booking_data, $template_details->subject, $date_format);
			$email_text = LARP_email::email_merge($booking_data, $template_details->value, $date_format);
			}
		$email_info = array();
		$email_info['email_to'] = $email_admin_to;
		$email_info['email_cc'] = $email_admin_cc;
		$email_info['reply_to'] = $booking_data->email;		// client
		$email_info['subject'] = $subject;
		$email_info['body'] = $email_text;
		$email_info['copyMe'] = false;
        $log_title = $email_info['subject'].' -> '.$email_info['email_to'];
		if (LARP_email::sendEmail($email_info, $message))
			{
	        $log_detail = $email_text.'<br>['.Text::_('COM_RENTALOTPLUS_EMAIL_ACCEPTED').']';
            $log_model->create_new(LARP_LOG_ADMIN_EMAIL_OK, $log_title, $log_detail);
			$message = '';		
			}
		else
            {
			$log_detail = '<h4 class="lad_error_msg">'.$message.'</h4>'.$email_text;
            $log_model->create_new(LARP_LOG_EMAIL_FAIL, $log_title, $log_detail);
            }
		}
}

}