<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted access');
require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/email_helper.php';

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Session\Session;
use Joomla\Database\ParameterType;

Class RentalotplusControllerBooking extends BaseController
{
var $app;
var $config_model;
var $booking_model;
var $booking_model_2;
var $currency_model;

function __construct()
{
	parent::__construct();
	$this->registerTask('apply', 'save');
	$this->app = Factory::getApplication();
	$this->config_model = $this->getmodel('config');
	$this->booking_model = $this->getModel('booking');
	$this->currency_model = $this->getModel('currency');
}

//-------------------------------------------------------------------------------
// Display the bookings list
//
function display($cachable = false, $urlparams = false)
{
	$unit_model = $this->getModel('unit');
	$unit_list = $unit_model->getUnitArray(Text::_('COM_RENTALOTPLUS_ALL_UNITS'));
	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL);
	$booking_list = $this->booking_model->getList($config_data);
	$pagination = $this->booking_model->getPagination();
    $table_count = $this->booking_model->getCount();
	$view = $this->getView('booking','html');
	$view->unit_list = $unit_list;
	$view->booking_list = $booking_list;
    $view->list_total = $this->booking_model->list_total;
    $view->table_count = $table_count;
	$view->pagination = $pagination;
   	$view->config_data = $config_data;
	$view->display();
}

//-------------------------------------------------------------------------------
// Display the page to create a new booking
//
function add()
{		
	$base_currency = $this->currency_model->getBaseCurrencyCode();
	$this->currency_model->getCurrencyByCode($base_currency);
	$booking_data = $this->booking_model->initData();
	$filter_unit = LARP_admin::getPersistentFilterState('booking_filter_unit',0,'int');
	$booking_data->unit_id = $filter_unit;	
	$extra_model = $this->getModel('extra');
	$booked_extras = $extra_model->getOneBookingExtras();
	$extra_model->setDefaultQuantities($booked_extras, $booking_data->unit_id);
	$voucher_model = $this->getModel('voucher');
	$view = $this->getView('booking', 'html');
	$view->booking_data = $booking_data;
	$view->currency_symbol = $this->currency_model->_data->symbol;
	$view->booked_extras = $booked_extras;
	$view->new_defaults = true;							// see rp_default_extras() in com_rentalotplus.js
	$view->voucher_count = $voucher_model->getActiveVoucherCount();
	$view->config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_SELFBOOK);
	$view->edit();
}

//-------------------------------------------------------------------------------
// Convert an Enquiry to a Booking from either the enquiry detail or enquiry list screen
//
function addFromEnq()
{
	$enq_id = $this->input->get('enq_id', 0, 'int');
	if (empty($enq_id))	
		{
		$this->display();
		return;
		}
	$base_currency = $this->currency_model->getBaseCurrencyCode();
	$currency_data = $this->currency_model->getCurrencyByCode($base_currency);
	$currency_symbol = $currency_data->symbol;
	$booking_data = $this->booking_model->initData();
	$extra_model = $this->getModel('extra');
	$booked_extras = $extra_model->getOneBookingExtras();
	$voucher_model = $this->getModel('voucher');
	$voucher_count = $voucher_model->getActiveVoucherCount();
	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_SCHEDULE.','.CONFIG_CATEGORY_SELFBOOK);

	$enq_model = $this->getModel('enquiry');
$enq_data = $enq_model->getOne($enq_id);
	LARP_Util::clean_contact_fields($enq_data);
	$booking_data->unit_id = $enq_data->unit_id;
	$booking_data->date_from = $enq_data->datefrom;
	$booking_data->date_to = $enq_data->dateto;
	$booking_data->salutation = $enq_data->salutation;
	$booking_data->forenames = $enq_data->forenames;
	$booking_data->surname = $enq_data->surname;
	$booking_data->email = $enq_data->email;
	$booking_data->language = $enq_data->language;
	$booking_data->leadsource_id = $enq_data->leadsource_id;
	$booking_data->comments = strip_tags($enq_data->comments);
	$booking_data->address1 = $enq_data->address1;
	$booking_data->postcode = $enq_data->postcode;
	$booking_data->city = $enq_data->city;
	$booking_data->country = $enq_data->country;
	LARP_Util::set_booking_phone($booking_data, $enq_data->phone);
	if ($enq_data->num_adults > 0)							// 0 = the guest was not asked
		{
		$booking_data->num_adults = $enq_data->num_adults;
		$booking_data->num_reduced = $enq_data->num_reduced;
		$booking_data->num_children = $enq_data->num_children;
		$booking_data->num_babies = $enq_data->num_babies;
		}
	$extra_model->setEnquiryQuantities($booked_extras, $enq_data->extras, $booking_data->unit_id);
	$booking_data->_enq_id = $enq_id;
	$booking_data->udf1 = $enq_data->udf1;
	$booking_data->udf2 = $enq_data->udf2;
	$booking_data->udf3 = $enq_data->udf3;
	$booking_data->udf4 = $enq_data->udf4;
	$booking_data->udf5 = $enq_data->udf5;
	$booking_data->udl1 = $enq_data->udl1;
	$booking_data->udl1_value = $enq_data->udl1_value;
	if ($this->booking_model->check(false, $config_data))				// may enqueue multiple error messages
		{
		$message = '';
		$price_rows = array();
		$unit_model = $this->getModel('unit');
    	$unit_data = $unit_model->getOne($booking_data->unit_id);
		$this->booking_model->_data->extras_price = $extra_model->priceExtras($booked_extras, $booking_data->date_from, $booking_data->date_to,
			$booking_data->num_adults, $booking_data->num_children, $booking_data->num_babies);
		if ($this->booking_model->calculateBookingPrices($config_data, $unit_data, $message, $price_rows, $currency_data))
			{
			$this->booking_model->calculatePaymentSchedule($config_data, $this->booking_model->_data->currency_rate);
			$this->booking_model->base_price_detail($price_rows, 1, $this->booking_model->_data->currency_rate, $currency_symbol, CURRENCY_FORMAT_UK);
			}
		else
			$this->app->enqueueMessage($message, 'notice');
		}
	$view = $this->getView('booking', 'html');
	$view->booking_data = $booking_data;
	$view->currency_symbol = $currency_symbol;
	$view->booked_extras = $booked_extras;
	$view->voucher_count = $voucher_count;
	$view->config_data = $config_data;
	$view->edit();
}

