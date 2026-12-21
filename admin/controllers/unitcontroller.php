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

class RentalotplusControllerUnit extends BaseController
{
var $unit_model;

function __construct()
{
	parent::__construct();
	$this->registerTask('apply', 'save');
	$this->unit_model = $this->getModel('unit');
}

function display($cachable = false, $urlparams = false)
{
	$attribute_model = $this->getModel('attribute');
	$view = $this->getView('unit', 'html');
	$view->setModel($attribute_model, false);
	$view->unit_list = $this->unit_model->getList();
	$view->pagination = $this->unit_model->getPagination();
	$view->display();
}

function add()
{
	$unit_data = $this->unit_model->initData();
	$this->unit_model->initOrdering();
	$attribute_model = $this->getModel('attribute');
	$unit_attributes = $attribute_model->getAllUnitAttributes();
	$view = $this->getView('unit', 'html');
	$view->unit_data = $unit_data;
	$view->unit_attributes = $unit_attributes;
	$view->edit();
}

function edit()
{
	$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	if (empty($id))
        $id = $this->input->get('id', 0, 'int');
	$unit_data = $this->unit_model->getOne($id);
	if ($unit_data === false)
		{												// an error has been enqueued
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=unit');
		return;
		}
	$attribute_model = $this->getModel('attribute');
	$unit_attributes = $attribute_model->getOneUnitAttributes($id);
	$view = $this->getView('unit','html');
	$view->unit_data = $unit_data;
	$view->unit_attributes = $unit_attributes;
	$view->edit();
}

function save()
{
	$this->checkToken();
	$task = $this->input->get('task', '', 'STRING');						// 'save' or 'apply'
	$this->unit_model->getPostData();								// get the post data except for the unit attributes
LARP_trace::trace("Unit post data: ".print_r($this->unit_model->_data,true));
	$attribute_model = $this->getModel('attribute');
	$stored = $this->unit_model->store();							// does validation and may enqueue error messages
	if ($stored)
		{
		$attribute_model->storeAttributes($this->unit_model->_data->id, $this->unit_model->_data->_attributes);
		if ($task == 'save')
			{
			$msg = Text::_('COM_RENTALOTPLUS_SAVED');
			$this->setRedirect(LARP_COMPONENT_LINK.'&controller=unit', $msg);
			return;
			}
		}

// apply or validation failed - send data back to the view (error msgs may be queued)

	$view = $this->getView('unit','html');
	$view->unit_data = $this->unit_model->_data;
	$view->unit_attributes = $attribute_model->getOneUnitAttributes($this->unit_model->_data->id);
	$view->edit();
}

function copy()					// make a copy of one unit and edit it
{
	$cid = $this->input->get('cid', array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	$unit_data = $this->unit_model->getOne($id);
	if ($unit_data === false)
		{												// an error has been enqueued
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=unit');			// redirect back to list
		return;
		}
	$attribute_model = $this->getModel('attribute');
	$unit_attributes = $attribute_model->getAllUnitAttributes();
	$view = $this->getView('unit','html');
	$unit_data->id = 0;									// force creation of a new record
	$unit_data->unit_name = Text::_('COM_RENTALOTPLUS_COPY').': '.$unit_data->unit_name;
	$view->unit_data = $unit_data;
	$view->unit_attributes = $unit_attributes;
	$view->edit();
}

function remove()
{
	$this->checkToken('get');
	$msg = '';
	if ($this->unit_model->delete())
		$msg = Text::_('COM_RENTALOTPLUS_DELETED');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=unit', $msg);
}

function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=unit');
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
	$this->unit_model->publish(1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=unit');
}

function unpublish()
{
	$this->checkToken('get');
	$this->unit_model->publish(0);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=unit');
}

function orderup()
{
	$this->checkToken('get');
	$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	$this->unit_model->move($id, -1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=unit');
}

function orderdown()
{
	$this->checkToken('get');
	$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	$this->unit_model->move($id, 1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=unit');
}

function saveorder()
{
	$this->checkToken('get');
	$cid = $this->input->get( 'cid', array(), 'ARRAY' );
	$order = $this->input->get( 'order', array(), 'ARRAY' );
	$cid = ArrayHelper::toInteger($cid);
	$order = ArrayHelper::toInteger($order);
	$this->unit_model->saveorder($cid, $order);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=unit');
}

function up_picker()
{
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/unit_picker.php';
	LARP_upick::unit_picker();
}

}