<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 19 February 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

#[\AllowDynamicProperties]
class RentalotplusControllerBooking extends BaseController
{

function __construct()
{
	parent::__construct();
	$this->registerTask('pay_online','my_booking');
	$this->app = Factory::getApplication();
}

// -------------------------------------------------------------------------------
// Show the first booking page
//
function book1()
{
	LARP_trace::trace("\n-----\nbook1\n-----\n");
	$this->get_common_data();

// if we have data in the session, use it, otherwise initialise with defaults in getPostData()

	$post_data = $this->app->getUserState(LARP_COMPONENT."booking", null);
	if (!$post_data)
		$post_data = $this->booking_model->getPostData($this->config_data, $this->extras_list);

// Initialise the email address with the logged in user's email address
// - we no longer initialise the name because Joomla only has one name field and we have three. It just didn't work.

	$user_info = LARP_Util::getUser();
	if (!$user_info->guest)
		$post_data->email = $user_info->email;
	
	$view = $this->getView('book','html');	
	$view->unit_data = $this->unit_data;
	$view->errormessages = array();
	$view->unit_list = $this->unit_list;
	$view->currency_list = $this->currency_list;
	$view->config_data = $this->config_data;
	$view->context = $this->context;
	$view->post_data = $post_data;
	$view->leadsource_list = $this->leadsource_list;
	$view->extras_list = $this->extras_list;
	$view->currency_symbol = $this->currency_symbol;
	$view->currency_format = $this->currency_format;
	$view->voucher_count = $this->voucher_count;
	$view->country_codes = $this->country_codes;
	$view->display();
}

// -------------------------------------------------------------------------------
// Receive input from book1 and validate
// - if any errors, show book1
// - if all ok, show book2
//
function ajax_book1_submit()
{
	LARP_trace::trace("\n-----------------\najax_book1_submit\n-----------------\n");
    $token = Session::getFormToken();				    // don't use Session::checkToken() because it just redirects to the home page
    if (!$this->input->get($token, '', 'string'))		// this way is more user friendly
		{
		LARP_trace::trace(" ajax_book1_submit, session expired");
		echo '...';					// tell the Javascript to redirect to book1
		return;
		}

	$this->get_common_data();

// get the form data and validate it 

	$post_data = $this->booking_model->getPostData($this->config_data, $this->extras_list);
	$check_result = $this->booking_model->check_data($this->errorMessages, $this->leadsource_list, $this->extras_list, $this->config_data, $this->unit_data);
	if (!$check_result)
		{
		$view = $this->getView('book','html');	
		$view->unit_data = $this->unit_data;
		$view->errormessages = $this->errorMessages;
		$view->unit_list = $this->unit_list;
		$view->currency_list = $this->currency_list;
		$view->leadsource_list = $this->leadsource_list;
		$view->config_data = $this->config_data;
		$view->context = $this->context;
		$view->post_data = $post_data;
		$view->extras_list = $this->extras_list;
		$view->currency_symbol = $this->currency_symbol;
		$view->currency_format = $this->currency_format;
		$view->voucher_count = $this->voucher_count;
		$view->country_codes = $this->country_codes;
		$view->draw_main_form();
		return;	
		}
		
// the form data is valid, save it in the session

	LARP_trace::trace(" saving session data: ".print_r($post_data,true));
	$this->app->setUserState(LARP_COMPONENT."booking", $post_data);

// Add the quantities to the extras list then calculate the total extras prices

	foreach ($post_data->extra_qty_array as $id => $qty)
		$this->extras_list[$id]['equantity'] = $qty;
	$total_extras = $this->extra_model->priceExtras($this->extras_list, $this->context['datefrom_yyyy_mm_dd'], $this->context['dateto_yyyy_mm_dd'],
							$post_data->num_adults,  $post_data->num_children, $post_data->num_babies);

// check availability and price the booking
// check_model->get_availability() calls calculateBookingPrices()
// - which needs the extras prices, voucher_code and people numbers to fully price the booking

	$this->backend_booking_model->initData($this->config_data);
	$this->backend_booking_model->_data->extras_price = $total_extras;
	$this->backend_booking_model->_data->voucher_code = $post_data->voucher_code;
	$this->backend_booking_model->_data->num_adults = $post_data->num_adults;
	$this->backend_booking_model->_data->num_reduced = $post_data->num_reduced ?? 0;
	$this->backend_booking_model->_data->num_children = $post_data->num_children;
	$this->backend_booking_model->_data->num_babies = $post_data->num_babies;
	$this->availability_code = $this->check_model->get_availability($this->availability_message, $this->price_rows, $this->context, 
		$this->currency_data, $this->config_data, $this->unit_data, $this->backend_booking_model);
	LARP_trace::trace("availability_code = ".$this->availability_code);
	if ($this->availability_code != GA_AVAILABLE)
		{
		LARP_trace::trace(" ... not available: ".$this->availability_code);
		echo '...';					// tell the Javascript to redirect to book1
		return;
		}

// user can move to the confirmation page (book2)

	$this->backend_booking_model->calculatePaymentSchedule($this->config_data, $this->currency_rate);

// call the onRentalotSubmitBooking event

	$args = array('com_rentalot.booking', $post_data, $this->backend_booking_model, $check_result);
	Factory::getApplication()->triggerEvent('onRentalotSubmitBooking', $args);
	
// Show book2, the confirmation page

	$view = $this->getView('book','html');
	$view->unit_data = $this->unit_data;
	$view->config_data = $this->config_data;
	$view->setModel($this->config_model);
	$view->context = $this->context;
	$view->post_data = $post_data;
	$view->extras_list = $this->extras_list;
	$view->total_extras = $total_extras;
	$view->currency_symbol = $this->currency_symbol;
	$view->currency_rate = $this->currency_rate;
	$view->currency_format = $this->currency_format;
	$view->backend_booking_data = $this->backend_booking_model->_data;
	$view->book2();		// the Javascript will replace the entire page with the output from book2
}

//-------------------------------------------------------------------------------
// Receive input from book2
// - the user has confirmed he wants to go ahead
// - we need to store the booking in Payage and display the payment buttons
//
function book2_submit()
{
	LARP_trace::trace("\n------------\nbook2_submit\n------------\n");
    $token = Session::getFormToken();				    // don't use Session::checkToken() because it just redirects to the home page
    if (!$this->input->get($token, '', 'string'))		// this way is more user friendly
		{
		LARP_trace::trace(" session expired");
		$this->book1();
		return;
		}

// if user clicked the "Change Details" button, go back to book1

	$change_button = $this->input->get('change_button', '', 'string');
	if (!empty($change_button))
		{
		LARP_trace::trace(" change button");
		$this->book1();
		return;	
		}

	$this->get_common_data();

// we should have the booking form data in the session - if not we can't proceed

	$post_data = $this->app->getUserState(LARP_COMPONENT."booking", null);
	if (!$post_data)
		{
		LARP_trace::trace(" form data not in session");
		$this->book1();
		return;
		}

// check the agreement was ticked, if configured	

	$check_terms = $this->input->get('check_terms', 0, 'int');
	if (!empty($this->config_data->sb_terms_link) && !$check_terms)
		{
		LARP_trace::trace(" check_terms is not set");
		$this->book1();
		return;
		}

// Add the quantities to the extras list then calculate the total extras prices

	foreach ($post_data->extra_qty_array as $id => $qty)
		$this->extras_list[$id]['equantity'] = $qty;
	$total_extras = $this->extra_model->priceExtras($this->extras_list, $this->context['datefrom_yyyy_mm_dd'], $this->context['dateto_yyyy_mm_dd'],
							$post_data->num_adults,  $post_data->num_children, $post_data->num_babies);

// some time has elapsed so re-check the availability and re-price the booking
// check_model->get_availability() calls calculateBookingPrices()
// - which needs the extras prices, voucher_code and people numbers to fully price the booking

	$this->backend_booking_model->initData($this->config_data);
	$this->backend_booking_model->_data->extras_price = $total_extras;
	$this->backend_booking_model->_data->voucher_code = $post_data->voucher_code;
	$this->backend_booking_model->_data->num_adults = $post_data->num_adults;
	$this->backend_booking_model->_data->num_reduced = $post_data->num_reduced ?? 0;
	$this->backend_booking_model->_data->num_children = $post_data->num_children;
	$this->backend_booking_model->_data->num_babies = $post_data->num_babies;
	$this->availability_code = $this->check_model->get_availability($this->availability_message, $this->price_rows, $this->context, 
		$this->currency_data, $this->config_data, $this->unit_data, $this->backend_booking_model);
	LARP_trace::trace("availability_code = ".$this->availability_code);
	if ($this->availability_code != GA_AVAILABLE)
		{
		LARP_trace::trace(" dates no longer available: ".$this->availability_code);
		$this->book1();
		return;
		}

// the unit_id, dates, currency and currency_rate were populated into the back end booking model by $check_model->get_availability()	
// - populate the rest of the booking data
// - it will be stored temporarily in the Payage app_transaction_details
// - if payment completes successfully it will be written to the booking table

	$this->backend_booking_model->_data->state = $this->config_data->sb_new_type;
	$this->backend_booking_model->_data->source = LARP_BOOKING_SOURCE_ONLINE;
	$this->backend_booking_model->_data->salutation = $post_data->salutation;
	$this->backend_booking_model->_data->forenames = $post_data->forenames;
	$this->backend_booking_model->_data->surname = $post_data->surname;
	$this->backend_booking_model->_data->address1 = $post_data->address1;
	$this->backend_booking_model->_data->address2 = $post_data->address2;
	$this->backend_booking_model->_data->city = $post_data->city;
	$this->backend_booking_model->_data->county = $post_data->county;
	$this->backend_booking_model->_data->postcode = $post_data->postcode;
	$this->backend_booking_model->_data->country = $post_data->country;
	$this->backend_booking_model->_data->email = $post_data->email;
	$this->backend_booking_model->_data->phone_home = $post_data->phone_home;
	$this->backend_booking_model->_data->phone_mobile = $post_data->phone_mobile;
	$this->backend_booking_model->_data->date_booked = date('Y-m-d');
	$this->backend_booking_model->_data->leadsource_id = $post_data->leadsource_id;
	$this->backend_booking_model->_data->comments = $post_data->comments;
	$this->backend_booking_model->_data->num_adults = $post_data->num_adults;
	$this->backend_booking_model->_data->num_reduced = $post_data->num_reduced ?? 0;
	$this->backend_booking_model->_data->num_children = $post_data->num_children;
	$this->backend_booking_model->_data->num_babies = $post_data->num_babies;
	$this->backend_booking_model->_data->extras_tax_rate = $this->config_data->extras_tax_rate;
	$this->backend_booking_model->_data->accommodation_tax_rate = $this->config_data->accommodation_tax_rate;
	$this->backend_booking_model->_data->udf1 = $post_data->udf1;
	$this->backend_booking_model->_data->udf2 = $post_data->udf2;
	$this->backend_booking_model->_data->udf3 = $post_data->udf3;
	$this->backend_booking_model->_data->udf4 = $post_data->udf4;
	$this->backend_booking_model->_data->udf5 = $post_data->udf5;
	$this->backend_booking_model->_data->udl1 = $post_data->udl1;
	$list_list = str_replace(array("\r","\n"),'',$this->config_data->udf_list_list);
	$list_array = explode(",",$list_list);
	if (isset($list_array[$post_data->udl1]))
		$this->backend_booking_model->_data->udl1_value = $list_array[$post_data->udl1];
	else
		$this->backend_booking_model->_data->udl1_value = '';

// set the price notes

	$this->backend_booking_model->base_price_detail($this->price_rows, $this->config_data->date_format, $this->currency_rate, $this->currency_symbol, $this->currency_format);

// calculate the payment schedule

	$this->backend_booking_model->calculatePaymentSchedule($this->config_data, $this->currency_rate);

// log the booking data in the RP system log
	
	$log_model = $this->getModel('log');
	$log_title = Text::_('COM_RENTALOTPLUS_BOOKING_CHECKOUT').': '.$this->unit_data->unit_name.', '.$this->backend_booking_model->_data->surname.', '.$this->backend_booking_model->_data->date_from.' - '.$this->backend_booking_model->_data->date_to;
	$log_struct = new stdClass();
	$log_struct->booking_data = $this->backend_booking_model->_data;
	$log_struct->extras_data = $this->extras_list;
	$log_struct->info = new stdClass();
	$log_struct->info->client_ip = $this->getIPaddress();
	$log_detail = serialize($log_struct);
	$log_model->create_new(LARP_LOG_CHECKOUT_STRUCT, $log_title, $log_detail);

// get the payment buttons and store the booking and extras in Payage

	$expected_payment_amount = $this->backend_booking_model->_data->_initial_booking_total;
	$payment_buttons = $this->getPaymentButtons($this->config_data, $this->backend_booking_model->_data, $this->extras_list, $this->unit_data, $expected_payment_amount, true);
	
// Show the payment page

	$view = $this->getView('_payment','html');
	$view->unit_data = $this->unit_data;
	$this->config_data->TEMPLATE_SB_PREPAY_TEXT = $this->config_model->getData('TEMPLATE_SB_PREPAY_TEXT');
	$view->config_data = $this->config_data;
	$view->context = $this->context;
	$view->currency_symbol = $this->currency_symbol;
	$view->currency_format = $this->currency_format;
	$view->expected_payment_amount = $expected_payment_amount;
	$view->payment_buttons = $payment_buttons;
	$view->display();
}

// -------------------------------------------------------------------------------
// Get common data for the booking functions
//
function get_common_data()
{
	LARP_trace::trace("Front booking, get_common_data");
	$this->context = LARP_Util::get_context();
	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
	$this->check_model = $this->getModel('check');
	$this->currency_model = $this->getModel('currency');
	$this->unit_model = $this->getModel('unit');
	$this->config_model = $this->getmodel('config_base');
	$this->extra_model = $this->getModel('extra');
	$this->attribute_model = $this->getModel('attribute');
	$this->voucher_model = $this->getModel('voucher');
	$this->config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_SCHEDULE.','.CONFIG_CATEGORY_SELFBOOK.','.CONFIG_CATEGORY_CLASSIC);
	$this->backend_booking_model = $this->getModel('booking');
	$this->currency_data = $this->currency_model->getCurrencyByCode($this->context['currency']);
	if ($this->currency_data == false)
		{
		LARP_Util::init_context();                    // reset the context
		$this->setRedirect(Uri::current());          // redirect back to the same page with no query
		return;
		}
	$this->currency_list = $this->currency_model->getCurrencyArray(1);
	$this->currency_rate = $this->currency_data->customer_rate;
	$this->currency_symbol = $this->currency_data->symbol;
	$this->currency_format = $this->currency_data->currency_format;
	$this->extras_list = $this->extra_model->getOneBookingExtras(0, $this->currency_rate, 1, $this->context['unit_id']);
	$this->num_extras = count($this->extras_list);
	$this->leadsource_model = $this->getModel('leadsource');
	$this->leadsource_list = $this->leadsource_model->getLeadsourceArray('', Text::_('COM_RENTALOTPLUS_SELECT'));
	$this->num_leadsource = count($this->leadsource_list);
	$this->country_model = $this->getModel('country');
	$this->country_codes = $this->country_model->getCountryArray('1', Text::_('COM_RENTALOTPLUS_SELECT'));
	$this->voucher_count = $this->voucher_model->getActiveVoucherCount();
	$this->booking_model = $this->getModel('front_booking');
	$this->unit_data = $this->unit_model->getOne($this->context['unit_id']);
	$this->unit_list = $this->unit_model->getUnitArray('', 1);
	$this->errorMessages = array();
	$this->availability_message = '';
	$this->price_rows = array();
}

