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

Class RentalotplusControllerCss extends BaseController
{
var $app;

// Files that belong to Rentalot Plus: an update replaces them, so they cannot be changed or deleted

const SYSTEM_FILES = array('rentalotplus_base.css', 'rp_datepicker.css');			// always needed, cannot be copied or activated
const THEME_FILES = array('rentalotplus_blue.css', 'rentalotplus_brown.css', 'rentalotplus_green.css', 'rentalotplus_dark.css');

static function is_protected($file_name)
{
	return in_array(strtolower($file_name), array_merge(self::SYSTEM_FILES, self::THEME_FILES));
}

function __construct()
{
	parent::__construct();
	$this->registerTask('save', 'apply');			// map task 'save' to function 'apply'
	$this->registerTask('list_copy', 'copy');		// map task 'list_copy' to function 'copy'
	$this->registerTask('edit_copy', 'copy');		// map task 'edit_copy' to function 'copy'
	$this->app = Factory::getApplication();
}

//--------------------------------------------------------
// Show the list of CSS files
//
function display($cachable = false, $urlparams = false)
{
	$config_model = $this->getModel('config');
	$config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL);
	$view = $this->getView('css','html');
	$view->config_data = $config_data;
    $view->display();
}

//--------------------------------------------------------
// Edit a CSS file
// Can be called from the list or the Save button
//
function edit()
{
	$view = $this->getView('css','html');
	$cid = $this->input->get('cid', array(), 'ARRAY');
	$view->file_name = basename($cid[0]);
    if (pathinfo($view->file_name, PATHINFO_EXTENSION) != 'css')
		{
		$this->setRedirect(LARP_COMPONENT_LINK."&controller=css");
		return;
		}
    $view->edit();
}

//--------------------------------------------------------
// Make a CSS file active
//
function activate()
{
	$this->checkToken();
	$cid = $this->input->get('cid',array(0 => 0),'ARRAY');
	$file_name = basename($cid[0]);
    if (pathinfo($file_name, PATHINFO_EXTENSION) != 'css')
		{
		$this->setRedirect(LARP_COMPONENT_LINK."&controller=css");
		return;
		}
	if (in_array(strtolower($file_name), array('old_com_rentalotplus.css', 'rp_datepicker.css')))
		{
		$msg = Text::sprintf('COM_RENTALOTPLUS_CANNOT_ACTIVATE_FILE', $file_name);
		$this->setRedirect(LARP_COMPONENT_LINK."&controller=css", $msg, 'error');
		return;
		}
	$config_model = $this->getModel('config');
	$config_model->update('active_css_file', $file_name);
	$msg = Text::sprintf('COM_RENTALOTPLUS_ACTIVATE_CSS_X', $file_name);
	$this->setRedirect(LARP_COMPONENT_LINK."&controller=css", $msg);
}

//--------------------------------------------------------
// Initiate a copy of a CSS file
//
function copy()
{
	$task = $this->input->get('task', '', 'STRING');				// 'list_copy' or 'edit_copy'
	if ($task == 'list_copy')
		{
		$cid = $this->input->get('cid',  array(0 => 0), 'ARRAY');
		$file_name = $cid[0];
		}
	else
		$file_name = $this->input->get('file_name', '', 'STRING');
	$file_name = basename($file_name);
    if (pathinfo($file_name, PATHINFO_EXTENSION) != 'css')
		{
		$this->setRedirect(LARP_COMPONENT_LINK."&controller=css");
		return;
		}
	if (in_array(strtolower($file_name), self::SYSTEM_FILES))
		{
		$msg = Text::_('COM_RENTALOTPLUS_CANNOT_EDIT_OR_COPY_FILE');
		$this->setRedirect(LARP_COMPONENT_LINK."&controller=css", $msg, 'notice');
		return;
		}
	$view = $this->getView('css','html');
	$view->file_name = $file_name;
	$view->new_file_name = pathinfo($file_name, PATHINFO_FILENAME).'_'.strtolower(Text::_('COM_RENTALOTPLUS_COPY')).'.'.pathinfo($file_name, PATHINFO_EXTENSION);
    $view->copy();
}

