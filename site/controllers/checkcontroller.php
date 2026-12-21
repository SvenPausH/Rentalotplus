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
use Joomla\CMS\Uri\Uri;

class RentalotplusControllerCheck extends BaseController
{

// -------------------------------------------------------------------------------
// Show the Check Availability Form
// - the form never submits any data (it uses Ajax)
//
function display($cachable = false, $urlparams = false)
{
	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
	$check_model = $this->getModel('check');
	$currency_model = $this->getModel('currency');
	$unit_model = $this->getModel('unit');
	$config_model = $this->getmodel('config_base');
	$extra_model = $this->getModel('extra');
	$attribute_model = $this->getModel('attribute');
	$voucher_model = $this->getModel('voucher');
	$config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_CLASSIC);		
	$voucher_count = $voucher_model->getActiveVoucherCount();

// Get the context and unit data

	$context = LARP_Util::get_context();
	$menu_params = LARP_view::get_menu_params('check');
	if (empty($menu_params['menu_unit_id']))
		{
		$unit_list = $unit_model->getUnitArray('', 1);
		$unit_id = $context['unit_id'];
		}
	else
		{
		$unit_list = array();		// called for a specific unit so do not show unit selector
		$unit_id = $menu_params['menu_unit_id'];
		}

	LARP_trace::trace("Check view for unit [$unit_id] and ".count($unit_list)." units");

	$unit_data = $unit_model->getOne($unit_id);
	if ($unit_data === false)
		{
		if ($unit_id == $menu_params['menu_unit_id'])	           // bad unit_id in menu item
			{
			LARP_trace::trace("Check view has unit_id [$unit_id] but unit not found. Redirecting to home page.");
			$this->setRedirect(Uri::root());
			}
		else                                                       // bad unit_id in context, probably from URL unit_id param
			{
			LARP_trace::trace("Check view called for unit [$unit_id] but unit not found. Resetting context and redirecting to same page.");
			LARP_Util::init_context();                    // reset the context
			$this->setRedirect(Uri::current());          // redirect back to the same page with no URL params
			}
		return;
		}

	$currency_list = $currency_model->getCurrencyArray(1);
	$current_currency_row = $currency_model->getCurrencyByCode($context['currency']);
	if ($current_currency_row == false)
		{
		LARP_Util::init_context();                    // reset the context
		$this->setRedirect(Uri::current());          // redirect back to the same page with no query
		return;
		}
	$extras_list = $extra_model->getOneBookingExtras(0, $current_currency_row->customer_rate, 1, $unit_id);

// Show the view

	$view = $this->getView('check', 'html');
	$view->unit_id = $unit_id;
	$view->unit_list = $unit_list;
	$view->unit_data = $unit_data;
	$view->config_data = $config_data;
	$view->extras_list = $extras_list;
	$view->currency_list = $currency_list;
	$view->current_currency_row = $current_currency_row;
	$response_message = '';
	$response_code = 0;
	$view->response_message = $response_message;
	$view->response_code = $response_code;
	$view->context = $context;
	$view->voucher_count = $voucher_count;
	$view->setModel($attribute_model);
	$view->display();
}

// -------------------------------------------------------------------------------
// Return availability in several different formats
//
function ajax_get_availability()
{
	$context = LARP_Util::get_context();
	$version = $this->input->get('version', '', 'STRING');
	$instance = $this->input->get('instance', '', 'STRING');
	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
	$currency_model = $this->getModel('currency');
	$config_model = $this->getmodel('config_base');
	$config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_SCHEDULE.','.CONFIG_CATEGORY_SELFBOOK.','.CONFIG_CATEGORY_CLASSIC);
	$check_model = $this->getModel('check');
	$backend_booking_model = $this->getModel('booking');
	$unit_model = $this->getModel('unit');
	$unit_count = $unit_model->getUnitCount(true);			// get count of published units
	$unit_data = $unit_model->getOne($context['unit_id']);
	$currency_list = $currency_model->getCurrencyArray(1);
	$current_currency_row = $currency_model->getCurrencyByCode($context['currency']);
	$currency_rate = $current_currency_row->customer_rate;
	$currency_symbol = $current_currency_row->symbol;
	$currency_format = $current_currency_row->currency_format;