// -------------------------------------------------------------------------------
// Return the extras table for the selected unit and currency
//
function ajax_get_extras()
{
	LARP_trace::trace("Front booking, ajax_get_extras");
	$this->context = LARP_Util::get_context();
	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
	$this->currency_model = $this->getModel('currency');
	$this->config_model = $this->getmodel('config_base');
	$this->extra_model = $this->getModel('extra');
	$this->config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_CLASSIC);
	$this->currency_data = $this->currency_model->getCurrencyByCode($this->context['currency']);
	$this->extras_list = $this->extra_model->getOneBookingExtras(0, $this->currency_data->customer_rate, 1, $this->context['unit_id']);
	$this->num_extras = count($this->extras_list);
	$view = $this->getView('book','html');	
	$view->config_data = $this->config_data;
	$view->extras_list = $this->extras_list;
	$view->currency_symbol = $this->currency_data->symbol;
	$view->currency_format = $this->currency_data->currency_format;
	$view->show_extras();
}

// -------------------------------------------------------------------------------
// Can get here with task "my_booking" or "pay_online"
// Show the subsequent payments page
// The id is the Long ID (lid) of the booking record
//
function my_booking()
{
	LARP_trace::trace("Front booking, my_booking");
	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
	$backend_booking_model = $this->getModel('booking');
	$config_model = $this->getmodel('config_base');
	$config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_SELFBOOK);
	$unit_model = $this->getModel('unit');
	$currency_model = $this->getModel('currency');
	$lid = $this->input->get('id','','STRING');

