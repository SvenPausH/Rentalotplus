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

class RentalotplusControllerUsearch extends BaseController
{

function __construct()
{
	parent::__construct();
	$this->registerTask('search', 'display');
	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
}

// -------------------------------------------------------------------------------
// Show the Search View
//
function display($cachable = false, $urlparams = false)
{
	$config_model = $this->getModel('config_base');
	$unit_model = $this->getModel('unit');
	$attribute_model = $this->getModel('attribute');
	$usearch_model = $this->getModel('usearch');
	$currency_model = $this->getModel('currency');
	$check_model = $this->getModel('check');
	$backend_booking_model = $this->getModel('booking');
	$config_data = $config_model->getData(CONFIG_CATEGORY_CLASSIC);
	$errormessage = '';
	$context = LARP_Util::get_context();
	$task = $this->input->get('task', '', 'string'); 
	$params = LARP_view::get_menu_params('usearch');
	$search_panel = $params['search_panel'];
	LARP_trace::trace("Usearch display() task=[$task], search_panel=[$search_panel]");

// if no search panel, empty the context to get all units

	if ($search_panel == 'no')
		{
        LARP_trace::trace("Usearch display() resetting context");
		$new_context = array();
		$new_context['attributes'] = array();
		$new_context['max_people'] = '';
		$new_context['datefrom_yyyy_mm_dd'] = '';
		$new_context['dateto_yyyy_mm_dd'] = '';
		$context = LARP_Util::set_context($new_context);
		}

// check the context

    $usearch_model->check_data($context, $errormessage);

// get the currency row for the user's selected currency

	$current_currency_row = $currency_model->getCurrencyByCode($context['currency']);
	if ($current_currency_row == false)
		{
		LARP_Util::init_context();                    // reset the context
		$this->setRedirect(Uri::current());          // redirect back to the same page with no query
		return;
		}
	$currency_list = $currency_model->getCurrencyArray(1);
    
// search for matching units - if there were errrors in the context, all units will be selected

	$unit_list = $usearch_model->getList($context, $config_data);

// Show the view

	$view = $this->getView('usearch', 'html');
	$view->setModel($unit_model, true);
	$view->setModel($config_model);
	$view->setModel($attribute_model);
	$view->setModel($backend_booking_model);
	$view->setModel($check_model);
	$view->all_attributes = $attribute_model->getAllUnitAttributes(true);		// get published searchable attributes
	$view->unit_list = $unit_list;
	$view->currency_list = $currency_list;
	$view->context = $context;
	$view->errormessage = $errormessage;
	$view->current_currency_row = $current_currency_row;
	$view->display();
}

// -------------------------------------------------------------------------------
// Show the _Readmore view
//
function showmore()
{
	$config_model = $this->getModel('config_base');
	$unit_model = $this->getModel('unit');
	$attribute_model = $this->getModel('attribute');
	$config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_CLASSIC);		

// the Read More button uses the special URL parameter "unit"

	$unit_id = $this->input->get('unit',  '0', 'STRING');		
	$unit_data = $unit_model->getOne($unit_id);
	if ($unit_data === false)
		{
		LARP_trace::trace("Unit $unit_id not found while trying to show readmore data. Redirecting to home page.");
		$this->setRedirect(Uri::root());
		return;
		}
    $unit_attributes = $attribute_model->getOneUnitAttributes($unit_id);

// update the user's context		

	$context = array();
	$context['unit_id'] = $unit_id;
	$context = LARP_Util::set_context($context);
        
// show the Read More view

	$view = $this->getView('_readmore', 'html');
	$view->unit_data = $unit_data;
	$view->unit_attributes = $unit_attributes;
	$view->config_data = $config_data;
	$view->unit_id = $unit_id;
	$view->display();
}

// -------------------------------------------------------------------------------
// Send the availability string back to the plugin
//
function ajax_search()
{
	LARP_trace::trace("USEARCH CONTROLLER ajax_search()");
	$config_model = $this->getModel('config_base');
	$usearch_model = $this->getModel('usearch');

// set the context in the search model and get the response

	$context = LARP_Util::get_context();
	$response_message = '';
	$response_code = $usearch_model->check_data($context, $response_message);
	if ($response_code == GA_DATE_ERROR)
		{
		LARP_trace::trace("USEARCH ajax_search() responding with error: $response_message");
		echo '<div class="rp_error_large">'.$response_message.'</div>';
		return;
		}

// input is valid so search

	$config_data = $config_model->getData(CONFIG_CATEGORY_CLASSIC);
	$unit_list = $usearch_model->getList($context, $config_data);

// if no units found return the error, which will be shown on the plugin form

	if (count($unit_list) == 0)
		{
		LARP_trace::trace("USEARCH ajax_search() responding with no results found");
		echo '<div class="rp_error_large">'.Text::_('COM_RENTALOTPLUS_SEARCH_RESULT_NOT_FOUND').'</div>';
		return;
		}
		
// if units were found we want the front end to redirect to the search view
// to avoid an ugly url, try to find a menu item for the search view

	$path = LARP_Util::get_view_url('usearch');
	LARP_trace::trace("USEARCH ajax_search() redirecting to [$path]");		
	echo $path;
}

}