//-------------------------------------------------------------------------------
// Copy an existing booking to a new one: the guest, the unit and the number of people are taken over,
// dates, status, prices, payments and notes are not. Nothing is saved until the person saves the new booking.
// Called from the booking list (cid[]) or from the booking edit page (id)
//
function addFromBooking()
{
	$cid = $this->input->get('cid', array(), 'array');
	$source_id = !empty($cid) ? (int) reset($cid) : $this->input->get('id', 0, 'int');
	if ($source_id <= 0)
		{
		$this->display();
		return;
		}
	$source_model = $this->getModel('booking');				// a separate instance, so that we keep the state of $this->booking_model
	$source = $source_model->getOne($source_id);			// enqueues an error if not found
	if (!$source)
		{
		$this->display();
		return;
		}
	$this->currency_model->getCurrencyByCode($this->currency_model->getBaseCurrencyCode());
	$booking_data = $this->booking_model->initData();
	foreach (array('unit_id','salutation','forenames','surname','address1','address2','city','postcode','county','country',
		'email','language','phone_home','phone_mobile','leadsource_id','num_adults','num_reduced','num_children','num_babies',
		'udf1','udf2','udf3','udf4','udf5','udl1','udl1_value') as $field)
		if (isset($source->$field))
			$booking_data->$field = $source->$field;
	LARP_Util::clean_contact_fields($booking_data);
	$this->app->enqueueMessage(sprintf(LARP_Util::text('COM_RENTALOTPLUS_COPY_BOOKING_MSG',
		'Guest details copied from booking %d. Please enter the arrival and departure dates.'), $source_id), 'notice');
	$extra_model = $this->getModel('extra');
	$booked_extras = $extra_model->getOneBookingExtras();
	$extra_model->setDefaultQuantities($booked_extras, $booking_data->unit_id);
	$voucher_model = $this->getModel('voucher');
	$view = $this->getView('booking', 'html');
	$view->booking_data = $booking_data;
	$view->currency_symbol = $this->currency_model->_data->symbol;
	$view->booked_extras = $booked_extras;
	$view->new_defaults = true;
	$view->voucher_count = $voucher_model->getActiveVoucherCount();
	$view->config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_SELFBOOK);
	$view->edit();
}

//-------------------------------------------------------------------------------
// Convert a system log entry to a Booking
//
function addFromLog()
{
	$log_id = $this->input->get('log_id', 0, 'int');
	if (empty($log_id))	
		{
		$this->display();
		return;
		}
	$base_currency = $this->currency_model->getBaseCurrencyCode();
	$currency_data = $this->currency_model->getCurrencyByCode($base_currency);
	$currency_symbol = $currency_data->symbol;
	$voucher_model = $this->getModel('voucher');
	$voucher_count = $voucher_model->getActiveVoucherCount();
	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_SCHEDULE.','.CONFIG_CATEGORY_SELFBOOK);
	$log_model = $this->getModel('log');
	$log_data = $log_model->getOne($log_id);
	$log_details = unserialize($log_data->detail, ['allowed_classes' => ['stdClass']]);
	$booking_data = $log_details->booking_data;
	$booked_extras = $log_details->extras_data;
	$view = $this->getView('booking', 'html');
	$view->booking_data = $booking_data;
	$view->currency_symbol = $currency_symbol;
	$view->booked_extras = $booked_extras;
	$view->voucher_count = $voucher_count;
	$view->config_data = $config_data;
	$view->edit();
}

