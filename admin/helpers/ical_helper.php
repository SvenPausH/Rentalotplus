<?php
/********************************************************************
Product		: Rentalot Plus
Date		: 4 July 2018
Copyright   : Sven (fork of original by Chris)
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');
    
define ("LARP_ICAL_NAME_FROM_SUMMARY", 1);
define ("LARP_ICAL_NAME_FROM_DESCRIPTION", 2);
define ("LARP_ICAL_NAME_FROM_PRODID", 3);

define ("LARP_ICAL_ACTION_NEW", 1);
define ("LARP_ICAL_ACTION_NO_CHANGE", 2);
define ("LARP_ICAL_ACTION_UPDATE_STATUS", 3);
define ("LARP_ICAL_ACTION_ERROR", 4);
define ("LARP_ICAL_ACTION_OVERLAP", 5);

define ("LARP_ICAL_TRIGGER_ADMIN_BOOKING", 0);
define ("LARP_ICAL_TRIGGER_PAYMENT_UPDATE", 1);
define ("LARP_ICAL_TRIGGER_ONLINE_BOOKING", 2);
define ("LARP_ICAL_TRIGGER_DELETION", 3);

// values of the ical_export_name config option

define ("LARP_ICAL_NAME_FULL", 0);          // export full name
define ("LARP_ICAL_NAME_INITIALS", 1);      // export initials
define ("LARP_ICAL_NAME_REF", 2);           // export the Booking Reference instead

// auto-import email options

define ("LARP_ICAL_EMAIL_NONE", 0);
define ("LARP_ICAL_EMAIL_ERRORS", 1);
define ("LARP_ICAL_EMAIL_ALL", 10);

if (class_exists("LARP_ical"))
	return;

class LARP_ical
{
var $error_message = null;
var $events = null;
var $bookings = null;
var $name_option = null;
var $unit_name = null;
var $prodid = null;

function __construct()
{
    $this->events = array();
    $this->bookings = array();
    $this->error_message = '';
    $this->name_option = LARP_ICAL_NAME_FROM_SUMMARY;
    $this->unit_name = '';     // '' = get Unit name from LOCATION; non-blank = name supplied
    $this->prodid = '';
}

//-------------------------------------------------------------------------------
// Automatically export all bookings in iCal format
// $booking_model->_data should be the booking that triggered the export
//
static function ical_auto_export($config_model, $booking_model, $log_model, $trigger_type)
{
	$config_data = $config_model->getData(CONFIG_CATEGORY_SYNC);
    if (!$config_data->ical_export_auto)
        return;
        
// if the trigger booking would not be picked up by the export, there is no point doing the export
// for deletions we always export

    if ($trigger_type != LARP_ICAL_TRIGGER_DELETION)
        {
        if ($booking_model->_data->date_from < date('Y-m-d'))
            return;
        if ( ($booking_model->_data->state != STATE_PROVISIONAL) and ($booking_model->_data->state != STATE_BOOKED) and ($booking_model->_data->state != STATE_CANCELLED) )
            return;
        }
        
// check that the export file is writeable        

    $ical_file_path = JPATH_ROOT.'/'.$config_data->ical_file_name;
    if (!file_exists($ical_file_path))
        @file_put_contents($ical_file_path, 'Test');
	if (!is_writable($ical_file_path))
        {
        $log_title = JText::_('COM_RENTALOTPLUS_FILE_NOT_WRITEABLE').': '.$config_data->ical_file_name;
		$log_message = JText::_('COM_RENTALOTPLUS_FILE_NOT_WRITEABLE').'<br /><br />'.$ical_file_path; 
        $log_model->create_new(LARP_LOG_OTHER_ERROR, $log_title, $log_message);
        return;
        }
        
// get the list of bookings

   	$booking_list = $booking_model->get_ical_list($config_data);
    if (!is_array($booking_list))
        {
        $log_model->create_new(LARP_LOG_DATABASE_ERROR, '', 'ical_auto_export: '. $booking_list);
        return;
        }
        
// export the file

    self::ical_export($config_data, $booking_list);
    
// update the last export date

    $config_model->update('ical_last_export',date('Y-m-d H:i:s'));
    
// create a system log entry
// for booking deletions we don't have the details of the booking

    $count = count($booking_list);
    
    if ($trigger_type == LARP_ICAL_TRIGGER_DELETION)
        {
        $trigger_text = JText::_('COM_RENTALOTPLUS_TRIGGERED_BY_ADMIN_BOOKING_DELETE');
        $log_title = JText::sprintf('COM_RENTALOTPLUS_X_BOOKINGS_EXPORTED',$count).', '.$trigger_text;
        $log_detail = JText::_('COM_RENTALOTPLUS_ICAL_EXPORT_URL').' '.JURI::root().$config_data->ical_file_name;
        $log_model->create_new(LARP_LOG_ICAL_EXPORT, $log_title, $log_detail);
        return;
        }
        
// for all other types we can log details of the booking that triggered the export        

    $booking_data = $booking_model->_data;
    $name = LARP_Util::full_name($booking_data->salutation, $booking_data->forenames, $booking_data->surname);
    if (isset($booking_data->unit_name))
        $unit = $booking_data->unit_name;
    else
        $unit = JText::_('COM_RENTALOTPLUS_UNIT').' '.$booking_data->unit_id;
    $trigger_text = '';
    switch ($trigger_type)
        {
        case LARP_ICAL_TRIGGER_ADMIN_BOOKING:
            $trigger_text = JText::_('COM_RENTALOTPLUS_TRIGGERED_BY_ADMIN_BOOKING');
            break;
        case LARP_ICAL_TRIGGER_PAYMENT_UPDATE:
            $trigger_text = JText::_('COM_RENTALOTPLUS_TRIGGERED_BY_PAYMENT_UPDATE');
            break;
        case LARP_ICAL_TRIGGER_ONLINE_BOOKING:
            $trigger_text = JText::_('COM_RENTALOTPLUS_TRIGGERED_BY_ONLINE_BOOKING');
            break;
        }
    $log_title = JText::sprintf('COM_RENTALOTPLUS_X_BOOKINGS_EXPORTED',$count).', '.$trigger_text;
    $log_detail = JText::_('COM_RENTALOTPLUS_BOOKING_REF').' '.$booking_model->_data->booking_ref.
        '<br />'.$unit.'<br />'.$name.'<br />'.$booking_data->date_from.' - '.$booking_data->date_to.
        '<br /><br />'.JText::_('COM_RENTALOTPLUS_ICAL_EXPORT_URL').' '.JURI::root().$config_data->ical_file_name;
    $log_model->create_new(LARP_LOG_ICAL_EXPORT, $log_title, $log_detail);
}

//-------------------------------------------------------------------------------
// Export bookings in iCal format
//
static function ical_export($config_data, $booking_list)
{
	$app = JFactory::getApplication();
    $sitename = $app->get('sitename');
    
// single or multiple units?

    $units = 0;
    $unit_name = '';
    foreach ($booking_list as $booking)
        if ($booking->unit_name != $unit_name)
            {
            $unit_name = $booking->unit_name;
            $units ++;
            }
    if ($units > 1)
        $unit_name = JText::_('COM_RENTALOTPLUS_MULTIPLE_UNITS');

    $output = "BEGIN:VCALENDAR";
    $output .= "\nVERSION:2.0";
    $output .= "\nPRODID:-//$sitename//Rentalot Plus//$unit_name";
    
    foreach ($booking_list as $booking)
        {
        $output .= "\nBEGIN:VEVENT";
        $output .= "\nDTSTART;VALUE=DATE:".self::date_yyyymmdd($booking->date_from);
        $output .= "\nDTEND;VALUE=DATE:".self::date_yyyymmdd($booking->date_to);
        $output .= "\nCREATED:".self::date_yyyymmdd($booking->date_booked)."T000000Z";
        $output .= "\nDTSTAMP:".date('Ymd')."T".date('His')."Z";    // date/time this iCal file was created
        $output .= "\nSEQUENCE:0";                                      // this should increment when changed
        switch ($booking->state)
            {
            case STATE_BOOKED:
                $output .= "\nTRANSP:OPAQUE";       // blocks out time on a calendar
                $output .= "\nSTATUS:CONFIRMED";
                $state = JText::_("COM_RENTALOTPLUS_BOOKED");
                break;
            case STATE_PROVISIONAL:
                $output .= "\nTRANSP:TRANSPARENT";  // does not block out time
                $output .= "\nSTATUS:TENTATIVE";
                $state = JText::_("COM_RENTALOTPLUS_PROVISIONAL");
                break;
            case STATE_CANCELLED:
                $output .= "\nTRANSP:TRANSPARENT";
                $output .= "\nSTATUS:CANCELLED";
                $state = JText::_("COM_RENTALOTPLUS_CANCELLED");
                break;
            case STATE_COMPLETED:
                $output .= "\nTRANSP:OPAQUE";
                $output .= "\nSTATUS:CONFIRMED";
                $state = JText::_("COM_RENTALOTPLUS_COMPLETED");
                break;
            default:                                // should never happen
                $output .= "\nTRANSP:TRANSPARENT";
                $output .= "\nSTATUS:TENTATIVE";
                $state = '';
                break;
            }
        switch ($config_data->ical_export_name)
            {
            case LARP_ICAL_NAME_FULL:
                $client_name = LARP_Util::full_name($booking->salutation, $booking->forenames, $booking->surname);
                break;
            case LARP_ICAL_NAME_INITIALS:
                $client_name = LARP_Util::full_name($booking->salutation, substr($booking->forenames,0,1), substr($booking->surname,0,1));
                break;
            case LARP_ICAL_NAME_REF:
                $client_name = JText::_('COM_RENTALOTPLUS_BOOKING').' '.$booking->booking_ref;
                break;
            }
        $output .= "\nSUMMARY:".self::escape($client_name);
        $output .= "\nDESCRIPTION:".$state;
        $output .= "\nLOCATION:".self::escape($booking->unit_name);
        $output .= "\nUID:".$booking->lid."@".$sitename;
        $output .= "\nEND:VEVENT";
        }
        
        $output .= "\nEND:VCALENDAR\n";
        
        $ical_file_path = JPATH_ROOT.'/'.$config_data->ical_file_name;
        
        @file_put_contents($ical_file_path, $output);

// SP neu das gleich noch einmal aber + 1 Tag
// single or multiple units?

    $units = 0;
    $unit_name = '';
    foreach ($booking_list as $booking)
        if ($booking->unit_name != $unit_name)
            {
            $unit_name = $booking->unit_name;
            $units ++;
            }
    if ($units > 1)
        $unit_name = JText::_('COM_RENTALOTPLUS_MULTIPLE_UNITS');

    $output = "BEGIN:VCALENDAR";
    $output .= "\nVERSION:2.0";
    $output .= "\nPRODID:-//$sitename//Rentalot Plus//$unit_name";
    
    foreach ($booking_list as $booking)
        {
        $output .= "\nBEGIN:VEVENT";
        $output .= "\nDTSTART;VALUE=DATE:".self::date_yyyymmdd($booking->date_from);
// + 1 Tag
        $output .= "\nDTEND;VALUE=DATE:".self::date_yyyymmdd(date('Y-m-d', strtotime("+1 day", strtotime($booking->date_to)))  );
        $output .= "\nCREATED:".self::date_yyyymmdd($booking->date_booked)."T000000Z";
        $output .= "\nDTSTAMP:".date('Ymd')."T".date('His')."Z";    // date/time this iCal file was created
        $output .= "\nSEQUENCE:0";                                      // this should increment when changed
        switch ($booking->state)
            {
            case STATE_BOOKED:
                $output .= "\nTRANSP:OPAQUE";       // blocks out time on a calendar
                $output .= "\nSTATUS:CONFIRMED";
                $state = JText::_("COM_RENTALOTPLUS_BOOKED");
                break;
            case STATE_PROVISIONAL:
                $output .= "\nTRANSP:TRANSPARENT";  // does not block out time
                $output .= "\nSTATUS:TENTATIVE";
                $state = JText::_("COM_RENTALOTPLUS_PROVISIONAL");
                break;
            case STATE_CANCELLED:
                $output .= "\nTRANSP:TRANSPARENT";
                $output .= "\nSTATUS:CANCELLED";
                $state = JText::_("COM_RENTALOTPLUS_CANCELLED");
                break;
            case STATE_COMPLETED:
                $output .= "\nTRANSP:OPAQUE";
                $output .= "\nSTATUS:CONFIRMED";
                $state = JText::_("COM_RENTALOTPLUS_COMPLETED");
                break;
            default:                                // should never happen
                $output .= "\nTRANSP:TRANSPARENT";
                $output .= "\nSTATUS:TENTATIVE";
                $state = '';
                break;
            }
        switch ($config_data->ical_export_name)
            {
            case LARP_ICAL_NAME_FULL:
                $client_name = LARP_Util::full_name($booking->salutation, $booking->forenames, $booking->surname);
                break;
            case LARP_ICAL_NAME_INITIALS:
                $client_name = LARP_Util::full_name($booking->salutation, substr($booking->forenames,0,1), substr($booking->surname,0,1));
                break;
            case LARP_ICAL_NAME_REF:
                $client_name = JText::_('COM_RENTALOTPLUS_BOOKING').' '.$booking->booking_ref;
                break;
            }
        $output .= "\nSUMMARY:".self::escape($client_name);
        $output .= "\nDESCRIPTION:".$state;
        $output .= "\nLOCATION:".self::escape($booking->unit_name);
        $output .= "\nUID:".$booking->lid."@".$sitename;
        $output .= "\nEND:VEVENT";
        }
        
        $output .= "\nEND:VCALENDAR\n";
        
// neuer Dateiname
        $ical_file_path = JPATH_ROOT.'/'.str_replace(".ics","_2.ics",$config_data->ical_file_name);
        
        @file_put_contents($ical_file_path, $output);

}

//-------------------------------------------------------------------------------
// Get the contents of an iCal file
// Returns false if there was an error, with $this->error_message
// Or returns the file text
//
function ical_get($config_model, $ical_import_url)
{
    if (empty($ical_import_url))
        {
        $this->error_message = JText::_('COM_RENTALOTPLUS_NO_FILE_NAME');
        return false;
        }
    try
        {
        $http = JHttpFactory::getHttp();
        $response = $http->get($ical_import_url, array(), 20);
        }
    catch (RuntimeException $e)
        {
        $this->error_message = JText::_('COM_RENTALOTPLUS_FILE_NOT_READABLE').' ('.htmlspecialchars($e->getMessage()).') '.$ical_import_url;
        LARP_trace::trace("ical_get($ical_import_url) error ".$this->error_message);
        return false;
        }

    LARP_trace::trace("ical_get($ical_import_url) returned: ".print_r($response,true));
                
    if ($response->code != 200)
        {
        $this->error_message = JText::_('COM_RENTALOTPLUS_FILE_NOT_READABLE').' ('.$response->code.') '.$ical_import_url;
        return false;
        }
    
    return $response->body;
}

//-------------------------------------------------------------------------------
// Parse an iCal file buffer
// This isn't a fully functional iCal parser. It's the minimum required for Rentalot Plus booking imports.
// If this returns false, there is an error in $this->error_message
//
function ical_parse($ical_text)
{
    $ical_lines = explode("\n",$ical_text);
    
    if (count($ical_lines) < 3)
        {
        $this->error_message = "File only has $ical_lines lines";
        return false;
        }
    
    if (!strstr(trim($ical_lines[0]),"BEGIN:VCALENDAR"))
        {
        $this->error_message = "First line is not 'BEGIN:VCALENDAR'";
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
        if (substr($line,0,7) == "PRODID:")
            {
            $this->prodid = substr($line,7);
            }
        }
    $num_raw_events = count($this->events);
    LARP_trace::trace("There are $num_raw_events raw events. Showing max of 6: ".print_r(array_slice($this->events,0,6), true));
    
// some calendars export an event per day. We need to consolidate these into bookings

    $last_date_to = 0;
    $last_status = 0;
    $last_summary = 0;
    $last_description = 0;
    $last_unit = 0;
    $booking_key = -1;
    foreach ($this->events as $event)
        {
        if ( ($event['date_from'] == $last_date_to)
        and ($event['status'] == $last_status)
        and ($event['description'] == $last_description)
        and ($event['summary'] == $last_summary)
        and ($event['unit'] == $last_unit) )
            {                                                           // if all these things match, it's the same booking
//            LARP_trace::trace("Adding ".$event['date_to']." to last booking: ".print_r($this->bookings[$booking_key], true));
            $this->bookings[$booking_key]['date_to'] = $event['date_to'];    // don't create a new booking, just update the 'date_to'
            $last_date_to = $event['date_to'];                          // and use it to compare the next event
            }
        else
            {
            $booking_key ++;
            $this->bookings[$booking_key] = $event;                 // copy the event as a new booking
            switch ($this->name_option)
                {
                case LARP_ICAL_NAME_FROM_SUMMARY: 
                    $name = $event['summary'];
                    break;
                case LARP_ICAL_NAME_FROM_DESCRIPTION:
                    $name = $event['description'];
                    break;
                case LARP_ICAL_NAME_FROM_PRODID:
                    $name = str_replace('//', ' ', $this->prodid);
                    break;
                default:
                    $name = '';
                }
            $this->bookings[$booking_key]['name'] = $name;
            if (substr($this->name_filter_text,0,1) == '/')        // is name_filter_text a regular expression?
                {
                $matches = array();
                $result = @preg_match($this->name_filter_text, $name, $matches);
                if ($result === 1)
                    $this->bookings[$booking_key]['name'] = $matches[1];
                }
            else                                                    // if not a regex, just remove the specified text
                $this->bookings[$booking_key]['name'] = str_ireplace($this->name_filter_text, '', $name);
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
                case "CANCELLED": $event_info['status'] = STATE_CANCELLED; break;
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
// Format a valid date from YYYY-MM-DD to YYYYMMDD
//
static function date_yyyymmdd($input_date)
{
    $output_date = substr($input_date,0,4);
    $output_date .= substr($input_date,5,2);
    $output_date .= substr($input_date,8,2);
    return $output_date;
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
// Since we only need to escape name and location, we simplify:
//    \ should not occur, so if we find any, remove them
//    newlines should not occur, so if we find any, remove them
//
static function escape($text)
{
    $new_text = str_replace('\\n','',$text);
    $new_text = str_replace('\\r','',$new_text);
    $new_text = str_replace('\\','',$new_text);
    $new_text = str_replace(';','\\;',$new_text);
    $new_text = str_replace(',','\\,',$new_text);
    return $new_text;
}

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
//
function ical_import($config_model, $ical_text)
{
    LARP_trace::trace("iCal import");
	include_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/currency.php';
	include_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/booking.php';
	include_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/unit.php';
	$currency_model = new RentalotplusModelCurrency;
	$booking_model = new RentalotplusModelBooking;
	$unit_model = new RentalotplusModelUnit;
   	$config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_SYNC);
	$unit_list = $unit_model->getUnitArray();
    $base_currency = $currency_model->getBaseCurrencyCode();
    
    $this->name_option = $config_data->ical_import_name_option;
    LARP_trace::trace(" - name_option = ".$this->name_option);
    $this->name_filter_text = $config_data->ical_import_name_filter_text;
    LARP_trace::trace(" - name_filter_text = ".$this->name_filter_text);
    $unit_id = $config_data->ical_import_unit_id;
    $this->unit_name = '';
    if (isset($unit_list[$unit_id]))
        $this->unit_name = $unit_list[$unit_id];
    LARP_trace::trace(" - unit_name = ".$this->unit_name);
    LARP_trace::trace(" - ical_import_url = ".$config_data->ical_import_url);
        
    $result = $this->ical_parse($ical_text);
    if ($result === false)
        {
        LARP_trace::trace("iCal import ical_parse failed: ".$this->error_message);
        $this->import_error_text = $this->error_message;
        return;
        }
    if ($this->prodid != '')
        $ical_id = $this->prodid;
    else
        $ical_id = $config_data->ical_import_url;
    LARP_trace::trace(" - ical_id = ".$ical_id);
    $booking_model->ical_check($this->bookings, $unit_list);
    $booking_model->ical_import($this->bookings, $base_currency, $ical_id);
    
    $this->import_summary_text = JText::sprintf('COM_RENTALOTPLUS_X_RECORDS_XXXX',
        $booking_model->_ical_check_count_total, $booking_model->_ical_check_count_new, $booking_model->_ical_check_count_update,
        $booking_model->_ical_check_count_nochange, $booking_model->_ical_error_count);
    
    $this->import_error_text     = $booking_model->_ical_error_report;
    $this->import_error_count    = $booking_model->_ical_error_count;
    $this->import_detail_text    = $booking_model->_ical_detail_report;
    $this->import_count_total    = $booking_model->_ical_check_count_total;
    $this->import_count_new      = $booking_model->_ical_check_count_new;
    $this->import_count_update   = $booking_model->_ical_check_count_update;
    $this->import_count_nochange = $booking_model->_ical_check_count_nochange;
        
    $config_model->update('ical_last_import_file',$config_data->ical_import_url);
    LARP_trace::trace("iCal import complete");
    return true;
}

}