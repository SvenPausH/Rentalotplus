<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/email_helper.php';

class RentalotplusControllerEnquiry extends BaseController
{

// -------------------------------------------------------------------------------
// Show the Enquiry View
//
function display($cachable = false, $urlparams = false)
{
	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
	$attribute_model = $this->getModel('attribute');
	$enq_model = $this->getModel('enquiry');
	$currency_model = $this->getModel('currency');
	$leadsource_model = $this->getModel('leadsource');
	$config_model = $this->getModel('config_base');
	$unit_model = $this->getModel('unit');
	$extra_model = $this->getModel('extra');
	$config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_ENQUIRY.','.CONFIG_CATEGORY_CLASSIC.','.CONFIG_CATEGORY_SELFBOOK);		
	$leadsource_list = $leadsource_model->getLeadsourceArray('', Text::_('COM_RENTALOTPLUS_SELECT'));

	if (empty($config_data->email_to))
		{
		echo '<div class="rp_page">'.Text::_('COM_RENTALOTPLUS_SET_ADMIN_EMAIL_ADDRESS').'</div>';
		return;
		}

// Get the context and the currency information

	$context = LARP_Util::get_context();
	$currency_list = $currency_model->getCurrencyArray(1);
	$current_currency_row = $currency_model->getCurrencyByCode($context['currency']);

// Initialise stuff

	$errorMessages = array();
	$extras_list = $extra_model->getOneBookingExtras(0, $current_currency_row->customer_rate, 1, $context['unit_id']);	// all extras repriced at the chosen currency rate
	$extras_list = self::extras_for_enquiry($extras_list, $selectable_extras);
	$country_codes = $this->getModel('country')->getCountryArray('1', Text::_('COM_RENTALOTPLUS_SELECT'));
	$post_data = $enq_model->getPostData($config_data, $selectable_extras);

// Initialise the name and email with the logged in User

	$user_info = LARP_Util::getUser();
	if (!$user_info->guest)
		{
		$post_data->name = $user_info->name;
		$post_data->email = $user_info->email;
		}
	
// Show the enquiry view

	$view = $this->getView('enquiry', 'html');
	$view->setModel($config_model);
	$view->setModel($unit_model);
	$view->setModel($extra_model);
	$view->setModel($attribute_model);
	$view->config_data = $config_data;
	$view->extras_list = $extras_list;
	$view->country_codes = $country_codes;
	$view->errormessages = $errorMessages;
	$view->post_data = $post_data;
	$view->leadsource_list = $leadsource_list;
	$view->unit_list = $unit_model->getUnitArray('', 1); // published units only
	$view->currency_list = $currency_list;
	$view->current_currency_row = $current_currency_row;
	$view->context = $context;
	$view->display();
}

// -------------------------------------------------------------------------------
// Receive input from the enquiry page
// Validate the input and either send the email or re-display the enquiry page
//
function ajax_submit()
{
	$task = $this->input->get('task', '', 'STRING');	// 'form_submit' or 'ajax_submit'
	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
	$attribute_model = $this->getModel('attribute');
	$enq_model = $this->getModel('enquiry');
	$currency_model = $this->getModel('currency');
	$unit_model = $this->getModel('unit');
	$leadsource_model = $this->getModel('leadsource');
	$config_model = $this->getmodel('config_base');
	$extra_model = $this->getModel('extra');
	$log_model = $this->getModel('log');
	$config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_ENQUIRY.','.CONFIG_CATEGORY_CLASSIC.','.CONFIG_CATEGORY_SELFBOOK);		
	$leadsource_list = $leadsource_model->getLeadsourceArray('', Text::_('COM_RENTALOTPLUS_SELECT'));
	$num_leadsource = count($leadsource_list);

// Get the context and the currency information

	$context = LARP_Util::get_context();
	$currency_list = $currency_model->getCurrencyArray(1);
	$current_currency_row = $currency_model->getCurrencyByCode($context['currency']);

// Validate the data
// If not valid, re-display with error messages

	$errorMessages = array();
	$extras_list = $extra_model->getOneBookingExtras(0, $current_currency_row->customer_rate, 1, $context['unit_id']);	// all extras repriced at the chosen currency rate
	$extras_list = self::extras_for_enquiry($extras_list, $selectable_extras);
	$country_codes = $this->getModel('country')->getCountryArray('1', Text::_('COM_RENTALOTPLUS_SELECT'));
	$post_data = $enq_model->getPostData($config_data, $selectable_extras);
	$unit_data = $unit_model->getOne($context['unit_id']);
