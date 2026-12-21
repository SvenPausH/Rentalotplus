<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 13 March 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/date_pickers.php';
require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/address_helper.php';

class RentalotplusViewBook extends HtmlView
{
// -------------------------------------------------------------------------------
// Show the first booking form
//
function display($tpl = null)
{
	$params = LARP_view::get_menu_params('book');
	if ($params['page_hdr'] == '')
		$params['page_hdr'] = Text::_('COM_RENTALOTPLUS_BOOK_PAGE_HEADER_1');
	$params['pageclass_sfx'] .= ' rp_page';	// make sure the outer div has this class even if there is a pageclass suffix, because the JS needs it
	LARP_view::draw_view_top($params);

	echo '<div class="rp_form_wrapper rp_book1_wrapper rpj_check_avail" data-inst="">';
	echo '<form id="rp_book1_form" action="'.Uri::current().'" method="post" >';
	echo '<input type="hidden" name="option" value="'.LARP_COMPONENT.'">';
	echo '<input type="hidden" name="controller" value="booking">';
	echo '<input type="hidden" name="task" value="ajax_book1_submit">';
	echo HTMLHelper::_('form.token');

// Booking Details

	echo '<div class="rp_book_details">';
	echo '<h3>'.Text::_('COM_RENTALOTPLUS_BOOKING_DETAILS').'</h3>';

	if ((count($this->unit_list) > 1) || (count($this->currency_list) > 1))
		{
		echo '<div id="rp_book1_selectors">';
		echo self::draw_selectors($this->unit_list, $this->currency_list, $this->config_data->front_unit_name);
		echo "</div>";
		echo '<div class="rp_after_selectors"></div>';
		}

// dates

	echo LARP_view::draw_dates($this->config_data, $this->context, '', 'rp_inline rp_field_half rp_req');

// Discount Voucher

	if ($this->voucher_count >0)
		{
		echo '<div class="rp_inline rp_field_half"><label for="voucher_code">'.Text::_('COM_RENTALOTPLUS_VOUCHER').'</label>';
		echo '<input type="text" name="voucher_code" id="voucher_code" value="'.$this->escape($this->post_data->voucher_code).'">';
		echo '</div>';
		}

// the price details are replaced by the Javascript
// we add the <div class="rp_line"> to create the right spacing

	echo '<div id="rp_detailed_availability">';
	echo '<div class="rp_line"><div class="rp_price"></div></div>';
	echo "</div>";		// id="rp_detailed_availability"
	echo "</div>";		// class="rp_book_details"

// the main part of the form

	echo '<div id="rp_book1_main">';
	echo $this->draw_main_form();
	echo "</div>";		// id="rp_book1_main"

// the continue button		

	echo '<div class="rp_buttons">';
	echo '<input type="submit" class="'.$this->config_data->button_class.' rp_continue rpj_btn_book1_continue" value="'.Text::_('COM_RENTALOTPLUS_CONTINUE_BUTTON').'">';
	echo '</div>';
	echo "</form>";
	echo "</div>";			// end the <div class="rp_form_wrapper">
	LARP_view::draw_view_bottom($params);
}

// -------------------------------------------------------------------------------
// Show the main part of the booking form
//
function draw_main_form()
{
// Client Details

	echo '<div class="rp_client_details">';
	echo '<h3>'.Text::_('COM_RENTALOTPLUS_YOUR_DETAILS');

// the top error message can be "Session expired" or "Please correct the errors below and try again"

	if (!empty($this->errormessages['top']))
		echo '<div class="rp_error_large">'.$this->errormessages['top'].'</div>';

	echo '</h3>';

// name fields

	if ($this->config_data->sb_salutation_opt != LARP_FIELD_DISABLED)
		{
		$class = LARP_Util::om_field_class($this->config_data->sb_salutation_opt);
		echo '<div class="rp_inline rp_field_small'.$class.'"><label for="salutation">'.Text::_('COM_RENTALOTPLUS_TITLE').'</label>';
		echo '<input type="text" name="salutation" id="salutation" value="'.$this->escape($this->post_data->salutation).'" autofocus="autofocus" autocomplete="honorific-prefix">';
		echo self::get_error('salutation');
		echo '</div>';
		}

	if ($this->config_data->sb_salutation_opt == LARP_FIELD_DISABLED)
		$name_field_size = 'rp_field_half';
	else
		$name_field_size = 'rp_field_medium';

	echo '<div class="rp_inline '.$name_field_size.' rp_req"><label for="forenames">'.Text::_('COM_RENTALOTPLUS_FORENAME').'</label>';
	echo '<input type="text" name="forenames" id="forenames" value="'.$this->escape($this->post_data->forenames).'" autocomplete="given-name">';
	echo self::get_error('forenames');
	echo '</div>';
    
	echo '<div class="rp_inline '.$name_field_size.' rp_req"><label for="surname">'.Text::_('COM_RENTALOTPLUS_SURNAME').'</label>';
	echo '<input type="text" name="surname" id="surname" value="'.$this->escape($this->post_data->surname).'" autocomplete="family-name">';
	echo self::get_error('surname');
	echo '</div>';

// email address

	echo '<div class="rp_inline rp_field_half rp_req"><label for="email">'.Text::_('JGLOBAL_EMAIL').'</label>';
	echo '<input type="email" name="email" id="email" value="'.$this->escape($this->post_data->email).'">';
	echo self::get_error('email');
	echo '</div>';

// home phone number

	if ($this->config_data->sb_home_phone_opt != LARP_FIELD_DISABLED)
		{
		$class = LARP_Util::om_field_class($this->config_data->sb_home_phone_opt);
		echo '<div class="rp_inline rp_field_half'.$class.'"><label for="phone_home">'.Text::_('COM_RENTALOTPLUS_HOME_PHONE').'</label>';
		echo '<input type="tel" name="phone_home" id="phone_home" value="'.$this->escape($this->post_data->phone_home).'">';
		echo self::get_error('phone_home');
		echo '</div>';
		}

// mobile phone number

	if ($this->config_data->sb_mobile_phone_opt != LARP_FIELD_DISABLED)
		{
		$class = LARP_Util::om_field_class($this->config_data->sb_mobile_phone_opt);
		echo '<div class="rp_inline rp_field_half'.$class.'"><label for="phone_mobile">'.Text::_('COM_RENTALOTPLUS_MOBILE_PHONE').'</label>';
		echo '<input type="tel" name="phone_mobile" id="phone_mobile" value="'.$this->escape($this->post_data->phone_mobile).'">';
		echo self::get_error('phone_mobile');
		echo '</div>';
		}

// address fields

    if ($this->config_data->sb_address1_opt > LARP_FIELD_DISABLED)
        {
		$class = LARP_Util::om_field_class($this->config_data->sb_address1_opt);
        echo '<div class="rp_inline rp_field_half'.$class.'"><label for="address1">'.Text::_('COM_RENTALOTPLUS_ADDRESS1').'</label>';
        echo '<input type="text" name="address1" id="address1" value="'.$this->escape($this->post_data->address1).'" autocomplete="address-line1">';
        echo self::get_error('address1');
        echo '</div>';
		}
    
    if ($this->config_data->sb_address2_opt > LARP_FIELD_DISABLED)
        {
		$class = LARP_Util::om_field_class($this->config_data->sb_address2_opt);
        echo '<div class="rp_inline rp_field_half'.$class.'"><label for="address2">'.Text::_('COM_RENTALOTPLUS_ADDRESS2').'</label>';
        echo '<input type="text" name="address2" id="address2" value="'.$this->escape($this->post_data->address2).'" autocomplete="address-line2">';
        echo self::get_error('address2');
        echo '</div>';
		}
    
    if ($this->config_data->sb_city_opt > LARP_FIELD_DISABLED)
        {
		$class = LARP_Util::om_field_class($this->config_data->sb_city_opt);
        echo '<div class="rp_inline rp_field_half'.$class.'"><label for="city">'.Text::_('COM_RENTALOTPLUS_CITY').'</label>';
        echo '<input type="text" name="city" id="city" value="'.$this->escape($this->post_data->city).'" autocomplete="address-level1">';
        echo self::get_error('city');
        echo '</div>';
		}
    
    if ($this->config_data->sb_county_opt > LARP_FIELD_DISABLED)
        {
		$class = LARP_Util::om_field_class($this->config_data->sb_county_opt);
        echo '<div class="rp_inline rp_field_half'.$class.'"><label for="county">'.Text::_('COM_RENTALOTPLUS_COUNTY').'</label>';
        echo '<input type="text" name="county" id="county" value="'.$this->escape($this->post_data->county).'" autocomplete="address-level2">';
        echo self::get_error('county');
        echo '</div>';
        }

    if ($this->config_data->sb_postcode_opt > LARP_FIELD_DISABLED)
        {
		$class = LARP_Util::om_field_class($this->config_data->sb_postcode_opt);
        echo '<div class="rp_inline rp_field_half'.$class.'"><label for="postcode">'.Text::_('COM_RENTALOTPLUS_POSTCODE').'</label>';
        echo '<input type="text" name="postcode" id="postcode" value="'.$this->escape($this->post_data->postcode).'" autocomplete="postal-code">';
        echo self::get_error('postcode');
        echo '</div>';
        }

    if ($this->config_data->sb_country_opt > LARP_FIELD_DISABLED)
        {
		$class = LARP_Util::om_field_class($this->config_data->sb_country_opt);
        echo '<div class="rp_inline rp_field_half'.$class.'"><label for="country">'.Text::_('COM_RENTALOTPLUS_COUNTRY').'</label>';
        if (count($this->country_codes) <= 1)
            $html = '<input type="text" name="country" id="country" value = "'.$this->escape($this->post_data->country).'" autocomplete="country-name">';
        else
            $html = LARP_view::make_list('country', $this->post_data->country, $this->country_codes);
        echo $html.self::get_error('country');
        echo '</div>';
        }

// booking notes

	if ($this->config_data->sb_notes_opt != LARP_FIELD_DISABLED)
		{
		echo '<div class="rp_line"><label for="comments">'.Text::_('COM_RENTALOTPLUS_SPECIAL_REQUESTS').'</label>';
		echo '<textarea name="comments" id="comments" rows="3">'.$this->escape($this->post_data->comments).'</textarea>';
		echo self::get_error('comments');
		echo '</div>';
		}

// number of people

	switch ($this->config_data->sb_people)
		{
		case NUM_ADULTS_CHILDREN_BABIES:
			echo '<div class="rp_inline rp_field_small rp_req"><label for="num_adults">'.Text::_('COM_RENTALOTPLUS_NUMBER_OF_ADULTS').'</label>';
			echo LARP_view::make_number_field('num_adults', $this->post_data->num_adults, 1, 999);
			echo self::get_error('num_adults');
			echo '</div>';
				
			echo '<div class="rp_inline rp_field_small"><label for="num_children">'.Text::_('COM_RENTALOTPLUS_NUMBER_OF_CHILDREN').'</label>';
			echo LARP_view::make_number_field('num_children', $this->post_data->num_children, 0, 999);
			echo self::get_error('num_children');
			echo '</div>';

			echo '<div class="rp_inline rp_field_small"><label for="num_babies">'.Text::_('COM_RENTALOTPLUS_NUMBER_OF_BABIES').'</label>';
			echo LARP_view::make_number_field('num_babies', $this->post_data->num_babies, 0, 999);
			echo self::get_error('num_babies');
			echo '</div>';
			break;
			
		case NUM_ADULTS_CHILDREN:
			echo '<div class="rp_inline rp_field_small rp_req"><label for="num_adults">'.Text::_('COM_RENTALOTPLUS_NUMBER_OF_ADULTS').'</label>';
			echo LARP_view::make_number_field('num_adults', $this->post_data->num_adults, 1, 999);
			echo self::get_error('num_adults');
			echo '</div>';
				
			echo '<div class="rp_inline rp_field_small"><label for="num_children">'.Text::_('COM_RENTALOTPLUS_NUMBER_OF_CHILDREN').'</label>';
			echo LARP_view::make_number_field('num_children', $this->post_data->num_children, 0, 999);
			echo self::get_error('num_children');
			echo '</div>';
			break;
				
		case NUM_PEOPLE:
			echo '<div class="rp_inline rp_field_small rp_req"><label for="num_adults">'.Text::_('COM_RENTALOTPLUS_NUMBER_OF_PEOPLE').'</label>';
			echo LARP_view::make_number_field('num_adults', $this->post_data->num_adults, 1, 999);
			echo self::get_error('num_adults');
			echo '</div>';
			break;
		}

// Lead source		
// if we have more than 1 configured leadsource, display the leadsource list		
// if we only have one configured leadsource, don't show the list

	if ($this->config_data->sb_leadsource != LARP_FIELD_DISABLED)
		{
		$num_leadsources = count($this->leadsource_list);
		if ($num_leadsources > 2)
			{
			$class = LARP_Util::om_field_class($this->config_data->sb_leadsource);
			$html_list = LARP_view::make_list('leadsource_id', $this->post_data->leadsource_id, $this->leadsource_list);
			echo '<div class="rp_inline rp_field_half'.$class.'"><label for="leadsource_id">'.Text::_('COM_RENTALOTPLUS_LEADSOURCE_PROMPT').'</label>';
			echo $html_list.self::get_error('leadsource');
			echo '</div>';
			}
		}
        
// user defined list

	if (in_array($this->config_data->udf_list_opt, array(LARP_FIELD_BOOK_OPTIONAL, LARP_FIELD_BOOK_MANDATORY, LARP_FIELD_BOTH_OPTIONAL, LARP_FIELD_BOTH_MANDATORY))
	&& ($this->config_data->udf_list_prompt != ''))
		{
		$class = LARP_Util::om_field_class($this->config_data->udf_list_opt);
    	$list_list = str_replace(array("\r","\n"),'',$this->config_data->udf_list_list);	// remove any CR's and LF's
        $list_array = explode(",",$list_list);					    // make it an array
        if (!empty($list_array))
            {
    		$html_list = LARP_view::make_list('udl1', $this->post_data->udl1, $list_array);
            echo '<div class="rp_inline rp_field_half'.$class.'"><label for="udl1">'.$this->config_data->udf_list_prompt.'</label>';
            echo $html_list.self::get_error('udl1');
            echo '</div>';
            }
		}

// user defined fields 1 - 5

	for ($i = 1; $i <= 5; $i++)
		{
		$config_opt = 'udf_opt'.$i;
		$config_prompt = 'udf_prompt'.$i;
		$field_name = 'udf'.$i;
        if (in_array($this->config_data->$config_opt, array(LARP_FIELD_BOOK_OPTIONAL, LARP_FIELD_BOOK_MANDATORY, LARP_FIELD_BOTH_OPTIONAL, LARP_FIELD_BOTH_MANDATORY))
        && ($this->config_data->$config_prompt != ''))
            {
			$class = LARP_Util::om_field_class($this->config_data->$config_opt);
			echo '<div class="rp_inline rp_field_half'.$class.'"><label for="'.$field_name.'">'.$this->config_data->$config_prompt.'</label>';
			echo '<input type="text" name="'.$field_name.'" id="'.$field_name.'" value="'.$this->escape($this->post_data->$field_name).'" autocomplete="off">';
			echo self::get_error($field_name);
			echo '</div>';
			}
		}  

	echo "</div>";		// class="rp_client_details"

// show the extras
// the contents of the div are replaced by the Javascript when the user changes the unit_id or currency

	echo '<div id="rp_book1_extra_details" class="rp_extra_details">';
	$this->show_extras();
	echo "</div>";		// class="rp_extra_details"
}

// -------------------------------------------------------------------------------
// Show the Extras
// called by the display() function above and also by the booking controller ajax_get_extras() function
//
function show_extras()
{
	if (empty($this->extras_list))
		return;
	$images_column = false;
	foreach ($this->extras_list as $id => $value)
		if ($this->extras_list[$id]['icon'] != '')
			$images_column = true;			// we have at least one image
	
	$extra_price_types = LARP_Util::extra_price_types();
	if ($this->config_data->extra_icon_border)
		$class = ' class="rp_extra_icon rp_extra_border"';
	else
		$class = ' class="rp_extra_icon"';
	if (empty($this->config_data->extra_icon_size))
		$width = '';
	else
		$width = ' width="'.$this->config_data->extra_icon_size.'"';
	
	echo '<h3>'.$this->config_data->front_extras_name.'</h3>';
	echo '<table class="rp_extras_table">';
	$i = 0;

	foreach ($this->extras_list as $id => $value)
		{
		$extra = $this->extras_list[$id];
		$price_type_text = $extra_price_types[$extra['price_type']];
		$price = $extra['extra_price'];
		if (isset($this->post_data->extra_qty_array[$id]))
			$qty = $this->post_data->extra_qty_array[$id];
		else
			$qty = $extra['default_num'];
		switch ($extra['max_available'])
			{
			case 0:  $row_class = 'rpe_max_z'; break;
			case 1:  $row_class = 'rpe_max_1'; break;
			default: $row_class = 'rpe_max_m'; break;
			}
		if ($extra['min_allowed'] == 0)
			$row_class .= ' rpe_min_z';
		else
			$row_class .= ' rpe_min_nz';
			
		echo '<tr id="rpe_'.$id.'" class="'.$row_class.'" >';
		if ($images_column)
			{
			if (empty($extra['icon']))
				$icon = '';
			else
				$icon = '<img src="'.Uri::root(true).'/'.$extra['icon'].'"'.$width.$class.' alt="">';
			echo '<td class="rpe_icon">'.$icon.'</td>';
			}
		$name = $extra['extra_name'];
		if ($extra['description'] != '')
			$name .= '<br><span class="rp_extra_desc2">'.$extra['description'].'</span>';
		echo '<td class="rpe_name">'.$name.'</td>';
		echo '<td class="rpe_price">'.LARP_Util::format_money($price, $this->currency_format,$this->currency_symbol).'</td>';
		echo '<td class="rpe_type">'.$price_type_text.'</td>';
		echo '<td class="rpe_nr">';
		$max = 999;
		if ($extra['max_available'] > 0)
			$max = $extra['max_available'];
		echo LARP_view::make_number_field('extra_qty['.$id.']', $qty, $extra['min_allowed'], $max);
		echo $this->get_error('x_'.$id, 'rp_error');
		echo '</td></tr>';
		}
	echo '</table>';
}

//---------------------------------------------------------------------------------------------------------
// Get and format an error message
//
function get_error($field_name, $css_class = 'rp_error')
{
	if (isset($this->errormessages[$field_name]))
		return '<div class="'.$css_class.'">'.$this->errormessages[$field_name].'</div>';
	else
		return '<div class="'.$css_class.'"></div>';
}

// -------------------------------------------------------------------------------
// Book2 - the booking confirmation page
//
function book2()
{
	echo '<div class="rpj_replace rp_pay_confirm">';	// the Javascript acts on the rpj_replace
	echo '<h2>'.Text::_('COM_RENTALOTPLUS_PAYMENT_SUMMARY_HEADER').'</h2>';

	echo '<div class="rp_form_wrapper rp_book2_wrapper">';
	echo '<form action="'.Uri::current().'" method="post" >';
	echo '<input type="hidden" name="option" value="'.LARP_COMPONENT.'">';
	echo '<input type="hidden" name="controller" value="booking">';
	echo '<input type="hidden" name="task" value="book2_submit">';
	echo HTMLHelper::_('form.token');

// Booking Details

	echo '<div class="rp_book_details">';
	echo '<h3>'.Text::_('COM_RENTALOTPLUS_BOOKING_DETAILS').'</h3>';
	echo '<table class="rp_border_table">';
	
	echo '<tr><td class="rp_left">'.$this->config_data->front_unit_name.'</td>';
	echo '<td class="rp_right">'.$this->unit_data->unit_name.'</td></tr>';

	$date_info = LARP_Util::get_date_info();
	echo '<tr><td class="rp_left">'.Text::_($date_info['datefrom']).'</td>';
	echo '<td class="rp_right">'.LARP_Util::format_date($this->context['datefrom_yyyy_mm_dd'], $this->config_data->date_format).'</td></tr>';

	echo '<tr><td class="rp_left">'.Text::_($date_info['dateto']).'</td>';
	echo '<td class="rp_right">'.LARP_Util::format_date($this->context['dateto_yyyy_mm_dd'], $this->config_data->date_format);
	echo ' ('.LARP_Util::get_nights_text($this->context['nights']).')</td></tr>';
	
	echo '<tr><td class="rp_left">'.Text::_('COM_RENTALOTPLUS_BASE_PRICE').'</td>';
	$base_price_text = LARP_Util::format_money($this->backend_booking_data->base_price, $this->currency_format,$this->currency_symbol);
	if (!empty($this->backend_booking_data->_uopa_text))
		$base_price_text .= $this->backend_booking_data->_uopa_text;
	echo '<td class="rp_right">'.$base_price_text.'</td></tr>';

	echo "</table>";
	echo '</div>';		// class="rp_book_details"

// Client Details

	echo '<div class="rp_client_details">';
	echo '<h3>'.Text::_('COM_RENTALOTPLUS_YOUR_DETAILS').'</h3>';
	echo '<table class="rp_border_table">';

	echo '<tr><td class="rp_left">'.Text::_('COM_RENTALOTPLUS_YOUR_NAME').'</td><td class="rp_right">';
	$full_name = LARP_Util::full_name($this->post_data->salutation, $this->post_data->forenames, $this->post_data->surname);
	echo $full_name.'</td></tr>';

	if (!empty($this->post_data->address1))		
		{
		echo '<tr class="rp_address"><td class="rp_left">'.Text::_('COM_RENTALOTPLUS_ADDRESS').'</td><td class="rp_right">';
		echo $this->post_data->address1;
		if (!empty($this->post_data->address2))
			echo '<br>'.$this->post_data->address2;
		if (!empty($this->post_data->city))
			echo '<br>'.$this->post_data->city;
		if (!empty($this->post_data->county))
			echo '<br>'.$this->post_data->county;
		if (!empty($this->post_data->postcode))
			echo '<br>'.$this->post_data->postcode;
		if (!empty($this->post_data->country))
			{
			if (strlen($this->post_data->country) == 2)
				$country = LARP_address::get_country_name($this->post_data->country);
			else
				$country = $this->post_data->country;
			echo '<br>'.$country;
			}
		echo '</td></tr>';
		}

	echo '<tr><td class="rp_left">'.Text::_('JGLOBAL_EMAIL').'</td><td class="rp_right">';
	echo $this->post_data->email.'</td></tr>';

	if ($this->config_data->sb_home_phone_opt != LARP_FIELD_DISABLED)
		{
		echo '<tr><td class="rp_left">'.Text::_('COM_RENTALOTPLUS_HOME_PHONE').'</td><td class="rp_right">';
		echo $this->post_data->phone_home.'</td></tr>';
		}

	if ($this->config_data->sb_mobile_phone_opt != LARP_FIELD_DISABLED)
		{
		echo '<tr><td class="rp_left">'.Text::_('COM_RENTALOTPLUS_MOBILE_PHONE').'</td><td class="rp_right">';
		echo $this->post_data->phone_mobile.'</td></tr>';
		}

	if ($this->config_data->sb_notes_opt != LARP_FIELD_DISABLED)
		{
		echo '<tr><td class="rp_left">'.Text::_('COM_RENTALOTPLUS_SPECIAL_REQUESTS').'</td><td class="rp_right">';
		echo $this->post_data->comments.'</td></tr>';
		}

	switch ($this->config_data->sb_people)
		{
		case NUM_ADULTS_CHILDREN_BABIES:
			echo '<tr><td class="rp_left">'.Text::_('COM_RENTALOTPLUS_NUMBER_OF_ADULTS').'</td><td class="rp_right">';
			echo $this->post_data->num_adults.'</td></tr>';
				
			echo '<tr><td class="rp_left">'.Text::_('COM_RENTALOTPLUS_NUMBER_OF_CHILDREN').'</td><td class="rp_right">';
			echo $this->post_data->num_children.'</td></tr>';
				
			echo '<tr><td class="rp_left">'.Text::_('COM_RENTALOTPLUS_NUMBER_OF_BABIES').'</td><td class="rp_right">';
			echo $this->post_data->num_babies.'</td></tr>';
			break;
			
		case NUM_ADULTS_CHILDREN:
			echo '<tr><td class="rp_left">'.Text::_('COM_RENTALOTPLUS_NUMBER_OF_ADULTS').'</td><td class="rp_right">';
			echo $this->post_data->num_adults.'</td></tr>';
				
			echo '<tr><td class="rp_left">'.Text::_('COM_RENTALOTPLUS_NUMBER_OF_CHILDREN').'</td><td class="rp_right">';
			echo $this->post_data->num_children.'</td></tr>';
			break;
				
		case NUM_PEOPLE:
			echo '<tr><td class="rp_left">'.Text::_('COM_RENTALOTPLUS_NUMBER_OF_ADULTS').'</td><td class="rp_right">';
			echo $this->post_data->num_adults.'</td></tr>';
			break;
		}

// user defined list

	if (in_array($this->config_data->udf_list_opt, array(LARP_FIELD_BOOK_OPTIONAL, LARP_FIELD_BOOK_MANDATORY, LARP_FIELD_BOTH_OPTIONAL, LARP_FIELD_BOTH_MANDATORY))
	and ($this->config_data->udf_list_prompt != ''))
		{
        echo '<tr><td class="rp_left">'.$this->config_data->udf_list_prompt.'</td>';
        echo '<td class="rp_right">'.$this->post_data->udl1_value.'</td></tr>';
		}

// user defined fields 1 - 5

	for ($i = 1; $i <= 5; $i++)
		{
		$config_opt = 'udf_opt'.$i;
		$config_prompt = 'udf_prompt'.$i;
		$field_name = 'udf'.$i;
        if (in_array($this->config_data->$config_opt, array(LARP_FIELD_BOOK_OPTIONAL, LARP_FIELD_BOOK_MANDATORY, LARP_FIELD_BOTH_OPTIONAL, LARP_FIELD_BOTH_MANDATORY))
        and ($this->config_data->$config_prompt != ''))
            {
            echo '<tr><td class="rp_left">'.$this->config_data->$config_prompt.'</td>';
            echo '<td class="rp_right">'.$this->post_data->$field_name.'</td></tr>';
			}
		}        
                
	echo "</table>";
	echo "</div>";		// class="rp_client_details"

// show booked extras only

	$total_extras = 0;
	$extras_tax = 0;
	foreach ($this->extras_list as $id => $extra)
		$total_extras += $extra['equantity'];
	if ($total_extras > 0)
		{
		$extra_price_types = LARP_Util::extra_price_types();
		echo '<div class="rp_extra_details">';
		echo '<h3>'.$this->config_data->front_extras_name.'</h3>';
		echo '<table class="rp_border_table">';
		foreach ($this->extras_list as $id => $extra)
			if ($extra['equantity'] > 0)
				{
				$formatted_extra_price = LARP_Util::format_money($extra['extra_price'], $this->currency_format,$this->currency_symbol);
				$formatted_extra_total = LARP_Util::format_money($extra['total_price'], $this->currency_format,$this->currency_symbol);
				$price_type_text = $extra_price_types[$extra['price_type']];
				echo '<tr><td class="rp_left">'.$extra['extra_name'].'</td>';
				echo '<td class="rp_left">'.$extra['equantity'].' '.Text::_('COM_RENTALOTPLUS_AT').' '.$formatted_extra_price.' '.$price_type_text.'</td>';
				echo '<td class="rp_right">'.$formatted_extra_total.'</td></tr>';
				}
		echo '<tr>';
		echo '<td colspan="2" class="rp_left">'.Text::_('COM_RENTALOTPLUS_TOTAL');		
		if (!empty($this->config_data->extras_tax_rate))
			{
			$parts = LARP_Util::splitGross($this->total_extras, $this->config_data->extras_tax_rate);
			$extras_tax = $parts['tax'];
			$formatted_extras_tax = LARP_Util::format_money($extras_tax, $this->currency_format,$this->currency_symbol);
			$extras_tax_text = Text::sprintf('COM_RENTALOTPLUS_TAX_INCLUDES_XX', $formatted_extras_tax, $this->config_data->extras_tax_description);
			echo ' <span class="rpps_tax">'.$extras_tax_text.'</span>';
			}
		echo '</td>';
		$formatted_total_extras_cost = LARP_Util::format_money($this->total_extras, $this->currency_format,$this->currency_symbol);
		echo '<td class="rp_total">'.$formatted_total_extras_cost.'</td>';
		echo '</tr>';
		echo '</table>';
		echo "</div>";		// class="rp_extra_details"
		}

// tourist tax

	if (($this->config_data->ttax_basis != 0) && ($this->backend_booking_data->tourist_tax > 0))
		{
		$ttax_name = $this->config_data->ttax_name;
		if (empty($ttax_name))
			$ttax_name = Text::_('COM_RENTALOTPLUS_TOURIST_TAX');
		echo '<div class="rp_ttax_details">';
		echo '<h3>'.$ttax_name.'</h3>';
		if (!empty($this->config_data->ttax_description))
			echo '<p>'.$this->config_data->ttax_description.'</p>';
		echo '<table class="rp_border_table">';
		foreach ($this->backend_booking_data->_ttax_info_array as $info)
			echo '<tr><td class="rp_pleft">'.$info['left'].'</td><td class="rp_right">'.$info['right'].'</td></tr>';
		echo '</table>';
		echo "</div>";		// class="rp_ttax_details"
		}

// Payment Summary and Schedule

	echo '<div class="rp_pay_details">';
	echo '<h3>'.Text::_('COM_RENTALOTPLUS_PAYMENT_DETAILS').'</h3>';
	echo '<table class="rp_border_table">';

	echo '<tr>';
	echo '<td class="rp_pleft">'.Text::_('COM_RENTALOTPLUS_BASE_PRICE');

	$total_discount = $this->backend_booking_data->_multi_period_discount + $this->backend_booking_data->_early_booking_discount + $this->backend_booking_data->_voucher_discount;
	$total_discount = $total_discount * $this->currency_rate;
	$formatted_discount = LARP_Util::format_money($total_discount, $this->currency_format,$this->currency_symbol);

	$accommodation_tax = 0;
	if ((!empty($this->config_data->accommodation_tax_rate)) && ($total_discount > 0))
		{
		// Accommodation tax PLUS discount
		$parts = LARP_Util::splitGross($this->backend_booking_data->base_price, $this->config_data->accommodation_tax_rate);
		$accommodation_tax = $parts['tax'];
		$formatted_accommodation_tax = LARP_Util::format_money($accommodation_tax, $this->currency_format,$this->currency_symbol);
		$accommodation_tax_text = Text::sprintf('COM_RENTALOTPLUS_TAX_DISCOUNT_INCLUDES_XXX', $formatted_accommodation_tax, $this->config_data->accommodation_tax_description, $formatted_discount);
		echo ' <span class="rpps_tax">'.$accommodation_tax_text.'</span>';
		}
	elseif (!empty($this->config_data->accommodation_tax_rate))
		{
		// Accommodation tax only
		$parts = LARP_Util::splitGross($this->backend_booking_data->base_price, $this->config_data->accommodation_tax_rate);
		$accommodation_tax = $parts['tax'];
		$formatted_accommodation_tax = LARP_Util::format_money($accommodation_tax, $this->currency_format,$this->currency_symbol);
		$accommodation_tax_text = Text::sprintf('COM_RENTALOTPLUS_TAX_INCLUDES_XX', $formatted_accommodation_tax, $this->config_data->accommodation_tax_description);
		echo ' <span class="rpps_tax">'.$accommodation_tax_text.'</span>';
		}
	elseif ($total_discount > 0)
		{
		// Discount only
		$accommodation_tax_text = Text::sprintf('COM_RENTALOTPLUS_DISCOUNT_AMOUNT', $formatted_discount);
		echo ' <span class="rpps_tax">'.$accommodation_tax_text.'</span>';
		}
		
	echo '</td>';
	$formatted_base_price = LARP_Util::format_money($this->backend_booking_data->base_price, $this->currency_format,$this->currency_symbol);
	echo '<td class="rp_right">'.$formatted_base_price.'</td>';
	echo '</tr>';

// Payment Summary - Extras

	if ($this->total_extras > 0)
		{
		if (empty($this->config_data->extras_tax_rate))
			$extras_tax_text = '';
		else
			$extras_tax_text = ' <span class="rpps_tax">'.Text::sprintf('COM_RENTALOTPLUS_TAX_INCLUDES_XX', $formatted_extras_tax, $this->config_data->extras_tax_description).'</span>';
		echo '<tr><td class="rp_pleft">'.$this->config_data->front_extras_name.$extras_tax_text.'</td>';
		echo '<td class="rp_right">'.$formatted_total_extras_cost.'</td></tr>';
		}
	
// Payment Summary - Tourist Tax

	if (($this->config_data->ttax_basis != 0) && ($this->backend_booking_data->tourist_tax > 0))
		{
		echo '<tr><td class="rp_pleft">'.$ttax_name.'</td>';
		echo '<td class="rp_right">'.LARP_Util::format_money($this->backend_booking_data->tourist_tax, $this->currency_format,$this->currency_symbol).'</td></tr>';
		}

// Payment Summary - Security Deposit

	if ($this->backend_booking_data->security_price > 0)
		{
		echo '<tr><td class="rp_pleft">'.Text::_('COM_RENTALOTPLUS_SECURITY_DEPOSIT').'</td>';
		echo '<td class="rp_right">'.LARP_Util::format_money($this->backend_booking_data->security_price, $this->currency_format,$this->currency_symbol).'</td></tr>';
		}

// Payment Summary - Total Due

	echo '<tr>';
	echo '<td  class="rp_pleft">'.Text::_('COM_RENTALOTPLUS_TOTAL_DUE');
	$total_tax = $accommodation_tax + $extras_tax;
	if (($this->config_data->ttax_basis != 0) && ($this->backend_booking_data->tourist_tax > 0))
		$total_tax += $this->backend_booking_data->tourist_tax;
	if ($total_tax != 0)
		{
		$formatted_total_tax = LARP_Util::format_money($total_tax, $this->currency_format,$this->currency_symbol);
		$total_tax_text = Text::sprintf('COM_RENTALOTPLUS_TAX_INCLUDES_TOTAL_X',$formatted_total_tax);
		echo ' <span class="rpps_tax">'.$total_tax_text.'</span>';
		}
	echo '</td>';
	$total_due = $this->backend_booking_data->base_price + $this->backend_booking_data->security_price + $this->backend_booking_data->tourist_tax + $this->total_extras;
	echo '<td class="rp_right rp_total">'.LARP_Util::format_money($total_due, $this->currency_format,$this->currency_symbol).'</td></tr>';

// payment due now

	echo '<tr><td class="rp_pleft rpps_due">'.Text::_('COM_RENTALOTPLUS_PAYMENT_DUE_NOW').'</td>';
	echo '<td class="rp_right rpps_due">'.LARP_Util::format_money($this->backend_booking_data->_initial_booking_total, $this->currency_format,$this->currency_symbol).'</td></tr>';

// show subsequent payments due
// the initial_booking_total includes all payments already due, so we only show additional payments due in the future

	for ($i = 1; $i <= 4; $i++)
		{
		$payment_due_field = 'payment'.($i).'_due';
		$payment_amount_field = 'payment'.($i).'_amount';
		if ($this->backend_booking_data->$payment_due_field == null)
			continue;
		if ($this->backend_booking_data->$payment_due_field <= date('Y-m-d'))
			{
			LARP_trace::trace('_book2: NOT showing payment '.$i.': '.$this->backend_booking_data->$payment_amount_field.' on '.$this->backend_booking_data->$payment_due_field);
			continue;
			}
		LARP_trace::trace('_book2: showing payment '.$i.': '.$this->backend_booking_data->$payment_amount_field.' on '.$this->backend_booking_data->$payment_due_field);
		echo '<tr><td  class="rp_pleft">'.Text::_('COM_RENTALOTPLUS_PAYMENT_DUE').' '.
			LARP_Util::format_date($this->backend_booking_data->$payment_due_field, $this->config_data->date_format).'</td>';
		echo '<td class="rp_right">'.LARP_Util::format_money($this->backend_booking_data->$payment_amount_field, $this->currency_format,$this->currency_symbol).'</td></tr>';
		}
	echo "</table>";
	echo "</div>";		// class="rp_pay_details"

// show the terms checkbox and link

	$option = 0;
	if ($this->unit_data->booking_terms_template != 0)			// unit-specific terms template takes precedence
		$template_id = $this->unit_data->booking_terms_template;
	else
		$template_id = $this->config_data->sb_terms_template;	// config terms template is next preferred option
	if ($template_id != 0)
		{
		$config_model = $this->getModel('config_base');
		$template = $config_model->getOne($template_id);
		require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/email_helper.php';
		$merged_data = (object) array_merge((array) $this->backend_booking_data, (array) $this->post_data);
		$merged_data->unit_name = $this->unit_data->unit_name;
		$merged_data->currency_symbol = $this->currency_symbol;
		$merged_data->currency_format = $this->currency_format;
		$terms = LARP_email::email_merge($merged_data, $template->value, $this->config_data->date_format);
		$option = 1;											// $terms is the template text
		}
	else
		$terms = $this->config_data->sb_terms_link;				// $terms is a URL
		
	$html = '';
	$send_button_attribute = LARP_view::make_agreement_check($html, $option, Text::_('COM_RENTALOTPLUS_PLEASE_CONFIRM_TERMS'), $terms, 0);
	echo '<div class="rp_book_confirm">'.$html.'</div>';

	echo '<div class="rp_buttons">';
	echo '<input type="submit" name="change_button" class="'.$this->config_data->button_class.'" value="'.Text::_('COM_RENTALOTPLUS_CHANGE_BUTTON').'">';
	echo ' <input type="submit" name="continue_button" class="'.$this->config_data->button_class.' rpj_toggled_button" '.$send_button_attribute.' value="'.Text::_('COM_RENTALOTPLUS_CONTINUE_BUTTON').'">';
	echo '</div>';			// class="rp_buttons"

	echo "</form>";
	echo "</div>";		// class="rp_form_wrapper"
	echo "</div>";		// class="rp_pay_summary"
}

//-----------------------------------------------------------------------------------
// Constructs html for the unit and currency selectors
// - different from the one in view_helper.php
//
static function draw_selectors($unit_list, $currency_list, $front_unit_name)
{
	LARP_trace::trace("booking view draw_selectors() with ".count($unit_list)." units, ".count($currency_list)." currencies");
	$context = LARP_Util::get_context();
	$selectors = '';

	if (count($unit_list) > 1)
		{
		$selectors .= ' <div class="rp_selector">';
		$selectors .= '<label for="unit_id">'.$front_unit_name.'</label> '.LARP_view::make_list('unit_id', $context['unit_id'], $unit_list);
		$selectors .= '</div> ';
		}

	if (count($currency_list) > 1)
		{
		$selectors .= ' <div class="rp_selector">';
		$selectors .= '<label for="currency">'.Text::_('COM_RENTALOTPLUS_CURRENCY').'</label> '.LARP_view::make_list('currency', $context['currency'], $currency_list);
		$selectors .= '</div> ';
		}
		
	if ($selectors == '')
		return '';

	return '<div class="rp_selectors">'.$selectors.'</div>';
}

}