// Verify the long booking ID

	if (!LARP_Util::is_lid($lid))			// possible lid?
		{
		LARP_trace::trace("My booking, bad lid specified: $lid");
		echo '<h2>'.Text::_('COM_RENTALOTPLUS_MY_BOOKING').'</h2>';
		echo '<div class="rp_page">'.Text::_('COM_RENTALOTPLUS_INVALID_TRANSACTION').'</div>';
		return;
		}

// Get the booking record

	$booking_data = $backend_booking_model->getOne($lid,'lid');	// get booking by Long ID	
	if ($booking_data === false)
		{
		LARP_trace::trace("Front booking, my_booking, $lid not found in booking table");
		echo '<h2>'.Text::_('COM_RENTALOTPLUS_MY_BOOKING').'</h2>';
		echo '<div class="rp_page">'.Text::_('COM_RENTALOTPLUS_INVALID_TRANSACTION').'</div>';
		return;
		}

// if the booking is cancelled, only allow access if $config_data->sb_allow_myb_cancelled is set

	if (($booking_data->state == STATE_INACTIVE) && !$config_data->sb_allow_myb_cancelled)
		{
		LARP_trace::trace("Front booking, my_booking, $lid is a cancelled booking");
		echo '<h2>'.Text::_('COM_RENTALOTPLUS_MY_BOOKING').'</h2>';
		echo '<div class="rp_page">'.Text::_('COM_RENTALOTPLUS_INVALID_TRANSACTION').'</div>';
		return;
		}

