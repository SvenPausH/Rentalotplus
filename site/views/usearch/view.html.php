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

class RentalotplusViewUsearch extends HtmlView
{
function display($tpl = null)
{
	$config_model = $this->getModel('config_base');
	$params = LARP_view::get_menu_params('usearch');
	LARP_view::draw_view_top($params);
	LARP_trace::trace("Search view with search panel ".$params['search_panel']);

	$config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_SCHEDULE.','.CONFIG_CATEGORY_SELFBOOK.','.CONFIG_CATEGORY_CLASSIC);
			
// Get the other models we need

	$unit_model = $this->getModel('unit');
	$attribute_model = $this->getModel('attribute');
    $check_model = $this->getModel('check');
    $backend_booking_model = $this->getModel('booking');
	$num_units = count($this->unit_list);

// build the search panel if required

	if (strcasecmp($params['search_panel'], 'yes') == 0)
		{
		echo '<div class="rp_form_wrapper rps_panel">';
		echo '<form id="rp_search_form">'; 
		echo '<input type="hidden" name="attrib[0]" value="0">';   // see LARP_Util::update_context_from_inputs()
		if ( ($config_data->usearch_show_price == 1) && (count($this->currency_list) > 1) )
			{
			echo '<div class="rps_currency rpj_selectors">';
			echo LARP_view::make_list('currency', $this->context['currency'], $this->currency_list, '', true);
			echo '</div>';
			}
		if (!empty($config_data->usearch_panel_title))
			echo '<h3>'.$config_data->usearch_panel_title.'</h3>';
		echo '<div class="rps_panel_inner">';
		echo LARP_view::draw_dates($config_data, $this->context, '', $class = 'rps_panel_field');
		echo '<div class="rps_panel_field rp_sv_max_people">';
		echo '<label for="max_people">'.Text::_('COM_RENTALOTPLUS_NUMBER_OF_PEOPLE').'</label>';
		$sleeps = ($this->context['max_people'] > 0) ? $this->context['max_people'] : '';
		echo LARP_view::make_number_field('max_people', $sleeps, 0, 999);
		echo '</div>';
		echo '<div class="rps_panel_field">';
		echo '<label>&nbsp;</label>';
		echo '<input id="rp_search_button" type="submit" value="'.Text::_('COM_RENTALOTPLUS_SEARCH').'" class="rps_button rpj_btn_search">';
		echo '</div>';
		echo '</div>';	// class="rps_panel_inner"

// Error message from the controller or the Javascript

		echo '<div id="rp_search_response" class="rps_response" ><div class="rp_error_large">'.$this->errormessage.'</div></div>';

// Attributes, if any
		
		if (count($this->all_attributes) > 0)
			{
			echo '<div class="rps_attribs">';
			foreach ($this->all_attributes as $id => $attribute)
				{
				echo '<div class="rps_attrib">';		// to keep labels and checkboxes together
				$field_name = 'attrib['.$id.']';
				if (isset($this->context['attributes'][$id]))
					$value = 1;
				else
					$value = 0;
				echo LARP_view::make_checkbox($field_name, $value, $attribute['aname']);
				echo '</div>';
				}
			echo "</div>";			// class="rps_attribs"
			}
					
		echo '</form>';
		echo '</div>';		// class="rps_panel"
		}

// If no units, we're done

	if ($num_units == 0)
		{
		LARP_view::draw_view_bottom($params);
		return;
		}

// Display the units
	
	foreach ($this->unit_list as $row)
		{
		$unit_data = $unit_model->getOne($row->unit_id);
		$unit_attributes = $attribute_model->getOneUnitAttributes($row->unit_id);
		$price = '';
		if (($config_data->usearch_show_price == 1) && ($this->errormessage == '')
	        && (isset($this->context['datefrom_entered'])) && (isset($this->context['dateto_entered'])))
			{
			$response_message = '';		
			$price_rows = array();
			$context = $this->context;
			$context['unit_id'] = $row->unit_id;	// we want a price for this specific unit, not the user's context unit
			$backend_booking_model->initData($config_data);
			$response_code = $check_model->get_availability($response_message, $price_rows, $context, $this->current_currency_row, $config_data, $unit_data, $backend_booking_model);
			if ($response_code == GA_AVAILABLE)
				$price = $response_message;
			}
		echo LARP_view::draw_UnitHeading($config_data, $unit_data, $unit_attributes, $price);
		echo LARP_view::draw_UnitDescription($unit_data, array(), null);       // don't draw the attribute icons here so no need for icon width
		if (!$unit_data->bookable_online)
			$book_button = false;
		else
			$book_button = $config_data->usearch_book_button;
		echo LARP_view::draw_buttons(false, $config_data->usearch_enq_button, $book_button, $unit_data->id);
		}

	LARP_view::draw_view_bottom($params);
}

}