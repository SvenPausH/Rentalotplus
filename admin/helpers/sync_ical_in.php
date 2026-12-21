<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 14 June 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Http\HttpFactory;

if (!defined('LARP_ICAL_NAME_FROM_SUMMARY'))
	{
    define ("LARP_ICAL_NAME_FROM_SUMMARY", 1);
    define ("LARP_ICAL_NAME_FROM_DESCRIPTION", 2);
    define ("LARP_ICAL_NAME_FROM_PRODID", 3);
    define ("LARP_ICAL_NAME_FROM_TASK", 4);
    define ("LARP_ICAL_NAME_IMPORTED", 5);
    }

#[\AllowDynamicProperties]
class LARP_ical_in
{
var $error_message = null;
var $events = null;
var $bookings = null;
var $unit_name = null;
var $prodid = null;             // obtaied from the iCal file PRODID record
var $sync_object = null;

function __construct($sync_object)
{
    $this->sync_object = $sync_object;
    $this->events = array();
    $this->bookings = array();
    $this->error_message = '';
    $this->unit_name = '';     // '' = get Unit name from LOCATION; non-blank = name supplied
    $this->prodid = '';
    $this->import_summary = '';
    $this->import_error_count = 0;
    $this->import_ignore_count = 0;
    $this->import_error_report = '';
    $this->import_count_total = 0;
    $this->import_count_nochange = 0;
    $this->import_detail_report = '';
    $this->import_count_update = 0;
    $this->import_count_new = 0;
}

//-------------------------------------------------------------------------------
// Get the contents of an iCal file
// Returns false if there was an error, with $this->error_message
// Or returns the file text
//
function ical_get_contents()
{
    $url = $this->sync_object->url;
    $timeout = $this->sync_object->timeout;         // default timeout is 20 seconds but admin can change it
    if (empty($url))
        {
        $this->error_message = Text::_('COM_RENTALOTPLUS_NO_FILE_NAME');
        return false;
        }
$url = $this->ical_check_url($url);
    if ($url === false)
        return false;
    return $this->ical_get_joomla($url, $timeout);       // Joomla Http: certificates are verified
}

//-------------------------------------------------------------------------------
// Check an iCal URL before it is fetched
// - only http and https (webcal:// is treated as https://)
// - the host must resolve to a public address, so that the server cannot be used to read internal addresses
// Returns the URL to use, or false with $this->error_message
//
function ical_check_url($url)
{
    $url = trim($url);
    if (stripos($url, 'webcal://') === 0)
        $url = 'https://'.substr($url, 9);
    $parts = parse_url($url);
    $scheme = isset($parts['scheme']) ? strtolower($parts['scheme']) : '';
    $host = isset($parts['host']) ? trim($parts['host'], '[]') : '';
    if (($host == '') || !in_array($scheme, array('http', 'https'), true))
        {
        $this->error_message = Text::_('COM_RENTALOTPLUS_FILE_NOT_READABLE').' (URL) '.htmlspecialchars($url);
        return false;
        }
    $ips = filter_var($host, FILTER_VALIDATE_IP) ? array($host) : gethostbynamel($host);
    if (empty($ips))
        {
        $this->error_message = Text::_('COM_RENTALOTPLUS_FILE_NOT_READABLE').' (DNS) '.htmlspecialchars($host);
        return false;
        }
    foreach ($ips as $ip)
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE))
            {
            $this->error_message = Text::_('COM_RENTALOTPLUS_FILE_NOT_READABLE').' (address not allowed) '.htmlspecialchars($host);
            return false;
            }
    return $url;
}

