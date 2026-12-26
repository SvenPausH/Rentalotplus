<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 13 March 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;

class LARP_view
{

//-------------------------------------------------------------------------------
// Make a checkbox with the label to the right of the checkbox
// - this one is used only for the front end
// - there is a different version for the back end
// the class="rp_cb" is important on the front end as it triggers the custom CSS checkboxes
//
static function make_checkbox($name, $current_value, $label, $extra_class='')
{
	if ($current_value)
		$checked = 'checked="checked" ';
	else
		$checked = '';
	$html = '<input type="checkbox" name="'.$name.'" value="1" id="'.$name.'" '.$checked.' class="rp_cb '.$extra_class.'">'."\n";
	$html .= '<label for="'.$name.'" class="rp_cb">'.$label.'</label>';
	return $html;
}

//-------------------------------------------------------------------------------
// Make a select list for the front end
//
static function make_list($name, $current_value, $items, $extra='', $no_id=false)
{
	if (empty($items))
		return '';
	if ($no_id)
		$id_attribute = '';
	else
		$id_attribute = ' id="'.$name.'"';
	$html = '<select name="'.$name.'"'.$id_attribute.' class="rp_select"'.$extra.'>';
	foreach ($items as $key => $value)
		{
		$selected = '';
		if ($current_value == $key)
			$selected = ' selected="selected"';
		$html .= '<option value="'.$key.'"'.$selected.'>'.$value.'</option>';
		}
	$html .= '</select>'."\n";
	return $html;
}

//-------------------------------------------------------------------------------
// Make the html for an agreement required checkbox and its terms and conditions link
//  - used for the enquiry form and the booking form
// $option is 0: Open terms & conditions in a popup window and $text is the URL
//         or 1: Open terms & conditions in a hidden div and $text is the actual text
// $label contains text like this: "Please agree to our <privacy policy>" where <...> gets made into a link
// $current_value is the current value of the checkbox
// Returns the send button disabled attribute
//
static function make_agreement_check(&$html, $option, $label, $text, $current_value)
{
	if (empty($text))
		return '';
	$text = trim($text);
	$matches = array();
	$result = preg_match('/.*?<(.*?)>/is', $label, $matches);
	if (!$result)					// 0 for no matches, false for an error
		$link_text = '';			// if no <...> there is no link to the terms
	else
		$link_text = $matches[1];	// the text inside the <...>
	switch ($option)
		{
		case 0:					// popup window and $text is the URL
			$link_html = HTMLHelper::link($text, $link_text, 'target="_blank" class="rpj_window_open"');
			$hidden_div = '';
			break;
		case 1:					// hidden div and $text is the actual text
			$link_html = '<button type="button" class="rpj_terms_toggler">'.$link_text.'</button>';
			$hidden_div = '<div id="rpj_toggled_terms" class="rpj_toggled_terms rp_terms_inactive">'.$text.'</div>';
			break;
		}
	$label = str_replace('<'.$link_text.'>', $link_html, $label);
	if ($current_value == 1)
		$send_button_attribute = '';
	else
		$send_button_attribute = ' disabled';
	$html .= '<div class="rp_line rp_check">';
	$html .= LARP_view::make_checkbox('check_terms', $current_value, $label, 'rpj_button_toggler');
	$html .= '</div>'.$hidden_div;
	return $send_button_attribute;
}

//---------------------------------------------------------------------------------------------------------
// The number of adults who pay the reduced tourist tax, for the enquiry and booking forms
//
static function make_reduced_field($value, $error)
{
	return '<div class="rp_inline rp_field_small"><label for="num_reduced">'.LARP_Util::text_or_english('COM_RENTALOTPLUS_NUMBER_REDUCED').'</label>'
		.self::make_number_field('num_reduced', $value, 0, 999).$error.'</div>';
}

//---------------------------------------------------------------------------------------------------------
// make a custom number input field
//
static function make_number_field($field_name, $value, $min, $max, $field_id='')
{
	if ($value <= $min)
		$left_disabled = ' disabled';
	else
		$left_disabled = '';
	if ($value >= $max)
		$right_disabled = ' disabled';
	else
		$right_disabled = '';
	if ($field_id == '')
		$field_id = $field_name;
  	$html = '<div class="rp_ne" data-min="'.$min.'" data-max="'.$max.'" >';
    $html .= '<button class="rp_ne_button rp_ne_left"'.$left_disabled.'>-</button>';
	$html .= '<input name="'.$field_name.'" id="'.$field_id.'" type="text" value="'.self::escape($value).'" class="rp_ne_input" readonly>';
	$html .= '<button class="rp_ne_button rp_ne_right"'.$right_disabled.'>+</button>';
	$html .= '</div>';
	return $html;
}

//-----------------------------------------------------------------------------------
// Get the Unit Description and return the intro text and the more text, translating any plug-ins on the way
// $resolve_more is true to resolve plugins in the more text
//
static function splitReadMore($unit_data, $resolve_more = false)
{
// substitute any instances of unit_id="*" with the actual unit ID
// so that when our plugins are used in a unit description, you don't have to type in the unit_id

	$this_unit_id = 'unit_id="'.$unit_data->id.'"';
	$description_text = str_replace('unit_id="*"',$this_unit_id,$unit_data->description);
	
	$description = new stdclass;
	$description->introtext = '';
	$description->moretext = '';
	if (empty($description_text))
		return $description;

// Search for the {readmore} tag and split the text up accordingly.

	$text = str_replace('<br>', '<br>', $description_text);
	$pattern = '#<hr\s+id=("|\')system-readmore("|\')\s*\/*>#i';	
	$tagPos	= preg_match($pattern, $text);			// get number of matches
	if ($tagPos == 0)
		$description->introtext = $text;
	else
		list($description->introtext, $description->moretext) = preg_split($pattern, $text, 2);

// Replace any plug-in calls with the actual Plug-in HTML
	
	$description->introtext = HTMLHelper::_('content.prepare', $description->introtext, '', 'com_rentalotplus');	
	if ($resolve_more and (!empty($description->moretext)))
		$description->moretext = HTMLHelper::_('content.prepare', $description->moretext, '', 'com_rentalotplus');
	return $description;
}

//-----------------------------------------------------------------------------------
// Draw the extras on the front end
//
// $heading_level: level of the heading (2-6), default 3 = <h3>
//
static function draw_extras($extras_list, $currency_format, $currency_symbol, $config_data, $heading_level = 3)
{
	$heading_level = max(2, min(6, (int) $heading_level));
	$html = '';
	$num_extras = count($extras_list);
	if ($num_extras == 0)
		return $html;
		
	$html = '<div class="rp_form_wrapper rp_extras_wrapper">';

	if ($config_data->front_extras_name != '')
		$html .= '<h'.$heading_level.'>'.$config_data->front_extras_name.'</h'.$heading_level.'>';
	$html .= '<table class="rp_extras_table">';

	$images_column = false;
	$description_column = false;

	foreach ($extras_list as $id => $value)
		{
		if ($extras_list[$id]['icon'] != '')
			$images_column = true;						// we have at least one image
		if ($extras_list[$id]['description'] != '')
			$description_column = true;					// we have at least one description
		}

	$extra_price_types = LARP_Util::extra_price_types();
	$i = 0;
    if ($config_data->extra_icon_border)
        $class = ' class="rp_extra_icon rp_extra_border"';
    else
        $class = ' class="rp_extra_icon"';
    if (empty($config_data->extra_icon_size))
        $width = '';
    else
        $width = ' width="'.$config_data->extra_icon_size.'"';
	foreach ($extras_list as $id => $value)
		{
		$extra = $extras_list[$id];
		$price_type_text = $extra_price_types[$extra['price_type']];
		$price = $extra['extra_price'];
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
		$fixed_qty = false;
		if (($extra['default_num'] > 0) && ($extra['default_num'] == $extra['min_allowed']) && ($extra['default_num'] == $extra['max_available']) )
			$row_class .= ' rpe_fixed';
		$html .= '<tr id="rpe_'.$id.'" class="'.$row_class.'" >';

		if ($images_column)
			{
			if (empty($extra['icon']))
				$icon = '';
			else
				$icon = '<img src="'.Uri::root(true).'/'.$extra['icon'].'"'.$width.$class.' alt="">';
			$html .= '<td class="rpe_icon">'.$icon.'</td>';
			}
		$html .= '<td class="rpe_name">'.$extra['extra_name'].'</td>';
		$html .= '<td class="rpe_price">'.LARP_Util::format_money($price, $currency_format,$currency_symbol).'</td>';
		$html .= '<td class="rpe_type">'.$price_type_text.'</td>';
		if ($description_column)
			$html .= '<td class="rpe_desc">'.$extra['description'].'</td>';
		$html .= '</tr>';
		$i++;
		}
	$html .= '</table></div>';
	return $html;
}

//-----------------------------------------------------------------------------------
// Draw the extras with quantity fields, for the booking and the enquiry form
// Extras with 'info_only' have no quantity field, see show_in_enquiry
//
static function draw_extras_form($extras_list, $qty_array, $errors, $config_data, $currency_format, $currency_symbol)
{
	$html = '';
	$images_column = false;
	foreach ($extras_list as $id => $value)
		if ($extras_list[$id]['icon'] != '')
			$images_column = true;			// we have at least one image
	
	$extra_price_types = LARP_Util::extra_price_types();
	if ($config_data->extra_icon_border)
		$class = ' class="rp_extra_icon rp_extra_border"';
	else
		$class = ' class="rp_extra_icon"';
	if (empty($config_data->extra_icon_size))
		$width = '';
	else
		$width = ' width="'.$config_data->extra_icon_size.'"';
	
	$html .= '<h3>'.$config_data->front_extras_name.'</h3>';
	$html .= '<table class="rp_extras_table">';

	foreach ($extras_list as $id => $value)
		{
		$extra = $extras_list[$id];
		$price_type_text = $extra_price_types[$extra['price_type']];
		$price = $extra['extra_price'];
		if (isset($qty_array[$id]))
			$qty = $qty_array[$id];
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
			
		$html .= '<tr id="rpe_'.$id.'" class="'.$row_class.'" >';
		if ($images_column)
			{
			if (empty($extra['icon']))
				$icon = '';
			else
				$icon = '<img src="'.Uri::root(true).'/'.$extra['icon'].'"'.$width.$class.' alt="">';
			$html .= '<td class="rpe_icon">'.$icon.'</td>';
			}
		$name = $extra['extra_name'];
		if ($extra['description'] != '')
			$name .= '<br><span class="rp_extra_desc2">'.$extra['description'].'</span>';
		$html .= '<td class="rpe_name">'.$name.'</td>';
		$html .= '<td class="rpe_price">'.LARP_Util::format_money($price, $currency_format, $currency_symbol).'</td>';
		$html .= '<td class="rpe_type">'.$price_type_text.'</td>';
		$html .= '<td class="rpe_nr">';
		$max = 999;
		if ($extra['max_available'] > 0)
			$max = $extra['max_available'];
		if (empty($extra['info_only']))
			$html .= self::make_number_field('extra_qty['.$id.']', $qty, $extra['min_allowed'], $max);
		else
			$html .= LARP_Util::text_or_english('COM_RENTALOTPLUS_EXTRA_INFO_ONLY');
		$html .= '<div class="rp_error">'.($errors['x_'.$id] ?? '').'</div>';
		$html .= '</td></tr>';
		}
	$html .= '</table>';
	return $html;
}

//-----------------------------------------------------------------------------------
// Constructs html for the unit and currency selectors
//
static function draw_selectors($unit_list, $currency_list, $front_unit_name)
{
	LARP_trace::trace("draw_selectors() with ".count($unit_list)." units, ".count($currency_list)." currencies");
	$context = LARP_Util::get_context();
	$selectors = '';

	if (count($unit_list) > 1)
		{
		$selectors .= ' <div class="rp_selector">';
		$selectors .= '<label>'.$front_unit_name.'</label> '.self::make_list('unit_id', $context['unit_id'], $unit_list, '', true);
		$selectors .= '</div> ';
		}

	if (count($currency_list) > 1)
		{
		$selectors .= ' <div class="rp_selector">';
		$selectors .= '<label>'.Text::_('COM_RENTALOTPLUS_CURRENCY').'</label> '.self::make_list('currency', $context['currency'], $currency_list, '', true);
		$selectors .= '</div> ';
		}
		
	if ($selectors == '')
		return '';

	return '<div class="rp_selectors rpj_selectors">'.$selectors.'</div>';
}

//-----------------------------------------------------------------------------------
// Draw a pair of date selection fields
//
static function draw_dates($config_data, $context, $instance = '', $class = 'rp_inline')
{
	$date_info = LARP_Util::get_date_info();
	$html = '';

	$html .= '<div class="'.$class.' rp_field_date1">';
	$html .= '<label for="datefrom'.$instance.'">'.Text::_($date_info['label_1']).'</label>';
$unit_id = isset($context['unit_id']) ? (int) $context['unit_id'] : 0;
	$html .= LARP_date_picker::make_date_field($config_data, LARP_DATEFROM, self::escape($context['datefrom_entered']), $instance, $unit_id);
	$html .= '</div>';
	
	$html .= '<div class="'.$class.' rp_field_date2">';
	if ($date_info['using_num_nights'])
		{
		$html .= '<label for="nights'.$instance.'">'.Text::_($date_info['label_2']).'</label>';
		$nights = self::escape($context['nights']);
		if ($nights == 0)
			$nights = '';
		$html .= LARP_view::make_number_field('nights', $nights, 1, 999, 'nights'.$instance);
		}
	else
		{
		$html .= '<label for="dateto'.$instance.'">'.Text::_($date_info['label_2']).'</label>';
$html .= LARP_date_picker::make_date_field($config_data, LARP_DATETO, self::escape($context['dateto_entered']), $instance, $unit_id);
		}
	$html .= '</div>';
	
	return $html;
}

//-----------------------------------------------------------------------------------
// Escape input data
//
static function escape($input)
{
	return htmlspecialchars($input, ENT_COMPAT);
}

//-----------------------------------------------------------------------------------
// Draw buttons
// $unit_id can set a specific unit id on the buttons
//
static function draw_buttons($back_button, $enquiry_button, $book_button, $unit_id='')
{
	if (!$enquiry_button && !$book_button && !$back_button)
		return '';				// no buttons needed, nothing to do
	$button_class = LARP_Util::get_config_value('button_class');
	$html = "\n".'<div class="rp_buttons">';
	if ($back_button)
		$html .= '<input type="button" class="'.$button_class.' rp_back rpj_button" value="'.Text::_('COM_RENTALOTPLUS_BACK').'" data-page="no_unit">';
	if ($enquiry_button)
		{
		$data = ' data-page="enq"';
		if (!empty($unit_id))
			$data .= ' data-unit="'.$unit_id.'"';
		$html .= '<input type="submit" class="'.$button_class.' rp_enquire rpj_button" value="'.Text::_('COM_RENTALOTPLUS_ENQUIRE').'"'.$data.'>';
		}
	if ($book_button)
		{
		$data = ' data-page="book"';
		if (!empty($unit_id))
			$data .= ' data-unit="'.$unit_id.'"';
		$html .= '<input type="submit" class="'.$button_class.' rp_book rpj_button" value="'.Text::_('COM_RENTALOTPLUS_P_BOOK_NOW').'"'.$data.'>';
		}
	$html .= '</div>';
	return $html;
}

//-----------------------------------------------------------------------------------
// Draw a list of attribute icons
//
static function draw_attribute_icons($attribute_array, $config_data)
{
	if (empty($attribute_array))
		return '';
	$html = '';
    if ($config_data->attrib_icon_border)
        $class = ' class="rpdTooltip rp_attribute_icon rp_attribute_border"';
    else
        $class = ' class="rpdTooltip rp_attribute_icon"';
    if (empty($config_data->attrib_icon_size))
        $width = '';
    else
        $width = ' width="'.$config_data->attrib_icon_size.'"';
	foreach ($attribute_array as $attribute)
		if (($attribute['value'] == 1) && ($attribute['icon'] != ''))
			$html .= '<img src="'.Uri::root(true).'/'.$attribute['icon'].'" title="'.$attribute['aname'].'"'.$width.$class.' alt=""> ';

	if ($html == '')
		return '';
	else
	    return '<div class="rp_attribs">'.$html.'</div>';
}

//-----------------------------------------------------------------------------------
// Draw a unit heading
//
static function draw_UnitHeading($config_data, $unit_data, $unit_attributes, $price='')
{
	if ($config_data->usearch_title)		// Linkable Unit Titles?
		$unit_name = HTMLHelper::link(LARP_COMPONENT_LINK."&unit=$unit_data->id", $unit_data->unit_name);
	else
		$unit_name = $unit_data->unit_name;

	$html = '<div class="rp_unit_heading"><span class="rp_uh_name">'.$unit_name.'</span>';

	if ($price != '')
			$html .= '<div class="rps_uh_price">'.$price.'</div>';

	if (!empty($unit_data->max_people))
		$html .= '<span class="rp_uh_sleeps">'.Text::sprintf('COM_RENTALOTPLUS_MAX_SLEEPS_X', $unit_data->max_people).'</span>';
	
	if (!empty($unit_attributes))
		$html .= LARP_view::draw_attribute_icons($unit_attributes, $config_data);

	$html .= '</div>';

	return $html;
}

//-----------------------------------------------------------------------------------
// Draw a Unit Description
//
static function draw_UnitDescription($unit_data, $attribute_array, $config_data)
{
	if (empty($unit_data->id))
        {
        LARP_trace::trace("draw_UnitDescription() called without unit data");
		return Text::_('COM_RENTALOTPLUS_INVALID_UNIT_ID');
        }
	$unit_id = $unit_data->id;
	$jinput = Factory::getApplication()->input;
	$unit_url = $jinput->get('unit','', 'int');					// Unit parameter exists on URL when ReadMore has been clicked

	$html = '';
    $attribute_html = self::draw_attribute_icons($attribute_array, $config_data);			
	if ($attribute_html != '')					// the array is not empty if no attributes are assigned so must test this way
		$html .= '<div class="rp_unit_icons">'.$attribute_html.'</div>';
	
// if this is a URL unit request, show the full description
// if not just show the intro and the read more link
	
	if ($unit_url == $unit_id)					// Show the full description
		{
		$description = self::splitReadMore($unit_data, true);		// Do resolve plugins in the read more text
		$html .= $description->introtext.$description->moretext;
		}
	else											// Show Read More button
		{
		$description = self::splitReadMore($unit_data, false);		// Do not resolve plugins in the read more text (sometimes, this matters)
		$html .= $description->introtext;
		if (!empty($description->moretext))
			{
			$link = Uri::getInstance()->toString();
			if (strstr($link,'?'))
				$link .= '&unit='.$unit_id;
			else
				$link .= '?unit='.$unit_id;
			$html .= HTMLHelper::link($link, Text::_('COM_RENTALOTPLUS_READ_MORE'), array('class' => 'readon'));
			}
		}
	
	return '<div class="rp_unit_desc">'.$html.'</div>';
}

//---------------------------------------------------------------------------------------------
// Load our front end style sheet and Javascript
// - if the css exists in <current_template>/com_rentalotplus/assets use that one
// - if not, use the default one in components/com_rentalotplus/assets
//
static function load_assets()
{
	static $load_assets_count;
	if (isset($load_assets_count))		// it's possible this gets called by the component and the plugin
		{
		LARP_trace::trace("load_assets already called so not loading");
		return;							// ... if already loaded, don't load again
		}
	else
		$load_assets_count = true;

// the date picker CSS is not in the base CSS because the back end needs it too
// load it before everything else, so that the active CSS file can change it (load_date_picker() doesn't add it again)

	$document = Factory::getDocument();
	$document->addStyleSheet(LARP_SITE_ASSETS_URL.'css/rp_datepicker.css?'.@filemtime(LARP_SITE_ASSETS_PATH.'css/rp_datepicker.css'));

// from version 19.00 we always load the base CSS first

	$css_filetime = @filemtime(LARP_SITE_ASSETS_PATH.'css/rentalotplus_base.css');
	if (!$css_filetime)
		$css_filetime = rand();
	$css_url = LARP_SITE_ASSETS_URL.'css/rentalotplus_base.css'.'?'.$css_filetime;
    $document->addStyleSheet($css_url);

// now the selected CSS

	$active_css_file = LARP_Util::get_config_value('active_css_file');
	if (($active_css_file != 'rentalotplus_base.css') && file_exists(LARP_SITE_ASSETS_PATH.'css/'.$active_css_file))
		{
		$css_filetime = @filemtime(LARP_SITE_ASSETS_PATH.'css/'.$active_css_file);
		if (!$css_filetime)
			$css_filetime = rand();
		$css_url = LARP_SITE_ASSETS_URL.'css/'.$active_css_file.'?'.$css_filetime;
		LARP_trace::trace("Loading $active_css_file");		
		$document->addStyleSheet($css_url);
		}

// load some config items onto the page for the Javascript

	$date_format_input = LARP_Util::get_config_value('date_format_input');
	$date_picker_size = LARP_Util::get_config_value('date_picker_size');
	$enquiry_url = LARP_Util::get_view_url('enquiry');
	$book_url = LARP_Util::get_view_url('book');
	$date_info = LARP_Util::get_date_info();
	$rp_click_depart = Text::_($date_info['click_depart'] ?? '' );
	$document->addScriptOptions('rp_idf', $date_format_input);
	$document->addScriptOptions('rp_dps', $date_picker_size);
	$document->addScriptOptions('rp_enq_url', $enquiry_url);
	$document->addScriptOptions('rp_book_url', $book_url);
$document->addScriptOptions('rp_click_depart', $rp_click_depart);
	$document->addScriptOptions('rp_booked', array('url' => '?option=com_rentalotplus&controller=check&task=ajax_booked_dates&format=raw&tmpl=component',
		'label' => Text::_('COM_RENTALOTPLUS_UNAVAILABLE')));
	Text::script('COM_RENTALOTPLUS_COOKIE_BLOCKED');

    HTMLHelper::_('jquery.framework');       // we need jQuery
	if (LARP_trace::tracing() || (!@file_exists(LARP_SITE_ASSETS_PATH.'js/rp_front.js')))
		$document->addScript(LARP_SITE_ASSETS_URL.'js/uncompressed-rp_front.js?'.filemtime(LARP_SITE_ASSETS_PATH.'js/uncompressed-rp_front.js'));	
	else
		$document->addScript(LARP_SITE_ASSETS_URL.'js/rp_front.js?'.filemtime(LARP_SITE_ASSETS_PATH.'js/rp_front.js'));	// new version after every change
}

// -------------------------------------------------------------------------------
// Get front end menu parameters
// The front end views can be called by a menu item
// Some can also be called directly by buttons or by the plugin
//
static function get_menu_params($viewname)
{
	$params = array();
	$app = Factory::getApplication();
	$menu_params = $app->getParams();
    if (!empty($menu_params))
		{
		$params['menu_call'] = true;
		$params['menu_unit_id'] = $menu_params->get('unit_id', '');
		$params['date_from'] = LARP_Util::resolve_start_date($menu_params->get('date_from',''));
		$params['date_to'] = LARP_Util::resolve_end_date($menu_params->get('date_to',''));
		$params['page_hdr'] = $menu_params->get('page_hdr', '');
		$params['top_text'] = $menu_params->get('top_text', '');
		$params['bottom_text'] = $menu_params->get('bottom_text', '');
		$params['image'] = $menu_params->get('image', '-1');
		$params['image_align'] = $menu_params->get('image_align', '');
		$params['search_panel'] = $menu_params->get('search_panel', 'yes');
		$params['pageclass_sfx'] = $menu_params->get('pageclass_sfx', '');
        LARP_trace::trace("$viewname view called with menu params: ".$params['date_from'].' - '.$params['date_to'].' unit_id ['.$params['menu_unit_id'].']');
		}
	else													// called from another view or the plugin
		{
        LARP_trace::trace("$viewname view called without menu params");
		$params['menu_call'] = false;
		$params['menu_unit_id'] = '0';
		$params['date_from'] = gmdate('Y-m-d');				// .. default to today
		$params['date_to'] = '3000-12-31';					// .. default to forever
		$params['page_hdr'] = '';
		$params['top_text'] = '';
		$params['bottom_text'] = '';
		$params['image'] = -1;
		$params['image_align'] = '';
		$params['search_panel'] = 'yes';
		$params['pageclass_sfx'] = '';
        LARP_trace::trace("$viewname view called without menu params: ".$params['date_from'].' - '.$params['date_to']);
		}

// if a view is called for a specific unit, update the user's context

	if (!empty($params['menu_unit_id']))
		{
		$new_context = array();
		$new_context['unit_id'] = $params['menu_unit_id'];
        LARP_trace::trace("get_menu_params calling set_context for unit_id [".$params['menu_unit_id'].']');
		LARP_Util::set_context($new_context);
		}

	return $params;
}		

// -------------------------------------------------------------------------------
// Draw the top part of a view
// Note that this leaves the <div class="rp_page"> open - it must be closed by calling draw_view_bottom()
//
static function draw_view_top($params)
{
	echo "\n".'<div class="rp_page'.$params['pageclass_sfx'].'">';

	if (!empty($params['page_hdr']))
		echo '<h2>'.$params['page_hdr'].'</h2>';

	if (!empty($params['top_text']))
		echo '<div class="rp_ttext">'.$params['top_text'].'</div>';
}

// -------------------------------------------------------------------------------
// Draw the bottom part of a view
//
static function draw_view_bottom($params)
{
	if (!empty($params['bottom_text']))		// this will also handle false (template not found)
		echo "\n".'<div class="rp_btext">'.$params['bottom_text'].'</div>';
	echo "\n</div>";						// end the <div class="rp_page">
}

}