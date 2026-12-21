<?php
/********************************************************************
Product    : Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence    : GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\Factory;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/common_helper.php';

class JFormFieldladuserlist extends ListField
{
protected $type = 'laduserlist';

protected function getOptions()
{
	$db	= Factory::getDBO();
	$query = "SELECT `value` FROM `#__rentalot_plus_config` where `name` = 'udf_list_list'";
	$db->setQuery($query);
	$list_list = $db->loadResult();
	$list_list = str_replace(array("\r","\n"),'',$list_list);
	$list_array = explode(",",$list_list);
	return $list_array;
}

}