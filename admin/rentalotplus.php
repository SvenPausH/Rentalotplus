<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 19 August 2024
Copyright	: Sven (fork of original by Chris)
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
$document->addScript(LARP_ADMIN_ASSETS_URL.'com_rentalotplus.js?v=2100');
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

$controller = $jinput->get('controller','booking', 'string');

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/controllers/'.$controller.'controller.php';

$classname = 'RentalotplusController'.$controller;
$controller = new $classname();
$controller->execute($task);
$controller->redirect();
