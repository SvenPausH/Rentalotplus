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
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/common_helper.php';

class JFormFieldladdateinputtypes extends ListField
{
protected $type = 'laddateinputtypes';

protected function getOptions()
{
	$options[] = HTMLHelper::_('select.option', LARP_DATES_ARRIVE_DEPART, Text::_('COM_RENTALOTPLUS_ARRIVAL').' & '.Text::_('COM_RENTALOTPLUS_DEPARTURE'));	
	$options[] = HTMLHelper::_('select.option', LARP_DATES_CHECKIN_CHECKOUT, Text::_('COM_RENTALOTPLUS_CHECKIN').' & '.Text::_('COM_RENTALOTPLUS_CHECKOUT'));	
	$options[] = HTMLHelper::_('select.option', LARP_DATES_COLLECT_RETURN, Text::_('COM_RENTALOTPLUS_COLLECT').' & '.Text::_('COM_RENTALOTPLUS_RETURN'));	
	$options[] = HTMLHelper::_('select.option', LARP_DATES_ARRIVE_NUM_NIGHTS, Text::_('COM_RENTALOTPLUS_ARRIVAL').' & '.Text::_('COM_RENTALOTPLUS_NUMBER_OF_NIGHTS'));	
	$options[] = HTMLHelper::_('select.option', LARP_DATES_CHECKIN_NUM_NIGHTS, Text::_('COM_RENTALOTPLUS_CHECKIN').' & '.Text::_('COM_RENTALOTPLUS_NUMBER_OF_NIGHTS'));	
	$options[] = HTMLHelper::_('select.option', LARP_DATES_COLLECT_NUM_NIGHTS, Text::_('COM_RENTALOTPLUS_COLLECT').' & '.Text::_('COM_RENTALOTPLUS_NUMBER_OF_NIGHTS'));	
	return $options;
}

}