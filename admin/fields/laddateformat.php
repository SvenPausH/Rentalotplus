<?php
/********************************************************************
Product     : Multiple Products
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence     : GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Form\Field\ListField;

class JFormFieldLaddateformat extends ListField
{
protected $type = 'laddateformat';

protected function getOptions()
{
	$options = parent::getOptions();
	$date = date('Y-m-3');
	foreach ($options as $i => &$obj)			// $options is an array of stdClass Object
		$obj->text = LARP_Util::format_date($date, $obj->value);
	return $options;
}

}