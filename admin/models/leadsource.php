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

class RentalotplusModelLeadsource extends LARP_model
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
	$this->_data->leadsource_name = '';
	$this->_data->translations = '';
	if (LARP_Util::ensure_column('#__rentalot_plus_leadsources', 'price_list', "tinyint(1) NOT NULL DEFAULT 0"))
		$this->_data->price_list = 0;			// 0 = standard price, 1 = price list 1, 2 = price list 2
	return $this->_data;
}
	
//-------------------------------------------------------------------------------
// validate the data
//
function check()
{
    $errors = array();
		
	if (!LARP_Util::is_string($this->_data->leadsource_name, 2, 60))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_NAME');

	$query = "Select count(*) From `#__rentalot_plus_leadsources` Where leadsource_name = ".$this->_db->Quote($this->_data->leadsource_name);
    $query .= ' AND `id` != '.$this->_data->id;
	
	$count = $this->ladb_loadResult($query);
	
	if ($count === false)
		$errors[] = $this->ladb_error_text;
		
	if ($count != 0)
		$errors[] = Text::_('COM_RENTALOTPLUS_NAME_EXISTS');
        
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
// this is only used in the back end so we don't handle front end translations here
//
function getOne($id)
{
	$query = 'SELECT * FROM `#__rentalot_plus_leadsources` WHERE id = '.$this->_db->Quote($id);
	$this->_data = $this->ladb_loadObject($query);

	if (empty($this->_data))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_RECORD_NOT_FOUND'), 'error');
		return false;
		}

	$this->_data->_translations = unserialize($this->_data->translations, ['allowed_classes' => ['stdClass']]);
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
	$this->_data->leadsource_name = $jinput->get('leadsource_name', '', 'string');
	if (isset($this->_data->price_list))
		$this->_data->price_list = min(2, max(0, $jinput->get('price_list', 0, 'int')));
    
    $languages = LARP_Util::get_site_languages();
	foreach ($languages as $tag => $title)
        $this->_data->_translations[$tag]['leadsource_name'] = $jinput->get($tag.'_leadsource_name', '', 'string');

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
	
	$this->_data->translations = serialize($this->_data->_translations);	    // the language translations
    
    $query = $this->ladb_makeQuery($this->_data, '#__rentalot_plus_leadsources');
			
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
// delete one or more lead sources
//
function delete()
{
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get( 'cid', array(), 'ARRAY' );
	$cids = ArrayHelper::toInteger($cids);
	$message = '';
	foreach ($cids as $cid)
		{
		if ($this->getOne($cid) === false)
			return false;
			
		$query_enq_check = "select count(*) from `#__rentalot_plus_enquiries` where leadsource_id = $cid";
		$query_booking_check = "select count(*) from `#__rentalot_plus_bookings` where leadsource_id = $cid";
		
		// Any enquiries with this leadsource?
		$count = $this->ladb_loadResult($query_enq_check);
		if ($count === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		if ($count != 0)
			{
			$message = Text::_('COM_RENTALOTPLUS_LEADSOURCE_NO_DELETE_ITEMS');
			continue;
			}			
		
		// Any bookings with this leadsource?
		$count = $this->ladb_loadResult($query_booking_check);
		if ($count === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		if ($count != 0)
			{
			$message = Text::_('COM_RENTALOTPLUS_LEADSOURCE_NO_DELETE_ITEMS');
			continue;
			}			
		
		$query = "delete from `#__rentalot_plus_leadsources` where id = $cid";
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
// Get the list of LeadSources for the main LeadSource list screen
//
function getList()
{
// get the filter states, order states, and pagination variables

	$filter_state = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
  	$limit = $this->app->get('list_limit');
	$limitstart = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.leadsource', 'limitstart', 0, 'int');
	$limitstart = ($limit != 0 ? (floor($limitstart / $limit) * $limit) : 0); // In case limit has been changed

// build the query

	$query_count = "Select count(*) ";
	$query_cols  = "Select * ";
	$query_from  = "From `#__rentalot_plus_leadsources`";

// where

	$query_where = " Where 1";

	if ($filter_state == 'P')
		{
		$query_where .= " And `published`=1";
		}

	if ($filter_state == 'U')
		{
		$query_where .= " And `published`=0";
		}

// order by			

	$query_order = " Order by `leadsource_name`";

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
// Get an array of all LeadSources for the dropdown LeadSource selector
// Get all Leadsources (back end) or only those published (front-end)
// If $extra is non-blank, it is added as an extra item in the array
//
function getLeadSourceArray($published='', $extra='')
{
    $leadsources = array();
	if (strcasecmp($published,'all') == 0)
		$query_where = " Where 1";
	else
		$query_where = " Where `published` = '1'";
	$query = "Select * From `#__rentalot_plus_leadsources` $query_where Order By `leadsource_name`";
	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return $leadsources;
		}
    $active_language = '';
    if ($this->app->isClient('site'))
        LARP_Util::get_site_languages($active_language);
	if ($extra != '')
		$leadsources[0] = $extra;		
	foreach ($rows as $row)
        {
		LARP_Util::translate_row($row, $active_language);
		$leadsources[$row->id] = $row->leadsource_name;
        }
	return $leadsources;
}

//-------------------------------------------------------------------------------
// get a lead source name in a specific language
//
function getLeadsourceName($id, $language)
{
	if (empty($id))
		return '';

	$query = 'SELECT `leadsource_name`, `translations` FROM `#__rentalot_plus_leadsources` WHERE `id` = '.$this->_db->Quote($id);
	$data = $this->ladb_loadObject($query);
	if (empty($data))
		{
        LARP_trace::trace("getLeadsourceName() called with invalid ID $id");
		return $id;
		}
        
    if (empty($language) || empty($data->translations))
		return $data->leadsource_name;

    $translations = unserialize($data->translations, ['allowed_classes' => ['stdClass']]);

	if (!empty($translations[$language]) && !empty($translations[$language]['leadsource_name']))
		return $translations[$language]['leadsource_name'];

	return $data->leadsource_name;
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
		$result = $this->ladb_execute("UPDATE `#__rentalot_plus_leadsources` SET `published` = $p WHERE `id` = ".$cid);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
	return true;
}

}