<?php
/********************************************************************
Product		: Multiple
Date        : 7 January 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\Language\Text;

class JFormFieldLadPayageLayout extends ListField
{
protected $type = 'ladpayagelayout';

protected function getOptions()
{
    if (!file_exists(JPATH_ADMINISTRATOR.'/components/com_payage/api.php'))
		return array(0 => Text::_('JNONE'));
	require_once JPATH_ADMINISTRATOR.'/components/com_payage/api.php';
	return PayageApi::get_layouts();
}

}