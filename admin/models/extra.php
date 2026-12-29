<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 13 March 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Pagination\Pagination;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\Table\Table;

class RentalotplusModelExtra extends LARP_model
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
	$this->_data->price_type = 0;
	$this->_data->extra_name = '';
	$this->_data->icon = '';
	$this->_data->price = 0;
	$this->_data->description = '';
	$this->_data->max_available = 0;
	$this->_data->min_allowed = 0;
	$this->_data->default_num = 0;
$this->_data->unit_list = '';
	$this->_data->translations = '';
	if (LARP_Util::ensure_extra_report_column())
		$this->_data->show_in_report = 0;
	$this->_data->show_in_enquiry = 1;
	$this->_data->guest_label = '';
	$this->_data->price_text = '';
	$this->_data->is_tourist_tax = 0;
	return $this->_data;
}
	
//-------------------------------------------------------------------------------
// Initialise `ordering` to one more than the highest current value
//
function initOrdering()
{
	$max_ordering = $this->ladb_loadResult("SELECT MAX(`ordering`) FROM `#__rentalot_plus_extras`");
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

	if (!LARP_Util::is_string($this->_data->extra_name, 2, LARP_MAX_NAME_LENGTH))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_NAME');
		
	if (!LARP_Util::is_string($this->_data->description))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' ('.Text::_('JGLOBAL_DESCRIPTION').')';	

	if (!empty($this->_data->icon))
		{
		$icon_path = JPATH_SITE.'/'.$this->_data->icon;
		if (!file_exists($icon_path))
			$errors[] = Text::_('COM_RENTALOTPLUS_ERROR_NOT_FOUND').': {site}/'.$this->_data->icon;
		else
			if (getimagesize($icon_path) === false)
				$errors['icon'] = Text::_('COM_RENTALOTPLUS_ICON').' '.Text::_('COM_RENTALOTPLUS_INVALID');
		}
		
	if (!LARP_Util::is_number($this->_data->price))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_PRICE');
		
	if (!LARP_Util::is_posint($this->_data->max_available))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' ('.Text::_('COM_RENTALOTPLUS_MAX_AVAIL').')';
	
	if (!LARP_Util::is_posint($this->_data->min_allowed))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' ('.Text::_('COM_RENTALOTPLUS_EXTRA_MIN_LABEL').')';
			
	if (!LARP_Util::is_posint($this->_data->default_num))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' ('.Text::_('COM_RENTALOTPLUS_EXTRA_DEFAULT_LABEL').')';

// Checked all the fields independently first

	if (!empty($errors))
		{
		$this->app->enqueueMessage(implode('<br>',$errors), 'error');
		return false;
		}
	
// Now check the relevant fields against each other

	if ($this->_data->max_available > 0)
		{
		if ($this->_data->min_allowed > $this->_data->max_available)
			$errors[] = Text::_('COM_RENTALOTPLUS_EXTRA_MIN_MAX');

		if ($this->_data->default_num > $this->_data->max_available)
			$errors[] = Text::_('COM_RENTALOTPLUS_EXTRA_DEFAULT_MAX');
		}
		
	if ($this->_data->min_allowed > 0)
		if ($this->_data->default_num < $this->_data->min_allowed)
			$errors[] = Text::_('COM_RENTALOTPLUS_EXTRA_DEFAULT_MIN');
					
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
	$query = 'SELECT * FROM `#__rentalot_plus_extras` WHERE `id` = '.$this->_db->Quote($id);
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
// get a list of extras for a booking, or the list of available extras for a new booking
// return false with an error if we couldn't find it
// this can be called in the front or back end
//
function getOneBookingExtras($booking_id=0, $rate=1, $published=0, $unit_id='')
{
	if ($booking_id > 0)
		$query = "SELECT E.id, E.published, E.show_in_enquiry, E.price_type, E.price_text, E.icon, E.extra_name, E.ordering, E.description, E.unit_list,
					B.total_price, E.Price as extra_price, B.quantity, E.max_available, E.min_allowed, E.default_num, E.translations
					FROM `#__rentalot_plus_extras` as E
					LEFT OUTER JOIN (select * from `#__rentalot_plus_bookingextras`
                        WHERE `booking_id` = ".$this->_db->Quote($booking_id).") AS B 
                        ON E.`id` = B.`extra_id`";
	else
		{
		$query = 'SELECT E.id, E.published, E.show_in_enquiry, E.price_type, E.price_text, E.icon, E.extra_name, E.ordering, E.unit_list,
					E.Price as extra_price, 0 as quantity, E.max_available, E.description, E.min_allowed, E.default_num, E.translations
					FROM `#__rentalot_plus_extras` AS E';
		if ($published == 1)
			$query .= ' Where `published`=1';
		}
	$query .= ' Order by E.`ordering`';
		
	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
        if ($this->app->isClient('administrator'))
    		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}

    $active_language = '';
    if ($this->app->isClient('site'))
        $languages = LARP_Util::get_site_languages($active_language);
        
	$booked_extras = array();
	foreach ($rows as $row)                                   // for each extra, determine if it applies to the specified unit, if any
		{
		$unit_list = str_replace(' ', '', $row->unit_list);	  // remove spaces
		$applicable = false;
		if (($unit_list == '') or ($unit_id == ''))
			$applicable = true;
		else
			{
			$unit_array = explode(',', $unit_list);
            if (in_array($unit_id, $unit_array))
				$applicable = true;
			}
			
		if (!$applicable)
			continue;

		LARP_Util::translate_row($row, $active_language);

		$booked_extras[$row->id]['extra_name'] = $row->extra_name;
		$booked_extras[$row->id]['unit_list'] = $unit_list;
		$booked_extras[$row->id]['published'] = $row->published;
		$booked_extras[$row->id]['show_in_enquiry'] = $row->show_in_enquiry;
		$booked_extras[$row->id]['price_text'] = $row->price_text;
		if (!isset($row->quantity))
			$booked_extras[$row->id]['equantity'] = 0;
		else
			$booked_extras[$row->id]['equantity'] = $row->quantity;
			
		if (!isset($row->total_price))
			$booked_extras[$row->id]['total_price'] = 0;
		else
			$booked_extras[$row->id]['total_price'] = $row->total_price;	// Already in booking currency
			
		if (!isset($row->extra_price))
			$booked_extras[$row->id]['extra_price'] = 0;
		else
			$booked_extras[$row->id]['extra_price'] = round(($row->extra_price * $rate),2);
			
		if (!isset($row->max_available))
			$booked_extras[$row->id]['max_available'] = 0;
		else
			$booked_extras[$row->id]['max_available'] = $row->max_available;
			
		if (!isset($row->min_allowed))
			$booked_extras[$row->id]['min_allowed'] = 0;
		else
			$booked_extras[$row->id]['min_allowed'] = $row->min_allowed;
		if (!isset($row->default_num))
			$booked_extras[$row->id]['default_num'] = 0;
		else
			$booked_extras[$row->id]['default_num'] = $row->default_num;

		if (!isset($row->price_type))
			$booked_extras[$row->id]['price_type'] = 0;
		else
			$booked_extras[$row->id]['price_type'] = $row->price_type;
			
		if (!isset($row->icon))
			$booked_extras[$row->id]['icon'] = '';
		else
			$booked_extras[$row->id]['icon'] = $row->icon;

		if (!isset($row->description))
			$booked_extras[$row->id]['description'] = '';
		else
			$booked_extras[$row->id]['description'] = $row->description;
		}

 	return $booked_extras;
}