//-------------------------------------------------------------------------------
// Save or Apply
//
function save() // or apply
{
	$this->checkToken();
	$task = $this->input->get('task', '', 'STRING');				// 'save' or 'apply'
	$voucher_model = $this->getModel('voucher');
	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_SELFBOOK);		
	$this->booking_model->getPostData($config_data);					// get the post data except for extras details
	if ($this->booking_model->_data->lid == '')						    // if it's an old booking with no long id ...
		$this->booking_model->_data->lid = bin2hex(random_bytes(16));    // make a lid for it
	$booked_extras = array();
 	$this->booking_model->getExtraPostData($booked_extras);
 	
 	if (empty($this->booking_model->_data->id))		// are we creating a new booking?
 		{											// bookings store the tax rates in force at the time of their creation
		$this->booking_model->_data->extras_tax_rate = $config_data->extras_tax_rate;
		$this->booking_model->_data->accommodation_tax_rate = $config_data->accommodation_tax_rate;
 		}
	
	$stored = $this->booking_model->store($config_data);				// does validation and may enqueue error messages
	
	if ($stored)
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_SAVED'), 'notice');

	if ($stored)									// Update the Booking Extras Table
		{
		$booking_id = $this->booking_model->_data->id;
		$voucher_model->UpdateUsage($this->booking_model->_data->voucher_code, $booking_id);
		$extra_model = $this->getModel('extra');
		$extra_model->storeExtras($booking_id, $booked_extras);		// enqueues any errors
		$booked_extras = $extra_model->getOneBookingExtras($this->booking_model->_data->id, $this->booking_model->_data->currency_rate); // reload extra details with names
        $this->config_model->getTemplateList(CONFIG_CATEGORY_MY_BOOKING_TEMPLATE, true, $this->booking_model->_data->language);
        if (!empty($this->config_model->template_list))     // Create any automatic My Booking documents
            {
            $log_model = $this->getModel('log');
        	$this->booking_model_2 = $this->getModel('booking');      // get a separate instance of the booking model
            $booking_data = $this->booking_model_2->getOneEmail($this->booking_model->_data->id);
            require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/document_helper.php';
            $time_docs = microtime(true);
            LARP_doc::make_documents($this->config_model->template_list, $booking_data, $config_data, $log_model);
            LARP_trace::trace(sprintf("Timing: My Booking documents %.2f s", microtime(true) - $time_docs));
            }
		}
        
	$enq_id = $this->booking_model->_data->_enq_id;
	
	if ($stored && ($enq_id > 0))					// Do we need to update the Enquiry Table?
		{
		$booking_id = $this->booking_model->_data->id;
		$enq_model = $this->getModel('enquiry');
		$enq_model->updEnqFromBooking($enq_id, $booking_id);	// Will enqueue any error messages
		}

	if ($stored && ($this->booking_model->_data->voucher_code != ''))
		{
		$voucher_model = $this->getModel('voucher');
		$voucher_model->UpdateUsage($this->booking_model->_data->voucher_code, $this->booking_model->_data->id);
		}
        
	if ($stored && ($task == 'save'))              // all ok, back to booking list
		{
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking');
		return;
		}
		
// apply or validation failed - send data back to the view (error msgs may be queued)

	$this->currency_model->getCurrencyByCode($this->booking_model->_data->currency);
	$currency_symbol = $this->currency_model->_data->symbol;
	$extra_model = $this->getModel('extra');
	$booking_id = $this->booking_model->_data->id;
	$booked_extras = $extra_model->getOneBookingExtras($this->booking_model->_data->id, $this->booking_model->_data->currency_rate); // reload extra details with names
	if (!$stored)
		$this->booking_model->getExtraPostData($booked_extras);		// keep what was entered
	$voucher_model = $this->getModel('voucher');
	$voucher_count = $voucher_model->getActiveVoucherCount();
	$view = $this->getView('booking','html');
	$this->booking_model->_data->_my_booking_link = LARP_email::makeMyBookingLink($this->booking_model->_data);
	$view->booking_data = $this->booking_model->_data;
	$view->payment_list = $this->booking_model->getPayments();
	$view->currency_symbol = $currency_symbol;
	$view->booked_extras = $booked_extras;
	$view->voucher_count = $voucher_count;
	$view->config_data = $config_data;
	$view->edit();
}

