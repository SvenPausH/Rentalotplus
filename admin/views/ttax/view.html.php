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
use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/ttax_rules.php';

// Tourist tax rules

Class RentalotplusViewTtax extends HtmlView
{

static $rate_types = array(
	LARP_TTAX_RATE_PERSON  => 'COM_RENTALOTPLUS_TTAX_RATE_PERSON',
	LARP_TTAX_RATE_BOOKING => 'COM_RENTALOTPLUS_TTAX_RATE_BOOKING',
	LARP_TTAX_RATE_PERCENT => 'COM_RENTALOTPLUS_TTAX_RATE_PERCENT');

static $count_modes = array(
	LARP_TTAX_COUNT_NIGHTS     => 'COM_RENTALOTPLUS_TTAX_COUNT_NIGHTS',
	LARP_TTAX_COUNT_DAYS       => 'COM_RENTALOTPLUS_TTAX_COUNT_DAYS',
	LARP_TTAX_COUNT_NO_ARRIVAL => 'COM_RENTALOTPLUS_TTAX_COUNT_NO_ARRIVAL',
	LARP_TTAX_COUNT_ONCE       => 'COM_RENTALOTPLUS_TTAX_COUNT_ONCE');

//-------------------------------------------------------------------------------
// The list of rules
//
function display($tpl = null)
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_TTAX_RULES'), 'lad.png');
	ToolbarHelper::addNew();
	ToolbarHelper::editList();
	ToolbarHelper::publishList();
	ToolbarHelper::unpublishList();
	ToolbarHelper::deleteList();
	ToolbarHelper::cancel('cancellist');

	$tax_link = LARP_COMPONENT_LINK.'&controller=config&function=edit_form&form_name=config_tax';
	if ($this->ttax_basis != LARP_TTAX_RULES)
		echo '<div class="alert alert-warning">'.Text::sprintf('COM_RENTALOTPLUS_TTAX_NOT_ACTIVE', $tax_link).'</div>';

	echo '<form method="post" name="adminForm" id="adminForm">';
	echo HTMLHelper::_('form.token');
	echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="ttax">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="boxchecked" value="0">';
	echo '<table class="table table-striped">';
	echo '<thead><tr>';
	echo '<th style="width:20px"><input type="checkbox" name="toggle" class="form-check-input ladj-check-all"></th>';
	echo '<th style="text-align:center;width:90px">'.Text::_('JPUBLISHED').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_NAME').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_UNITS').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_BASIS').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_TTAX_SEASONS').'</th>';
	echo '</tr></thead><tbody>';
	foreach ($this->rules as $i => $rule)
		{
		$link = LARP_COMPONENT_LINK.'&controller=ttax&task=edit&cid[]='.$rule->id;
		echo '<tr>';
		echo '<td>'.HTMLHelper::_('grid.id', $i, $rule->id).'</td>';
		echo '<td style="text-align:center">'.LARP_admin::published($rule, $i).'</td>';
		echo '<td>'.HTMLHelper::link($link, LARP_Util::h($rule->rule_name)).'</td>';
		echo '<td>'.$this->unit_names($rule->unit_list).'</td>';
		echo '<td>'.Text::_(self::$rate_types[$rule->rate_type]);
		if ($rule->rate_type != LARP_TTAX_RATE_PERCENT)
			echo '<br>'.Text::_(self::$count_modes[$rule->count_mode]);
		echo '</td>';
		echo '<td>'.implode('<br>', array_map(array($this, 'describe_season'), LARP_ttax_rules::get_seasons($rule->seasons))).'</td>';
		echo '</tr>';
		}
	echo '</tbody></table></form>';
	LARP_admin::viewEnd();
}

function unit_names($unit_list)
{
	$units = LARP_ttax_rules::unit_array($unit_list);
	if (empty($units))
		return Text::_('COM_RENTALOTPLUS_ALL_UNITS');
	$names = array();
	foreach ($units as $unit_id)
		$names[] = LARP_Util::h($this->unit_list[$unit_id] ?? $unit_id);
	return implode(', ', $names);
}

function describe_season($season)
{
	$text = '';
	foreach (array('f','t') as $which)
		$text .= (($which == 't') ? ' – ' : '').((int) $season[$which.'d']).' '.LARP_Util::month2string((int) $season[$which.'m'], true)
			.(($season[$which.'y'] === '') ? '' : ' '.(int) $season[$which.'y']);
	$rates = array();
	foreach (array('a','r','c','b','x') as $field)
		if ($season[$field] !== '')
			$rates[] = ($field == 'x') ? LARP_Util::h($season[$field]) : number_format((float) $season[$field], 2, Text::_('DECIMALS_SEPARATOR') == ',' ? ',' : '.', '');
	return $text.': '.implode(' / ', $rates);
}

