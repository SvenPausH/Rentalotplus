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
use Joomla\CMS\Uri\Uri;

class JFormFieldLadheading extends FormField
{
protected $type = 'ladheading';

protected function getLabel()
{
    $html = '';
    if (!empty($this->element['title']))
        $html .= '<h3>'.Text::_($this->element['title']).'</h3>';
    if (!empty($this->element['image']))       
        $html .=  '<img src="'.Uri::root(true).$this->element['image'].'" alt="">';
    if (!empty($this->element['label']))
        $html .= Text::_($this->element['label']);
    return $html;
}

protected function getInput()
{
    $html = '';
    $line_height = '';
    if (!empty($this->element['image']) && (!empty($this->element['desc'])))
        {
        $image_size = @getimagesize(JPATH_ROOT.$this->element['image']);
        if ($image_size === false)
            $line_height = '';      // image missing
        else
            $line_height = 'line-height:'.($image_size[1] + 8).'px';
        }

    if (!empty($this->element['link']))
        $html .= ' <a href="'.$this->element['link'].'" target="_blank">';

    if (!empty($this->element['desc']))
        $html .= '<span style="'.$line_height.'">'.Text::_($this->element['desc']).'</span>';

    if (!empty($this->element['link']))
        $html .= '</a>';

    return $html;
}

}