//-------------------------------------------------------------------------------
// Check the quantities of a front end form: booking or enquiry
// $num_babies is null if the form does not ask for the number of babies
//
static function checkQuantities(&$qty_array, $extras_list, $num_babies, &$errorMessages)
{
	foreach ($qty_array as $extra_id => &$qty)
		{
		if (!LARP_Util::is_posint($extra_id) || !isset($extras_list[$extra_id]))
			{
			LARP_trace::trace("Invalid extra_id $extra_id");	
			$errorMessages['top'] = '.';	// make the form invalid ('top' gets overwritten below)		
			continue;						// and then ignore it
			}
		if (!LARP_Util::is_posint($qty, true, 0, 999))
			{
			$errorMessages['x_'.$extra_id] = Text::_('COM_RENTALOTPLUS_INVALID');
			continue;
			}

// if an extra price is per baby, the booking form must show number of babies, and the number of babies must be > 0

		switch ($extras_list[$extra_id]['price_type'])
			{
			case EXTRA_PRICE_BABY_WEEKLY:
			case EXTRA_PRICE_BABY_PER_NIGHT:
			case EXTRA_PRICE_BABY_BOOKING:
				if (($num_babies === 0))
					{
					$qty = 0;
					$min_allowed = 0;
					}
				else
					$min_allowed = $extras_list[$extra_id]['min_allowed'];
				break;
			default:
				$min_allowed = $extras_list[$extra_id]['min_allowed'];
			}
			
		if (empty($min_allowed) && empty($qty))							// handle case of no extras AND no minimum
			continue;
		
		if ($qty < $min_allowed)
			{
			$errorMessages['x_'.$extra_id] = Text::_('COM_RENTALOTPLUS_EXTRA_MANDATORY').': '.$min_allowed.' ';
			$qty = $min_allowed;
			}
		
		$max_available = $extras_list[$extra_id]['max_available'];
		if (empty($max_available))
			continue;				// unlimited
		if ($qty > $max_available)
			$errorMessages['x_'.$extra_id] = Text::_('COM_RENTALOTPLUS_MAX').' '.$max_available;
		}
}

