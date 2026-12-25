<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/date_pickers.php';

class RentalotplusViewEnquiry extends HtmlView
{
function display($tpl = null)
{
	$params = LARP_view::get_menu_params('enquiry');
	LARP_view::draw_view_top($params);
				
// Show the Unit Description above the form?

	if ($this->config_data->enq_show_description == 'a')
		echo $this->DrawUnitDescription();

// draw the form

	echo '<div id="rp_enquiry_form_div" class="rp_form_wrapper rp_enquiry_wrapper">';
	echo $this->draw_form();
	echo "\n</div>";		// class "rp_form_wrapper"

// Show the Unit Description below the form?

	if ($this->config_data->enq_show_description == 'b')
		echo $this->DrawUnitDescription();

// show extras, if required

	if ($this->config_data->enq_show_extras)
		{
		$extra_model = $this->getModel('extra');
		$extras_list = $extra_model->getOneBookingExtras(0, $this->current_currency_row->customer_rate, 1, $this->context['unit_id']);	// get all extras repriced at the chosen currency rate
		echo LARP_view::draw_extras($extras_list, $this->current_currency_row->currency_format, $this->current_currency_row->symbol, $this->config_data);
		}

// if using recaptcha, load the Javascript and reset the solved state in the session
// once the captcha is solved, the user does not need to solve it again on the same form

	if ($this->config_data->enq_recaptcha_theme > 0)
		{
		if ($this->config_data->enq_recaptcha_language == '')
			$language = '';
		else
			$language = '?hl='.$this->config_data->enq_recaptcha_language;
		$document = Factory::getDocument();
		$document->addScript('https://www.google.com/recaptcha/api.js'.$language, array(), array('async' => true, 'defer' => true));
		$app = Factory::getApplication();
		$app->setUserState(LARP_COMPONENT."_recaptcha_passed", "N");
		}
	
// if using hcaptcha, load the Javascript and reset the solved state in the session
// once the captcha is solved, the user does not need to solve it again on the same form

	if ($this->config_data->enq_hcaptcha_theme > 0)
		{
		if ($this->config_data->enq_hcaptcha_language == '')
			$language = '';
		else
			$language = '?hl='.$this->config_data->enq_hcaptcha_language;
		$document = Factory::getDocument();
		$document->addScript('https://js.hcaptcha.com/1/api.js?recaptchacompat=off'.$language, array(), array('async' => true, 'defer' => true));
		$app = Factory::getApplication();
		$app->setUserState(LARP_COMPONENT."_hcaptcha_passed", "N");
		}
	
	LARP_view::draw_view_bottom($params);
}

//----------------------------------------------------------------------
// draw the actual form
// the 'top' error message can be "Session expired" or "Please correct the errors below and try again"
// we draw the unit and currency selectors inside the form wrapper
//
function draw_form()
{
	$html = "\n".LARP_view::draw_selectors($this->unit_list, $this->currency_list, $this->config_data->front_unit_name);

	if ($this->config_data->enq_show_subtitle)
		{
		$subtitle = str_replace(' ','&nbsp;',Text::_('COM_RENTALOTPLUS_SUBTITLE_ENQUIRY'));  // no wrap
		$html .= '<h3>'.$subtitle.'</h3>';
		}

	if (!empty($this->errormessages['top']))
		$html .= '<div class="rp_error_top" role="alert"><div class="rp_error_large">'.$this->errormessages['top'].$this->draw_error_list().'</div></div>';

	$html .= '<div class="rp_after_selectors"></div>';
		
	$html .= '<form id="rp_enquiry_form" action="'.Uri::current().'" method="post" >';
	$html .= '<input type="hidden" name="option" value="'.LARP_COMPONENT.'">';
	$html .= '<input type="hidden" name="controller" value="enquiry">';
$html .= '<input type="hidden" name="task" id="task" value="ajax_submit">';
	$html .= HTMLHelper::_('form.token');

// protection against automatic submissions (see check_spam() in the enquiry model):
// a signed time stamp, and a honeypot field that is moved out of sight (not display:none, which bots look for)

// after an error the form keeps its time stamp, so that a guest can correct and send it again immediately

	$app = Factory::getApplication();
	$time_stamp = empty($this->errormessages) ? '' : $app->input->get('rp_enq_t', '', 'string');
	if (!preg_match('/^\d+\.[0-9a-f]{64}$/', $time_stamp))
		{
		$now = time();
		$time_stamp = $now.'.'.hash_hmac('sha256', 'rp_enq|'.$now, (string) $app->get('secret'));
		}
	$html .= '<input type="hidden" name="rp_enq_t" value="'.$time_stamp.'">';
	$html .= '<div style="position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden;" aria-hidden="true">';
	$html .= '<input type="text" name="rp_hp_website" value="" tabindex="-1" autocomplete="off">';
	$html .= '</div>';

// name fields

	if ($this->config_data->enq_salutation_opt != LARP_FIELD_DISABLED)
		{
		$class = LARP_Util::om_field_class($this->config_data->enq_salutation_opt);
		$html .= '<div class="rp_inline rp_field_small'.$class.'">';
		$html .= '<label for="salutation">'.Text::_('COM_RENTALOTPLUS_TITLE').'</label>';
		$html .= '<input type="text" name="salutation" id="salutation" value="'.$this->escape($this->post_data->salutation).'" autocomplete="honorific-prefix">';
		$html .= self::get_error('salutation');
		$html .= '</div>';
		}

	if ($this->config_data->enq_salutation_opt == LARP_FIELD_DISABLED)
		$name_field_size = 'rp_field_half';
	else
		$name_field_size = 'rp_field_medium';

	$html .= '<div class="rp_inline '.$name_field_size.' rp_req"><label for="forenames">'.Text::_('COM_RENTALOTPLUS_FORENAME').'</label>';
	$html .= '<input type="text" name="forenames" id="forenames" value="'.$this->escape($this->post_data->forenames).'" autocomplete="given-name">';
	$html .= self::get_error('forenames');
	$html .= '</div>';
    
	$html .= '<div class="rp_inline '.$name_field_size.' rp_req"><label for="surname">'.Text::_('COM_RENTALOTPLUS_SURNAME').'</label>';
	$html .= '<input type="text" name="surname" id="surname" value="'.$this->escape($this->post_data->surname).'" autocomplete="family-name">';
	$html .= self::get_error('surname');
	$html .= '</div>';

// dates

	$html .= LARP_view::draw_dates($this->config_data, $this->context, '', 'rp_inline rp_field_half rp_field_noerr rp_req');

// from email address

	$html .= '<div class="rp_inline rp_field_half rp_req"><label for="email">'.Text::_('JGLOBAL_EMAIL').'</label>';
	$html .= '<input type="email" name="email" id="email" value="'.$this->escape($this->post_data->email).'">';
	$html .= self::get_error('email');
	$html .= '</div>';

// Lead source		
// if we have more than 1 configured leadsource, display the leadsource list		
// if we only have one configured leadsource, don't show the list

	if ($this->config_data->enq_leadsource != LARP_FIELD_DISABLED)
		{
		$num_leadsources = count($this->leadsource_list);
		if ($num_leadsources > 2)
			{
			$class = LARP_Util::om_field_class($this->config_data->enq_leadsource);
			$html_list = LARP_view::make_list('leadsource_id', $this->post_data->leadsource_id, $this->leadsource_list);
			$html .= '<div class="rp_inline rp_field_half'.$class.'"><label for="leadsource_id">'.Text::_('COM_RENTALOTPLUS_LEADSOURCE_PROMPT').'</label>';
			$html .= $html_list.self::get_error('leadsource');
			$html .= '</div>';
			}
		}

// list

	if (in_array($this->config_data->udf_list_opt, array(LARP_FIELD_ENQ_OPTIONAL, LARP_FIELD_ENQ_MANDATORY, LARP_FIELD_BOTH_OPTIONAL, LARP_FIELD_BOTH_MANDATORY))
	&& ($this->config_data->udf_list_prompt != ''))
		{
		$class = LARP_Util::om_field_class($this->config_data->udf_list_opt);
    	$list_list = str_replace(array("\r","\n"),'',$this->config_data->udf_list_list);	// remove any CR's and LF's
        $list_array = explode(",",$list_list);					    // make it an array
        if (!empty($list_array))
            {
    		$html_list = LARP_view::make_list('udl1', $this->post_data->udl1, $list_array);
            $html .= '<div class="rp_inline rp_field_half'.$class.'"><label for="udl1">'.$this->config_data->udf_list_prompt.'</label>';
            $html .= $html_list.self::get_error('udl1');
            $html .= '</div>';
            }
		}

// fields 1 - 5

	for ($i = 1; $i <= 5; $i++)
		{
		$config_opt = 'udf_opt'.$i;
		$config_prompt = 'udf_prompt'.$i;
		$field_name = 'udf'.$i;
        if (in_array($this->config_data->$config_opt, array(LARP_FIELD_ENQ_OPTIONAL, LARP_FIELD_ENQ_MANDATORY, LARP_FIELD_BOTH_OPTIONAL, LARP_FIELD_BOTH_MANDATORY))
        && ($this->config_data->$config_prompt != ''))
            {
			$class = LARP_Util::om_field_class($this->config_data->$config_opt);
			$html .= '<div class="rp_inline rp_field_half'.$class.'"><label for="'.$field_name.'">'.$this->config_data->$config_prompt.'</label>';
			$html .= '<input type="text" name="'.$field_name.'" id="'.$field_name.'" value="'.$this->escape($this->post_data->$field_name).'" autocomplete="off">';
			$html .= self::get_error($field_name);
			$html .= '</div>';
			}
		}

// the message field

	if ($this->config_data->enq_msg_opt != LARP_FIELD_DISABLED)
		{
		$class = LARP_Util::om_field_class($this->config_data->enq_msg_opt);
		$html .= '<div class="rp_line rp_textarea'.$class.'"><label for="comments">'.$this->config_data->enq_area_prompt.'</label>';
		$html .= '<textarea name="comments" id="comments" rows="'.$this->config_data->enq_area_height.
					'" >'.$this->escape($this->post_data->comments).'</textarea>';
		$html .= self::get_error('comments');
		$html .= '</div>';
		}

// copy me

	if ($this->config_data->enq_show_copy == LARP_COPYME_CHOOSE)
		{
		$html_checkbox = LARP_view::make_checkbox('copyMe', $this->post_data->_copyMe, Text::_('COM_RENTALOTPLUS_COPY_ME'));
		$html .= '<div class="rp_line rp_check">';
		$html .= $html_checkbox;
		$html .= '</div>';
		}
		
// show the privacy checkbox and link

	$option = 0;
	$enq_privacy_template = $this->config_data->enq_privacy_template;
	if ($enq_privacy_template != 0)
		{
		$config_model = $this->getModel('config_base');
		$template = $config_model->getOne($enq_privacy_template);
		$terms = $template->value;
		$option = 1;
		}
	else
		$terms = $this->config_data->enq_privacy_link;

	$send_button_attribute = LARP_view::make_agreement_check($html, $option, Text::_('COM_RENTALOTPLUS_PLEASE_CONFIRM_PRIVACY'), $terms, $this->post_data->_check_terms);

// Traditional Captcha

	if (!empty($this->config_data->enq_captcha))
		{
		if (empty($this->errormessages['secure_captcha_code']))
			$error = '';
		else		
			$error = $this->errormessages['secure_captcha_code'];
		require_once(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/secure_captcha.php');
		$html .= '<div class="rp_line rp_captcha">';
		$html .= Secure_captcha::show_secure_captcha($this->config_data, $error);
		$html .= '</div>';
		}

// Google reCAPTCHA v2

	if ($this->config_data->enq_recaptcha_theme > 0)
		{
		switch ($this->config_data->enq_recaptcha_theme)
			{
			case LARP_RECAP_DARK: $theme_attributes = 'data-theme="dark"'; break;
			case LARP_RECAP_LIGHT: $theme_attributes = 'data-theme="light"'; break;
            case LARP_RECAP_DARK_COMPACT: $theme_attributes = 'data-theme="dark" data-size="compact"'; break;
            case LARP_RECAP_LIGHT_COMPACT: $theme_attributes = 'data-theme="light" data-size="compact"'; break;
			default: $theme_attributes = 'data-theme="light"';
			}
		$html .= '<div class="rp_line rp_captcha">';
		$html .= '<div id="g-recaptcha"  class="g-recaptcha" data-sitekey="'.$this->config_data->enq_recaptcha_site_key.'" '.$theme_attributes.'></div>';
		$html .= self::get_error('recaptcha');
		$html .= '</div>';
		}		

// hCapcha

	if ($this->config_data->enq_hcaptcha_theme > 0)
		{
		switch ($this->config_data->enq_hcaptcha_theme)
			{
			case LARP_RECAP_DARK: $theme_attributes = 'data-theme="dark"'; break;
			case LARP_RECAP_LIGHT: $theme_attributes = 'data-theme="light"'; break;
            case LARP_RECAP_DARK_COMPACT: $theme_attributes = 'data-theme="dark" data-size="compact"'; break;
            case LARP_RECAP_LIGHT_COMPACT: $theme_attributes = 'data-theme="light" data-size="compact"'; break;
			default: $theme_attributes = 'data-theme="light"';
			}
		$html .= '<div class="rp_line rp_captcha">';
		$html .= '<div id="h-captcha"  class="h-captcha" data-sitekey="'.$this->config_data->enq_hcaptcha_site_key.'" '.$theme_attributes.'></div>';
		$html .= self::get_error('hcaptcha');
		$html .= '</div>';
		}		

	$html .= '<div class="rp_buttons">';
	$html .= '<span id="enq_sending">'.Text::_('COM_RENTALOTPLUS_SENDING').'</span>';
	$html .= '<input type="submit" name="send_button" class="'.$this->config_data->button_class.' rpj_toggled_button rpj_btn_enquiry_send rp_enquiry"'.$send_button_attribute.' value="'.Text::_('COM_RENTALOTPLUS_SEND_BUTTON').'">';
	$html .= '</div></form>';
	return $html;
}

//----------------------------------------------------------------------
// Draws the Unit Description including the Attributes
//
function DrawUnitDescription()
{
	$unit_model = $this->getModel('unit');
	$unit_id = $this->context['unit_id'];
	$unit_data = $unit_model->getOne($unit_id);
	$attribute_model = $this->getModel('attribute');
	$attributes = $attribute_model->getOneUnitAttributes($unit_data->id);
	return LARP_view::draw_UnitDescription($unit_data, $attributes, $this->config_data);
}
	
//---------------------------------------------------------------------------------------------------------
// List all the field errors below the 'top' message, so that the guest always sees what is wrong,
// even if a message next to a field is off the screen or the field is not on the form
//
function draw_error_list()
{
	$labels = array(
		'salutation'          => Text::_('COM_RENTALOTPLUS_TITLE'),
		'forenames'           => Text::_('COM_RENTALOTPLUS_FORENAME'),
		'surname'             => Text::_('COM_RENTALOTPLUS_SURNAME'),
		'email'               => Text::_('JGLOBAL_EMAIL'),
		'leadsource'          => Text::_('COM_RENTALOTPLUS_LEADSOURCE_PROMPT'),
		'udl1'                => $this->config_data->udf_list_prompt,
		'comments'            => $this->config_data->enq_area_prompt,
		'secure_captcha_code' => 'Captcha',
		'recaptcha'           => 'Captcha',
		'hcaptcha'            => 'Captcha');
	for ($i = 1; $i <= 5; $i++)
		$labels['udf'.$i] = $this->config_data->{'udf_prompt'.$i};

	$html = '';
	foreach ($this->errormessages as $field_name => $message)
		if (($field_name != 'top') && ($message != ''))
			{
			$label = rtrim($labels[$field_name] ?? $field_name, ' :');
			$html .= '<li>'.$label.': '.$message.'</li>';
			}
	return ($html == '') ? '' : '<ul class="rp_error_list">'.$html.'</ul>';
}

//---------------------------------------------------------------------------------------------------------
// Get and format an error message
//
function get_error($field_name)
{
	if (isset($this->errormessages[$field_name]))
		return '<div class="rp_error">'.$this->errormessages[$field_name].'</div>';
	else
		return '<div class="rp_error"></div>';
}

}