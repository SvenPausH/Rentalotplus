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

Class RentalotplusControllerCountry extends BaseController
{

function __construct()
{
	parent::__construct();
	$this->registerTask('apply', 'save');
}

function display($cachable = false, $urlparams = false)
{
	$country_model = $this->getModel('country');
	$country_list = $country_model->getList();
	$pagination = $country_model->getPagination();
	$view = $this->getView('country', 'html');
	$view->country_list = $country_list;
	$view->pagination = $pagination;
	$view->display();
}

function add()
{
	$country_model = $this->getModel('country');
	$data = $country_model->initData();
	$view = $this->getView('country', 'html');
	$view->country_data = $data;
	$view->edit();
}

function edit()
{
	$country_model = $this->getModel('country');
	$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	$data = $country_model->getOne($id);
	if ($data === false)
		{												// an error has been enqueued
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=country');
		return;
		}
	$view = $this->getView('country','html');
	$view->country_data = $data;
	$view->edit();
}

function save()
{
	$this->checkToken();
	$task = $this->input->get('task', '', 'STRING');					// 'save' or 'apply'
	$country_model = $this->getModel('country');
	$stored = $country_model->store();							// does validation and may enqueue error messages
	if ($stored and ($task == 'save'))
		{
		$msg = Text::_('COM_RENTALOTPLUS_SAVED');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=country', $msg);
		return;
		}
	$view = $this->getView('country','html');
	$view->country_data = $country_model->_data;
	$view->edit();
}

function remove()
{
	$this->checkToken();
	$country_model = $this->getModel('country');
	$msg = '';
	if ($country_model->delete() == true)
		$msg = Text::_('COM_RENTALOTPLUS_DELETED');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=country', $msg);
}

function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=country');
}

function reset_search()
{
	$this->input->set('filter_state', '');
	$this->input->set('country_search', '');
	$this->input->set('limitstart', 0);
	$this->display();
}

function cancellist()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=config');
}

function publish()
{
	$this->checkToken('get');
	$country_model = $this->getModel('country');
	$country_model->publish(1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=country');
}

function unpublish()
{
	$this->checkToken('get');
	$country_model = $this->getModel('country');
	$country_model->publish(0);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=country');
}
	
}