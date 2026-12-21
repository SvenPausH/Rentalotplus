<?php
/********************************************************************
Product 	: RentalotPlus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Factory;

class LARP_model extends BaseDatabaseModel
{
var $app;
var $db;
var $ladb_error_text;
var $ladb_error_code;

function __construct()
{
	parent::__construct();
	$this->app = Factory::getApplication();
	$this->db = $this->_db;		// make this public
}

//-------------------------------------------------------------------------------
// Execute a SQL query and return true if it worked, false if it failed
//
function ladb_execute($query)
{
	try
		{
		$this->_db->setQuery($query);
		$this->_db->execute();
		}
	catch (RuntimeException $e)
		{
	    $this->ladb_error_text = $e->getMessage();
	    $this->ladb_error_code = $e->getCode();
		return false;
		}
	return true;
}

//-------------------------------------------------------------------------------
// Get a single value from the database and return it, or false if an error occurs
// - if the row is not found this returns NULL (not false)
//
function ladb_loadResult($query)
{
	try
		{
		$this->_db->setQuery($query);
		$result = $this->_db->loadResult();
		}
	catch (RuntimeException $e)
		{
	    $this->ladb_error_text = $e->getMessage();
	    $this->ladb_error_code = $e->getCode();
		return false;
		}
	return $result;
}

//-------------------------------------------------------------------------------
// Get a row from the database as an object and return it, or false if an error occurs
// - if the row is not found this returns NULL (not false)
//
function ladb_loadObject($query)
{
	try
		{
		$this->_db->setQuery($query);
		$result = $this->_db->loadObject();
		}
	catch (RuntimeException $e)
		{
	    $this->ladb_error_text = $e->getMessage();
	    $this->ladb_error_code = $e->getCode();
		return false;
		}
	return $result;
}

//-------------------------------------------------------------------------------
// Get an array of rows from the database and return it, or false if an error occurs
// - if no rows are found this returns an empty array (not false)
//
function ladb_loadObjectList($query, $limitstart = 0, $limit = 0)
{
	try
		{
		$this->_db->setQuery($query, $limitstart, $limit);
		$result = $this->_db->loadObjectList();
		}
	catch (RuntimeException $e)
		{
	    $this->ladb_error_text = $e->getMessage();
	    $this->ladb_error_code = $e->getCode();
		return false;
		}
	return $result;
}

//-------------------------------------------------------------------------------
// Lock a table
//
function ladb_lockTable($table_name)
{
	try
		{
		$this->_db->lockTable($table_name);
		}
	catch (RuntimeException $e)
		{
	    $this->ladb_error_text = $e->getMessage();
	    $this->ladb_error_code = $e->getCode();
		return false;
		}
	return true;
}

//-------------------------------------------------------------------------------
// Unlock tables
//
function ladb_unlock()
{
	try
		{
		$this->_db->unlockTables();
		}
	catch (RuntimeException $e)
		{
	    $this->ladb_error_text = $e->getMessage();
	    $this->ladb_error_code = $e->getCode();
		return false;
		}
	return true;
}

//-------------------------------------------------------------------------------
// set the database date language
//
function setDbLanguage()
{
	$langObj = Factory::getLanguage();
	$lang = $langObj->get('tag');
	$lang[2] = '_';
	$this->ladb_execute("SET lc_time_names = '$lang';");
}

//-------------------------------------------------------------------------------
// get the current database time
// can be called from anywhere, not just models
//
static function getDatabaseDateTime()
{
	$db	= Factory::getDBO();
	$db->setQuery('Select NOW()');
	return $db->loadResult();
}

//-------------------------------------------------------------------------------
// create an insert or update query, using the properties of the object passed in
//  (ignoring properties that start with an underscore)
// $noquote is an optional array of column names not to be quoted
//
function ladb_makeQuery($data, $table_name, $noquote=array())
{
	$comma = '';
	if (empty($data->id))
		{
		$column_list = '';
		$value_list = '';
		foreach ($data as $column_name => $value)
			{
			if ($column_name == 'id')
				continue;
			if (substr($column_name,0,1) == '_')				// column names beginning with '_' are not stored in the table
				continue;
			$column_list .= $comma."`".$column_name."`";
			if (!in_array($column_name,$noquote))
				$value = $this->_db->Quote($value);
			$value_list .= $comma.$value;
			$comma = ', ';
			}
		$query = "INSERT INTO `".$table_name."` ($column_list) VALUES ($value_list)";
		}
	else
		{
		$update_list = '';
		foreach ($data as $column_name => $value)
			{
			if ($column_name == 'id')
				continue;
			if (substr($column_name,0,1) == '_')				// column names beginning with '_' are not stored in the table
				continue;
			if (!in_array($column_name,$noquote))
				$value = $this->_db->Quote($value);
			$update_list .= $comma."`".$column_name."` = ".$value;
			$comma = ', ';
			}
		$query = "UPDATE `".$table_name."` SET $update_list WHERE `id` = ".$data->id;
		}
	
	return $query;
}

//-------------------------------------------------------------------------------
// set null or zero dates or numbers to an empty string for display purposes
//
function ladb_blank($elements)
{
    foreach ($elements as &$element)
        if (empty($this->_data->$element) || (strcasecmp($this->_data->$element,'null') == 0))
            $this->_data->$element = '';
}

//-------------------------------------------------------------------------------
// set any blank dates to NULL to avoid database errors in strict sql mode
//
function ladb_null_dates($elements)
{
    $noquote = array();
    foreach ($elements as &$element)
        if (empty($this->_data->$element))
            {
            $this->_data->$element = 'NULL';
            $noquote[] = $element;
            }
    return $noquote;
}

//-------------------------------------------------------------------------------
// set any blank amounts to 0 to avoid database errors in strict sql mode
//
function ladb_zero_amounts($elements)
{
    foreach ($elements as &$element)
        if (empty($this->_data->$element))
            $this->_data->$element = 0;
}

}