$check = $enq_model->check_data($errorMessages, $leadsource_list, $config_data, $unit_data, $selectable_extras);
	if ($check)
		$check = $enq_model->check_spam($errorMessages);		// honeypot, time trap and flood limits

	if (!$check)
		{
		LARP_trace::trace("Enquiry check failed ".print_r($errorMessages,true));	
		$view = $this->getView('enquiry','html');	
		$view->setModel($config_model);
    	$view->setModel($attribute_model);
		$view->setModel($unit_model, true);
		$view->setModel($extra_model);
		$view->errormessages = $errorMessages;
		$view->leadsource_list = $leadsource_list;
		$view->config_data = $config_data;
		$view->extras_list = $extras_list;
		$view->country_codes = $country_codes;
		$view->post_data = $post_data;
		$view->unit_list = $unit_model->getUnitArray('', 1); // published units only
		$view->currency_list = $currency_list;
		$view->current_currency_row = $current_currency_row;
		$view->context = $context;
		echo $view->draw_form();			// only generate the form, not the whole page
		return;	
		}

// on multi-language sites, save the user's language in the enquiry record

    $languages = LARP_Util::get_site_languages();
    $num_languages = count($languages);
    if ($num_languages > 1)
		{
		$lang_obj = Factory::getLanguage();
		$language_code = $lang_obj->get('tag');
		$enq_model->_data->language = $language_code;	// save the user's language
		}

// store the enquiry in the enquiry table

	$enq_model->_data->id = 0;                  // create a new record
	$stored = $enq_model->store();
	
// build a dummy booking record for the email merge
// We need the unit name

	$booking_model = $this->getModel('booking');	// use the backend booking model
	$booking_model->initData();
	$booking_model->_data->date_from = $context['datefrom_yyyy_mm_dd'];
	$booking_model->_data->date_to = $context['dateto_yyyy_mm_dd'];
	$booking_model->_data->salutation = $post_data->salutation;
	$booking_model->_data->forenames = $post_data->forenames;
	$booking_model->_data->surname = $post_data->surname;
	$booking_model->_data->email = $post_data->email;
	$booking_model->_data->unit_name = $unit_data->unit_name;
	$booking_model->_data->leadsource_name = $leadsource_list[$post_data->leadsource_id];
	$booking_model->_data->comments = $post_data->comments;
    $booking_model->_data->udf1 = $post_data->udf1;
    $booking_model->_data->udf2 = $post_data->udf2;
    $booking_model->_data->udf3 = $post_data->udf3;
    $booking_model->_data->udf4 = $post_data->udf4;
    $booking_model->_data->udf5 = $post_data->udf5;
    $booking_model->_data->udl1 = $post_data->udl1;
    $booking_model->_data->udl1_value = $post_data->udl1_value;
	foreach (array('address1', 'postcode', 'city', 'country', 'num_adults', 'num_reduced', 'num_children', 'num_babies') as $field)
		$booking_model->_data->$field = $post_data->$field;
	LARP_Util::set_booking_phone($booking_model->_data, $post_data->phone);
	$extras_text = $extra_model->describeEnquiryQuantities($post_data->extras ?? '', Factory::getLanguage()->getTag());
	$booking_model->_data->_extras_details = $extras_text;
    $booking_model->_data->_combined_comments = self::make_combined_comments($post_data, $config_data, $extras_text);
	
// merge the admin enquiry email

	$template = $config_model->getOne('TEMPLATE_ENQUIRY_ADMIN', 'name');		// need the subject and the text
	$date_format = $config_model->getData('date_format_email');
	$email_subject = LARP_email::email_merge($booking_model->_data, $template->subject, $date_format);
	$email_body = LARP_email::email_merge($booking_model->_data, $template->value, $date_format);

// get the confirmation text for the guest. If the template is empty, use our standard text and tell the admin

	$confirm_template = $config_model->getData('TEMPLATE_ENQ_ACKNOWLEDGE_TEXT');
	if (self::is_empty_html($confirm_template))
		{
		$confirm_template = LARP_Util::text_or_english('COM_RENTALOTPLUS_ENQ_CONFIRM_DEFAULT');
		$warning = sprintf(LARP_Util::text_or_english('COM_RENTALOTPLUS_TEMPLATE_EMPTY'), Text::_('COM_RENTALOTPLUS_TEMPLATE_ENQ_ACKNOWLEDGE_TEXT'),
			Text::_('COM_RENTALOTPLUS_CONFIGURATION').' &gt; '.Text::_('COM_RENTALOTPLUS_CONFIG_TEMPLATE_NAME'));
		$email_body = '<p style="padding:10px; border:2px solid #c62828; color:#c62828"><strong>'.$warning.'</strong></p>'.$email_body;
		}

