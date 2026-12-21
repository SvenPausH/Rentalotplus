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

Class RentalotplusControllerLeadSource extends BaseController
{

function __construct()
{
	parent::__construct();
	$this->registerTask('apply', 'save');
}

function display($cachable = false, $urlparams = false)
{
	$leadsource_model = $this->getModel('leadsource');
	$view = $this->getView('leadsource', 'html');
	$view->leadsource_list = $leadsource_model->getList();
	$view->pagination = $leadsource_model->getPagination();
	$view->display();
}

function add()
{
	$leadsource_model = $this->getModel('leadsource');
	$view = $this->getView('leadsource', 'html');
	$view->leadsource_data = $leadsource_model->initData();
	$view->edit();
}

function edit()
{
	$leadsource_model = $this->getModel('leadsource');
	$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	$data = $leadsource_model->getOne($id);
	if ($data === false)
		{												// an error has been enqueued
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=leadsource');
		return;
		}
	$view = $this->getView('leadsource','html');
	$view->leadsource_data = $data;
	$view->edit();
}

function save()
{
	$this->checkToken();
	$task = $this->input->get('task', '', 'STRING');					// 'save' or 'apply'
	$leadsource_model = $this->getModel('leadsource');
	$stored = $leadsource_model->store();							// does validation and may enqueue error messages
	if ($stored and ($task == 'save'))
		{
		$msg = Text::_('COM_RENTALOTPLUS_SAVED');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=leadsource', $msg);
		return;
		}
	$view = $this->getView('leadsource','html');
	$view->leadsource_data = $leadsource_model->_data;
	$view->edit();
}

function remove()
{
	$this->checkToken('get');
	$leadsource_model = $this->getModel('leadsource');
	$msg = '';
	if ($leadsource_model->delete() == true)
		$msg = Text::_('COM_RENTALOTPLUS_DELETED');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=leadsource', $msg);
}

function publish()
{
	$this->checkToken('get');
	$leadsource_model = $this->getModel('leadsource');
	$leadsource_model->publish(1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=leadsource');
}

function unpublish()
{
	$this->checkToken('get');
	$leadsource_model = $this->getModel('leadsource');
	$leadsource_model->publish(0);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=leadsource');
}
	
function reset_search()
{
	$this->input->set('filter_state', '');
	$this->input->set('limitstart', 0);
	$this->display();
}

function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=leadsource');
}

function cancellist()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=config');
}

}