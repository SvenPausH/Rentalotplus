<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence     : GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;

class RentalotplusModelImpex extends LARP_model
{
var $dataset_tables;

function __construct()
{
	parent::__construct();
	$this->dataset_tables = array(
		'set1' => array('#__rentalot_plus_attributes', '#__rentalot_plus_bookingextras', '#__rentalot_plus_bookings', 
							'#__rentalot_plus_config', '#__rentalot_plus_countries', '#__rentalot_plus_currencies', 
							'#__rentalot_plus_enquiries', '#__rentalot_plus_leadsources', '#__rentalot_plus_unitattributes',
							'#__rentalot_plus_sync', '#__rentalot_plus_extras', '#__rentalot_plus_units', '#__rentalot_plus_vouchers',
							'#__rentalot_plus_ttax',
							'#__rentalot_plus_odt'),
		'set2' => array('#__rentalot_plus_prices'),
		'set3' => array('#__rentalot_plus_log'),
		'set4' => array('#__rentalot_plus_stats'),
		'set5' => array('#__payage_accounts'),
		'set6' => array('#__payage_payments'));
	$this->dataset_labels = array(
		'set1' => 'COM_RENTALOTPLUS_RENTAL_DATA',
		'set2' => 'COM_RENTALOTPLUS_PRICES',
		'set3' => 'COM_RENTALOTPLUS_SYSTEM_LOG',
		'set4' => 'COM_RENTALOTPLUS_CONFIG_DAILY_STATS',
		'set5' => 'COM_RENTALOTPLUS_PAYAGE_ACCOUNTS',
		'set6' => 'COM_RENTALOTPLUS_PAYAGE_PAYMENTS');
}

//-------------------------------------------------------------------------------
// get the number of rows in each set
//
function get_row_counts()
{
	$row_counts = array();
	foreach ($this->dataset_tables as $set => $tables)
		{
		$row_counts[$set] = 0;
		foreach ($tables as $table)
			$row_counts[$set] += $this->ladb_loadResult("select count(*) from `$table`");
		}
	return $row_counts;
}

//-------------------------------------------------------------------------------
// Export Rentalot Plus data
//
function export_all()
{
	$jinput = Factory::getApplication()->input;
	$db_time = LARP_model::getDatabaseDateTime();
	$component_version = LARP_Util::getComponentVersion();
	$site_name = $this->app->get('sitename');
	$export_buffer = "-- Rentalot Plus SQL Data Export\n";
	$export_buffer .= "-- Version $component_version from $site_name at $db_time\n";

	foreach ($this->dataset_tables as $set => $tables)
		{
		$option_name = 'option_'.$set;
		$option_value = $jinput->get($option_name, 0, 'int');
		if (!$option_value)
			continue;
		LARP_trace::trace("Exporting $set");
		foreach ($tables as $table)
			$export_buffer .= $this->export_table($table);
		}

	$file_time = self::convert_dbDateTime($db_time);
	$file_name = 'RP_SQL_DATA_'.$file_time.'.sql';
	$zip = $this->make_zip_file($file_name, $export_buffer);
	if ($zip === false)
		LARP_admin::file_download($export_buffer, $file_name, 'text/plain');
	else
		{
		LARP_admin::file_download($zip, $file_name.'.zip', 'application/zip');
		$tmp_path = $this->app->get('tmp_path');
		@unlink($tmp_path.'/'.$file_name.'.zip');
		}
	exit;
}

//-------------------------------------------------------------------------------
// Export an entire table
//
function export_table($table_name)
{
	$table_name = preg_replace('/[^A-Za-z0-9_#]/', '', $table_name);		// a table name, nothing else
	$query = "SELECT * FROM `$table_name`";
	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		return false;
	$query = "\n";
	$query .= "TRUNCATE `$table_name`;\n";
	foreach ($rows as $row)
		{
		$query .= "INSERT INTO `$table_name` (";
		$comma = '';
		$values = '';
		foreach ($row as $field => $value)
			{
			$query .= $comma."`$field`";
			if (is_null($value))
				$quoted_value = 'NULL';
			else
				$quoted_value = $this->_db->Quote($value);
			$values .= $comma.$quoted_value;
			$comma = ', ';
			}
		$query .= ") VALUES (\n  ".$values.");\n";
		}
	return $query;
}

//-------------------------------------------------------------------------------
// Import and execute a sql file
//
function import()
{
	$component_version = LARP_Util::getComponentVersion();
	$jinput = Factory::getApplication()->input;
	$file = $jinput->files->get('sql_import_file', array(), 'raw');
	LARP_trace::trace("SQL IMPORT: ".$file['name']." tmp_name = ".$file['tmp_name']);
	if (empty($file['name']))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_FILE_NOT_SQL'), 'error');
		LARP_trace::trace("SQL Import: Empty file name");
		return;
		}
	if ($file['error'] > 0)
		{
		$this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_ERROR_UPLOAD',$file['error']), 'error');
		LARP_trace::trace("SQL Import: File upload error ".$file['error']);
		return;
		}
	$tmp_file_path = $file['tmp_name'];
	$file_ext = pathinfo($file['name'], PATHINFO_EXTENSION);
	if (!in_array($file_ext, array('sql','zip')))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_FILE_NOT_SQL'), 'error');
		LARP_trace::trace("SQL Import: Filename is not .sql or .zip");
		return;
		}
	if ($file_ext == 'zip')
		{
		$tmp_file_path = $this->extract_zip_file($tmp_file_path);
		if ($tmp_file_path === false)
			{
			$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_FILE_NOT_SQL'), 'error');
			return;
			}
		}
	$file_data = file_get_contents($tmp_file_path);
	if ($file_ext == 'zip')
		@unlink($tmp_file_path);

	if ($file_data === false)
		{
		LARP_trace::trace("SQL Import: Unable to read the file $file_path");
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_FILE_NOT_SQL'), 'error');
		return;
		}
	LARP_trace::trace("File contents: ".substr($file_data, 0, 120));		
	if (!strstr($file_data,'-- Rentalot Plus SQL '))
		{
		LARP_trace::trace("SQL Import: Rentalot Plus header not found");
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_FILE_NOT_SQL'), 'error');
		return false;
		}
	$preg_result = preg_match("/-- Version (.*? )/m", $file_data, $out);
	if ($preg_result !== 1)
		{
		LARP_trace::trace("SQL Import: Version header not found");
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_FILE_NOT_SQL'), 'error');
		return false;
		}
	$file_version = trim($out[1]);
	LARP_trace::trace("SQL Import: File version $file_version");
	$queries = $this->_db->splitSql($file_data);
	$row_counts = array();
	$count_total = 0;
	foreach ($queries as $query)
		{
		if (empty($query) || (substr($query, 0, 3) == '-- '))
			continue;
		if ((substr($query, 0, 8) != 'TRUNCATE') && (substr($query, 0, 6) != 'INSERT'))
			{
			LARP_trace::trace("SQL Import: Cannot process $query");
			$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_FILE_NOT_SQL'), 'error');
			return false;
			}
		$preg_result = preg_match("/`(.*?)`/",$query, $out);		// ? is "non-greedy" = just get the first occurrence
		if ($preg_result !== 1)
			{
			LARP_trace::trace("SQL Import: Cannot find table name in $query");
			$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_FILE_NOT_SQL'), 'error');
			continue;
			}
		$table = $out[1];
		$dataset = '';
		foreach ($this->dataset_tables as $set => $tables)
			if (in_array($table, $tables))
				{
				$dataset = $set;
				break;
				}
		if ($dataset == '')
			{
			LARP_trace::trace("SQL Import: Table $table not allowed");
			$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_FILE_NOT_SQL'), 'error');
			return false;
			}
		if (substr($query, 0, 8) == 'TRUNCATE')
			{
			$result = $this->ladb_execute($query);
			continue;
			}
		$result = $this->ladb_execute($query);	// must be INSERT
		if ($result == true)
			{
			$count_total ++;
			$row_counts[$dataset] ++;
			}
		else
			{
			LARP_trace::trace($this->ladb_error_text."\n".$query."\n");
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			if (version_compare($file_version, $component_version, ">"))
				$this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_IMPORTED_DATA_LATER_FAILED', $file_version, $component_version), 'error');
			return false;
			}
		}
	$msgs = array();
	$msgs[] = $count_total.' '.Text::_('COM_RENTALOTPLUS_IMPORTED');
	foreach ($this->dataset_labels as $set => $label)
		{
		if (isset($row_counts[$set]))
			$msgs[] = $row_counts[$set].' '.Text::_($label);
		}
	$msg = $file['name'].': '.implode(', ',$msgs);
	$this->app->enqueueMessage($msg, 'message');
	if (version_compare($file_version, $component_version, "<"))
		$this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_IMPORTED_DATA_EARLIER',$file_version, $component_version), 'notice');
	if (version_compare($file_version, $component_version, ">"))
		$this->app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_IMPORTED_DATA_LATER', $file_version, $component_version), 'notice');
	LARP_trace::trace("SQL Import: Completed $count_total items");
}

