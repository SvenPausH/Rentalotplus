<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 7 May 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Installer\Installer;
use Joomla\CMS\Language\LanguageHelper;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Uri\Uri;
use Joomla\Registry\Registry;

define("LARP_TRACE_DIR",       JPATH_ROOT.'/components/com_rentalotplus/');	// the trace file is trace_<random>.txt in here
define("LARP_MAX_TRACE_SIZE",  3000000);		// maximum trace file size (about 3Mb)
define("LARP_MAX_TRACE_AGE",   21600);		// maximum trace file age in seconds (6 hours)
define("LARP_UTF8_HEADER",     "\xEF"."\xBB"."\xBF");	// UTF8 file header

class LARP_trace
{
// The trace file has a random name (trace_<32 hex characters>.txt), created when tracing is switched on.
// It is in a public folder, so the random name stops anyone from guessing its address.
private static $file_path = null;

//-------------------------------------------------------------------------------
// The path of the current trace file, '' if tracing is off
//
static function file_path()
{
	if (self::$file_path === null)
		{
		$files = @glob(LARP_TRACE_DIR.'trace_*.txt');
		self::$file_path = empty($files) ? '' : $files[0];
		}
	return self::$file_path;
}

//-------------------------------------------------------------------------------
// The URL of the current trace file, '' if tracing is off
//
static function file_url()
{
	$path = self::file_path();
	if ($path == '')
		return '';
	return Uri::root().'components/com_rentalotplus/'.basename($path);
}

//-------------------------------------------------------------------------------
// Write an entry to the trace file
// Tracing is ON if the trace file exists
//
static function trace($data)
{
	$path = self::file_path();
	if (($path == '') || @!file_exists($path))
		return;
	if (@filesize($path) > LARP_MAX_TRACE_SIZE)
		{
		@unlink($path);
		@file_put_contents($path, LARP_UTF8_HEADER.date("d/m/y H:i").' New trace file created'."\n");
		}
	@file_put_contents($path, $data."\n",FILE_APPEND);
}

//-------------------------------------------------------------------------------
// Start a new trace file
//
static function init_trace($config_model, $currency_model)
{
	self::delete_trace_file();
	self::$file_path = LARP_TRACE_DIR.'trace_'.bin2hex(random_bytes(16)).'.txt';
	@file_put_contents(self::$file_path, LARP_UTF8_HEADER.date("d/m/y H:i").' Tracing Initialised'."\n");
	
	$db = Factory::getDBO();
	$db->setQuery("SELECT version()");
	$db_version = $db->loadResult();
	
	$db->setQuery("SHOW VARIABLES LIKE 'system_time_zone'");
	$db_result = $db->loadObject();
	$db_system_time_zone = $db_result->Value;;

	$db->setQuery("SHOW VARIABLES LIKE 'time_zone'");
	$db_result = $db->loadObject();
	$db_time_zone = $db_result->Value;;

	$db->setQuery("SELECT TIMEDIFF(NOW(),UTC_TIMESTAMP)");
	$db_time_offset = $db->loadResult();

	$db->setQuery("SHOW VARIABLES LIKE 'character_set_%'");
	$rows = $db->loadObjectList();
	$charset_info = '';
	foreach ($rows as $row)
		$charset_info .= '    '.$row->Variable_name.' = '.$row->Value."\n";
	
	$model = new LARP_model;
	$result = $model->ladb_lockTable('#__rentalot_plus_bookings');
	if ($result === false)
		$db_locking = $model->ladb_error_text;
	else
		$db_locking = 'Ok';
	$model->ladb_unlock();
	
	$locale = setlocale(LC_ALL,0);
	$locale_string = print_r($locale, true);
	$langObj = Factory::getLanguage();
	$language = $langObj->get('tag');
	$php_version = phpversion();
	$php_time_zone = date_default_timezone_get();
	$app = Factory::getApplication();
	$live_site = $app->get('live_site');
	$xml_array = Installer::parseXMLInstallFile(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/rentalotplus.xml');
	$component_version = $xml_array['version'];

	self::trace(LARP_COMPONENT_NAME.' version: '.$component_version, true);
	self::trace("PHP version          : ".$php_version, true);
	self::trace("PHP Locale           : ".$locale_string);
	self::trace("PHP Timezone         : ".$php_time_zone);
	self::trace("MySql version        : ".$db_version);
	self::trace("MySql System Timezone: ".$db_system_time_zone);
	self::trace("MySql Timezone       : ".$db_time_zone);
	self::trace("MySql Time Offset    : ".$db_time_offset);
	self::trace("MySql Locking        : ".$db_locking);
	self::trace("Server               : ".PHP_OS);
	self::trace("Joomla Version       : ".JVERSION);
	self::trace("Joomla Language      : ".$language);
	self::trace("Session Lifetime     : ".$app->get('lifetime'));
	self::trace("Session Handler      : ".$app->get('session_handler'));
	self::trace("Sef                  : ".self::getSefStatus());
	self::trace("Joomla Mailing       : ".$app->get('mailonline'));
	self::trace("Joomla Mailer        : ".$app->get('mailer'));
	self::trace("Joomla Mail From     : ".$app->get('mailfrom'));
	if (Factory::getApplication()->getIdentity()->authorise('core.admin'))
		self::trace("JPATH_ROOT           : ".JPATH_ROOT);
	self::trace("Uri::root()         : ".Uri::root());
	if ($live_site != '')
		self::trace("live_site            : ".$live_site);
	self::trace("Joomla Caching       : ".$app->get('caching'));
	if (PluginHelper::isEnabled('system', 'cache'))
		self::trace("System Cache Plugin  : Enabled");
	else
		self::trace("System Cache Plugin  : Not enabled");        
	$tmp_dir = $app->get('tmp_path');
	if (is_writable($tmp_dir))
		self::trace("Temp directory is writeable: ".$tmp_dir);
	else
		self::trace("Temp directory is not writeable: ".$tmp_dir);
    $installed_languages = LanguageHelper::getInstalledLanguages(0);
    $keys = array_keys($installed_languages);
    $lang_list = implode(', ',$keys);
	self::trace("Installed languages  : ".$lang_list);    
    $published_languages = LARP_Util::get_site_languages();
    $keys = array_keys($published_languages);
    $lang_list = implode(', ',$keys);
	self::trace("Published languages  : ".$lang_list);
	$default_language = ComponentHelper::getParams('com_languages')->get('site', 'en-GB');
	self::trace("Default site language: ".$default_language);

	if (PluginHelper::isEnabled('system', 'languagefilter'))
		{
		$lang_filter_plugin = PluginHelper::getPlugin('system', 'languagefilter');
		$lang_filter_params = new Registry($lang_filter_plugin->params);
		$remove_default_prefix = $lang_filter_params->get('remove_default_prefix');			
		if ($remove_default_prefix)
			self::trace("Language filter plugin enabled with remove_default_prefix enabled");
		}
	else
		self::trace("Language filter plugin not enabled");
    if (Multilanguage::isEnabled())
		self::trace("Multi-language site  : Yes");
	else
		self::trace("Multi-language site  : No");
	self::trace("Database:\n".$charset_info, false);
	self::trace("Online Booking URL   : ".LARP_Util::get_view_url('book'));
	self::trace("Post Payment URL     : ".LARP_Util::get_view_url('postpay'));

// trace some of the config data

	$config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_SELFBOOK.','.CONFIG_CATEGORY_SCHEDULE.','.CONFIG_CATEGORY_ENQUIRY);
	self::trace("Partial config data: ".print_r($config_data,true));
	$currency_list = $currency_model->getList();
	self::trace("Currencies:");
	foreach ($currency_list as $row)
		self::trace($row->code.', '.$row->base_currency.', '.$row->published.', '.$row->name.', '.$row->symbol.', '.$row->currency_format.', '.$row->latest_rate.', '.$row->adjust_factor.', '.$row->precision.', '.$row->customer_rate);
}

//-------------------------------------------------------------------------------
// Trace an entry point
// Tracing is ON if the trace file exists
//
static function trace_entry_point($front=false)
{
	$path = self::file_path();
	if (($path == '') || @!file_exists($path))
		return;
		
// if the trace file is more than 6 hours old, delete it, which will switch tracing off
//  - we don't want trace to be left on accidentally

	$filetime = @filemtime($path);
	if (time() > ($filetime + LARP_MAX_TRACE_AGE))
		{
		self::delete_trace_file();
		return;
		}
	$date_time = date("d/m/y H:i:s").' ';	
	if ($front)
		self::trace("\n".$date_time.'================================ [Front Entry Point] ================================');
	else
		self::trace("\n".$date_time.'================================ [Admin Entry Point] ================================');
	$input = Factory::getApplication()->input;
	$method = $input->server->getString('REQUEST_METHOD','');
	$ip_address = $input->server->getString('REMOTE_ADDR','');
	$request_uri = $input->server->getString('REQUEST_URI','');  // includes all GET data
	$requested_with = $input->server->getString('HTTP_X_REQUESTED_WITH','');
	if ($requested_with == 'XMLHttpRequest')
		$method .= ' by AJAX';
	self::trace("$method from $ip_address @ $request_uri");
	$langObj = Factory::getLanguage();
	$language = $langObj->get('tag');
	self::trace("Site language is $language");
	if ($front)
		{
		if (!empty($input->server->getString('HTTP_USER_AGENT','')))
			self::trace('HTTP_USER_AGENT: '.$input->server->getString('HTTP_USER_AGENT',''));
		if (!empty($input->server->getString('HTTP_REFERER','')))
			self::trace('HTTP_REFERER: '.$input->server->getString('HTTP_REFERER',''));
		if (!empty($input->server->getString('HTTP_CONTENT_TYPE','')))
			self::trace('HTTP_CONTENT_TYPE: '.$input->server->getString('HTTP_CONTENT_TYPE',''));
		$session = Factory::getApplication()->getSession();
		$session_id = $session->getId();
		self::trace("Joomla session ID: $session_id");
		}
	if (!empty($input->get->getArray()))
		self::trace("Get data: ".print_r($input->get->getArray(),true));
	if (!empty($input->post->getArray()))
		self::trace("Post data: ".print_r($input->post->getArray(),true));
	if (!empty($input->files->getArray()))
		self::trace('File data: '.print_r($input->files->getArray(),true));
	self::trace("Cookie data: ".$input->cookie->get('rp_', null, 'string'));		
}

//-------------------------------------------------------------------------------
// Delete the trace file
//
static function delete_trace_file()
{
	$files = @glob(LARP_TRACE_DIR.'trace*.txt');		// also an old trace.txt from earlier versions
	if (!empty($files))
		foreach ($files as $file)
			@unlink($file);
	self::$file_path = '';
}

//-------------------------------------------------------------------------------
// Return true if tracing is currently active
//
static function tracing()
{
	$path = self::file_path();
	return (($path != '') && @file_exists($path));
}

//-------------------------------------------------------------------------------
// Get the SEF status
//
static function getSefStatus()
{
	$app = Factory::getApplication();
	if ($app->get('sef') == 0)
		return 'No';
	if ($app->get('sef_rewrite') == 0)
		return 'No rewrite';
	if (file_exists(JPATH_SITE.'/.htaccess'))
		return 'Rewrite with .htaccess';
	else
		return 'Rewrite no .htaccess';
}

}