//-------------------------------------------------------------------------------
// Set the default quantities for a new booking on the back end (the front end booking form does this itself)
// - only published extras. Extras for some units only are set if the unit is known.
//   If it is not, or changes later, rp_default_extras() in com_rentalotplus.js does it
//
function setDefaultQuantities(&$booked_extras, $unit_id)
{
	if (empty($booked_extras))
		return;
	foreach ($booked_extras as $id => $extra)
		if ($extra['published'] && (($extra['unit_list'] == '') || in_array((string) $unit_id, explode(',', $extra['unit_list']))))
			$booked_extras[$id]['equantity'] = $extra['default_num'];
}

//-------------------------------------------------------------------------------
// Set the quantities from an enquiry. $json is the extras column, see getPostData() in the enquiry model
// Extras that the guest could not select get their default quantity, so this also works if the guest was not asked at all
//
function setEnquiryQuantities(&$booked_extras, $json, $unit_id)
{
	$this->setDefaultQuantities($booked_extras, $unit_id);
	$quantities = json_decode((string) $json, true);
	if (!is_array($quantities) || empty($booked_extras))
		return;
	foreach ($quantities as $id => $quantity)
		if (isset($booked_extras[$id]))
			$booked_extras[$id]['equantity'] = max(0, (int) $quantity);
}

//-------------------------------------------------------------------------------
// Describe the extras of an enquiry, e.g. "1 x Final cleaning, 2 x Towels"
//
function describeEnquiryQuantities($json, $language='')
{
	$quantities = json_decode((string) $json, true);
	if (!is_array($quantities))
		return '';
	$list = array();
	foreach ($quantities as $id => $quantity)
		if ($quantity > 0)
			$list[] = ((int) $quantity).' x '.LARP_Util::h($this->getExtraName((int) $id, $language));
	return implode(', ', $list);
}

//-------------------------------------------------------------------------------
// get extra details in a specific language
// - this is a simple list of extras like this:
//    1 x Towel Pack
//    1 x Beach Pack
//    1 x Bed Linen
//