//-------------------------------------------------------------------------------
// AJAX (format=raw): booked date ranges of one unit, used by the back end date pickers
// - runs through the normal Joomla entry point, so login and the core.manage check in
//   rentalotplus.php have already happened; the CSRF token is verified here
// - URL: index.php?option=com_rentalotplus&controller=booking&task=booked_dates&format=raw
//
function booked_dates()
{
	$this->app->mimeType = 'application/json';
	$this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);

	if (!Session::checkToken('post') && !Session::checkToken('get'))
		{
		$this->app->setHeader('status', '403', true);
		echo json_encode(array('success' => false, 'message' => Text::_('JINVALID_TOKEN_NOTICE')));
		$this->app->close();
		}

	$unit_id = $this->input->getInt('unit_id', 0);
	if ($unit_id <= 0)
		{
		$this->app->setHeader('status', '400', true);
		echo json_encode(array('success' => false, 'message' => 'No unit ID provided'));
		$this->app->close();
		}

	$db = Factory::getDbo();
	$query = $db->getQuery(true)
		->select(array('DATE(' . $db->quoteName('date_from') . ') AS ' . $db->quoteName('date_from'),
			'DATE(' . $db->quoteName('date_to') . ') AS ' . $db->quoteName('date_to')))
		->from($db->quoteName('#__rentalot_plus_bookings'))
		->where($db->quoteName('unit_id') . ' = :unit_id')
		->where($db->quoteName('state') . ' IN (' . STATE_PROVISIONAL . ', ' . STATE_BOOKED . ', ' . STATE_COMPLETED . ', ' . STATE_BLOCKED . ')')
		->where($db->quoteName('date_to') . ' >= CURDATE()')
		->where($db->quoteName('date_from') . ' <= DATE_ADD(CURDATE(), INTERVAL 12 MONTH)')
		->bind(':unit_id', $unit_id, ParameterType::INTEGER);

	// when editing a booking, its own dates must not block the calendar
	$exclude_id = $this->input->getInt('exclude_id', 0);
	if ($exclude_id > 0)
		{
		$query->where($db->quoteName('id') . ' <> :exclude_id')
			->bind(':exclude_id', $exclude_id, ParameterType::INTEGER);
		}

	try
		{
		$rows = $db->setQuery($query)->loadAssocList();
		}
	catch (\Exception $e)
		{
		$this->app->setHeader('status', '500', true);
		echo json_encode(array('success' => false, 'message' => 'Server error'));
		$this->app->close();
		}

	$booked_dates = array();
	$booked_ranges = array();
	foreach ($rows as $row)
		{
		$booked_ranges[] = array('check_in' => $row['date_from'], 'check_out' => $row['date_to']);
		$current = strtotime($row['date_from']);
		$end = strtotime($row['date_to']);
		while ($current !== false && $end !== false && $current <= $end)
			{
			$booked_dates[] = date('Y-m-d', $current);
			$current = strtotime('+1 day', $current);
			}
		}
	$booked_dates = array_values(array_unique($booked_dates));

	echo json_encode(array(
		'success' => true,
		'dates' => $booked_dates,
		'ranges' => $booked_ranges,
		'unit_id' => $unit_id,
		'count' => count($booked_dates)
	));
	$this->app->close();
}

//-------------------------------------------------------------------------------
// Handle the Get Prices button
// Re-calculate the entire pricing information for a booking
//
function get_prices()
{
	$this->checkToken();
	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_SELFBOOK.','.CONFIG_CATEGORY_SCHEDULE);
	$booking_data = $this->booking_model->getPostData($config_data);
	if (($booking_data->payment1_paid == 1) || ($booking_data->payment2_paid == 1) || ($booking_data->payment3_paid == 1) || ($booking_data->payment4_paid == 1))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_UNABLE_TO_REPRICE'), 'error');
		$this->input->set('id', $booking_data->id);
		$this->edit();
		return;
		}

	$base_currency = $this->currency_model->getBaseCurrencyCode();
	
// if the currency is now base currency, force rate to 1

	if ($this->booking_model->_data->currency == $base_currency)	// if base currency
		$this->booking_model->_data->currency_rate = 1;			// force rate to 1 in case user just changed it
		
// get the currency data

	$currency_data = $this->currency_model->getCurrencyByCode($this->booking_model->_data->currency);
	$currency_symbol = $currency_data->symbol;
	$currency_format = $currency_data->currency_format;

// if the rate is blank or zero, get the current customer rate for the currency

	if (empty($this->booking_model->_data->currency_rate))
		$this->booking_model->_data->currency_rate = $currency_data->customer_rate;
	
// Get the extra information from the DB and the quantities from the Post Data

	$extra_model = $this->getModel('extra');
	$booked_extras = $extra_model->getOneBookingExtras($booking_data->id, $booking_data->currency_rate);
 	$this->booking_model->getExtraPostData($booked_extras);