// get the list of documents for this booking

    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/document_helper.php';
   	$sb_document_dir = str_replace('%SITE_ROOT%', JPATH_ROOT, $config_data->sb_document_dir);
    $doc_list = LARP_doc::get_documents($sb_document_dir, $booking_data->id, $booking_data->unit_id);

// if we have a document ID, it is being requested by the popup window - read and serve the document requested

	$doc_index = $this->input->get('doc', 0, 'int');
    if ($doc_index != 0)
        {
        if (!isset($doc_list[$doc_index]))
            return;
        $file_path = $sb_document_dir.'/'.$doc_list[$doc_index]['filename'];
		$file_ext = pathinfo($file_path, PATHINFO_EXTENSION);
    	$file_name = basename($file_path);
    	$mime_type = self::getMimeType($file_ext);
    	while (@ob_end_clean());			// clean all output buffers - on some servers it is very important to clean all of them!
        header('Cache-control: private');
        header('Content-Length: '.filesize($file_path));
    	header("Content-Type: ".$mime_type);
    	header('Content-Disposition: inline; filename="'.$file_name.'"');
        readfile($file_path);
		@ob_flush();
		@flush();
        exit;
        }

// Get the unit name

	$unit_data = $unit_model->getOne($booking_data->unit_id);
	if ($unit_data === false)
		{
		$message = Text::_('COM_RENTALOTPLUS_INVALID_TRANSACTION').' (unit not found)';	// should never happen
		echo '<div class="rp_page">'.$message.'</div>';
		return;
		}

