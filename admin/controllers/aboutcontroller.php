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

Class RentalotplusControllerAbout extends BaseController
{
var $app;

function __construct()
{
	parent::__construct();
	$this->app = Factory::getApplication();
}

function display($cachable = false, $urlparams = false)
{
	$config_model = $this->getModel('config');
	$config_data = $config_model->getAll();
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/env_check.php';
    $env_checker = new LARP_Env_check;
    $env_checker->environment_check($config_model, $config_data, 'about');
	$view = $this->getView('about', 'html');
	$view->display();
}

function cancel()
{
	$controller = $this->input->get('controller','booking', 'STRING');		// return to last controller
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller='.$controller);
}

function trace_on()
{
	$this->checkToken();
    if (LARP_trace::tracing())
    	LARP_trace::delete_trace_file();
   	$config_model = $this->getModel('config');
	$currency_model = $this->getModel('currency');
	LARP_trace::init_trace($config_model, $currency_model);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=about');
}

function trace_off()
{
	$this->checkToken();
	LARP_trace::delete_trace_file();
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=about');
}

}