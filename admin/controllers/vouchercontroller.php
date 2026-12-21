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

class RentalotplusControllerVoucher extends BaseController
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
	$voucher_model = $this->getModel('voucher');
	$config_model = $this->getmodel('config');
	$view = $this->getView('voucher', 'html');
	$view->voucher_list = $voucher_model->getList();
	$view->year_list = $voucher_model->getYearArray(Text::_('COM_RENTALOTPLUS_ALL_YEARS'));
	$view->pagination = $voucher_model->getPagination();
	$view->currency_symbol = $base_currency_row->symbol;
	$view->currency_format = $base_currency_row->currency_format;
	$view->config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL);
	$view->display();
}

function add()
{
	$voucher_model = $this->getModel('voucher');
	$config_model = $this->getmodel('config');
	$view = $this->getView('voucher', 'html');
	$view->voucher_data = $voucher_model->initData();
	$view->bookings = 0;
	$view->config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL);
	$view->edit();
}

function edit()
{
	$voucher_model = $this->getModel('voucher');
	$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	$voucher_data = $voucher_model->getOne($id);
	if ($voucher_data === false)
		{												// an error has been enqueued
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=voucher');
		return;
		}
	$config_model = $this->getmodel('config');
	$view = $this->getView('voucher','html');
	$view->voucher_data = $voucher_data;
	$view->bookings = $voucher_model->getBookingCount($voucher_data->booking_ids);
	$view->config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL);
	$view->edit();
}

function save()
{
	$this->checkToken();
	$task = $this->input->get('task', '', 'STRING');							// 'save' or 'apply'
	$config_model = $this->getmodel('config');
	$config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL);
	$voucher_model = $this->getModel('voucher');
	$voucher_model->getPostData($config_data);
	$stored = $voucher_model->store();							// does validation and may enqueue error messages
	if ($stored and ($task == 'save'))
		{
		$msg = Text::_('COM_RENTALOTPLUS_SAVED');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=voucher', $msg);
		return;
		}
	$view = $this->getView('voucher','html');
	$view->voucher_data = $voucher_model->_data;
	$view->bookings = $voucher_model->getBookingCount($voucher_model->_data->booking_ids);
	$view->config_data = $config_data;
	$view->edit();
}

function remove()
{
	$this->checkToken('get');
	$voucher_model = $this->getModel('voucher');
	$msg = '';
	if ($voucher_model->delete())
		$msg = Text::_('COM_RENTALOTPLUS_DELETED');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=voucher', $msg);
}

function publish()
{
	$this->checkToken('get');
	$voucher_model = $this->getModel('voucher');
	$voucher_model->publish(1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=voucher');
}

function unpublish()
{
	$this->checkToken('get');
	$voucher_model = $this->getModel('voucher');
	$voucher_model->publish(0);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=voucher');
}
	
function reset_search()
{
	$this->input->set('filter_v_state', '');
	$this->input->set('filter_v_active', '');
	$this->input->set('filter_voucher_year', '0');
	$this->input->set('limitstart', 0);
	$this->display();
}

function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=voucher');
}

function cancellist()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=config');
}

}