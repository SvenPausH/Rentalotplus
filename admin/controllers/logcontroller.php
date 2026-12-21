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

class RentalotplusControllerLog extends BaseController
{

function display($cachable = false, $urlparams = false)
{
	$log_model = $this->getModel('log');
	$view = $this->getView('log', 'html');
	$view->log_list = $log_model->getList();
	$view->pagination = $log_model->getPagination();
	$view->display();
}

function edit()
{
	$log_model = $this->getModel('log');
	$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	$log_data = $log_model->getOne($id);
	if ($log_data === false)
		{												// an error has been enqueued
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=log');
		return;
		}
	$config_model = $this->getModel('config');
	$config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL);
	$view = $this->getView('log', 'html');
	$view->log_data = $log_data;
	$view->config_data = $config_data;
	$view->edit();
}

function remove()
{
	LARP_admin::check_super_user();
	$this->checkToken('get');
	$log_model = $this->getModel('log');
	$msg = '';
	if ($log_model->delete())
		$msg = Text::_('COM_RENTALOTPLUS_DELETED');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=log', $msg);
}

function run_now()
{
	$this->checkToken('get');
    LARP_trace::trace("Forcing notifier to run");
	$config_model = $this->getModel('config');
	$log_model = $this->getModel('log');
	$app = Factory::getApplication();
    $log_model->create_new(LARP_LOG_INFO, Text::_('COM_RENTALOTPLUS_NOTIFIER_MANUAL') );

    $notifier_enabled = $config_model->getData('notifier_enabled', 1);
    if (!$notifier_enabled)
        {
        LARP_trace::trace("Notifier run requested manually but the notifier is disabled by the notifier_enabled config item");
    	$log_model->create_new(LARP_LOG_INFO, Text::_('COM_RENTALOTPLUS_NOTIFIER_DISABLED_CONFIG') );
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=log');
        return;
        }
    
// reset last_hourly_check and last_daily_check - this will make the notifier run its daily processes

    $config_model->update('last_daily_check', 0);
    $config_model->update('last_hourly_check', 0);
    
// redirect back to the list - the new request will start the notifier
// the user will have to refresh the page to see the latest notifer logs

    $app->enqueueMessage(Text::_('COM_RENTALOTPLUS_REFRESH_LOG'), 'message');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=log');
}

function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=log');
}

function reset_search()
{
	$this->input->set('log_search', '');
	$this->input->set('limitstart', 0);
	$this->display();
}

//-------------------------------------------------------------------------------
// Redirects to the booking controller to convert a log entry to a booking
//
function convert()
{
	$id = $this->input->get('id', 0, 'int');
	$this->setRedirect(LARP_COMPONENT_LINK."&controller=booking&task=addFromLog&log_id=$id");	
}

}