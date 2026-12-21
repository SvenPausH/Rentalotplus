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

class JFormFieldLadHtml extends FormField
{
protected $type = 'ladhtml';

protected function getInput()
{
    $html = '<div>';
	$html .= '<div style="display:inline-block;padding:0 15px 15px 0;width:auto">';
	$html .= '<textarea id="'.$this->element['name'].'" name="'.$this->element['name'].'" rows="15" cols="80" class="ladj-html-preview width-auto">'.htmlspecialchars($this->value, ENT_QUOTES).'</textarea>';
	$html .= '</div>';
    $preview_id = $this->element['name'].'_preview';
    $html .= '<div id="'.$preview_id.'" style="display:inline-block;padding:5px;border:1px solid lightgray;vertical-align:top">';
    $html .= $this->value;
    $html .= '</div>';
    $html .= '</div>';        
    return $html;
}

}