// if the form data is valid, re-calculate the booking price, extras, and payment schedule
// clear out the prices that will be replaced before re-pricing
	
	if ($this->booking_model->check(true, $config_data))				// may enqueue multiple error messages
		{
		$message = '';
		$price_rows = array();
		$unit_model = $this->getModel('unit');
    	$unit_data = $unit_model->getOne($booking_data->unit_id);
		$this->booking_model->_data->extras_price = $extra_model->priceExtras($booked_extras, $booking_data->date_from, $booking_data->date_to,
			$booking_data->num_adults, $booking_data->num_children, $booking_data->num_babies);
		if ($this->booking_model->calculateBookingPrices($config_data, $unit_data, $message, $price_rows, $currency_data))
			{
			$this->booking_model->calculatePaymentSchedule($config_data, $this->booking_model->_data->currency_rate);
			$this->booking_model->base_price_detail($price_rows, 1, $this->booking_model->_data->currency_rate, $currency_symbol, $currency_format);
			}
		else
			$this->app->enqueueMessage($message, 'error');
		}

	$voucher_model = $this->getModel('voucher');
	$voucher_count = $voucher_model->getActiveVoucherCount();
	$view = $this->getView('booking', 'html');
	$view->booking_data = $booking_data;
	$view->currency_symbol = $currency_symbol;
	$view->booked_extras = $booked_extras;
	$view->voucher_count = $voucher_count;
	$view->config_data = $config_data;
	$view->edit();
}

//-------------------------------------------------------------------------------
// Handle the Get Schedule button
// Re-calculate the payment schedule for a booking
//
function get_schedule()
{
	$this->checkToken();
	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_SELFBOOK.','.CONFIG_CATEGORY_SCHEDULE);		
	$booking_data = $this->booking_model->getPostData($config_data);
	if (($booking_data->payment1_paid == 1) || ($booking_data->payment2_paid == 1) || ($booking_data->payment3_paid == 1) || ($booking_data->payment4_paid == 1))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_UNABLE_TO_RESCHEDULE'), 'error');
		$this->input->set('id', $booking_data->id);
		$this->edit();
		return;
		}
	$base_currency = $this->currency_model->getBaseCurrencyCode();
	$extra_model = $this->getModel('extra');
	if ($this->booking_model->check(true, $config_data))				// may enqueue multiple error messages
		$this->booking_model->calculatePaymentSchedule($config_data, $this->booking_model->_data->currency_rate);
	$booked_extras = $extra_model->getOneBookingExtras($booking_data->id, $booking_data->currency_rate);
 	$this->booking_model->getExtraPostData($booked_extras);			// keep what was entered
	$currency_data = $this->currency_model->getCurrencyByCode($this->booking_model->_data->currency);
	$voucher_model = $this->getModel('voucher');
	$view = $this->getView('booking', 'html');
	$view->booking_data = $booking_data;
	$view->currency_symbol = $currency_data->symbol;
	$view->booked_extras = $booked_extras;
	$view->voucher_count = $voucher_model->getActiveVoucherCount();
	$view->config_data = $config_data;
	$view->edit();
}

//-------------------------------------------------------------------------------
// Access a booking by long ID
//
function edit_lid()
{
	$lid = $this->input->get('lid', 0, 'string');
	$booking_data = $this->booking_model->getOne($lid, 'lid');
	if ($booking_data === false)
		{
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking');
		return;
		}
	$this->input->set('id', $booking_data->id);
	$this->edit();
}

//-------------------------------------------------------------------------------
// Edit a booking
//
function edit()
{
	$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	if (empty($id))
        $id = $this->input->get('id', 0, 'int');
	$base_currency = $this->currency_model->getBaseCurrencyCode();
	$booking_data = $this->booking_model->getOne($id);
	if ($booking_data === false)
		{
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking');
		return;
		}
	$booking_data->_enq_id = 0;
	$extra_model = $this->getModel('extra');
	$this->currency_model->getCurrencyByCode($this->booking_model->_data->currency);
	$voucher_model = $this->getModel('voucher');
	$view = $this->getView('booking','html');
	$this->booking_model->_data->_my_booking_link = LARP_email::makeMyBookingLink($this->booking_model->_data);
	$view->booking_data = $booking_data;
	$view->payment_list = $this->booking_model->getPayments();
	$view->currency_symbol = $this->currency_model->_data->symbol;
	$view->booked_extras = $extra_model->getOneBookingExtras($id, $this->booking_model->_data->currency_rate);
	$view->voucher_count = $voucher_model->getActiveVoucherCount();
	$view->config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_SELFBOOK);
	$view->edit();
}

//-------------------------------------------------------------------------------
// Show the email form
//
function email()
{
	$id = $this->input->get('id', 0, 'int');                   // booking id
	$booking_data = $this->booking_model->getOne($id);
	if ($booking_data === false)						// enqueued an error
		{
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking');
		return;
		}
	$email_data = $this->booking_model->getEmailPostData($booking_data->language, $booking_data->email, (int) $this->config_model->getData('email_copy_admin'));
	$booking_data = $this->booking_model->getOneEmail($id, $email_data->language_tag);	// get the full booking data for email merging
	if ($booking_data === false)						// enqueued an error
		{
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking');
		return;
		}
	if ($email_data->template_id > 0)	// If a template has been selected ..
		{
		$template = $this->config_model->getOne($email_data->template_id, 'id', $email_data->language_tag);
		$date_format = $this->config_model->getData('date_format_email');
        LARP_Util::load_language($email_data->language_tag);   		// load the email language for correct date translations     
		$email_data->subject = LARP_email::email_merge($booking_data, $template->subject, $date_format);
		$email_data->body = LARP_email::email_merge($booking_data, $template->value, $date_format);
        LARP_Util::load_language('');   		// reload the default language for the logged in user    
		}
	$view = $this->getView('booking','html');
	$view->booking_data = $booking_data;
	$view->email_data = $email_data;
	$view->email();
}
	
