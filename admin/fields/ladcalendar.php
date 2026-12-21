<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Factory;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/date_pickers.php';

class JFormFieldLadCalendar extends FormField
{
protected $type = 'ladcalendar';

protected function getInput()
{
	$db	= Factory::getDBO();
	$query = "SELECT `value` FROM `#__rentalot_plus_config` where `name` = 'admin_date_format_input'";
	$db->setQuery($query);
	$admin_date_format_input = $db->loadResult();
    $admin_formatted_date = LARP_Util::format_date($this->value, $admin_date_format_input);
    $html = LARP_date_picker::make_calendar_field($admin_formatted_date, $this->element['name'], $admin_date_format_input, $this->class);
	return $html;
}

}