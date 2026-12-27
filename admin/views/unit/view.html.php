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

class RentalotplusViewUnit extends HtmlView
{

//-------------------------------------------------------------------------------
// Display the list of units
//
function display($tpl = null)
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_UNITS'), 'lad.png');
	ToolbarHelper::addNew();
	ToolbarHelper::editList();
	ToolbarHelper::publishList();
	ToolbarHelper::unpublishList();
	ToolbarHelper::custom('copy', 'copy.png', 'copy_f2.png', 'COM_RENTALOTPLUS_COPY', true);
	ToolbarHelper::deleteList();
	ToolbarHelper::cancel('cancellist');

// get the filter states

	$app = Factory::getApplication();
	$filter_state = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
    $state_list = array('' => '- '.Text::_('JLIB_HTML_SELECT_STATE').' -', 'P' => Text::_('JPUBLISHED'), 'U' => Text::_('JUNPUBLISHED'));
	$state_list_html = LARP_admin::make_list('filter_state', $filter_state, $state_list, 'ladj-change-submit');
	$numrows = count($this->unit_list);

// make the Save Order button

	HTMLHelper::_('bootstrap.tooltip', 'button.hasTooltip', ['trigger' => 'hover focus']);
    $order_heading = '<button type="button" class="lad_order_btn btn btn-primary hasTooltip ladj-save-order" title="'.
		Text::_('JLIB_HTML_SAVE_ORDER').'"><span class="icon-sort"></span></button>';

// Most sites don't need the account group column

    $account_group_column = false;
    foreach ($this->unit_list as $row)
        if (!empty($row->account_group))
            $account_group_column = true;
        
// Show the list of units

	echo '<form method="get" name="adminForm" id="adminForm" class="lad-filterform ladj-reset-task">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="boxchecked" value="0">';
	echo '<input type="hidden" name="controller" value="unit">';

	echo '<div>&nbsp;<div class="lad-filterform-left"></div>';
	echo '<div class="lad-filterform-right">';
    echo $state_list_html;
    echo ' <button type="button" class="btn btn-primary ladj-click-submit" data-task="reset_search">'.Text::_('JSEARCH_RESET').'</button>';
	echo '</div></div>';
    
	echo '<table class="table table-striped">';
	echo '<thead><tr>';
	echo '<th style="text-align:center">'.Text::_('JGLOBAL_FIELD_ID_LABEL').'</th>';
	echo '<th style="text-align:center"><input type="checkbox" name="toggle" class="form-check-input ladj-check-all"></th>';
	echo '<th style="text-align:center">'.LARP_admin::str_split('JPUBLISHED').'</th>';
	echo '<th style="text-align:center">'.Text::_('JFIELD_ORDERING_LABEL').'</th>';
	echo '<th style="text-align:center" >'.$order_heading.'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_NAME').'</th>';
	echo '<th class="lad-num">'.Text::_('COM_RENTALOTPLUS_MAX_PEOPLE').'</th>';
	echo '<th class="lad-num">'.Text::_('COM_RENTALOTPLUS_MIN_NIGHTS').'</th>';
	echo '<th class="lad-num">'.Text::_('COM_RENTALOTPLUS_MAX_NIGHTS').'</th>';
	echo '<th class="lad-num">'.Text::_('COM_RENTALOTPLUS_SECURITY_DEPOSIT').'</th>';
	echo '<th>'.LARP_admin::str_split('COM_RENTALOTPLUS_ATTRIBUTES').'</th>';
    if ($account_group_column)
    	echo '<th>'.Text::_('COM_RENTALOTPLUS_ACCOUNT_GROUP').'</th>';
	echo '</tr></thead>';
    echo '<tbody>';

	for ($i=0; $i < $numrows; $i++) 
		{
		$row = $this->unit_list[$i];
		$link = LARP_COMPONENT_LINK.'&task=edit&controller=unit&id='.$row->id;
		$checked = HTMLHelper::_('grid.id', $i, $row->id);
		$published = LARP_admin::published($row, $i);
		$attributes = $this->get_attributes($row->id);
		if (empty($row->max_people))
			$max_people = '-';
		else
			$max_people = $row->max_people;
		if (empty($row->min_nights))
			$min_nights = '-';
		else
			$min_nights = $row->min_nights;
		if (empty($row->max_nights))
			$max_nights = '-';
		else
			$max_nights = $row->max_nights;
		echo '<tr>';
		echo '<td style="text-align:center">'.HTMLHelper::link($link, $row->id).'</td>';
		echo '<td style="text-align:center">'.$checked.'</td>';
		echo '<td style="text-align:center">'.$published.'</td>';
		echo '<td style="text-align:center;white-space:nowrap">'.$this->pagination->orderUpIcon($i).' '.$this->pagination->orderDownIcon($i,$numrows).'</td>';
		echo '<td style="text-align:center"><input type="text" name="order[]" value="'.$row->ordering.'" class="lad-order-input"></td>';
		echo '<td>'.HTMLHelper::link($link, $row->unit_name).'</td>';
		echo '<td class="lad-num">'.$max_people.'</td>';
		echo '<td class="lad-num">'.$min_nights.'</td>';
		echo '<td class="lad-num">'.$max_nights.'</td>';
		echo '<td class="lad-num">'.$row->security_deposit.'</td>';
		echo '<td>'.$attributes.'</td>';
        if ($account_group_column)
    		echo '<td>'.$row->account_group.'</td>';
		echo "</tr>\n";
		}
	
	echo '</tbody>';
	echo "\n".'<tfoot><tr><td colspan="15">'.$this->pagination->getListFooter().'</td></tr></tfoot>';
	echo "\n".'</table></form>';
	LARP_admin::viewEnd();
}
	
