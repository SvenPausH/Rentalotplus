<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 19 August 2024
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
use Joomla\CMS\Uri\Uri;

Class RentalotplusViewExtra extends HtmlView
{

//-------------------------------------------------------------------------------
// Display the list of extras
//
function display($tpl = null)
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_EXTRAS'), 'lad.png');
	ToolbarHelper::addNew();
	ToolbarHelper::editList();
	ToolbarHelper::publishList();
	ToolbarHelper::unpublishList();
	ToolbarHelper::deleteList();
	ToolbarHelper::cancel('cancellist');

// get the filter states

	$app = Factory::getApplication();
	$filter_state = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
	$extra_price_types = LARP_Util::extra_price_types();
    $state_list = array('' => '- '.Text::_('JLIB_HTML_SELECT_STATE').' -', 'P' => Text::_('JPUBLISHED'), 'U' => Text::_('JUNPUBLISHED'));
	$state_list_html = LARP_admin::make_list('filter_state', $filter_state, $state_list, 'ladj-change-submit');
	$numrows = count($this->extra_list);

// make the Save Order button

	HTMLHelper::_('bootstrap.tooltip', '.hasTooltip', ['trigger' => 'hover focus']);
    $order_heading = '<button type="button" class="lad_order_btn btn btn-primary hasTooltip ladj-save-order" title="'.
		Text::_('JLIB_HTML_SAVE_ORDER').'"><span class="icon-sort"></span></button>';
        
// Show the list of extras

	echo '<form method="get" name="adminForm" id="adminForm" class="lad-filterform">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="boxchecked" value="0">';
	echo '<input type="hidden" name="controller" value="extra">';
    
	echo '<div>&nbsp;<div class="lad-filterform-left"></div>';
	echo '<div class="lad-filterform-right">';
    echo $state_list_html;
    echo ' <button type="button" class="btn btn-primary ladj-click-submit" data-task="reset_search">'.Text::_('JSEARCH_RESET').'</button>';
	echo '</div></div>';

	echo '<table class="table table-striped">';
	echo '<thead><tr>';
	echo '<th style="text-align:center;width:20px">'.Text::_('JGLOBAL_FIELD_ID_LABEL').'</th>';
	echo '<th style="text-align:center;width:20px"><input type="checkbox" name="toggle" class="form-check-input ladj-check-all"></th>';
	echo '<th style="text-align:center">'.LARP_admin::str_split('JPUBLISHED').'</th>';
	echo '<th style="text-align:center">'.Text::_('JFIELD_ORDERING_LABEL').'</th>';
	echo '<th style="text-align:center" >'.$order_heading.'</th>';
	echo '<th style="text-align:center">'.Text::_('COM_RENTALOTPLUS_ICON').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_NAME').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_UNITS').'</th>';
	echo '<th class="lad-num">'.Text::_('COM_RENTALOTPLUS_PRICE').' ('.trim(str_replace('_', ' ', $this->currency_symbol)).')</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_PRICE_TYPE').'</th>';
	echo '<th style="text-align:center">'.Text::_('COM_RENTALOTPLUS_MIN_MAX_DEFAULT').'</th>';
	echo '<th>'.Text::_('JGLOBAL_DESCRIPTION').'</th>';
	echo '</tr></thead>';
    
    echo '<tbody>';
	$icon_path = Uri::root(true).'/';

	for ($i=0; $i < $numrows; $i++) 
		{
		$row = $this->extra_list[$i];
		if (empty($row->max_available))
			$max_avail = '-';
		else
			$max_avail = $row->max_available;
		$link = LARP_COMPONENT_LINK.'&task=edit&controller=extra&cid[]='.$row->id;
		$checked = HTMLHelper::_('grid.id', $i, $row->id);
		$published = LARP_admin::published($row, $i);
		$price_type = $extra_price_types[$row->price_type] ?? '';
		if (!empty($row->price_text))
			$price_type .= '<br>'.LARP_Util::h($row->price_text);
		if (empty($row->icon))
			$icon = '';
		else
			$icon = '<img src="'.$icon_path.$row->icon.'" alt="" style="vertical-align:text-bottom;height:24px">';
		$min_max_default = $row->min_allowed.', '.$max_avail.', '.$row->default_num;
		echo "<tr>";
		echo '<td style="text-align:center">'.HTMLHelper::link($link, $row->id).'</td>';
		echo '<td style="text-align:center">'.$checked.'</td>';
		echo '<td style="text-align:center">'.$published.'</td>';
		echo '<td style="text-align:center;white-space:nowrap">'.$this->pagination->orderUpIcon($i).' '.$this->pagination->orderDownIcon($i,$numrows).'</td>';
		echo '<td style="text-align:center"><input type="text" name="order[]" value="'.$row->ordering.'" class="lad-order-input"></td>';
		echo '<td>'.$icon.'</td>';
		echo '<td>'.HTMLHelper::link($link, $row->extra_name).'</td>';
		echo '<td>'.$this->makeUnitList($this->unit_list, $row->unit_list).'</td>';
		echo '<td class="lad-num">'.$row->price.'</td>';
		echo '<td>'.$price_type.'</td>';
		echo '<td style="text-align:center">'.$min_max_default.'</td>';
		echo '<td>'.$row->description.'</td>';
		echo "</tr>\n";
		}
        
	echo '</tbody>';
	echo "\n".'<tfoot><tr><td colspan="15">'.$this->pagination->getListFooter().'</td></tr></tfoot>';
	echo "\n".'</table></form>';
	LARP_admin::viewEnd();
}