//-------------------------------------------------------------------------------
// Convert a SQL NOW() date-time from 'YYYY-MM-DD hh:mm:ss' to 'YYYYMMDD_HHMM'
//
static function convert_dbDateTime($now)
{
	return substr($now,0,4).substr($now,5,2).substr($now,8,2).'_'.substr($now,11,2).substr($now,14,2);
}

//-------------------------------------------------------------------------------
// Create a .sql file inside a .zip file
//
function make_zip_file($file_name, $file_data)
{
	LARP_trace::trace("Making Zip file $file_name");			
	if (!class_exists('ZipArchive'))
		{
		LARP_trace::trace("PHP ZipArchive is not installed");
		return false;
		}
	$tmp_path = $this->app->get('tmp_path');
	$zip_file_name = $tmp_path.'/'.$file_name.'.zip';
	$zip = new ZipArchive();
	$ret = $zip->open($zip_file_name, ZIPARCHIVE::CREATE | ZIPARCHIVE::OVERWRITE);
	if ($ret != true)
		{
		LARP_trace::trace("Failed to open Zip archive $zip_file_name, error $ret");
		return false;
		}
	if (!$zip->addFromString($file_name, $file_data))
		{
		LARP_trace::trace("Failed to addFromString to Zip archive");
		return false;
		}
	$zip->close();
	return file_get_contents($zip_file_name);
}

//-------------------------------------------------------------------------------
// Get the .sql file inside a .zip file
//
function extract_zip_file($file_path)
{
	LARP_trace::trace("Unzipping $file_path");			
	if (!class_exists('ZipArchive'))
		{
		LARP_trace::trace("PHP ZipArchive is not installed");
		return false;
		}
	$zip = new ZipArchive;	
	$ret = $zip->open($file_path);
	if ($ret != true)
		{
		LARP_trace::trace("Failed to open Zip archive $file_path, error: $ret");
		return false;
		}
	$stat = $zip->statIndex(0);		// should only be one file
	$inner_file_name = $stat['name'];
	LARP_trace::trace(" - Inner file = $inner_file_name");			
	$inner_file_ext = pathinfo($inner_file_name, PATHINFO_EXTENSION);
	if ($inner_file_ext != 'sql')
		{
		LARP_trace::trace("SQL Import: File inside $file_path is $inner_file_name (not .sql)");
		return false;
		}
	$tmp_path = $this->app->get('tmp_path');
	if (!$zip->extractTo($tmp_path))
		{
		LARP_trace::trace("Failed to extract to $tmp_path");
		return false;
		}
	$zip->close();	
	return $tmp_path.'/'.$inner_file_name;
}

}