//-------------------------------------------------------------------------------
// Get a file with Curl (no longer used by ical_get_contents(); certificate checks are now switched on)
//
function ical_get_curl($url, $timeout)
{
    LARP_trace::trace("Getting iCal file with Curl: $url");
    $handle = curl_init($url);
    if ($handle === false)
        {
        $this->error_message = "Curl init failed";
        return false;
        }
	curl_setopt($handle, CURLOPT_HEADER, false);            // don't include headers in response
	curl_setopt($handle, CURLOPT_RETURNTRANSFER, true);     // don't echo the content out
	curl_setopt($handle, CURLOPT_SSL_VERIFYHOST, 2);    // don't verify SSL certificate
	curl_setopt($handle, CURLOPT_SSL_VERIFYPEER, true);    // don't verify the peer's certificate
	curl_setopt($handle, CURLOPT_CONNECTTIMEOUT, $timeout); // seconds to wait for connect
	curl_setopt($handle, CURLOPT_TIMEOUT, $timeout);        // seconds to wait for data
	curl_setopt($handle, CURLOPT_FOLLOWLOCATION, true);     // follow "Location: " redirects
    curl_setopt($handle, CURLOPT_USERAGENT, 'Rentalot Plus');
    $response = curl_exec($handle);
    if ($response === false)
        {
        $this->error_message = curl_error($handle);
    	$text = false;
        }
    else
        {
        $curl_info = curl_getinfo($handle);
        if ($curl_info['http_code'] != 200)
            {
            LARP_trace::trace("ical_get_curl($url) returned response code ".$curl_info['http_code']);
            $this->error_message = Text::_('COM_RENTALOTPLUS_FILE_NOT_READABLE').' ('.$curl_info['http_code'].") $url";
            return false;
            }
        $text = curl_multi_getcontent($handle);
        }
	curl_close($handle);
    return $text;
}

//-------------------------------------------------------------------------------
// Get a file with Joomla Http
//
function ical_get_joomla($url, $timeout)
{
    LARP_trace::trace("Getting iCal file with Joomla Http: $url");
    try
        {
        $http = HttpFactory::getHttp();
        $headers = array('userAgent' => 'Rentalot Plus');
        $response = $http->get($url, $headers, $timeout);
        }
    catch (RuntimeException $e)
        {
        $this->error_message = Text::_('COM_RENTALOTPLUS_FILE_NOT_READABLE').' ('.htmlspecialchars($e->getMessage()).") $url";
        LARP_trace::trace("ical_get_joomla($url) error ".$this->error_message);
        return false;
        }
    LARP_trace::trace("ical_get_joomla($url) returned code ".$response->code."\n".$response->body);
    if ($response->code != 200)
        {
        LARP_trace::trace("ical_get_joomla($url) returned response code ".$response->code);
        $this->error_message = Text::_('COM_RENTALOTPLUS_FILE_NOT_READABLE').' ('.$response->code.") $url";
        return false;
        }
    $text = $response->body;
    if (empty($text))
        {
        LARP_trace::trace("ical_get_joomla($url) returned empty text");
        $this->error_message = Text::_('COM_RENTALOTPLUS_UPLOAD_EMPTY_FILE');
        return false;
        }
    return $text;
}

