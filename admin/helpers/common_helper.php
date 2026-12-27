<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 19 February 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Installer\Installer;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

define("LARP_COMPONENT", "com_rentalotplus");
define("LARP_COMPONENT_NAME", "Rentalot Plus");
define("LARP_COMPONENT_LINK", "index.php?option=com_rentalotplus");

define("LARP_ADMIN_ASSETS_URL", Uri::root().'/administrator/components/com_rentalotplus/assets/');
define("LARP_SITE_ASSETS_URL", Uri::root(true).'/media/com_rentalotplus/');
define("LARP_SITE_ASSETS_PATH", JPATH_SITE.'/media/com_rentalotplus/');

define("STATE_ALL", -1);
define("STATE_PROV_BOOKED_BLOCKED", -2);	// reserved + booked + blocked: everything that occupies the calendar
define("STATE_BOOKINGS", -6);					// reserved + booked + completed: real bookings (no enquiries, no blocked days, no cancelled)
define("STATE_AVAILABLE", -4);
define("STATE_NO_PRICE", -5);
define("STATE_PROVISIONAL", 0);		// 0, 1, 2, and 3 are used on booking records
define("STATE_BOOKED", 1);
define("STATE_INACTIVE", 2);		// previously STATE_CANCELLED
define("STATE_CANCELLED", STATE_INACTIVE);	// old name, still used in ical_helper.php
define("STATE_COMPLETED", 3);
define("STATE_BLOCKED", 4);		// not a guest booking: the unit is blocked (cleaning, owner use ...); looks like a booking in the calendars
define("STATE_ENQUIRIES", 9);

// Used to determine whether (and how) the number of people are used in the Self Booking process

define("NUM_ADULTS_CHILDREN_BABIES", 0);
define("NUM_ADULTS_CHILDREN", 1);
define("NUM_PEOPLE", 2);
define("NO_PEOPLE", 3);

define("PAYMENT_TYPE_NONE", 0);
define("PAYMENT_TYPE_PERCENT", 1);
define("PAYMENT_TYPE_FIXED", 2);
define("PAYMENT_TYPE_FULL", 3);

define("PAYMENT_TIME_DAYS_BEFORE", 0);
define("PAYMENT_TIME_WEEKS_BEFORE", 1);
define("PAYMENT_TIME_NOW", 2);
define("PAYMENT_TIME_DAYS_AFTER", 3);
define("PAYMENT_TIME_WEEKS_AFTER", 4);

define("LARP_SD_APPORTION_ALL", 0);     // security deposit apportion over all payments
define("LARP_SD_FIRST_PAYMENT", 1);     // security deposit collected with first payment
define("LARP_SD_LAST_PAYMENT", 2);      // security deposit collected with last payment

// these formats are for MySql date_format() but also used by LARP_Util::format_date()

define("LARP_DATE_FORMAT_1", "%a %d %b %Y");	// Mon 03 Jan YYYY
define("LARP_DATE_FORMAT_2", "%a %M %e");	 	// Mon January 3
define("LARP_DATE_FORMAT_3", "%W %M %e");	 	// Monday January 3
define("LARP_DATE_FORMAT_4", "%M %e");		 	// January 3
define("LARP_DATE_FORMAT_5", "%e %M %Y");	 	// 3 January YYYY
define("LARP_DATE_FORMAT_6", "%d %M %y");	 	// 03 January YY
define("LARP_DATE_FORMAT_7", "%d-%m-%y");	 	// 31-01-YY
define("LARP_DATE_FORMAT_8", "%m-%d-%y");	 	// 01-31-YY
define("LARP_DATE_FORMAT_9", "%W %e %M %Y");	// Monday 31 January YYYY
define("LARP_DATE_FORMAT_10", "%Y-%m-%d");	 	// YYYY-01-31
define("LARP_DATE_FORMAT_11", "%d.%m.%Y");	 	// 31.01.YYYY
define("LARP_DATE_FORMAT_12", "%m-%d-%Y");	 	// 01-31-YYYY
define("LARP_DATE_FORMAT_13", "%d/%m/%Y");	 	// 31/01/YYYY
define("LARP_DATE_FORMAT_14", "%m/%d/%Y");	 	// 01/31/YYYY
define("LARP_DATE_FORMAT_15", "%a %d %b %y"); 	// Mon 03 Jan YY
define("LARP_DATE_FORMAT_16", "%M %Y");		 	// January YYYY
define("LARP_DATE_FORMAT_17", "%W");			// Monday
define("LARP_DATE_FORMAT_18", "%d-%m-%Y");	 	// 31-12-YYYY

define("CURRENCY_FORMAT_UK", 1);			    // sometimes we force this format
define("CURRENCY_FORMAT_0", '1234.56');
define("CURRENCY_FORMAT_1", '$1,234.56');
define("CURRENCY_FORMAT_2", '$1.234,56');
define("CURRENCY_FORMAT_3", '$1 234,56');
define("CURRENCY_FORMAT_4", '$1 234.56');
define("CURRENCY_FORMAT_5", '1,234.56$');
define("CURRENCY_FORMAT_6", '1.234,56$');
define("CURRENCY_FORMAT_7", '$1234.56');
define("CURRENCY_FORMAT_8", '$ 1234.56');
define("CURRENCY_FORMAT_9", '$ 123456');
define("CURRENCY_FORMAT_10", '123456 $');
define("CURRENCY_FORMAT_11", '1234,56');

define("BOOKED_PERIODS_PRICE", 1);		// show booked periods with original price
define("BOOKED_PERIODS_TEXT", 2);		// show booked periods with alternate text
define("BOOKED_PERIODS_HIDDEN", 3);		// do not show booked periods

define("CONFIG_CATEGORY_GENERAL",         1);
define("CONFIG_CATEGORY_ENQUIRY",         2);
define("CONFIG_CATEGORY_CLASSIC",         3);
define("CONFIG_CATEGORY_SELFBOOK",        4);
define("CONFIG_CATEGORY_NOTIFIER",        5);
define("CONFIG_CATEGORY_SCHEDULE",        6);
define("CONFIG_CATEGORY_TEMPLATE_USER",   8);              // emails defined by the site admin and sent to clients
define("CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT",  9);   // previously CONFIG_CATEGORY_TEMPLATE_EMAIL
define("CONFIG_CATEGORY_TEMPLATE_TEXT_NO_MERGE", 11);
define("CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE", 12);
define("CONFIG_CATEGORY_FILTER_STATE",        13);
define("CONFIG_CATEGORY_MAP",                 14);
define("CONFIG_CATEGORY_SYNC", 		          15);
define("CONFIG_CATEGORY_MY_BOOKING_TEMPLATE", 16);
define("CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN", 17);		// system emails to the admin

define("LARP_FIELD_DISABLED",       0);
define("LARP_FIELD_ADMIN_ONLY",     1);
define("LARP_FIELD_ENQ_OPTIONAL",   2);
define("LARP_FIELD_ENQ_MANDATORY",  3);
define("LARP_FIELD_BOOK_OPTIONAL",  4);
define("LARP_FIELD_BOOK_MANDATORY", 5);
define("LARP_FIELD_BOTH_OPTIONAL",  6);
define("LARP_FIELD_BOTH_MANDATORY", 7);

define("LARP_MAX_NAME_LENGTH", 60);
define("LARP_MAX_PHONE_LENGTH", 30);
define("LARP_MAX_EMAIL_LENGTH", 80);
define("LARP_MAX_UDF_LENGTH", 255);
define("LARP_MAX_PROMPT_LENGTH", 150);		// labels of the message field, the captcha and the user defined fields
define("LARP_MAX_COMMENTS_LENGTH", 4000);
define("LARP_MAX_ADDRESS_LENGTH", 100);
define("LARP_MAX_CITY_LENGTH", 40);    
define("LARP_MAX_COUNTY_LENGTH", 40);    
define("LARP_MAX_POSTCODE_LENGTH", 10);
define("LARP_MAX_COUNTRY_LENGTH", 40); 
define("LARP_MAX_DISCOUNT_NUM", 15);		// number of discount levels
define("LARP_MAX_BOOKING_REF", 25); 

define("EXTRA_PRICE_WEEKLY",0);
define("EXTRA_PRICE_PER_NIGHT",1);
define("EXTRA_PRICE_BOOKING",2);
define("EXTRA_PRICE_EACH",3);
define("EXTRA_PRICE_PERSON_WEEKLY",4);
define("EXTRA_PRICE_PERSON_PER_NIGHT",5);
define("EXTRA_PRICE_PERSON_BOOKING",6);
define("EXTRA_PRICE_BABY_WEEKLY",7);
define("EXTRA_PRICE_BABY_PER_NIGHT",8);
define("EXTRA_PRICE_BABY_BOOKING",9);
define("EXTRA_PRICE_CHILD_WEEKLY",10);
define("EXTRA_PRICE_CHILD_PER_NIGHT",11);
define("EXTRA_PRICE_CHILD_BOOKING",12);
define("EXTRA_PRICE_ADULT_WEEKLY",13);
define("EXTRA_PRICE_ADULT_PER_NIGHT",14);
define("EXTRA_PRICE_ADULT_BOOKING",15);
define("EXTRA_PRICE_PER_DAY",16);
define("EXTRA_PRICE_PERSON_PER_DAY",17);
define("EXTRA_PRICE_BABY_PER_DAY",18);
define("EXTRA_PRICE_CHILD_PER_DAY",19);
define("EXTRA_PRICE_ADULT_PER_DAY",20);
define("EXTRA_PRICE_HEAD_BOOKING",21);
define("EXTRA_PRICE_HEAD_PER_NIGHT",22);
define("EXTRA_PRICE_HEAD_WEEKLY",23);
define("EXTRA_PRICE_HEAD_PER_DAY",24);
define("EXTRA_PRICE_ONCE",25);

define("DISCOUNT_PERCENT", 0);
define("DISCOUNT_FIXED",   1);

define("VOUCHER_PERCENT", 0);
define("VOUCHER_FIXED", 1);

define("DAILY_STATS_NONE", 0);
define("DAILY_STATS_1_MONTH", 10);
define("DAILY_STATS_1_YEAR", 20);
define("DAILY_STATS_2_YEAR", 30);
define("DAILY_STATS_FOREVER", 100);

define("LARP_PLOTALOT_LINK", "about:blank");

// Availability flags

define("GA_VALID",               0);    // means no error or dates are empty
define("GA_AVAILABLE",           1);
define("GA_DATE_ERROR",          2);	// dates invalid or inconsistent
define("GA_NOT_START_OF_PERIOD", 5);	// start date not = start of period
define("GA_NOT_END_OF_PERIOD",   6);	// start date not = start of period
define("GA_LESS_THAN_MIN_DAYS",  7);	// attempting to book less than minimum number of days
define("GA_MORE_THAN_MAX_DAYS",  8);	// attempting to book more than maximum number of days
define("GA_NOT_AVAILABLE",       9);
define("GA_BAD_VOUCHER",         10);
define("GA_TOO_CLOSE",           11);	// attempting to book less than sb_days_in_advance before arrival

