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

class RentalotplusModelLog extends LARP_model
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
	$this->_data->log_type = 0;
	$this->_data->title = '';
	$this->_data->detail = '';
	return $this->_data;
}
	
//-------------------------------------------------------------------------------
// get an existing row
// return false with an error if we couldn't find it
//
function getOne($id)
{
	$query = 'SELECT * FROM `#__rentalot_plus_log` WHERE id = '.$this->_db->Quote($id);
	$this->_data = $this->ladb_loadObject($query);

	if (empty($this->_data))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_RECORD_NOT_FOUND'), 'error');
		return false;
		}

	return $this->_data;
}

//-------------------------------------------------------------------------------
// Create a record
//
function create_new($log_type, $title = '', $detail = '')
{
    $this->initData();
    $this->_data->log_type = $log_type;
    $this->_data->title = $title;
    $this->_data->detail = $detail;
    
    $query = $this->ladb_makeQuery($this->_data, '#__rentalot_plus_log');
			
	$result = $this->ladb_execute($query);
	
	if ($result === false)
		{
		LARP_trace::trace("log insert error: $query \n -> ".$this->ladb_error_text);
		return false;
		}

	$new_id = $this->_db->insertId();	// if this was an insert, get the id of the new row
	if ($new_id > 0)
		$this->_data->id = $new_id;		// save the new id in $this->_data

	return true;
}

//-------------------------------------------------------------------------------
// Return a pointer to the pagination object
//
function getPagination()
{
	if ($this->_pagination == Null)
		$this->_pagination = new Pagination(0,0,0);
	return $this->_pagination;
}

//-------------------------------------------------------------------------------
// Get the list of Log entries
//
function getList()
{
// get the filter states, order states, and pagination variables

	$limit = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.log_limit', 'log_limit', $this->app->get('list_limit'), 'int');
	if ($limit > 500)
		$limit = 500;
	$limitstart = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.log', 'limitstart', 0, 'int');
	$limitstart = ($limit != 0 ? (floor($limitstart / $limit) * $limit) : 0); // In case limit has been changed
	$search = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.log_search','log_search','','string');
	$search	 = mb_strtolower($search);

// build the query

	$query_count = "Select count(*) ";
	$query_cols  = "Select * ";
	$query_from  = "From `#__rentalot_plus_log`";

// where

	$query_where = " Where 1";
    
    if ($search != '')
        {
        if (is_numeric(substr($search,0,4)))
			{
			if (LARP_Util::validDate($search))					// YYYY-MM-DD
	            $query_where .=  " AND DATE(`date_time`) = ".$this->_db->Quote($search);
			if ((strlen($search) == 7) && LARP_Util::validDate($search.'-01'))			// YYYY-MM
				{
				$search_year = substr($search,0,4);
				$search_month = substr($search,5,2);
				$query_where .= " AND YEAR(`date_time`) = $search_year AND MONTH(`date_time`) = $search_month ";
				}
			if (strlen($search) == 4)							// YYYY
				$query_where .= " AND YEAR(`date_time`) = $search ";
			}
        else
            {
            $quoted_search_string = $this->_db->Quote('%'.$search.'%');
            $query_where .= " AND (lower(`title`) Like ".$quoted_search_string." OR lower(`detail`) Like ".$quoted_search_string.")";
            }
        }

// order by			

	$query_order = " Order by `id` DESC";
    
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

// data	

	$main_query = $query_cols.$query_from.$query_where.$query_order;
	$this->_data = $this->ladb_loadObjectList($main_query, $limitstart, $limit);
	if ($this->_data === false)
		$this->app->enqueueMessage($this->ladb_error_text, 'error');

	return $this->_data;
}

//-------------------------------------------------------------------------------
// delete one or more items
//
function delete()
{
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get( 'cid', array(), 'ARRAY' );
	$cids = ArrayHelper::toInteger($cids);
	foreach ($cids as $cid)
		{
		$query = "delete from #__rentalot_plus_log where id = $cid";
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}

	return true;
}

}