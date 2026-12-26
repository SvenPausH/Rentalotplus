<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 26 December 2026
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Language\Text;

// Tourist tax rules

Class RentalotplusControllerTtax extends BaseController
{

function __construct()
{
	parent::__construct();
	$this->registerTask('apply', 'save');
}

function display($cachable = false, $urlparams = false)
{
	$view = $this->getView('ttax', 'html');
	$view->rules = $this->getModel('ttax')->getList();
	$view->unit_list = $this->getModel('unit')->getUnitArray();
	$view->ttax_basis = LARP_Util::get_config_value('ttax_basis');
	$view->display();
}

function add()
{
	$view = $this->getView('ttax', 'html');
	$view->rule = $this->getModel('ttax')->initData();
	$view->edit();
}

function edit()
{
	$ids = $this->input->get('cid', array(0), 'ARRAY');
	$rule = $this->getModel('ttax')->getOne((int) reset($ids));
	if ($rule === false)
		{												// an error has been enqueued
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=ttax');
		return;
		}
	$view = $this->getView('ttax', 'html');
	$view->rule = $rule;
	$view->edit();
}

function save()
{
	$this->checkToken();
	$model = $this->getModel('ttax');
	if ($model->store())								// validates and may enqueue error messages
		{
		$link = LARP_COMPONENT_LINK.'&controller=ttax';
		if ($this->input->get('task', '', 'STRING') == 'apply')
			$link .= '&task=edit&cid[]='.$model->_data->id;
		$this->setRedirect($link, Text::_('COM_RENTALOTPLUS_SAVED'));
		return;
		}
	$view = $this->getView('ttax', 'html');
	$view->rule = $model->_data;						// the values entered by the user
	$view->edit();
}

function remove()
{
	$this->checkToken();
	$msg = $this->getModel('ttax')->delete($this->input->get('cid', array(), 'ARRAY')) ? Text::_('COM_RENTALOTPLUS_DELETED') : '';
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=ttax', $msg);
}

function publish()
{
	$this->checkToken();
	$this->getModel('ttax')->publish($this->input->get('cid', array(), 'ARRAY'), 1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=ttax');
}

function unpublish()
{
	$this->checkToken();
	$this->getModel('ttax')->publish($this->input->get('cid', array(), 'ARRAY'), 0);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=ttax');
}

function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=ttax');
}

function cancellist()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=config');
}

}
