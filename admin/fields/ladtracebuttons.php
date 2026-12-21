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
use Joomla\CMS\Uri\Uri;

class JFormFieldLadTraceButtons extends FormField
{
protected $type = 'ladtracebuttons';

protected function getInput()
{    
	$component = $this->element['component'];
    $controls = ' <button type="button" class="btn btn-primary ladj-click-submit" data-task="trace_on">On</button>';
    $controls .= ' <button type="button" class="btn btn-primary ladj-click-submit" data-task="trace_off">Off</button>';
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/trace_helper.php';
	if (($component == 'com_rentalotplus') && LARP_trace::tracing())		// random file name, see trace_helper.php
		$controls .= ' <span><a href="'.LARP_trace::file_url().'" target="_blank"> Trace File</a></span>';
	elseif (($component != 'com_rentalotplus') && file_exists(JPATH_ROOT.'/components/'.$component.'/trace.txt'))
		$controls .= ' <span><a href="'.Uri::root().'components/'.$component.'/trace.txt'.'" target="_blank"> Trace File</a></span>';
	else
		$controls .= ' <span>Tracing is currently OFF</span>';
    return $controls;
}

}