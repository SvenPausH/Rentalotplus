<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 19 August 2024
Copyright   : Sven (fork of original by Chris)
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;

class LARP_Env_check
{
var $_ini_error_line;
var $_ini_error_string;
var $_ini_error_file;

// -------------------------------------------------------------------------------
// Check for various environmental issues that might cause trouble
// - all of these issues have cropped up multiple times
//
function environment_check($config_model, $config_data, $caller)
{
    $warnings = array();
	$errors = array();
   	$app = Factory::getApplication();

// Check that the Joomla version is compatible

    if (defined('JVERSION'))         // JVERSION did not exist before Joomla 2.5
        $joomla_version = JVERSION;
    else
        $joomla_version = '1.x';
	if (version_compare($joomla_version,"4.0","<"))
        $errors[] = "This version of Rentalot Plus requires at least Joomla 4.0. Your version is $joomla_version";
	if (substr($joomla_version,0,1) > "5")
        $warnings[] = "This version of Rentalot Plus has not been tested on this version of Joomla";

// Check if the tmp directory is writeable

	$tmp_dir = $app->get('tmp_path');
	if (!is_writable($tmp_dir))
		$errors[] = Text::_('COM_RENTALOTPLUS_TMP_DIR_UNWRITEABLE');
        
// Check if the tmp directory is absolute (if relative it points to a different directory in the front and back ends)

    if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN')
        $regex = '~^\/|^\\\\|[A-Za-z]:\/|[A-Za-z]:\\\~';
    else
        $regex = '~^\/~';
	if (preg_match($regex, $tmp_dir) == 0)
		$errors[] = Text::_('COM_RENTALOTPLUS_TMP_DIR_NOT_ABSOLUTE');

// check that the document directory is writeable

    if (!empty($config_data->sb_document_dir))
        {
    	$sb_document_dir = str_replace('%SITE_ROOT%', JPATH_ROOT, $config_data->sb_document_dir);
        if (!is_writeable($sb_document_dir))
            $errors[] = Text::_('COM_RENTALOTPLUS_BOOKING_DOC_DIR').': '.Text::_('COM_RENTALOTPLUS_FOLDER_NOT_WRITEABLE').' ('.$sb_document_dir.')';
        }
        
// check Global config mail settings are populated

	$mailfrom = $app->get('mailfrom');
	$fromname = $app->get('fromname');
    if ((empty($mailfrom)) or (empty($fromname)))
		$warnings[] = Text::_('COM_RENTALOTPLUS_BAD_MAIL_SETTINGS');
        
// check Emailing is enabled

    $mailonline = $app->get('mailonline');
    if (!$mailonline)
		$warnings[] = Text::_('COM_RENTALOTPLUS_MAIL_DISABLED');
        
// check that the admin email address is populated

	if (empty($config_data->email_to))
		$warnings[] = Text::_('COM_RENTALOTPLUS_SET_ADMIN_EMAIL_ADDRESS');	      

// check that the base currency has been set

	$code = $config_model->ladb_loadResult("SELECT `code` FROM `#__rentalot_plus_currencies` where `base_currency` = 1");
    if ($code === false)
        $errors[] = "There is a problem with the base currency, please re-install Rentalot Plus";
    if ($code == 'XXX')
        $warnings[] = Text::_('COM_RENTALOTPLUS_SET_BASE_CURRENCY');

// we don't support the Hathor template

	$template = Factory::getApplication()->getTemplate();
    if ($template == 'hathor')
		$warnings[] = Text::_('COM_RENTALOTPLUS_HATHOR');
        
// The TM Wrapper plugin that comes wth Template Monster templates causes lots of problems

	if (file_exists(JPATH_ROOT.'/plugins/system/tmwrapper'))
    	if (PluginHelper::isEnabled('system', 'tmwrapper'))
    		$errors[] = Text::_('COM_RENTALOTPLUS_TMWRAPPER');

// caching can cause trouble with context switching and the traditional captcha

	$caching = $app->get('caching');	
	if ($caching != 0)
		$warnings[] = Text::_('COM_RENTALOTPLUS_ENV_CACHE1');
		
	if (PluginHelper::isEnabled('system', 'cache'))
		$warnings[] = Text::_('COM_RENTALOTPLUS_ENV_CACHE2');

// do we have a transaction ID? (only show this once per install)

	if (!file_exists(JPATH_ROOT.'/administrator/components/com_rentalotplus/tid_notice.txt'))
        {
        $purchase_id = $config_model->get_tid();         // do we have a transaction ID?
        if (empty($purchase_id))
            {
            $warnings[] = Text::_('COM_RENTALOTPLUS_PURCHASE_ID_CONFIG');
		    @file_put_contents(JPATH_ROOT.'/administrator/components/com_rentalotplus/tid_notice.txt', 'y');
            }
        }
        
// if this is a multi-language site, make sure the Joomla Language Plugin is enabled

    $published_languages = LARP_Util::get_site_languages();
    if ((count($published_languages) > 1) && !PluginHelper::isEnabled('system', 'languagefilter'))
		$errors[] = Text::_('COM_RENTALOTPLUS_MULTILANG_ERROR1');

// The Admin Tools extension can modify the .htaccess file in ways that break the front end

    if ($caller == 'about')
        {
        $htaccess = @file_get_contents(JPATH_SITE.'/.htaccess');
        if (!empty($htaccess))
            if (strstr($htaccess, "Admin Tools"))
                $warnings[] = "Your .htaccess file has been modified by Admin Tools, which can cause problems with the front end of Rentalot Plus.<br>If you experience any issues, please remove the Admin Tools modifications from your .htaccess file.";
        }

// check all language files for parse errors

    if ($caller == 'about')
        {
        $dirs = glob(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/language/*',GLOB_ONLYDIR);
        foreach ($dirs as $dir)
            {
            $files = glob($dir.'/*.ini');
            foreach ($files as $file)
            if (!$this->parseIniFile($file))
                {
                $ini_error = "Language file has formatting errors: ".str_replace(JPATH_SITE,'',$file);
                if (!empty($this->_ini_error_string))
                    $ini_error .= '<br> - '.$this->_ini_error_string;
                $errors[] = $ini_error;
                $this->_ini_error_string = '';
                }
            }
        }

// show any errors or warnings

	if (!empty($warnings))
		$app->enqueueMessage(implode('<br>',$warnings), 'notice');
        
	if (!empty($errors))
        $app->enqueueMessage(implode('<br>',$errors), 'error');        
}

// -------------------------------------------------------------------------------
// Check that a language file will work in Joomla
//
function parseIniFile($filename)
{
    if (!is_file($filename))
        return false;
    $contents = file_get_contents($filename);
    $contents = str_replace('_QQ_', '"\""', $contents);
    set_error_handler(array($this, 'handle_ini_error'));
    $strings  = @parse_ini_string($contents);
    if ($strings === false)
        return false;           // $this->_ini_error should contain an error
    unset($strings);
    return true;
}

function handle_ini_error($errno, $errstr, $errfile, $errline)
{
    $this->_ini_error_line = $errline;
    $this->_ini_error_string = $errstr;
    $this->_ini_error_file = $errfile;
}

}