//-------------------------------------------------------------------------------
// Send an email
//
function sendemail()
{
	$this->checkToken();

// Get the 'from' email information

	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL);
	
// Get the email body etc

	$langObj = Factory::getLanguage();
	$language = $langObj->get('tag');		// default is the current admin language
	$email_data = $this->booking_model->getEmailPostData($language, '');

// Set up the email_info array

	$email_info = array();
	$email_info['email_to'] = $email_data->email_to;	// Client
	$email_info['reply_to'] = $config_data->email_to;	// Admin
	$email_info['subject'] = $email_data->subject;
	$email_info['body'] = $email_data->body;
	if (!empty($email_data->copy_admin))
		{
		$email_info['email_cc'] = $config_data->email_to;	// Admin
		$email_info['email_bcc'] = $config_data->email_cc;	// Admin cc
		}		
	$log_model = $this->getModel('log');
    $log_title = $email_info['subject'].' -> '.$email_info['email_to'];
	$message = '';
	if (LARP_email::sendEmail($email_info, $message))
		{
        $log_detail = $email_info['body'].'<br>['.Text::_('COM_RENTALOTPLUS_EMAIL_ACCEPTED').']';
        $log_model->create_new(LARP_LOG_CLIENT_EMAIL_OK, $log_title, $log_detail);
        $msg = Text::_('COM_RENTALOTPLUS_ADMIN_EMAIL_SENT').' -> '.$email_data->email_to;
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking',$msg);
		}
	else
		{		
		$log_model->create_new(LARP_LOG_EMAIL_FAIL, $log_title, $message.'<br><br>'.$email_info['body']);
		$this->app->enqueueMessage($message, 'error');
		$this->email();
		}
}

function remove()
{
	$this->checkToken('get');
	$cids = $this->input->get( 'cid', array(), 'ARRAY' );
	$cids = ArrayHelper::toInteger($cids);
	$msg = '';
	if ($this->booking_model->delete($cids))
		$msg = Text::_('COM_RENTALOTPLUS_BOOKING_DELETED');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking', $msg);
}

function export_book()
{
	$this->checkToken('get');
	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL);
	$ret = $this->booking_model->export_book($config_data);
}

//-------------------------------------------------------------------------------
// The My Booking document management page
//
function documents()
{
	$booking_id = $this->input->get('id', 0, 'int');
	$booking_data = $this->booking_model->getOneEmail($booking_id);
	if ($booking_data === false)						// enqueued an error
		{
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking');
		return;
		}
	$config_data = $this->config_model->getData(CONFIG_CATEGORY_SELFBOOK);		
	$template_list = $this->config_model->getTemplateArray(CONFIG_CATEGORY_MY_BOOKING_TEMPLATE, Text::_('COM_RENTALOTPLUS_SELECT'));
    $lang_array = $this->config_model->getLanguageArray(Text::_('COM_RENTALOTPLUS_DEFAULT'));
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/document_helper.php';
	$sb_document_dir = str_replace('%SITE_ROOT%', JPATH_ROOT, $config_data->sb_document_dir);
    $doc_list = LARP_doc::get_documents($sb_document_dir, $booking_id, $booking_data->unit_id);         // get documents for the current booking
	$view = $this->getView('booking','html');
    $view->id = $booking_id;
    $view->lang_array = $lang_array;
    $view->booking_data = $booking_data;
    $view->doc_list = $doc_list;
    $view->sb_document_dir = $sb_document_dir;
    $view->template_list = $template_list;
    $view->odt_list = $this->getModel('odt')->getList();
	$view->my_booking_link = LARP_email::makeMyBookingLink($booking_data);
	$view->document_management();
}

//-------------------------------------------------------------------------------
// Make an uploaded file name safe: no path parts, only A-Z a-z 0-9 . _ - and one dot before a whitelisted extension
// Returns the safe name or FALSE if the name or the extension is not acceptable
// (private, so that Joomla cannot call it as a task)
//
private function sanitize_upload_name($name)
{
	$allowed = array('html', 'htm', 'txt', 'pdf', 'jpg', 'jpeg', 'png', 'gif', 'doc', 'docx', 'odt', 'xls', 'xlsx', 'ods');
	$name = basename(str_replace('\\', '/', (string) $name));
	$name = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
	$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
	$base = str_replace('.', '_', pathinfo($name, PATHINFO_FILENAME));
	if (($base === '') || !in_array($ext, $allowed, true))
		return false;
	return $base.'.'.$ext;
}