//-------------------------------------------------------------------------------
// Parse an iCal file buffer
// This isn't a fully functional iCal parser. It's the minimum required for Rentalot Plus booking imports.
// If this returns false, there is an error in $this->error_message
//
function ical_parse($ical_text)
{
    $ical_lines = explode("\n",$ical_text);
    if (LARP_trace::tracing())
        {
        $num_lines = count($ical_lines);
        LARP_trace::trace("iCal file has $num_lines lines");
        $max = $num_lines;
        if ($max > 20)
            $max = 20;
        for ($i = 0; $i <= $max; $i++)
            LARP_trace::trace($ical_lines[$i]);
        }

    if ($ical_lines === false)
        {
        $this->error_message = "File is empty";
        return false;
        }
    
    if (count($ical_lines) < 3)
        {
        $this->error_message = "File is not a valid iCal file";
        return false;
        }
    
    if (!strstr(trim($ical_lines[0]),"BEGIN:VCALENDAR"))
        {
        LARP_trace::trace("First line is not 'BEGIN:VCALENDAR' ->[ ".trim($ical_lines[0])."]");
        $this->error_message = "First line is not 'BEGIN:VCALENDAR' (".trim($ical_lines[0]).')';
        return false;
        }
        
    $num_events = 0;
    $inside_event = false;
    foreach ($ical_lines as $line)
        {
        $line = trim($line);
        if (strstr($line,"BEGIN:VEVENT"))
            {
            $inside_event = true;
            $event_lines = array();
            }
        if ($inside_event)
            $event_lines[] = $line;
        if (strstr($line,"END:VEVENT"))
            {
            $inside_event = false;
            $event_info = $this->process_vevent($event_lines);
            if ($event_info === false)
                return false;                   // error_message has already been set
            $this->events[] = $event_info;
            }
        if (substr($line,0,6) == "PRODID")
            {
            $this->prodid = substr($line,7);
            }
        }
    $num_raw_events = count($this->events);
//    LARP_trace::trace("There are $num_raw_events raw events. Showing max of 6: ".print_r(array_slice($this->events,0,6), true));
    
// some calendars export an event per day...
// ... if multi_cons is set, we consolidate these into single bookings

    $last_date_to = 0;
    $last_status = 0;
    $last_summary = 0;
    $last_description = 0;
    $last_unit = 0;
    $booking_key = -1;
    foreach ($this->events as $event)
        {
        if (($this->sync_object->multi_cons)
        && ($event['date_from'] == $last_date_to)
        && ($event['status'] == $last_status)
        && ($event['description'] == $last_description)
        && ($event['summary'] == $last_summary)
        && ($event['unit'] == $last_unit) )
            {                                                           // if all these things match, it's the same booking
//            LARP_trace::trace("Adding ".$event['date_to']." to last booking: ".print_r($this->bookings[$booking_key], true));
            $this->bookings[$booking_key]['date_to'] = $event['date_to'];    // don't create a new booking, just update the 'date_to'
            $last_date_to = $event['date_to'];                          // and use it to compare the next event
            }
        else
            {
            $booking_key ++;
            $this->bookings[$booking_key] = $event;                 // copy the event as a new booking
            switch ($this->sync_object->name_option)
                {
                case LARP_ICAL_NAME_FROM_SUMMARY: 
                    $name = $event['summary'];
                    LARP_trace::trace("Name from SUMMARY = $name");
                    break;
                case LARP_ICAL_NAME_FROM_DESCRIPTION:
                    $name = $event['description'];
                    LARP_trace::trace("Name from DESCRIPTION = $name");
                    break;
                case LARP_ICAL_NAME_FROM_PRODID:
                    $name = str_replace('//', ' ', $this->prodid);
                    LARP_trace::trace("Name from PRODID = $name");
                    break;
                case LARP_ICAL_NAME_FROM_TASK:
                    $name = $this->sync_object->sync_name;
                    LARP_trace::trace("Name from task = $name");
                    break;
                case LARP_ICAL_NAME_IMPORTED:
                    $name = Text::_('COM_RENTALOTPLUS_IMPORTED');
                    break;
                default:
                    $name = Text::_('COM_RENTALOTPLUS_IMPORTED');
                }
            $this->bookings[$booking_key]['name'] = $name;
            if (substr($this->sync_object->name_filter,0,1) == '/')        // is name_filter a regular expression?
                {
                $matches = array();
                $result = @preg_match($this->sync_object->name_filter, $name, $matches);
                if ($result === 1)
                    $this->bookings[$booking_key]['name'] = $matches[1];
                }
            else                                                    // if not a regex, just remove the specified text
                $this->bookings[$booking_key]['name'] = str_ireplace($this->sync_object->name_filter, '', $name);
            $last_date_to = $event['date_to'];                      // and update the matching criteria
            $last_status = $event['status'];
            $last_description = $event['description'];
            $last_summary = $event['summary'];
            $last_unit = $event['unit'];
            }
        }

    $num_bookings = count($this->bookings);
    LARP_trace::trace("There are $num_bookings bookings. Showing max of 6: ".print_r(array_slice($this->bookings,0,6), true));
    return true;
}

