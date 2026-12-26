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

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/ttax_rules.php';

// Tourist tax rules, see ttax_rules.php
// _rows are the seasons as an array, seasons is the JSON in the database

class RentalotplusModelTtax extends LARP_model
{
var $_data;

static $row_fields = array('fd','fm','fy','td','tm','ty','a','r','c','b','x');

function initData()
{
	$this->_data = new stdClass();
	$this->_data->id = 0;
	$this->_data->published = 1;
	$this->_data->rule_name = '';
	$this->_data->unit_list = '';
	$this->_data->rate_type = LARP_TTAX_RATE_PERSON;
	$this->_data->count_mode = LARP_TTAX_COUNT_NIGHTS;
	$this->_data->max_days = 0;
	$this->_data->adults_free = 0;
	$this->_data->children_free = 0;
	$this->_data->babies_free = 0;
	$this->_data->include_tax = 0;
	$this->_data->include_extras = 0;
	$this->_data->seasons = '';
	$this->_data->_rows = array();
	return $this->_data;
}

function getOne($id)
{
	$this->_data = $this->ladb_loadObject('SELECT * FROM `#__rentalot_plus_ttax` WHERE `id` = '.(int) $id);
	if (empty($this->_data))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_RECORD_NOT_FOUND'), 'error');
		return false;
		}
	$this->_data->_rows = LARP_ttax_rules::get_seasons($this->_data->seasons);
	return $this->_data;
}

function getList()
{
	$rows = $this->ladb_loadObjectList('SELECT * FROM `#__rentalot_plus_ttax` ORDER BY `id`');
	if ($rows === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return array();
		}
	return $rows;
}

