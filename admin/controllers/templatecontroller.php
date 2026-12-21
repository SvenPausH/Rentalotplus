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

class RentalotplusControllerTemplate extends BaseController
{
var $app;

function __construct()
{
	parent::__construct();
	$this->registerTask('apply', 'save');
	$this->registerTask('edithtml', 'edit');
	$this->app = Factory::getApplication();
}

function display($cachable = false, $urlparams = false)
{
	$filter_category = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_category','filter_category',0,'int');
	if ($filter_category == 0)
		$filter_category = CONFIG_CATEGORY_TEMPLATE_USER.",".CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN.",".
			CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT.",".CONFIG_CATEGORY_TEMPLATE_TEXT_NO_MERGE.",".
        	CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE.",".CONFIG_CATEGORY_MY_BOOKING_TEMPLATE;
	$config_model = $this->getModel('config');
	$config_model->getTemplateList($filter_category);
	$view = $this->getView('template', 'html');
	$view->template_list = $config_model->template_list;
	$view->display();
}

function add()
{
	$config_model = $this->getModel('config');
	$data = $config_model->initData(0);
	$view = $this->getView('template', 'html');
	$view->template_data = $data;
	$view->editor = 'edit';
	$view->edit();
}

function edit()
{
	$config_model = $this->getModel('config');
	$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	$data = $config_model->getOne($id);
	if ($data === false)
		{												// an error has been enqueued
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=template');
		return;
		}
	$view = $this->getView('template','html');
	$view->template_data = $data;
	$view->editor = $this->input->get('task', '', 'STRING');					// 'edit' or 'edithtml'
	$view->edit();
}

function save()
{
	$this->checkToken();
	$task = $this->input->get('task', '', 'STRING');					// 'save' or 'apply'
	$config_model = $this->getModel('config');
	$stored = $config_model->saveConfig('template');
	if ($stored and ($task == 'save'))
		{
		$msg = Text::_('COM_RENTALOTPLUS_SAVED');
        $this->setRedirect(LARP_COMPONENT_LINK.'&controller=template', $msg);
		return;
		}

// apply or validation failed - send data back to the view (error msgs may be queued)

	$view = $this->getView('template','html');
	$view->template_data = $config_model->_data;
	$view->editor = $this->input->get('editor', '', 'STRING');					// 'edit' or 'edithtml'
	$view->edit();
}

function remove()
{
	$this->checkToken('get');
	$config_model = $this->getModel('config');
	if ($config_model->delete())
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_DELETED'), 'message');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=template');
}

function reset_search()
{
	$this->input->set('text_search', '');
	$this->input->set('filter_category', '0');
	$this->input->set('limitstart', 0);
	$this->display();
}

function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=template');
}

function cancellist()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=config');
}

}