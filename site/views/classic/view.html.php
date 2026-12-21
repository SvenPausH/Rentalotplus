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

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/view_classic_helper.php';

class RentalotplusViewClassic extends HtmlView
{
function display($tpl = null)
{
	$params = LARP_view::get_menu_params('classic');
	LARP_view::draw_view_top($params);
	LARP_trace::trace("Classic view for unit ".$this->unit_data->id.' - '.$this->unit_data->unit_name);

	echo LARP_view::draw_selectors($this->unit_list, $this->currency_list, $this->config_data->front_unit_name);
	echo '<div class="rp_after_selectors"></div>';

// Show the Unit Description above the table?

	if ($this->config_data->classic_show_description == 'a')
		echo $this->DrawUnitDescription();
		
// get the classic availability data

	$classic_model = $this->getModel('classic');
	$items = $classic_model->getData($this->unit_data->id, $params['date_from'], $params['date_to'], 
		$this->config_data->date_format, $this->config_data->week_numbers, $this->current_currency_row->customer_rate, $this->config_data->day_offset);
	
	if ($items === false)
		{
		LARP_view::draw_view_bottom($params);
		return;				// Database error has been echoed
		}

// draw the classic availability table

	if ($this->config_data->avail_show_subtitle == 1)
		echo '<h3>'.Text::_('COM_RENTALOTPLUS_AVAILABILITY').'</h3>';

	if (count($items) == 0)
		echo '<p>'.Text::_('COM_RENTALOTPLUS_NO_PRICE_UNIT').' ('.$params['date_from'].' - '.$params['date_to'].')</p>';
	else
		echo LARP_classic_view::draw_classic_table($items, $this->config_data, $this->current_currency_row, $this->unit_data->id);
		
// draw the enquire and book buttons	

	$book_button = $this->config_data->classic_book_button;
	if (!$this->unit_data->bookable_online)
		$book_button = false;
	echo LARP_view::draw_buttons(false, $this->config_data->classic_enquiry_button, $book_button, $this->unit_data->id);

// show extras, if required

	if ($this->config_data->check_show_extras)
		echo LARP_view::draw_extras($this->extras_list, $this->current_currency_row->currency_format, $this->current_currency_row->symbol, $this->config_data);
	
// Show the Unit Description below the table?

	if ($this->config_data->classic_show_description == 'b')
		echo $this->DrawUnitDescription();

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