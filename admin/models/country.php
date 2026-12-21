<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Pagination\Pagination;
use Joomla\Utilities\ArrayHelper;

class RentalotplusModelCountry extends LARP_model
{
var $_data;
var $_pagination = null;

//-------------------------------------------------------------------------------
// initialise the data
//
function initData()
{
	$this->_data = new stdClass();
	$this->_data->id = 0;
	$this->_data->published = 1;
	$this->_data->country_name = '';
	$this->_data->country_code = '';
	return $this->_data;
}
	
//-------------------------------------------------------------------------------
// validate the data
//
function check()
{
    $errors = array();
		
	if (!LARP_Util::is_string($this->_data->country_name, 2, 60))
		$errors[0] = Text::_('COM_RENTALOTPLUS_INVALID_NAME');

	if (!LARP_Util::is_string($this->_data->country_code, 2, 2))
		$errors[1] = Text::_('COM_RENTALOTPLUS_INVALID_CODE');

	if (!ctype_alpha($this->_data->country_code))
		$errors[1] = Text::_('COM_RENTALOTPLUS_INVALID_CODE');

// Check Country Name unique

	$query = "Select count(*) From `#__rentalot_plus_countries` Where `country_name` = ".$this->_db->Quote($this->_data->country_name);
    $query .= ' AND `id` != '.$this->_data->id;
	
	$count = $this->ladb_loadResult($query);
	
	if ($count === false)
		$errors[] = $this->ladb_error_text;
		
	if ($count != 0)
		$errors[] = Text::_('COM_RENTALOTPLUS_NAME_EXISTS');

// Check Country Code unique
		
	$query = "Select count(*) From `#__rentalot_plus_countries` Where `country_code` = ".$this->_db->Quote($this->_data->country_code);
    $query .= ' AND `id` != '.$this->_data->id;
	
	$count = $this->ladb_loadResult($query);
	
	if ($count === false)
		$errors[] = $this->ladb_error_text;
		
	if ($count != 0)
		$errors[] = Text::_('COM_RENTALOTPLUS_COUNTRY_CODE_EXISTS');

	if (!empty($errors))
		{
		$this->app->enqueueMessage(implode('<br>',$errors), 'error');
		return false;
		}
    return true;
}
	
//-------------------------------------------------------------------------------
// get an existing row
// return false with an error if we couldn't find it
//
function getOne($id)
{
	$query = 'SELECT * FROM `#__rentalot_plus_countries` WHERE id = '.$this->_db->Quote($id);
	$this->_data = $this->ladb_loadObject($query);

	if (empty($this->_data))
		{
		$this->app->enqueueMessage("$query - ".$this->ladb_error_text, 'error');
		return false;
		}
        
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Get the post data, copy it to $this->_data, and return it
//
function getPostData()
{	
	$this->initData();
	$jinput = Factory::getApplication()->input;
	$this->_data->id = $jinput->get('id', 0, 'int');
	$this->_data->published = $jinput->get('published', 0, 'int');
	$this->_data->country_name = $jinput->get('country_name', '', 'STRING');
	$this->_data->country_code = strtoupper($jinput->get('country_code', '', 'STRING'));
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Store a record
//
function store()
{	
	$this->getPostData();				// get the post data to $this->_data
	
	if (!$this->check())				// Validate the data
		return false;					// check() may have enqueued an error message
	
    $query = $this->ladb_makeQuery($this->_data, '#__rentalot_plus_countries');
	$result = $this->ladb_execute($query);
	
	if ($result === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}

	$new_id = $this->_db->insertId();	// if this was an insert, get the id of the new row
	if ($new_id > 0)
		$this->_data->id = $new_id;		// save the new id in $this->_data

	return true;
}

//-------------------------------------------------------------------------------
// delete one or more countries
//
function delete()
{
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get( 'cid', array(), 'ARRAY' );
	$cids = ArrayHelper::toInteger($cids);
	$message = '';
	foreach ($cids as $cid)
		{
		$check = $this->getOne($cid);
		if ($check === false)
			return false;
			
		$query_booking_check = "select count(*) from `#__rentalot_plus_bookings` where country = '".$check->country_code."'";
		
		// Any bookings with this country?
		$count = $this->ladb_loadResult($query_booking_check);
		if ($count === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		if ($count != 0)
			{
			$message = Text::_('COM_RENTALOTPLUS_COUNTRY_NO_DELETE_ITEMS');
			continue;
			}			
		
		$query = "delete from `#__rentalot_plus_countries` where id = $cid";
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
		
	if ($message != '')
		{
		$this->app->enqueueMessage($message);
		return false;
		}

	return $ret;
}

//-------------------------------------------------------------------------------
// Return a pointer to our pagination object
// This should normally be called after getList()
//
function getPagination()
{
	if ($this->_pagination == Null)
		$this->_pagination = new Pagination(0,0,0);
	return $this->_pagination;
}

//-------------------------------------------------------------------------------
// Get the list of Countries for the main Countries list screen
//
function getList()
{
// get the filter states, order states, and pagination variables

	$filter_state = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
  	$limit = $this->app->get('list_limit');
	$limitstart = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.country', 'limitstart', 0, 'int');
	$limitstart = ($limit != 0 ? (floor($limitstart / $limit) * $limit) : 0); // In case limit has been changed
	$country_search = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.country_search','country_search','','string');
	$country_search	 = mb_strtolower($country_search);

// build the query

	$query_count = "Select count(*) ";
	$query_cols  = "Select * ";
	$query_from  = "From `#__rentalot_plus_countries`";

// where

	$query_where = " Where 1";
	$quoted_search_string = $this->_db->Quote('%'.$country_search.'%');
	
	if (strlen($country_search) == 2)
		$query_where .= " AND (lower(country_code) Like ".$quoted_search_string." OR lower(country_name) Like ".$quoted_search_string.")";
		
	if (strlen($country_search) > 2)
		$query_where .= " AND lower(country_name) Like ".$quoted_search_string;

	if ($country_search == '')
		{
		if ($filter_state == 'P')
			{
			$query_where .= " And published=1";
			}

		if ($filter_state == 'U')
			{
			$query_where .= " And published=0";
			}
		}

// order by			

	$query_order = " Order by country_name";

// get the total row count

	$count_query = $query_count.$query_from.$query_where;
	$total = $this->ladb_loadResult($count_query);
	if ($total === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}

	if ($limitstart > $total)
		$limitstart = 0;

// setup the pagination object

	$this->_pagination = new Pagination($total, $limitstart, $limit);

// get the data	

	$main_query = $query_cols.$query_from.$query_where.$query_order;
	$this->_data = $this->ladb_loadObjectList($main_query, $limitstart, $limit);
	if ($this->_data === false)
		$this->app->enqueueMessage($this->ladb_error_text, 'error');

	return $this->_data;
}

//-------------------------------------------------------------------------------
// Get an array of all Countries for the dropdown Countries selector
// Get all Countries (back end) or only those published (front-end)
// If $extra is non-blank, it is added as an extra item in the array
//
function getCountryArray($published='', $extra='')
{
    $countries = array();
	if (strcasecmp($published,'all') == 0)
		$query_where = " Where 1";
	else
		$query_where = " Where published = '1'";
	$query = "Select `id`, `country_name`, `country_code` From `#__rentalot_plus_countries` $query_where order by `country_name`";
	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return $countries;
		}
	if ($extra != '')
		$countries[0] = $extra;		
	foreach ($rows as $row)
		$countries[$row->country_code] = $row->country_name;
	return $countries;
}

//-------------------------------------------------------------------------------
// Publish or Unpublish the selected items
//
function publish($p)					
{
	if (($p != 0) && ($p != 1))
		return;
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get( 'cid', array(), 'ARRAY' );
	$cids = ArrayHelper::toInteger($cids);

	foreach ($cids as $cid)
		{
		$result = $this->ladb_execute("UPDATE `#__rentalot_plus_countries` SET `published` = $p WHERE `id` = ".$cid);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
	return true;
}

}