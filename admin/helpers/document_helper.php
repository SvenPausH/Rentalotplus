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

class LARP_doc
{
//-------------------------------------------------------------------------------
// Get a list of documents for a specified booking
// Common documents for all bookings begin with an underscore, e.g. "_Terms and Conditions.pdf"
// Files for specific bookings have names like "Bnnn_Some File Name.html" where nnn is the Booking ID
// Files for specific units have names like "Unnn_Some File Name.html" where nnn is the Unit ID
// $sb_document_dir is already resolved
//
static function get_documents($sb_document_dir, $booking_id, $unit_id)
{
    $documents = array();
    if (empty($sb_document_dir))
        return $documents;              // no document directory configured
    $index = 0; 
    $dir = @opendir($sb_document_dir);
    if ($dir === false)
        {
        LARP_trace::trace("ERROR: get_documents could not open the configured document directory: ".$sb_document_dir);
        return $documents;
        }
    while (($file = readdir($dir)) !== false)
        {
        if (($file == '.') or ($file == '..'))
            continue;
        if (!strstr($file,'_'))                                     // must have at least one underscore
            continue;
        $first_char = substr($file,0,1);
        $file_no_extension = pathinfo($file, PATHINFO_FILENAME);
        $after_first = substr($file_no_extension,1);                // the filename without the first character or the extension
        if ($first_char == '_')                                     // this file applies to all bookings
            {
            $index ++;                                      
            $documents[$index]['filename'] = $file;
            $documents[$index]['shortname'] = str_replace('_',' ',$after_first);   // make the "user-friendly" name
            $documents[$index]['datetime'] = filemtime($sb_document_dir.'/'.$file);
            continue;
            }
        if ( ($first_char != 'B') and ($first_char != 'U') )        // if it's not a B or a U, skip it
            continue;
        $number = strstr($after_first, '_', true);                  // the characters before '_' should be a number
        if (!LARP_Util::is_posint($number,false))                   // if not, skip it
            continue;
        if ( ($first_char == 'B') and ($number != $booking_id) )    // is it a Booking specific file for the current booking?
            continue;
        if ( ($first_char == 'U') and ($number != $unit_id) )       // is it a Unit specific file for the current unit?
            continue;
        $index ++;                                      
        $documents[$index]['filename'] = $file;
        $shortname = substr($after_first,strlen($number));          // the filename without the number
        $documents[$index]['shortname'] = str_replace('_',' ',$shortname);   // make the "user-friendly" name
        $documents[$index]['datetime'] = filemtime($sb_document_dir.'/'.$file);
        }
    @closedir($dir);
    return $documents;
}

//-------------------------------------------------------------------------------
// Block direct access to the document directory from the web. We always serve the documents ourselves.
// - only if the directory is part of the website and only contains booking documents. If it contains anything
//   else, e.g. the images directory or the whole site, blocking it would break other things
// Returns false if the directory could be reached from the web and we could not block it
//
static function protect_directory($sb_document_dir)
{
    $dir = realpath($sb_document_dir);
    $root = realpath(JPATH_ROOT);
    if (($dir === false) || ($root === false))
        return true;                                                // nothing there to protect
    if (($dir != $root) && (strpos($dir.DIRECTORY_SEPARATOR, $root.DIRECTORY_SEPARATOR) !== 0))
        return true;                                                // not part of the website
    if (file_exists($dir.'/.htaccess') && ($dir != $root))
        return true;                                                // already done, or the user has his own rules
    foreach (scandir($dir) as $file)
        {
        if (in_array($file, array('.', '..', 'index.html')))
            continue;
        if (is_dir($dir.'/'.$file) || !preg_match('/^(_|[BU]\d+_)/', $file))
            return false;
        }
    if (!file_exists($dir.'/index.html'))
        @file_put_contents($dir.'/index.html', '<!DOCTYPE html><title></title>');
    $rules = "# Rentalot Plus: booking documents must not be opened directly\n"
        ."<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
        ."<IfModule !mod_authz_core.c>\n\tOrder deny,allow\n\tDeny from all\n</IfModule>\n";
    return (@file_put_contents($dir.'/.htaccess', $rules) !== false);
}

//-------------------------------------------------------------------------------
// Validate a filename
//
static function validate_filename($filename, $booking_id)
{
    $first_char = substr($filename,0,1);
    if ($first_char == '_')
        return true;
    if ( ($first_char != 'B') and ($first_char != 'U') )
        return false;
    $after_first = substr($filename,1);                // the filename without the first character or the extension
    $number = strstr($after_first, '_', true);                  // the characters before '_' should be a number
    if (!LARP_Util::is_posint($number,false))
        return false;
    if ( ($first_char == 'B') and ($number != $booking_id) )    // is it a Booking specific file for the current booking?
        return false;
    return true;        
}

//-------------------------------------------------------------------------------
// Make document files from a list of templates
// - this is only used to make "Auto" documents when a booking is created or saved
//
static function make_documents($template_list, $booking_data, $config_data, $log_model)
{
    $booking_id = $booking_data->id;
    LARP_trace::trace("make_documents() for booking $booking_id");
    if ( ($booking_data->state == STATE_COMPLETED) || ($booking_data->state == STATE_INACTIVE) )
        {
        LARP_trace::trace(" - booking is in status ".$booking_data->state." so no need to make documents");
        return;
        }

    if (empty($config_data->sb_document_dir))
        {
        $log_title = Text::_('COM_RENTALOTPLUS_MYDOC_FOLDER_ERROR');
        $log_detail = Text::_('COM_RENTALOTPLUS_MYDOC_FOLDER_EMPTY');
        $log_model->create_new(LARP_LOG_OTHER_ERROR, $log_title, $log_detail);
        return;
        }

	$sb_document_dir = str_replace('%SITE_ROOT%', JPATH_ROOT, $config_data->sb_document_dir);
    if (!is_writeable($sb_document_dir))
        {
        $log_title = Text::_('COM_RENTALOTPLUS_MYDOC_FOLDER_ERROR');
        $log_detail = Text::_('COM_RENTALOTPLUS_FOLDER_NOT_WRITEABLE').': '.$config_data->sb_document_dir;
        $log_model->create_new(LARP_LOG_OTHER_ERROR, $log_title, $log_detail);
        return;
        }

    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/email_helper.php';
    foreach ($template_list as $template)
        {
        LARP_trace::trace("  template: ".$template->name);
        $file_name = 'B'.$booking_id.'_'.$template->name.'.html';
        $file_path = $sb_document_dir.'/'.$file_name;
        if (file_exists($file_path))                    // we don't expect the file to exist ...
            {
            LARP_trace::trace("  document file already exists: ".$file_path);
            if (!file_exists(JPATH_ROOT.'/demo_mode.txt'))
                continue;                               // do not overwrite an existing file, although in demo mode we do
            }
        $file_text = LARP_email::email_merge($booking_data, $template->value, $config_data->date_format_email);
        $ret = @file_put_contents($file_path, $file_text);
        if ($ret === false)
            {
            $error = error_get_last();
            $log_title = Text::_('COM_RENTALOTPLUS_FAILED').' '.$file_name.' - '.$booking_data->unit_name.', '.$booking_data->salutation.' '.$booking_data->surname;
            $log_model->create_new(LARP_LOG_OTHER_ERROR, $log_title, $error['message'].'<br>'.$file_text);
            }
        else
            {
            $log_title = Text::_('COM_RENTALOTPLUS_CREATED').' '.$file_name.' - '.$booking_data->unit_name.', '.$booking_data->salutation.' '.$booking_data->surname;
            $log_model->create_new(LARP_LOG_DOCUMENT_CREATE, $log_title, $file_text);
            }
        }
}

}