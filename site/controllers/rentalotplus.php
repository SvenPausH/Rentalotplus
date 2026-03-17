<?php
/********************************************************************
Product		: Rentalot Plus
Date		: 23 February 2011
Copyright   : Sven (fork of original by Chris)
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

jimport('joomla.application.component.controller');

// Pull in the helper file

require_once JPATH_COMPONENT_ADMINISTRATOR.'/helpers/rentalot_plus_helper.php';
if (file_exists(JPATH_ROOT.'/LA.php'))
	require_once JPATH_ROOT.'/LA.php';

// Which controller?

$controller = JRequest::getVar('controller','');
if ($controller == '')
	{
	$task = JRequest::getVar('task','');
	switch ($task)
		{
		case "mb_return":
			$controller = "payment";
			break;
		case "pp_return":
			$controller = "payment";
			break;
		case "search":
			$controller = "usearch";
			break;
		}
	}

if ($controller == '')
	{
	$view = JRequest::getVar('view','');
	switch ($view)
		{
		case "enquiry":
			$controller = 'enquiry';
			break;
		case "check":
			$controller = 'check';
			break;
		case "usearch":
			$controller = 'usearch';
			break;
		case "daily":
		case "classic":
			$controller = JRequest::getVar('controller','classic');
		}
	}

// if we can't find a controller, redirect to site home
if ($controller == '')
	{
	$app = JFactory::getApplication();
	$app->redirect('');
	}
	
$classname = 'RentalotplusController'.$controller;
require_once JPATH_COMPONENT.'/controllers/'.$controller.'controller.php';

$controller = new $classname();
$task = JRequest::getVar('task');

$controller->execute($task);
$controller->redirect();

?>
