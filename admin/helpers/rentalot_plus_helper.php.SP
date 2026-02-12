<?php
/********************************************************************
Product		: Rentalot Plus
Date		: 9 May 2017
Copyright	: Les Arbres Design 2009-2017
Contact		: http://www.lesarbresdesign.info
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

if (!defined('LARP_COMPONENT'))
	{
	define("LARP_COMPONENT", "com_rentalotplus");
	define("LARP_COMPONENT_NAME", "Rentalot Plus");
	define("LARP_COMPONENT_LINK", "index.php?option=com_rentalotplus");

	define("LARP_ADMIN_ASSETS_URL", JURI::root(true).'/administrator/components/com_rentalotplus/assets/');
	define("LARP_SITE_ASSETS_URL", JURI::root(true).'/media/com_rentalotplus/');
    define("LARP_SITE_ASSETS_PATH", JPATH_SITE.'/media/com_rentalotplus/');

	define("STATE_ALL", -1);
	define("STATE_PROVISIONAL_OR_BOOKED", -2);
	define("STATE_CANCELLED_OR_COMPLETED", -3);
	define("STATE_AVAILABLE", -4);
	define("STATE_NO_PRICE", -5);
	define("STATE_PROVISIONAL", 0);		// 0, 1, 2, and 3 are used on booking records
	define("STATE_BOOKED", 1);
	define("STATE_CANCELLED", 2);
	define("STATE_COMPLETED", 3);
// SP	Status für Anfragen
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

    define("LARP_SD_APPORTION_ALL", 0);     // security deposit apportion over all payments
    define("LARP_SD_FIRST_PAYMENT", 1);     // security deposit collected with first payment
    define("LARP_SD_LAST_PAYMENT", 2);      // security deposit collected with last payment

// these formats are for MySql date_format()

	define("SQL_DATE_FORMAT_1", "%a %d %b %y");	// Mon 03 Jan 09
	define("SQL_DATE_FORMAT_2", "%a %M %e");	// Mon January 3
	define("SQL_DATE_FORMAT_3", "%W %M %e");	// Monday January 3
	define("SQL_DATE_FORMAT_4", "%M %e");		// January 3
	define("SQL_DATE_FORMAT_5", "%e %M %y");	// 3 January 09
	define("SQL_DATE_FORMAT_6", "%d %M %y");	// 03 January 09
	define("SQL_DATE_FORMAT_7", "%d-%m-%y");	// 31-01-09
	define("SQL_DATE_FORMAT_8", "%m-%d-%y");	// 01-31-09
	define("SQL_DATE_FORMAT_9", "%W %e %M %Y");	// Monday 31 January 2009
	define("SQL_DATE_FORMAT_10", "%Y-%m-%d");	// 2009-01-31
	define("SQL_DATE_FORMAT_11", "%d.%m.%Y");	// 31.01.2009
	define("SQL_DATE_FORMAT_12", "%m-%d-%Y");	// 01-31-2009

// these formats are for PHP strftime() - note that %e does not work on Windows!!

	define("PHP_DATE_FORMAT_1", "%a %d %b %y");	// Mon 03 Jan 09
	define("PHP_DATE_FORMAT_2", "%a %B %e");	// Mon January 3
	define("PHP_DATE_FORMAT_3", "%A %B %e");	// Monday January 3
	define("PHP_DATE_FORMAT_4", "%B %e");		// January 3
	define("PHP_DATE_FORMAT_5", "%e %B %y");	// 3 January 09
	define("PHP_DATE_FORMAT_6", "%d %B %y");	// 03 January 09
	define("PHP_DATE_FORMAT_7", "%d-%m-%y");	// 31-01-09
	define("PHP_DATE_FORMAT_8", "%m-%d-%y");	// 01-31-09
	define("PHP_DATE_FORMAT_9", "%A %e %B %Y");	// Monday 3 January 2009
	define("PHP_DATE_FORMAT_10", "%Y-%m-%d");	// 2009-01-31
	define("PHP_DATE_FORMAT_11", "%d.%m.%Y");	// 31.01.2009
	define("PHP_DATE_FORMAT_12", "%m-%d-%Y");	// 01-31-2009
	define("PHP_DATE_FORMAT_16", "%B %Y");		// January 2009
	define("PHP_DATE_FORMAT_17", "%A");			// Monday

// These dates are required for the import function

	define("PHP_DATE_FORMAT_13", "%d/%m/%Y");	    // 31/01/2009
	define("PHP_DATE_FORMAT_14", "%m/%d/%Y");	    // 01/31/2009
	define("PHP_DATE_FORMAT_15", "%a %d %b %Y");	// Mon 03 Jan 09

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

	define("PAST_PERIODS_TRUTH", 1);		// show past periods with true status
	define("PAST_PERIODS_UNAVAILABLE", 2);	// show past periods with unavailable status
	define("PAST_PERIODS_HIDDEN", 3);		// do not show past periods

	define("BOOKED_PERIODS_PRICE", 1);		// show booked periods with original price
	define("BOOKED_PERIODS_TEXT", 2);		// show booked periods with alternate text
	define("BOOKED_PERIODS_HIDDEN", 3);		// do not show booked periods

	define("BLOCK_SHOW_NIGHTS", 0);
	define("BLOCK_SHOW_END_DATE", 1);
	define("BLOCK_SHOW_NONE", 2);

	define("CONFIG_CATEGORY_GENERAL",         1);
	define("CONFIG_CATEGORY_ENQUIRY",         2);
	define("CONFIG_CATEGORY_CLASSIC",         3);
	define("CONFIG_CATEGORY_SELFBOOK",        4);
	define("CONFIG_CATEGORY_NOTIFIER",        5);
	define("CONFIG_CATEGORY_SCHEDULE",        6);
	define("CONFIG_CATEGORY_TEMPLATE_USER",   8);
	define("CONFIG_CATEGORY_TEMPLATE_EMAIL",  9);
	define("CONFIG_CATEGORY_DISCOUNT",        10);
	define("CONFIG_CATEGORY_TEMPLATE_TEXT_NO_MERGE", 11);
	define("CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE", 12);
	define("CONFIG_CATEGORY_FILTER_STATE",        13);
	define("CONFIG_CATEGORY_MAP",                 14);
	define("CONFIG_CATEGORY_SYNC", 		          15);
	define("CONFIG_CATEGORY_MY_BOOKING_TEMPLATE", 16);
    
	define("OPT_DISABLED", 'disabled');         // these are still used for fields other than the user defined fields
	define("OPT_OPTIONAL", 'optional');
	define("OPT_MANDATORY",'mandatory');

	define("LARP_FIELD_DISABLED",       0);     // these are used for the user defined fields
	define("LARP_FIELD_ADMIN_ONLY",     1);
	define("LARP_FIELD_ENQ_OPTIONAL",   2);
	define("LARP_FIELD_ENQ_MANDATORY",  3);
	define("LARP_FIELD_BOOK_OPTIONAL",  4);
	define("LARP_FIELD_BOOK_MANDATORY", 5);
	define("LARP_FIELD_BOTH_OPTIONAL",  6);
	define("LARP_FIELD_BOTH_MANDATORY", 7);

	define("EXTRA_PRICE_WEEKLY",0);
	define("EXTRA_PRICE_DAILY",1);
	define("EXTRA_PRICE_BOOKING",2);
	define("EXTRA_PRICE_EACH",3);
	define("EXTRA_PRICE_ADULT_WEEKLY",4);
	define("EXTRA_PRICE_ADULT_DAILY",5);
	define("EXTRA_PRICE_ADULT_BOOKING",6);
	define("EXTRA_PRICE_BABY_WEEKLY",7);
	define("EXTRA_PRICE_BABY_DAILY",8);
	define("EXTRA_PRICE_BABY_BOOKING",9);

	define("DISCOUNT_PERCENT", 0);
	define("DISCOUNT_FIXED",   1);

	define("VOUCHER_PERCENT", 0);
	define("VOUCHER_FIXED", 1);

	define("DAILY_STATS_NONE", 0);
	define("DAILY_STATS_1_MONTH", 10);
	define("DAILY_STATS_1_YEAR", 20);
	define("DAILY_STATS_2_YEAR", 30);
	define("DAILY_STATS_FOREVER", 100);

	define("LARP_PLOTALOT_LINK", "http://www.lesarbresdesign.info/extensions/plotalot");

// Import / Export Information

	define("IMPORT_UNIT", 'Unit');
	define("IMPORT_UNIT_NAME", 'Unit Name');
	define("IMPORT_PUBLISHED", 'Published');
	define("IMPORT_DATE_FROM", 'Arrival Date');
	define("IMPORT_DATE_TO", 'Departure Date');
	define("IMPORT_PRICE", 'Price');
	define("IMPORT_DISCOUNTABLE", 'Discountable');
	define("IMPORT_MAX_ROWS", 10000);

// Availability flags

	define("GA_VALID",               0);
	define("GA_AVAILABLE",           1);
	define("GA_BAD_START_DATE",      2);
	define("GA_BAD_END_DATE",        3);
	define("GA_BAD_DATE_RANGE",      4);
	define("GA_NOT_START_OF_PERIOD", 5);	// start date not = start of period
	define("GA_NOT_END_OF_PERIOD",   6);	// start date not = start of period
	define("GA_LESS_THAN_MIN_DAYS",  7);	// attempting to book less than minimum number of days
	define("GA_NOT_AVAILABLE",       8);

// Enquiry options for the Show Copy Me

	define("LARP_COPYME_NEVER", 0);
	define("LARP_COPYME_CHOOSE", 1);
	define("LARP_COPYME_ALWAYS", 2);

// Maximum lengths for strict address validation (SagePay)

	define("LARP_MAX_ADDRESS_LENGTH", 100);
	define("LARP_MAX_CITY_LENGTH", 40);
	define("LARP_MAX_POSTCODE_LENGTH", 10);
	define("LARP_MAX_COUNTRY_LENGTH", 2);
    
// Map link types

    define("LARP_LINK_NONE", 0);
    define("LARP_LINK_CHECK", 1);
    define("LARP_LINK_CLASIC", 2);
    define("LARP_LINK_DAILY", 3);
    define("LARP_LINK_BLOCK", 4);
    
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
    define("LARP_LOG_ICAL_EXPORT", 10);
    define("LARP_LOG_CLIENT_EMAIL_OK", 11);
    define("LARP_LOG_PAYMENT_EVENT", 12);
    define("LARP_LOG_DOCUMENT_CREATE", 13);
}

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/trace_helper.php'; 	// DO NOT MOVE

if (class_exists("LARP_Util"))
	return;

class LARP_Util
{
//-------------------------------------------------------------------------------
// Construct the Booking States Filter list
//
static function bookingStateFilterList()
{
	$bookingStateFilterList = array(
		STATE_ALL                      => JText::_('COM_RENTALOTPLUS_ALL_STATUSES'),
		STATE_PROVISIONAL_OR_BOOKED    => JText::_('COM_RENTALOTPLUS_PROV_BOOKED'),
		STATE_CANCELLED_OR_COMPLETED   => JText::_('COM_RENTALOTPLUS_CANCELLED_COMPLETED'),
		STATE_PROVISIONAL              => JText::_('COM_RENTALOTPLUS_PROVISIONAL'),
		STATE_BOOKED                   => JText::_('COM_RENTALOTPLUS_BOOKED'),
		STATE_CANCELLED                => JText::_('COM_RENTALOTPLUS_CANCELLED'),
		STATE_COMPLETED                => JText::_('COM_RENTALOTPLUS_COMPLETED'),
              STATE_ENQUIRIES                => JText::_('COM_RENTALOTPLUS_ENQUIRIES')
); //SP
		
	return $bookingStateFilterList;
}

//-------------------------------------------------------------------------------
// Construct the Booking States list
//
static function bookingState()
{
	$bookingState = array(
		STATE_PROVISIONAL => JText::_("COM_RENTALOTPLUS_PROVISIONAL"),
		STATE_BOOKED      => JText::_("COM_RENTALOTPLUS_BOOKED"),
		STATE_CANCELLED   => JText::_("COM_RENTALOTPLUS_CANCELLED"),
		STATE_COMPLETED   => JText::_("COM_RENTALOTPLUS_COMPLETED"),
              STATE_ENQUIRIES                => JText::_('COM_RENTALOTPLUS_ENQUIRIES')
);  //SP
		
	return $bookingState;
}

//-------------------------------------------------------------------------------
// Get the text for a single booking state
//
static function getBookingState($state)
{
    switch ($state)
        {
		case STATE_PROVISIONAL: return JText::_("COM_RENTALOTPLUS_PROVISIONAL");
        case STATE_BOOKED:      return JText::_("COM_RENTALOTPLUS_BOOKED");
		case STATE_CANCELLED:   return JText::_("COM_RENTALOTPLUS_CANCELLED");
		case STATE_COMPLETED:   return JText::_("COM_RENTALOTPLUS_COMPLETED");
        default: return '';
        }
}

//-------------------------------------------------------------------------------
// Construct the Extra Price Types list
//
static function extra_price_types()
{
	$extra_price_types = array(
		EXTRA_PRICE_WEEKLY  => JText::_("COM_RENTALOTPLUS_EXTRA_PRICE_WEEKLY"),
		EXTRA_PRICE_DAILY   => JText::_("COM_RENTALOTPLUS_EXTRA_PRICE_DAILY"),
		EXTRA_PRICE_BOOKING => JText::_("COM_RENTALOTPLUS_EXTRA_PRICE_BOOKING"),
		EXTRA_PRICE_EACH    => JText::_("COM_RENTALOTPLUS_EXTRA_PRICE_EACH"),
		EXTRA_PRICE_ADULT_WEEKLY => JText::_('COM_RENTALOTPLUS_EXTRA_PRICE_ADULT_WEEKLY'),
		EXTRA_PRICE_ADULT_DAILY => JText::_('COM_RENTALOTPLUS_EXTRA_PRICE_ADULT_DAILY'),
		EXTRA_PRICE_ADULT_BOOKING => JText::_('COM_RENTALOTPLUS_EXTRA_PRICE_ADULT_BOOKING'),
		EXTRA_PRICE_BABY_WEEKLY => JText::_('COM_RENTALOTPLUS_EXTRA_PRICE_BABY_WEEKLY'),
		EXTRA_PRICE_BABY_DAILY => JText::_('COM_RENTALOTPLUS_EXTRA_PRICE_BABY_DAILY'),
		EXTRA_PRICE_BABY_BOOKING => JText::_('COM_RENTALOTPLUS_EXTRA_PRICE_BABY_BOOKING'));
			
	return $extra_price_types;
}

//-------------------------------------------------------------------------------
// Get the component version from the component manifest XML file
//
static function getComponentVersion()
{
	$xml_array = JInstaller::parseXMLInstallFile(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/rentalotplus.xml');
	return $xml_array['version'];
}

//-------------------------------------------------------------------------------
// Return a day of week number as a string
//
static function day2string($day, $abbr = false)
{
	switch ($day)
		{
		case 0: return $abbr ? JText::_('SUN') : JText::_('SUNDAY');
		case 1: return $abbr ? JText::_('MON') : JText::_('MONDAY');
		case 2: return $abbr ? JText::_('TUE') : JText::_('TUESDAY');
		case 3: return $abbr ? JText::_('WED') : JText::_('WEDNESDAY');
		case 4: return $abbr ? JText::_('THU') : JText::_('THURSDAY');
		case 5: return $abbr ? JText::_('FRI') : JText::_('FRIDAY');
		case 6: return $abbr ? JText::_('SAT') : JText::_('SATURDAY');
		}
}

//---------------------------------------------------------------------------------------------
// Get a month name
//
static function month2string($month, $abbr = false)
{
	switch ($month)
		{
		case 1:  return $abbr ? JText::_('JANUARY_SHORT')	: JText::_('JANUARY');
		case 2:  return $abbr ? JText::_('FEBRUARY_SHORT')	: JText::_('FEBRUARY');
		case 3:  return $abbr ? JText::_('MARCH_SHORT')		: JText::_('MARCH');
		case 4:  return $abbr ? JText::_('APRIL_SHORT')		: JText::_('APRIL');
		case 5:  return $abbr ? JText::_('MAY_SHORT')		: JText::_('MAY');
		case 6:  return $abbr ? JText::_('JUNE_SHORT')		: JText::_('JUNE');
		case 7:  return $abbr ? JText::_('JULY_SHORT')		: JText::_('JULY');
		case 8:  return $abbr ? JText::_('AUGUST_SHORT')	: JText::_('AUGUST');
		case 9:  return $abbr ? JText::_('SEPTEMBER_SHORT')	: JText::_('SEPTEMBER');
		case 10: return $abbr ? JText::_('OCTOBER_SHORT')	: JText::_('OCTOBER');
		case 11: return $abbr ? JText::_('NOVEMBER_SHORT')	: JText::_('NOVEMBER');
		case 12: return $abbr ? JText::_('DECEMBER_SHORT')	: JText::_('DECEMBER');
		}
}

//-------------------------------------------------------------------------------
// Format a valid date from YYYY-MM-DD into a specified format
//
static function format_date($date, $date_format = 1)
{
	if (($date == '') or ($date == 0))
		return '';

	$timestamp = strtotime($date);
	$date_format_string = Constant("PHP_DATE_FORMAT_".$date_format);

	if (stristr(PHP_OS, 'WIN'))					// %e doesn't work on Windows
		$date_format_string = str_replace('%e','%d',$date_format_string);

// Use Joomla to translate the month and day strings in the format string (4.15)

	if (strpos($date_format_string, '%a') !== false)
		$date_format_string = str_replace('%a', self::day2string(date('w', $timestamp), true), $date_format_string);

	if (strpos($date_format_string, '%A') !== false)
		$date_format_string = str_replace('%A', self::day2string(date('w', $timestamp)), $date_format_string);

	if (strpos($date_format_string, '%b') !== false)
		$date_format_string = str_replace('%b', self::month2string(date('n', $timestamp), true), $date_format_string);

	if (strpos($date_format_string, '%B') !== false)
		$date_format_string = str_replace('%B', self::month2string(date('n', $timestamp)), $date_format_string);
		
	return strftime($date_format_string,$timestamp);
}

//-------------------------------------------------------------------------------
// Parse an input date and return it in YYYY-MM-DD format
//
static function parse_date($date, $date_format)
{
	if ($date == '')
		return '';
	switch ($date_format)
		{
		case 7: return '20'.substr($date,6,2).'-'.substr($date,3,2).'-'.substr($date,0,2);
		case 8: return '20'.substr($date,6,2).'-'.substr($date,0,2).'-'.substr($date,3,2);
		case 10: return $date;
		case 11:
		case 13:
			return substr($date,6,4).'-'.substr($date,3,2).'-'.substr($date,0,2);
		case 12:
		case 14:
			return substr($date,6,4).'-'.substr($date,0,2).'-'.substr($date,3,2);
		default: return '';
		}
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
		case 10:	return number_format($number,0,'.','').' '.$symbol;
		}
}

//-------------------------------------------------------------------------------
// Check dates are valid YYYY-MM-DD
// Returns true if valid, false if not
//
static function validDate($date,$allow_blank = false)
{
	if (($allow_blank) and (($date == '') or ($date == '0000-00-00') or ($date == '0000-00-00 00:00:00')))
		return true;
	if (strlen($date) != 10)
		return false;
	if (($date{4} != '-') or ($date{7} != '-'))
		return false;
	if (!is_numeric(substr($date,5,2)))
		return false;
	if (!is_numeric(substr($date,8,2)))
		return false;
	if (!is_numeric(substr($date,0,4)))
		return false;
	$status = checkdate(substr($date,5,2),		// month
				 substr($date,8,2),			// day
				 substr($date,0,4));		// year
	return $status;
}

//-------------------------------------------------------------------------------
// Calculate the number of nights betwen two dates YYYY-MM-DD
//
static function number_of_nights($from_date, $to_date)
{
	$to = strtotime($to_date);
	$from = strtotime($from_date);
	$nights = round(abs($from-$to)/60/60/24);
	return $nights;
}

//-------------------------------------------------------------------------------
// Return true if supplied argument is a positive integer, else false
//
static function is_posint($arg, $allow_blank=true)
{
	if ($arg == '')
		{
		if ($allow_blank)
			return true;
		else
			return false;
		}
	if (!is_numeric($arg))
		return false;
	if ((intval($arg) == $arg) and ($arg >= 0))
		return true;
	else
		return false;
}

//-------------------------------------------------------------------------------
// Return true if supplied argument is numeric
//
static function is_number($arg, $allow_blank=true)
{
	if ($arg == '')
		{
		if ($allow_blank)
			return true;
		else
			return false;
		}
	if (is_numeric($arg))
		return true;
	return false;
}

//-------------------------------------------------------------------------------
// Return true if supplied argument is a valid phone number (i.e. numbers and spaces)
//
static function is_phone($arg, $allow_blank=true)
{
	if ($arg == '')
		{
		if ($allow_blank)
			return true;
		else
			return false;
		}
	$len = strlen($arg);
	if ($len < 6)
		return false;
	for ($i=0; $i < $len; $i++)
		{
		if (($i == 0) and ($arg{$i} == '+'))	// allow leading +
			continue;
		if ($arg{$i} == ' ')					// allow spaces
			continue;
		if ($arg{$i} == '-')					// allow dash
			continue;
		if (!is_numeric($arg{$i}))
			return false;
		}
	return true;
}

// -------------------------------------------------------------------------------
// Cleanup a string if we can, reject it if we can't
//
static function clean_string(&$str)
{
$bad_chars = "&|%<>#";								// characters we don't allow

	$str = trim(str_replace('"',"'",$str));			// trim and replace double quotes with single quotes
	if (strpbrk($str, $bad_chars))
    	return false;								// reject if $str contains any $bad_chars
	return true;
}

//-------------------------------------------------------------------------------
// Replace all <br> <br /> and <br     /> with newline
//
static function br2nl($str)
{
   return preg_replace('=<br */?>=i', "\n", $str);
}

