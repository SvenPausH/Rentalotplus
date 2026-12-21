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
use Joomla\CMS\HTML\HTMLHelper;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/common_helper.php';

class JFormFieldLadextrapricetypes extends ListField
{
protected $type = 'ladextrapricetypes';

protected function getOptions()
{
	$extra_price_types = LARP_Util::extra_price_types();
		
	$options = array();
	foreach ($extra_price_types as $id => $item)
		$options[] = HTMLHelper::_('select.option', $id, $item);
	return $options;
}

}