//-------------------------------------------------------------------------------
// Edit a rule
//
function edit()
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_TTAX_RULE').($this->rule->id ? ' '.$this->rule->id : ' ['.Text::_('JTOOLBAR_NEW').']'), 'lad.png');
	ToolbarHelper::apply();
	ToolbarHelper::save();
	ToolbarHelper::cancel();

	Form::addFieldPath(LARP_FORM_FIELD_PATH);
	$form = Form::getInstance('ttax_form', LARP_FORMS_PATH.'/ttax.xml');
	$form->bind($this->rule);

	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
	echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="ttax">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="id" value="'.(int) $this->rule->id.'">';
	echo $form->renderFieldset('details');

	echo '<h3>'.Text::_('COM_RENTALOTPLUS_TTAX_SEASONS').'</h3>';
	echo '<p>'.Text::_('COM_RENTALOTPLUS_TTAX_SEASONS_DESC').'</p>';
	echo '<div class="table-responsive"><table class="table rpj-ttax-seasons">';
	echo '<thead><tr>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_TTAX_FROM').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_TTAX_TO').'</th>';
	echo '<th data-rate="person">'.Text::_('COM_RENTALOTPLUS_ADULTS').'</th>';
	echo '<th data-rate="person">'.Text::_('COM_RENTALOTPLUS_REDUCED').'</th>';
	echo '<th data-rate="person">'.Text::_('COM_RENTALOTPLUS_CHILDREN').'</th>';
	echo '<th data-rate="person">'.Text::_('COM_RENTALOTPLUS_BABIES').'</th>';
	echo '<th data-rate="booking">'.Text::_('COM_RENTALOTPLUS_AMOUNT').'</th>';
	echo '<th data-rate="percent">%</th>';
	echo '<th></th></tr></thead><tbody>';
	$rows = $this->rule->_rows;
	if (empty($rows))
		$rows = array($this->empty_row());
	foreach ($rows as $row)
		echo $this->draw_row($row);
	echo '</tbody></table></div>';
	echo '<template id="rpj-ttax-row">'.$this->draw_row($this->empty_row()).'</template>';
	echo '<p data-rate="person">'.Text::_('COM_RENTALOTPLUS_TTAX_EMPTY_RATES').'</p>';
	echo '<button type="button" class="btn btn-primary rpj-ttax-add"><span class="icon-plus" aria-hidden="true"></span> '.Text::_('COM_RENTALOTPLUS_TTAX_ADD_ROW').'</button>';
	echo '</form>';
	LARP_admin::viewEnd();
}

function empty_row()
{
	return array_fill_keys(array('fd','fm','fy','td','tm','ty','a','r','c','b','x'), '');
}

function draw_row($row)
{
	$html = '<tr>';
	foreach (array('f' => 'COM_RENTALOTPLUS_TTAX_FROM', 't' => 'COM_RENTALOTPLUS_TTAX_TO') as $which => $label)
		{
		$label = Text::_($label);
		$html .= '<td><div class="lad-ttax-date">';
		$html .= $this->input($which.'d', $row, $label.' '.Text::_('JDAY'), 'numeric', 2, Text::_('JDAY'));
		$html .= '<select name="season_'.$which.'m[]" aria-label="'.$label.' '.Text::_('JMONTH').'"><option value="">'.Text::_('JMONTH').'</option>';
		for ($month = 1; $month <= 12; $month++)
			$html .= '<option value="'.$month.'"'.(((int) $row[$which.'m'] == $month) ? ' selected' : '').'>'.LARP_Util::month2string($month, true).'</option>';
		$html .= '</select>';
		$html .= $this->input($which.'y', $row, $label.' '.Text::_('JYEAR'), 'numeric', 4, Text::_('COM_RENTALOTPLUS_TTAX_EVERY_YEAR'));
		$html .= '</div></td>';
		}
	$html .= '<td data-rate="person">'.$this->input('a', $row, Text::_('COM_RENTALOTPLUS_ADULTS'), 'decimal', 10).'</td>';
	$html .= '<td data-rate="person">'.$this->input('r', $row, Text::_('COM_RENTALOTPLUS_REDUCED'), 'decimal', 10).'</td>';
	$html .= '<td data-rate="person">'.$this->input('c', $row, Text::_('COM_RENTALOTPLUS_CHILDREN'), 'decimal', 10).'</td>';
	$html .= '<td data-rate="person">'.$this->input('b', $row, Text::_('COM_RENTALOTPLUS_BABIES'), 'decimal', 10).'</td>';
	$html .= '<td data-rate="booking percent">'.$this->input('x', $row, Text::_('COM_RENTALOTPLUS_AMOUNT'), 'decimal', 10).'</td>';
	$html .= '<td><button type="button" class="btn btn-danger btn-sm rpj-ttax-remove" title="'.Text::_('JACTION_DELETE').'" aria-label="'.Text::_('JACTION_DELETE').'"><span class="icon-trash" aria-hidden="true"></span></button></td>';
	return $html.'</tr>';
}

function input($field, $row, $label, $input_mode, $max_length, $placeholder = '')
{
	return '<input type="text" name="season_'.$field.'[]" value="'.LARP_Util::h($row[$field]).'" class="form-control" inputmode="'.$input_mode.'" maxlength="'.$max_length
		.'" aria-label="'.LARP_Util::h($label).'" placeholder="'.LARP_Util::h($placeholder).'">';
}

}