//-------------------------------------------------------------------------------
// My Booking document upload
//
function document_upload()
{
	LARP_admin::check_super_user();
	$this->checkToken();
	$booking_id = $this->input->get('id', 0, 'int');
	$file = $this->input->files->get('file_upload', array());
if ($file['name'] == '')
		{
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking&task=documents&id='.$booking_id);
		return;
		}

// Handle upload errors

	if ($file['error'] > 0)
		{
		$this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_ERROR_UPLOAD', $file['error']), 'error');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking&task=documents&id='.$booking_id);
		return;
		}
        
// validate and save the uploaded file

    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/document_helper.php';
// only the sanitised name is used from here on (no path parts, safe characters, whitelisted extension)
    $file_name = $this->sanitize_upload_name($file['name']);
    if ($file_name === false)
        {
        $this->app->enqueueMessage(Text::_('JLIB_MEDIA_ERROR_WARNFILETYPE'), 'error');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking&task=documents&id='.$booking_id);
		return;
        }
    if (!LARP_doc::validate_filename($file_name, $booking_id))
        {
        $this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_UPLOAD_FILENAME',$booking_id), 'error');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking&task=documents&id='.$booking_id);
		return;
        }
    $sb_document_dir = $this->config_model->getData('sb_document_dir');
	$sb_document_dir = str_replace('%SITE_ROOT%', JPATH_ROOT, $sb_document_dir);
	if (!is_writeable($sb_document_dir))
        {
        $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_FOLDER_NOT_WRITEABLE').': '.$sb_document_dir, 'error');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking&task=documents&id='.$booking_id);
		return;
        }
if (is_uploaded_file($file['tmp_name']) && move_uploaded_file($file['tmp_name'], $sb_document_dir.'/'.$file_name))
        $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_FILE_UPLOADED').': '.$file_name, 'message');
    else
        {
        $error = print_r(error_get_last(),true);
        $this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_ERROR_UPLOAD', $error), 'error');
        }
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking&task=documents&id='.$booking_id);
}

//-------------------------------------------------------------------------------
// My Booking document edit
//
function document_edit()
{
	$booking_id = $this->input->get('id', 0, 'int');
	$booking_data = $this->booking_model->getOneEmail($booking_id);
    $doc_index = $this->input->get('doc_index', 0, 'int');
	$config_data = $this->config_model->getData(CONFIG_CATEGORY_SELFBOOK);		
    $lang_array = $this->config_model->getLanguageArray(Text::_('COM_RENTALOTPLUS_DEFAULT'));
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/document_helper.php';
	$sb_document_dir = str_replace('%SITE_ROOT%', JPATH_ROOT, $config_data->sb_document_dir);
    $doc_list = LARP_doc::get_documents($sb_document_dir, $booking_id, $booking_data->unit_id);         // get documents for the current booking
    $file_extension = pathinfo($doc_list[$doc_index]['filename'], PATHINFO_EXTENSION);
    if ( ($file_extension != 'html') && ($file_extension != 'txt') )           // can't happen but just in case
        {
        $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_INVALID').': '.$file_extension, 'error');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking&task=documents&id='.$booking_id);
		return;
        }
	$template_list = $this->config_model->getTemplateArray(CONFIG_CATEGORY_MY_BOOKING_TEMPLATE, Text::_('COM_RENTALOTPLUS_SELECT'));
    $file_contents = file_get_contents($sb_document_dir.'/'.$doc_list[$doc_index]['filename']);
	$view = $this->getView('booking','html');
    $view->id = $booking_id;
    $view->lang_array = $lang_array;
    $view->booking_data = $booking_data;
    $view->doc_list = $doc_list;
    $view->sb_document_dir = $sb_document_dir;
    $view->template_list = $template_list;
    $view->odt_list = $this->getModel('odt')->getList();
    $view->edit_file = $doc_list[$doc_index]['filename'];             // puts the view into edit mode
    $view->file_contents = $file_contents;
	$view->my_booking_link = LARP_email::makeMyBookingLink($booking_data);
	$view->document_management();
}

//-------------------------------------------------------------------------------
// My Booking document save after edit
//
function document_save()
{
	$this->checkToken();
	$booking_id = $this->input->get('id', 0, 'int');
	$file_text = $this->input->get('file_text', '', 'RAW');
	if (!Factory::getApplication()->getIdentity()->authorise('core.admin'))							// if not Super Admin
		{
		$safeHtmlFilter = InputFilter::getInstance(array(), array(), 1, 1);
		$file_text = $safeHtmlFilter->clean($file_text, 'html');
		}
	$edit_file = $this->input->get('edit_file', '', 'STRING');
    $sb_document_dir = $this->config_model->getData('sb_document_dir');
	$sb_document_dir = str_replace('%SITE_ROOT%', JPATH_ROOT, $sb_document_dir);
    if (!is_writeable($sb_document_dir))
        {
        $msg = Text::_('COM_RENTALOTPLUS_MYDOC_FOLDER_ERROR');
		if (!empty($sb_document_dir))
			$msg .= '<br>'.Text::_('COM_RENTALOTPLUS_FOLDER_NOT_WRITEABLE').': '.$sb_document_dir;
	    $this->app->enqueueMessage($msg, 'error');
        }
	else
		{
	    $ret = file_put_contents($sb_document_dir.'/'.$edit_file, $file_text);
		if ($ret === false)
		    $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_FILE_NOT_WRITEABLE'), 'error');
		else
		    $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_SAVED'), 'message');
		}
    $this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking&task=documents&id='.$booking_id);
}

