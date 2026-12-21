<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 14 June 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;

Class RentalotplusControllerCurrency extends BaseController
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
	$currency_model = $this->getModel('currency');
	$base_currency = $currency_model->getBaseCurrencyCode();
	if ($base_currency === 'XXX')
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_MUST_SET_BASE_CURRENCY'), 'error');
	$currency_list = $currency_model->getList();
	$view = $this->getView('currency', 'html');
	$view->currency_list = $currency_list;
	$view->base_currency = $base_currency;
	$view->display();
}

function add()
{
	$currency_model = $this->getModel('currency');
	$currency_data = $currency_model->initData();
	$protect = false;
	$view = $this->getView('currency', 'html');
	$view->protect = $protect;
	$view->currency_data = $currency_data;
	$view->edit();
}

function edit()
{
	$currency_model = $this->getModel('currency');
	$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	$currency_data = $currency_model->getCurrencyById($id);
	if ($currency_data === false)
		{												// an error has been enqueued
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=currency');
		return;
		}
	$protect = $this->_protect($currency_data->code, $currency_data->id);	
	$view = $this->getView('currency','html');
	$view->currency_data = $currency_data;
	$view->protect = $protect;
	$view->edit();
}

function save()
{
	$this->checkToken();
	$task = $this->input->get('task', '', 'string');				// 'save' or 'apply'
	$currency_model = $this->getModel('currency');
	$stored = $currency_model->store();						// does validation and may enqueue error messages
	if ($stored && ($task == 'save'))
		{
		$msg = Text::_('COM_RENTALOTPLUS_SAVED');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=currency', $msg);
		return;
		}
	$protect = $this->_protect($currency_model->_data->code, $currency_model->_data->id);	
	$view = $this->getView('currency','html');
	$view->currency_data = $currency_model->_data;
	$view->protect = $protect;
	$view->edit();
}

function remove()
{
	$this->checkToken('get');
	$currency_model = $this->getModel('currency');
	$msg = '';
	if ($currency_model->delete())
		$msg = Text::_('COM_RENTALOTPLUS_CURRENCY_DELETED');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=currency', $msg);
}

function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=currency');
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
	$currency_model = $this->getModel('currency');
	$currency_model->publish(1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=currency');
}

function unpublish()
{
	$this->checkToken('get');
	$currency_model = $this->getModel('currency');
	$currency_model->publish(0);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=currency');
}

//-------------------------------------------------------------------------------------
// update rate for one currency and return to it
//
function update_rate()
{
	$this->checkToken();
	$config_model = $this->getmodel('config');
    $openexchangerates_app_id = $config_model->getData('openexchangerates_app_id');
	$id = $this->input->get('id', 0, 'int');
	$currency_model = $this->getModel('currency');
    $ret = $currency_model->updateRates($openexchangerates_app_id, $id);
	if ($ret != 0)
		$this->app->enqueueMessage($currency_model->error_message, 'error');
	$currency_data = $currency_model->getCurrencyById($id);
	$protect = $this->_protect($currency_model->_data->code, $currency_model->_data->id);
	$view = $this->getView('currency','html');
	$view->currency_data = $currency_model->_data;
	$view->protect = $protect;
	$view->edit();
}

//-------------------------------------------------------------------------------------
// update rates for all currencies and return to the list
//
function update_all_rates()
{
	$this->checkToken('get');
	$config_model = $this->getmodel('config');
    $openexchangerates_app_id = $config_model->getData('openexchangerates_app_id');
	$currency_model = $this->getModel('currency');    
    $ret = $currency_model->updateRates($openexchangerates_app_id);
	if ($ret == 0)
        {
        $msg = Text::_('COM_RENTALOTPLUS_NOTIFIER_RATE_UPDATE_OK');
		$this->app->enqueueMessage($msg, 'message');
        }
    else
		$this->app->enqueueMessage($currency_model->error_message, 'error');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=currency');
}

//-------------------------------------------------------------------------------------
// Show the exchange rate configuration page
//
function configure()
{
   	$config_model = $this->getModel('config');
    $openexchangerates_app_id = $config_model->getData('openexchangerates_app_id');
	$view = $this->getView('currency', 'html');
	$view->openexchangerates_app_id = $openexchangerates_app_id;
	$view->configure();
}

//-------------------------------------------------------------------------------
// Save the exchange rate configuration
//
function apply_config()
{
	$this->checkToken();
	$openexchangerates_app_id = $this->input->get('openexchangerates_app_id', '', 'string');
   	$config_model = $this->getModel('config');
    $stored = $config_model->update('openexchangerates_app_id', $openexchangerates_app_id);
	if ($stored)
        $this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_SAVED'), 'message');
   	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=currency');
}

//-------------------------------------------------------------------------------------
// Establishes whether a currency code can be changed
//
function _protect($code, $id)
{
	if (empty($code) || empty($id))
		return false;
	$booking_model = $this->getModel('booking');
	$count_bookings = $booking_model->currencyExists($code);
	if ($count_bookings > 0)
        {
   		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_BOOKINGS_EXIST_CURRENCY'), 'notice');
		return true;
        }
	else
		return false;
}

}