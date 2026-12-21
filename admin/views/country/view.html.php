<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;

class RentalotplusViewCountry extends HtmlView
{

//-------------------------------------------------------------------------------
// Show the country list
//
function display($tpl = null)
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_CONFIG_COUNTRY'), 'lad.png');
	ToolbarHelper::addNew();
	ToolbarHelper::editList();
	ToolbarHelper::publishList();
	ToolbarHelper::unpublishList();
	ToolbarHelper::deleteList();
	ToolbarHelper::cancel('cancellist');

// get the filter states

	$app = Factory::getApplication();
	$filter_state = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
	$country_search = $app->getUserStateFromRequest(LARP_COMPONENT.'.country_search','country_search','','string');
	$country_search = mb_strtolower($country_search);
	$numrows = count($this->country_list);
    $state_list = array('' => '- '.Text::_('JLIB_HTML_SELECT_STATE').' -', 'P' => Text::_('JPUBLISHED'), 'U' => Text::_('JUNPUBLISHED'));
	$state_list_html = LARP_admin::make_list('filter_state', $filter_state, $state_list, 'ladj-change-submit');
	
// Show the list of countries

	echo '<form method="get" name="adminForm" id="adminForm" class="lad-filterform">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="boxchecked" value="0">';
	echo '<input type="hidden" name="controller" value="country">';
    
	echo '<div>&nbsp;<div class="lad-filterform-left">';
	HTMLHelper::_('bootstrap.tooltip', 'span.hasTooltip', ['trigger' => 'hover focus']);
	$icon = '<span class="icon-search lad-list-icon"></span>';
    echo '<span class="hasTooltip" title="'.Text::_('COM_RENTALOTPLUS_FILTER_NAME').'">'.$icon.'</span>';
    echo ' <input type="text" name="country_search" id="country_search" class="form-control lad-input-inline input-large" value="'.$country_search.'">';
    echo ' <button type="button" class="btn btn-primary ladj-click-submit">'.Text::_('COM_RENTALOTPLUS_GO').'</button>';
	echo '</div>';
	echo '<div class="lad-filterform-right">';
    echo $state_list_html;
    echo ' <button type="button" class="btn btn-primary ladj-click-submit" data-task="reset_search">'.Text::_('JSEARCH_RESET').'</button>';
	echo '</div></div>';

    ?>
	<table class="table table-striped">
	<thead><tr>
    <th style="text-align:center;width:20px"><?php echo Text::_('JGLOBAL_FIELD_ID_LABEL'); ?></th>
    <th style="text-align:center;width:20px"><input type="checkbox" name="toggle" class="form-check-input ladj-check-all"></th>
    <th style="text-align:center"><?php echo LARP_admin::str_split('JPUBLISHED'); ?></th>
    <th style="text-align:center"><?php echo Text::_('COM_RENTALOTPLUS_CODE'); ?></th>
    <th><?php echo Text::_('COM_RENTALOTPLUS_NAME'); ?></th>
	</tr></thead>
    
	<tbody>
	<?php
	for ($i=0; $i < $numrows; $i++) 
		{
		$row = $this->country_list[$i];
		$link = LARP_COMPONENT_LINK.'&task=edit&controller=country&cid[]='.$row->id;
		$checked = HTMLHelper::_('grid.id', $i, $row->id);
		$published = LARP_admin::published($row, $i);
		echo "<tr>";
		echo '<td style="text-align:center">'.$row->id.'</td>';
		echo '<td style="text-align:center">'.$checked.'</td>';
		echo '<td style="text-align:center">'.$published.'</td>';
		echo '<td style="text-align:center">'.HTMLHelper::link($link, $row->country_code).'</td>';
		echo '<td>'.HTMLHelper::link($link, $row->country_name).'</td>';
		echo '</tr>'."\n";
		}
	echo '</tbody>';
	echo "\n".'<tfoot><tr><td colspan="5">'.$this->pagination->getListFooter().'</td></tr></tfoot>';
	echo "\n".'</table></form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// Edit a country
//
function edit()
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	if ($this->country_data->id < 1)
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_COUNTRY').' ['.Text::_('JTOOLBAR_NEW').']', 'lad.png');
	else
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_COUNTRY').' '.$this->country_data->country_code, 'lad.png');
	ToolbarHelper::apply();
	ToolbarHelper::save();
	ToolbarHelper::cancel();

// load the form definition
			
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('country_form', LARP_FORMS_PATH.'/country.xml');
	$form->bind($this->country_data);
			
	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="id" value="'.$this->country_data->id.'">';
	echo '<input type="hidden" name="published" value="'.$this->country_data->published.'">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="controller" value="country">';

	echo $form->renderFieldset('details');    
	echo '</form>';
	LARP_admin::viewEnd();
}

}