// Enquiry options for the Show Copy Me

define("LARP_COPYME_NEVER", 0);
define("LARP_COPYME_CHOOSE", 1);
define("LARP_COPYME_ALWAYS", 2);

// Map link types

define("LARP_LINK_NONE", 0);
define("LARP_LINK_CHECK", 1);
define("LARP_LINK_CLASIC", 2);
define("LARP_LINK_DAILY", 3);
define("LARP_LINK_BLOCK", 4);
define("LARP_LINK_BOOK", 5);

// Log entry types

define("LARP_LOG_NONE", 0);
define("LARP_LOG_NOTIFIER_START", 1);
define("LARP_LOG_OK", 2);
define("LARP_LOG_INFO", 3);
define("LARP_LOG_OTHER_ERROR", 4);
define("LARP_LOG_ADMIN_EMAIL_OK", 5);
define("LARP_LOG_EMAIL_FAIL", 6);
define("LARP_LOG_EXCHANGE_RATE_UPDATE_OK", 7);
define("LARP_LOG_EXCHANGE_RATE_UPDATE_FAIL", 8);
define("LARP_LOG_DATABASE_ERROR", 9);
define("LARP_LOG_SYNC_EXPORT", 10);				// not currently used
define("LARP_LOG_CLIENT_EMAIL_OK", 11);
define("LARP_LOG_PAYMENT_EVENT", 12);
define("LARP_LOG_DOCUMENT_CREATE", 13);
define("LARP_LOG_SYNC_IMPORT", 14);
define("LARP_LOG_SYNC_ERROR", 15);
define("LARP_LOG_CHECKOUT", 16);
define("LARP_LOG_CHECKOUT_STRUCT", 17);

define("LARP_DATES_ARRIVE_DEPART", 0);			// Date input types	
define("LARP_DATES_CHECKIN_CHECKOUT", 1);
define("LARP_DATES_COLLECT_RETURN", 2);
define("LARP_DATES_ARRIVE_NUM_NIGHTS", 3);
define("LARP_DATES_CHECKIN_NUM_NIGHTS", 4);
define("LARP_DATES_COLLECT_NUM_NIGHTS", 5);

define("LARP_RECAP_NONE",          0);			// reCaptcha themes
define("LARP_RECAP_DARK",          1);
define("LARP_RECAP_LIGHT",         2);
define("LARP_RECAP_DARK_COMPACT",  3);
define("LARP_RECAP_LIGHT_COMPACT", 4);

define("LARP_SYNC_ICAL_EXPORT",    0);			// booking syncronisation task types
define("LARP_SYNC_ICAL_IMPORT",    1);
define("LARP_SYNC_CARDDAV",        2);			// read-only CardDAV address book of the guests
define("LARP_SYNC_NAME_FULL",      0);          // export full name
define("LARP_SYNC_NAME_INITIALS",  1);          // export initials
define("LARP_SYNC_NAME_REF",       2);          // export the Booking Reference instead
define("LARP_SYNC_ACTION_NEW",           1);
define("LARP_SYNC_ACTION_NO_CHANGE",     2);
define("LARP_SYNC_ACTION_UPDATE_STATUS", 3);
define("LARP_SYNC_ACTION_ERROR",         4);
define("LARP_SYNC_ACTION_OVERLAP",       5);
define("LARP_SYNC_ACTION_IGNORE",        6);
define("LARP_SYNC_EXPORT_RP_BOOKINGS",   1);	// export bookings originated by Rentalot Plus only
define("LARP_SYNC_IMPORT_OK",   0);
define("LARP_SYNC_IMPORT_FAIL", 1);

define("LARP_BOOKING_SOURCE_NONE",       0);	// no source so pre-version 16
define("LARP_BOOKING_SOURCE_FREE",       1);	// imported from Free Rentalot
define("LARP_BOOKING_SOURCE_ADMIN",      2);	// created by admin
define("LARP_BOOKING_SOURCE_ONLINE",     3);	// front-end online booking
define("LARP_BOOKING_SOURCE_ICAL",       4);	// created by iCal import

define("LARP_NAME_REGEX", "/^[ ,.'‘’\-\pL]+$|^$/uD");// name validation regex, \pL is the Unicode character class

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/trace_helper.php'; 	// DO NOT MOVE

