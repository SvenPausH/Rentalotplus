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
use Joomla\CMS\Language\Text;

class JFormFieldLadButton extends FormField
{
protected $type = 'ladbutton';

protected function getInput()
{    
    $task = '';
    if (!empty($this->element['task']))
        $task = ' data-task="'.$this->element['task'].'"';
    $class = 'ladj-click-submit';        
    if (!empty($this->element['class']))
        $class .= ' '.$this->element['class'].'"';
    $class = ' class="'.$class.'"';
    $text = '';        
    if (!empty($this->element['text']))
        $text = Text::_($this->element['text']);
    $button = '<button type="button"'.$class.$task.'>'.$text.'</button>';    
    return $button;
}

}