// The extras of a booking as a table for the e-mail variable %T_EXTRAS%, prices in the currency of the booking
function getExtraDetails($booking_id, $language='')
{
	$query = 'SELECT `E`.`extra_id`, `E`.`quantity`, `E`.`total_price` FROM `#__rentalot_plus_bookingextras` AS E, `#__rentalot_plus_extras` AS X
		WHERE `E`.`booking_id` = '.$this->_db->Quote($booking_id).' AND `E`.`extra_id` = `X`.`id` ORDER BY `X`.`ordering`';
	$booking_extras = $this->ladb_loadObjectList($query);
	if ($booking_extras === false)
		{
		LARP_trace::trace($query.' - '.$this->ladb_error_text);
		return false;
		}

// the prices are in the currency of the booking

	$currency = $this->ladb_loadObject("SELECT C.`symbol`, C.`currency_format` FROM `#__rentalot_plus_bookings` AS B, `#__rentalot_plus_currencies` AS C
		WHERE B.`id` = ".((int) $booking_id)." AND C.`code` = B.`currency`");
	$currency_symbol = ($currency) ? $currency->symbol : '';
	$currency_format = ($currency) ? $currency->currency_format : 1;

	$extra_details = '<table border="0">';
	foreach ($booking_extras as $extra)
		{
		$extra_name = $this->getExtraName($extra->extra_id, $language);
		$price = ($extra->total_price == 0) ? '&nbsp;' : LARP_Util::format_money($extra->total_price, $currency_format, $currency_symbol).'&nbsp;';
		$extra_details .= '<tr><td align="right" width="95" style="white-space:nowrap">'.$price.'</td><td align="right" width="45" style="white-space:nowrap">'.((int) $extra->quantity).'x&nbsp;</td><td align="left">'.$extra_name.'</td></tr>';
		}
	$extra_details .= '</table>';
	return $extra_details;
}

//-------------------------------------------------------------------------------
// Get the extras of a booking with their names in the specified language
//
function getBookedExtras($booking_id, $language='')
{
	$rows = $this->ladb_loadObjectList('SELECT E.`extra_id`, E.`quantity`, E.`total_price`, X.`guest_label` FROM `#__rentalot_plus_bookingextras` AS E, `#__rentalot_plus_extras` AS X
		WHERE E.`booking_id` = '.((int) $booking_id).' AND E.`extra_id` = X.`id` AND E.`quantity` > 0 ORDER BY X.`ordering`');
	if (empty($rows))
		return array();
	foreach ($rows as $row)
		$row->extra_name = $this->getExtraName($row->extra_id, $language);
	return $rows;
}

//-------------------------------------------------------------------------------
// get an extra name in a specific language
//
function getExtraName($id, $language)
{
	$query = 'SELECT `extra_name`, `translations` FROM `#__rentalot_plus_extras` WHERE `id` = '.$this->_db->Quote($id);
	$data = $this->ladb_loadObject($query);
	if (empty($data))
		{
        LARP_trace::trace("getExtraName() called with invalid ID $id");
		return $id;
		}
        
    if (empty($language) || empty($data->translations))
		return $data->extra_name;

    $translations = unserialize($data->translations, ['allowed_classes' => ['stdClass']]);

	if (!empty($translations[$language]) && !empty($translations[$language]['extra_name']))
		return $translations[$language]['extra_name'];

	return $data->extra_name;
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
	$this->_data->price_type = $jinput->get('price_type', 0, 'int');
	$this->_data->extra_name = $jinput->get('extra_name', '', 'STRING');
	$this->_data->icon = $jinput->get('icon', '', 'STRING');
	$this->_data->price = $jinput->get('price', 0, 'float');
	$this->_data->description = $jinput->get('description', '', 'STRING');
	$this->_data->max_available = $jinput->get('max_available', 0, 'int');
	$this->_data->min_allowed = $jinput->get('min_allowed', 0, 'int');
	$this->_data->default_num = $jinput->get('default_num', 0, 'int');
	$this->_data->ordering = $jinput->get('ordering', 0, 'int');
$this->_data->unit_list = $jinput->get('unit_list', '', 'STRING');
	$this->_data->show_in_enquiry = min(2, max(0, $jinput->get('show_in_enquiry', 1, 'int')));
	$this->_data->guest_label = mb_substr(LARP_Util::clean_text($jinput->get('guest_label', '', 'STRING')), 0, 100, 'UTF-8');
	$this->_data->is_tourist_tax = ($jinput->get('is_tourist_tax', 0, 'int') == 1) ? 1 : 0;
	$this->_data->price_text = mb_substr(LARP_Util::clean_text($jinput->get('price_text', '', 'STRING')), 0, 60, 'UTF-8');
	if (isset($this->_data->show_in_report))
		$this->_data->show_in_report = min(2, max(0, $jinput->get('show_in_report', 0, 'int')));

    $languages = LARP_Util::get_site_languages();
	foreach ($languages as $tag => $title)
        {
        $this->_data->_translations[$tag]['extra_name'] = $jinput->get($tag.'_extra_name', '', 'STRING');
        $this->_data->_translations[$tag]['price_text'] = mb_substr(LARP_Util::clean_text($jinput->get($tag.'_price_text', '', 'STRING')), 0, 60, 'UTF-8');
        $this->_data->_translations[$tag]['description'] = $jinput->get($tag.'_description', '', 'STRING');
        }

	return $this->_data;
}

//-------------------------------------------------------------------------------
// Store a record
//
function store()
{	
	$this->getPostData();				    // get the post data to $this->_data

	if (!$this->check())					// Validate the data
		return false;						// check() may have enqueued an error message
		
	$this->_data->translations = serialize($this->_data->_translations);	    // the language translations
    
    $query = $this->ladb_makeQuery($this->_data, '#__rentalot_plus_extras');
    			
	$result = $this->ladb_execute($query);
	
	if ($result === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}

	$new_id = $this->_db->insertId();	    // if this was an insert, get the id of the new row
	if ($new_id > 0)
		$this->_data->id = $new_id;		    // save the new id in $this->_data

	return true;
}

//-------------------------------------------------------------------------------
// delete one or more extras
// don't delete extras with bookings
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
			
		$query_check = "select count(*) from `#__rentalot_plus_bookingextras` where `extra_id` = $cid";
		
		$count = $this->ladb_loadResult($query_check);
		
		if ($count === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		if ($count != 0)
			{
			$message = Text::_("COM_RENTALOTPLUS_EXTRA_NO_DELETE_BOOKING");
			continue;
			}			

		$query = "delete from `#__rentalot_plus_extras` where `id` = $cid";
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
// Get the list of Extras for the back end Extra list page
//
function getList()
{
// get the filter states, order states, and pagination variables

	$filter_state = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
  	$limit = $this->app->get('list_limit');
	$limitstart = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.extra', 'limitstart', 0, 'int');
	$limitstart = ($limit != 0 ? (floor($limitstart / $limit) * $limit) : 0); // In case limit has been changed

// build the query

	$query_count = "Select count(*) ";
	$query_cols  = "Select * ";
	$query_from  = "From `#__rentalot_plus_extras`";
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
		$result = $this->ladb_execute("UPDATE `#__rentalot_plus_extras` SET `published` = $p WHERE `id` = ".$cid);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
	return true;
}
//-------------------------------------------------------------------------------
// Save the Booking Extras for $booking_id
// Front and back end
//
function storeExtras($booking_id, $booked_extras)
{
	$check_list = '';
	$quoted_booking_id = $this->_db->Quote($booking_id);

	foreach ($booked_extras as $extra_id => $extra_info)
		{
		if ($extra_info['equantity'] > 0)
			{
			$quoted_extra_id = $this->_db->Quote($extra_id);
			$quoted_equantity = $this->_db->Quote($extra_info['equantity']);
			$quoted_total_price = $this->_db->Quote($extra_info['total_price']);
			$query = "INSERT INTO `#__rentalot_plus_bookingextras` (`booking_id`, `extra_id`, `quantity`, `total_price`) 
						VALUES ($quoted_booking_id, $quoted_extra_id, $quoted_equantity, $quoted_total_price)
						ON DUPLICATE KEY UPDATE `quantity` = $quoted_equantity, `total_price` = $quoted_total_price";
			$result = $this->ladb_execute($query);
			if ($result === false)
				{
				if ($this->app->isClient('administrator'))
					$this->app->enqueueMessage("$query - ".$this->ladb_error_text, 'error');
				else
					LARP_trace::trace("$query - ".$this->ladb_error_text);
				continue;
				}
			$check_list .= $quoted_extra_id.",";			
			}
		}

// Delete any entries which do not match the ones that we have updated / inserted
		
	$query = "DELETE FROM `#__rentalot_plus_bookingextras` WHERE `booking_id` = $quoted_booking_id";
					
	if ($check_list !='')				// If not blank, use check_list else delete all
		{
		$check_list = rtrim($check_list,',');
		$query .= " AND (`extra_id` NOT IN (".$check_list."))";
		}
		
	$result = $this->ladb_execute($query);
	if ($result === false)
		{
		if ($this->app->isClient('administrator'))
			$this->app->enqueueMessage("$query - ".$this->ladb_error_text, 'error');
		else
			LARP_trace::trace("$query - ".$this->ladb_error_text);
		}
}

// -------------------------------------------------------------------------------
// Price the extras for a booking
// We add the total pricing to the $extras_list array
// The booking dates are passed in as YYYY-MM-DD
//
function priceExtras(&$extras_list, $datefrom, $dateto, $adults, $children, $babies)
{
	$adults = (int) $adults;
	$children = (int) $children;
	$babies = (int) $babies;
	$people = $adults + $children;
	$heads = $adults + $children + $babies;
	$nights = LARP_Util::number_of_nights($datefrom, $dateto);
	$weeks = ceil($nights / 7);
	$days = $nights + 1;
	LARP_trace::trace("Extras Pricing: $datefrom -> $dateto, nights:$nights, days:$days, weeks:$weeks, adults:$adults, children:$children, babies:$babies, people:$people, heads:$heads");
	$total_extras = 0;
	foreach ($extras_list as $id => $extra)
		{
		$quantity = $extras_list[$id]['equantity'];
		if ($quantity == 0)
			{
			$extras_list[$id]['total_price'] = 0;	// it can still have a price if the quantity was just changed to 0
			continue;
			}
		$price = $extras_list[$id]['extra_price'];
		$price = round($price,2);					// match to client view of currency price
		$price_type = $extras_list[$id]['price_type'];
		switch ($price_type)
			{
			case EXTRA_PRICE_ONCE:							// the quantity is information only, e.g. a cleaning charge for any number of dogs
				$extras_list[$id]['total_price'] = $price;
				break;

			case EXTRA_PRICE_EACH:
			case EXTRA_PRICE_BOOKING:
				$extras_list[$id]['total_price'] = $price * $quantity;
				break;

			case EXTRA_PRICE_WEEKLY:
				$extras_list[$id]['total_price'] = $price * $quantity * $weeks;
				break;
			case EXTRA_PRICE_PER_NIGHT:
				$extras_list[$id]['total_price'] = $price * $quantity * $nights;
				break;

			case EXTRA_PRICE_PERSON_WEEKLY:
				$extras_list[$id]['total_price'] = $people * $price * $quantity * $weeks;
				break;
                
			case EXTRA_PRICE_PERSON_PER_NIGHT:
				$extras_list[$id]['total_price'] = $people * $price * $quantity * $nights;
				break;
                
			case EXTRA_PRICE_PERSON_BOOKING;
				$extras_list[$id]['total_price'] = $people * $price * $quantity;
				break;
                
			case EXTRA_PRICE_BABY_WEEKLY:
				$extras_list[$id]['total_price'] = $babies * $price * $quantity * $weeks;
				break;
                
			case EXTRA_PRICE_BABY_PER_NIGHT:
				$extras_list[$id]['total_price'] = $babies * $price * $quantity * $nights;
				break;
                
			case EXTRA_PRICE_BABY_BOOKING;
				$extras_list[$id]['total_price'] = $babies * $price * $quantity;
				break;

			case EXTRA_PRICE_CHILD_WEEKLY:
				$extras_list[$id]['total_price'] = $children * $price * $quantity * $weeks;
				break;
                
			case EXTRA_PRICE_CHILD_PER_NIGHT:
				$extras_list[$id]['total_price'] = $children * $price * $quantity * $nights;
				break;
                
			case EXTRA_PRICE_CHILD_BOOKING;
				$extras_list[$id]['total_price'] = $children * $price * $quantity;
				break;
                
			case EXTRA_PRICE_ADULT_WEEKLY:
				$extras_list[$id]['total_price'] = $adults * $price * $quantity * $weeks;
				break;
                
			case EXTRA_PRICE_ADULT_PER_NIGHT:
				$extras_list[$id]['total_price'] = $adults * $price * $quantity * $nights;
				break;
                
			case EXTRA_PRICE_ADULT_BOOKING;
				$extras_list[$id]['total_price'] = $adults * $price * $quantity;
				break;
                
			case EXTRA_PRICE_PER_DAY:
				$extras_list[$id]['total_price'] = $price * $quantity * $days;
				break;

			case EXTRA_PRICE_PERSON_PER_DAY:
				$extras_list[$id]['total_price'] = $people * $price * $quantity * $days;
				break;

			case EXTRA_PRICE_BABY_PER_DAY:
				$extras_list[$id]['total_price'] = $babies * $price * $quantity * $days;
				break;

			case EXTRA_PRICE_CHILD_PER_DAY:
				$extras_list[$id]['total_price'] = $children * $price * $quantity * $days;
				break;

			case EXTRA_PRICE_ADULT_PER_DAY:
				$extras_list[$id]['total_price'] = $adults * $price * $quantity * $days;
				break;

			case EXTRA_PRICE_HEAD_BOOKING:
				$extras_list[$id]['total_price'] = $heads * $price * $quantity;
				break;
                
			case EXTRA_PRICE_HEAD_PER_NIGHT:
				$extras_list[$id]['total_price'] = $heads * $price * $quantity * $nights;
				break;
                
			case EXTRA_PRICE_HEAD_WEEKLY:
				$extras_list[$id]['total_price'] = $heads * $price * $quantity * $weeks;
				break;
                
			case EXTRA_PRICE_HEAD_PER_DAY:
				$extras_list[$id]['total_price'] = $heads * $price * $quantity * $days;
				break;

			default:
				$extras_list[$id]['total_price'] = 0;
				break;
			}
		LARP_trace::trace("   ".$extras_list[$id]['extra_name']." (price:$price, price type:$price_type) => ".$extras_list[$id]['total_price']);
		$total_extras += $extras_list[$id]['total_price'];
		}
	LARP_trace::trace("   total => $total_extras");
	return $total_extras;
}

//-------------------------------------------------------------------------------
// Move the ordering of an extra up or down
//
function move($extra_id, $direction)
{
	$row = Table::getInstance('Extra', 'Table', array());
	$row->load($extra_id);
	$row->move($direction);
}

//-------------------------------------------------------------------------------
// Save the ordering of all extras
// $cids is an array of all the extra id's
// $order is an array of required ordering values
// First update all the ordering values, then call Table::reorder() to fix all the values
//
function saveorder($cids, $order)
{
	$cids = ArrayHelper::toInteger($cids);
	$row = Table::getInstance('Extra', 'Table', array());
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

}
