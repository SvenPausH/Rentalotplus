<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Sven (fork of original by Chris)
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

//--------------------------------------------------------
// Multi-purpose Cancel option
//
function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=config');
}

}