//-------------------------------------------------------------------------------
// Parse all lines of a single VEVENT, acting on the specific lines that we need to action
// If successful returns an associative array or event info
// Otherwise returns false
//
function process_vevent($event_lines)
{
    $event_info = array();
    $event_info['date_from'] = '';
    $event_info['date_to'] = '';
    $event_info['date_booked'] = '';
    $event_info['status'] = STATE_BOOKED;       // default to booked, some calendars don't supply STATUS
    $event_info['description'] = '';
    $event_info['summary'] = '';
    if ($this->unit_name == '')
        $event_info['unit'] = '';
    else
        $event_info['unit'] = $this->unit_name;
    
    foreach ($event_lines as $line)
        {
        if (substr($line,0,7) == "DTSTART")    // e.g. DTSTART;VALUE=DATE:20161215 or DTSTART:20160926T073000Z or DTSTART;TZID=Europe/London:20160626T073000
            {
            $pos = strpos($line,':');
            $event_info['date_from'] = substr($line,$pos+1,8);
            if (!self::validDate($event_info['date_from']))
                {
                $this->error_message = "Bad DTSTART: ".$line.' ['.$event_info['date_from'].']';
                return false;
                }
            $event_info['date_from'] = self::date_yyyy_mm_dd($event_info['date_from']);
            }
        if (substr($line,0,5) == "DTEND")    // e.g. DTEND;VALUE=DATE:20161215 or DTEND:20160926T073000Z or DTEND;TZID=Europe/London:20160626T083000
            {
            $pos = strpos($line,':');
            $event_info['date_to'] = substr($line,$pos+1,8);
            if (!self::validDate($event_info['date_to']))
                {
                $this->error_message = "Bad DTEND: ".$line.' ['.$event_info['date_to'].']';
                return false;
                }
            $event_info['date_to'] = self::date_yyyy_mm_dd($event_info['date_to']);
            }
        if (substr($line,0,6) == "CREATED")     // e.g CREATED:20151002T000000Z
            {
            $event_info['date_booked'] = substr($line,8,8);
            if (!self::validDate($event_info['date_booked']))
                {
                $this->error_message = "Bad CREATED: ".$line.' ['.$event_info['date_booked'].']';
                return false;
                }
            $event_info['date_booked'] = self::date_yyyy_mm_dd($event_info['date_booked']);
            }
        if (substr($line,0,6) == "STATUS")     // e.g STATUS:CONFIRMED (can also be TENTATIVE or CANCELLED)
            {
            switch (substr($line,7))
                {
                case "CONFIRMED": $event_info['status'] = STATE_BOOKED; break;
                case "TENTATIVE": $event_info['status'] = STATE_PROVISIONAL; break;
                case "CANCELLED": $event_info['status'] = STATE_INACTIVE; break;
                default:
                    $this->error_message = "Bad STATUS: ".$line;
                    return false;
                }
            }
        if (substr($line,0,11) == "DESCRIPTION")     // e.g DESCRIPTION:Mr and Mrs Smith
            {
            $event_info['description'] = self::unescape(substr($line,12));
            }
        if (substr($line,0,7) == "SUMMARY")         // e.g SUMMARY:Booked
            {
            $event_info['summary'] = self::unescape(substr($line,8));
            }
        if (substr($line,0,8) == "LOCATION")         // e.g LOCATION:Les Arbres
            {
            if ($this->unit_name == '')
                $event_info['unit'] = self::unescape(substr($line,9));
            }
        }
    return $event_info;
}

//-------------------------------------------------------------------------------
// Check dates are valid YYYYMMDD
// Returns true if valid, false if not
//
static function validDate($date)
{
	if (strlen($date) != 8)
		return false;
	if (!is_numeric($date))
		return false;
	$status = checkdate(substr($date,4,2),	// month
				 substr($date,6,2),			// day
				 substr($date,0,4));		// year
	return $status;
}

//-------------------------------------------------------------------------------
// Format a valid date from YYYYMMDD to YYYY-MM-DD
//
static function date_yyyy_mm_dd($input_date)
{
    $output_date = substr($input_date,0,4);
    $output_date .= '-';
    $output_date .= substr($input_date,4,2);
    $output_date .= '-';
    $output_date .= substr($input_date,6,2);
    return $output_date;
}

//-------------------------------------------------------------------------------
// According to RFC2445:
//    \\ encodes \
//    \N or \n encodes newline
//    \; encodes ;
//    \, encodes ,
//
static function unescape($text)
{
    $new_text = str_replace('\\n','',$text);        // drop any newlines
    $new_text = str_replace('\\;',';',$new_text);   // unescape any semi-colons
    $new_text = str_replace('\\,',',',$new_text);   // unescape any commas
    $new_text = str_replace('\\','',$new_text);     // remove any other backslashes
    return $new_text;
}

