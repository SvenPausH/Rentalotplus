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
use Joomla\Utilities\ArrayHelper;

Class RentalotplusControllerExtra extends BaseController
{

function __construct()
{
	parent::__construct();
	$this->registerTask('apply', 'save');
}

function display($cachable = false, $urlparams = false)
{
	$currency_model = $this->getmodel('currency');
	$base_currency_row = $currency_model->getBaseCurrencyRow();
	$extra_model = $this->getModel('extra');
	$unit_model = $this->getModel('unit');
	$view = $this->getView('extra', 'html');
	$view->extra_list = $extra_model->getList();
	$view->unit_list = $unit_model->getUnitArray();
	$view->currency_symbol = $base_currency_row->symbol;
	$view->pagination = $extra_model->getPagination();
	$view->display();
}

function add()
{
	$extra_model = $this->getModel('extra');
	$view = $this->getView('extra', 'html');
	$view->extra_data = $extra_model->initData();
	$extra_model->initOrdering();
	$view->edit();
}

function edit()
{
	$extra_model = $this->getModel('extra');
	$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	$data = $extra_model->getOne($id);
	if ($data === false)
		{												// an error has been enqueued
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=extra');
		return;
		}
	$view = $this->getView('extra','html');
	$view->extra_data = $data;
	$view->edit();
}

function save()
{
	$this->checkToken();
	$task = $this->input->get('task', '', 'STRING');							// 'save' or 'apply'
	$extra_model = $this->getModel('extra');
	$stored = $extra_model->store();							// does validation and may enqueue error messages
	if ($stored && ($task == 'save'))
		{
		$msg = Text::_('COM_RENTALOTPLUS_SAVED');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=extra', $msg);
		return;
		}
	$view = $this->getView('extra','html');
	$view->extra_data = $extra_model->_data;
	$view->edit();
}

function remove()
{
	$this->checkToken('get');
	$extra_model = $this->getModel('extra');
	$msg = '';
	if ($extra_model->delete())
		$msg = Text::_('COM_RENTALOTPLUS_DELETED');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=extra', $msg);
}

function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=extra');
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
	$extra_model = $this->getModel('extra');
	$extra_model->publish(1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=extra');
}

function unpublish()
{
	$this->checkToken('get');
	$extra_model = $this->getModel('extra');
	$extra_model->publish(0);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=extra');
}

function orderup()
{
	$this->checkToken('get');
	$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	$extra_model = $this->getModel('extra');
	$extra_model->move($id, -1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=extra');
}

function orderdown()
{
	$this->checkToken('get');
	$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	$extra_model = $this->getModel('extra');
	$extra_model->move($id, 1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=extra');
}

function saveorder()
{
	$this->checkToken('get');
	$cid = $this->input->get( 'cid', array(), 'ARRAY' );
	$order = $this->input->get( 'order', array(),  'ARRAY' );
	$cid = ArrayHelper::toInteger($cid);
	$order = ArrayHelper::toInteger($order);
	$extra_model = $this->getModel('extra');
	$extra_model->saveorder($cid, $order);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=extra');
}
	
}