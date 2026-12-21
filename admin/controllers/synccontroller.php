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

Class RentalotplusControllerSync extends BaseController
{
var $app;
var $config_model;
var $unit_model;
var $sync_model;

function __construct()
{
	parent::__construct();
	$this->registerTask('export_preview', 'edit');
	$this->registerTask('import_preview', 'edit');
	$this->registerTask('import_now', 'edit');
	$this->registerTask('apply', 'save');
	$this->registerTask('new_ical_import', 'add');
	$this->registerTask('new_ical_export', 'add');
	$this->registerTask('new_carddav', 'add');
	$this->registerTask('carddav_preview', 'edit');
	$this->app = Factory::getApplication();
   	$this->config_model = $this->getModel('config');
    $this->unit_model = $this->getModel('unit');
	$this->sync_model = $this->getModel('sync');
}

function display($cachable = false, $urlparams = false)
{
	$this->sync_model = $this->getModel('sync');
	$sync_list = $this->sync_model->getFilteredList();
	$view = $this->getView('sync', 'html');
	$view->sync_list = $sync_list;
    $view->unit_list = $this->unit_model->getUnitArray();
	$view->display();
}

function add()
{
	$sync_object = $this->sync_model->initData();
	$task = $this->input->get('task', '', 'STRING');
    switch ($task)
        {
        case 'new_ical_import': $sync_object->type = LARP_SYNC_ICAL_IMPORT; break;
        case 'new_ical_export': $sync_object->type = LARP_SYNC_ICAL_EXPORT; break;
        case 'new_carddav':
            $sync_object->type = LARP_SYNC_CARDDAV;
            $sync_object->state = STATE_BOOKINGS;			// reserved + booked + completed
            if (isset($sync_object->carddav_user))
                $sync_object->carddav_user = RentalotplusModelSync::make_carddav_user();
            break;
        }
	$view = $this->getView('sync', 'html');
	$view->sync_object = $sync_object;
	$view->task = $task;
	$view->edit();
}

function edit()
{
	$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	if (empty($id))
        $id = $this->input->get('id', 0, 'int');
	$task = $this->input->get('task', '', 'STRING');
	$sync_object = $this->sync_model->getOne($id);
	if ($sync_object === false)
		{												// an error has been enqueued
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=sync');
		return;
		}
	$view = $this->getView('sync','html');
	$view->sync_object = $sync_object;
    $view->unit_list = $this->unit_model->getUnitArray();
    $view->task = $task;
    if ($task == 'export_preview')
        {
        $booking_model = $this->getModel('booking');
        $view->booking_list = $booking_model->get_sync_export_list($sync_object, $sync_object->unit_list);
        }
    if ($task == 'carddav_preview')
        $view->contact_list = $this->sync_model->get_carddav_contacts($sync_object);
    if ($task == 'import_preview')
        $view->booking_list = $this->get_import_preview($sync_object);
    if ($task == 'import_now')
		{
        $view->booking_list = $this->do_import_now($sync_object);
		$sync_object = $this->sync_model->getOne($id);				// re-read it to get the latest runtime
		$view->sync_object = $sync_object;
		}
	$view->edit();
}

function save()
{
	$this->checkToken();
	$task = $this->input->get('task', '', 'STRING');				// 'save' or 'apply'
	$this->sync_model->getPostData();								// get the post data except for the unit attributes
	$stored = $this->sync_model->store();							// does validation and may enqueue error messages
	$new_password = $stored ? $this->sync_model->generated_password : '';
	if ($stored && ($task == 'save') && ($new_password == ''))
        {
        $msg = Text::_('COM_RENTALOTPLUS_SAVED');
        $this->setRedirect(LARP_COMPONENT_LINK.'&controller=sync', $msg);
        return;
        }

// apply or validation failed - send data back to the view (error msgs may be queued)

// a new CardDAV address book always comes back to the edit page, so the generated password can be shown
	$view = $this->getView('sync','html');
    $view->task = $task;
	$view->sync_object = $this->sync_model->_data;
	$view->new_password = $new_password;
	if ($new_password != '')
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_CARDDAV_PASSWORD_CREATED'), 'warning');
	$view->edit();
}

//-------------------------------------------------------------------------------
// Generate a new password for a CardDAV address book
// The old password stops working at once, so all devices need the new one
//
function carddav_new_password()
{
	$this->checkToken();
	$id = $this->input->get('id', 0, 'int');
	$sync_object = $this->sync_model->getOne($id);
	if (($sync_object === false) || ($sync_object->type != LARP_SYNC_CARDDAV))
		{
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=sync');
		return;
		}
	$password = $this->sync_model->new_carddav_password($id);
	$view = $this->getView('sync','html');
    $view->task = 'edit';
	$view->sync_object = $sync_object;
	if ($password !== false)
		{
		$view->new_password = $password;
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_CARDDAV_PASSWORD_CREATED'), 'warning');
		}
	$view->edit();
}

function copy()					// make a copy of one sync task and edit it
{
	$cid = $this->input->get('cid', array(0 => 0), 'ARRAY');
	$id = (int) $cid[0];
	$task = $this->input->get('task', '', 'STRING');
	$sync_object = $this->sync_model->getOne($id);
	if ($sync_object === false)
		{												// an error has been enqueued
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=sync');		// redirect back to list
		return;
		}
	$view = $this->getView('sync','html');
    $view->task = $task;
	$sync_object->id = 0;									// force creation of a new record
	$sync_object->sync_name = Text::_('COM_RENTALOTPLUS_COPY').': '.$sync_object->sync_name;
	if ($sync_object->type == LARP_SYNC_CARDDAV)			// a copy gets its own login
		{
		$sync_object->carddav_user = RentalotplusModelSync::make_carddav_user();
		$sync_object->carddav_password = '';
		}
	$view->sync_object = $sync_object;
	$view->edit();
}

//-------------------------------------------------------------------------------
// Show a preview of data that would be imported by an import sync object
// Returns an array of bookings, or an error message
// - at the moment the only import sync object is iCal
//
function get_import_preview($sync_object)
{
	$this->checkToken();
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/sync_ical_in.php';
    $ical = new LARP_ical_in($sync_object);
    if ($ical->ical_import_preview())
        {
        $this->app->enqueueMessage($ical->import_summary, 'message');    // success - show the summary
        return $ical->bookings;                                          // and return the array of bookings
        }
    else
        {
        $this->app->enqueueMessage($ical->error_message, 'error');      // fail - show the error
        return array();                                                 // and return an empty array
        }     
}

//-------------------------------------------------------------------------------
// Import now
// - at the moment the only import sync object is iCal
//
function do_import_now($sync_object)
{ 
	$this->checkToken();
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/sync_ical_in.php';
    $ical = new LARP_ical_in($sync_object);
    if ($ical->ical_import())
        {
        $this->app->enqueueMessage($ical->import_summary, 'message');    // success - show the summary
		$this->sync_model->update_time($sync_object->id);
        return $ical->bookings;                                          // and return the array of bookings
        }
    else
        {
        $this->app->enqueueMessage($ical->error_message, 'error');      // fail - show the error
        return array();                                                 // and return an empty array
        }     
}

//-------------------------------------------------------------------------------
// Download an import file
// - at the moment the only import sync object is iCal
//
function import_download()
{
	LARP_admin::check_super_user();
	$this->checkToken();
	$id = $this->input->get('id', 0, 'int');
	$sync_object = $this->sync_model->getOne($id);
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/sync_ical_in.php';
    $ical = new LARP_ical_in($sync_object);
    $ical_text = $ical->ical_get_contents();
    if ($ical_text === false)
		{
        $this->app->enqueueMessage($ical->error_message, 'error');      // fail - show the error
        return;
		}
	LARP_admin::file_download($ical_text, "RP_ICAL_$id.ics", 'text/plain');
	exit;
}

//-------------------------------------------------------------------------------
// Download an export file
// - at the moment the only export sync object is iCal
//
function export_download()
{
	$this->checkToken();
	$id = $this->input->get('id', 0, 'int');
	$sync_object = $this->sync_model->getOne($id);
    $booking_model = $this->getModel('booking');
	$booking_list = $booking_model->get_sync_export_list($sync_object, $sync_object->unit_list);
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/sync_ical_out.php';
$ical_text = LARP_ical_out::ical_export($sync_object, $booking_list, $booking_model);
	LARP_admin::file_download($ical_text, "RP_ICAL_$id.ics", 'text/plain');
	exit;
}

function remove()
{
	$this->checkToken('get');
	$msg = '';
	if ($this->sync_model->delete())
		$msg = Text::_('COM_RENTALOTPLUS_DELETED');
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=sync', $msg);
}

function publish()
{
	$this->checkToken('get');
	$cids = $this->input->get('cid', array(0 => 0), 'ARRAY');
	$this->sync_model->publish($cids, 1);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=sync');
}

function unpublish()
{
	$this->checkToken('get');
	$cids = $this->input->get('cid', array(0 => 0), 'ARRAY');
	$this->sync_model->publish($cids, 0);
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=sync');
}

function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=sync');
}

function cancellist()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=config');
}

function reset_search()
{
	$this->input->set('filter_state', '');
	$this->input->set('filter_type', '');
	$this->input->set('filter_order', 'NAME');
	$this->input->set('filter_order_Dir', 'ASC');
	$this->input->set('limitstart', 0);
	$this->display();
}

}