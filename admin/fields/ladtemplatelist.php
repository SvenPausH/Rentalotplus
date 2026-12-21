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
require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/config.php';

class JFormFieldLadTemplateList extends ListField
{
protected $type = 'ladtemplatelist';

protected function getOptions()
{
	$config_model = new RentalotplusModelConfig;
	$categories = (string) $this->element['categories'];
	$templates = $config_model->getTemplateArray($categories);
	$options = parent::getOptions();			// include any options specified on the field definition
	foreach ($templates as $id => $item)
		$options[] = HTMLHelper::_('select.option', $id, $item);
	return $options;
}

}