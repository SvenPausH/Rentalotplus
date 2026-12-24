<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;

Class RentalotplusControllerPrice extends BaseController
{
var $app;
var $config_model;
var $price_model;

function __construct()
{
	parent::__construct();
	$this->registerTask('apply', 'save');
	$this->registerTask('apply_new', 'save_new');
	$this->registerTask('apply_all', 'save_all');
	$this->registerTask('apply_clone', 'save_clone');
	$this->price_model = $this->getModel('price');
	$this->config_model = $this->getmodel('config');
	$this->app = Factory::getApplication();
}

//-------------------------------------------------------------------------------
// show the list of prices
//
function display($cachable = false, $urlparams = false)
{
	$unit_model = $this->getModel('unit');
	$view = $this->getView('price', 'html');
	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL);
	$view->price_list = $this->price_model->getList($config_data);
    $view->total_number = $this->price_model->total_number;
    $view->table_count = $this->price_model->getCount();
	$view->pagination = $this->price_model->getPagination();
	$view->unit_list = $unit_model->getUnitArray(Text::_('COM_RENTALOTPLUS_ALL_UNITS'));
	$view->config_data = $config_data;
	$view->display();
}

//-------------------------------------------------------------------------------
// show the new prices page
//
function add()
{
	$new_price_data = LARP_admin::get_form_data('price_new','details');		// get or initialise form data
	$filter_unit = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_unit','filter_unit',0,'int');
	$new_price_data->target_unit_id = $filter_unit; 	// if filtered on a specific unit, use that as the default
	$view = $this->getView('price', 'html');
	$view->new_price_data = $new_price_data;
	$view->price_ranges = $this->price_model->get_price_ranges();
	$view->new_prices();
}

//-------------------------------------------------------------------------------
// Preview new prices
//
function preview_new()
{
	$this->checkToken();
	$new_price_data = LARP_admin::get_form_data('price_new','details');		// get form data
	$valid = $this->price_model->validate_new_price_data($new_price_data);
	if ($valid)
		{
		$new_prices = $this->price_model->generate_new_prices($new_price_data);
		$valid = $this->price_model->check_for_overlaps($new_prices);
		if ($valid)
			{
			$count = count($new_prices);
			$unit_model = $this->getModel('unit');
			$unit_list = $unit_model->getUnitArray();
			$unit_name = $unit_list[$new_price_data->target_unit_id];
			$message = Text::sprintf('COM_RENTALOTPLUS_X_PRICES_FOR_X', $count, $unit_name);
			$this->app->enqueueMessage($message, 'message');
			}
		}
	else
		$new_prices = array();
	$view = $this->getView('price', 'html');
	$view->new_price_data = $new_price_data;
	$view->new_prices = $new_prices;
	$view->price_ranges = $this->price_model->get_price_ranges();
	$view->new_prices();
}

//-------------------------------------------------------------------------------
// save new prices
//
function save_new()
{
	$this->checkToken();
	$new_price_data = LARP_admin::get_form_data('price_new','details');		// get the form data
	$valid = $this->price_model->validate_new_price_data($new_price_data);
	if (!$valid)
		{
		$view = $this->getView('price', 'html');
		$view->new_price_data = $new_price_data;
		$view->price_ranges = $this->price_model->get_price_ranges();
		$view->new_prices();
		return;
		}
	$new_prices = $this->price_model->generate_new_prices($new_price_data);
	$valid = $this->price_model->check_for_overlaps($new_prices);
	if (!$valid)
		{
		$view = $this->getView('price', 'html');
		$view->new_price_data = $new_price_data;
		$view->new_prices = $new_prices;
		$view->price_ranges = $this->price_model->get_price_ranges();
		$view->new_prices();
		return;
		}
	$stored = $this->price_model->save_new_prices($new_price_data, $new_prices);
	$task = $this->input->get('task', '', 'STRING');					
	if ($stored and ($task == 'save_new'))
		{
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=price');
		return;
		}
	$this->add();
}