class LARP_Util
{
//-------------------------------------------------------------------------------
// Construct the Extra Price Types list
//
static function extra_price_types()
{
	return array(
		EXTRA_PRICE_EACH             => Text::_("COM_RENTALOTPLUS_EXTRA_PRICE_EACH"),
		EXTRA_PRICE_BOOKING          => Text::_("COM_RENTALOTPLUS_EXTRA_PRICE_BOOKING"),
		EXTRA_PRICE_ONCE             => Text::_("COM_RENTALOTPLUS_EXTRA_PRICE_ONCE"),
		EXTRA_PRICE_BABY_BOOKING     => Text::_('COM_RENTALOTPLUS_EXTRA_PRICE_BABY_BOOKING'),
		EXTRA_PRICE_CHILD_BOOKING    => Text::_('COM_RENTALOTPLUS_EXTRA_PRICE_CHILD_BOOKING'),
		EXTRA_PRICE_ADULT_BOOKING    => Text::_('COM_RENTALOTPLUS_EXTRA_PRICE_ADULT_BOOKING'),
		EXTRA_PRICE_PERSON_BOOKING   => Text::_('COM_RENTALOTPLUS_EXTRA_PRICE_PERSON_BOOKING'),
		EXTRA_PRICE_HEAD_BOOKING     => Text::_('COM_RENTALOTPLUS_PER_HEAD_PER_BOOKING'),
		EXTRA_PRICE_PER_NIGHT        => Text::_("COM_RENTALOTPLUS_PER_NIGHT"),
		EXTRA_PRICE_BABY_PER_NIGHT   => Text::_('COM_RENTALOTPLUS_PER_BABY_PER_NIGHT'),
		EXTRA_PRICE_CHILD_PER_NIGHT  => Text::_('COM_RENTALOTPLUS_PER_CHILD_PER_NIGHT'),
		EXTRA_PRICE_ADULT_PER_NIGHT  => Text::_('COM_RENTALOTPLUS_PER_ADULT_PER_NIGHT'),
		EXTRA_PRICE_PERSON_PER_NIGHT => Text::_('COM_RENTALOTPLUS_PER_PERSON_PER_NIGHT'),
		EXTRA_PRICE_HEAD_PER_NIGHT   => Text::_('COM_RENTALOTPLUS_PER_HEAD_PER_NIGHT'),
		EXTRA_PRICE_WEEKLY           => Text::_("COM_RENTALOTPLUS_EXTRA_PRICE_WEEKLY"),
		EXTRA_PRICE_BABY_WEEKLY      => Text::_('COM_RENTALOTPLUS_EXTRA_PRICE_BABY_WEEKLY'),
		EXTRA_PRICE_CHILD_WEEKLY     => Text::_('COM_RENTALOTPLUS_EXTRA_PRICE_CHILD_WEEKLY'),
		EXTRA_PRICE_ADULT_WEEKLY     => Text::_('COM_RENTALOTPLUS_EXTRA_PRICE_ADULT_WEEKLY'),
		EXTRA_PRICE_PERSON_WEEKLY    => Text::_('COM_RENTALOTPLUS_EXTRA_PRICE_PERSON_WEEKLY'),
		EXTRA_PRICE_HEAD_WEEKLY      => Text::_('COM_RENTALOTPLUS_PER_HEAD_PER_WEEK'),
		EXTRA_PRICE_PER_DAY          => Text::_('COM_RENTALOTPLUS_EXTRA_PRICE_DAILY'),
		EXTRA_PRICE_BABY_PER_DAY     => Text::_('COM_RENTALOTPLUS_EXTRA_PRICE_BABY_DAILY'),
		EXTRA_PRICE_CHILD_PER_DAY    => Text::_('COM_RENTALOTPLUS_EXTRA_PRICE_CHILD_DAILY'),
		EXTRA_PRICE_ADULT_PER_DAY    => Text::_('COM_RENTALOTPLUS_EXTRA_PRICE_ADULT_DAILY'),
		EXTRA_PRICE_PERSON_PER_DAY   => Text::_('COM_RENTALOTPLUS_EXTRA_PRICE_PERSON_DAILY'),
		EXTRA_PRICE_HEAD_PER_DAY     => Text::_('COM_RENTALOTPLUS_PER_HEAD_PER_DAY'));
}

//-------------------------------------------------------------------------------
// Return the text to show after the price of an extra: its own text or the price type
//
static function extra_price_text($extra)
{
	$text = trim((string) ($extra['price_text'] ?? ''));
	return ($text === '') ? (self::extra_price_types()[$extra['price_type']] ?? '') : self::h($text);
}

//-------------------------------------------------------------------------------
// Return a day of week number as a string
//
static function day2string($day, $abbr = false)
{
	switch ($day)
		{
		case 0: return $abbr ? Text::_('SUN') : Text::_('SUNDAY');
		case 1: return $abbr ? Text::_('MON') : Text::_('MONDAY');
		case 2: return $abbr ? Text::_('TUE') : Text::_('TUESDAY');
		case 3: return $abbr ? Text::_('WED') : Text::_('WEDNESDAY');
		case 4: return $abbr ? Text::_('THU') : Text::_('THURSDAY');
		case 5: return $abbr ? Text::_('FRI') : Text::_('FRIDAY');
		case 6: return $abbr ? Text::_('SAT') : Text::_('SATURDAY');
		}
}

//---------------------------------------------------------------------------------------------
// Get a month name
//
static function month2string($month, $abbr = false)
{
	switch ($month)
		{
		case 1:  return $abbr ? Text::_('JANUARY_SHORT')	: Text::_('JANUARY');
		case 2:  return $abbr ? Text::_('FEBRUARY_SHORT')	: Text::_('FEBRUARY');
		case 3:  return $abbr ? Text::_('MARCH_SHORT')		: Text::_('MARCH');
		case 4:  return $abbr ? Text::_('APRIL_SHORT')		: Text::_('APRIL');
		case 5:  return $abbr ? Text::_('MAY_SHORT')		: Text::_('MAY');
		case 6:  return $abbr ? Text::_('JUNE_SHORT')		: Text::_('JUNE');
		case 7:  return $abbr ? Text::_('JULY_SHORT')		: Text::_('JULY');
		case 8:  return $abbr ? Text::_('AUGUST_SHORT')	: Text::_('AUGUST');
		case 9:  return $abbr ? Text::_('SEPTEMBER_SHORT')	: Text::_('SEPTEMBER');
		case 10: return $abbr ? Text::_('OCTOBER_SHORT')	: Text::_('OCTOBER');
		case 11: return $abbr ? Text::_('NOVEMBER_SHORT')	: Text::_('NOVEMBER');
		case 12: return $abbr ? Text::_('DECEMBER_SHORT')	: Text::_('DECEMBER');
		}
}

//-------------------------------------------------------------------------------
// Format a valid date from YYYY-MM-DD into one of our formats using Joomla translations
//
static function format_date($date, $date_format = 1)
{
	if (empty($date) || ($date == 'NULL') || ($date == '0000-00-00') || ($date == '1970-01-01'))
		return '';
	$timestamp = strtotime($date);
	if (!is_numeric($date_format))								// e.g. d.m.Y, see LARP_email::email_resolve()
		return date($date_format, $timestamp);
	$date_format_string = constant("LARP_DATE_FORMAT_".$date_format);
	$date_format_string = str_replace('%a', self::day2string(date('w', $timestamp), true), $date_format_string);
	$date_format_string = str_replace('%W', self::day2string(date('w', $timestamp)), $date_format_string);
	$date_format_string = str_replace('%b', self::month2string(date('n', $timestamp), true), $date_format_string);
	$date_format_string = str_replace('%M', self::month2string(date('n', $timestamp)), $date_format_string);
	$date_format_string = str_replace('%d', date('d', $timestamp), $date_format_string);
	$date_format_string = str_replace('%m', date('m', $timestamp), $date_format_string);
	$date_format_string = str_replace('%e', date('j', $timestamp), $date_format_string);
	$date_format_string = str_replace('%y', date('y', $timestamp), $date_format_string);
	$date_format_string = str_replace('%Y', date('Y', $timestamp), $date_format_string);	
	return $date_format_string;
}

//-------------------------------------------------------------------------------
// Parse an input date and return it in YYYY-MM-DD format
//
static function parse_date($date, $date_format)
{
	if ($date == '')
		return '';
	$date = self::pad_date($date, $date_format);		// 1.1.2028 -> 01.01.2028
	switch ($date_format)
		{
		case 7: return '20'.substr($date,6,2).'-'.substr($date,3,2).'-'.substr($date,0,2);
		case 8: return '20'.substr($date,6,2).'-'.substr($date,0,2).'-'.substr($date,3,2);
		case 10: return $date;
		case 11:
		case 13:
		case 18:
			return substr($date,6,4).'-'.substr($date,3,2).'-'.substr($date,0,2);
		case 12:
		case 14:
			return substr($date,6,4).'-'.substr($date,0,2).'-'.substr($date,3,2);
		default: return '';
		}
}

//-------------------------------------------------------------------------------
// Add the missing leading zeros to a typed date, e.g. 1.1.2028 -> 01.01.2028 or 2028-1-1 -> 2028-01-01
// - a 2 digit year in a format with a 4 digit year gets "20" in front (1.1.28 -> 01.01.2028)
// - anything that doesn't have exactly three numbers is returned unchanged, so it still fails validation
//
static function pad_date($date, $date_format)
{
	$date = trim($date);
	if (!preg_match('/^(\d{1,4})(\D)(\d{1,2})\2(\d{1,4})$/', $date, $m))
		return $date;
	$sep = $m[2];
	if ($date_format == 10)								// yyyy-mm-dd
		return str_pad($m[1], 4, '20', STR_PAD_LEFT).$sep.str_pad($m[3], 2, '0', STR_PAD_LEFT).$sep.str_pad($m[4], 2, '0', STR_PAD_LEFT);
	if (strlen($m[1]) > 2)								// first part must be day or month
		return $date;
	$year = $m[4];
	if (($date_format == 7) || ($date_format == 8))		// 2 digit year
		$year = (strlen($year) == 4) ? substr($year, 2, 2) : str_pad($year, 2, '0', STR_PAD_LEFT);
	elseif (strlen($year) <= 2)							// 4 digit year
		$year = '20'.str_pad($year, 2, '0', STR_PAD_LEFT);
	return str_pad($m[1], 2, '0', STR_PAD_LEFT).$sep.str_pad($m[3], 2, '0', STR_PAD_LEFT).$sep.$year;
}

//-------------------------------------------------------------------------------
// Format a money amount
//
static function format_money($number, $format = 0, $symbol = '')
{
	if (!is_numeric($number))
		return $number;
	$symbol = str_replace('_',' ',$symbol);		// replace underscores with spaces 
	switch ($format)
		{
		case 0:	return number_format($number,2,'.','');
		case 1:	return $symbol.number_format($number,2,'.',',');
		case 2:	return $symbol.number_format($number,2,',','.');
		case 3:	return $symbol.number_format($number,2,',',' ');
		case 4:	return $symbol.number_format($number,2,'.',' ');
		case 5:	return number_format($number,2,'.',',').$symbol;
		case 6:	return number_format($number,2,',','.').$symbol;
		case 7:	return $symbol.number_format($number,2,'.','');
		case 8:	return $symbol.' '.number_format($number,2,'.','');
		case 9:	return $symbol.number_format($number,0,'.','');
		case 10: return number_format($number,0,'.','').' '.$symbol;
		}
}

//-------------------------------------------------------------------------------
// Unformat a money amount
//
static function unformat_money($number_string, $format, $symbol = '?')
{
	if (is_numeric($number_string))
		return $number_string;                           // it's already a number
	$number = str_replace(' ','',$number_string);        // remove any spaces
	if (($format == 1) || ($format == 5))                // thousands separator is ','
		$number = str_replace(',','',$number);           // .. so remove it
	if (($format == 2) || ($format == 6))                // thousands separator is '.'
		$number = str_replace('.','',$number);           // .. so remove it
	$number = str_replace(',','.',$number);              // any remaining commas are decimal separators, so change them to '.'
	if ($symbol == '?')                                  // if we don't know the symbol, remove all non-numeric characters
		$number = preg_replace('/[^(0-9.)]*/','', $number); // remove all characters except 0-9 and dot
	else
		$number = str_replace($symbol,'',$number_string);   // remove the symbol
	if (is_numeric($number))                             // if it's now a number
		return $number;                                  // .. return the converted number
	else
		return $number_string;                           // failed to unformat so return original string
}

//-------------------------------------------------------------------------------
// Return true if the supplied string is a zero money amount
//
static function is_money_zero($string, $symbol)
{
	if (empty($string))
		return true;
	$symbol = str_replace('_',' ',$symbol);			// as in format_money()
	$string = str_replace(array($symbol,',','.'),'',$string);
	if (!is_numeric($string))			// in PHP < 8.0 ("foobar" == 0) is true
		return false;
	if ($string == 0)
		return true;
	return false;
}

//-------------------------------------------------------------------------------
// Check that a date is valid YYYY-MM-DD
// Returns true if valid, false if not
//
static function validDate($date, $allow_blank = false)
{
	if ($allow_blank && (empty($date) || ($date == '0000-00-00')))
		return true;
	if (strlen($date) != 10)
		return false;
	if (($date[4] != '-') || ($date[7] != '-'))
		return false;
	if (!is_numeric(substr($date,0,4).substr($date,5,2).substr($date,8,2)))
		return false;
	return checkdate(substr($date,5,2), substr($date,8,2), substr($date,0,4));	// month, day, year
}

//-------------------------------------------------------------------------------
// Validate the dates in the context
// Returns an error message, or an empty string if valid
//
static function validate_dates($context, $allow_blank = false)
{
	$date_info = self::get_date_info();
	if (!$allow_blank)
		{
		if (empty($context['datefrom_yyyy_mm_dd']))
			return Text::sprintf('COM_RENTALOTPLUS_PLEASE_ENTER_X', Text::_($date_info['datefrom_date']));
		if (empty($context['dateto_yyyy_mm_dd']))
			return Text::sprintf('COM_RENTALOTPLUS_PLEASE_ENTER_X', Text::_($date_info['dateto_date']));
		}

	if (!self::validDate($context['datefrom_yyyy_mm_dd'], $allow_blank))
		return Text::sprintf('COM_RENTALOTPLUS_INVALID_X', Text::_($date_info['datefrom_date']));

	if (!self::validDate($context['dateto_yyyy_mm_dd'], $allow_blank))
		return Text::sprintf('COM_RENTALOTPLUS_INVALID_X', Text::_($date_info['dateto_date']));

	$today_yyyy_mm_dd = date('Y-m-d');

	if (!empty($context['datefrom_yyyy_mm_dd']) && ($context['datefrom_yyyy_mm_dd'] < $today_yyyy_mm_dd))
		return Text::_('COM_RENTALOTPLUS_DATES_CANNOT_BE_PAST');

	if (!empty($context['dateto_yyyy_mm_dd']) && ($context['dateto_yyyy_mm_dd'] < $today_yyyy_mm_dd))
		return Text::_('COM_RENTALOTPLUS_DATES_CANNOT_BE_PAST');

	if (empty($context['datefrom_yyyy_mm_dd']) && empty($context['dateto_yyyy_mm_dd']))
		return '';		

	if ($context['datefrom_yyyy_mm_dd'] >= $context['dateto_yyyy_mm_dd'])
		{
		$error = Text::_($date_info['from_to_error']);
		if (isset($context['check_version']) && ($context['check_version'] == 'daily'))
			$error = Text::_($date_info['from_to_error_daily']);
		return $error;
		}

	return '';
}

//-------------------------------------------------------------------------------
// Calculate the number of nights betwen two dates YYYY-MM-DD
//
static function number_of_nights($from_date, $to_date)
{
	if (empty($from_date) || empty($to_date))
		return 0;
	$to = strtotime($to_date);
	$from = strtotime($from_date);
	$nights = round(abs($from-$to)/60/60/24);
	return $nights;
}

//-------------------------------------------------------------------------------
// Return true if supplied argument is a positive integer, else false
//
static function is_posint($arg, $allow_blank=true, $min=0, $max=0)
{
	if ($arg === '')
		{
		if ($allow_blank)
			return true;
		else
			return false;
		}
	$filter_options = array('options' => array('min_range' => $min));
	if ($max != 0) 
		$filter_options['options']['max_range'] = $max;
	if (filter_var($arg, FILTER_VALIDATE_INT, $filter_options) === false)
		return false;   // filter_var() returns the filtered data, or false if the filter fails
	else
		return true;
}

//-------------------------------------------------------------------------------
// Return true if supplied argument is numeric, else false
//
static function is_number($arg, $allow_blank=true, $min=0, $max=0)
{
	if ($arg === '')
		{
		if ($allow_blank)
			return true;
		else
			return false;
		}
	$filter_options = array('options' => array('min_range' => $min));
	if ($max != 0) 
		$filter_options['options']['max_range'] = $max;
	if (filter_var($arg, FILTER_VALIDATE_FLOAT, $filter_options) === false)
		return false;   // filter_var() returns the filtered data, or false if the filter fails

// min_range and max_range are not checked by filter_var() < PHP 7.4		

	if ($arg < $min)		
		return false;
	if (($max != 0) && ($arg > $max))
		return false;
	return true;
}

//-------------------------------------------------------------------------------
// Return true if supplied argument is a valid phone number (i.e. numbers and spaces)
//
static function is_phone($arg, $allow_blank=true)
{
	if (strlen($arg) > LARP_MAX_PHONE_LENGTH)
		return false;
	if (empty($arg))
		{
		if ($allow_blank)
			return true;
		else
			return false;
		}
	if (preg_match("/^\+?[\d -]{6,}$/", $arg))
		return true;
	else
		return false;
}

//-------------------------------------------------------------------------------
// Return true if supplied argument is a possible LID, else false
//
static function is_lid($lid)
{
	if (preg_match("/^[a-f0-9]{32}$/", $lid))
		return true;
	else
		return false;
}

// -------------------------------------------------------------------------------
// Cleanup and validate a string
//
static function is_string(&$str, $min=0, $max=0, $alpha_check=true)
{
	$str = trim(str_replace('"',"'",$str));			// trim and replace double quotes with single quotes
	$str = strip_tags($str);
	if ((strlen($str) > 0) && $alpha_check)
		if (!preg_match('#\pL#u', $str))           // must have at least one letter, in any script
			return false;
	if (mb_strlen($str, 'UTF-8') < $min)            // $min and $max are characters, not bytes: an umlaut has 2 bytes and must not be cut
		return false;
	if (($max != 0) && (mb_strlen($str, 'UTF-8') > $max))
		$str = mb_substr($str, 0, $max, 'UTF-8');
	return true;
}

// -------------------------------------------------------------------------------
// Validate an email address
// MailHelper::isEmailAddress() accepts dotless domain names which cause an exception when sending mail 
//
static function is_email($arg, $allow_blank=true)
{
	if ($arg === '')
		{
		if ($allow_blank)
			return true;
		else
			return false;
		}
	if (strlen($arg) > LARP_MAX_EMAIL_LENGTH)
		return false;
	if (filter_var($arg, FILTER_VALIDATE_EMAIL) === false)
		return false;
	else
		return true;
}

//-------------------------------------------------------------------------------
// Replace all <br> with newline
//
static function br2nl($str)
{
   return preg_replace('=<br */?>=i', "\n", $str);
}

//-------------------------------------------------------------------------------
// Get the text for a single booking state
// This must be accessible from the front end
//
static function getBookingState($state)
{
    switch ($state)
        {
		case STATE_PROVISIONAL: return Text::_("COM_RENTALOTPLUS_PROVISIONAL");
        case STATE_BOOKED:      return Text::_("COM_RENTALOTPLUS_BOOKED");
		case STATE_INACTIVE:   return Text::_("COM_RENTALOTPLUS_INACTIVE");
		case STATE_COMPLETED:   return Text::_("COM_RENTALOTPLUS_COMPLETED");
		case STATE_BLOCKED:     return Text::_("COM_RENTALOTPLUS_BLOCKED");
		case STATE_ENQUIRIES:   return Text::_("COM_RENTALOTPLUS_ENQUIRIES");
        default: return '';
        }
}

//-------------------------------------------------------------------------------
// Construct a full name from the three parts
// if $num_forenames is 0, forenames are not included
//
static function full_name($salutation, $forenames, $surname, $num_forenames=1)
{
	$fullname = '';
	if (!empty($salutation))
		$fullname = $salutation;
	if (!empty($forenames) && ($num_forenames != 0))
		$fullname .= ' '.$forenames;
	if (!empty($surname))
		$fullname .= ' '.$surname;
	return $fullname;
}

//-------------------------------------------------------------------------------
// Rebuild the cache table of the schedule (rentalot_plus_cal) now, if the calendar acceleration is switched on.
// The procedure builds a new table and swaps it in, so the schedule is never empty. Errors are only traced.
//
static function refresh_calendar_cache()
{
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/cal_cache_helper.php';
	LARP_cal_cache::refresh();
}

//-------------------------------------------------------------------------------
// Rebuild the cache after a back end task that changes bookings or prices, only if the option cal_cache_after_save is on
// - if PHP runs under FastCGI (PHP-FPM) or LiteSpeed, the page is sent to the browser first and the cache is rebuilt
//   afterwards, so saving a booking does not wait for the rebuild
// - otherwise the cache is rebuilt now, as before
// - returns '' (nothing to do), 'now' or 'background'
//
static function refresh_calendar_cache_after($controller, $task)
{
	$write_tasks = array(
		'booking' => array('save', 'apply', 'remove'),
		'price'   => array('save', 'save_new', 'save_all', 'save_clone', 'remove', 'publish', 'unpublish', 'discount', 'undiscount', 'upload_csv'),
		'unit'    => array('remove'),
		'impex'   => array('sql_import'));
	if (!isset($write_tasks[$controller]) || !in_array(strtolower($task), $write_tasks[$controller], true))
		return '';
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/cal_cache_helper.php';
	if (!LARP_cal_cache::enabled() || (LARP_cal_cache::get_config('cal_cache_after_save') !== '1'))
		return '';		// option off: the MySQL event (or the calendar itself, after 60 minutes) updates the cache
	if (function_exists('fastcgi_finish_request') || function_exists('litespeed_finish_request'))
		{
		register_shutdown_function(array('LARP_Util', 'refresh_calendar_cache_in_background'));
		return 'background';
		}
	self::refresh_calendar_cache();
	return 'now';
}

//-------------------------------------------------------------------------------
// Runs at the end of the request (shutdown function), after the redirect:
// save the session (it holds the message "Booking saved"), send the answer to the browser, then rebuild the cache
//
static function refresh_calendar_cache_in_background()
{
	try
		{
		Factory::getApplication()->getSession()->close();
		}
	catch (\Throwable $e)
		{
		}
	if (function_exists('fastcgi_finish_request'))
		fastcgi_finish_request();
	elseif (function_exists('litespeed_finish_request'))
		litespeed_finish_request();
	ignore_user_abort(true);
	@set_time_limit(300);
	$start = microtime(true);
	$ok = LARP_cal_cache::refresh();
	LARP_trace::trace(sprintf("Timing: calendar cache rebuilt in the background in %.2f s%s", microtime(true) - $start, $ok ? '' : ' (failed)'));
}

//-------------------------------------------------------------------------------
// Booked date ranges of a unit (provisional, booked and completed bookings) that have not ended yet.
// Returns array of array('check_in' => 'YYYY-MM-DD', 'check_out' => 'YYYY-MM-DD'); no personal data.
//
static function get_booked_ranges($unit_id, $months_ahead = 36)
{
	$unit_id = (int) $unit_id;
	if ($unit_id <= 0)
		return array();
	$db = Factory::getDbo();
	$query = $db->getQuery(true)
		->select(array('DATE('.$db->quoteName('date_from').') AS '.$db->quoteName('check_in'),
			'DATE('.$db->quoteName('date_to').') AS '.$db->quoteName('check_out')))
		->from($db->quoteName('#__rentalot_plus_bookings'))
		->where($db->quoteName('unit_id').' = :unit_id')
		->where($db->quoteName('state').' IN ('.STATE_PROVISIONAL.', '.STATE_BOOKED.', '.STATE_COMPLETED.', '.STATE_BLOCKED.')')
		->where($db->quoteName('date_to').' >= CURDATE()')
		->where($db->quoteName('date_from').' <= DATE_ADD(CURDATE(), INTERVAL '.((int) $months_ahead).' MONTH)')
		->order($db->quoteName('date_from'))
		->bind(':unit_id', $unit_id, \Joomla\Database\ParameterType::INTEGER);
	try
		{
		$rows = $db->setQuery($query)->loadAssocList();
		}
	catch (\Exception $e)
		{
		return array();
		}
	return $rows ? $rows : array();
}

//-------------------------------------------------------------------------------
// Is the stay from arrival to departure (both YYYY-MM-DD) in conflict with an existing booking of the unit?
// The departure day of one booking may be the arrival day of the next one.
//
static function is_period_booked($unit_id, $date_from, $date_to)
{
	$unit_id = (int) $unit_id;
	if (($unit_id <= 0) || empty($date_from) || empty($date_to))
		return false;
	$db = Factory::getDbo();
	$query = $db->getQuery(true)
		->select('COUNT(*)')
		->from($db->quoteName('#__rentalot_plus_bookings'))
		->where($db->quoteName('unit_id').' = :unit_id')
		->where($db->quoteName('state').' IN ('.STATE_PROVISIONAL.', '.STATE_BOOKED.', '.STATE_COMPLETED.', '.STATE_BLOCKED.')')
		->where('DATE('.$db->quoteName('date_from').') < :date_to')
		->where('DATE('.$db->quoteName('date_to').') > :date_from')
		->bind(':unit_id', $unit_id, \Joomla\Database\ParameterType::INTEGER)
		->bind(':date_to', $date_to)
		->bind(':date_from', $date_from);
	try
		{
		return ((int) $db->setQuery($query)->loadResult()) > 0;
		}
	catch (\Exception $e)
		{
		return false;
		}
}

//-------------------------------------------------------------------------------
// Add a column to one of our tables if it does not exist yet.
// The installer adds new columns when the component is updated; if the files were only copied, this does it the first
// time the column is needed. Returns true if the column exists afterwards.
//
static function ensure_column($table, $column, $definition)
{
	static $known = array();
	$key = $table.'.'.$column;
	if (isset($known[$key]))
		return $known[$key];
	try
		{
		$db = Factory::getDbo();
		$found = $db->setQuery("SHOW COLUMNS FROM `".$table."` LIKE ".$db->quote($column))->loadAssocList();
		if (!$found)
			$db->setQuery("ALTER TABLE `".$table."` ADD `".$column."` ".$definition)->execute();
		$known[$key] = true;
		}
	catch (\Throwable $e)
		{
		LARP_trace::trace("Column $table.$column is not available: ".$e->getMessage());
		$known[$key] = false;
		}
	return $known[$key];
}

//-------------------------------------------------------------------------------
// The extras table has a column show_in_report (extra is a column of the housekeeping report)
//
static function ensure_extra_report_column()
{
	return self::ensure_column('#__rentalot_plus_extras', 'show_in_report', "tinyint(1) NOT NULL DEFAULT 0");
}

//-------------------------------------------------------------------------------
// The sync table has the columns for the options of the iCal export (description, dates with or without time)
//
static function ensure_sync_export_columns()
{
	static $ok = null;
	if ($ok !== null)
		return $ok;
	$ok = self::ensure_column('#__rentalot_plus_sync', 'desc_option', "tinyint(2) NOT NULL DEFAULT 0")
		&& self::ensure_column('#__rentalot_plus_sync', 'desc_template_id', "int(11) NOT NULL DEFAULT 0")
		&& self::ensure_column('#__rentalot_plus_sync', 'date_option', "tinyint(2) NOT NULL DEFAULT 0")
		&& self::ensure_column('#__rentalot_plus_sync', 'checkin_time', "varchar(5) NOT NULL DEFAULT '16:00'")
		&& self::ensure_column('#__rentalot_plus_sync', 'checkout_time', "varchar(5) NOT NULL DEFAULT '10:00'");
	return $ok;
}

//-------------------------------------------------------------------------------
// The sync table has the columns for the CardDAV address book (login, time window)
//
static function ensure_sync_carddav_columns()
{
	static $ok = null;
	if ($ok !== null)
		return $ok;
	$ok = self::ensure_column('#__rentalot_plus_sync', 'carddav_user', "varchar(60) NOT NULL DEFAULT ''")
		&& self::ensure_column('#__rentalot_plus_sync', 'carddav_password', "varchar(255) NOT NULL DEFAULT ''")
		&& self::ensure_column('#__rentalot_plus_sync', 'days_before', "int(11) NOT NULL DEFAULT 0")
		&& self::ensure_column('#__rentalot_plus_sync', 'weeks_after', "int(11) NOT NULL DEFAULT 2");
	return $ok;
}

//-------------------------------------------------------------------------------
// The default country code for phone numbers without + or 00 (Configuration > General), digits only
//
static function phone_country_code()
{
	static $code = null;
	if ($code === null)
		{
		$code = preg_replace('/[^0-9]/', '', (string) self::get_config_value('phone_country_code'));
		if ($code === '')
			$code = '49';
		}
	return $code;
}

//-------------------------------------------------------------------------------
// Check and clean a phone number field before it is saved
// Empty: ok. Otherwise the number is converted to the format +49... (see normalize_phone)
// Returns true and replaces $value with the cleaned number, or false (and leaves $value as it is)
// if it is not a valid phone number
//
static function check_phone_field(&$value)
{
	$value = trim((string) $value);
	if ($value == '')
		return true;
	$number = self::normalize_phone($value, self::phone_country_code());
	if ($number == '')
		return false;
	$value = $number;
	return true;
}

//-------------------------------------------------------------------------------
// Bring a phone number into the international format +49...
// Removes spaces, dashes, dots, slashes and brackets, turns 00 into + and a leading 0 into the
// default country code. Returns '' if the result is not a plausible number (+ and 7 to 15 digits)
// $country_code: default country code without + (e.g. '49')
//
static function normalize_phone($number, $country_code = '49')
{
	$number = trim((string) $number);
	if ($number == '')
		return '';
	$number = preg_replace('/\(0\)/', '', $number);			// +49 (0) 171 ...
	$number = preg_replace('/[\s\-\.\/\(\)]/u', '', $number);
	if (substr($number, 0, 2) == '00')
		$number = '+'.substr($number, 2);
	elseif (substr($number, 0, 1) == '0')
		$number = '+'.$country_code.substr($number, 1);
	elseif ((substr($number, 0, 1) != '+') && ($country_code != ''))
		$number = '+'.$country_code.$number;
	if (!preg_match('/^\+[1-9][0-9]{6,14}$/', $number))
		return '';
	return $number;
}

//-------------------------------------------------------------------------------
// Are the price tariffs 1 and 2 in use? (at least one lead source has a price tariff, see Configuration > Lead sources)
// Only then the prices pages show the tariff prices. Creates the columns if they are missing.
//
static function tariffs_in_use()
{
	static $in_use = null;
	if ($in_use !== null)
		return $in_use;
	$in_use = false;
	if (!self::ensure_column('#__rentalot_plus_leadsources', 'price_list', "tinyint(1) NOT NULL DEFAULT 0")
	 || !self::ensure_column('#__rentalot_plus_prices', 'advertised_price_1', "decimal(10,2) NOT NULL DEFAULT 0")
	 || !self::ensure_column('#__rentalot_plus_prices', 'advertised_price_2', "decimal(10,2) NOT NULL DEFAULT 0"))
		return false;
	try
		{
		$in_use = ((int) Factory::getDbo()->setQuery("SELECT COUNT(*) FROM `#__rentalot_plus_leadsources` WHERE `price_list` > 0")->loadResult()) > 0;
		}
	catch (\Throwable $e)
		{
		$in_use = false;
		}
	return $in_use;
}

//-------------------------------------------------------------------------------
// Translated text, or a plain fallback if the language key is not available in the current language
//
static function text($key, $fallback)
{
	$lang = Factory::getApplication()->getLanguage();
	return $lang->hasKey($key) ? Text::_($key) : $fallback;
}

//-------------------------------------------------------------------------------
// Do we ask guests how many of the adults pay the reduced tourist tax? Only the tourist tax rules have a reduced rate
//
static function ask_reduced($config_data)
{
	return (($config_data->ttax_basis ?? 0) == 9) && !empty($config_data->ttax_ask_reduced);
}

// The text that tells guests who that is
static function reduced_hint($config_data)
{
	$hint = trim((string) ($config_data->ttax_reduced_hint ?? ''));
	return self::h(($hint === '') ? self::text_or_english('COM_RENTALOTPLUS_REDUCED_HINT_DEFAULT') : $hint);
}

//-------------------------------------------------------------------------------
// Clean a text that was typed or pasted (often copied from HTML e-mails or web pages)
// - removes invisible characters (zero width space, soft hyphen, byte order mark, ...)
// - turns special blanks (no-break space, thin space, ...) into normal blanks
// - single line: collapses repeated blanks and trims both ends
// - multi line: keeps the line breaks, trims each line and the whole text
// Zero width joiners, direction marks etc. belong to some scripts (e.g. Persian), so they are only removed from Latin text.
// The same rules are applied in the browser by rp_clean_value() in com_rentalotplus.js
//
static function clean_text($value, $multiline = false)
{
	$value = (string) $value;
	if ($value === '')
		return '';
	$value = preg_replace('/[\x{00AD}\x{034F}\x{115F}\x{1160}\x{17B4}\x{17B5}\x{180B}-\x{180E}\x{200B}\x{2060}-\x{2064}\x{206A}-\x{206F}\x{3164}\x{FE00}-\x{FE0F}\x{FEFF}\x{FFA0}\x{FFF9}-\x{FFFB}]/u', '', $value);
	if (!preg_match('/\p{L}/u', preg_replace('/\p{Latin}/u', '', $value)))		// only Latin letters (or none)
		$value = preg_replace('/[\x{061C}\x{200C}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}]/u', '', $value);
	$value = preg_replace('/[\x{00A0}\x{0085}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}]/u', ' ', $value);
	if ($multiline)
		{
		$lines = explode("\n", str_replace(array("\r\n", "\r"), "\n", $value));
		foreach ($lines as &$line)
			$line = trim($line, " \t");
		return trim(implode("\n", $lines));
		}
	return trim(preg_replace('/\s+/u', ' ', $value));
}

//-------------------------------------------------------------------------------
// Clean an e-mail address: as clean_text(), plus no blanks at all, "Name <a@b.de>" -> "a@b.de",
// no "mailto:", no surrounding punctuation, and a lower case domain
//
static function clean_email($value)
{
	$value = self::clean_text($value);
	if (preg_match('/<([^<>\s]+@[^<>\s]+)>/', $value, $m))
		$value = $m[1];
	$value = preg_replace('/^mailto:/i', '', $value);
	$value = preg_replace('/\s+/u', '', $value);
	$value = trim($value, ".,;:'\"<>()[]");
	$at = strrpos($value, '@');
	if ($at !== false)
		{
		$domain = substr($value, $at + 1);
		$domain = function_exists('mb_strtolower') ? mb_strtolower($domain, 'UTF-8') : strtolower($domain);
		$value = substr($value, 0, $at + 1).$domain;
		}
	return $value;
}

//-------------------------------------------------------------------------------
// Clean the contact and free text fields of a booking or enquiry record (object); fields that are not present are skipped
//
static function clean_contact_fields($data)
{
	foreach (array('salutation','forenames','surname','address1','address2','city','county','postcode','phone','phone_home','phone_mobile',
		'status_details','booking_ref','voucher_code','udf1','udf2','udf3','udf4','udf5') as $field)
		if (isset($data->$field))
			$data->$field = self::clean_text($data->$field);
	if (isset($data->email))
		$data->email = self::clean_email($data->email);
	foreach (array('comments','checkout_details') as $field)
		if (isset($data->$field))
			$data->$field = self::clean_text($data->$field, true);
	return $data;
}

//-------------------------------------------------------------------------------
// Enquiries have one phone number, bookings have two: German mobile numbers go to phone_mobile, all others to phone_home
//
static function set_booking_phone($booking_data, $phone)
{
	if (preg_match('/^\+491[567]/', (string) $phone))
		$booking_data->phone_mobile = $phone;
	else
		$booking_data->phone_home = (string) $phone;
}

//-------------------------------------------------------------------------------
// Escape a value for safe output in HTML (element text and attribute values)
//
static function h($value)
{
	return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

//-------------------------------------------------------------------------------
// Resolve an availability start date
// 0 = today
// Y = 1st of January this year
// +12 = 12 months from today, etc
//
static function resolve_start_date($param)
{
	if (empty($param))							// if date_from is blank or 0
		return gmdate("Y-m-d");					// .. today
	if (strtolower($param) == 'y')				// Y or y
		return gmdate("Y-01-01");				// .. 1st of January this year
	if (preg_match("/^Y *\+ *(\d)$/i",$param, $p_array))	// detect Y+x
		{
		$x = $p_array[1];
		$timestamp = strtotime("+ $x year");    // get time $x years from now
		return gmdate("Y-01-01",$timestamp);	// return as YYYY-01-01
		}
	$first_char = substr($param,0,1);
	if (($first_char == '+')	|| ($first_char == '-'))			// months relative to today
		{
		$number = substr($param,1);
		if (!is_numeric($number))
			{
			LARP_trace::trace("** Invalid relative end date: $param - defaulting to today");
			return gmdate("Y-m-d");
			}
		$timestamp = strtotime($first_char.' '.$number.' month');		// get relative timestamp
		return gmdate("Y-m-d",$timestamp);					// return as YYYY-MM-DD
		}
	return gmdate("Y-m-d");						// for anything we don't recognise, use today's date
}

//-------------------------------------------------------------------------------
// Resolve an availability end date
// 0 = the far future
// Y = 31st of December this year
// +12 = 12 months from today, etc
//
static function resolve_end_date($param)
{
	if (empty($param))							// if date_from is blank or 0 ...
		return "3000-12-31";					// .. the far future
	if (strtolower($param) == 'y')				// if date_from is Y or y ...
		return gmdate("Y-12-31");				// .. 31st of December this year
	if (preg_match("/^Y *\+ *(\d)$/i",$param, $p_array))	// detect Y+x
		{
		$x = $p_array[1];
		$timestamp = strtotime("+ $x year");    // get time $x years from now
		return gmdate("Y-12-31",$timestamp);	// return as YYYY-12-31
		}
	$first_char = substr($param,0,1);
	if ($first_char == '+')				        // months relative to today
		{
		$number = substr($param,1);
		if (!is_numeric($number))
			{
			LARP_trace::trace("** Invalid relative end date: $param - defaulting to forever");
			return "3000-12-31";
			}
		$timestamp = strtotime('+ '.$number.' month');		// get relative timestamp
		return gmdate("Y-m-d",$timestamp);					// return as YYYY-MM-DD
		}
	return "3000-12-31";						// for anything we don't recognise, use this
}

// -------------------------------------------------------------------------------
// split a gross amount into net and tax
// returns an array with ['net'] and ['tax']
//
static function splitGross($gross, $tax_rate)
{
	if (empty($tax_rate))
		$tax_rate = 0;
	$parts = array();
	$parts['net'] = round(($gross / ((100 + $tax_rate)/100)),2);
	$parts['tax'] = $gross - $parts['net'];
	return $parts;
}

//-------------------------------------------------------------------------------
// Get the component version from the component manifest XML file
// - used by the About page and the notifier (which does not load the admin helper)
//
static function getComponentVersion()
{
	$xml_array = Installer::parseXMLInstallFile(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/rentalotplus.xml');
	return $xml_array['version'];
}

// -------------------------------------------------------------------------------
// get an array of languages published on the front end
// this is (more or less) the way the Joomla language switcher does it
// if $active_language is passed in, we overwrite it with the current active language
//
static function get_site_languages(&$active_language = false)
{
    $published_languages = array();
    $languages	= LanguageHelper::getLanguages();
    $sitelangs = LanguageHelper::getInstalledLanguages(0);
    foreach ($languages as $i => $language)
        if (array_key_exists($language->lang_code, $sitelangs))
            $published_languages[$language->lang_code] = $language->title;
            
    if (count($published_languages) == 1)
        return $published_languages;
            
    if ($active_language !== false)
        {
        $lang = Factory::getLanguage('JPATH_SITE');
        $active_language = $lang->get('tag');
        }
    return $published_languages;
}

// ---------------------------------------------------------------------------
// Load a specific language, or the default language
// we need the Rentalot Plus language file and the matching Joomla language file so that dates get translated correctly
// if $language is empty, the current site language is used
//
static function load_language($language_tag)
{
    $lang = Factory::getLanguage();
    $lang->load('com_rentalotplus', JPATH_ADMINISTRATOR.'/components/com_rentalotplus', $language_tag, true);
	if (Factory::getApplication()->isClient('administrator'))
	    $lang->load('', JPATH_ADMINISTRATOR, $language_tag, true);
	else
		$lang->load('', JPATH_SITE, $language_tag, true);
	LARP_trace::trace("Loaded language [$language_tag]");
}

// ---------------------------------------------------------------------------
// Determine the effective min_nights, max_nights and security_deposit
// for the passed-in unit and dates (which must be passed in as YYYY-MM-DD)
//
static function get_effective_unit_data($unit_data, $arrival_date, $departure_date)
{
	$return_array = array();
	if (empty($unit_data))
		{
		LARP_trace::trace("get_effective_unit_data called without unit data");	// this shouldn't happen
		$return_array['min_nights'] = 0;
		$return_array['max_nights'] = 9999;
		$return_array['security_deposit'] = 0;
		return $return_array;
		}

	if (empty($arrival_date) || empty($departure_date))
		{
		LARP_trace::trace("get_effective_unit_data called without dates");	// this can happen
		$return_array['min_nights'] = 0;
		$return_array['max_nights'] = 9999;
		$return_array['security_deposit'] = 0;
		return $return_array;
		}

	$return_array['min_nights'] = $unit_data->min_nights;
	$return_array['max_nights'] = $unit_data->max_nights;
	$return_array['security_deposit'] = $unit_data->security_deposit;

	$period_data = @unserialize($unit_data->period_data, ['allowed_classes' => ['stdClass']]);
	if ($period_data === false)		
		{
		LARP_trace::trace("no period_data for unit ".$unit_data->id);
		return $return_array;
		}
//    LARP_trace::trace("get_effective_unit_data for unit ".$unit_data->id.", period_data: ".print_r($period_data,true));	

	$arrival_day = substr($arrival_date, 8, 2);
	$arrival_month = substr($arrival_date, 5, 2);
	$arrival_unix = mktime(0,0,0,$arrival_month,$arrival_day,2000);	// Must use a leap year here ...
	$arrival_ddd = date('z',$arrival_unix);                         // ddd = day of year where 1st of January = 0

	for ($i=1; $i <= 5; $i++)
		{
		$day_from_field = 'dd_from_'.$i;
		$month_from_field = 'mm_from_'.$i;
		$day_to_field = 'dd_to_'.$i;
		$month_to_field = 'mm_to_'.$i;

	// a period with years applies only between these two dates
		$year_from = (string) ($period_data->{'yyyy_from_'.$i} ?? '');
		$year_to = (string) ($period_data->{'yyyy_to_'.$i} ?? '');
		if (($year_from !== '') && ($year_to !== ''))
			{
			$period_from = sprintf('%04d-%02d-%02d', $year_from, $period_data->$month_from_field, $period_data->$day_from_field);
			$period_to = sprintf('%04d-%02d-%02d', $year_to, $period_data->$month_to_field, $period_data->$day_to_field);
			$match = (substr($arrival_date, 0, 10) >= $period_from) && (substr($arrival_date, 0, 10) <= $period_to);
			LARP_trace::trace("Checking arrival ".$arrival_date." against period $i from $period_from to $period_to: ".($match ? 'match' : 'no match'));
			if ($match)
				self::apply_period($period_data, $i, $return_array);
			continue;
			}

	// a period without years applies every year
		$period_from_unix = mktime(0,0,0,$period_data->$month_from_field,$period_data->$day_from_field,2000);
		$period_to_unix = mktime(0,0,0,$period_data->$month_to_field,$period_data->$day_to_field,2000);
		if ($period_from_unix == $period_to_unix)
			continue;
		$period_from_ddd = date('z',$period_from_unix);
		$period_to_ddd = date('z',$period_to_unix);
		LARP_trace::trace("Checking arrival ".$arrival_date." [$arrival_ddd] against period $i start ".date('d-m-y', $period_from_unix)." [$period_from_ddd] and end ".date('d-m-y',$period_to_unix). " [$period_to_ddd]");
		$match = false;
		if ($period_from_ddd < $period_to_ddd)  
			{
			if ( ($arrival_ddd >= $period_from_ddd) && ($arrival_ddd <= $period_to_ddd) )
				$match = true;
			}
		else
			{
			if ( ($arrival_ddd >= $period_from_ddd) || ($arrival_ddd <= $period_to_ddd) )
				$match = true;
			}
		if ($match)
			self::apply_period($period_data, $i, $return_array);
		}
	LARP_trace::trace("get_effective_unit_data for unit ".$unit_data->id." arriving $arrival_date : ".print_r($return_array,true));
	return $return_array;
}

// ---------------------------------------------------------------------------
// Use the values of a matching period; empty values keep the unit's own value
//
static function apply_period($period_data, $i, &$return_array)
{
	LARP_trace::trace("Arrival date matches period $i");
	$min_nights_field = 'min_nights_'.$i;
	$max_nights_field = 'max_nights_'.$i;
	$security_deposit_field = 'security_deposit_'.$i;
	if (!empty($period_data->$min_nights_field))
		$return_array['min_nights'] = $period_data->$min_nights_field;
	if (!empty($period_data->$max_nights_field))
		$return_array['max_nights'] = $period_data->$max_nights_field;
	if (!empty($period_data->$security_deposit_field))
		$return_array['security_deposit'] = $period_data->$security_deposit_field;
}

// ---------------------------------------------------------------------------
// Get a config value without loading the config model
// - must not be used for config items that require language translation
//
static function get_config_value($name)
{
	$db	= Factory::getDBO();
	$query = "SELECT `value` FROM `#__rentalot_plus_config` where `name` = ".$db->Quote($name);
	$db->setQuery($query);
	$value = $db->loadResult();
	return $value;
}

// ---------------------------------------------------------------------------
// Update a single existing config value
//
static function set_config_value($name, $value)
{
	$db	= Factory::getDBO();
	try {
		$db->setQuery("UPDATE `#__rentalot_plus_config` SET `value` = ".$db->Quote($value)." WHERE `name` = ".$db->Quote($name));
		$db->execute();
		}
	catch (\Exception $e)
		{
		LARP_trace::trace("set_config_value($name) failed: ".$e->getMessage());
		}
}

// ---------------------------------------------------------------------------
// Get a text in the current language, or in English if the language file doesn't have it
//
static function text_or_english($key)
{
	$text = Text::_($key);
	if ($text != $key)
		return $text;
	$strings = LanguageHelper::parseIniFile(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/language/en-GB/en-GB.com_rentalotplus.ini');
	return $strings[$key] ?? $key;
}

// ---------------------------------------------------------------------------
// Get the view path for a published menu item
//
static function get_view_path($view, $site_language)
{
	$db	= Factory::getDBO();
$query = "SELECT `path`,`language`,`published` FROM `#__menu` WHERE `link` LIKE '%com_rentalotplus&view=".$db->escape($view, true)."%' AND `published` = 1 ORDER BY `id`";
	$db->setQuery($query);
	$rows = $db->loadObjectList();
	if (count($rows) == 0)
		{
		LARP_trace::trace("get_view_path($view, $site_language) did not find a matching menu item");
		return '';
		}
	if (count($rows) == 1)
		return $rows[0]->path;
	foreach ($rows as $row)						// multiple rows - try to match language
		if ($row->language == $site_language)
			return $row->path;
	foreach ($rows as $row)						// no language match - try to find '*'
		if ($row->language == '*')
			return $row->path;
	return $rows[0]->path;						// no '*' - just take the first row
}

// ---------------------------------------------------------------------------
// Get the url for a menu item
//
static function get_view_url($view, $params='', $language='CURRENT')
{
	LARP_trace::trace("get_view_url: [$view] [$params] [$language]");
	if (empty($view))
		return '';
	$lang_info = self::get_lang_info($language);
	$sef = Factory::getApplication()->get('sef');
    $sef_rewrite = Factory::getApplication()->get('sef_rewrite');
	$amp_params = '';
	if ($params != '')
		$amp_params = '&'.$params;
	if (empty($sef))			// non-sef site
		return Uri::root()."index.php?option=com_rentalotplus&view=$view".$lang_info['param'].$amp_params;
	$path = self::get_view_path($view, $lang_info['tag']);		// find the menu item for the view, if there is one
    if (empty($path))
		{						// no menu item
	    if ($sef_rewrite)
    		$url = Uri::root()."?option=com_rentalotplus&view=$view".$lang_info['url_param'].$amp_params;
		else
    		$url = Uri::root()."index.php?option=com_rentalotplus&view=$view".$lang_info['url_param'].$amp_params;
		}
	else						// we do have a menu item
		{
		$q_params = '';
		if ($params != '')
			$q_params = '?'.$params;
		if ($sef_rewrite)
			$url = Uri::root().$lang_info['sef_code'].$path.$q_params;
		else    
			$url = Uri::root().'index.php/'.$lang_info['sef_code'].$path.$q_params;
		}
	LARP_trace::trace("get_view_url [$view] [$params] [".$lang_info['tag']."] [sef $sef,$sef_rewrite] URL: $url");
	return $url;
}

// ---------------------------------------------------------------------------
// Get the user's context from the session
//
static function get_context()
{
	$app = Factory::getApplication();
	$context = $app->getUserState(LARP_COMPONENT."context", null);
	if ($context === null)
		$context = self::init_context();
	return $context;
}

// ---------------------------------------------------------------------------
// Initialise the user's context in the session
//
static function init_context()
{
	LARP_trace::trace("Initialising user context to default values");
	$db	= Factory::getDBO();
	try
		{
		$query = "SELECT `id` FROM `#__rentalot_plus_units` ORDER BY `ordering` LIMIT 1";
		$db->setQuery($query);
		$first_unit_id = $db->loadResult();
		$query = "SELECT `code` FROM `#__rentalot_plus_currencies` WHERE `base_currency` = '1'";
		$db->setQuery($query);
		$base_currency = $db->loadResult();
		}
	catch (RuntimeException $e)
		{
		$error = $e->getMessage();
		LARP_trace::trace("Database error in init_context(): $error");
		echo $error;
		return false;
		}

	$context = array();
	$context['unit_id'] = $first_unit_id;
	$context['currency'] = $base_currency;
	$context['datefrom_entered'] = '';      // Front end input date format
	$context['dateto_entered'] = '';        // Front end input date format
	$context['datefrom_yyyy_mm_dd'] = '';	// YYYY-MM-DD
	$context['dateto_yyyy_mm_dd'] = '';     // YYYY-MM-DD
	$context['nights'] = '';
	$context['max_people'] = '';
	$context['attributes'] = array();		// array of selected Attribute ID's
	$app = Factory::getApplication();
	$app->setUserState(LARP_COMPONENT."context", $context);
	return $context;
}

// ---------------------------------------------------------------------------
// Save any changes in the user's context to the session
//
static function set_context($new_context)
{
	$context = self::get_context();
	if ($context === false)
		return false;
	if (isset($new_context['unit_id']))
		$context['unit_id'] = $new_context['unit_id'];
	if (isset($new_context['currency']))
		$context['currency'] = $new_context['currency'];
	if (isset($new_context['datefrom_entered']))
		$context['datefrom_entered'] = $new_context['datefrom_entered'];
	if (isset($new_context['dateto_entered']))
		$context['dateto_entered'] = $new_context['dateto_entered'];
	if (isset($new_context['datefrom_yyyy_mm_dd']))
		$context['datefrom_yyyy_mm_dd'] = $new_context['datefrom_yyyy_mm_dd'];
	if (isset($new_context['dateto_yyyy_mm_dd']))
		$context['dateto_yyyy_mm_dd'] = $new_context['dateto_yyyy_mm_dd'];
	if (isset($new_context['nights']))
		$context['nights'] = $new_context['nights'];
	if (isset($new_context['max_people']))
		$context['max_people'] = $new_context['max_people'];
	if (isset($new_context['attributes']))
		$context['attributes'] = $new_context['attributes'];
	$app = Factory::getApplication();
	$app->setUserState(LARP_COMPONENT."context", $context);
	return $context;
}

// ---------------------------------------------------------------------------
// If any input variables would change the user's context, update it
// - this is called from the front end entry point so individual controllers don't need to get these inputs
// get or post data takes precedence over cookie values
//
static function update_context_from_inputs()
{
	$new_context = array();
	$jinput = Factory::getApplication()->input;
	$cookie_input = Factory::getApplication()->input->cookie;
	$cookie_value = $cookie_input->get('rp_', 'x', 'string');
	if ($cookie_value == 'x')
		$cookie_value = 'rp,0,x,x,x,x';				// 'rp', unit_id, currency, date_from, date_to, nights
	$cookie_parts = explode(',',$cookie_value);
	if (count($cookie_parts) < 6)
		{		
		LARP_trace::trace("Cookie content incomplete - resetting user context");
		return self::init_context();
		}
	$unit_id = $jinput->get('unit_id','x', 'string');	// unit_id can come from GET data OR the cookie
	if ($unit_id == 'x')
		$unit_id = $cookie_parts[1];
	if (self::is_posint($unit_id, false, 1, 9999999))
		$new_context['unit_id'] = $unit_id;

	$currency = $cookie_parts[2];				// currency only ever comes from the cookie
	if (preg_match("/^[A-Z][A-Z][A-Z]$/", $currency))
		$new_context['currency'] = $currency;

	$datefrom_entered = $cookie_parts[3];		// date_from only ever comes from the cookie
	if ($datefrom_entered !== 'x')
		{
		$date_format_input = self::get_config_value('date_format_input');
		$datefrom_yyyy_mm_dd = self::parse_date($datefrom_entered, $date_format_input);
		if (self::validDate($datefrom_yyyy_mm_dd))
			{
			$new_context['datefrom_entered'] = $datefrom_entered;
			$new_context['datefrom_yyyy_mm_dd'] = $datefrom_yyyy_mm_dd;
			}
		}

	$dateto_entered = $cookie_parts[4];			// date_to only ever comes from the cookie
	if ($dateto_entered !== 'x')
		{
		if (!isset($datefrom_yyyy_mm_dd))
			{		
			LARP_trace::trace("Cookie has date_to but no date_from - resetting user context");
			return self::init_context();
			}
		if (!isset($date_format_input))
			$date_format_input = self::get_config_value('date_format_input');
		$dateto_yyyy_mm_dd = self::parse_date($dateto_entered, $date_format_input);
		if (self::validDate($dateto_yyyy_mm_dd))
			{
			$new_context['dateto_entered'] = $dateto_entered;
			$new_context['dateto_yyyy_mm_dd'] = $dateto_yyyy_mm_dd;
			$new_context['nights'] = self::number_of_nights($datefrom_yyyy_mm_dd, $dateto_yyyy_mm_dd);
			}
		else
			$new_context['nights'] = '';
		}

// if we receive nights, it overrides departure date

	$nights = $cookie_parts[5];					// nights only ever comes from the cookie
	if ($nights !== 'x')
		{
		if (!isset($datefrom_yyyy_mm_dd))
			{		
			LARP_trace::trace("Cookie has nights but no date_from - resetting user context");
			return self::init_context();
			}
		if (self::is_posint($nights, false, 0, 999))
			{
			$new_context['nights'] = $nights;
			$new_context['dateto_yyyy_mm_dd'] = date('Y-m-d', strtotime($datefrom_yyyy_mm_dd.' + '.$nights.' days'));
			}
		else
			{
			$new_context['nights'] = 0;
			$new_context['dateto_entered'] = '';
			$new_context['dateto_yyyy_mm_dd'] = '';		// we need to do this to trigger validation errors
			}
		}

	$max_people = $jinput->get('max_people','x', 'string');
	if (self::is_posint($max_people, false, 0, 999))
		$new_context['max_people'] = $max_people;

// if no attributes are in the input data, we want to keep the current attributes in the context
// search forms have attrib[0] => 0 so that the attributes array is never empty for a search form
// - so a search form with no attributes selected will clear the context attributes
// - but any other type of form with no attributes won't clear the context attributes

	$attributes = $jinput->get('attrib',  array(), 'array');
	foreach ($attributes as $k => $v) 
	    if (!is_numeric($k) || !is_numeric($v) || ($v > 1)) 
    	    unset($attributes[$k]);
	if (!empty($attributes))
		{
		if (isset($attributes[0]))
			unset($attributes[0]);
		$new_context['attributes'] = $attributes;
		}

	if (empty($new_context))
		return self::get_context();				// return the existing context
	else
		return self::set_context($new_context); // return the updated context
}

// ---------------------------------------------------------------------------
// Get the date information and text strings for the date_selection_option
//
static function get_date_info()
{
	$date_selection_option = self::get_config_value('date_selection_option');
	$date_info['date_selection_option'] = $date_selection_option;
	switch($date_selection_option)
		{
		case LARP_DATES_ARRIVE_DEPART:
			$date_info['using_num_nights'] = false;
			$date_info['label_1'] = 'COM_RENTALOTPLUS_ARRIVAL';
			$date_info['label_2'] = 'COM_RENTALOTPLUS_DEPARTURE';
			$date_info['label_2_short'] = 'COM_RENTALOTPLUS_DEPARTURE';
			$date_info['datefrom'] = 'COM_RENTALOTPLUS_ARRIVAL';
			$date_info['dateto'] = 'COM_RENTALOTPLUS_DEPARTURE';
			$date_info['datefrom_date'] = 'COM_RENTALOTPLUS_ARRIVAL_DATE';
			$date_info['dateto_date'] = 'COM_RENTALOTPLUS_DEPARTURE_DATE';
			$date_info['from_to_error'] = 'COM_RENTALOTPLUS_ARRIVAL_BEFORE_DEPARTURE';
			$date_info['from_to_error_daily'] = 'COM_RENTALOTPLUS_ARRIVAL_BEFORE_DEPARTURE';
			$date_info['click_depart'] = 'COM_RENTALOTPLUS_CLICK_DEPART';
			$date_info['depart_only'] = 'COM_RENTALOTPLUS_DEPART_ONLY';
			$date_info['force_arrive_error'] = 'COM_RENTALOTPLUS_FORCE_ARRIVAL_ERROR';
			$date_info['force_depart_error'] = 'COM_RENTALOTPLUS_FORCE_DEPARTURE_ERROR';
			break;
		case LARP_DATES_CHECKIN_CHECKOUT:
			$date_info['using_num_nights'] = false;
			$date_info['label_1'] = 'COM_RENTALOTPLUS_CHECKIN';
			$date_info['label_2'] = 'COM_RENTALOTPLUS_CHECKOUT';
			$date_info['label_2_short'] = 'COM_RENTALOTPLUS_CHECKOUT';
			$date_info['datefrom'] = 'COM_RENTALOTPLUS_CHECKIN';
			$date_info['dateto'] = 'COM_RENTALOTPLUS_CHECKOUT';
			$date_info['datefrom_date'] = 'COM_RENTALOTPLUS_CHECKIN_DATE';
			$date_info['dateto_date'] = 'COM_RENTALOTPLUS_CHECKOUT_DATE';
			$date_info['from_to_error'] = 'COM_RENTALOTPLUS_CHECKIN_BEFORE_CHECKOUT';
			$date_info['from_to_error_daily'] = 'COM_RENTALOTPLUS_CHECKIN_BEFORE_CHECKOUT';
			$date_info['click_depart'] = 'COM_RENTALOTPLUS_CLICK_CHECKOUT';
			$date_info['depart_only'] = 'COM_RENTALOTPLUS_CHECKOUT_ONLY';
			$date_info['force_arrive_error'] = 'COM_RENTALOTPLUS_FORCE_CHECKIN_ERROR';
			$date_info['force_depart_error'] = 'COM_RENTALOTPLUS_FORCE_CHECKOUT_ERROR';
			break;
		case LARP_DATES_COLLECT_RETURN:
			$date_info['using_num_nights'] = false;
			$date_info['label_1'] = 'COM_RENTALOTPLUS_COLLECT';
			$date_info['label_2'] = 'COM_RENTALOTPLUS_RETURN';
			$date_info['label_2_short'] = 'COM_RENTALOTPLUS_RETURN';
			$date_info['datefrom'] = 'COM_RENTALOTPLUS_COLLECT';
			$date_info['dateto'] = 'COM_RENTALOTPLUS_RETURN';
			$date_info['datefrom_date'] = 'COM_RENTALOTPLUS_COLLECT_DATE';
			$date_info['dateto_date'] = 'COM_RENTALOTPLUS_RETURN_DATE';
			$date_info['from_to_error'] = 'COM_RENTALOTPLUS_COLLECTION_BEFORE_RETURN';
			$date_info['from_to_error_daily'] = 'COM_RENTALOTPLUS_COLLECTION_BEFORE_RETURN';
			$date_info['click_depart'] = 'COM_RENTALOTPLUS_CLICK_RETURN';
			$date_info['depart_only'] = 'COM_RENTALOTPLUS_RETURN_ONLY';
			$date_info['force_arrive_error'] = 'COM_RENTALOTPLUS_FORCE_COLLECT_ERROR';
			$date_info['force_depart_error'] = 'COM_RENTALOTPLUS_FORCE_RETURN_ERROR';
			break;
		case LARP_DATES_ARRIVE_NUM_NIGHTS:
			$date_info['using_num_nights'] = true;
			$date_info['label_1'] = 'COM_RENTALOTPLUS_ARRIVAL';
			$date_info['label_2'] = 'COM_RENTALOTPLUS_NUMBER_OF_NIGHTS';
			$date_info['label_2_short'] = 'COM_RENTALOTPLUS_NIGHTS';
			$date_info['datefrom'] = 'COM_RENTALOTPLUS_ARRIVAL';
			$date_info['dateto'] = 'COM_RENTALOTPLUS_DEPARTURE';
			$date_info['datefrom_date'] = 'COM_RENTALOTPLUS_ARRIVAL_DATE';
			$date_info['dateto_date'] = 'COM_RENTALOTPLUS_NUMBER_OF_NIGHTS';
			$date_info['from_to_error'] = 'COM_RENTALOTPLUS_INVALID_NIGHTS';
			$date_info['from_to_error_daily'] = 'COM_RENTALOTPLUS_ARRIVAL_BEFORE_DEPARTURE';
			$date_info['click_depart'] = 'COM_RENTALOTPLUS_CLICK_DEPART';
			$date_info['depart_only'] = 'COM_RENTALOTPLUS_DEPART_ONLY';
			$date_info['force_arrive_error'] = 'COM_RENTALOTPLUS_FORCE_ARRIVAL_ERROR';
			$date_info['force_depart_error'] = 'COM_RENTALOTPLUS_FORCE_DEPARTURE_ERROR';
			break;
		case LARP_DATES_CHECKIN_NUM_NIGHTS:
			$date_info['using_num_nights'] = true;
			$date_info['label_1'] = 'COM_RENTALOTPLUS_CHECKIN';
			$date_info['label_2'] = 'COM_RENTALOTPLUS_NUMBER_OF_NIGHTS';
			$date_info['label_2_short'] = 'COM_RENTALOTPLUS_NIGHTS';
			$date_info['datefrom'] = 'COM_RENTALOTPLUS_CHECKIN';
			$date_info['dateto'] = 'COM_RENTALOTPLUS_CHECKOUT';
			$date_info['datefrom_date'] = 'COM_RENTALOTPLUS_CHECKIN_DATE';
			$date_info['dateto_date'] = 'COM_RENTALOTPLUS_NUMBER_OF_NIGHTS';
			$date_info['from_to_error'] = 'COM_RENTALOTPLUS_INVALID_NIGHTS';
			$date_info['from_to_error_daily'] = 'COM_RENTALOTPLUS_CHECKIN_BEFORE_CHECKOUT';
			$date_info['click_depart'] = 'COM_RENTALOTPLUS_CLICK_CHECKOUT';
			$date_info['depart_only'] = 'COM_RENTALOTPLUS_CHECKOUT_ONLY';
			$date_info['force_arrive_error'] = 'COM_RENTALOTPLUS_FORCE_CHECKIN_ERROR';
			$date_info['force_depart_error'] = 'COM_RENTALOTPLUS_FORCE_CHECKOUT_ERROR';
			break;
		case LARP_DATES_COLLECT_NUM_NIGHTS:
			$date_info['using_num_nights'] = true;
			$date_info['label_1'] = 'COM_RENTALOTPLUS_COLLECT';
			$date_info['label_2'] = 'COM_RENTALOTPLUS_NUMBER_OF_NIGHTS';
			$date_info['label_2_short'] = 'COM_RENTALOTPLUS_NIGHTS';
			$date_info['datefrom'] = 'COM_RENTALOTPLUS_COLLECT';
			$date_info['dateto'] = 'COM_RENTALOTPLUS_RETURN';
			$date_info['datefrom_date'] = 'COM_RENTALOTPLUS_COLLECT_DATE';
			$date_info['dateto_date'] = 'COM_RENTALOTPLUS_NUMBER_OF_NIGHTS';
			$date_info['from_to_error'] = 'COM_RENTALOTPLUS_INVALID_NIGHTS';
			$date_info['from_to_error_daily'] = 'COM_RENTALOTPLUS_COLLECTION_BEFORE_RETURN';
			$date_info['click_depart'] = 'COM_RENTALOTPLUS_CLICK_RETURN';
			$date_info['depart_only'] = 'COM_RENTALOTPLUS_RETURN_ONLY';
			$date_info['force_arrive_error'] = 'COM_RENTALOTPLUS_FORCE_COLLECT_ERROR';
			$date_info['force_depart_error'] = 'COM_RENTALOTPLUS_FORCE_RETURN_ERROR';
			break;
		}
	return $date_info;
}

// ---------------------------------------------------------------------------
// Get the text for a number of nights
//
static function get_nights_text($nights)
{
	if ($nights == 1)
		return '1 '.Text::_('COM_RENTALOTPLUS_NIGHT');
	else
		return $nights.' '.Text::_('COM_RENTALOTPLUS_NIGHTS');
}

// -------------------------------------------------------------------------------
// Translate a data row
//
static function translate_row(&$row, $language, $translation_row_name = 'translations')
{
	if (empty($language))
		return;
	if (!is_object($row))
		return;
	if (empty($row->$translation_row_name))
		return;
	$translations = unserialize($row->$translation_row_name, ['allowed_classes' => ['stdClass']]);
	if (empty($translations[$language]))
		return;
	foreach ($translations[$language] as $key => $value)
		if (isset($row->$key) && !empty($value)) // if the translation is not blank ..
			$row->$key = $value;      			 // .. replace the column value with the translated value   
}

// -------------------------------------------------------------------------------
// return the class for optional or mandatory fields
//
static function om_field_class($option)
{
    if (in_array($option, array(LARP_FIELD_ENQ_MANDATORY, LARP_FIELD_BOOK_MANDATORY, LARP_FIELD_BOTH_MANDATORY)))
		return ' rp_req';
	else
		return '';
}

//------------------------------------------------------------------------------
// get language variables for a specified language tag (e.g. fr-FR)
//   'SITE' = get the URL code of the front end default language
//   'CURRENT' = get the URL code of the current active language
//   any other tag = try to find the info for it
// $info['tag'] = the full language tag, e.g. 'fr-FR'
// $info['sef_code'] = SEF URL parameter, e.g. 'fr'
// $info['url_param'] = Non-SEF URL parameter, e.g. 'lang=fr'
// $info['site'] = Site default language, e.g. 'en-GB'
// $info['current'] = Current language, e.g. 'en-GB'
//
static function get_lang_info($tag)
{
	$info['tag'] = $tag;
	$info['site'] = ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
	$info['current'] = Factory::getLanguage()->get('tag');
	$info['sef_code'] = '';
	$info['url_param'] = '';
    if ($tag == 'SITE')
        $info['tag'] = $info['site'];
	if ($tag == 'CURRENT')
		$info['tag'] = $info['current']; 
    if (!Multilanguage::isEnabled())
        return $info; // single language site
	$languages = LanguageHelper::getLanguages();
	foreach ($languages as $language)
		if ($language->lang_code == $info['tag'])
			$sef_code = $language->sef;
	if (empty($sef_code))
		$sef_code = substr($tag,0,2); // no content language
	$info['url_param'] = '&lang='.$sef_code;
	$info['sef_code'] = $sef_code.'/';
	if (($info['tag'] == $info['site']) && PluginHelper::isEnabled('system', 'languagefilter'))
		{
		$lang_filter_plugin = PluginHelper::getPlugin('system', 'languagefilter');
		$lang_filter_params = new Registry($lang_filter_plugin->params);
		$remove_default_prefix = $lang_filter_params->get('remove_default_prefix');			
		if ($remove_default_prefix)
			$info['sef_code'] = '';
		}
	return $info;
}

//------------------------------------------------------------------------------
// get the Joomla user
//
static function getUser()
{
	$user = Factory::getApplication()->getIdentity();
	if (empty($user->id))
		{
		$user->name = '';
		$user->username = '';
		$user->email = '';
		}
	return $user;
}

// Hole gebuchte Daten für ein bestimmtes Objekt
static function get_booked_dates($property_id, $start_date = null, $end_date = null)
{
    $db = Factory::getDbo();
    $query = $db->getQuery(true);
    
    // Wenn kein Datumsbereich angegeben, hole nächste 12 Monate
    if (!$start_date) {
        $start_date = date('Y-m-d');
    }
    if (!$end_date) {
        $end_date = date('Y-m-d', strtotime('+12 months'));
    }
    
    $query->select('DATE(b.date_from) as date_from, DATE(b.date_to) as date_to')
          ->from($db->quoteName('#__rentalotplus_bookings', 'b'))
          ->where($db->quoteName('b.property_id') . ' = ' . (int)$property_id)
          ->where($db->quoteName('b.date_to') . ' >= ' . $db->quote($start_date))
          ->where($db->quoteName('b.date_from') . ' <= ' . $db->quote($end_date))
          ->where($db->quoteName('b.status') . ' IN (1, 2)'); // Nur aktive Buchungen
    
    $db->setQuery($query);
    $bookings = $db->loadObjectList();
    
    // Erstelle Array mit allen gebuchten Einzeltagen
    $booked_dates = array();
    foreach ($bookings as $booking) {
        $current = strtotime($booking->date_from);
        $end = strtotime($booking->date_to);
        
        while ($current <= $end) {
            $booked_dates[] = date('Y-m-d', $current);
            $current = strtotime('+1 day', $current);
        }
    }
    
    return array_unique($booked_dates);
}

}