// Get more data

	$payment_list = $backend_booking_model->getPayments();
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/email_helper.php';
	$total_paid = LARP_email::getTotalPaid($booking_data);
	$currency_model->getCurrencyByCode($booking_data->currency);
	$this->currency_format = $currency_model->_data->currency_format;
	$this->currency_symbol = $currency_model->_data->symbol;
	$extra_model = $this->getModel('extra');
	$extras_list = $extra_model->getOneBookingExtras($booking_data->id, $booking_data->currency_rate); 
	$payment_due_info = $this->calculateAmountsDue($booking_data, $payment_list);
            
// initialise the view

	$view = $this->getView('mybooking', 'html');
    $view->payment_due_status = $payment_due_info['status'];
	$view->expected_payment_amount = $payment_due_info['expected_payment_amount'];
	$view->config_data = $config_data;
	$view->booking_data = $booking_data;
	$view->extras_list = $extras_list;
	$view->unit_name = $unit_data->unit_name;
	$view->currency_format = $this->currency_format;
	$view->currency_symbol = $this->currency_symbol;
	$view->total_paid = $total_paid;
	$view->my_booking_link = LARP_email::makeMyBookingLink($booking_data);
    $view->config_data = $config_data;
    $view->doc_list = $doc_list;

// if the booking is cancelled, show TEMPLATE_BOOKING_INACTIVE and stop

    if ($booking_data->state == STATE_INACTIVE)
		{
		$template = $config_model->getData('TEMPLATE_BOOKING_INACTIVE');
		$booking_data = $backend_booking_model->getOneEmail($booking_data->id);
		$view->message = LARP_email::email_merge($booking_data, $template, $config_data->date_format);
    	$view->display();
        return;
		}

