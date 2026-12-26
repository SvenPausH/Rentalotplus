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
use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\Session\Session;
use Joomla\Utilities\ArrayHelper;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/extra.php';

class RentalotplusModelEnquiry extends LARP_model
{
var $_data;
var $_pagination = null;
static $contact_fields = array('phone', 'address1', 'postcode', 'city', 'country');
	
// -------------------------------------------------------------------------------
// Get the post data from the front-end component, copy it to $this->_data, and return it
//
function getPostData($config_data, $extras_list = array())
{
	$this->_data = new stdClass();
	$jinput = Factory::getApplication()->input;
	$this->_data->id = $jinput->get('id', 0, 'int');
	$this->_data->actioned = $jinput->get('actioned', 0, 'int');
	$this->_data->salutation = $jinput->get('salutation', '', 'STRING');
	$this->_data->forenames = $jinput->get('forenames', '', 'STRING');
	$this->_data->surname = $jinput->get('surname', '', 'STRING');
	$this->_data->email = $jinput->get('email', '', 'STRING');
	$this->_data->leadsource_id = $jinput->get('leadsource_id', 0, 'int');
	$this->_data->_copyMe = $jinput->get('copyMe', 0, 'int');				// _ = not stored in database
	$this->_data->_check_terms = $jinput->get('check_terms', 0, 'int');		// _ = not stored in database
	$this->_data->comments = $jinput->get('comments', '', 'STRING');
	$this->_data->_secure_captcha_code = $jinput->get('secure_captcha_code', '', 'STRING');
	$this->_data->udf1 = $jinput->get('udf1', '', 'STRING');
	$this->_data->udf2 = $jinput->get('udf2', '', 'STRING');
	$this->_data->udf3 = $jinput->get('udf3', '', 'STRING');
	$this->_data->udf4 = $jinput->get('udf4', '', 'STRING');
	$this->_data->udf5 = $jinput->get('udf5', '', 'STRING');
$this->_data->udl1 = $jinput->get('udl1', 0, 'int');

// contact details, people and extras are only accepted if the form asks for them

	foreach (self::$contact_fields as $field)
		{
		$this->_data->$field = '';
		if (!empty($config_data->{'enq_'.$field.'_opt'}))
			$this->_data->$field = $jinput->get($field, '', 'STRING');
		}
	if ($this->_data->country === '0')						// "please select" in the list of countries
		$this->_data->country = '';
	$enq_people = $config_data->enq_people ?? 0;
	$this->_data->num_adults = ($enq_people >= 1) ? $jinput->get('num_adults', 1, 'int') : 0;		// 0 = not asked
	$this->_data->num_reduced = (($enq_people >= 1) && LARP_Util::ask_reduced($config_data)) ? $jinput->get('num_reduced', 0, 'int') : 0;
	$this->_data->num_children = ($enq_people >= 2) ? $jinput->get('num_children', 0, 'int') : 0;
	$this->_data->num_babies = ($enq_people >= 3) ? $jinput->get('num_babies', 0, 'int') : 0;
	$this->_data->_extra_qty = array();
	if (!empty($config_data->enq_select_extras))
		{
		$posted_qty = $jinput->get('extra_qty', array(), 'ARRAY');
		foreach ($extras_list as $id => $extra)
			$this->_data->_extra_qty[$id] = $posted_qty[$id] ?? $extra['default_num'];
		}

	LARP_Util::clean_contact_fields($this->_data);			// invisible characters, odd blanks, blanks at the ends

	$list_list = str_replace(array("\r","\n"),'',$config_data->udf_list_list);
	$list_array = explode(",",$list_list);
	if (isset($list_array[$this->_data->udl1]))
		$this->_data->udl1_value = $list_array[$this->_data->udl1];
	else
		$this->_data->udl1_value = '';

	return $this->_data;
}

//---------------------------------------------------------------
// Validate front end enquiry form data
// Returns TRUE on success or FALSE if there is an error
//
// Simple protection against automatic submissions (works in addition to a captcha, needs no database change):
// 1. honeypot: a field that is hidden from people; bots fill it in
// 2. time trap: the form carries a signed time stamp; a form that is sent back within 3 seconds was not filled in by a person
// 3. flood limits: at most 3 enquiries per e-mail address and hour, and at most 30 enquiries in 10 minutes for the whole site
// Call after check_data(). Returns false and sets $errorMessages['top'] if the enquiry looks automatic.
//
function check_spam(&$errorMessages)
{
	$app = Factory::getApplication();
	$post = $app->input;			// not input->post: the form can be sent with GET or POST
	$blocked = LARP_Util::text('COM_RENTALOTPLUS_ENQUIRY_BLOCKED', 'The enquiry could not be sent. Please reload the page and try again.');

	if ($post->get('rp_hp_website', '', 'string') !== '')
		{
		LARP_trace::trace("Enquiry rejected: honeypot field was filled in");
		$errorMessages['top'] = $blocked;
		return false;
		}

	$parts = explode('.', $post->get('rp_enq_t', '', 'string'));
	$secret = (string) $app->get('secret');
	$valid = (count($parts) == 2) && ctype_digit($parts[0]) && hash_equals(hash_hmac('sha256', 'rp_enq|'.$parts[0], $secret), $parts[1]);
	if (!$valid || ((time() - (int) $parts[0]) < 3))
		{
		LARP_trace::trace("Enquiry rejected: time trap (missing or invalid time stamp, or sent within 3 seconds)");
		$errorMessages['top'] = $blocked;
		return false;
		}

	$too_many = LARP_Util::text('COM_RENTALOTPLUS_ENQUIRY_TOO_MANY', 'Too many enquiries. Please try again later.');
	$limits = array(array('email', 3, 3600), array('', 30, 600));
	foreach ($limits as $limit)
		{
		$query = "SELECT COUNT(*) FROM `#__rentalot_plus_enquiries` WHERE `date_enquired` >= ".$this->_db->Quote(date('Y-m-d H:i:s', time() - $limit[2]));
		if ($limit[0] == 'email')
			$query .= " AND `email` = ".$this->_db->Quote($this->_data->email);
		if ($this->ladb_loadResult($query) >= $limit[1])
			{
			LARP_trace::trace("Enquiry rejected: flood limit ".($limit[0] == 'email' ? 'per e-mail address' : 'for the site'));
			$errorMessages['top'] = $too_many;
			return false;
			}
		}
	return true;
}

//-------------------------------------------------------------------------------
function check_data(&$errorMessages, $leadsource_list, $config_data, $unit_data, $extras_list = array())
{
// we can't use Session::checkToken() because the view uses POST and the plugin uses GET
// Session::checkToken() gets from POST by default, or Session::checkToken('get') gets from GET

    $token = Session::getFormToken();				    // get token from session
	$jinput = Factory::getApplication()->input;
    if (!$jinput->get($token, '', 'string'))			// get token from form
		{
		$errorMessages['top'] = Text::_('JINVALID_TOKEN');
		return false;
		}
    $errorMessages = array();
	$context = LARP_Util::get_context();
    
// check the name

	if (empty($this->_data->salutation))
		{
		if ($config_data->enq_salutation_opt == LARP_FIELD_ENQ_MANDATORY)
			$errorMessages['salutation'] = Text::_('COM_RENTALOTPLUS_REQUIRED');
		}
	else
		{
		if (!preg_match(LARP_NAME_REGEX, $this->_data->salutation))           // \pL is the Unicode character class
			$errorMessages['salutation'] = Text::_('COM_RENTALOTPLUS_INVALID');
		if (strlen($this->_data->salutation) > LARP_MAX_NAME_LENGTH)
			$errorMessages['salutation'] = Text::sprintf('COM_RENTALOTPLUS_MAX_LENGTH', LARP_MAX_NAME_LENGTH);
		}

	if (!preg_match(LARP_NAME_REGEX, $this->_data->forenames))
  		$errorMessages['forenames'] = Text::_('COM_RENTALOTPLUS_INVALID');
	if (strlen($this->_data->forenames) > LARP_MAX_NAME_LENGTH)
  		$errorMessages['forenames'] = Text::sprintf('COM_RENTALOTPLUS_MAX_LENGTH', LARP_MAX_NAME_LENGTH);
	if (empty($this->_data->forenames))
		$errorMessages['forenames'] = Text::_('COM_RENTALOTPLUS_REQUIRED');

	if (!preg_match(LARP_NAME_REGEX, $this->_data->surname))
  		$errorMessages['surname'] = Text::_('COM_RENTALOTPLUS_INVALID');
	if (strlen($this->_data->surname) > LARP_MAX_NAME_LENGTH)
  		$errorMessages['surname'] = Text::sprintf('COM_RENTALOTPLUS_MAX_LENGTH', LARP_MAX_NAME_LENGTH);
	if (empty($this->_data->surname))
		$errorMessages['surname'] = Text::_('COM_RENTALOTPLUS_REQUIRED');
                
// check the email address

	if (!LARP_Util::is_email($this->_data->email, false))
		$errorMessages['email'] = Text::_('COM_RENTALOTPLUS_INVALID_EMAIL_ADDRESS');

// check the contact details: the address with the same rules as the booking form

	if (!empty($config_data->enq_phone_opt))
		{
		if (!LARP_Util::check_phone_field($this->_data->phone))		// cleans the number and converts it to +49...
			$errorMessages['phone'] = Text::_('COM_RENTALOTPLUS_PHONE_INVALID');
		if (($this->_data->phone == '') && ($config_data->enq_phone_opt == LARP_FIELD_ENQ_MANDATORY))
			$errorMessages['phone'] = Text::_('COM_RENTALOTPLUS_REQUIRED');
		}

	$address_options = new stdClass();
	$address_data = new stdClass();
	foreach (array('address1','address2','city','county','postcode','country') as $field)
		{
		$option = $config_data->{'enq_'.$field.'_opt'} ?? LARP_FIELD_DISABLED;
		$address_options->{'sb_'.$field.'_opt'} = ($option == LARP_FIELD_ENQ_MANDATORY) ? LARP_FIELD_BOOK_MANDATORY : LARP_FIELD_BOOK_OPTIONAL;
		$address_data->$field = $this->_data->$field ?? '';
		}
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/address_helper.php';
	foreach (LARP_address::check_address($address_data, $address_options) as $error)
		$errorMessages[$error['field']] = $error['error'];

// check the number of people

	$enq_people = $config_data->enq_people ?? 0;
	if ($enq_people > 0)
		{
		if (!LARP_Util::is_posint($this->_data->num_adults, false, 1, 999))
			$errorMessages['num_adults'] = Text::_('COM_RENTALOTPLUS_INVALID');
		if (!LARP_Util::is_posint($this->_data->num_reduced, true, 0, 999))
			$errorMessages['num_reduced'] = Text::_('COM_RENTALOTPLUS_INVALID');
		elseif ((int) $this->_data->num_reduced > (int) $this->_data->num_adults)
			$errorMessages['num_reduced'] = LARP_Util::text_or_english('COM_RENTALOTPLUS_REDUCED_TOO_MANY');
		if (!LARP_Util::is_posint($this->_data->num_children, true, 0, 999))
			$errorMessages['num_children'] = Text::_('COM_RENTALOTPLUS_INVALID');
		if (!LARP_Util::is_posint($this->_data->num_babies, true, 0, 999))
			$errorMessages['num_babies'] = Text::_('COM_RENTALOTPLUS_INVALID');
		$total_people = $this->_data->num_adults + $this->_data->num_children;
		if (!empty($config_data->sb_inc_babies))
			$total_people += $this->_data->num_babies;
		if (!empty($unit_data->max_people) && ($total_people > $unit_data->max_people))
			$errorMessages['num_adults'] = Text::_('COM_RENTALOTPLUS_MAX_PEOPLE').': '.$unit_data->max_people;
		}

// check the extras, and store the quantities as JSON

	if (!empty($config_data->enq_select_extras))
		{
		RentalotplusModelExtra::checkQuantities($this->_data->_extra_qty, $extras_list, ($enq_people >= 3) ? $this->_data->num_babies : null, $errorMessages);
		$this->_data->extras = json_encode(array_map('intval', $this->_data->_extra_qty), JSON_FORCE_OBJECT);
		}

// check the dates

	$dates_valid = true;
	$response_message = LARP_Util::validate_dates($context);
if (!empty($response_message))
		{
		$errorMessages['top'] = $response_message;
		$dates_valid = false;
		}

// the unit must exist and be published, the dates must be plausible and must not overlap an existing booking
// (the date pickers do not offer such dates, but the posted data cannot be trusted)

	if ($dates_valid)
		{
		$date_info = LARP_Util::get_date_info();
		if (empty($unit_data) || empty($unit_data->published))
			$errorMessages['top'] = Text::_('COM_RENTALOTPLUS_INVALID');
		elseif ($context['datefrom_yyyy_mm_dd'] > date('Y-m-d', strtotime('+5 years')))
			$errorMessages['top'] = Text::sprintf('COM_RENTALOTPLUS_INVALID_X', Text::_($date_info['datefrom_date']));
		elseif (LARP_Util::number_of_nights($context['datefrom_yyyy_mm_dd'], $context['dateto_yyyy_mm_dd']) > 365)
			$errorMessages['top'] = Text::sprintf('COM_RENTALOTPLUS_MAX_DAYS_INVALID', 365);
		elseif (LARP_Util::is_period_booked($context['unit_id'], $context['datefrom_yyyy_mm_dd'], $context['dateto_yyyy_mm_dd']))
			$errorMessages['top'] = LARP_Util::text('COM_RENTALOTPLUS_DATES_BOOKED', 'The selected dates are not available. Please choose other dates.');
		if (!empty($errorMessages['top']))
			$dates_valid = false;
		}

// check minimum days

$effective_unit_data = !empty($unit_data) ? LARP_Util::get_effective_unit_data($unit_data, $context['datefrom_yyyy_mm_dd'], $context['dateto_yyyy_mm_dd'])
			: array('min_nights' => 0, 'max_nights' => 0);
	$effective_min_nights = $effective_unit_data['min_nights'];
	$effective_max_nights = $effective_unit_data['max_nights'];
	$number_of_days = LARP_Util::number_of_nights($context['datefrom_yyyy_mm_dd'], $context['dateto_yyyy_mm_dd']);
	if ($dates_valid && ($effective_min_nights > 0) && ($number_of_days < $effective_min_nights) )
        {
        $dates_valid = false;
        $errorMessages['top'] = Text::sprintf('COM_RENTALOTPLUS_MIN_DATES_INVALID', $effective_min_nights);
        }

// check maximum days

	if ($dates_valid && ($effective_max_nights > 0) && ($number_of_days > $effective_max_nights) )
        {
        $dates_valid = false;
        $errorMessages['top'] = Text::sprintf('COM_RENTALOTPLUS_MAX_DAYS_INVALID', $effective_max_nights);
        }

// check the leadsource, if any

	if ($config_data->enq_leadsource == LARP_FIELD_ENQ_MANDATORY)
		{
		$num_leadsources = count($leadsource_list);
		if ($num_leadsources == 2)					// there is exactly one leadsource, so we don't show the list on the form
			{
			end($leadsource_list);
			$this->_data->leadsource_id = key($leadsource_list);
			}
		if (($num_leadsources > 2) && (empty($this->_data->leadsource_id)))
			$errorMessages['leadsource'] = Text::_('COM_RENTALOTPLUS_REQUIRED');
		}
	if (!empty($this->_data->leadsource_id) && !isset($leadsource_list[$this->_data->leadsource_id]))
		$errorMessages['leadsource'] = Text::_('COM_RENTALOTPLUS_INVALID');

// check the list selection
// If the list is mandatory but there is not more than 1 item, we can't enforce mandatory because it could never be valid

	$list_list = str_replace(array("\r","\n"),'',$config_data->udf_list_list);	// remove any CR's and LF's
	$list_array = explode(",",$list_list);					        // make it an array
	if (in_array($config_data->udf_list_opt, array(LARP_FIELD_ENQ_MANDATORY, LARP_FIELD_BOTH_MANDATORY))
    && (count($list_array) > 1)
    && ($config_data->udf_list_prompt != '')
    && (empty($this->_data->udl1)) )
   		$errorMessages['udl1'] = Text::_('COM_RENTALOTPLUS_REQUIRED');

// user defined fields 1 - 5

	for ($i = 1; $i <= 5; $i++)
		{
		$config_opt = 'udf_opt'.$i;
		$config_prompt = 'udf_prompt'.$i;
		$field_name = 'udf'.$i;
        if (in_array($config_data->$config_opt, array(LARP_FIELD_ENQ_MANDATORY, LARP_FIELD_BOTH_MANDATORY))
		&& ($config_data->$config_prompt != '') 			// 8.01
		&& ($this->_data->$field_name == '') )
			$errorMessages[$field_name] = Text::_('COM_RENTALOTPLUS_REQUIRED');
		if (strlen($this->_data->$field_name) > LARP_MAX_UDF_LENGTH)
			$errorMessages[$field_name] = Text::sprintf('COM_RENTALOTPLUS_MAX_LENGTH', LARP_MAX_UDF_LENGTH);
		}

// check the message

	if (($config_data->enq_msg_opt == LARP_FIELD_ENQ_MANDATORY) && empty($this->_data->comments))
		$errorMessages['comments'] = Text::_('COM_RENTALOTPLUS_REQUIRED');

	if (!LARP_Util::is_string($this->_data->comments))
		$errorMessages['comments'] = Text::_('COM_RENTALOTPLUS_INVALID');

	if (strlen($this->_data->comments) > LARP_MAX_COMMENTS_LENGTH)
  		$errorMessages['comments'] = Text::sprintf('COM_RENTALOTPLUS_MAX_LENGTH', LARP_MAX_COMMENTS_LENGTH);

// check traditional captcha

	if (!empty($config_data->enq_captcha))		// the same condition as in the view: '' != 0 is true in PHP 8
		{
		require_once(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/secure_captcha.php');
		if (!Secure_captcha::check($this->_data->_secure_captcha_code))
			$errorMessages['secure_captcha_code'] = Text::_('COM_RENTALOTPLUS_INVALID_CAPTCHA_CODE');
		}

// if using ReCaptcha, check it
// if it passes, we will not re-validate in this session

	if ($config_data->enq_recaptcha_theme > 0)
		{
		$recaptcha_passed = $this->app->getUserState(LARP_COMPONENT."_recaptcha_passed",'N');
        LARP_trace::trace("Checking reCapture [$recaptcha_passed]");
		if ($recaptcha_passed == 'N')
			{
			$recaptcha_response_field = $jinput->get('g-recaptcha-response','', 'string');
			$ret = self::verify_captcha('https://www.google.com/recaptcha/api/siteverify', $config_data->enq_recaptcha_secret_key, $recaptcha_response_field);
			if ($ret === true)
				{
				LARP_trace::trace("Validate ReCaptcha: PASS");
				$this->app->setUserState(LARP_COMPONENT."_recaptcha_passed", "Y");
				}
			else
				{
				LARP_trace::trace("Validate ReCaptcha: FAIL ($ret)");
				$errorMessages['recaptcha'] = Text::_('COM_RENTALOTPLUS_CAPTCHA_ERROR');
				}
			}
		}

// if using hCaptcha, check it
// if it passes, we will not re-validate in this session

	if ($config_data->enq_hcaptcha_theme > 0)
		{
		$hcaptcha_passed = $this->app->getUserState(LARP_COMPONENT."_hcaptcha_passed",'N');
        LARP_trace::trace("Checking hCapture [$hcaptcha_passed]");
		if ($hcaptcha_passed == 'N')
			{
			$hcaptcha_response_field = $jinput->get('h-captcha-response','', 'string');
			$ret = self::verify_captcha('https://hcaptcha.com/siteverify', $config_data->enq_hcaptcha_secret_key, $hcaptcha_response_field);
			if ($ret === true)
				{
				LARP_trace::trace("Validate hCaptcha: PASS");
				$this->app->setUserState(LARP_COMPONENT."_hcaptcha_passed", "Y");
				}
			else
				{
				LARP_trace::trace("Validate hCaptcha: FAIL ($ret)");
				$errorMessages['hcaptcha'] = Text::_('COM_RENTALOTPLUS_CAPTCHA_ERROR');
				}
			}
		}

// check the agreement was ticked, if configured	

	if (!empty($config_data->enq_privacy_link) && !$this->_data->_check_terms)
		$errorMessages['top'] = str_replace(array('<','>'), '', Text::_('COM_RENTALOTPLUS_PLEASE_CONFIRM_PRIVACY'));
        
    if (empty($errorMessages))
        return true;

	if (empty($errorMessages['top']))  		// date errors use top
		$errorMessages['top'] = Text::_('COM_RENTALOTPLUS_ERRORS_BELOW');

    return false;
}

//-------------------------------------------------------------------------------
// Token verification for Recaptcha and hCaptcha
//
static function verify_captcha($url, $key, $response)
{
    if (empty($response))
        return 'Empty';
    $data = array('secret' => $key, 'remoteip' => $_SERVER["REMOTE_ADDR"], 'response' => $response);
    try
        {
        $http = HttpFactory::getHttp();
        $http_response = $http->post($url, $data, array(), 20);
        }
    catch (RuntimeException $e)
        {
        return 'Exception: '.$e->getMessage();
        }
    if ($http_response->code != 200)
        return 'Http: '.$http_response->code;
    $response_array = json_decode($http_response->body, true);
    if (trim($response_array['success']) != true)
        return 'Failed: '.$http_response->body;
    return true;
}

// -------------------------------------------------------------------------------
// Update the Enquiry table
// 	- only called from the front end, therefore can only be an insert
// Returns TRUE on success, FALSE on failure
//
// Returns TRUE on success, FALSE on failure
//
function store()
{
	$context = LARP_Util::get_context();
	$this->_data->date_enquired = date('Y-m-d G:i');
	$this->_data->datefrom = $context['datefrom_yyyy_mm_dd'];
	$this->_data->dateto = $context['dateto_yyyy_mm_dd'];
	$this->_data->unit_id = $context['unit_id'];
	$query = $this->ladb_makeQuery($this->_data, '#__rentalot_plus_enquiries');
	$result = $this->ladb_execute($query);	
	if ($result === false)
		{
        LARP_trace::trace("Failed to store enquiry: ".$this->ladb_error_text);
		return false;
		}
	return true;
}

// -------------------------------------------------------------------------------
// Update the comments on the Enquiry table
//	- only called from the back end
// Returns TRUE on success, FALSE on failure
//
function update($id, $comments)
{
	$query = "UPDATE `#__rentalot_plus_enquiries` SET `comments` = ".$this->_db->Quote($comments)." WHERE `id` = $id";
	$result = $this->ladb_execute($query);
	if ($result === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}
	return true;
}

// -------------------------------------------------------------------------------
// Update the Enquiry table with a Booking Reference
//
function updEnqFromBooking($enq_id, $booking_id)
{
	if (($enq_id == 0) || ($booking_id == 0))
		return;
	if ($this->getOne($enq_id) == false)
		return;
	$query = "UPDATE `#__rentalot_plus_enquiries` SET `booking_id` = ".((int) $booking_id)." WHERE `id` = ".((int) $enq_id);
	$result = $this->ladb_execute($query);	
	if ($result === false)
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
}

//-------------------------------------------------------------------------------
// Get the paginated list of all enquiries
//
function getList()
{
// get the filter states and the pagination variables

  	$limit = $this->app->get('list_limit');
	$limitstart = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.enquiry', 'limitstart', 0, 'int');
	$limitstart = ($limit != 0 ? (floor($limitstart / $limit) * $limit) : 0); // In case limit has been changed
	$filter_e_state = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_e_state','filter_e_state',-1,'int');
	$filter_leadsource = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_leadsource','filter_leadsource',0,'int');
	$filter_unit = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_unit','filter_unit',0,'int');
	$filter_enq_year = LARP_admin::getPersistentFilterState('filter_enq_year',0,'int');
	$search = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.search','search','','string');
	$search	 = mb_strtolower($search);
	$filter_order = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.efilter_order', 'filter_order', 'DATE_ENQUIRED');
	$filter_order_Dir = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.efilter_order_Dir', 'filter_order_Dir', 'DESC');

	$query_count = "SELECT count(*) ";
	$query_cols = "SELECT E.id, E.actioned,	date_format(E.datefrom,'%a %d %M %Y') as datefrom,
		date_format(E.dateto,'%a %d %M %Y') as dateto, date_format(E.date_enquired,'%a %d %M %Y %H:%i') as date_enquired, 
		date_format(E.date_enquired, '%a %d %M %Y') as format_date_enquired,
		E.salutation, E.forenames, E.surname, E.email, E.booking_id, E.comments, E.unit_id, E.leadsource_id,
		L.leadsource_name, U.unit_name";
	$query_from = " FROM `#__rentalot_plus_enquiries` AS E";
	$query_join = " LEFT OUTER JOIN `#__rentalot_plus_units` as U ON E.unit_id = U.id
                    LEFT OUTER JOIN `#__rentalot_plus_leadsources` as L ON E.leadsource_id = L.id";

	$query_where = " WHERE 1 ";
	if ($search != '')
		$query_where .= " And lower(CONCAT(E.salutation, ' ', E.forenames, ' ', E.surname)) Like ".$this->_db->Quote('%'.$search.'%');
	if ($filter_leadsource > 0) 
		$query_where .= " And E.leadsource_id = ".$this->_db->Quote($filter_leadsource);
	if ($filter_unit > 0)
		$query_where .= " And U.id = ".$this->_db->Quote($filter_unit);
	if ($filter_enq_year > 0)
		$query_where .= " And year(E.date_enquired) = ".$this->_db->Quote($filter_enq_year);		
	if ($filter_e_state != -1)
		$query_where .= " And E.actioned = ".$this->_db->Quote($filter_e_state);

	if (!(strcasecmp($filter_order_Dir,'ASC') === 0))	// check 'asc' or 'desc'
		$filter_order_Dir = 'DESC';
	switch ($filter_order)
		{
		case 'ACTIONED':
			$query_order = ' Order by E.`actioned` '.$filter_order_Dir.', E.`date_enquired` ASC';
			break;
		case 'DATEFROM':
			$query_order = ' Order by E.`datefrom` '.$filter_order_Dir;
			break;
		case 'DATE_ENQUIRED':
			$query_order = ' Order by E.`date_enquired` '.$filter_order_Dir;
			break;
		case 'NAME':
			$query_order = ' Order by E.`surname` '.$filter_order_Dir.', E.`forenames` ASC';
			break;
		default:
			$query_order = ' Order by E.`date_enquired` DESC';
		}

// get the total row count

	$count_query = $query_count.$query_from.$query_join.$query_where;
	$total = $this->ladb_loadResult($count_query);
	if ($total === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}
	if ($limitstart > $total)
		$limitstart = 0;

	$this->_pagination = new Pagination($total, $limitstart, $limit);
	$this->setDbLanguage();
	$main_query = $query_cols.$query_from.$query_join.$query_where.$query_order;
	$this->_data = $this->ladb_loadObjectList($main_query, $limitstart, $limit);
	if ($this->_data === false)
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Return a pointer to our pagination object
// This should normally be called after getList()
//
function getPagination()
{
	if ($this->_pagination == Null)
		$this->_pagination = new Pagination(0,0,0);
	return $this->_pagination;
}

//-------------------------------------------------------------------------------
// Get an array of all years with enquiries for the year filter
// If $extra is non-blank, it is added as an extra item in the array
//
function getYearArray($extra='')
{
    $years = array();
	$query = 'SELECT DISTINCT(YEAR(`date_enquired`)) AS `year` FROM `#__rentalot_plus_enquiries` ORDER BY `year` DESC';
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

//-------------------------------------------------------------------------------
// get an existing row
// return false with an error if we couldn't find it
//
function getOne($id)
{
	$query = "Select *,	date_format(datefrom, '%a %d %M %Y') as format_datefrom, date_format(dateto, '%a %d %M %Y') as format_dateto,
					date_format(date_enquired, '%a %d %M %Y %H:%i') as format_date_enquired
				FROM `#__rentalot_plus_enquiries` WHERE id = ".$this->_db->Quote($id);
	$this->setDbLanguage();
	$this->_data = $this->ladb_loadObject($query);
	if ($this->_data == false)
		{
		$this->app->enqueueMessage("$query -> ".$this->ladb_error_text, 'error');
		return false;
		}
	return $this->_data;
}
	
//-------------------------------------------------------------------------------
// Delete rows
// return false with an error if we couldn't do it
//
function delete()
{
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get( 'cid', array(), 'ARRAY' );
	$cids = ArrayHelper::toInteger($cids);
	foreach ($cids as $cid)
		{
		$query = "Delete from `#__rentalot_plus_enquiries` Where `id` = $cid";
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
	return true;
}
//-------------------------------------------------------------------------------
// $p is 0 if unactioning, 1 if actioning
//
function action($p)
{
	if (($p != 0) && ($p != 1))
		return;
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get( 'cid', array(), 'ARRAY' );
	$cids = ArrayHelper::toInteger($cids);
	foreach ($cids as $cid)
		{
		$result = $this->ladb_execute("Update `#__rentalot_plus_enquiries` Set `actioned` = $p Where `id` = ".$cid);
		if ($result === false)
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
		}
}

}