// setup the email to the admin user

	$email_info = array();
	$email_info['email_to'] = $config_model->getData('email_to');	// admin to
	$email_info['reply_to'] = $post_data->email;					// client
	$email_info['email_cc'] = $config_model->getData('email_cc');	// admin cc
	$email_info['subject'] = $email_subject;
	$email_info['body'] = $email_body;
    $log_title = $email_info['email_to'].' - '.$email_info['subject'];
	
// Send the email to the admin

	$message = '';
	if (LARP_email::sendEmail($email_info, $message))
        {
		$log_detail = $email_body.'<br>['.Text::_('COM_RENTALOTPLUS_EMAIL_ACCEPTED').']';
        $log_model->create_new(LARP_LOG_ADMIN_EMAIL_OK, $log_title, $log_detail);
        }
    else
		{
        LARP_trace::trace("Email sending failed: ".$message);
		$log_detail = '<h4 class="lad_error_msg">'.$message.'</h4>'.$email_body;
		$log_model->create_new(LARP_LOG_EMAIL_FAIL, $log_title, $log_detail);
		if (!$stored)							// the enquiry is lost, so the guest must know
			{
			echo '<div class="rp_page">'.$message.'</div>';
			return;
			}
		self::remember_failed_email($message);	// the enquiry is in the list on the back end: show a warning there
		}
		
// Send the email to the client, if required
// and call the onRentalotSubmitEnquiry event


	if ( ( ($config_data->enq_show_copy == LARP_COPYME_CHOOSE) && ($post_data->_copyMe == 1) )
	|| ($config_data->enq_show_copy == LARP_COPYME_ALWAYS) )
		{
		$template = $config_model->getOne('TEMPLATE_ENQUIRY_USER', 'name');		// need the subject and the text
		$email_subject = LARP_email::email_merge($booking_model->_data, $template->subject, $date_format);
		$email_body = LARP_email::email_merge($booking_model->_data, $template->value, $date_format);
		$email_info_client = array();
		$email_info_client['email_to'] = $post_data->email;						// Client
		$email_info_client['reply_to'] = $config_model->getData('email_to');	// Admin
		$email_info_client['subject'] = $email_subject;
		$email_info_client['body'] = $email_body;
        $log_title = $email_info_client['email_to'].' - '.$email_info_client['subject'];
        
		$message = '';
		$isSentOk = LARP_email::sendEmail($email_info_client, $message);
		if ($isSentOk)
            {
			$log_detail = $email_body.'<br>['.Text::_('COM_RENTALOTPLUS_EMAIL_ACCEPTED').']';
            $log_model->create_new(LARP_LOG_CLIENT_EMAIL_OK, $log_title, $log_detail);
            }
        else
			{
	        LARP_trace::trace("Email sending failed: ".$message);
			$log_detail = '<h4 class="lad_error_msg">'.$message.'</h4>'.$email_body;
            $log_model->create_new(LARP_LOG_EMAIL_FAIL, $log_title, $log_detail);
			}
		if ($isSentOk)
			{
			$args = array('com_rentalot.enquiry', $booking_model, $email_info_client, $isSentOk);
			Factory::getApplication()->triggerEvent('onRentalotSubmitEnquiry', $args);
			}
		}

// We have the enquiry, so show the confirmation view
	
	$message = LARP_email::email_merge($booking_model->_data, $confirm_template, $date_format);
	echo '<div class="rp_page">'.$message.'</div>';
}

//-------------------------------------------------------------------------------
// The extras that are shown on the enquiry page. $selectable returns those that the guest can select
//
static function extras_for_enquiry($extras_list, &$selectable)
{
	$shown = array();
	$selectable = array();
	foreach (($extras_list ?: array()) as $id => $extra)
		{
		if ($extra['show_in_enquiry'] == 0)
			continue;
		$extra['info_only'] = ($extra['show_in_enquiry'] == 2);
		$shown[$id] = $extra;
		if (!$extra['info_only'])
			$selectable[$id] = $extra;
		}
	return $shown;
}