// if the booking is completed, show TEMPLATE_BOOKING_COMPLETE and stop

    if ($booking_data->state == STATE_COMPLETED)
		{
		$template = $config_model->getData('TEMPLATE_BOOKING_COMPLETE');
		$booking_data = $backend_booking_model->getOneEmail($booking_data->id);
		$view->message = LARP_email::email_merge($booking_data, $template, $config_data->date_format);
    	$view->display();
        return;
		}

// if no payments are due, show TEMPLATE_PAYMENT_COMPLETE

	if ($payment_due_info['status'] == 0)
		{
		$template = $config_model->getData('TEMPLATE_PAYMENT_COMPLETE');
		$booking_data = $backend_booking_model->getOneEmail($booking_data->id);
        $view->message = LARP_email::email_merge($booking_data, $template, $config_data->date_format);;
    	$view->display();
        return;
		}

// there are payments outstanding
// get the payment buttons

	$expected_payment_amount = $payment_due_info['expected_payment_amount'];
    $view->payment_buttons = $this->getPaymentButtons($config_data, $booking_data, array(), $unit_data, $expected_payment_amount, false);
    $view->expected_payment_amount = $expected_payment_amount;
    if ($payment_due_info['status'] == 2)
        $view->payment_due_date = $payment_due_info['next_due_date'];
    $view->display();
}

