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

Class RentalotplusControllerEnquiry extends BaseController
{

function __construct()
{
	parent::__construct();
	$this->registerTask('apply', 'save');
	$this->registerTask('convertenq','convert');
}

// -------------------------------------------------------------------------------
function display($cachable = false, $urlparams = false)
{
	$unit_model = $this->getModel('unit');
	$unit_list = $unit_model->getUnitArray(Text::_('COM_RENTALOTPLUS_ALL_UNITS'));
	$leadsource_model = $this->getModel('leadsource');
	$leadsource_list = $leadsource_model->getLeadsourceArray('all', Text::_('COM_RENTALOTPLUS_ALL_SOURCES'));
	$enq_model = $this->getModel('enquiry');
	$year_list = $enq_model->getYearArray(Text::_('COM_RENTALOTPLUS_ALL_YEARS'));
	$enquiry_list = $enq_model->getList();
	$pagination = $enq_model->getPagination();
	$view = $this->getView('enquiry', 'html');
	$view->unit_list = $unit_list;
	$view->enquiry_list = $enquiry_list;
	$view->pagination = $pagination;
	$view->year_list = $year_list;
	$view->leadsource_list = $leadsource_list;
	$view->display();
}

function edit()
{
	$unit_model = $this->getModel('unit');
	$unit_list = $unit_model->getUnitArray(Text::_('COM_RENTALOTPLUS_ALL_UNITS'));
	$leadsource_model = $this->getModel('leadsource');
	$leadsource_list = $leadsource_model->getLeadsourceArray('all', Text::_('JNONE'));
   	$config_model = $this->getModel('config');
	$config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_ENQUIRY);		
	$enq_model = $this->getModel('enquiry');
	$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
    if ($id == 0)
    	$id = $this->input->get('id', 0, 'int');
	$data = $enq_model->getOne($id);
	if ($data === false)
		{												// an error has been enqueued
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=enquiry');
		return;
		}
	$view = $this->getView('enquiry','html');
	$view->enquiry_data = $data;
	$view->unit_list = $unit_list;
	$view->leadsource_list = $leadsource_list;
    $view->config_data = $config_data;
	$view->extras_text = $this->getModel('extra')->describeEnquiryQuantities($data->extras ?? '');
	$view->edit();
}

function save()
{
	$this->checkToken();
	$task = $this->input->get('task', '', 'STRING');					// 'save' or 'apply'
	$id = $this->input->get('id', 0, 'int');
	$comments = $this->input->get('comments', '', 'STRING');    
	$enq_model = $this->getModel('enquiry');
	$stored = $enq_model->update($id, $comments);
	if ($stored and ($task == 'save'))
		{
		$msg = Text::_('COM_RENTALOTPLUS_SAVED');
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=enquiry', $msg);
		return;
		}
    $this->edit();
}

function remove()
{
	$this->checkToken('get');
	$enquiry_model = $this->getModel('enquiry');
	$msg = '';
	if ($enquiry_model->delete())
		$msg = Text::_('COM_RENTALOTPLUS_DELETED');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=enquiry', $msg);
}

function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=enquiry');
}

function reset_search()
{
	$this->input->set('search', '');
	$this->input->set('filter_e_state', '-1');
	$this->input->set('filter_leadsource', '0');
	$this->input->set('filter_unit', '0');
	$this->input->set('filter_enq_year', '0');
	$this->input->set('filter_order', 'DATE_ENQUIRED');
	$this->input->set('filter_order_Dir', 'DESC');
	$this->input->set('limitstart', 0);
	$this->display();
}

//-------------------------------------------------------------------------------
// Takes the first in the selected list of enquiries and sends it to the booking controller as a new booking
// If Task = convertenq, then it has been called from within a specific Enquiry
//
function convert()
{
	$task = $this->input->get('task', 0, 'STRING');
	if ($task == 'convert')
		{
		$cid = $this->input->get('cid', array(0 => 0), 'ARRAY');
		$id = (int) $cid[0];
		$enq_model = $this->getModel('enquiry');
		$enq_data = $enq_model->getOne($id);
		if (!empty($enq_data->booking_id))
			{
			$msg = Text::_('COM_RENTALOTPLUS_ERROR_NO_CONVERT');
			$this->setRedirect(LARP_COMPONENT_LINK.'&controller=enquiry', $msg);
			return;
			}
		}		
	if ($task == 'convertenq')
		$id = $this->input->get('id', 0, 'int');
	$this->setRedirect(LARP_COMPONENT_LINK."&controller=booking&task=addFromEnq&enq_id=$id");	
}

function action()
{
	$this->checkToken('get');
	$enquiry_model = $this->getModel('enquiry');
	$enquiry_model->action(1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=enquiry');
}

function unaction()
{
	$this->checkToken('get');
	$enquiry_model = $this->getModel('enquiry');
	$enquiry_model->action(0);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=enquiry');
}
	
}