//-------------------------------------------------------------------------------
// My Booking document deletion
//
function document_delete()
{
	$this->checkToken();
	$booking_id = $this->input->get('id', 0, 'int');
    $doc_index = $this->input->get('doc_index', 0, 'int');
	$booking_data = $this->booking_model->getOne($booking_id);
    $sb_document_dir = $this->config_model->getData('sb_document_dir');
	$sb_document_dir = str_replace('%SITE_ROOT%', JPATH_ROOT, $sb_document_dir);
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/document_helper.php';
    $doc_list = LARP_doc::get_documents($sb_document_dir, $booking_id, $booking_data->unit_id);         // get documents for the current booking
    @unlink($sb_document_dir.'/'.$doc_list[$doc_index]['filename']);
    $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_DELETED').' '.$doc_list[$doc_index]['filename'], 'message');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking&task=documents&id='.$booking_id);
}

//-------------------------------------------------------------------------------
// My Booking document creation from a template
//
function document_create()
{
	$booking_id = $this->input->get('id', 0, 'int');
	$booking_data = $this->booking_model->getOneEmail($booking_id);
    if ($booking_data === false)
        {
        $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_RECORD_NOT_FOUND')." ($booking_id)", 'error');
    	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking&task=documents&id='.$booking_id);
        return;
        }
   	$template_id = $this->input->get('template_id', 0, 'int');
	$language_tag = $this->input->get('language_tag', '', 'STRING');
    if (empty($template_id))
        {
        $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_SELECT_TEMPLATE'), 'message');
    	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking&task=documents&id='.$booking_id);
        return;
        }
	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_SELFBOOK);		
    $template = $this->config_model->getOne($template_id, 'id', $language_tag);
	$lang = Factory::getLanguage();
    LARP_Util::load_language($language_tag);   		// force language load for date translations   
    $merged_text = LARP_email::email_merge($booking_data, $template->value, $config_data->date_format_email);
    LARP_Util::load_language('');   				// reload the default language for the logged in user    
    $lang_array = $this->config_model->getLanguageArray(Text::_('COM_RENTALOTPLUS_DEFAULT'));
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/document_helper.php';
	$sb_document_dir = str_replace('%SITE_ROOT%', JPATH_ROOT, $config_data->sb_document_dir);
    $doc_list = LARP_doc::get_documents($sb_document_dir, $booking_id, $booking_data->unit_id);         // get documents for the current booking
	$template_list = $this->config_model->getTemplateArray(CONFIG_CATEGORY_MY_BOOKING_TEMPLATE, Text::_('COM_RENTALOTPLUS_SELECT'));
	$view = $this->getView('booking','html');
    $view->id = $booking_id;
    $view->lang_array = $lang_array;
    $view->booking_data = $booking_data;
    $view->doc_list = $doc_list;
    $view->sb_document_dir = $sb_document_dir;
    $view->template_list = $template_list;
    $view->odt_list = $this->getModel('odt')->getList();
    $view->edit_file = 'B'.$booking_id.'_'.$template->name.'.html';             // puts the view into edit mode
    $view->file_contents = $merged_text;
	$view->my_booking_link = LARP_email::makeMyBookingLink($booking_data);
	$view->document_management();
}

function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK."&controller=booking");
}

function reset_search()
{
    $admin_date_format_input = $this->config_model->getData('admin_date_format_input');
    $one_month_ago   = date('Y-m-d', strtotime('-1 month'));
    $one_month_ago   = LARP_Util::format_date($one_month_ago, $admin_date_format_input);
    $one_year_future = date('Y-m-d', strtotime('+1 year'));
    $one_year_future = LARP_Util::format_date($one_year_future, $admin_date_format_input);
	$this->input->set('search', '');
	$this->input->set('booking_filter_b_state', '-1');
	$this->input->set('booking_filter_unit', '0');
	$this->input->set('booking_filter_start_date', $one_month_ago);
	$this->input->set('booking_filter_end_date', $one_year_future);
	$this->input->set('filter_order', 'DATE_FROM');
	$this->input->set('filter_order_Dir', 'ASC');
	$this->input->set('limitstart', 0);
	$this->display();
}

}