//-------------------------------------------------------------------------------
// show the page for editing a single price
//
function edit()
{
	$cid = $this->input->get('cid', array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	$price_data = $this->price_model->getOne($id);
	$view = $this->getView('price','html');
	$view->price_data = $price_data;
	$view->price_ranges = $this->price_model->get_price_ranges($price_data->id ?? 0);
	$view->edit();
}

//-------------------------------------------------------------------------------
// save a single price
//
function save()
{
	$this->checkToken();
$price_data = LARP_admin::get_form_data('price','details');
	if (!LARP_Util::tariffs_in_use())			// no tariffs: leave the tariff columns alone
		{
		unset($price_data->advertised_price_1);
		unset($price_data->advertised_price_2);
		}
	$valid = $this->price_model->check($price_data);
	if (!$valid)
		{
		$view = $this->getView('price','html');
		$view->price_data = $price_data;
		$view->price_ranges = $this->price_model->get_price_ranges($price_data->id ?? 0);
		$view->edit();
		return;
		}
	$stored = $this->price_model->store($price_data);
	$task = $this->input->get('task', '', 'STRING');					
	if ($stored and ($task == 'save'))
		{
		$msg = Text::_('COM_RENTALOTPLUS_SAVED');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=price', $msg);
		return;
		}
	$view = $this->getView('price','html');
	$view->price_data = $price_data;
	$view->price_ranges = $this->price_model->get_price_ranges($price_data->id ?? 0);
	$view->edit();
}

//-------------------------------------------------------------------------------
// show the "edit all" page
//
function edit_all()
{
	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL);
	$price_list = $this->price_model->getAll($config_data);
	$view = $this->getView('price', 'html');
	$view->price_list = $price_list;
    $view->total_number = $this->price_model->total_number;
	$view->config_data = $config_data;
    $view->edit_all();
}

//-------------------------------------------------------------------------------
// save the "edit all" page
//
function save_all()
{
	$this->checkToken();
	$task = $this->input->get('task', '', 'STRING');					
    $stored = $this->price_model->save_all();
    
// if there was a validation error, retrieve the prices and copy the user's prices over them for re-display

    if ($stored === false)
        {
        $config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL);
    	$price_list = $this->price_model->getAll($config_data);
    	$prices = $this->input->get( 'price', array(), 'ARRAY' );
$prices_1 = $this->input->get( 'price1', array(), 'ARRAY' );
        $prices_2 = $this->input->get( 'price2', array(), 'ARRAY' );
        $comments = $this->input->get( 'comment', array(), 'ARRAY' );
        foreach ($price_list as $row)
            {
            $row->advertised_price = $prices[$row->id];
            if (isset($prices_1[$row->id]))
                $row->advertised_price_1 = $prices_1[$row->id];
            if (isset($prices_2[$row->id]))
                $row->advertised_price_2 = $prices_2[$row->id];
            if (isset($comments[$row->id]))
                $row->comment = $comments[$row->id];
            }
        $view = $this->getView('price', 'html');
        $view->price_list = $price_list;
        $view->total_number = $this->price_model->total_number;
        $view->config_data = $config_data;
        $view->edit_all();
        return;
        }
        
// if save, go back to the main price list

	if ($task == 'save_all')
		{
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=price');
		return;
		}
        
// if apply, stay on the edit all page

    $this->edit_all();
}

//-------------------------------------------------------------------------------
// show the clone prices page
//
function clone_price()
{
	$clone_data = LARP_admin::get_form_data('price_clone','details');		// get or initialise form data
	$filter_unit = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_unit','filter_unit',0,'int');
	$clone_data->source_unit_id = $filter_unit; 	// if filtered on a specific unit, use that as the default source unit
	$clone_data->target_unit_id = $filter_unit; 	// .. and target unit
	$view = $this->getView('price', 'html');
	$view->admin_date_format_input = $this->config_model->getData('admin_date_format_input');
	$view->clone_data = $clone_data;
	$view->clone_prices();
}

//-------------------------------------------------------------------------------
// Preview clone prices
//
function preview_clone()
{
	$this->checkToken();
	$clone_data = LARP_admin::get_form_data('price_clone','details');		// get the form data
	$valid = $this->price_model->validate_clone_price_data($clone_data);
	if ($valid)
		{
		$currency_model = $this->getmodel('currency');
		$base_currency_row = $currency_model->getBaseCurrencyRow();
		$precision = $base_currency_row->precision;
		$new_prices = $this->price_model->generate_clone_prices($clone_data, $precision);
		$valid = $this->price_model->check_for_overlaps($new_prices);
		if ($valid)
			{
			$count = count($new_prices);
			$unit_model = $this->getModel('unit');
			$unit_list = $unit_model->getUnitArray();
			$unit_name = $unit_list[$clone_data->target_unit_id];
			$message = Text::sprintf('COM_RENTALOTPLUS_X_PRICES_FOR_X', $count, $unit_name);
			$this->app->enqueueMessage($message, 'message');
			}
		}
	else
		$new_prices = array();
	$view = $this->getView('price', 'html');
	$view->clone_data = $clone_data;
	$view->new_prices = $new_prices;
	$view->clone_prices();
}

