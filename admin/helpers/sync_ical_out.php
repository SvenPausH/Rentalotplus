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

class LARP_ical_out
{

//-------------------------------------------------------------------------------
// Export bookings in iCal format
// The options of the sync object decide how the export looks:
//   date_option: 0 = whole days (default), 1 = with check-in and check-out time (checkin_time, checkout_time),
//                2 = whole days, day of departure included (end date + 1 day)
//   desc_option: 0 = booking status (default), 1 = text of a template (desc_template_id), 2 = no description
// $booking_model is only needed for desc_option 1
//
static function ical_export($sync_object, $booking_list, $booking_model = null)
{
	$app = Factory::getApplication();
    $sitename = $app->get('sitename');

    $date_option = isset($sync_object->date_option) ? (int) $sync_object->date_option : 0;
    $desc_option = isset($sync_object->desc_option) ? (int) $sync_object->desc_option : 0;
    $checkin = self::time_hhmmss(isset($sync_object->checkin_time) ? $sync_object->checkin_time : '', '160000');
    $checkout = self::time_hhmmss(isset($sync_object->checkout_time) ? $sync_object->checkout_time : '', '100000');
    $timezone = $app->get('offset', 'UTC');

// the text template for the description

    $template_text = '';
    $date_format = '1';
    if (($desc_option == 1) && ($booking_model !== null) && !empty($sync_object->desc_template_id))
        {
        $template_text = self::get_template_text((int) $sync_object->desc_template_id);
        $date_format = LARP_Util::get_config_value('date_format_email');
        if (($date_format === null) || ($date_format === ''))
            $date_format = '1';
        require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/email_helper.php';
        }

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

    $lines = array();
    $lines[] = "BEGIN:VCALENDAR";
    $lines[] = "VERSION:2.0";
    $lines[] = "PRODID:-//$sitename//Rentalot Plus//$unit_name";

    foreach ($booking_list as $booking)
        {
        $lines[] = "BEGIN:VEVENT";
        if ($date_option == 1)
            {
            $lines[] = "DTSTART;TZID=$timezone:".self::date_yyyymmdd($booking->date_from)."T".$checkin;
            $lines[] = "DTEND;TZID=$timezone:".self::date_yyyymmdd($booking->date_to)."T".$checkout;
            }
        else
            {
            $lines[] = "DTSTART;VALUE=DATE:".self::date_yyyymmdd($booking->date_from);
            $date_to = $booking->date_to;
            if ($date_option == 2)                                  // day of departure included: the event ends one day later
                $date_to = date('Y-m-d', strtotime('+1 day', strtotime(substr($date_to, 0, 10))));
            $lines[] = "DTEND;VALUE=DATE:".self::date_yyyymmdd($date_to);
            }
        $lines[] = "CREATED:".self::date_yyyymmdd($booking->date_booked)."T000000Z";
        $lines[] = "DTSTAMP:".date('Ymd')."T".date('His')."Z";    // date/time this iCal file was created
        $lines[] = "SEQUENCE:0";
        switch ($booking->state)
            {
            case STATE_BOOKED:
            case STATE_BLOCKED:                     // a blocked day looks like a booking
                $lines[] = "TRANSP:OPAQUE";         // blocks out time on a calendar
                $lines[] = "STATUS:CONFIRMED";
                $state = Text::_(($booking->state == STATE_BLOCKED) ? "COM_RENTALOTPLUS_BLOCKED" : "COM_RENTALOTPLUS_BOOKED");
                break;
            case STATE_PROVISIONAL:
                $lines[] = "TRANSP:TRANSPARENT";    // does not block out time
                $lines[] = "STATUS:TENTATIVE";
                $state = Text::_("COM_RENTALOTPLUS_PROVISIONAL");
                break;
            case STATE_INACTIVE:
                $lines[] = "TRANSP:TRANSPARENT";
                $lines[] = "STATUS:CANCELLED";
                $state = Text::_("COM_RENTALOTPLUS_INACTIVE");
                break;
            case STATE_COMPLETED:
                $lines[] = "TRANSP:OPAQUE";
                $lines[] = "STATUS:CONFIRMED";
                $state = Text::_("COM_RENTALOTPLUS_COMPLETED");
                break;
            default:                                // should never happen
                $lines[] = "TRANSP:TRANSPARENT";
                $lines[] = "STATUS:TENTATIVE";
                $state = '';
                break;
            }

        if ($booking->state == STATE_BLOCKED)       // no guest: do not show a name
            $client_name = $state;
        else
            switch ($sync_object->name_option)
                {
                case LARP_SYNC_NAME_INITIALS:
                    $client_name = LARP_Util::full_name($booking->salutation, substr($booking->forenames,0,1), substr($booking->surname,0,1));
                    break;
                case LARP_SYNC_NAME_REF:
                    $client_name = Text::_('COM_RENTALOTPLUS_BOOKING').' '.$booking->booking_ref;
                    break;
                case LARP_SYNC_NAME_FULL:
                default:
                    $client_name = LARP_Util::full_name($booking->salutation, $booking->forenames, $booking->surname);
                    break;
                }
        $lines[] = "SUMMARY:".self::escape($client_name);

        switch ($desc_option)
            {
            case 2:                                 // no description
                break;
            case 1:                                 // text of the template, filled in for this booking
                $description = '';
                if ($template_text !== '')
                    {
                    $booking_data = $booking_model->getOneEmail($booking->id);
                    if ($booking_data !== false)
                        $description = self::html_to_text(LARP_email::email_merge($booking_data, $template_text, $date_format));
                    }
                if ($description !== '')
                    $lines[] = "DESCRIPTION:".self::escape_text($description);
                break;
            default:                                // booking status
                $lines[] = "DESCRIPTION:".$state;
                break;
            }

        $lines[] = "LOCATION:".self::escape($booking->unit_name);
        $lines[] = "UID:".$booking->lid."@".$sitename;
        $lines[] = "END:VEVENT";
        }

    $lines[] = "END:VCALENDAR";

    $output = '';
    foreach ($lines as $line)
        $output .= self::fold($line)."\r\n";
    return $output;
}

//-------------------------------------------------------------------------------
// The text of a text template (Templates menu), or '' if it does not exist
//
static function get_template_text($template_id)
{
    try
        {
        $db = Factory::getDbo();
        $text = $db->setQuery(
            $db->getQuery(true)
                ->select($db->quoteName('value'))
                ->from($db->quoteName('#__rentalot_plus_config'))
                ->where($db->quoteName('id').' = :id')
                ->bind(':id', $template_id, \Joomla\Database\ParameterType::INTEGER)
            )->loadResult();
        }
    catch (\Throwable $e)
        {
        LARP_trace::trace("iCal export: template $template_id could not be read: ".$e->getMessage());
        return '';
        }
    return empty($text) ? '' : $text;
}

//-------------------------------------------------------------------------------
// Turn the HTML of a merged template into plain text with line breaks
//
static function html_to_text($html)
{
    $text = preg_replace('#<br\s*/?>#i', "\n", $html);
    $text = preg_replace('#</(p|div|tr|li|h[1-6]|table)>#i', "\n", $text);
    $text = preg_replace('#</t[dh]>#i', ' ', $text);
    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = str_replace("\xC2\xA0", ' ', $text);                    // no-break space
    $lines = array();
    foreach (preg_split('/\r\n|\r|\n/', $text) as $line)
        {
        $line = trim(preg_replace('/[ \t]+/', ' ', $line));
        if ($line !== '')
            $lines[] = $line;
        }
    return implode("\n", $lines);
}

//-------------------------------------------------------------------------------
// HH:MM -> HHMMSS for a time in an iCal date-time; a default if the value is not valid
//
static function time_hhmmss($value, $default)
{
    if (preg_match('/^([01][0-9]|2[0-3]):([0-5][0-9])$/', trim((string) $value), $m))
        return $m[1].$m[2].'00';
    return $default;
}

//-------------------------------------------------------------------------------
// Fold a content line to 75 octets as RFC 5545 requires (a continuation line starts with a blank)
//
static function fold($line)
{
    if (strlen($line) <= 75)
        return $line;
    $folded = '';
    $current = '';
    $limit = 75;
    foreach (preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY) as $char)
        {
        if (strlen($current) + strlen($char) > $limit)
            {
            $folded .= $current."\r\n ";
            $current = '';
            $limit = 74;
            }
        $current .= $char;
        }
    return $folded.$current;
}

//-------------------------------------------------------------------------------
// Escape a text value that may have several lines (DESCRIPTION)
//
static function escape_text($text)
{
    $text = str_replace('\\', '\\\\', $text);
    $text = str_replace(array(';', ','), array('\\;', '\\,'), $text);
    return str_replace(array("\r\n", "\r", "\n"), '\\n', $text);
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