//-------------------------------------------------------------------------------
// Get an array of all files in a directory matching the supplied wildcard pattern,
// NOT including sub-directories
//
static function getFileList($absDir, $pattern)
{
	$list = array();
	$handle = opendir($absDir);
	if (!$handle)
		return $list;

	while (($filename = readdir($handle)) != false)
	    {
    	if ($filename == '.' or $filename == '..')
    		continue;
        if (is_dir($absDir.'/'.$filename))
        	continue;
        if (!fnmatch($pattern, $filename))
        	continue;
        $list[$filename] = $filename;
	    }

    closedir($handle);
    sort($list);
    return $list;
}

// -------------------------------------------------------------------------------
// Draw the top menu and make the current item active
//
static function addSubMenu($submenu = '')
{
    JHtmlSidebar::addEntry(JText::_('COM_RENTALOTPLUS_BOOKINGS'), 'index.php?option='.LARP_COMPONENT.'&controller=booking', $submenu == 'booking');
    JHtmlSidebar::addEntry(JText::_('COM_RENTALOTPLUS_PRICES'), 'index.php?option='.LARP_COMPONENT.'&controller=price', $submenu == 'price');
    JHtmlSidebar::addEntry(JText::_('COM_RENTALOTPLUS_ENQUIRIES'), 'index.php?option='.LARP_COMPONENT.'&controller=enquiry', $submenu == 'enquiry');
    JHtmlSidebar::addEntry(JText::_('COM_RENTALOTPLUS_REPORTS'), 'index.php?option='.LARP_COMPONENT.'&controller=report', $submenu == 'report');
    JHtmlSidebar::addEntry(JText::_('COM_RENTALOTPLUS_CONFIGURATION'), 'index.php?option='.LARP_COMPONENT.'&controller=config', $submenu == 'config');
    JHtmlSidebar::addEntry(JText::_('COM_RENTALOTPLUS_SYSTEM_LOG'), 'index.php?option='.LARP_COMPONENT.'&controller=log', $submenu == 'log');
    JHtmlSidebar::addEntry(JText::_('COM_RENTALOTPLUS_ABOUT'), 'index.php?option='.LARP_COMPONENT.'&controller=about', $submenu == 'about');
}