// get the availability

	$price_rows = array();
	$availability_message = '';
	$context['check_version'] = $version;		// pass the check version through to validate_dates()
	$backend_booking_model->initData($config_data);
	$backend_booking_model->_data->voucher_code = $this->input->get('voucher_code', '', 'string');

	$availability_code = $check_model->get_availability($availability_message, $price_rows, $context, $current_currency_row,
		$config_data, $unit_data, $backend_booking_model);
	LARP_trace::trace("ajax_get_availability($version) for unit ".$context['unit_id']. ", code $availability_code, $availability_message");

	if (!empty($price_rows) && ($config_data->sb_show_price_detail) && ($version == 'detailed') )
		{
		if ($unit_count == 1)
			$heading = Text::_('COM_RENTALOTPLUS_PRICE_CALCULATION');
		else
			$heading = Text::sprintf('COM_RENTALOTPLUS_PRICING_DETAILS_FOR_X', $unit_data->unit_name);
		$detail_list = '<div class="rp_info_pop_hdr"><div class="rp_info_pop_close">&times;</div>'.$heading.'</div>';
		$detail_list .= '<div class="rp_info_pop_body">';
		$detail_list .= $backend_booking_model->base_price_detail($price_rows, $config_data->date_format, $currency_rate, $currency_symbol, $currency_format);
		$detail_list .= '</div>';
		}
	else
		$detail_list = '';
	
// make the response message

	switch ($version)
		{
		case 'detailed':
			if ($availability_code == GA_AVAILABLE)
				{
				$response = Text::_('COM_RENTALOTPLUS_PRICE').': '.$availability_message;
				if ($config_data->sb_show_price_detail)
					{
					$click_for_details = str_replace(' ', '&nbsp;', Text::_('COM_RENTALOTPLUS_CLICK_FOR_DETAILS'));
					$response .= ' <span class="rpj_toggle_pop">'.$click_for_details.'</span>';
					$response .= '<div id="rp_info_pop'.$instance.'" class="rp_info_pop">'.$detail_list.'</div>';
					}
				}
			else
				$response = '<div class="rp_error_large">'.$availability_message.'</div>';
			echo '<div class="rp_price rp_detailed_av_price" id="rp_detailed_av_price'.$instance.'">'.$response.'</div>';
			echo "\n".'<div class="rp_price rp_detailed_av_updating" id="rp_detailed_av_updating'.$instance.'">'.Text::_('COM_RENTALOTPLUS_UPDATING').'</div>';
			break;
		case 'daily':
			switch ($availability_code)
				{
				case GA_NOT_AVAILABLE:
					echo '<div class="rpd_check_no">'.$availability_message.'</div>';
					echo '<div class="rpd_js_msg_buttons">';
					if ($config_data->daily_enquiry_button)
						echo '<input type="submit" class="'.$config_data->button_class.' rp_enquire rpj_button" value="'.Text::_('COM_RENTALOTPLUS_ENQUIRE').'" data-page="enq">';
					break;
				case GA_AVAILABLE:
					$avail_message = '<div class="rpd_check_yes">'.Text::_('COM_RENTALOTPLUS_AVAILABLE');
					if ($config_data->avail_clickable == 1)			// yes and show prices
						$avail_message .= ': '.$availability_message;
					$avail_message .= '</div>';
					echo $avail_message;
					echo '<div class="rpd_js_msg_buttons">';
					if ($config_data->daily_book_button and $unit_data->bookable_online)
						echo '<input type="submit" class="'.$config_data->button_class.' rp_book rpj_button" value="'.Text::_('COM_RENTALOTPLUS_P_BOOK_NOW').'" data-page="book">';
					if ($config_data->daily_enquiry_button)
						echo '<input type="submit" class="'.$config_data->button_class.' rp_enquire rpj_button" value="'.Text::_('COM_RENTALOTPLUS_ENQUIRE').'" data-page="enq">';
					break;
				default:
					echo '<div class="rpd_check_error">'.$availability_message.'</div>';
					echo '<div class="rpd_js_msg_buttons">';
				}
			echo '<input type="button" class="'.$config_data->button_class.'" value="'.Text::_('COM_RENTALOTPLUS_CHANGE_DATES').'">';
			echo '</div>';
			break;
		}
}

// -------------------------------------------------------------------------------
// Booked date ranges of one unit for the date pickers (JSON, only dates, no personal data)
//
function ajax_booked_dates()
{
	$this->app->mimeType = 'application/json';
	$this->app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
	$unit_id = $this->input->get('unit_id', 0, 'int');
	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
	$unit_data = ($unit_id > 0) ? $this->getModel('unit')->getOne($unit_id) : false;
	if (empty($unit_data) || empty($unit_data->published))
		echo json_encode(array('success' => false, 'ranges' => array()));
	else
		echo json_encode(array('success' => true, 'ranges' => LARP_Util::get_booked_ranges($unit_id)));
	$this->app->close();
}

// -------------------------------------------------------------------------------
// Initiate incoming synchronisation tasks
// - this is requested from the front end without waiting for any response
//
function ajax_sync_in()
{
	LARP_trace::trace("ajax_sync_in received");
	ignore_user_abort(true);				// the browser request has a 1 second timeout, the import must still finish
	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
 	$sync_model = $this->getModel('sync');
    $sync_model->process_incoming_sync_tasks();
}

}