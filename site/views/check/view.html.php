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

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/date_pickers.php';

class RentalotplusViewCheck extends HtmlView
{
function display($tpl = null)
{
	$params = LARP_view::get_menu_params('check');
	LARP_view::draw_view_top($params);	
	LARP_trace::trace("Check view for unit ".$this->unit_id.' - '.$this->unit_data->unit_name.' + unit_list: '.count($this->unit_list));

// Show the Unit Description above the form?

	if ($this->config_data->check_show_description == 'a')
		echo $this->DrawUnitDescription();

	echo "\n".'<div class="rp_form_wrapper rp_check_wrapper rpj_check_avail" data-inst="" >';

// in this view we draw the unit and currency selectors inside the form wrapper

	echo LARP_view::draw_selectors($this->unit_list, $this->currency_list, $this->config_data->front_unit_name);
	
	if ($this->config_data->sb_show_subtitle)
		{
		$subtitle = str_replace(' ','&nbsp;',Text::_('COM_RENTALOTPLUS_CHECK_AVAILABILITY'));	// no wrap
		echo '<h3>'.$subtitle.'</h3>';
		}
		
	echo '<div class="rp_after_selectors"></div>';

	echo LARP_view::draw_dates($this->config_data, $this->context);

// the price details are replaced by the Javascript
// we add this <div> to make the right amount of space

	echo "\n".'<div class="rp_line" id="rp_detailed_availability"><div class="rp_price"></div></div>';
		
// draw the enquire and book buttons	

	$book_button = $this->config_data->check_book_button;
	if (!$this->unit_data->bookable_online)
		$book_button = false;
	echo LARP_view::draw_buttons(false, $this->config_data->check_enquiry_button, $book_button);

	echo '</div>';		// class="rp_form_wrapper"

// Show the Unit Description below the form?

	if ($this->config_data->check_show_description == 'b')
		echo $this->DrawUnitDescription();

// show extras, if required

	if ($this->config_data->check_show_extras)
		echo LARP_view::draw_extras($this->extras_list, $this->current_currency_row->currency_format, $this->current_currency_row->symbol, $this->config_data);
	
	LARP_view::draw_view_bottom($params);
}

//----------------------------------------------------------------------
// Draws the Unit Description including the Attributes
//
function DrawUnitDescription()
{
	$attribute_model = $this->getModel('attribute');
	$attributes = $attribute_model->getOneUnitAttributes($this->unit_data->id);
	return LARP_view::draw_UnitDescription($this->unit_data, $attributes, $this->config_data);
}

}