// -------------------------------------------------------------------------------
// Draw the component menu for >= Joomla 3.x
// - this must be called at the start of every view
//
static function viewStart()
{
	$entries = JHtmlSidebar::getEntries();
	
	if (empty($entries))
		{
		echo '<div id="j-main-container">';
		return;
		}
		
	$sidebar = JHtmlSidebar::render();
	echo '<div id="j-sidebar-container" class="span2">';
	echo "$sidebar";
	echo "</div>";
	echo '<div id="j-main-container" class="span10">';
}

// -------------------------------------------------------------------------------
// This must be called at the end of every view that calls viewStart()
//
static function viewEnd()
{
	echo "</div>";
}

// -------------------------------------------------------------------------------
// get and/or set a filter state in our config table
// - if the user has selected a different value, save it as the new value
//
static function getPersistentFilterState($filter_name, $default_value = null, $type = 'none' )
{
	$return_value = $default_value;
	$db	= JFactory::getDBO();
	$query = "SELECT `value` FROM `#__rentalot_plus_config`
		WHERE `category` = '".CONFIG_CATEGORY_FILTER_STATE."' AND `name` = '$filter_name'";
	$db->setQuery($query);
	$old_value = $db->loadResult();
	if (!is_null($old_value))
		$return_value = $old_value;
		
// is there a value for this filter in the get or the post data?

	$jinput = JFactory::getApplication()->input;
	$new_value = $jinput->get($filter_name,null,$type);
	if (is_null($new_value))
		return $return_value;		// no, so return the old value (or the default)
	if ($new_value == $return_value)
		return $return_value;		// yes and it's the same as the value we have stored

// yes, and it is different from the old value
// if the value is not already stored, insert it, otherwise update it

	if (is_null($old_value))
		$query = "INSERT INTO `#__rentalot_plus_config`
						(`category`, `name`, `value`) VALUES ('".CONFIG_CATEGORY_FILTER_STATE."', '$filter_name', '$new_value')";
	else
		$query = "UPDATE `#__rentalot_plus_config`
						SET `value` = '$new_value'
						WHERE `name` = '$filter_name' AND `category` = ".CONFIG_CATEGORY_FILTER_STATE;
	$db->setQuery($query);
	$db->execute();
	return $new_value;
}

