<?php
/********************************************************************
Product		: Multiple Products
Date        : 28 December 2023
Copyright   : Sven (fork of original by Chris)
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
	if (file_exists(JPATH_ROOT.'/components/'.$component.'/trace.txt'))
		$controls .= ' <span><a href="'.Uri::root().'components/'.$component.'/trace.txt'.'" target="_blank"> Trace File</a></span>';
	else
		$controls .= ' <span>Tracing is currently OFF</span>';
    return $controls;
}

}