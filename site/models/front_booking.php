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

class RentalotplusModelFront_Booking extends LARP_model
{
var $_data;

// -------------------------------------------------------------------------------
// Get the post data from the _book1 view
// - dates stored in this view are always YYYY-MM-DD
//
function getPostData($config_data, $extras_list)
{
	$jinput = Factory::getApplication()->input;
	$this->_data = new stdClass();
	$this->_data->salutation = $jinput->get('salutation', '', 'STRING');
	$this->_data->forenames = $jinput->get('forenames', '', 'STRING');
	$this->_data->surname = $jinput->get('surname', '', 'STRING');
	$this->_data->address1 = $jinput->get('address1', '', 'STRING');
	$this->_data->address2 = $jinput->get('address2', '', 'STRING');
	$this->_data->city = $jinput->get('city', '', 'STRING');
	$this->_data->postcode = $jinput->get('postcode', '', 'STRING');
	$this->_data->county = $jinput->get('county', '', 'STRING');
	$this->_data->country = $jinput->get('country', '', 'STRING');
	$this->_data->email = $jinput->get('email','', 'STRING');
	$this->_data->phone_home = $jinput->get('phone_home','', 'STRING');
	$this->_data->phone_mobile = $jinput->get('phone_mobile','', 'STRING');
	$this->_data->comments = $jinput->get('comments','', 'STRING');
	$this->_data->num_adults = $jinput->get('num_adults',1, 'int');
	$this->_data->num_children = $jinput->get('num_children',0, 'int');
	$this->_data->num_babies = $jinput->get('num_babies',0, 'int');
	$this->_data->leadsource_id = $jinput->get('leadsource_id',0, 'int');
	$this->_data->extra_qty_array = $jinput->get('extra_qty',array(), 'ARRAY');
	foreach ($extras_list as $id => $value)
		if (!isset($this->_data->extra_qty_array[$id]))		// prevent missing mandatory extras
			$this->_data->extra_qty_array[$id] = $extras_list[$id]['default_num'];
	$this->_data->voucher_code = $jinput->get('voucher_code', '', 'STRING');
	$this->_data->udf1 = $jinput->get('udf1', '', 'STRING');
	$this->_data->udf2 = $jinput->get('udf2', '', 'STRING');
	$this->_data->udf3 = $jinput->get('udf3', '', 'STRING');
	$this->_data->udf4 = $jinput->get('udf4', '', 'STRING');
	$this->_data->udf5 = $jinput->get('udf5', '', 'STRING');
	$this->_data->udl1 = $jinput->get('udl1', 0, 'int');
	$list_list = str_replace(array("\r","\n"),'',$config_data->udf_list_list);
	$list_array = explode(",",$list_list);
	if (isset($list_array[$this->_data->udl1]))
		$this->_data->udl1_value = $list_array[$this->_data->udl1];
	else
		$this->_data->udl1_value = '';
	return $this->_data;
}

//---------------------------------------------------------------
// Validate the data.
// Returns TRUE on success or FALSE if there is an error
//
function check_data(&$errorMessages, $leadsource_list, $extras_list, $config_data, $unit_data)
{
	$errorMessages = array();

	LARP_trace::trace("Front Booking->check_data");

// if the file exists, check for custom business rules

	if (file_exists(JPATH_SITE.'/components/com_rentalotplus/models/my_booking_rules.php'))
		{
		require_once JPATH_SITE.'/components/com_rentalotplus/models/my_booking_rules.php';
		if (check_my_booking_rules($customErrors) === false)
			{
			$errorMessages['top'] = $customErrors['main'];
			return false;
			}
		}

// check that the unit is bookable online
// we try not to show book buttons for non-bookable units, but there are a few ways that users could slip through
// this will stop them

	if (!$unit_data->bookable_online)
        {
        $errorMessages['top'] = Text::sprintf('COM_RENTALOT_PLUS_X_NOT_BOOKABLE_ONLINE', $unit_data->unit_name);
		return false;
		}

// validate the name fields

	if (empty($this->_data->salutation))
		{
		if ($config_data->sb_salutation_opt == LARP_FIELD_BOOK_MANDATORY)
			$errorMessages['salutation'] = Text::_('COM_RENTALOTPLUS_REQUIRED');
		}
	else
		{
		if (!preg_match(LARP_NAME_REGEX, $this->_data->salutation))           // \pL is the Unicode character class
			$errorMessages['salutation'] = Text::_('COM_RENTALOTPLUS_INVALID');
		if (strlen($this->_data->salutation) > LARP_MAX_NAME_LENGTH)
			$errorMessages['salutation'] = Text::sprintf('COM_RENTALOTPLUS_MAX_LENGTH', LARP_MAX_NAME_LENGTH);
		}

	if (!preg_match(LARP_NAME_REGEX, $this->_data->forenames))
  		$errorMessages['forenames'] = Text::_('COM_RENTALOTPLUS_INVALID');
	if (strlen($this->_data->forenames) > LARP_MAX_NAME_LENGTH)
  		$errorMessages['forenames'] = Text::sprintf('COM_RENTALOTPLUS_MAX_LENGTH', LARP_MAX_NAME_LENGTH);
	if (empty($this->_data->forenames))
		$errorMessages['forenames'] = Text::_('COM_RENTALOTPLUS_REQUIRED');

	if (!preg_match(LARP_NAME_REGEX, $this->_data->surname))
  		$errorMessages['surname'] = Text::_('COM_RENTALOTPLUS_INVALID');
	if (strlen($this->_data->surname) > LARP_MAX_NAME_LENGTH)
  		$errorMessages['surname'] = Text::sprintf('COM_RENTALOTPLUS_MAX_LENGTH', LARP_MAX_NAME_LENGTH);
	if (empty($this->_data->surname))
		$errorMessages['surname'] = Text::_('COM_RENTALOTPLUS_REQUIRED');

// validate the address fields

	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/address_helper.php';
	$address_errors = LARP_address::check_address($this->_data, $config_data);
	if (!empty($address_errors))
		foreach ($address_errors as $error)
			$errorMessages[$error['field']] = $error['error'];

// validate the email address
	
	if (!LARP_Util::is_email($this->_data->email, false))
		$errorMessages['email'] = Text::_('COM_RENTALOTPLUS_INVALID_EMAIL_ADDRESS');

// validate phone_home

	if ($config_data->sb_home_phone_opt != LARP_FIELD_DISABLED)
		{
		if ($config_data->sb_home_phone_opt == LARP_FIELD_BOOK_MANDATORY)
			$test = false;		// Must not be blank
		else
			$test = true;		// Can be blank
		
		if (!LARP_Util::check_phone_field($this->_data->phone_home))		// cleans the number and converts it to +49...
			$errorMessages['phone_home'] = Text::_('COM_RENTALOTPLUS_PHONE_INVALID');
	
		if ((empty($this->_data->phone_home)) && ($config_data->sb_home_phone_opt == LARP_FIELD_BOOK_MANDATORY))
			$errorMessages['phone_home'] = Text::_('COM_RENTALOTPLUS_REQUIRED');
		}

// validate phone_mobile

	if ($config_data->sb_mobile_phone_opt != LARP_FIELD_DISABLED)
		{
		if ($config_data->sb_mobile_phone_opt == LARP_FIELD_BOOK_MANDATORY)
			$test = false;		// Must not be blank
		else
			$test = true;		// Can be blank
		
		if (!LARP_Util::check_phone_field($this->_data->phone_mobile))	// cleans the number and converts it to +49...
			$errorMessages['phone_mobile'] = Text::_('COM_RENTALOTPLUS_PHONE_INVALID');

		if ((empty($this->_data->phone_mobile)) && ($config_data->sb_mobile_phone_opt == LARP_FIELD_BOOK_MANDATORY))
			$errorMessages['phone_mobile'] = Text::_('COM_RENTALOTPLUS_REQUIRED');
		}

// validate num_adults - if it's shown, it can't be blank

	$total_people = 0;

	if ($config_data->sb_people == NO_PEOPLE)			// if the form doesn't show number of adults
		$this->_data->num_adults = '0';
	else
		{	
		if (!LARP_Util::is_posint($this->_data->num_adults, false, 1, 999))
			$errorMessages['num_adults'] = Text::_('COM_RENTALOTPLUS_INVALID');
		else
			$total_people += ((int) $this->_data->num_adults);

		if (empty($this->_data->num_adults))
			$errorMessages['num_adults'] = Text::_('COM_RENTALOTPLUS_REQUIRED');

// validate num_children - allow blank

		if (!LARP_Util::is_posint($this->_data->num_children, true, 0, 999))
			$errorMessages['num_children'] = Text::_('COM_RENTALOTPLUS_INVALID');
		else
			$total_people += ((int) $this->_data->num_children);

// validate num_babies - allow blank

		if (!LARP_Util::is_posint($this->_data->num_babies, true, 0, 999))
			$errorMessages['num_babies'] = Text::_('COM_RENTALOTPLUS_INVALID');
		else							// include the number of babies?
			{
			if (($config_data->sb_inc_babies == 1) && ($this->_data->num_babies != ''))
				$total_people += ((int) $this->_data->num_babies);
			}

// validate total number of adults and children <= max_people

		if (($unit_data->max_people > 0) && ($total_people > $unit_data->max_people))
			$errorMessages['num_adults'] = Text::_('COM_RENTALOTPLUS_MAX_PEOPLE').': '.$unit_data->max_people;
		}

// validate the leadsource if applicable

	if ($config_data->sb_leadsource == LARP_FIELD_BOOK_MANDATORY)
		{
		$num_leadsources = count($leadsource_list);
		if ($num_leadsources == 2)					// there is exactly one leadsource, so we don't show the list on the form
			{
			end($leadsource_list);
			$this->_data->leadsource_id = key($leadsource_list);
			}
		if (($num_leadsources > 2) && (empty($this->_data->leadsource_id)))
			$errorMessages['leadsource'] = Text::_('COM_RENTALOTPLUS_REQUIRED');
		}
	if (!LARP_Util::is_posint($this->_data->leadsource_id, true, 0, 9999999)) // must include 0 in case LS is optional
		$errorMessages['leadsource'] = Text::_('COM_RENTALOTPLUS_INVALID');

// validate the user defined list selection
// If the list is mandatory but there is not more than 1 item, we can't enforce mandatory because it could never be valid

   	$list_list = str_replace(array("\r","\n"),'',$config_data->udf_list_list);	// remove any CR's and LF's
	$list_array = explode(",",$list_list);					        // make it an array
	if (in_array($config_data->udf_list_opt, array(LARP_FIELD_BOOK_MANDATORY, LARP_FIELD_BOTH_MANDATORY))
    && (count($list_array) > 1)
    && ($config_data->udf_list_prompt != '')
    && (empty($this->_data->udl1)))
   		$errorMessages['udl1'] = Text::_('COM_RENTALOTPLUS_REQUIRED');

// user defined fields 1 - 5

	for ($i = 1; $i <= 5; $i++)
		{
		$config_opt = 'udf_opt'.$i;
		$config_prompt = 'udf_prompt'.$i;
		$field_name = 'udf'.$i;
        if (in_array($config_data->$config_opt, array(LARP_FIELD_BOOK_MANDATORY, LARP_FIELD_BOTH_MANDATORY))
		&& ($config_data->$config_prompt != '')
		&& ($this->_data->$field_name == '') )
			$errorMessages[$field_name] = Text::_('COM_RENTALOTPLUS_REQUIRED');
		if (strlen($this->_data->$field_name) > LARP_MAX_UDF_LENGTH)
			$errorMessages[$field_name] = Text::sprintf('COM_RENTALOTPLUS_MAX_LENGTH', LARP_MAX_UDF_LENGTH);
		}

// comments

	if (!LARP_Util::is_string($this->_data->comments))
		$errorMessages['comments'] = Text::_('COM_RENTALOTPLUS_INVALID');
	if (strlen($this->_data->comments) > LARP_MAX_COMMENTS_LENGTH)
  		$errorMessages['comments'] = Text::sprintf('COM_RENTALOTPLUS_MAX_LENGTH', LARP_MAX_COMMENTS_LENGTH);
        
// extras

	foreach ($this->_data->extra_qty_array as $extra_id => &$qty)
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
				if (empty($this->_data->num_babies))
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
		
    if (empty($errorMessages))
    	return true;

	$errorMessages['top'] = Text::_('COM_RENTALOTPLUS_ERRORS_BELOW');
	LARP_trace::trace("Booking validation errors: ".print_r($errorMessages,true));
    return false;
}

}