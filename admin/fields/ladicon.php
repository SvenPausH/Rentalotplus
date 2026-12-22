<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 13 March 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Form\Field\TextField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/common_helper.php';
require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/admin_helper.php';

class JFormFieldLadIcon extends TextField
{
protected $type = 'ladicon';

protected function getInput()
{
	$fp_link = 'index.php?tmpl=component&option=com_rentalotplus&task=fp_picker&mode=image'.
        '&dir=media/com_rentalotplus/iconsets&return_field='.$this->name.'&return_icon_field=icon_img';
    $fp_button = LARP_admin::lad_modal(Text::_('COM_RENTALOTPLUS_SELECT'), $fp_link);
    if (empty($this->value))     // the img tag must be here so that the Javascript can populate it
        $img = '<img id="icon_img" src="'.Uri::root(true).'/'.'blank.png" width="65" alt="" style="margin-left:20px">';
    else
        $img = '<img id="icon_img" src="'.Uri::root(true).'/'.$this->value.'" width="65" alt="" style="margin-left:20px">';
	$input = parent::getInput();
    return $input.$fp_button.$img;
}

}