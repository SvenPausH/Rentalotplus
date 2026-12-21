<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 19 August 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Pagination\Pagination;
use Joomla\Utilities\ArrayHelper;

class RentalotplusModelAttribute extends LARP_model
{
var $_data;
var $_pagination = null;

//-------------------------------------------------------------------------------
// initialise data for a new row
//
function initData()
{
	$this->_data = new stdClass();
	$this->_data->id = 0;
	$this->_data->published = 1;
	$this->_data->searchable = 1;
	$this->_data->attribute_name = '';
	$this->_data->icon = '';
	$this->_data->translations = '';
	return $this->_data;
}
	
//-------------------------------------------------------------------------------
// validate the data
//
function check()
{
    $errors = array();
		
	if (!LARP_Util::is_string($this->_data->attribute_name, 2, LARP_MAX_NAME_LENGTH))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_NAME');
					
	$query = "Select count(*) From `#__rentalot_plus_attributes` Where `attribute_name` = ".$this->_db->Quote($this->_data->attribute_name);
    $query .= ' AND `id` != '.$this->_data->id;
	$count = $this->ladb_loadResult($query);
	if ($count === false)
		$errors[] = $this->ladb_error_text;
	if ($count != 0)
		$errors[] = Text::_('COM_RENTALOTPLUS_NAME_EXISTS');

	if (!empty($this->_data->icon))
		{
		$icon_path = JPATH_SITE.'/'.$this->_data->icon;
		if (!file_exists($icon_path))
			$errors[] = Text::_('COM_RENTALOTPLUS_ERROR_NOT_FOUND').': {site}/'.$this->_data->icon;
		else
			if (getimagesize($icon_path) === false)
				$errors['icon'] = Text::_('COM_RENTALOTPLUS_ICON').' '.Text::_('COM_RENTALOTPLUS_INVALID');
		}
		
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
	$query = 'SELECT * FROM `#__rentalot_plus_attributes` WHERE id = '.$this->_db->Quote($id);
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
// get the list of all published attributes
// - can be called in the front or back end
//
function getAllUnitAttributes($only_searchable = false)
{
	if ($only_searchable)
		$query = "SELECT * FROM `#__rentalot_plus_attributes` WHERE `published` = '1' AND `searchable` = '1' ORDER BY `attribute_name`";
	else
		$query = "SELECT * FROM `#__rentalot_plus_attributes` WHERE `published` = '1' ORDER BY `attribute_name`";

	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
        if ($this->app->isClient('administrator'))
            $this->app->enqueueMessage($this->ladb_error_text, 'error');
        else
            LARP_trace::trace($query.' - '.$this->ladb_error_text);
		return $rows;
		}

    $active_language = '';
    if ($this->app->isClient('site'))
        LARP_Util::get_site_languages($active_language);
        
	$unit_attributes = array();
	foreach ($rows as $row)
		{
		LARP_Util::translate_row($row, $active_language);
		$unit_attributes[$row->id]['aname'] = $row->attribute_name;
        if (empty($row->icon))
            $unit_attributes[$row->id]['icon'] = '';
        else
            $unit_attributes[$row->id]['icon'] = $row->icon;
        $unit_attributes[$row->id]['value'] = 0;
		}

 	return $unit_attributes;
}

//-------------------------------------------------------------------------------
// get a list of attributes for a unit
// - can be called in the front or back end
//
function getOneUnitAttributes($unit_id)
{
	if (!LARP_Util::is_posint($unit_id, false, 1, 9999999))
		return false;
	$query = "SELECT *, IF(`attribute_id`, 1, 0) as `avalue`
					FROM `#__rentalot_plus_attributes` AS A
					LEFT OUTER JOIN `#__rentalot_plus_unitattributes` as UA
					ON A.`id` = UA.`attribute_id`
					AND UA.`unit_id` = ".$this->_db->Quote($unit_id)."
                    ORDER BY `attribute_name`";
	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
        if ($this->app->isClient('administrator'))
            $this->app->enqueueMessage($this->ladb_error_text, 'error');
        else
            LARP_trace::trace($query.' - '.$this->ladb_error_text);
		return $rows;
		}
    $active_language = '';
    if ($this->app->isClient('site'))
        LARP_Util::get_site_languages($active_language);
	$unit_attributes = array();
	foreach ($rows as $row)
		{
        if ($row->published == 0)
            continue;
		LARP_Util::translate_row($row, $active_language);
		$unit_attributes[$row->id]['aname'] = $row->attribute_name;
		$unit_attributes[$row->id]['value'] = $row->avalue;
        if (empty($row->icon))
            $unit_attributes[$row->id]['icon'] = '';
        else
            $unit_attributes[$row->id]['icon'] = $row->icon;
		}
	LARP_trace::trace("getOneUnitAttributes($unit_id)".print_r($unit_attributes,true));
 	return $unit_attributes;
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
	$this->_data->searchable = $jinput->get('searchable', 0, 'int');
	$this->_data->attribute_name = $jinput->get('attribute_name', '', 'STRING');
	$this->_data->icon = $jinput->get('icon', '', 'STRING');
    