//-------------------------------------------------------------------------------
// Is there anything to see in this html? An editor can leave things like <p>&nbsp;</p> in an empty text
//
static function is_empty_html($html)
{
	$text = html_entity_decode(strip_tags((string) $html, '<img>'), ENT_QUOTES, 'UTF-8');
	return trim(str_replace("\u{00A0}", ' ', $text)) === '';
}

//-------------------------------------------------------------------------------
// The admin did not get the email about an enquiry. Count it for the warning on the back end, see LARP_admin::addSubMenu()
//
static function remember_failed_email($reason)
{
	$failed = json_decode((string) LARP_Util::get_config_value('last_enq_email_fail'), true);
	$count = (int) ($failed['count'] ?? 0) + 1;
	LARP_Util::set_config_value('last_enq_email_fail', json_encode(array('count' => $count, 'time' => time(), 'reason' => strip_tags($reason))));
}

//-------------------------------------------------------------------------------
// Make the combined comments for the %T_B_DETAILS% variable,
// which for historical reasons is the original optional enquiry fields and the comments field
// 
static function make_combined_comments($data, $config_data, $extras_text = '')
{
	$text = '';
	$details = array();
	if ($data->phone != '')
		$details[] = LARP_Util::text_or_english('COM_RENTALOTPLUS_ENQ_PHONE').': '.LARP_Util::h($data->phone);
	if ($data->address1 != '')
		$details[] = LARP_Util::text_or_english('COM_RENTALOTPLUS_ENQ_STREET').': '.LARP_Util::h($data->address1);
	if ($data->postcode != '')
		$details[] = Text::_('COM_RENTALOTPLUS_POSTCODE').': '.LARP_Util::h($data->postcode);
	if ($data->city != '')
		$details[] = Text::_('COM_RENTALOTPLUS_CITY').': '.LARP_Util::h($data->city);
	if ($data->country != '')
		{
		require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/address_helper.php';
		$details[] = Text::_('COM_RENTALOTPLUS_COUNTRY').': '.LARP_Util::h((strlen($data->country) == 2) ? LARP_address::get_country_name($data->country) : $data->country);
		}
	$enq_people = $config_data->enq_people ?? 0;
	if ($enq_people > 0)
		$details[] = Text::_(($enq_people == 1) ? 'COM_RENTALOTPLUS_NUMBER_OF_PEOPLE' : 'COM_RENTALOTPLUS_NUMBER_OF_ADULTS').': '.$data->num_adults;
	if ($data->num_reduced > 0)
		$details[] = LARP_Util::text_or_english('COM_RENTALOTPLUS_NUMBER_REDUCED').': '.$data->num_reduced;
	if ($enq_people > 1)
		$details[] = Text::_('COM_RENTALOTPLUS_NUMBER_OF_CHILDREN').': '.$data->num_children;
	if ($enq_people > 2)
		$details[] = Text::_('COM_RENTALOTPLUS_NUMBER_OF_BABIES').': '.$data->num_babies;
	if ($extras_text != '')
		$details[] = ($config_data->front_extras_name ?: Text::_('COM_RENTALOTPLUS_EXTRAS')).': '.$extras_text;
	if (!empty($details))
		$text .= '<p>'.implode('<br>', $details).'</p>';
	if (!empty($data->udl1))
		$text .= '<p>'.$config_data->udf_list_prompt.": ".$data->udl1_value."</p>";
	if ($data->udf1 !='')
		$text .= '<p>'.$config_data->udf_prompt1.": ".$data->udf1."</p>";
	if ($data->udf2 !='')
		$text .= '<p>'.$config_data->udf_prompt2.": ".$data->udf2."</p>";
	if ($data->udf3 != '')
		$text .= '<p>'.$config_data->udf_prompt3.": ".$data->udf3."</p>";
	if ($data->udf4 !='')
		$text .= '<p>'.$config_data->udf_prompt4.": ".$data->udf4."</p>";
	if ($data->udf5 !='')
		$text .= '<p>'.$config_data->udf_prompt5.": ".$data->udf5."</p>";
	if ($data->comments != '')
		$text .= '<p>'.$config_data->enq_area_prompt.": ".$data->comments."</p>";
	return $text;
}

//-------------------------------------------------------------------------------
// Serve a captcha image
// The helper will retrieve the details from the session
//
function captcha_image()
{
	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
	$config_model = $this->getModel('config_base');
	$config_data = $config_model->getData(CONFIG_CATEGORY_ENQUIRY);		
	require_once(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/secure_captcha.php');
	Secure_captcha::show_image($config_data);
}

}