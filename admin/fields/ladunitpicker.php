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
use Joomla\CMS\Language\Text;

class JFormFieldLadUnitPicker extends FormField
{
protected $type = 'ladunitpicker';

protected function getInput()
{
    Text::script('COM_RENTALOTPLUS_ALL_UNITS');
	$up_link = 'index.php?tmpl=component&option=com_rentalotplus&controller=unit&task=up_picker&id_list='.$this->value.'&field='.$this->name;
    $up_button = LARP_admin::lad_modal(Text::_('COM_RENTALOTPLUS_SELECT'), $up_link);

    if (empty($this->value))
        $unit_list = '<span style="margin-left:20px">'.Text::_('COM_RENTALOTPLUS_ALL_UNITS').'</span>';
    else
        $unit_list = '<span style="margin-left:20px">'.$this->value.'</span>';

	$input = '<input type="hidden" name="'.$this->name.'" id="'.$this->name.'" value="'.$this->value.'">';
    return $up_button.$unit_list.$input;
}

}