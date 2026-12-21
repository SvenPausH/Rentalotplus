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

Class RentalotplusControllerConfig extends BaseController
{
var $app;

function __construct()
{
	parent::__construct();
	$this->registerTask('apply', 'save');
	$this->app = Factory::getApplication();
}

function display($cachable = false, $urlparams = false)
{
	$config_model = $this->getModel('config');
	$config_data = $config_model->getAll();
	if ($config_data === false)
		{										// an error has already been enqueued
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=config');
		return;
		}
	$view = $this->getView('config','html');

// get the required function and form_name

	$function = $this->input->get('function', '', 'STRING');
	$form_name = $this->input->get('form_name', '', 'STRING');

// if we don't have a function, display the config menu

	if ($function == '')
		{
		require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/env_check.php';
		$env_checker = new LARP_Env_check;
		$env_checker->environment_check($config_model, $config_data, 'config');
		$import_model = $this->getModel('import');
		$view->rentalot_free_status = $import_model->get_rentalot_free_status();
		$view->display();
		return;
		}

	if ($function == 'import_rentalot')
		{
		$import_model = $this->getModel('import');
		$view->mode = 1;
		$view->rentalot_free_details = $import_model->get_rentalot_free_status();
		$view->rentalot_plus_details = $import_model->get_rentalot_plus_status();
		}
	
// if we do have a function, call it

	$view->config_data = $config_data;
    $view->function = $function;
    $view->form_name = $form_name;
    $view->$function();
}

//--------------------------------------------------------
//
function save()
{
	$this->checkToken();
	$function = $this->input->get('function', '', 'STRING');
	$form_name = $this->input->get('form_name', '', 'STRING');
	if ($form_name == 'config_data_retention')
		LARP_admin::check_super_user();
	$task = $this->input->get('task', '', 'STRING');		    // Save or Save & Close
	$config_model = $this->getModel('config');
	$stored = $config_model->saveConfig($form_name);            // gets the post data and validates it

	if ($stored and ($task == 'save'))
		{
		$msg = Text::_('COM_RENTALOTPLUS_SAVED');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=config', $msg);
		return;
		}

// Either the user hit Save or there was a validation error

    $view = $this->getView('config','html');
    $view->config_data = $config_model->_data;              // the values entered by the user
    $view->function = $function;
    $view->form_name = $form_name;
    $view->$function();
}

//--------------------------------------------------------
// Run the import from Free Rentalot
//
function import_rentalot()
{
	$this->checkToken();
	$import_model = $this->getModel('import');
	$view = $this->getView('config','html');
	LARP_trace::trace("Config controller import_rentalot()");
	$yes = $this->input->get('yes', '', 'STRING');
	if ($yes == 'Yes OK')
		{
		if ($import_model->import_free_rentalot())
	        $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_COMPLETED'));
		$view->mode = 2;
		}
	else
		{
        $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_TYPE_YES_TO_PROCEED'), 'error');
		$view->mode = 1;
		}
	$view->rentalot_free_details = $import_model->get_rentalot_free_status();
	$view->rentalot_plus_details = $import_model->get_rentalot_plus_status();
	$view->import_rentalot();
}

//-------------------------------------------------------------------------------
// Send a test email to the admin address
//
function email_test()
{
	$this->checkToken();
	$config_model = $this->getModel('config');
	$config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL);
    	
// Set up the email_info array

    $body = Text::sprintf('COM_RENTALOTPLUS_TEST_EMAIL_TEXT',$this->app->get('sitename'));
	$email_info = array();
	$email_info['email_to'] = $config_data->email_to;
	$email_info['email_cc'] = $config_data->email_cc;
	$email_info['subject'] = $body;
	$email_info['body'] = $body;
	LARP_trace::trace("Sending test email to ".$config_data->email_to);
	$log_model = $this->getModel('log');
    $log_title = $email_info['subject'].' -> '.$email_info['email_to'];
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/email_helper.php';
    $return_message = '';
	if (LARP_email::sendEmail($email_info, $return_message))
		{
		$log_detail = $email_info['body'].'<br>['.Text::_('COM_RENTALOTPLUS_EMAIL_ACCEPTED').']';
		$log_model->create_new(LARP_LOG_ADMIN_EMAIL_OK, $log_title, $log_detail);
		}
	else
		{
		$log_detail = '<h4 class="lad_error_msg">'.$return_message.'</h4>'.$email_info['body'];
		$log_model->create_new(LARP_LOG_EMAIL_FAIL, $log_title, $log_detail);
		}
    $this->setRedirect(LARP_COMPONENT_LINK.'&controller=config&function=edit_form&form_name=config_general',$return_message);
}

