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

Class RentalotplusControllerAttribute extends BaseController
{

function __construct()
{
	parent::__construct();
	$this->registerTask('apply', 'save');
}

function display($cachable = false, $urlparams = false)
{
	$attribute_model = $this->getModel('attribute');
	$attribute_list = $attribute_model->getList();
	$pagination = $attribute_model->getPagination();
	$view = $this->getView('attribute', 'html');
	$view->attribute_list = $attribute_list;
	$view->pagination = $pagination;
	$view->display();
}

function add()
{
	$attribute_model = $this->getModel('attribute');
	$data = $attribute_model->initData();
	$view = $this->getView('attribute', 'html');
	$view->attribute_data = $data;
	$view->edit();
}

function edit()
{
	$attribute_model = $this->getModel('attribute');
	$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	$data = $attribute_model->getOne($id);
	if ($data === false)
		{												// an error has been enqueued
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=attribute');
		return;
		}
	$view = $this->getView('attribute','html');
	$view->attribute_data = $data;
	$view->edit();
}

function save()
{
	$this->checkToken();
	$task = $this->input->get('task', '', 'STRING');					// 'save' or 'apply'
	$attribute_model = $this->getModel('attribute');
	$stored = $attribute_model->store();							// does validation and may enqueue error messages
	if ($stored && ($task == 'save'))
		{
		$msg = Text::_('COM_RENTALOTPLUS_SAVED');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=attribute', $msg);
		return;
		}
	$view = $this->getView('attribute','html');
	$view->attribute_data = $attribute_model->_data;
	$view->edit();
}

function remove()
{
	$this->checkToken('get');
	$attribute_model = $this->getModel('attribute');
	$msg = '';
	if ($attribute_model->delete())
		$msg = Text::_('COM_RENTALOTPLUS_DELETED');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=attribute', $msg);
}

function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=attribute');
}

function cancellist()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=config');
}

function reset_search()
{
	$this->input->set('filter_state', '');
	$this->input->set('limitstart', 0);
	$this->display();
}

function publish()
{
	$this->checkToken('get');
	$attribute_model = $this->getModel('attribute');
	$attribute_model->publish(1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=attribute');
}

function unpublish()
{
	$this->checkToken('get');
	$attribute_model = $this->getModel('attribute');
	$attribute_model->publish(0);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=attribute');
}

function searchable()
{
	$this->checkToken('get');
	$attribute_model = $this->getModel('attribute');
	$attribute_model->searchable(1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=attribute');
}

function unsearchable()
{
	$this->checkToken('get');
	$attribute_model = $this->getModel('attribute');
	$attribute_model->searchable(0);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=attribute');
}

}