//-------------------------------------------------------------------------------
// save clone prices
//
function save_clone()
{
	$this->checkToken();
	$clone_data = LARP_admin::get_form_data('price_clone','details');		// get the form data
	$valid = $this->price_model->validate_clone_price_data($clone_data);
	if (!$valid)
		{
		$view = $this->getView('price', 'html');
		$view->clone_data = $clone_data;
		$view->new_prices = array();
		$view->clone_prices();
		return;
		}
	$currency_model = $this->getmodel('currency');
	$base_currency_row = $currency_model->getBaseCurrencyRow();
	$precision = $base_currency_row->precision;
	$new_prices = $this->price_model->generate_clone_prices($clone_data, $precision);
	$valid = $this->price_model->check_for_overlaps($new_prices);
	if (!$valid)
		{
		$view = $this->getView('price', 'html');
		$view->clone_data = $clone_data;
		$view->new_prices = $new_prices;
		$view->clone_prices();
		return;
		}
	$stored = $this->price_model->save_new_prices($clone_data, $new_prices);
	$task = $this->input->get('task', '', 'STRING');					
	if ($stored and ($task == 'save_clone'))
		{
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=price');
		return;
		}
	$view = $this->getView('price', 'html');
	$view->clone_data = $clone_data;
	$view->clone_prices();
}

//-------------------------------------------------------------------------------
// delete prices
//
function remove()
{
	$this->checkToken('get');
	$msg = '';
	if ($this->price_model->delete())
		$msg = Text::_('COM_RENTALOTPLUS_DELETED');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=price', $msg);
}

function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=price');
}

function reset_search()
{
    $admin_date_format_input = $this->config_model->getData('admin_date_format_input');
    $one_week_ago = date('Y-m-d', strtotime('-1 week'));
    $one_week_ago = LARP_Util::format_date($one_week_ago, $admin_date_format_input);
    $one_year_future = date('Y-m-d', strtotime('+1 year'));
    $one_year_future = LARP_Util::format_date($one_year_future, $admin_date_format_input);
	$this->input->set('price_filter_start_date', $one_week_ago);
	$this->input->set('price_filter_end_date', $one_year_future);
	$this->input->set('filter_state', '');
	$this->input->set('filter_unit', '0');
	$this->input->set('limitstart', 0);
	$this->display();
}

function publish()
{
	$this->checkToken('get');
	$this->price_model->publish(1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=price');
}

function unpublish()
{
	$this->checkToken('get');
	$this->price_model->publish(0);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=price');
}

function discount()
{
	$this->checkToken('get');
	$this->price_model->discount(1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=price');
}

function undiscount()
{
	$this->checkToken('get');
	$this->price_model->discount(0);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=price');
}

function export_csv()
{
	$this->checkToken('get');
	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL);
	$ret = $this->price_model->export_csv($config_data);
	exit;
}

//-------------------------------------------------------------------------------
// Check the selected period (and unit) for days without a price, then show the price list again
//
function check_gaps()
{
	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL);
	$unit_model = $this->getModel('unit');
	$this->price_model->check_gaps($config_data, $unit_model->getUnitArray());
	$this->display();
}

//-------------------------------------------------------------------------------
// Price report: the prices of the selected period as seasons (a new season whenever a price changes)
//
function price_report()
{
	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL);
	$unit_model = $this->getModel('unit');
	$unit_list = $unit_model->getUnitArray();
	$seasons = $this->price_model->get_seasons($config_data, $unit_list);
	$view = $this->getView('price', 'html');
	$view->seasons = ($seasons === false) ? array() : $seasons;
	$view->unit_list = $unit_model->getUnitArray(Text::_('COM_RENTALOTPLUS_ALL_UNITS'));
	$view->config_data = $config_data;
	$view->price_report();
}

//-------------------------------------------------------------------------------
// Show the page to select the price import file
//
function import_csv()
{	
	$view = $this->getView('price', 'html');
	$view->filter_imp_date = LARP_admin::getPersistentFilterState('filter_imp_date',10,'int');		// default is YYYY-MM-DD
	$view->filter_imp_currency = LARP_admin::getPersistentFilterState('filter_imp_currency',0,'int');
	$view->import();
}

//-------------------------------------------------------------------------------
// Validate the import file
//
function check_csv()
{	
	$this->checkToken();
	$unit_model = $this->getModel('unit');
	$unit_list = $unit_model->getUnitArray();
	$import_data = $this->price_model->check_csv($unit_list);
	if ($import_data === false)
		{
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=price&task=import_csv');
		return;
		}
	$view = $this->getView('price', 'html');
	$view->file_data = $import_data;
	$view->unit_list = $unit_list;
	$view->importconfirm();
}

//-------------------------------------------------------------------------------
// Upload the import file
//
function upload_csv()
{
	$this->checkToken();
	$this->price_model->upload_csv();						// The model enqueues any messages
	$this->app->setUserState(LARP_COMPONENT."import", '');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=price');
}

}