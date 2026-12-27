<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 26 December 2026
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;

// Document templates in OpenDocument format

Class RentalotplusViewOdt extends HtmlView
{

function display($tpl = null)
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_ODT_TEMPLATES'), 'lad.png');
	ToolbarHelper::addNew();
	ToolbarHelper::editList();
	ToolbarHelper::deleteList();
	ToolbarHelper::cancel('cancellist');

	echo '<p>'.Text::_('COM_RENTALOTPLUS_ODT_INTRO').'</p>';
	echo '<p><a class="btn btn-secondary" href="'.LARP_COMPONENT_LINK.'&controller=odt&task=sample"><span class="icon-download" aria-hidden="true"></span> '.Text::_('COM_RENTALOTPLUS_ODT_SAMPLE').'</a></p>';
	echo '<form method="post" name="adminForm" id="adminForm">';
	echo HTMLHelper::_('form.token');
	echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="odt">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="boxchecked" value="0">';
	echo '<table class="table table-striped">';
	echo '<thead><tr>';
	echo '<th style="width:20px"><input type="checkbox" name="toggle" class="form-check-input ladj-check-all"></th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_NAME').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_ODT_FILE').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_ODT_PATTERN').'</th>';
	echo '</tr></thead><tbody>';
	foreach ($this->templates as $i => $template)
		{
		echo '<tr>';
		echo '<td>'.HTMLHelper::_('grid.id', $i, $template->id).'</td>';
		echo '<td>'.HTMLHelper::link(LARP_COMPONENT_LINK.'&controller=odt&task=edit&cid[]='.$template->id, LARP_Util::h($template->template_name)).'</td>';
		echo '<td>'.$this->download_link($template).'</td>';
		echo '<td>'.LARP_Util::h($template->file_pattern).'</td>';
		echo '</tr>';
		}
	echo '</tbody></table></form>';
	LARP_admin::viewEnd();
}

function download_link($template)
{
	return HTMLHelper::link(LARP_COMPONENT_LINK.'&controller=odt&task=download&id='.(int) $template->id, '<span class="icon-download" aria-hidden="true"></span> '.LARP_Util::h($template->original_name));
}

function edit()
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	$template = $this->template;
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_ODT_TEMPLATE').($template->id ? ' '.LARP_Util::h($template->template_name) : ' ['.Text::_('JTOOLBAR_NEW').']'), 'lad.png');
	ToolbarHelper::apply();
	ToolbarHelper::save();
	ToolbarHelper::cancel();

	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal" enctype="multipart/form-data">';
	echo HTMLHelper::_('form.token');
	echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="odt">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="id" value="'.(int) $template->id.'">';

	echo $this->row('template_name', 'COM_RENTALOTPLUS_NAME', '<input type="text" class="form-control" name="template_name" id="template_name" maxlength="60" value="'.LARP_Util::h($template->template_name).'">');
	$html = '<input type="file" class="form-control" name="odt_file" id="odt_file" accept=".odt,.ott">';
	if ($template->original_name != '')
		$html = '<div style="margin-bottom:6px">'.$this->download_link($template).'</div>'.$html;
	echo $this->row('odt_file', 'COM_RENTALOTPLUS_ODT_FILE', $html, 'COM_RENTALOTPLUS_ODT_FILE_DESC');
	echo $this->row('file_pattern', 'COM_RENTALOTPLUS_ODT_PATTERN', '<input type="text" class="form-control" name="file_pattern" id="file_pattern" maxlength="255" value="'.LARP_Util::h($template->file_pattern).'">', 'COM_RENTALOTPLUS_ODT_PATTERN_DESC');
	echo $this->row('ttax_details', 'COM_RENTALOTPLUS_TOURIST_TAX', LARP_admin::make_list('ttax_details', $template->ttax_details,
		array(1 => Text::_('COM_RENTALOTPLUS_ODT_TTAX_DETAILS'), 0 => Text::_('COM_RENTALOTPLUS_ODT_TTAX_SHORT'))), 'COM_RENTALOTPLUS_ODT_TTAX_DESC');
	if (!empty($this->lang_array))
		echo $this->row('language', 'JFIELD_LANGUAGE_LABEL', LARP_admin::make_list('language', $template->language, $this->lang_array));
	echo '</form>';

	echo '<h3>'.Text::_('COM_RENTALOTPLUS_ODT_VARIABLES').'</h3>';
	echo '<p>'.Text::_('COM_RENTALOTPLUS_ODT_HELP_ITEMS').'</p>';
	echo '<p>'.Text::_('COM_RENTALOTPLUS_ODT_HELP_DATE').'</p>';
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/views/template/view.html.php';
	$template_view = new RentalotplusViewTemplate;
	$template_view->template_data = (object) array('name' => '');
	echo $template_view->variable_key(array(
		'%T_ITEM_NAME%' => Text::_('COM_RENTALOTPLUS_ODT_ITEM_NAME'),
		'%T_ITEM_PRICE%' => Text::_('COM_RENTALOTPLUS_ODT_ITEM_PRICE')));
	LARP_admin::viewEnd();
}

function row($id, $label, $input, $description = '')
{
	$html = '<div class="control-group"><div class="control-label"><label for="'.$id.'">'.Text::_($label).'</label></div><div class="controls">'.$input;
	if ($description != '')
		$html .= '<small class="form-text">'.Text::_($description).'</small>';
	return $html.'</div></div>';
}

}