    $languages = LARP_Util::get_site_languages();
	foreach ($languages as $tag => $title)
        $this->_data->_translations[$tag]['attribute_name'] = $jinput->get($tag.'_attribute_name', '', 'STRING');

	return $this->_data;
}

//-------------------------------------------------------------------------------
// Store a record
//
function store()
{	
	$this->initData();
	$this->getPostData();				    // get the post data to $this->_data

	if (!$this->check())					// Validate the data
		return false;						// check() may have enqueued an error message

	$this->_data->translations = serialize($this->_data->_translations);	    // the language translations

    $query = $this->ladb_makeQuery($this->_data, '#__rentalot_plus_attributes');

	$result = $this->ladb_execute($query);

	if ($result === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}

	$new_id = $this->_db->insertId();		// if this was an insert, get the id of the new row

	if ($new_id > 0)						// if it was an update
		$this->_data->id = $new_id;			// save the new id in $this->_data

	return true;
}

//-------------------------------------------------------------------------------
// delete one or more attributes
// don't delete attributes with units
//
function delete()
{
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get('cid', array(), 'ARRAY');
	$cids = ArrayHelper::toInteger($cids);
	$message = '';
	foreach ($cids as $cid)
		{

		if ($this->getOne($cid) === false)
			return false;
			
		$query_check = "select count(*) from `#__rentalot_plus_unitattributes` where `attribute_id` = $cid";
		
		$count = $this->ladb_loadResult($query_check);
		
		if ($count === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		if ($count != 0)
			{
			$message = Text::_("COM_RENTALOTPLUS_ATTRIBUTE_NO_DELETE_UNIT");
			continue;
			}			

		$query = "delete from `#__rentalot_plus_attributes` where `id` = $cid";
		$count = $this->ladb_execute($query);
		if ($count === false)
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

	return true;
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
// Get the list of Attributes for the main Attribute list screen
//
function getList()
{
// get the filter states, order states, and pagination variables

	$filter_state = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
  	$limit = $this->app->get('list_limit');
	$limitstart = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.attribute', 'limitstart', 0, 'int');
	$limitstart = ($limit != 0 ? (floor($limitstart / $limit) * $limit) : 0); // In case limit has been changed

// build the query

	$query_count = "Select count(*) ";
	$query_cols  = "Select * ";
	$query_from  = "From `#__rentalot_plus_attributes`";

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

	$query_order = " Order by `attribute_name`";

// get the total row count

	$count_query = $query_count.$query_from.$query_where;
	$total = $this->ladb_loadResult($count_query);
	
	if ($total === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return $total;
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
// Publish or unpublish items
//
function publish($p)					
{
	if (($p != 0) && ($p != 1))
		return;
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get( 'cid', array(), 'ARRAY' );

	foreach ($cids as $cid)
		{
		$result = $this->ladb_execute("UPDATE `#__rentalot_plus_attributes` SET `published` = $p WHERE `id` = ".$cid);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
		
	return true;
}

//-------------------------------------------------------------------------------
// Make attributes searchable or unsearchable
//
function searchable($p)					
{
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get( 'cid', array(), 'ARRAY' );
	$cids = ArrayHelper::toInteger($cids);

	foreach ($cids as $cid)
		{
		$result = $this->ladb_execute("UPDATE `#__rentalot_plus_attributes` SET `searchable` = $p WHERE `id` = ".$cid);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
		
	return true;
}

//-------------------------------------------------------------------------------
// Save Unit Attributes
//
function storeAttributes($unit_id, $attributes)
{
	$check_list = '';
	foreach ($attributes as $key => $value)
		{
		if ($value > 0)
			{
			$query = "Insert into `#__rentalot_plus_unitattributes` (`unit_id`, `attribute_id`) 
						Values ($unit_id, ".$key.")
						On Duplicate Key Update `unit_id`=".$this->_db->Quote($unit_id).", `attribute_id`=".$this->_db->Quote($key);
			$result = $this->ladb_execute($query);
			if ($result === false)
				{
				$this->app->enqueueMessage($this->ladb_error_text, 'error');
				continue;
				}
			$check_list .= $key.",";			
			}
		}

// Delete any entries which do not match the ones that we have updated / inserted
		
	$query = "Delete from `#__rentalot_plus_unitattributes` Where `unit_id` = ".$this->_db->Quote($unit_id);
	if ($check_list != '')				// If not blank, use check_list else delete all
		{
		$check_list = substr($check_list,0,(strlen($check_list)-1)); 		// Remove trailing comma
		$query .= " and (`attribute_id` not in (".$check_list."))";
		}
		
	$result = $this->ladb_execute($query);
	if ($result === false)
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
}

}