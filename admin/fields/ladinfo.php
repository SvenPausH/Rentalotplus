<?php
/********************************************************************
Product		: Multiple Products
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Form\FormField;

class JFormFieldLadInfo extends FormField
{
protected $type = 'ladinfo';

protected function getInput()
{
    if (empty($this->class))
        $class = ' class="form-control lad-info-field"';
    else
        $class = ' class="form-control lad-info-field '.$this->class.'"';
        
    return '<div'.$class.'>'.$this->value.'</div>';
}

}