//-------------------------------------------------------------------------------
// Get the attribute icons for a unit
//
function get_attributes($unit_id)
{
	$attribute_model = $this->getModel('attribute');
	$unit_attributes = $attribute_model->getOneUnitAttributes($unit_id);
	$html = '';
	foreach ($unit_attributes as $attribute)
		if (($attribute['value'] == 1) and ($attribute['icon'] != ''))
            $html .= '<img src="'.LARP_SITE_ASSETS_URL.$attribute['icon'].'" alt="" title="'.$attribute['aname'].'" class="hasTooltip" style="vertical-align:text-bottom;height:24px"> ';
	return $html;
}

//-------------------------------------------------------------------------------
// Edit a unit
//
function edit()
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	if ($this->unit_data->id < 1)					// creating a new record
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_UNIT').' ['.Text::_('JTOOLBAR_NEW').']', 'lad.png');
	else
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_UNIT').' '.$this->unit_data->id.', '.$this->unit_data->unit_name, 'lad.png');

	ToolbarHelper::apply();
	ToolbarHelper::save();
	ToolbarHelper::cancel();

// load the form definition and bind the unit data to the form including the unserialized period override data

	if ($this->unit_data->latitude == 0)
		$this->unit_data->latitude = '';
	if ($this->unit_data->longitude == 0)
		$this->unit_data->longitude = '';

	$period_data = (array) unserialize($this->unit_data->period_data, ['allowed_classes' => ['stdClass']]);
	$merged_data = array_merge((array) $this->unit_data, $period_data);
			
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('unit_form', LARP_FORMS_PATH.'/unit.xml');
	$form->bind($merged_data);

	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="id" value="'.$this->unit_data->id.'">';
	echo '<input type="hidden" name="ordering" value="'.$this->unit_data->ordering.'">';
	echo '<input type="hidden" name="published" value="'.$this->unit_data->published.'">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="controller" value="unit">';
    echo HTMLHelper::_('uitab.startTabSet','unit_tabs', array('active' => 'tab1', 'recall' => true));

// common fields tab

    echo HTMLHelper::_('uitab.addTab', 'unit_tabs', 'details', Text::_('COM_RENTALOTPLUS_DETAILS'));
	echo $form->renderFieldset('details');	
    echo '<table class="table table-bordered table-condensed table-striped table-centered width-auto">';
	echo '<tr><th colspan="3">'.Text::_('COM_RENTALOTPLUS_START_DATE').'</th><th colspan="3">'.Text::_('COM_RENTALOTPLUS_END_DATE').'</th><th>'.Text::_('COM_RENTALOTPLUS_MIN_NIGHTS').'</th><th>'.Text::_('COM_RENTALOTPLUS_MAX_NIGHTS').'</th><th>'.Text::_('COM_RENTALOTPLUS_SECURITY_DEPOSIT').'</th></tr>';
	for ($i=1; $i <= 5; $i++)
		{
		echo '<tr>';
		echo '<td>'.$form->getInput('dd_from_'.$i).'</td>';
		echo '<td>'.$form->getInput('mm_from_'.$i).'</td>';
		echo '<td>'.$form->getInput('yyyy_from_'.$i).'</td>';
		echo '<td>'.$form->getInput('dd_to_'.$i).'</td>';
		echo '<td>'.$form->getInput('mm_to_'.$i).'</td>';
		echo '<td>'.$form->getInput('yyyy_to_'.$i).'</td>';
		echo '<td>'.$form->getInput('min_nights_'.$i).'</td>';
		echo '<td>'.$form->getInput('max_nights_'.$i).'</td>';
		echo '<td>'.$form->getInput('security_deposit_'.$i).'</td>';
		echo '</tr>';
		}
	echo '</table>';
    echo HTMLHelper::_('uitab.endTab');