//-------------------------------------------------------------------------------
// Import an iCal file
// Returns true or false, with $this->error_message or $this->import_summary
//
function ical_import()
{
    LARP_trace::trace("LARP_ical_in::ical_import() ".print_r($this->sync_object,true));

    $ical_text = $this->ical_get_contents();
    if ($ical_text === false)
        return false;

	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/unit.php';
	$unit_model = new RentalotplusModelUnit;
	$system_unit_list = $unit_model->getUnitArray();
    if (isset($system_unit_list[$this->sync_object->unit_list]))
        $this->unit_name = $system_unit_list[$this->sync_object->unit_list];
    else
        $this->unit_name = '';

    $result = $this->ical_parse($ical_text);
    if ($result === false)
        return false;

	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/currency.php';
	$currency_model = new RentalotplusModelCurrency;
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/booking.php';
	$booking_model = new RentalotplusModelBooking;
    $base_currency = $currency_model->getBaseCurrencyCode();

    if ($this->sync_object->del_bookings)
        $booking_model->sync_delete_bookings($this->sync_object);
    
    $booking_model->sync_match($this->bookings, $system_unit_list, $this->sync_object);

    $booking_model->sync_import($this->bookings, $base_currency, $this->sync_object);
    
    $this->import_summary = Text::sprintf('COM_RENTALOTPLUS_X_RECORDS_XXXX',
        $booking_model->_sync_count_total, $booking_model->_sync_count_new, $booking_model->_sync_count_update,
        $booking_model->_sync_count_nochange, $booking_model->_sync_error_count);
    if ($booking_model->_sync_ignore_count > 0)
        $this->import_summary .= ', '.$booking_model->_sync_ignore_count.' '.Text::_('COM_RENTALOTPLUS_IGNORED');
    
    $this->import_error_report   = $booking_model->_sync_error_report;
    $this->import_error_count    = $booking_model->_sync_error_count;
    $this->import_ignore_count   = $booking_model->_sync_ignore_count;
    $this->import_detail_report  = $booking_model->_sync_detail_report;
    $this->import_count_total    = $booking_model->_sync_count_total;
    $this->import_count_new      = $booking_model->_sync_count_new;
    $this->import_count_update   = $booking_model->_sync_count_update;
    $this->import_count_nochange = $booking_model->_sync_count_nochange;
        
    LARP_trace::trace("iCal import complete");
    return true;
}

//-------------------------------------------------------------------------------
// Show a preview of data that would be imported from an iCal file
// Returns true or false, with $this->error_message or $this->bookings and $this->import_summary
//
function ical_import_preview()
{
    LARP_trace::trace("LARP_ical_in::ical_import_preview() ".print_r($this->sync_object,true));

    $ical_text = $this->ical_get_contents();
    if ($ical_text === false)
        return false;

	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/unit.php';
	$unit_model = new RentalotplusModelUnit;
	$system_unit_list = $unit_model->getUnitArray();
    if (isset($system_unit_list[$this->sync_object->unit_list]))
        $this->unit_name = $system_unit_list[$this->sync_object->unit_list];
    else
        $this->unit_name = '';

    $result = $this->ical_parse($ical_text);
    if ($result === false)
        return false;

	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/booking.php';
	$booking_model = new RentalotplusModelBooking;

    $booking_model->sync_match($this->bookings, $system_unit_list, $this->sync_object);
    $this->import_summary = Text::sprintf('COM_RENTALOTPLUS_X_RECORDS_XXXX',
        $booking_model->_sync_count_total, $booking_model->_sync_count_new, $booking_model->_sync_count_update,
        $booking_model->_sync_count_nochange, $booking_model->_sync_error_count);
    if ($booking_model->_sync_ignore_count > 0)
        $this->import_summary .= ', '.$booking_model->_sync_ignore_count.' '.Text::_('COM_RENTALOTPLUS_IGNORED');
    return true;
}

}