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
use Joomla\Utilities\ArrayHelper;

class RentalotplusModelCurrency extends LARP_model
{
var $_data;

//-------------------------------------------------------------------------------
// initialise the data
//
function initData()
{
	$this->_data = new stdClass();
	$this->_data->id = 0;
	$this->_data->base_currency = false;
	$this->_data->published = 1;
	$this->_data->code = '';
	$this->_data->currency_format = 1;
	$this->_data->name = '';
	$this->_data->symbol = '';
	$this->_data->latest_rate = 1.00;
	$this->_data->latest_update = 0;
	$this->_data->adjust_factor = 1.00;
	$this->_data->precision = 2;
	$this->_data->customer_rate = 1.00;
	return $this->_data;
}
	
//-------------------------------------------------------------------------------
// validate the data
//
function check()
{
    $errors = array();

	if (!preg_match("/^[A-Z][A-Z][A-Z]$/", $this->_data->code))	
		$errors[] = Text::_('COM_RENTALOTPLUS_CURRENCY_CODE_ALPHA');

	if ($this->_data->code == 'XXX')
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_CODE');

	if (!LARP_Util::is_string($this->_data->name, 1, 30))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_NAME');
	
	if (!LARP_Util::is_string($this->_data->symbol, 1, 10, false))		
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_SYMBOL');	      

	$quoted_name = $this->_db->Quote($this->_data->name);
	$quoted_code = $this->_db->Quote($this->_data->code);
	
	$query = "Select count(*) From `#__rentalot_plus_currencies` Where (`code` = $quoted_code or `name` = $quoted_name)";
    $query .= ' AND `id` != '.$this->_data->id;
    
	$count = $this->ladb_loadResult($query);
	if ($count === false)
		$errors[] = $this->ladb_error_text;

	if ($count != 0)
		$errors[] = Text::_('COM_RENTALOTPLUS_CURRENCY_EXISTS');

	if ($this->_data->base_currency)
		{
		$this->_data->latest_rate = 1;
		$this->_data->adjust_factor = 1;
		$this->_data->customer_rate = 1;
		}
		
	if (!LARP_Util::is_number($this->_data->adjust_factor))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_ADJUSTMENT_FACTOR');	      
		
	if (!LARP_Util::is_number($this->_data->customer_rate, false))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_CUSTOMER_RATE');	      
        
	if (!empty($errors))
		{
		$this->app->enqueueMessage(implode('<br>',$errors), 'error');
		return false;
		}
    return true;
}
	
//-------------------------------------------------------------------------------
// get one currency row
// if $code is blank, get the base currency
// return false with an error if we couldn't find it
// this can be called by the front end and the notifier so must not enqueue messages
//
function getCurrencyByCode($code)
{
	if ($code == '')
		$query = "SELECT * FROM `#__rentalot_plus_currencies` WHERE `base_currency` = '1'";
	else
		{
		if (!preg_match("/^[A-Z][A-Z][A-Z]$/", $code))	
			{
			LARP_trace::trace("getCurrencyByCode for invalid code [$code]");
			return false;
			}
		$query = 'SELECT * FROM `#__rentalot_plus_currencies` WHERE `code` = '.$this->_db->Quote($code);
		}
		
	$this->_data = $this->ladb_loadObject($query);
    
	if (empty($this->_data))
		{
		LARP_trace::trace("getCurrencyByCode did not find currency [$code]");
        return false;
		}
        
	return $this->_data;
}

//-------------------------------------------------------------------------------
// get one currency row
// return false with an error if we couldn't find it
//
function getCurrencyById($id)
{
	$query = 'SELECT * FROM `#__rentalot_plus_currencies` WHERE `id` = '.$this->_db->Quote($id);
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
function getPostData()
{	
	$this->initData();
	$jinput = Factory::getApplication()->input;
	$this->_data->id = $jinput->get('id', 0, 'int');
	$this->_data->published = $jinput->get('published', 0, 'int');
	$this->_data->base_currency = $jinput->get('base_currency', '', 'STRING');
	$this->_data->code = $jinput->get('code', '', 'STRING');
	$this->_data->currency_format = $jinput->get('currency_format', 0, 'int');
	$this->_data->name = $jinput->get('name', '', 'STRING');
	$this->_data->symbol = $jinput->get('symbol', '', 'STRING');
	$this->_data->adjust_factor = $jinput->get('adjust_factor', 0, 'float');
	$this->_data->precision = $jinput->get('precision', 0, 'int');
	$this->_data->customer_rate = $jinput->get('customer_rate', 0, 'float');
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Store a currency
//
function store()
{	
	$this->getPostData();					// get the post data to $this->_data

	if (!$this->check())					// Validate the data
		return false;						// check() may have enqueued an error message

	$latest_rate = $this->_data->latest_rate;			// these columns are only set by updateRates() so don't save them here
	$latest_update = $this->_data->latest_update;
	$base_currency = $this->_data->base_currency;		// the user can't change this
	unset($this->_data->latest_rate);			// these columns are only set by updateRates() so don't save them here
	unset($this->_data->latest_update);
	unset($this->_data->base_currency);		// the user can't change this

	$query = $this->ladb_makeQuery($this->_data, '#__rentalot_plus_currencies');
	$result = $this->ladb_execute($query);
	
	if ($result === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text.'<br>'.$query, 'error');
		return false;
		}

	$new_id = $this->_db->insertId();	// if this was an insert, get the id of the new row

	if ($new_id > 0)
		$this->_data->id = $new_id;		// save the new id in $this->_data

	$this->_data->latest_rate = $latest_rate;		// reinstate these
	$this->_data->latest_update = $latest_update;
	$this->_data->base_currency = $base_currency;
	return true;
}

//-------------------------------------------------------------------------------
// delete one or more currencies
// don't delete currencies with bookings
// don't delete the base currency
//
function delete()
{
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get( 'cid', array(), 'ARRAY' );
	$cids = ArrayHelper::toInteger($cids);

	$ret = false;

	foreach ($cids as $cid)
		{
		if ($this->getCurrencyById($cid) === false)
			return false;
			
		if ($this->_data->base_currency == '1')
			{
			$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_CURRENCY_NO_DELETE_BASE'), 'error');
			$ret = false;
			continue;
			}			
		
		$currency_code = $this->_data->code;
		$query = "select count(*) from `#__rentalot_plus_bookings` where currency = '$currency_code'";
		$count = $this->ladb_loadResult($query);
		if ($count === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		if ($count != 0)
			{
			$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_CURRENCY_NO_DELETE_BOOKING'), 'error');
			$ret = false;
			continue;
			}			

// make really, really sure we can't delete the base currency row

		$query = "delete from `#__rentalot_plus_currencies` where id = $cid and base_currency = '0'";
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
// Get the list of Currencies for the main Currency list screen
//
function getList()
{
	$filter_state = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
	$query_count = "Select count(*) ";
	$query_cols  = "Select * ";
	$query_from  = "From `#__rentalot_plus_currencies`";
	$query_where = '';
	$query_order = " Order by base_currency desc, name";
	
	if ($filter_state == 'P')
		$query_where .= " Where published = '1'";
	if ($filter_state == 'U')
		$query_where .= " Where published = '0'";

// get the total row count

	$count_query = $query_count.$query_from.$query_where;
	$total = $this->ladb_loadResult($count_query);
	if ($total === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}

// get the data	

	$main_query = $query_cols.$query_from.$query_where.$query_order;
	$this->_data = $this->ladb_loadObjectList($main_query);
	if ($this->_data === false)
		$this->app->enqueueMessage($this->ladb_error_text, 'error');

	return $this->_data;
}

//-------------------------------------------------------------------------------
// $p is 0 if unpublishing, 1 if publishing
// we don't allow to unpublish the base currency
//
function publish($p)					
{
	if (($p != 0) && ($p != 1))
		return;
	$base_currency_row = $this->getBaseCurrencyRow();
	$base_currency_id = $base_currency_row->id;
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get( 'cid', array(), 'ARRAY' );
	$cids = ArrayHelper::toInteger($cids);

	foreach ($cids as $cid)
		{
		if (($p == 0) and ($cid == $base_currency_id))
			{
			$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_CURRENCY_NO_UNPUBLISH_BASE'));
			continue;
			}
			
		$result = $this->ladb_execute("UPDATE `#__rentalot_plus_currencies` SET `published` = $p WHERE `id` = ".$cid);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
	return true;
}

// -------------------------------------------------------------------------------
// Get an array of currencies to use for a drop down selector
// $published == 0 means get all currencies
// $published == 1 means only get published currencies
//
function getCurrencyArray($published = 0)
{
	$currencies = array();
	if ($published == 1)
		$where = ' and `published` = 1';
	else
		$where = '';
	$query = "Select `code`, `currency_format`, `name`, `symbol`, `customer_rate` 
				From `#__rentalot_plus_currencies` 
				Where 1 $where and `latest_rate` != 0
				Order by `base_currency` Desc, `name`";
	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return $currencies;
		}		
	foreach ($rows as $row)
		$currencies[$row->code] = $row->name;
	return $currencies;
}

// -------------------------------------------------------------------------------
// Get the base currency code
//
function getBaseCurrencyCode()
{
	$query = "Select `code` from `#__rentalot_plus_currencies` where `base_currency` = '1'";
	$base_currency = $this->ladb_loadResult($query);
	if ($base_currency === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}
	return $base_currency;
}

// -------------------------------------------------------------------------------
// Get the base currency row
//
function getBaseCurrencyRow()
{
	$query = "Select * From `#__rentalot_plus_currencies` where `base_currency` = '1'";
	$base_currency_row = $this->ladb_loadObject($query);
	if (empty($base_currency_row))
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}
	return $base_currency_row;
}

//-------------------------------------------------------------------------------
// Update the rates for one or all currencies
// Returns 0 for success and $this->currency_update_detail is a text description of the updates
// Returns 1 if a database error occurred and $this->error_message is the error message
// Returns 2 if a rate download error occurred and $this->error_message is the error message
// Returns 3 if called without an app_id
//
function updateRates($app_id, $currency_id = 0)
{
    LARP_trace::trace("updateRates: $app_id, $currency_id");
	if (empty($app_id))
		{
		LARP_trace::trace("updateRates: app_id is blank");
        $this->error_message = Text::_('COM_RENTALOTPLUS_NO_FX_CONFIG');
		return 3;
		}
    $this->error_message = '';
    $this->currency_update_detail = '';
    
// get the currency required or all currencies    
    
    if (empty($currency_id))
        $where = '';                        // get all currencies
    else
        $where = " WHERE `id` = ".$this->_db->Quote($currency_id)." OR `base_currency` = '1'";    // get the currency requested plus the base currency
        
    $query = "SELECT * FROM `#__rentalot_plus_currencies`".$where;
    $this->_data = $this->ladb_loadObjectList($query);
    if ($this->_data === false)
        {
        LARP_trace::trace($this->ladb_error_text.' - '.$query);
        $this->error_message = $this->ladb_error_text.' - '.$query;
        return 1;
        }
    if (count($this->_data) < 2)
        {
        LARP_trace::trace("updateRates called but only one currency");
		$this->error_message = '';
        return false;
        }
        
// find the base currency and make a comma separated list of other currencies

    $currency_list = '';
    foreach ($this->_data as $row)
		{
        if ($row->base_currency == 1)
            $base_currency = $row->code;
        else
            $currency_list .= $row->code.',';
        }
    $currency_list = substr($currency_list,0,-1);     // drop the last comma
        
// get the rates

    require_once (JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/currency_helper.php');
    $currency_helper = new LARP_currency;
    $rates_array = $currency_helper->openexchangerates($app_id, $base_currency, $currency_list);
    if ($rates_array === false)
        {
        $this->error_message = $currency_helper->error_message;
        return 2;
        }
        
// update the currency records        
    
	foreach ($this->_data as $row)
		{
        if ($row->base_currency == 1)
            continue;
		if (!isset($rates_array[$row->code]))
            continue;								// currency code does not exist
        $latest_rate = $rates_array[$row->code];
    	$customer_rate = round(($latest_rate * $row->adjust_factor),4);
		$query = "UPDATE `#__rentalot_plus_currencies` SET `customer_rate` = ".$this->_db->Quote($customer_rate).", `latest_rate` = ".$this->_db->Quote($latest_rate).", `latest_update` = NOW() Where `id` = ".$row->id;
        LARP_trace::trace("updateRates: $query");
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
			$this->error_message = $this->ladb_error_text.' - '.$query;
			return 1;
			}
        $this->currency_update_detail .= $row->code." -> $latest_rate (customer rate: $customer_rate)<br>";
		}

    LARP_trace::trace("currency_update_detail: \n".$this->currency_update_detail); 
	return 0;
}

}