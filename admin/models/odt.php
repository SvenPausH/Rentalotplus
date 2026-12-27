<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 26 December 2026
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\Utilities\ArrayHelper;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/odt_helper.php';

// Document templates in OpenDocument format, see odt_helper.php
// The files are stored in the database, so they cannot be reached from the web and they are part of the backup

class RentalotplusModelOdt extends LARP_model
{
var $_data;
const COLUMNS = '`id`, `template_name`, `file_pattern`, `language`, `ttax_details`, `original_name`, `date_modified`';
const MAX_FILE_SIZE = 5242880;

function initData()
{
	$this->_data = new stdClass();
	$this->_data->id = 0;
	$this->_data->template_name = '';
	$this->_data->file_pattern = '%T_START_DATE:Y-m-d% %T_SURNAME%';
	$this->_data->language = '';
	$this->_data->ttax_details = 1;
	$this->_data->original_name = '';
	return $this->_data;
}

function getOne($id, $with_file = false)
{
	$columns = self::COLUMNS.($with_file ? ', `file_data`' : '');
	$this->_data = $this->ladb_loadObject("SELECT $columns FROM `#__rentalot_plus_odt` WHERE `id` = ".(int) $id);
	if (empty($this->_data))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_RECORD_NOT_FOUND'), 'error');
		return false;
		}
	if ($with_file)
		$this->_data->file_data = base64_decode($this->_data->file_data);
	return $this->_data;
}

function getList()
{
	$rows = $this->ladb_loadObjectList('SELECT '.self::COLUMNS.' FROM `#__rentalot_plus_odt` ORDER BY `template_name`');
	if ($rows === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return array();
		}
	return $rows;
}

//-------------------------------------------------------------------------------
// Validate and store a record. The file is only required for a new record
//
function store()
{
	$this->initData();
	$jinput = Factory::getApplication()->input;
	$this->_data->id = $jinput->get('id', 0, 'int');
	$this->_data->template_name = LARP_Util::clean_text($jinput->get('template_name', '', 'STRING'));
	$this->_data->file_pattern = trim($jinput->get('file_pattern', '', 'RAW'));
	$this->_data->language = preg_replace('/[^A-Za-z-]/', '', $jinput->get('language', '', 'STRING'));
	$this->_data->ttax_details = $jinput->get('ttax_details', 0, 'int') ? 1 : 0;
	$this->_data->original_name = '';
	if ($this->_data->id)
		$this->_data->original_name = (string) $this->ladb_loadResult('SELECT `original_name` FROM `#__rentalot_plus_odt` WHERE `id` = '.$this->_data->id);

	$errors = array();
	if (!LARP_Util::is_string($this->_data->template_name, 2, 60))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_NAME');
	if (mb_strlen($this->_data->file_pattern, 'UTF-8') > 255)
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' ('.Text::_('COM_RENTALOTPLUS_FILENAME').')';

	$file = $jinput->files->get('odt_file', array(), 'raw');
	$file_data = '';
	if (empty($file['name']))
		{
		if ($this->_data->original_name == '')
			$errors[] = Text::_('COM_RENTALOTPLUS_ODT_NO_FILE');
		}
	elseif (($file['error'] > 0) || !is_uploaded_file($file['tmp_name']))
		$errors[] = Text::sprintf('COM_RENTALOTPLUS_ERROR_UPLOAD', $file['error']);
	elseif ($file['size'] > self::MAX_FILE_SIZE)
		$errors[] = Text::_('COM_RENTALOTPLUS_ODT_TOO_BIG');
	else
		{
		$file_data = file_get_contents($file['tmp_name']);
		$error = LARP_odt::check($file_data);
		if ($error != '')
			$errors[] = $error;
		}
	if (!empty($errors))
		{
		$this->app->enqueueMessage(implode('<br>', $errors), 'error');
		return false;
		}

	if ($file_data != '')
		{
		$this->_data->original_name = mb_substr(basename(str_replace('\\', '/', $file['name'])), 0, 255, 'UTF-8');
		$this->_data->file_data = base64_encode($file_data);
		}
	$this->_data->date_modified = date('Y-m-d H:i:s');
	if ($this->ladb_execute($this->ladb_makeQuery($this->_data, '#__rentalot_plus_odt')) === false)
		{
		$this->app->enqueueMessage(substr($this->ladb_error_text, 0, 300), 'error');
		return false;
		}
	$new_id = $this->_db->insertId();
	if (empty($this->_data->id) && ($new_id > 0))
		$this->_data->id = $new_id;
	return true;
}

function delete($ids)
{
	foreach (ArrayHelper::toInteger($ids) as $id)
		if ($this->ladb_execute("DELETE FROM `#__rentalot_plus_odt` WHERE `id` = $id") === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
	return true;
}

//-------------------------------------------------------------------------------
// Make a document for a booking. Returns array(file name, data) or false with an error
//
function make_document($template_id, $booking_id)
{
	$template = $this->getOne($template_id, true);
	if (!$template)
		return false;
	$error = LARP_odt::check($template->file_data);
	if ($error != '')
		{
		$this->app->enqueueMessage($error, 'error');
		return false;
		}
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/booking.php';
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/extra.php';
	$booking_model = new RentalotplusModelBooking;
	$extra_model = new RentalotplusModelExtra;
	$booking_data = $booking_model->getOneEmail($booking_id, $template->language);
	if (!$booking_data)
		return false;

	$ttax_name = $this->ladb_loadObject("SELECT `value`, `translations` FROM `#__rentalot_plus_config` WHERE `name` = 'ttax_name'");
	$date_format = LARP_email::getConfigItem('date_format_email');
	if ($template->language != '')
		LARP_Util::load_language($template->language);
	$name = $ttax_name ? trim((string) $ttax_name->value) : '';
	$translations = ($ttax_name && !empty($ttax_name->translations)) ? @unserialize($ttax_name->translations, ['allowed_classes' => ['stdClass']]) : array();
	if (($template->language != '') && !empty($translations[$template->language]['value']))
		$name = $translations[$template->language]['value'];
	if ($name == '')
		$name = Text::_('COM_RENTALOTPLUS_TOURIST_TAX');

	$items = LARP_odt::get_items($booking_data, $extra_model->getBookedExtras($booking_id, $template->language), $name, $template->ttax_details);
	$data = LARP_odt::fill($template->file_data, $booking_data, $items, $date_format);
	$file_name = LARP_odt::make_file_name(($template->file_pattern === '') ? $template->template_name.' %T_SURNAME%' : $template->file_pattern, $booking_data, $date_format);
	if ($template->language != '')
		LARP_Util::load_language('');
	if ($data === false)
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_ODT_BAD_FILE'), 'error');
		return false;
		}
	return array($file_name.'.odt', $data);
}

}
