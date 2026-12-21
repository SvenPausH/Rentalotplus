<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 19 August 2024
Copyright	: Les Arbres Design 2009-2024, modifications by Sven
Contact		: https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;

if (!Factory::getApplication()->getIdentity()->authorise('core.manage', 'com_rentalotplus'))
    {
	$app = Factory::getApplication();
    $app->enqueueMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');
	return;
    }
	
require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/common_helper.php';
require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/db_helper.php';
require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/trace_helper.php';
require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/admin_helper.php';
require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/notifier.php';

LARP_notifier::notify_check();

// load our css and js

$document = Factory::getDocument();
$document->addStyleSheet(LARP_ADMIN_ASSETS_URL.'com_rentalotplus_j4.css?'.filemtime(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/assets/com_rentalotplus_j4.css'));

HTMLHelper::_('jquery.framework');
$document->addScript(LARP_ADMIN_ASSETS_URL.'com_rentalotplus.js?'.filemtime(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/assets/com_rentalotplus.js'));	// new version after every change, like the css
$document->addScriptOptions('rp_base', Uri::root(true));

// if we have the time_zone setting, set it 

$time_zone = LARP_Util::get_config_value('time_zone');
if (!empty($time_zone))
    {
    LARP_trace::trace("Setting time zone to ".$time_zone);
    date_default_timezone_set($time_zone);
    }

$jinput = Factory::getApplication()->input;
$task = $jinput->get('task','', 'string');

if ($task == 'hc')
    {
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/notifier.php';
	$notifier = new LARP_notifier;
    $notifier->hourly_check();
    return;
    }

if ($task == 'fp_picker')
    {
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/file_picker.php';
	LA_file_pick::file_picker();
    return;
    }

$controller_name = $jinput->get('controller','booking', 'string');
if (!preg_match('/^[a-z0-9_]+$/i', $controller_name) || !is_file(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/controllers/'.$controller_name.'controller.php'))
    $controller_name = 'booking';			// only plain names of existing controller files, no paths

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/controllers/'.$controller_name.'controller.php';

$classname = 'RentalotplusController'.$controller_name;
$controller = new $classname();
$larp_time_start = microtime(true);
$controller->execute($task);
$larp_time_task = microtime(true);
$larp_cache = LARP_Util::refresh_calendar_cache_after($controller_name, $task);	// bookings or prices may have changed: update the schedule
if ($larp_cache == 'background')
	LARP_trace::trace(sprintf("Timing %s/%s: task %.2f s, calendar cache follows in the background", $controller_name, $task,
		$larp_time_task - $larp_time_start));
else
	LARP_trace::trace(sprintf("Timing %s/%s: task %.2f s, calendar cache %.2f s", $controller_name, $task,
		$larp_time_task - $larp_time_start, microtime(true) - $larp_time_task));
$controller->redirect();
