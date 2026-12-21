<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 15 December 2026
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

//-------------------------------------------------------------------------------
// Status of the calendar acceleration (Konfiguration > Allgemein) and the button for the speed test
// - shows only information, nothing is stored (the field name starts with '_')
//
class JFormFieldLadCalCache extends FormField
{
protected $type = 'ladcalcache';

protected function getInput()
{
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/cal_cache_helper.php';
	$status = LARP_cal_cache::status();

	$lines = array();

	if ($status->enabled)
		$lines[] = Text::_('COM_RENTALOTPLUS_CAL_CACHE_STATE_ON');
	else
		$lines[] = Text::_('COM_RENTALOTPLUS_CAL_CACHE_STATE_OFF');

	if ($status->enabled && ($status->procedure === false))
		$lines[] = '<span class="text-danger">'.Text::_('COM_RENTALOTPLUS_CAL_CACHE_PROCEDURE_MISSING').'</span>';

	if ($status->enabled)
		{
		if ($status->event && $status->event_scheduler)
			$lines[] = Text::_('COM_RENTALOTPLUS_CAL_CACHE_EVENT_ON');
		elseif ($status->event)
			$lines[] = Text::_('COM_RENTALOTPLUS_CAL_CACHE_EVENT_SCHEDULER_OFF');
		else
			$lines[] = Text::_('COM_RENTALOTPLUS_CAL_CACHE_NO_EVENT');

		if ($status->last_run == '')
			$last_run = Text::_('COM_RENTALOTPLUS_CAL_CACHE_NEVER');
		else
			$last_run = HTMLHelper::_('date', $status->last_run, 'd.m.Y H:i:s');		// stored as UTC, shown in the user's time zone
		$lines[] = Text::_('COM_RENTALOTPLUS_CAL_CACHE_LAST_RUN').': <strong>'.$last_run.'</strong>';

		if ($status->rows !== null)
			$lines[] = Text::_('COM_RENTALOTPLUS_CAL_CACHE_ROWS').': '.$status->rows;
		}

	$html = '<div class="lad-info-field">'.implode('<br>', $lines).'</div>';
	$html .= '<div style="margin-top:8px"><button type="button" class="ladj-click-submit btn btn-info" data-task="calendar_speedtest">'
		.Text::_('COM_RENTALOTPLUS_CAL_CACHE_SPEEDTEST').'</button></div>';
	return $html;
}

}
