<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 16 April 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;

// Pull in the helper files

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/common_helper.php';
require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/db_helper.php';
require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/view_helper.php';
require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/trace_helper.php';
require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/notifier.php';
LARP_notifier::notify_check();
LARP_trace::trace_entry_point(true);

// If this is the Ajax call requesting the notifier, run it here because the notifier doesn't need the CSS and Javascript

$jinput     = Factory::getApplication()->input;
$controller = $jinput->get('controller','', 'STRING');
$task       = $jinput->get('task','', 'STRING');
$view       = $jinput->get('view','', 'STRING');
$format     = $jinput->get('format','', 'STRING');

// if we have the time_zone setting, set it 

$time_zone = LARP_Util::get_config_value('time_zone');
if (!empty($time_zone))
    {
    LARP_trace::trace("Setting time zone to ".$time_zone);
    date_default_timezone_set($time_zone);
    }

if ($task == 'hc')
    {
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/notifier.php';
	$notifier = new LARP_notifier;
    $notifier->hourly_check();
    return;
    }

// CardDAV address book (read-only). Has its own login, so it comes before the site_access check
// and before CSS, Javascript and the user context, which a CardDAV client doesn't need

if (rtrim($task, '/') == 'carddav')			// some clients (e.g. Fritzbox) append a slash to the URL
    {
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/carddav_server.php';
    $carddav = new LARP_carddav_server;
    $carddav->handle();
    Factory::getApplication()->close();
    }

// if this is a synchronisation file request, route it to the booking controller

$syncid = $jinput->get('syncid', 0, 'int');
if ($syncid != 0)
	{
	$controller = 'booking';
	$task = 'sync_out';
	}

// if site_access is set to 1 (registered only), check if the user is logged in

$site_access = LARP_Util::get_config_value('site_access');
if ($site_access)
	{
	$user = LARP_Util::getUser();
	if ($user->guest)
		{
		echo Text::_('JERROR_ALERTNOAUTHOR');		// not logged in
		return;
		}
	}

// 'unit' is a special url variable that routes us to the full details for a specific unit

$unit_var = $jinput->get('unit', 0, 'int');
if ($unit_var != 0)
	{
	$controller = 'usearch';
	$task = 'showmore';
	}
	
if ($controller == '')
	{
	switch ($task)
		{
		case 'payment_return':			// still supported in case there is no postpay menu item
			$controller = 'payment';
			break;
		case 'pay_online';      		// the old task, still supported so that old links still work
		case 'my_booking';      		// new links use this task
			$controller = 'booking';
			break;
		}
	}

if ($controller == '')
	{
	switch ($view)
		{
		case 'enquiry':
			$controller = 'enquiry';
			break;
		case 'check':
			$controller = 'check';
			break;
		case 'usearch':
			$controller = 'usearch';
			break;
		case 'daily':
		case 'classic':
		case 'block':
			$controller = $jinput->get('controller','classic', 'STRING');
			break;
		case 'book':
			$controller = 'booking';
			$task = 'book1';
			break;
		case 'postpay':
			$controller = 'payment';
			$task = 'payment_return';
			break;
		case 'mybooking':
			$controller = 'booking';
			$task = 'my_booking';
			break;
		case 'schedule':
			$controller = 'display';
			$task = 'schedule';
			break;
		}
	}
LARP_trace::trace("controller=$controller, view=$view, task=$task, unit_var=$unit_var, syncid=$syncid, format=$format");
if (!in_array($controller, array('enquiry','check','usearch','booking','payment','classic','display')))
	{
	LARP_trace::trace("Invalid controller [$controller], redirecting to home page");
	$app = Factory::getApplication();
	$app->redirect(Uri::root());
	}

// we use a common language file stored in the back end so must load it explicitly

LARP_Util::load_language(''); // load the default language  

// load our CSS and Javascript, etc (but not for Ajax or sync requests)

if ($format != 'raw')
	LARP_view::load_assets();

// if the post date includes a unit_id, currency, or dates, update the user's context in the session
// if the database is not working, exit - the error has already been echoed

$context = LARP_Util::update_context_from_inputs();
if ($context === false)
	return;
LARP_trace::trace('User context at component entry: '.print_r($context,true));

// pass control to relevant controller

$classname = 'RentalotplusController'.$controller;
require_once JPATH_SITE.'/components/com_rentalotplus/controllers/'.$controller.'controller.php';
$controller = new $classname();
LARP_trace::trace("Component entry point calling $classname($task)");
$controller->execute($task);
$controller->redirect();