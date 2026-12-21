<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 29 February 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Pagination\Pagination;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Table\Table;

class RentalotplusModelUnit extends LARP_model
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
	$this->_data->ordering = 0;
	$this->_data->max_people = 0;
	$this->_data->unit_name = '';
	$this->_data->description = '';
	$this->_data->short_description = '';
    $this->_data->latitude = '';
    $this->_data->longitude = '';
    $this->_data->bookable_online = 1;
    $this->_data->min_nights = 0;
    $this->_data->max_nights = 0;
    $this->_data->security_deposit = 100;
	$this->_data->translations = '';
	$this->_data->period_data = '';
	$this->_data->account_group = '';
	$this->_data->booking_terms_template = 0;
	$this->_data->uopa_basis = 0;
	$this->_data->uopa_base = 0;
	$this->_data->uopa_amount = 0;
	return $this->_data;
}
	
//-------------------------------------------------------------------------------
// Initialise `ordering` to one more than the highest current value
//
function initOrdering()
{
	$max_ordering = $this->ladb_loadResult("SELECT MAX(`ordering`) FROM `#__rentalot_plus_units`");
	if ($max_ordering)
	    $this->_data->ordering = $max_ordering + 1;
	else
	    $this->_data->ordering = 1;
}

//-------------------------------------------------------------------------------
// validate the data
//
function check()
{
	$errors = array();

	if (!LARP_Util::is_string($this->_data->unit_name, 2, LARP_MAX_NAME_LENGTH))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_NAME');
		
	if (!LARP_Util::is_posint($this->_data->max_people))
		$errors[] = Text::_('COM_RENTALOTPLUS_NUM_POSITIVE').': '.Text::_('COM_RENTALOTPLUS_MAX_PEOPLE');		
		
	If ($this->_data->max_people == '')
		$this->_data->max_people = 0;
		
	$query = "Select count(*) From `#__rentalot_plus_units` Where `unit_name` = ".$this->_db->Quote($this->_data->unit_name);
    $query .= ' AND `id` != '.$this->_data->id;
    
	$count = $this->ladb_loadResult($query);
	
	if ($count === false)
		$errors[] = $this->ladb_error_text;
		
	if ($count != 0)
		$errors[] = Text::_('COM_RENTALOTPLUS_NAME_EXISTS');
		
	if (!LARP_Util::is_number($this->_data->latitude, true, -90, 90))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_LATITUDE');

	if (!LARP_Util::is_number($this->_data->longitude, true, -180, 180))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_LONGITUDE');

	if (!LARP_Util::is_posint($this->_data->min_nights))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' ('.Text::_('COM_RENTALOTPLUS_MIN_NIGHTS').')';	      	      
		
	if (!LARP_Util::is_posint($this->_data->max_nights))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' ('.Text::_('COM_RENTALOTPLUS_MAX_NIGHTS').')';	      	      
		
	if (!LARP_Util::is_number($this->_data->security_deposit))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' ('.Text::_('COM_RENTALOTPLUS_SECURITY_DEPOSIT').')';	      

    $account_groups = explode(',',$this->_data->account_group);
    if (count($account_groups) > 2)
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' ('.Text::_('COM_RENTALOTPLUS_ACCOUNT_GROUP').')';
    foreach ($account_groups as $account_group)
        if (!LARP_Util::is_posint($account_group))
            $errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' ('.Text::_('COM_RENTALOTPLUS_ACCOUNT_GROUP').')';

	if (!LARP_Util::is_posint($this->_data->booking_terms_template))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' ('.Text::_('COM_RENTALOTPLUS_TERMS_AND_CONDITIONS').')';	      	      

	if (!LARP_Util::is_number($this->_data->uopa_amount, true, -9999999, 9999999))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' ('.Text::_('COM_RENTALOTPLUS_OCCUPANCY_ADJUSTMENT').' - '.Text::_('COM_RENTALOTPLUS_AMOUNT').')';	      

// periods with years: valid years, start not after the end

	$period_data = @unserialize($this->_data->period_data ?? '', ['allowed_classes' => ['stdClass']]);
	if (is_object($period_data))
		for ($i=1; $i <= 5; $i++)
			{
			$year_from = (string) ($period_data->{'yyyy_from_'.$i} ?? '');
			$year_to = (string) ($period_data->{'yyyy_to_'.$i} ?? '');
			if (($year_from === '') && ($year_to === ''))
				continue;
			if (!LARP_Util::is_posint($year_from, false, 2000, 2099) || !LARP_Util::is_posint($year_to, false, 2000, 2099))
				{
				$errors[] = Text::sprintf('COM_RENTALOTPLUS_PERIOD_YEAR_INVALID', $i);
				continue;
				}
			$from = sprintf('%04d-%02d-%02d', $year_from, $period_data->{'mm_from_'.$i}, $period_data->{'dd_from_'.$i});
			$to = sprintf('%04d-%02d-%02d', $year_to, $period_data->{'mm_to_'.$i}, $period_data->{'dd_to_'.$i});
			if ($from > $to)
				$errors[] = Text::sprintf('COM_RENTALOTPLUS_PERIOD_START_AFTER_END', $i);
			}

// verify any calls to our plugins (should return a blank string)

	$error = self::verify_plugin_calls($this->_data->description);
	if ($error != '')
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_PLUGIN_CALL').': '.htmlspecialchars($error);

// if any messages were stored in the $errors array, show them as a single error message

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
function getOne($unit_id)
{
	if (!LARP_Util::is_posint($unit_id, false, 1, 9999999))
		{
        LARP_trace::trace("Unit getOne called with non-numeric unit_id [$unit_id]");
		return false;
		}

    if ($this->app->isClient('site'))              // if called from the front end
		$this->stats_hit($unit_id);                // update daily stats

	$query = 'SELECT * FROM `#__rentalot_plus_units` WHERE `id` = '.$this->_db->Quote($unit_id);
	$this->_data = $this->ladb_loadObject($query);
	if (empty($this->_data))
		{
        LARP_trace::trace("Unit model getOne() called with invalid Unit ID $unit_id");
		if ($this->app->isClient('administrator'))
			$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_RECORD_NOT_FOUND'), 'error');
		return false;
		}
        
    if ($this->app->isClient('administrator'))
		{
		if (empty($this->_data->translations))
			$this->_data->_translations = '';
		else
			$this->_data->_translations = unserialize($this->_data->translations, ['allowed_classes' => ['stdClass']]);
		}

    if ($this->app->isClient('site'))
        {
	    $active_language = '';
        $languages = LARP_Util::get_site_languages($active_language);
		LARP_Util::translate_row($this->_data, $active_language);
		unset($this->_data->translations);
        }
            
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Get the post data, copy it to $this->_data, and return it
//
function getPostData()
{	
	$jinput = Factory::getApplication()->input;
	$this->_data = LARP_admin::get_form_data('unit','details');
	$this->_data->id = $jinput->get('id', 0, 'int');
	$this->_data->ordering = $jinput->get('ordering', 0, 'int');
	$this->_data->published = $jinput->get('published', 0, 'int');
	$this->_data->description = $jinput->get('description', '', 'raw');
	$this->_data->short_description = $jinput->get('short_description', '', 'raw');
	if (!Factory::getApplication()->getIdentity()->authorise('core.admin'))							// if not Super Admin
		{
		$safeHtmlFilter = InputFilter::getInstance(array(), array(), 1, 1);
		$this->_data->description = $safeHtmlFilter->clean($this->_data->description, 'html');
		$this->_data->short_description = $safeHtmlFilter->clean($this->_data->short_description, 'html');
		}
	$this->_data->_attributes = $jinput->get('attrib',  array(), 'ARRAY');
    
    $languages = LARP_Util::get_site_languages();
	foreach ($languages as $tag => $title)
        {
        $this->_data->_translations[$tag]['unit_name'] = $jinput->get($tag.'_unit_name', '', 'STRING');
        $this->_data->_translations[$tag]['description'] = $jinput->get($tag.'_description', '', 'raw');
        $this->_data->_translations[$tag]['short_description'] = $jinput->get($tag.'_short_description', '', 'raw');
		if (!Factory::getApplication()->getIdentity()->authorise('core.admin'))
			{
			$this->_data->_translations[$tag]['description'] = $safeHtmlFilter->clean($this->_data->_translations[$tag]['description'], 'html');
			$this->_data->_translations[$tag]['short_description'] = $safeHtmlFilter->clean($this->_data->_translations[$tag]['short_description'], 'html');
			}
        }

// get the period data and force the dates to be valid

	$period_data = LARP_admin::get_form_data('unit','period_data');
	for ($i=1; $i <= 5; $i++)
		{
		$day_from_field = 'dd_from_'.$i;
		$month_from_field = 'mm_from_'.$i;
		$day_to_field = 'dd_to_'.$i;
		$month_to_field = 'mm_to_'.$i;
		$security_deposit_field = 'security_deposit_'.$i;
		if ($period_data->$day_from_field < 1)
			$period_data->$day_from_field = 1;
		if ($period_data->$day_from_field > 31)
			$period_data->$day_from_field = 31;
		if (in_array($period_data->$month_from_field, array(4,6,9,11)) && ($period_data->$day_from_field > 30))
			$period_data->$day_from_field = 30;
		if ( ($period_data->$month_from_field == 2) && ($period_data->$day_from_field > 29))
			$period_data->$day_from_field = 29;
		if ($period_data->$day_to_field < 1)
			$period_data->$day_to_field = 1;
		if ($period_data->$day_to_field > 31)
			$period_data->$day_to_field = 31;
		if (in_array($period_data->$month_to_field, array(4,6,9,11)) && ($period_data->$day_to_field > 30))
			$period_data->$day_to_field = 30;
		if ( ($period_data->$month_to_field == 2) && ($period_data->$day_to_field > 28))
			$period_data->$day_to_field = 28;
		if (!is_numeric($period_data->$security_deposit_field))
			$period_data->$security_deposit_field = '';

	// optional years: empty = every year, as before; if only one year is given, the other one follows from it
		$year_from_field = 'yyyy_from_'.$i;
		$year_to_field = 'yyyy_to_'.$i;
		$year_from = trim((string) ($period_data->$year_from_field ?? ''));
		$year_to = trim((string) ($period_data->$year_to_field ?? ''));
		$year_from = (($year_from === '') || ($year_from === '0')) ? '' : $year_from;
		$year_to = (($year_to === '') || ($year_to === '0')) ? '' : $year_to;
		$from_md = sprintf('%02d-%02d', $period_data->$month_from_field, $period_data->$day_from_field);
		$to_md = sprintf('%02d-%02d', $period_data->$month_to_field, $period_data->$day_to_field);
		if (($year_from !== '') && ($year_to === '') && ctype_digit($year_from))
			$year_to = (string) (($to_md >= $from_md) ? (int) $year_from : (int) $year_from + 1);
		if (($year_to !== '') && ($year_from === '') && ctype_digit($year_to))
			$year_from = (string) (($from_md <= $to_md) ? (int) $year_to : (int) $year_to - 1);
		$period_data->$year_from_field = $year_from;
		$period_data->$year_to_field = $year_to;
		}		
	$this->_data->period_data = serialize($period_data);
        
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Store a record
//
function store()
{	
	if (!$this->check())				// Validate the data
		return false;					// check() may have enqueued an error message
		
	$this->_data->translations = serialize($this->_data->_translations);	    // the language translations

    $this->ladb_zero_amounts(array('ordering','max_people','min_nights','max_nights','security_deposit','bookable_online','latitude','longitude'));
    
    $query = $this->ladb_makeQuery($this->_data, '#__rentalot_plus_units');
    
	$result = $this->ladb_execute($query);
	
	if ($result === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text.'<br>'.substr($query,0,60).'...', 'error');
		return false;
		}

	$new_id = $this->_db->insertId();	// if this was an insert, get the id of the new row
	if ($new_id > 0)
		$this->_data->id = $new_id;		// save the new id in $this->_data

	return true;
}

//-------------------------------------------------------------------------------
// delete one or more units
// don't delete units with bookings or prices
// don't delete the last unit
// delete all entries in the Unit Attribute table that apply
//
function delete()
{
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get('cid', array(), 'ARRAY');
	$cids = ArrayHelper::toInteger($cids);
	$ret = true;
	foreach ($cids as $cid)
		{
		if ($this->getOne($cid) === false)
			return false;

// check for bookings

		$query = "select count(*) from `#__rentalot_plus_bookings` where `unit_id` = $cid";
		$count = $this->ladb_loadResult($query);
		if ($count != 0)
			{
			$this->app->enqueueMessage(Text::_("COM_RENTALOTPLUS_UNIT_NO_DELETE_BOOKING"), 'error');
			$ret = false;
			continue;
			}			

// check for enquiries

		$query = "select count(*) from `#__rentalot_plus_enquiries` where `unit_id` = $cid";
		$count = $this->ladb_loadResult($query);
		if ($count != 0)
			{
			$this->app->enqueueMessage(Text::_("COM_RENTALOTPLUS_UNIT_NO_DELETE_ENQUIRY"), 'error');
			$ret = false;
			continue;
			}			

// check for prices

		$query = "select count(*) from `#__rentalot_plus_prices` where `unit_id` = $cid";
		$count = $this->ladb_loadResult($query);
		if ($count != 0)
			{
			$this->app->enqueueMessage(Text::_("COM_RENTALOTPLUS_UNIT_NO_DELETE_PRICES"), 'error');
			$ret = false;
			continue;
			}			

// check number of units

		$query = "select count(*) from `#__rentalot_plus_units`";
		$count = $this->ladb_loadResult($query);
		if ($count === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		if ($count <= 1)
			{
			$this->app->enqueueMessage(Text::_("COM_RENTALOTPLUS_UNIT_NO_DELETE_ONLY"), 'error');
			return false;
			}			

// delete any entries from the unit_attribute table

		$query = "delete from `#__rentalot_plus_unitattributes` where `unit_id` = $cid";
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}

		$query = "delete from `#__rentalot_plus_units` where `id` = $cid";
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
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
// Get the list of Units for the back end Unit list page
//
function getList($published=-1)
{
// get the filter states, order states, and pagination variables

	$filter_state = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
  	$limit = $this->app->get('list_limit');
	$limitstart = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.unit', 'limitstart', 0, 'int');
	$limitstart = ($limit != 0 ? (floor($limitstart / $limit) * $limit) : 0); // In case limit has been changed

// build the query

	$query_count = "Select count(*) ";
	$query_cols  = "Select * ";
	$query_from  = "From `#__rentalot_plus_units`";
	$query_where = " Where 1";
	if ($filter_state == 'P')
		{
		$query_where .= " And `published` = 1";
		}
	if ($filter_state == 'U')
		{
		$query_where .= " And `published` = 0";
		}
	$query_order = " Order by `ordering`";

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
// Get an array of all Units for the dropdown Unit selector
// If $extra is non-blank, it is added as the first item in the array
//
function getUnitArray($extra='', $published=-1)
{
    $units = array();
	$query = "SELECT `id`, `ordering`, `unit_name`, `translations` FROM `#__rentalot_plus_units`";
	if ($published == 1)
		$query .= " WHERE `published` = 1";
	if ($published == 0)
		$query .= " WHERE `published` = 0";
	$query .= ' ORDER BY `ordering`';
	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
		LARP_trace::trace($this->ladb_error_text);
		return $units;
		}
	if ($extra != '')
		$units[0] = $extra;

// if this is a multi-language site, handle any unit_name translations

    $active_language = '';
    if ($this->app->isClient('site'))
        $languages = LARP_Util::get_site_languages($active_language);
	foreach ($rows as $row)
        {
		LARP_Util::translate_row($row, $active_language);
		$units[$row->id] = $row->unit_name;
        }
	return $units;
}

//-------------------------------------------------------------------------------
// Get a list of all published units with coordinates, for the map view
//
function getMapUnits()
{
	$query = "SELECT * FROM `#__rentalot_plus_units`
        WHERE published=1 AND `latitude` != 0 AND `longitude` != 0";
	
	$rows = $this->ladb_loadObjectList($query);

	if ($rows === false)
		LARP_trace::trace($this->ladb_error_text);

// if this is a multi-language site, get the unit_name and short_description translations

    $active_language = '';
    if ($this->app->isClient('site'))
        $languages = LARP_Util::get_site_languages($active_language);
        		
	foreach ($rows as $row)
        {
		LARP_Util::translate_row($row, $active_language);
		$units[$row->id] = $row->unit_name;
        }
        
	return $rows;
}

//-------------------------------------------------------------------------------
// Get the number of units in the system
//
function getUnitCount($published_only=false)
{
	if ($published_only)
		return $this->ladb_loadResult("SELECT count(*) FROM `#__rentalot_plus_units` WHERE `published` = 1");
	else
		return $this->ladb_loadResult("SELECT count(*) FROM `#__rentalot_plus_units`");
}

//-------------------------------------------------------------------------------
// get a unit name in a specific language
//
function getUnitName($id, $language)
{
	$query = 'SELECT `unit_name`, `translations` FROM `#__rentalot_plus_units` WHERE `id` = '.$this->_db->Quote($id);
	$data = $this->ladb_loadObject($query);
	if (empty($data))
		{
        LARP_trace::trace("getUnitName() called with invalid ID $id");
		return $id;
		}
        
    if (empty($language) || empty($data->translations))
		return $data->unit_name;

    $translations = unserialize($data->translations, ['allowed_classes' => ['stdClass']]);

	if (!empty($translations[$language]) && !empty($translations[$language]['unit_name']))
		return $translations[$language]['unit_name'];

	return $data->unit_name;
}

//-------------------------------------------------------------------------------
// Publish or unpublish items
// Don't unpublish the last unit
//
function publish($p)					
{
	if (($p != 0) && ($p != 1))
		return;
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get('cid', array(), 'ARRAY');
	$cids = ArrayHelper::toInteger($cids);
	foreach ($cids as $cid)
		{
		if ($p == 0)        // make sure we don't unpublish the last unit
			{
			$query = "select count(*) from `#__rentalot_plus_units` WHERE published=1";
			$count = $this->ladb_loadResult($query);
			if ($count === false)
				{
				$this->app->enqueueMessage($this->ladb_error_text, 'error');
				return false;
				}
			if (($count <= 1) and ($p == 0))
				{
				$this->app->enqueueMessage(Text::_("COM_RENTALOTPLUS_UNIT_NO_UNPUBLISH_LAST"), 'error');
				return false;
				}
			}
			
		$result = $this->ladb_execute("UPDATE `#__rentalot_plus_units` SET `published` = $p WHERE `id` = ".$cid);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}

	return true;
}

//-------------------------------------------------------------------------------
// Move the ordering of a unit up or down
//
function move($unit_id, $direction)
{
	$row = Table::getInstance('Unit', 'Table', array());
	$row->load($unit_id);
	$row->move($direction);
}

//-------------------------------------------------------------------------------
// Save the ordering of all units
// $cids is an array of all the unit id's
// $order is an array of required ordering values
// First update all the ordering values, then call Table::reorder() to fix all the values
//
function saveorder($cids, $order)
{
	$cids = ArrayHelper::toInteger($cids);
	$row = Table::getInstance('Unit', 'Table', array());
	$num_rows = count($cids);
	for ($i=0; $i < $num_rows; $i++)
		{
		$row->load((int) $cids[$i]);
		if ($row->ordering != $order[$i])
			{
			$row->ordering = $order[$i];
			$row->store();
			}
		}
	$row->reorder();
}

// ---------------------------------------------------------------------------
// Create or increment a stats record 
// - identical to the function of the same name in the front end classic model
//
function stats_hit($unit_id)
{
	if (!LARP_Util::is_posint($unit_id, false, 1, 9999999))
		return;

// get the stats config item

	$query = "Select `value` from `#__rentalot_plus_config` where `name` = 'daily_stats'";
	$daily_stats_config = $this->ladb_loadResult($query);
	if ($daily_stats_config == DAILY_STATS_NONE)
		return;

	$query = "UPDATE `#__rentalot_plus_stats` SET `hits` = ( `hits` + 1 ) WHERE `unit_id` = ".((int) $unit_id)." AND `date` = current_date()";
		
	$this->ladb_execute($query);
	
// if a row was updated, we are done

	$rows_affected = $this->db->getAffectedRows();
	if ($rows_affected > 0)
		return;
		
// we will only get here once per day per unit
// create a new daily row

	$hits = 1;
		
	$query = "INSERT INTO `#__rentalot_plus_stats` (`date`, `unit_id`, `hits`) 
		VALUES (current_date(), ".$this->_db->Quote($unit_id).", '$hits')";

	$this->ladb_execute($query);

// purge any old rows for any unit

	switch ($daily_stats_config)
		{
		case DAILY_STATS_FOREVER:
			return;
		case DAILY_STATS_1_MONTH:
			$query = "DELETE FROM `#__rentalot_plus_stats` WHERE `date` < (CURDATE() - INTERVAL 1 MONTH)";
			break;
		case DAILY_STATS_1_YEAR:
			$query = "DELETE FROM `#__rentalot_plus_stats` WHERE `date` < (CURDATE() - INTERVAL 1 YEAR)";
			break;
		case DAILY_STATS_2_YEAR:
			$query = "DELETE FROM `#__rentalot_plus_stats` WHERE `date` < (CURDATE() - INTERVAL 2 YEAR)";
			break;
		}

	$this->ladb_execute($query);
}

// ---------------------------------------------------------------------------
// Verify the parameters to our plugins
// - Unit descriptions must now pass unit_id="*"
// - the * will be replaced by the current unit_id at runtime
// returns an empty string if all is well, or a plugin call we don't like
//
function verify_plugin_calls(&$description)
{
	LARP_trace::trace("Checking unit description plugin calls");
	
// Create an array ($matches) of {rentalot_plus_xxxx} tags in the text
// $match[0] contains the entire {rentalot_plus_xxxx ...} tag
// $match[1] contains the call parameter(s)

	$plugin_regex = "#{rentalot_plus[^ ]*(.*?)}#s";
	$num_matches = preg_match_all($plugin_regex, $description, $matches, PREG_SET_ORDER);
	if ($num_matches == 0)
		return '';
	$match = $matches[0];		// the first match

// each match is one of our plugins
// now we need to find any unit="..." parameters, remove them, and add a unit_id="*"

	$bad_chars = "&|%<>#;:'";								// characters we don't allow
	foreach ($matches as $key => $match)
		{
		$params = $match[1];

// do some simple validation checks

		$num_quotes = substr_count($params, '"');	// count the number of double quotes
		if (($num_quotes %2) == 1)					// if it's an odd number
            {
            LARP_trace::trace("Odd number of quotes in: $params");
			return $match[0];						// .. return the whole plugin call as the error message
            }

		if (strpbrk($params, $bad_chars))
            {
            LARP_trace::trace("Bad characters in: $params");
			return $match[0];						// .. return the whole plugin call as the error message
            }

// strip out the unit_id="..." parameter

		$params = preg_replace("# unit_id.*?\".*?\"#s",'',$params);

// get the plugin name

//		preg_match("#rentalot_plus_.*?[ }]#s",$match[0],$plugin_name_match);
//		$plugin_name = trim($plugin_name_match[0]);
	
		$pos = strpos($match[0],' ');		// look for first space
		if ($pos === false)					// but it could be {rentalot_plus_check}
			$pos = strpos($match[0],'}');
		$plugin_name = substr($match[0],1,$pos - 1);
			
// re-construct the plugin call with unit_id="*"

		$new_plugin_call = '{'.$plugin_name.' unit_id="*" '.trim($params).'}';
		
// substitute the new call back into the description

		$description = str_replace($match[0], $new_plugin_call, $description);
		LARP_trace::trace(" Old: ".$match[0]);
		LARP_trace::trace(" New: ".$new_plugin_call);
		}
}

}