//-------------------------------------------------------------------------------
// Speed test of the calendar query without and with the cache table (Konfiguration > Allgemein)
//
function calendar_speedtest()
{
	$this->checkToken();
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/cal_cache_helper.php';
	$date_format = (int) LARP_Util::get_config_value('date_format');
	if ($date_format < 1)
		$date_format = 1;
	$result = LARP_cal_cache::speedtest(constant("LARP_DATE_FORMAT_".$date_format));

	if (isset($result->error))
		{
		$this->app->enqueueMessage(htmlspecialchars($result->error, ENT_QUOTES), 'error');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=config&function=edit_form&form_name=config_general');
		return;
		}
	if (empty($result->units))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_CAL_CACHE_SPEEDTEST_NO_UNITS'), 'notice');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=config&function=edit_form&form_name=config_general');
		return;
		}

// Joomla shows messages with a restricted set of HTML tags (no tables), so one line per unit

	$ms = function ($value) { return ($value === null) ? '-' : number_format($value, 1, ',', '.').' ms'; };
	$lines = array('<strong>'.Text::_('COM_RENTALOTPLUS_CAL_CACHE_SPEEDTEST').'</strong>');
	foreach ($result->units as $line)
		{
		$name = htmlspecialchars($line->unit_name, ENT_QUOTES);
		if (($line->ms_direct === null) || ($result->enabled && ($line->ms_cache === null)))
			$lines[] = $name.': '.Text::_('COM_RENTALOTPLUS_CAL_CACHE_SPEEDTEST_FAILED');
		elseif (!$result->enabled)
			$lines[] = Text::sprintf('COM_RENTALOTPLUS_CAL_CACHE_SPEEDTEST_LINE_OFF', $name, $ms($line->ms_direct), $line->rows_direct);
		elseif ($line->ms_cache < $line->ms_direct)
			{
			$factor = ($line->ms_cache > 0) ? number_format($line->ms_direct / $line->ms_cache, 0, ',', '.') : '-';
			$lines[] = Text::sprintf('COM_RENTALOTPLUS_CAL_CACHE_SPEEDTEST_LINE', $name, $ms($line->ms_direct), $ms($line->ms_cache), $factor, $line->rows_direct);
			}
		else
			$lines[] = Text::sprintf('COM_RENTALOTPLUS_CAL_CACHE_SPEEDTEST_LINE_SLOW', $name, $ms($line->ms_direct), $ms($line->ms_cache), $line->rows_direct);
		if ($result->enabled && ($line->rows_cache !== null) && ($line->rows_cache != $line->rows_direct))
			$lines[] = Text::sprintf('COM_RENTALOTPLUS_CAL_CACHE_SPEEDTEST_DIFF', $line->rows_cache, $line->rows_direct);
		}
	if (!$result->enabled)
		$lines[] = Text::_('COM_RENTALOTPLUS_CAL_CACHE_SPEEDTEST_OFF');
	$html = implode('<br>', $lines);
	$this->app->enqueueMessage($html, 'message');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=config&function=edit_form&form_name=config_general');
}

//--------------------------------------------------------
// Multi-purpose Cancel option
//
function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=config');
}

}