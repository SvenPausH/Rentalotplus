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
    $view->purchase_id = $config_model->get_tid();
	$view->display();
}

function save_about()
{
	LARP_admin::check_super_user();
	$this->checkToken();
    $purchase_id = $this->input->get('purchase_id', '', 'STRING');
    if (!empty($purchase_id) and strlen($purchase_id) != 32)
        {
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_PURCHASE_ID_32'), 'error');
        $view = $this->getView('about', 'html');
        $view->purchase_id = $purchase_id;
        $view->display();
        }
    else
        {
    	$config_model = $this->getModel('config');
        $config_model->save_tid($purchase_id);
		@unlink(JPATH_ROOT.'/administrator/components/com_rentalotplus/latest_version.xml');
    	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=about');
        }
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