//----------------------------------------------------------------------
// Make a list of the relevant unit names
//
function makeUnitList($master_unit_list, $units)
{
	if ($units == '')
		return Text::_('COM_RENTALOTPLUS_ALL_UNITS');
	$units = str_replace(' ', '', $units);
	$unit_list = explode(',', $units);
	$unit_array = array();
	$count = 0;
	foreach ($unit_list as $unit)
		{
		if (isset($master_unit_list[$unit]))
			$unit_array[$count++] = $master_unit_list[$unit];
		}
	$list = implode(', ', $unit_array);
	$html = '<span class="hasTooltip" title="'.$list.'" style="text-decoration:underline">'.Text::sprintf('COM_RENTALOTPLUS_X_UNITS',$count).'</span>';
	return $html;
}

//-------------------------------------------------------------------------------
// Edit an extra
//
function edit()
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	if ($this->extra_data->id < 1)					// creating a new record
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_EXTRA').' ['.Text::_('JTOOLBAR_NEW').']', 'lad.png');
	else
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_EXTRA').' '.$this->extra_data->id, 'lad.png');

	ToolbarHelper::apply();
	ToolbarHelper::save();
	ToolbarHelper::cancel();
			
// load the form definition
			
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('extra_form', LARP_FORMS_PATH.'/extra.xml');
	$form->bind($this->extra_data);

	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="id" value="'.$this->extra_data->id.'">';
	echo '<input type="hidden" name="published" value="'.$this->extra_data->published.'">';
	echo '<input type="hidden" name="ordering" value="'.$this->extra_data->ordering.'">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="controller" value="extra">';

// if the site has multiple languages, we show a tab for each language

    $languages = LARP_Util::get_site_languages();
    $num_languages = count($languages);
    if ($num_languages > 1)
        {
        echo HTMLHelper::_('uitab.startTabSet','myTab', array('active' => 'tab1', 'recall' => true));
        echo HTMLHelper::_('uitab.addTab', 'myTab', 'tab1', Text::_('COM_RENTALOTPLUS_DETAILS'));
        }
    
	echo $form->renderFieldset('details');    
    
// if we have multiple languages, draw the language tabs

    if ($num_languages > 1)
        {
        echo HTMLHelper::_('uitab.endTab');
        foreach ($languages as $tag => $title)
            {
			$title = $tag.' '.LARP_admin::make_langtab_icon($this->extra_data, $tag);
            echo HTMLHelper::_('uitab.addTab', 'myTab', $tag, $title);
        	$fields = $form->getFieldset('translatables');              // get the fields of the 'translatables' fieldset
            foreach ($fields as $field)
                {
    			$field_name = $field->name;                                       // the field name with the xx_XX_ prepended
				$lang_field_name = str_replace('xx_XX', $tag, $field_name);		  // e.g. 'fr_FR_description'
            	$form->setFieldAttribute($field_name, 'name', $lang_field_name);  // rename field            
                $value_name = substr($field_name, 6);                             // the original field name without the xx_XX_
				if (isset($this->extra_data->_translations[$tag][$value_name]))
					$field_value = $this->extra_data->_translations[$tag][$value_name];
				else
					$field_value = '';
                $form->setValue($lang_field_name, null, $field_value);
				echo $form->renderField($lang_field_name);
    	        $form->setFieldAttribute($lang_field_name, 'name', $field_name);   // rename field back to xx_XX for next iteration
                }
            echo HTMLHelper::_('uitab.endTab');
            }
        echo HTMLHelper::_('uitab.endTabSet');
        }
    
    echo '</form>';
	LARP_admin::viewEnd();
}

}