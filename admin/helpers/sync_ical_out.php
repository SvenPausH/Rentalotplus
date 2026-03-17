<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Sven (fork of original by Chris)
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;

class LARP_ical_out
{

//-------------------------------------------------------------------------------
// Export bookings in iCal format
//
static function ical_export($sync_object, $booking_list)
{
	$app = Factory::getApplication();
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
        $unit_name = Text::_('COM_RENTALOTPLUS_MULTIPLE_UNITS');

    $output = "BEGIN:VCALENDAR";
    $output .= "\r\nVERSION:2.0";
    $output .= "\r\nPRODID:-//$sitename//Rentalot Plus//$unit_name";
    
    foreach ($booking_list as $booking)
        {
        $output .= "\r\nBEGIN:VEVENT";
        $output .= "\r\nDTSTART;VALUE=DATE:".self::date_yyyymmdd($booking->date_from);
        $output .= "\r\nDTEND;VALUE=DATE:".self::date_yyyymmdd($booking->date_to);
        $output .= "\r\nCREATED:".self::date_yyyymmdd($booking->date_booked)."T000000Z";
        $output .= "\r\nDTSTAMP:".date('Ymd')."T".date('His')."Z";    // date/time this iCal file was created
        $output .= "\r\nSEQUENCE:0";
        switch ($booking->state)
            {
            case STATE_BOOKED:
                $output .= "\r\nTRANSP:OPAQUE";       // blocks out time on a calendar
                $output .= "\r\nSTATUS:CONFIRMED";
                $state = Text::_("COM_RENTALOTPLUS_BOOKED");
                break;
            case STATE_PROVISIONAL:
                $output .= "\r\nTRANSP:TRANSPARENT";  // does not block out time
                $output .= "\r\nSTATUS:TENTATIVE";
                $state = Text::_("COM_RENTALOTPLUS_PROVISIONAL");
                break;
            case STATE_INACTIVE:
                $output .= "\r\nTRANSP:TRANSPARENT";
                $output .= "\r\nSTATUS:CANCELLED";
                $state = Text::_("COM_RENTALOTPLUS_INACTIVE");
                break;
            case STATE_COMPLETED:
                $output .= "\r\nTRANSP:OPAQUE";
                $output .= "\r\nSTATUS:CONFIRMED";
                $state = Text::_("COM_RENTALOTPLUS_COMPLETED");
                break;
            default:                                // should never happen
                $output .= "\r\nTRANSP:TRANSPARENT";
                $output .= "\r\nSTATUS:TENTATIVE";
                $state = '';
                break;
            }
        switch ($sync_object->name_option)
            {
            case LARP_SYNC_NAME_FULL:
                $client_name = LARP_Util::full_name($booking->salutation, $booking->forenames, $booking->surname);
                break;
            case LARP_SYNC_NAME_INITIALS:
                $client_name = LARP_Util::full_name($booking->salutation, substr($booking->forenames,0,1), substr($booking->surname,0,1));
                break;
            case LARP_SYNC_NAME_REF:
                $client_name = Text::_('COM_RENTALOTPLUS_BOOKING').' '.$booking->booking_ref;
                break;
            }
        $output .= "\r\nSUMMARY:".self::escape($client_name);
        $output .= "\r\nDESCRIPTION:".$state;
        $output .= "\r\nLOCATION:".self::escape($booking->unit_name);
        $output .= "\r\nUID:".$booking->lid."@".$sitename;
        $output .= "\r\nEND:VEVENT";
        }
        
    $output .= "\r\nEND:VCALENDAR\r\n";
                
    return $output;
}

static function ical_export2($sync_object, $booking_list)
{
	$app = Factory::getApplication();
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
        $unit_name = Text::_('COM_RENTALOTPLUS_MULTIPLE_UNITS');

    $output = "BEGIN:VCALENDAR";
    $output .= "\r\nVERSION:2.0";
    $output .= "\r\nPRODID:-//$sitename//Rentalot Plus2//$unit_name";

    foreach ($booking_list as $booking)
        {
        $output .= "\r\nBEGIN:VEVENT";
        $output .= "\r\nDTSTART;TZID=Europe/Berlin:".self::date_yyyymmdd($booking->date_from)."T160000";
        $output .= "\r\nDTEND;TZID=Europe/Berlin:".self::date_yyyymmdd($booking->date_to)."T100000";
        $output .= "\r\nCREATED:".self::date_yyyymmdd($booking->date_booked)."T000000Z";
        $output .= "\r\nDTSTAMP:".date('Ymd')."T".date('His')."Z";    // date/time this iCal file was created
        $output .= "\r\nSEQUENCE:0";
        switch ($booking->state)
            {
            case STATE_BOOKED:
                $output .= "\r\nTRANSP:OPAQUE";       // blocks out time on a calendar
                $output .= "\r\nSTATUS:CONFIRMED";
                $state = Text::_("COM_RENTALOTPLUS_BOOKED");
                break;
            case STATE_PROVISIONAL:
                $output .= "\r\nTRANSP:TRANSPARENT";  // does not block out time
                $output .= "\r\nSTATUS:TENTATIVE";
                $state = Text::_("COM_RENTALOTPLUS_PROVISIONAL");
                break;
            case STATE_INACTIVE:
                $output .= "\r\nTRANSP:TRANSPARENT";
                $output .= "\r\nSTATUS:CANCELLED";
                $state = Text::_("COM_RENTALOTPLUS_INACTIVE");
                break;
            case STATE_COMPLETED:
                $output .= "\r\nTRANSP:OPAQUE";
                $output .= "\r\nSTATUS:CONFIRMED";
                $state = Text::_("COM_RENTALOTPLUS_COMPLETED");
                break;
            default:                                // should never happen
                $output .= "\r\nTRANSP:TRANSPARENT";
                $output .= "\r\nSTATUS:TENTATIVE";
                $state = '';
                break;
            }
        switch ($sync_object->name_option)
            {
            case LARP_SYNC_NAME_FULL:
                $client_name = LARP_Util::full_name($booking->salutation, $booking->forenames, $booking->surname);
                break;
            case LARP_SYNC_NAME_INITIALS:
                $client_name = LARP_Util::full_name($booking->salutation, substr($booking->forenames,0,1), substr($booking->surname,0,1));
                break;
            case LARP_SYNC_NAME_REF:
                $client_name = JText::_('COM_RENTALOTPLUS_BOOKING').' '.$booking->booking_ref;
                break;
            }
        $output .= "\r\nSUMMARY:".self::escape($client_name);
//SP        $output .= "\r\nDESCRIPTION:".$state;
        $output .= "\r\nLOCATION:".self::escape($booking->unit_name);
        $output .= "\r\nUID:".$booking->lid."@".$sitename;
        $output .= "\r\nEND:VEVENT";
        }
        
    $output .= "\r\nEND:VCALENDAR\r\n";
                
    return $output;
}

//-------------------------------------------------------------------------------
// Format a valid date from YYYY-MM-DD to YYYYMMDD
//
static function date_yyyymmdd($input_date)
{
    if (strlen($input_date) < 10)               // protect against missing dates   
        $input_date = date('Y-m-d');
    $output_date = substr($input_date,0,4);
    $output_date .= substr($input_date,5,2);
    $output_date .= substr($input_date,8,2);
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

}