//-------------------------------------------------------------------------------
// Get the post data. Empty rows are removed
//
function getPostData()
{
	$this->initData();
	$jinput = Factory::getApplication()->input;
	$this->_data->id = $jinput->get('id', 0, 'int');
	$this->_data->published = $jinput->get('published', 0, 'int');
	$this->_data->rule_name = LARP_Util::clean_text($jinput->get('rule_name', '', 'STRING'));
	$this->_data->unit_list = implode(',', LARP_ttax_rules::unit_array($jinput->get('unit_list', '', 'STRING')));
	$this->_data->rate_type = min(LARP_TTAX_RATE_PERCENT, max(LARP_TTAX_RATE_PERSON, $jinput->get('rate_type', 1, 'int')));
	$this->_data->count_mode = min(LARP_TTAX_COUNT_ONCE, max(LARP_TTAX_COUNT_NIGHTS, $jinput->get('count_mode', 1, 'int')));
	foreach (array('max_days','adults_free','children_free','babies_free') as $field)
		$this->_data->$field = min(999, max(0, $jinput->get($field, 0, 'int')));
	foreach (array('include_tax','include_extras') as $field)
		$this->_data->$field = $jinput->get($field, 0, 'int') ? 1 : 0;

	$columns = array();
	foreach (self::$row_fields as $field)
		$columns[$field] = array_values($jinput->get('season_'.$field, array(), 'ARRAY'));
	$is_person = ($this->_data->rate_type == LARP_TTAX_RATE_PERSON);
	foreach (array_keys($columns['fd']) as $i)
		{
		$row = array();
		$is_empty = true;
		foreach (self::$row_fields as $field)
			{
			$value = $columns[$field][$i] ?? '';
			$value = is_string($value) ? trim($value) : '';
			if (in_array($field, array('a','r','c','b','x')))
				$value = (($field == 'x') == $is_person) ? '' : str_replace(',', '.', $value);		// only the rates that are used
			$row[$field] = $value;
			if ($value !== '')
				$is_empty = false;
			}
		if (!$is_empty)
			$this->_data->_rows[] = $row;
		}
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Validate the data
//
function check()
{
	$errors = array();
	if (!LARP_Util::is_string($this->_data->rule_name, 2, LARP_MAX_NAME_LENGTH))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_NAME');
	if (empty($this->_data->_rows))
		$errors[] = Text::_('COM_RENTALOTPLUS_TTAX_NO_ROWS');

	$valid_rows = array();
	foreach ($this->_data->_rows as $i => $row)
		{
		$error = self::check_row($row, $this->_data->rate_type);
		if ($error == '')
			{
			foreach ($valid_rows as $j => $other)
				if (LARP_ttax_rules::seasons_overlap($row, $other))
					$error = Text::sprintf('COM_RENTALOTPLUS_TTAX_OVERLAP', $j + 1);
			$valid_rows[$i] = $row;
			}
		if ($error != '')
			$errors[] = Text::sprintf('COM_RENTALOTPLUS_TTAX_ROW', $i + 1).': '.$error;
		}

	if (empty($errors) && $this->_data->published)
		{
		$conflict = $this->get_conflict($this->_data->id, $this->_data->unit_list);
		if ($conflict != '')
			$errors[] = $conflict;
		}
	if (empty($errors))
		return true;
	$this->app->enqueueMessage(implode('<br>', $errors), 'error');
	return false;
}

static function check_row($row, $rate_type)
{
	foreach (array('fy','ty') as $field)
		if (($row[$field] !== '') && !preg_match('/^20[0-9]{2}$/', $row[$field]))
			return Text::_('COM_RENTALOTPLUS_TTAX_BAD_YEAR');
	if (($row['fy'] === '') != ($row['ty'] === ''))
		return Text::_('COM_RENTALOTPLUS_TTAX_BOTH_YEARS');
	foreach (array('f','t') as $which)
		{
		if (!ctype_digit($row[$which.'d']) || !ctype_digit($row[$which.'m']))
			return Text::_('COM_RENTALOTPLUS_INVALID_DATE');
		$year = ($row[$which.'y'] === '') ? 2000 : (int) $row[$which.'y'];
		if (!checkdate((int) $row[$which.'m'], (int) $row[$which.'d'], $year))
			return Text::_('COM_RENTALOTPLUS_INVALID_DATE');
		}
	if (($row['fy'] !== '') && (LARP_ttax_rules::day_number($row, 'f') > LARP_ttax_rules::day_number($row, 't')))
		return Text::_('COM_RENTALOTPLUS_INVALID_DATE');
	$rates = ($rate_type == LARP_TTAX_RATE_PERSON) ? array('a','r','c','b') : array('x');
	$max = ($rate_type == LARP_TTAX_RATE_PERCENT) ? 100 : 0;
	foreach ($rates as $field)
		if (!LARP_Util::is_number($row[$field], true, 0, $max))
			return Text::_('COM_RENTALOTPLUS_INVALID').' ('.Text::_('COM_RENTALOTPLUS_AMOUNT').')';
	if ($row[$rates[0]] === '')
		return Text::_('COM_RENTALOTPLUS_TTAX_NO_RATE');
	return '';
}

//-------------------------------------------------------------------------------
// Only one published rule may apply to a unit, and only one to "all units"
//
function get_conflict($id, $unit_list)
{
	$units = LARP_ttax_rules::unit_array($unit_list);
	foreach ($this->getList() as $rule)
		{
		if (!$rule->published || ($rule->id == $id))
			continue;
		$other_units = LARP_ttax_rules::unit_array($rule->unit_list);
		if ((empty($units) && empty($other_units)) || array_intersect($units, $other_units))
			return Text::sprintf('COM_RENTALOTPLUS_TTAX_CONFLICT', LARP_Util::h($rule->rule_name));
		}
	return '';
}

//-------------------------------------------------------------------------------
// Store a record
//
function store()
{
	$this->getPostData();
	if (!$this->check())
		return false;
	$this->_data->seasons = json_encode($this->_data->_rows);
	$result = $this->ladb_execute($this->ladb_makeQuery($this->_data, '#__rentalot_plus_ttax'));
	if ($result === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}
	$new_id = $this->_db->insertId();
	if (empty($this->_data->id) && ($new_id > 0))
		$this->_data->id = $new_id;

// tell the user if there is no rate for a part of the year. This can be intended

	$gaps = array();
	foreach (LARP_ttax_rules::get_gaps($this->_data->_rows) as $gap)
		$gaps[] = self::format_day($gap[0]).' – '.self::format_day($gap[1]);
	if (!empty($gaps))
		$this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_TTAX_GAPS', implode(', ', $gaps)), 'notice');
	return true;
}

// mm-dd to e.g. "1 March"
static function format_day($mm_dd)
{
	return ((int) substr($mm_dd, 3, 2)).' '.LARP_Util::month2string((int) substr($mm_dd, 0, 2));
}

function delete($ids)
{
	foreach (ArrayHelper::toInteger($ids) as $id)
		if ($this->ladb_execute("DELETE FROM `#__rentalot_plus_ttax` WHERE `id` = $id") === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
	return true;
}

function publish($ids, $state)
{
	$state = $state ? 1 : 0;
	foreach (ArrayHelper::toInteger($ids) as $id)
		{
		$rule = $this->getOne($id);
		if (!$rule)
			return false;
		$conflict = $state ? $this->get_conflict($id, $rule->unit_list) : '';
		if ($conflict != '')
			{
			$this->app->enqueueMessage($conflict, 'error');
			return false;
			}
		if ($this->ladb_execute("UPDATE `#__rentalot_plus_ttax` SET `published` = $state WHERE `id` = $id") === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
	return true;
}

}