//-------------------------------------------------------------------------------
// Get the payment button HTML from the Payage payment component
// $new_booking is true for an initial booking and false for a subsequent payment
//
function getPaymentButtons($config_data, $booking_data, $extras_data, $unit_data, $expected_payment_amount, $new_booking)
{
	LARP_trace::trace("Front booking, getPaymentButtons");
	$lang_obj = Factory::getLanguage();
	$language_code = $lang_obj->get('tag');
	$return_array = array();

// make a smaller extra array to store in Payage
// - the booking only needs the quantity and total price

	$booked_extras = array();
	foreach ($extras_data as $extra_id => $extra_info)
		if ($extra_info['equantity'] > 0)
			{
			$extra = array();
			$extra['equantity'] = $extra_info['equantity'];
			$extra['total_price'] = $extra_info['total_price'];
			$booked_extras[$extra_id] = $extra;
			}

// if the unit has an account_group use that, otherwise use the global config

    if (empty($unit_data->account_group))
        $account_group = $config_data->account_group;
    else
        $account_group = $unit_data->account_group;

// if we have two account groups and this is a subsequent payment, use the second account group

    $account_groups = explode(',',$account_group);
    $account_group = $account_groups[0];
    if ( (!$new_booking) && (isset($account_groups[1])) )
        $account_group = $account_groups[1];        

	if (!file_exists(JPATH_ADMINISTRATOR.'/components/com_payage/api.php'))
		{
		LARP_trace::trace("getPaymentButtons: Payage is not installed");
		$return_array['status'] = false;
		$return_array['html'] = Text::_('COM_RENTALOTPLUS_PAYAGE_NOT_INSTALLED');
		return $return_array;
		}
	require_once JPATH_ADMINISTRATOR.'/components/com_payage/api.php';
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/email_helper.php';

	$info_array = array();										// store some details in app_transaction_details for when payment completes
	$info_array['Unit_name'] = $unit_data->unit_name;			// these are just for visual reference in Payage
	$info_array['Name'] = LARP_Util::full_name($booking_data->salutation, $booking_data->forenames, $booking_data->surname);
	$info_array['Date_from'] = $booking_data->date_from;
	$info_array['Date_to'] = $booking_data->date_to;
	$info_array['Booking_data'] = $booking_data;				// the booking data and the extras are what we really need
	$info_array['Extra_data'] = $booked_extras;
	$info_array['language'] = $language_code;
	if ($new_booking)
		$info_array['New_booking'] = 'Y';
	else
		$info_array['New_booking'] = 'N';
	$booking_data->currency_format = $this->currency_format;
	$booking_data->currency_symbol = $this->currency_symbol;
	$app_vars = ['T_B_REF','T_NUM_ADULTS','T_NUM_REDUCED','T_NUM_CHILDREN','T_NUM_BABIES','T_NUM_PEOPLE','T_NIGHTS','T_DAYS',
		'T_BASE_PRICE','T_BASE_NET','T_BASE_TAX','T_TOTAL_PRICE','T_TOTAL_NET','T_TOTAL_TAX','T_DEPOSIT','T_TOTAL_COST','T_TOTAL_DUE',
		'T_TOTAL_DUE_NOW','T_VOUCHER_CODE',
		'T_EXTRAS_PRICE','T_EXTRAS_NET','T_EXTRAS_TAX',
		'T_TOURIST_TAX','T_TOURIST_TAX_DETAIL',
		'T_DISCOUNT','T_UOPA_AMOUNT','T_UOPA_PEOPLE'];
	foreach ($app_vars as $var)
		$info_array[$var] = LARP_email::email_resolve($booking_data, Constant($var), '');	
	unset($booking_data->currency_format);
	unset($booking_data->currency_symbol);

	$call_array = array();
	$call_array['currency'] = $booking_data->currency;
	$call_array['group'] = $account_group;
	$call_array['app_name'] = 'RentalotPlus';
	$call_array['item_name'] = $unit_data->unit_name;
	$call_array['item_description'] = $booking_data->date_from.' - '.$booking_data->date_to;
	$call_array['firstname'] = $booking_data->forenames;
	$call_array['lastname'] = $booking_data->surname;
	$call_array['address1'] = $booking_data->address1;
	$call_array['address2'] = $booking_data->address2;
	$call_array['city'] = $booking_data->city;		
	$call_array['state'] = $booking_data->county;	
	$call_array['zip_code'] = $booking_data->postcode;
	if (strlen($booking_data->country) == 2)
		$call_array['country_code'] = $booking_data->country;
	else
		$call_array['country'] = $booking_data->country;
	$call_array['email'] = $booking_data->email;		
	$call_array['app_transaction_details'] = $info_array;
	$call_array['gross_amount'] = $expected_payment_amount;
	$call_array['app_transaction_id'] = $booking_data->lid;
	$call_array['app_return_url'] = LARP_Util::get_view_url('postpay');
	$call_array['app_update_path'] = JPATH_ROOT.'/components/com_rentalotplus/payment_update.php';
	if ($expected_payment_amount == 0)
		$call_array['layout'] = LAPG_LAYOUT_TID_ONLY;
	else
		$call_array['layout'] = $config_data->sb_button_layout;

	LARP_trace::trace("getPaymentButtons: Calling Payage Get_Buttons with call_array: ".print_r($call_array,true));
	$return_status = PayageApi::get_buttons($call_array, $html);

	if ($return_status != 0)
		{
		LARP_trace::trace("getPaymentButtons Payage returned error $return_status");
		$return_array['status'] = false;
		$return_array['html'] = $html;
		return $return_array;
		}

	LARP_trace::trace("getPaymentButtons returning true");
	$return_array['status'] = true;
	$return_array['html'] = $html;
	return $return_array;
}

