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

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/odt_helper.php';

// Document templates in OpenDocument format

Class RentalotplusControllerOdt extends BaseController
{

function __construct()
{
	parent::__construct();
	$this->registerTask('apply', 'save');
}

function display($cachable = false, $urlparams = false)
{
	$view = $this->getView('odt', 'html');
	$view->templates = $this->getModel('odt')->getList();
	$view->display();
}

private function show_edit($template)
{
	$view = $this->getView('odt', 'html');
	$view->template = $template;
	$view->lang_array = $this->getModel('config')->getLanguageArray(Text::_('COM_RENTALOTPLUS_DEFAULT'));
	$view->edit();
}

function add()
{
	$this->show_edit($this->getModel('odt')->initData());
}

function edit()
{
	$ids = $this->input->get('cid', array(0), 'ARRAY');
	$template = $this->getModel('odt')->getOne((int) reset($ids));
	if ($template === false)
		{												// an error has been enqueued
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=odt');
		return;
		}
	$this->show_edit($template);
}

function save()
{
	LARP_admin::check_super_user();						// office documents can contain macros
	$this->checkToken();
	$model = $this->getModel('odt');
	if (!$model->store())								// validates and may enqueue error messages
		{
		$this->show_edit($model->_data);				// the values entered by the user
		return;
		}
	$link = LARP_COMPONENT_LINK.'&controller=odt';
	if ($this->input->get('task', '', 'STRING') == 'apply')
		$link .= '&task=edit&cid[]='.$model->_data->id;
	$this->setRedirect($link, Text::_('COM_RENTALOTPLUS_SAVED'));
}

function remove()
{
	$this->checkToken();
	$msg = $this->getModel('odt')->delete($this->input->get('cid', array(), 'ARRAY')) ? Text::_('COM_RENTALOTPLUS_DELETED') : '';
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=odt', $msg);
}

// Download the original template
function download()
{
	$template = $this->getModel('odt')->getOne($this->input->get('id', 0, 'int'), true);
	if ($template === false)
		{
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=odt');
		return;
		}
	LARP_admin::file_download($template->file_data, $template->original_name, LARP_odt::MIME_ODT);
	$this->app->close();
}

// Download the sample that comes with Rentalot Plus
function sample()
{
	$language = (substr($this->app->getLanguage()->getTag(), 0, 2) == 'de') ? 'de' : 'en';
	$file_name = ($language == 'de') ? 'Muster Buchungsbestätigung.odt' : 'Sample booking confirmation.odt';
	LARP_admin::file_download(file_get_contents(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/assets/sample_'.$language.'.odt'), $file_name, LARP_odt::MIME_ODT);
	$this->app->close();
}

// Make a document for a booking and download it
function create()
{
	$this->checkToken();
	$booking_id = $this->input->get('id', 0, 'int');
	$result = $this->getModel('odt')->make_document($this->input->get('odt_id', 0, 'int'), $booking_id);
	if ($result === false)								// an error has been enqueued
		{
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=booking&task=documents&id='.$booking_id);
		return;
		}
	LARP_admin::file_download($result[1], $result[0], LARP_odt::MIME_ODT);
	$this->app->close();
}

function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=odt');
}

function cancellist()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=config');
}

}
