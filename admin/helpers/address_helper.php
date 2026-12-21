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
	
class LARP_address
{

//-------------------------------------------------------------------------------
// validate a customer address
// returns an array of errors, which is empty if there are no errors
//
static function check_address(&$data, $config_data)
{
	if ($data->country == '0')			// '0' is returned by the country select list if no country was selected
		$data->country = '';			// ... change it to blank

	$countries_without_post_codes = array('AF', 'AG', 'AL', 'AO', 'BB', 'BI', 'BJ', 'BO', 'BS', 'BW', 'BZ', 'CF', 'CG', 'CM', 'CO', 
		'DJ', 'DM', 'EG', 'ER', 'FJ', 'GD', 'GH', 'GM', 'GQ', 'GY', 'IE', 'KI', 'KM', 'KP', 'KY', 'LC', 'LY', 'ML', 'MR', 'NA', 
		'NR', 'RW', 'SB', 'SC', 'SL', 'SR', 'ST', 'TD', 'TG', 'TL', 'TO', 'TT', 'TV', 'TZ', 'UG', 'VC', 'VU', 'WS', 'ZW');

	if (in_array($data->country, $countries_without_post_codes))		// if country does not have postcodes
		$config_data->sb_postcode_opt = LARP_FIELD_BOOK_OPTIONAL;		// .. force postcode to be optional

	$errors = array();

	$ret = self::validate_field($config_data->sb_address1_opt, $data->address1, LARP_MAX_ADDRESS_LENGTH);
	if ($ret != '')
		$errors[] = array('field' => 'address1', 'name' => 'COM_RENTALOTPLUS_ADDRESS1', 'error' => $ret);

	$ret = self::validate_field($config_data->sb_address2_opt, $data->address2, LARP_MAX_ADDRESS_LENGTH);
	if ($ret != '')
		$errors[] = array('field' => 'address2', 'name' => 'COM_RENTALOTPLUS_ADDRESS2', 'error' => $ret);

	$ret = self::validate_field($config_data->sb_city_opt, $data->city, LARP_MAX_CITY_LENGTH);
	if ($ret != '')
		$errors[] = array('field' => 'city', 'name' => 'COM_RENTALOTPLUS_CITY', 'error' => $ret);

	$ret = self::validate_field($config_data->sb_county_opt, $data->county, LARP_MAX_COUNTY_LENGTH);
	if ($ret != '')
		$errors[] = array('field' => 'county', 'name' => 'COM_RENTALOTPLUS_COUNTY', 'error' => $ret);

	if (($config_data->sb_county_opt == LARP_FIELD_BOOK_MANDATORY) && ($data->country == 'US') && (!self::check_US_state($data->county)))
		$errors[] = array('field' => 'county', 'name' => 'COM_RENTALOTPLUS_COUNTY', 'error' => Text::_('COM_RENTALOTPLUS_INVALID').' U.S. '.Text::_('COM_RENTALOTPLUS_COUNTY'));

// postcodes in some countries are pure numeric

	$ret = self::validate_field($config_data->sb_postcode_opt, $data->postcode, LARP_MAX_POSTCODE_LENGTH, false);
	if ($ret != '')
		$errors[] = array('field' => 'postcode', 'name' => 'COM_RENTALOTPLUS_POSTCODE', 'error' => $ret);

// country cannot be 1 char
// if 2 chars, it must be a valid country code

	$ret = self::validate_field($config_data->sb_country_opt, $data->country, LARP_MAX_COUNTRY_LENGTH);
	if (($ret == '') && strlen($data->country) == 1)
		$ret = Text::_('COM_RENTALOTPLUS_INVALID');
	if (($ret == '') && strlen($data->country) == 2)
		{
		$country_name = self::get_country_name($data->country);
		if (empty($country_name))
			$ret = Text::_('COM_RENTALOTPLUS_INVALID');
		}
	if ($ret != '')
		$errors[] = array('field' => 'country', 'name' => 'COM_RENTALOTPLUS_COUNTRY', 'error' => $ret);
		
	return $errors;
}

//-------------------------------------------------------------------------------
// Validate a single address field
//
static function validate_field($option, $value, $max_length, $alpha_check=true)
{
	if (strlen($value) > $max_length)
		return Text::sprintf('COM_RENTALOTPLUS_MAX_LENGTH', $max_length);
	if (($option == LARP_FIELD_BOOK_MANDATORY) && empty($value))
		return Text::_('COM_RENTALOTPLUS_REQUIRED');
	if (!LARP_Util::is_string($value, 0, $max_length, $alpha_check))
		return Text::_('COM_RENTALOTPLUS_INVALID');
	return '';
}

//-------------------------------------------------------------------------------
// Construct a full address from all the parts
//
static function full_address($address1, $address2, $city, $county, $postcode, $country)
{
	$fulladdress = $address1;

	if ($address2 != '')
		$fulladdress .= ', '.$address2;

	if ($city != '')
		$fulladdress .= ', '.$city;
		
	if (($country == 'US') and (strlen($county) == 2))
		{
		$us_states = self::init_US_States();
		if (array_key_exists($county,$us_states))
			$county = $us_states[$county];
		}
	
	if ($county != '')
		$fulladdress .= ', '.$county;

	if ($postcode != '')
		$fulladdress .= ', '.$postcode;

	$country_name = $country;
	if (strlen($country) == 2)
		$country_name = self::get_country_name($country);
	if ($country_name != '')
		$fulladdress .= ', '.$country_name;

	return $fulladdress;
}

//-------------------------------------------------------------------------------
// Get a country name from a country code
//
static function get_country_name($country_code)
{
	$model = new LARP_model;
	$query = "SELECT `country_name` from `#__rentalot_plus_countries` WHERE `country_code` = ".\Joomla\CMS\Factory::getDbo()->quote($country_code);
	$country_name = $model->ladb_loadResult($query);
	if ($country_name === false)
		return $country_code;
	else
		return $country_name;
}

//-------------------------------------------------------------------------------
// Initialise the American States Code List
//
static function init_US_States()
{
	$us_state = array();
	$us_state['AL'] = "Alabama";
	$us_state['AK'] = "Alaska";
	$us_state['AZ'] = "Arizona";
	$us_state['AR'] = "Arkansas";
	$us_state['CA'] = "California";
	$us_state['CO'] = "Colorado";
	$us_state['CT'] = "Connecticut";
	$us_state['DE'] = "Delaware";
	$us_state['FL'] = "Florida";
	$us_state['GA'] = "Georgia";
	$us_state['HI'] = "Hawaii";
	$us_state['ID'] = "Idaho";
	$us_state['IL'] = "Illinois";
	$us_state['IN'] = "Indiana";
	$us_state['IA'] = "Iowa";
	$us_state['KS'] = "Kansas";
	$us_state['KY'] = "Kentucky";
	$us_state['LA'] = "Louisiana";
	$us_state['ME'] = "Maine";
	$us_state['MD'] = "Maryland";
	$us_state['MA'] = "Massachusetts";
	$us_state['MI'] = "Michigan";
	$us_state['MN'] = "Minnesota";
	$us_state['MS'] = "Mississippi";
	$us_state['MO'] = "Missouri";
	$us_state['MT'] = "Montana";
	$us_state['NE'] = "Nebraska";
	$us_state['NV'] = "Nevada";
	$us_state['NH'] = "New Hampshire";
	$us_state['NJ'] = "New Jersey";
	$us_state['NM'] = "New Mexico";
	$us_state['NY'] = "New York";
	$us_state['NC'] = "North Carolina";
	$us_state['ND'] = "North Dakota";
	$us_state['OH'] = "Ohio";
	$us_state['OK'] = "Oklahoma";
	$us_state['OR'] = "Oregon";
	$us_state['PA'] = "Pennsylvania";
	$us_state['RI'] = "Rhode Island";
	$us_state['SC'] = "South Carolina";
	$us_state['SD'] = "South Dakota";
	$us_state['TN'] = "Tennessee";
	$us_state['TX'] = "Texas";
	$us_state['UT'] = "Utah";
	$us_state['VT'] = "Vermont";
	$us_state['VA'] = "Virginia";
	$us_state['WA'] = "Washington";
	$us_state['WV'] = "West Virginia";
	$us_state['WI'] = "Wisconsin";
	$us_state['WY'] = "Wyoming";

	return $us_state;
}

//-------------------------------------------------------------------------------
// Check if an input US state is valid
//
static function check_US_state($state)
{
	$us_states = self::init_US_States();

	$us_states = array_map('strtolower', $us_states);		// convert all states to lower case for the validation check
	$state = strtolower($state);
	if (in_array($state, $us_states)) 						// is it a valid full state name?
		return true;
	
	if (array_key_exists(strtoupper($state), $us_states))	// is it a valid state code?
		return true;
		
	return false;
}

}