//-------------------------------------------------------------------------------
// Get the amount due for the My Booking view
// Returns an array of payment due information, including ['status'] as follows:
//         0 if no payments are due
//         1 if one or more payments are overdue
//         2 if a payment is due in the future
//         3 if there is a pending payment outstanding
//
function calculateAmountsDue($booking_data, $payment_list)
{
	$payment_due_info = array();
	$payment_due_info['status'] = 0;
	$payment_due_info['expected_payment_amount'] = 0;
	$payment_due_info['next_due_date'] = '';

// are there any pending payments?

	foreach ($payment_list as $payment)
		if ($payment->pg_status_code == 2)
			{
			$payment_due_info['expected_payment_amount'] = $payment->gross_amount;
			$payment_due_info['status'] = 3;
			return $payment_due_info;
			}

// are any payments overdue or due today?

	$total = 0;
	if ( ($booking_data->payment1_due <= date('Y-m-d')) && (!$booking_data->payment1_paid) )
		$total += $booking_data->payment1_amount;
	if ( ($booking_data->payment2_due <= date('Y-m-d')) && (!$booking_data->payment2_paid) )
		$total += $booking_data->payment2_amount;
	if ( ($booking_data->payment3_due <= date('Y-m-d')) && (!$booking_data->payment3_paid) )
		$total += $booking_data->payment3_amount;
	if ( ($booking_data->payment4_due <= date('Y-m-d')) && (!$booking_data->payment4_paid) )
		$total += $booking_data->payment4_amount;
		
// if we found any, that is the amount that can be paid online now

	if ($total != 0)
		{
		$payment_due_info['expected_payment_amount'] = $total;
		$payment_due_info['status'] = 1;			// it's overdue
		return $payment_due_info;
		}

// there are no overdue payments or payments due today
// are there any due in the future?

	$index = 0;
	if (($booking_data->payment4_amount > 0) && (!$booking_data->payment4_paid))
		$index = 4;
	if (($booking_data->payment3_amount > 0) && (!$booking_data->payment3_paid))
		$index = 3;
	if (($booking_data->payment2_amount > 0) && (!$booking_data->payment2_paid))
		$index = 2;
	if (($booking_data->payment1_amount > 0) && (!$booking_data->payment1_paid))
		$index = 1;
		
// if we found any, that is the amount that can be paid

	if ($index != 0)
		{
		$payment_amount_field = 'payment'.$index.'_amount';
		$payment_due_field = 'payment'.$index.'_due';
		$payment_due_info['expected_payment_amount'] = $booking_data->$payment_amount_field;
		$payment_due_info['next_due_date'] = $booking_data->$payment_due_field;
		$payment_due_info['status'] = 2;			// it's due in the future
		return $payment_due_info;
		}

// nothing is owed
		
	return $payment_due_info;		// status is zero
}

//-------------------------------------------------------------------------------
// generate a dynamic sync file
// the call is ...index.php?option=com_rentalotplus&syncid=$id
//
function sync_out()
{
	$id = $this->input->get('syncid', 0, 'int');
	if ($id == 0)
		return;
	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
	$sync_model = $this->getModel('sync');
	$booking_model = $this->getModel('booking');
	$log_model = $this->getModel('log');
	$sync_model->sync_out($id, $booking_model, $log_model);
}

//-------------------------------------------------------------------------------
// get the mime type for an extension
//
static function getMimeType($ext)
{
	switch ($ext)
		{
		case 'avi':   return 'video/x-msvideo';
		case 'doc':   return 'application/msword';
		case 'gif':   return 'image/gif';
		case 'htm':   return 'text/html;charset=UTF-8';
		case 'html':  return 'text/html;charset=UTF-8';
		case 'jpeg':  return 'image/jpeg';
		case 'jpg':   return 'image/jpeg';
		case 'mov':   return 'video/quicktime';
		case 'mp2':   return 'audio/mpeg';
		case 'mp3':   return 'audio/mpeg';
		case 'mpeg':  return 'video/mpeg';
		case 'mpg':   return 'video/mpeg';
		case 'pdf':   return 'application/pdf';
		case 'png':   return 'image/png';
		case 'ppt':   return 'application/vnd.ms-powerpoint';
		case 'qt':    return 'video/quicktime';
		case 'zip':   return 'application/zip';
		case 'txt':   return 'text/plain';
		default:      return 'application/octet-stream';
		}
}

//-------------------------------------------------------------------------------
// Get client's IP address
//
static function getIPaddress()
{
	$input = Factory::getApplication()->input;
	if (!empty($input->server->getString('REMOTE_ADDR','')))
		$ip = $input->server->getString('REMOTE_ADDR','');
	elseif (!empty($input->server->getString('HTTP_X_FORWARDED_FOR','')))
		$ip = $input->server->getString('HTTP_X_FORWARDED_FOR','');
	else $ip = $input->server->getString('HTTP_CLIENT_IP','');
	return filter_var($ip, FILTER_VALIDATE_IP);
} 

}