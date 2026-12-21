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

class RentalotplusModelVoucher extends LARP_model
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
	$this->_data->voucher_code = '';
	$this->_data->description = '';
	$this->_data->voucher_type = 0;
	$this->_data->published = 1;
	$this->_data->date_from = '';
	$this->_data->date_to = '';
	$this->_data->amount = 0;
	$this->_data->max_uses = 1;		// default is single-use voucher
	$this->_data->times_used = 0;
	$this->_data->booking_ids = '';
	return $this->_data;
}
	
//-------------------------------------------------------------------------------
// validate the data
//
function check()
{
    $errors = array();
		
	if (!LARP_Util::is_string($this->_data->voucher_code, 2, LARP_MAX_NAME_LENGTH))
		$errors[] = Text::_('COM_RENTALOTPLUS_VOUCHER_CODE_INVALID');
	
	if (!LARP_Util::is_string($this->_data->description))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('JGLOBAL_DESCRIPTION');
		
	$query = "SELECT COUNT(*) From `#__rentalot_plus_vouchers` WHERE LOWER(`voucher_code`) = ".$this->_db->Quote(strtolower($this->_data->voucher_code));
    $query .= ' AND `id` != '.$this->_data->id;
    
	$count = $this->ladb_loadResult($query);

	if ($count === false)
		$errors[] = $this->ladb_error_text;
	
	if ($count != 0)
		$errors[] = Text::_('COM_RENTALOTPLUS_VOUCHER_CODE_EXISTS');
		
	if (!LARP_Util::validDate($this->_data->date_from))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_START_DATE');
		
	if (!LARP_Util::validDate($this->_data->date_to))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_END_DATE');
		
	if (!LARP_Util::is_number($this->_data->amount))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_AMOUNT');
				
	if (!LARP_Util::is_posint($this->_data->max_uses, false))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_VOUCHER_MAX_USES');
		
// posint function allows a value of '-0'!

	if ($this->_data->max_uses == -0)
		$this->_data->max_uses = 0;
	
	$unix_date_from = strtotime($this->_data->date_from);
	$unix_date_to = strtotime($this->_data->date_to);

	if ($unix_date_from > $unix_date_to)
		$errors[] = Text::_('COM_RENTALOTPLUS_START_END_ERROR');
		
	if (($this->_data->voucher_type == VOUCHER_PERCENT) and ($this->_data->amount > 100))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' ('.Text::_('COM_RENTALOTPLUS_AMOUNT').')';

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
	$query = 'SELECT * FROM `#__rentalot_plus_vouchers` WHERE `id` = '.$this->_db->Quote($id);
	$this->_data = $this->ladb_loadObject($query);
	if (empty($this->_data))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_RECORD_NOT_FOUND'), 'error');
		return false;
		}
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Get the post data, copy it to $this->_data, and return it
//
function getPostData($config_data)
{	
	$jinput = Factory::getApplication()->input;
	$this->_data = LARP_admin::get_form_data('voucher');
	$this->_data->id = $jinput->get('id', 0, 'int');
	$this->_data->published = $jinput->get('published', 0, 'int');
	$this->_data->times_used = $jinput->get('times_used', 0, 'int');
	$this->_data->booking_ids = $jinput->get('booking_ids', '', 'STRING');	
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Store a record
//
function store()
{	
	if (!$this->check())					// Validate the data
		return false;						// check() may have enqueued an error message
    $query = $this->ladb_makeQuery($this->_data, '#__rentalot_plus_vouchers');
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
// delete one or more vouchers
//
function delete()
{
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get( 'cid', array(), 'ARRAY' );
	$cids = ArrayHelper::toInteger($cids);
	foreach ($cids as $cid)
		{
		$query = "delete from `#__rentalot_plus_vouchers` where `id` = $cid";
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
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
// Get the list of Vouchers for the main Voucher list screen
//
function getList()
{
// get the filter states, order states, and pagination variables

	$filter_state = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_v_state','filter_v_state','','word');
	$filter_active = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_v_active','filter_v_active','','word');
	$filter_year = LARP_admin::getPersistentFilterState('filter_voucher_year',0,'int');
  	$limit = $this->app->get('list_limit');
	$limitstart = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.voucher', 'limitstart', 0, 'int');
	$limitstart = ($limit != 0 ? (floor($limitstart / $limit) * $limit) : 0); // In case limit has been changed

// build the query

	$query_count = "Select count(*) ";
	$query_cols  = "Select * ";
	$query_from  = "From `#__rentalot_plus_vouchers`";

// where
	$query_where = " Where 1";

	// Active or Expired Vouchers
	
	// Expired or active vouchers - vouchers depend upon date_to AND  times_used vs max_uses
	if ($filter_active == 'E')
		$query_where .= " And ((`date_to` < DATE(NOW())) OR (`times_used` >= `max_uses`))";
	if ($filter_active == 'A')
		$query_where .= " And ((`date_to` >= DATE(NOW())) AND (`times_used` < `max_uses`))";
	
	// Published or unpublished vouchers
	if ($filter_state == 'P')
		$query_where .= " And `published` = '1'";
	if ($filter_state == 'U')
		$query_where .= " And `published` = '0'";
		
	// Filter by Year
	if ($filter_year > 0)
		$query_where .= " And YEAR(`date_to`) = ".$this->_db->Quote($filter_year);

// order by			

	$query_order = " Order by `voucher_code`";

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
// Publish or unpublish items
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
		$result = $this->ladb_execute("UPDATE `#__rentalot_plus_vouchers` SET `published` = $p WHERE `id` = $cid");
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
	return true;
}

//-------------------------------------------------------------------------------
// Update Usage counter
// Used by both front and back end so cannot enqueue any error messages
//
function UpdateUsage($voucher_code, $booking_id)					
{
	if (empty($voucher_code))
		return;
	if (!LARP_Util::is_posint($booking_id))
		return;
	
	$query_check = 'SELECT * from `#__rentalot_plus_vouchers` WHERE LOWER(`voucher_code`) = LOWER('.$this->_db->Quote($voucher_code).')';
	$result = $this->ladb_loadObject($query_check);
	if (empty($result))
        {
		LARP_trace::trace("UpdateUsage called for non-existent voucher ".$voucher_code);
		return;
        }

	$booking_ids = array();
	if ($result->booking_ids == '')			// No current bookings logged for this voucher
		$booking_ids[] = $booking_id;
	else
		{
		$booking_ids = explode(',', $result->booking_ids);	
		if (in_array($booking_id, $booking_ids))
			{
			LARP_trace::trace("Booking $booking_id already logged for voucher $voucher_code");
			return;
			}
		$booking_ids[] = $booking_id;
		}
	$updated_ids = implode(",", $booking_ids);
	$query_update = 'UPDATE `#__rentalot_plus_vouchers` SET `booking_ids` = "'.$updated_ids.'",
						`times_used` = (`times_used` +1) WHERE LOWER(`voucher_code`) = LOWER('.$this->_db->Quote($voucher_code).')';
	$result = $this->ladb_execute($query_update);
}

//-------------------------------------------------------------------------------
// Get an array of all years with vouchers for the year filter
// If $extra is non-blank, it is added as an extra item in the array
//
function getYearArray($extra='')
{
    $years = array();
	$query = 'SELECT DISTINCT(YEAR(`date_to`)) AS `year` FROM `#__rentalot_plus_vouchers` ORDER BY `year` DESC';
	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return $years;
		}
	if ($extra != '')
		$years[0] = $extra;
	foreach ($rows as $row)
		$years[$row->year] = $row->year;
	return $years;
}

//-------------------------------------------------------------------------------
// Get the count of Active Vouchers for the front end booking
//
function getActiveVoucherCount()
{
	$count_query = "Select count(*) From `#__rentalot_plus_vouchers` 
					WHERE `published` = '1'
					AND (`date_from` <= DATE(NOW()))
					AND (`date_to` >= DATE(NOW()))
					AND ((`times_used` < `max_uses`) OR (`max_uses`=0))";
	$total = $this->ladb_loadResult($count_query);
	return $total;
}

//-------------------------------------------------------------------------------
// Get the Bookings from the voucher booking_ids
//
function getBookingCount($booking_ids)
{
	if (empty($booking_ids))
		return '';
	$booking_ids = rtrim($booking_ids, ",");				// Remove any trailing comma
	$booking_ids = str_replace(',,', ',', $booking_ids); 	// Remove any duplicate commas
	$booking_ids = trim(preg_replace('/[^0-9,]/', '', $booking_ids), ',');	// only booking numbers and commas
	if ($booking_ids === '')
		return 0;
	$query = "SELECT COUNT(*) FROM `#__rentalot_plus_bookings` WHERE `id` IN ($booking_ids)";
	$count = $this->ladb_loadResult($query);
	if ($count === false)
		{
		LARP_trace::trace($query.' => '.$this->ladb_error_text);
		return '';
		}
	return $count;
}

}