//--------------------------------------------------------
// Save a copy of a CSS file to a new file
//
function copy_save()
{
	LARP_admin::check_super_user();
	$this->checkToken();
	$file_name = $this->input->get('file_name', '', 'string');
	$file_name = basename($file_name);
    if (pathinfo($file_name, PATHINFO_EXTENSION) != 'css')
		{
		$this->setRedirect(LARP_COMPONENT_LINK."&controller=css");
		return;
		}
	$new_file_name = $this->input->get('new_file_name', '', 'string');
	$new_file_name = basename($new_file_name);
    $file_extension = pathinfo($new_file_name, PATHINFO_EXTENSION);
    if (strcasecmp($file_extension, 'css') != 0)
        {
        $msg = Text::_('COM_RENTALOTPLUS_FILENAME').' '.Text::_('COM_RENTALOTPLUS_INVALID').': '.$new_file_name;
		$this->setRedirect(LARP_COMPONENT_LINK.'&controller=css', $msg, 'error');
		return;
        }
	if (strcasecmp($file_name, $new_file_name) == 0)
		{
		$msg = Text::_('COM_RENTALOTPLUS_FILENAME').' '.Text::_('COM_RENTALOTPLUS_INVALID').': '.$new_file_name;
        $this->app->enqueueMessage($msg, 'error');        
		$view = $this->getView('css','html');
		$view->file_name = $file_name;
		$view->new_file_name = $new_file_name;
		$view->copy();
		return;
		}

	if (self::is_protected($new_file_name) || in_array(strtolower($file_name), self::SYSTEM_FILES))
		{
		$this->setRedirect(LARP_COMPONENT_LINK."&controller=css", Text::_('COM_RENTALOTPLUS_CANNOT_EDIT_OR_COPY_FILE'), 'error');
		return;
		}
	copy(LARP_SITE_ASSETS_PATH.'/css/'.$file_name, LARP_SITE_ASSETS_PATH.'/css/'.$new_file_name);
	$this->setRedirect(LARP_COMPONENT_LINK."&controller=css");
}

//--------------------------------------------------------
// Save changes to front end CSS
//
function apply()
{
	LARP_admin::check_super_user();
	$this->checkToken();
	$task = $this->input->get('task', '', 'STRING');				// 'save' or 'apply'
	$css_contents = $this->input->get('css_contents', '', 'RAW');
	$file_name = $this->input->get('file_name', '', 'STRING');
	$file_name = basename($file_name);
    if (pathinfo($file_name, PATHINFO_EXTENSION) != 'css')
		{
		$this->setRedirect(LARP_COMPONENT_LINK."&controller=css");
		return;
		}
	if (self::is_protected($file_name))
		{
		$this->setRedirect(LARP_COMPONENT_LINK."&controller=css", Text::_('COM_RENTALOTPLUS_CANNOT_EDIT_FILE'), 'error');
		return;
		}
	if (strlen($css_contents) == 0)
		{
		$msg = Text::_('COM_RENTALOTPLUS_ERROR_BLANK');
		$this->setRedirect(LARP_COMPONENT_LINK."&controller=css", $msg);
		return;
		}
	$css_path = LARP_SITE_ASSETS_PATH.'/css/'.$file_name;
	$length_written = file_put_contents ($css_path, $css_contents);
	if ($length_written == 0)
		$msg = Text::_('COM_RENTALOTPLUS_CSS_NOT_SAVED');
	else
		$msg = Text::_('COM_RENTALOTPLUS_CSS_SAVED');
	if ($task == 'apply')
		$this->setRedirect(LARP_COMPONENT_LINK."&controller=css&task=edit&cid[0]=".$file_name,$msg);
	else
		$this->setRedirect(LARP_COMPONENT_LINK."&controller=css",$msg);
}  

//--------------------------------------------------------
// Delete a CSS file
//
function delete()
{
	LARP_admin::check_super_user();
	$this->checkToken();
	$config_model = $this->getModel('config');
	$active_css_file = $config_model->getData('active_css_file');
	$file_names = $this->input->get('cid', array(0), 'array');
    $msg = '';
	$errors = array();
	foreach ($file_names as $file_name)
        {
		$file_name = basename($file_name);
		if (pathinfo($file_name, PATHINFO_EXTENSION) != 'css')
			{
			$this->setRedirect(LARP_COMPONENT_LINK."&controller=css");
			return;
			}
		if (self::is_protected($file_name))
            $errors[] = Text::sprintf('COM_RENTALOTPLUS_CANNOT_DELETE_FILE', $file_name).'<br>';
		else
            {
            @unlink(LARP_SITE_ASSETS_PATH.'/css/'.$file_name);
            $msg .= Text::_('COM_RENTALOTPLUS_DELETED').' '.$file_name.'<br>';
			if ($file_name == $active_css_file)
				$config_model->update('active_css_file', 'rentalotplus_base.css');
            }
        }
    if (!empty($errors))
        $this->app->enqueueMessage(implode('<br>',$errors), 'error');
    $this->setRedirect(LARP_COMPONENT_LINK."&controller=css", $msg);
}

//--------------------------------------------------------
// Cancel back to the CSS list
//
function cancel()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=css');
}

//--------------------------------------------------------
// Cancel back to the config menu
//
function cancellist()
{
	$this->setRedirect(LARP_COMPONENT_LINK.'&controller=config');
}

}