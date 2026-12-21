<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 19 August 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
This JForm field type is used in Rentalot Plus front end menu items
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\Language\Text;
require_once JPATH_SITE.'/administrator/components/com_rentalotplus/helpers/common_helper.php';
require_once JPATH_SITE.'/administrator/components/com_rentalotplus/helpers/db_helper.php';
require_once JPATH_SITE.'/administrator/components/com_rentalotplus/helpers/admin_helper.php';
require_once JPATH_SITE.'/administrator/components/com_rentalotplus/helpers/trace_helper.php';
require_once JPATH_SITE.'/administrator/components/com_rentalotplus/models/unit.php';

class JFormFieldLadUnit extends ListField
{
protected $type = 'ladunit';

protected function getOptions()
{
	$options = parent::getOptions();
	$unit_model = new RentalotplusModelUnit;
	$units = $unit_model->getUnitArray();
	foreach ($options as $option)
		{
		$value = $option->value;
		$units[$value] = $option->text;
		}	
	ksort($units);
LARP_trace::trace("LadUnit selection array: ".print_r($units,true));
    return $units;
}

}