// long description tab

    echo HTMLHelper::_('uitab.addTab', 'unit_tabs', 'long', Text::_('COM_RENTALOTPLUS_LONG_DESCRIPTION'));
	echo $form->getInput('description');    
    echo HTMLHelper::_('uitab.endTab');
    
// short description tab

    echo HTMLHelper::_('uitab.addTab', 'unit_tabs', 'short', Text::_('COM_RENTALOTPLUS_SHORT_DESCRIPTION'));
	echo $form->getInput('short_description');    
    echo HTMLHelper::_('uitab.endTab');
        
// attributes tab

	if (isset($this->unit_attributes))
		$num_attributes = count($this->unit_attributes);
	else
		$num_attributes = 0;
	if ($num_attributes > 0)
        {
        echo HTMLHelper::_('uitab.addTab', 'unit_tabs', 'attribs', Text::_('COM_RENTALOTPLUS_ATTRIBUTES'));
        foreach ($this->unit_attributes as $key => $v)
            {
            $attribute = $this->unit_attributes[$key];
            if (empty($attribute['icon']))
                $icon = '';
            else
                $icon = '<img src="'.LARP_SITE_ASSETS_URL.$attribute['icon'].'" width="60" alt="">';
            echo "\n".'<div class="rp_attrib_cell">';
            echo "\n".$icon.'<label for="attrib['.$key.']">'.$attribute['aname'].'</label>';
            echo "\n".LARP_admin::make_checkbox('attrib['.$key.']', $attribute['value'],'','style="margin-left:20px;"');
            echo '</div>';
            }
        echo HTMLHelper::_('uitab.endTab');
        }
        
// if we have multiple languages, draw the language tabs

    $languages = LARP_Util::get_site_languages();
    $num_languages = count($languages);
    if ($num_languages > 1)
        {
        foreach ($languages as $tag => $title)
            {
			$title = $tag.' '.LARP_admin::make_langtab_icon($this->unit_data, $tag);
            echo HTMLHelper::_('uitab.addTab', 'unit_tabs', $tag, $title);
        	$fields = $form->getFieldset('translatables');              // get the fields of the 'translatables' fieldset
            foreach ($fields as $field)
                {
    			$field_name = $field->name;                             		  // the field name with the xx_XX_ prepended
				$lang_field_name = str_replace('xx_XX', $tag, $field_name);		  // e.g. 'fr_FR_description'
            	$form->setFieldAttribute($field_name, 'name', $lang_field_name);  // rename field            
                $value_name = substr($field_name, 6);                             // the original field name without the xx_XX_
                if (isset($this->unit_data->_translations[$tag][$value_name]))
                    $field_value = $this->unit_data->_translations[$tag][$value_name];
                else
                    $field_value = '';
                $form->setValue($lang_field_name, null, $field_value);
		        $type = $field->getAttribute('type','');
				if (($type == 'editor') || ($type == 'ladhtml'))
            		{
            		echo $form->getLabel($lang_field_name);
            		echo $form->getInput($lang_field_name);
					echo '<div style="clear:both"></div>';
		            }
				else
					echo $form->renderField($lang_field_name);
    	        $form->setFieldAttribute($lang_field_name, 'name', $field_name);   // rename field back to xx_XX for next iteration
                }
            echo HTMLHelper::_('uitab.endTab');
            }
        }
    
    echo HTMLHelper::_('uitab.endTabSet');
    echo '</form>';
	LARP_admin::viewEnd();
}

}