//-------------------------------------------------------------------------------
// Construct a full name from the three parts
//
static function full_name($salutation, $forenames, $surname)
{
	$fullname = $salutation;
	if ($fullname != '')
		$fullname .= ' ';
	$fullname .= $forenames;
	if ($surname != '')
		$fullname .= ' ';
	$fullname .= $surname;
	return $fullname;
}

//-------------------------------------------------------------------------------
// Resolve an availability start date
// 0 = today
// Y = 1st of January this year
// +12 = 12 months from today, etc
// anything else is assumed to be a valid date so just return it
//
static function resolve_start_date($param)
{
	if (empty($param))							// if date_from is blank or 0 ...
		return gmdate("Y-m-d");					// .. today
	if (strtolower($param) == 'y')				// if date_from is Y or y ...
		return gmdate("Y-01-01");				// .. 1st of January this year
	if (substr($param,0,1) == '+')				// months relative to today
		{
		$number = substr($param,1);
		if (!is_numeric($number))
			{
			LARP_trace::trace("** Invalid relative end date: $param - defaulting to today");
			return gmdate("Y-m-d");
			}
		$timestamp = strtotime('+ '.$number.' month');		// get relative timestamp
		return gmdate("Y-m-d",$timestamp);					// return as YYYY-MM-DD
		}
	return $param;								// anything else, just return it unchanged
}

//-------------------------------------------------------------------------------
// Resolve an availability end date
// 0 = the far future
// Y = 31st of December this year
// +12 = 12 months from today, etc
// anything else is assumed to be a valid date so just return it
//
static function resolve_end_date($param)
{
	if (empty($param))							// if date_from is blank or 0 ...
		return "3000-12-31";					// .. the far future
	if (strtolower($param) == 'y')				// if date_from is Y or y ...
		return gmdate("Y-12-31");				// .. 31st of December this year
	if (substr($param,0,1) == '+')				// months relative to today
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
	return $param;								// anything else, just return it unchanged
}

// -------------------------------------------------------------------------------
// split a gross amount into net and tax
// returns an array with ['net'] and ['tax']
//
static function splitGross($gross, $tax_rate)
{
	$parts = array();
	$parts['net'] = round(($gross / ((100 + $tax_rate)/100)),2);
	$parts['tax'] = $gross - $parts['net'];
	return $parts;
}

} // class


