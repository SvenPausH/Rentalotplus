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

class RentalotplusControllerReport extends BaseController
{
var $app;
var $config_model;

function __construct()
{
	parent::__construct();
	$this->app = Factory::getApplication();
	$this->config_model = $this->getmodel('config');
}

//-------------------------------------------------------------------------
// Handles all the reports
// - the 'function' variable must find a corresponding function in the report model and the report view
// - the view receives all the data items whether the specific report function needs them or not
//
function display($cachable = false, $urlparams = false)
{
$function = $this->input->get('function','report_menu', 'STRING');
    LARP_trace::trace("Report: $function");
	$allowed_reports = array('report_menu', 'financial_report', 'financial_bar', 'payments_due', 'schedule_report', 'booking_timeline',
		'leadsource_pie', 'leadsource_report', 'extra_bar', 'housekeeping', 'stats_chart');
	if (!in_array($function, $allowed_reports, true))
		{
		$this->app->enqueueMessage("Unknown report function ".htmlspecialchars($function), 'error');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=report');
		return;
		}
	$view = $this->getView('reports', 'html');
    if (!method_exists($view, $function))
        {
        $this->app->enqueueMessage("Unknown report function $function", 'error');
    	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=report');
        return;
        }
	$report_model = $this->getModel('report');
	$report_model->config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL);
    $unit_model = $this->getModel('unit');
    $unit_list = $unit_model->getUnitArray(Text::_('COM_RENTALOTPLUS_ALL_UNITS'));
	$unit_count = $unit_model->getUnitCount();
    $report_model->unit_count = $unit_count;
    $currency_model = $this->getModel('currency');
    $base_currency_row = $currency_model->getBaseCurrencyRow();
	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL);
    if ($function != 'report_menu')
        {
        $view->model_result  = $report_model->$function();
        $view->list_data     = $report_model->list_data;
        $view->chart_data    = $report_model->chart_data;
$view->total_data    = $report_model->total_data;
        $view->extras_columns = $report_model->extras_columns;
		$view->pagination    = $report_model->getPagination();
        $view->booking_count = $report_model->booking_count;
		$view->unit_list     = $unit_list;
		$view->base_currency_row = $base_currency_row;
    	$view->config_data   = $config_data;
        }
    $view->$function();
}

//-------------------------------------------------------------------------
// Export the financial report
//  - note that it's impossible to redirect after downloading an attachment but we are still on the financial report page
//
function financial_export()
{
	$report_model = $this->getModel('report');
	$report_model->config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL);
    $currency_model = $this->getModel('currency');
    $base_currency_row = $currency_model->getBaseCurrencyRow();
    $report_model->financial_report(false);                                                         // generate the data
    $report_model->financial_export($base_currency_row->code, $base_currency_row->currency_format); // export it
}

//-------------------------------------------------------------------------
// Export the schedule report
//  - note that it's impossible to redirect after downloading an attachment but we are still on the schedule report page
//
function schedule_export()
{
	$report_model = $this->getModel('report');
	$report_model->config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL);
    $report_model->schedule_report();                   // generate the data
    $report_model->schedule_export();                   // export it
}

function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=report');			// back to the report list
}
			
function reset_search()
{
    $admin_date_format_input = $this->config_model->getData('admin_date_format_input');
    $default_start = date('Y-m-d', strtotime('-6 month'));
    $default_start = LARP_Util::format_date($default_start, $admin_date_format_input);
    $default_end = date('Y-m-d', strtotime('+6 month'));
    $default_end = LARP_Util::format_date($default_end, $admin_date_format_input);
	$this->input->set('report_start_date', $default_start);
	$this->input->set('report_end_date', $default_end);
$this->input->set('report_filter_unit', '0');
$this->input->set('report_filter_enq', '2');
	$this->input->set('report_filter_enq_timeline', '0');
	$this->input->set('report_filter_guest', '1');
	$this->input->set('report_filter_notes', '0');
	$this->input->set('limitstart', 0);
	$this->display();
}

}