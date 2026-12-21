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

Class RentalotplusViewAttribute extends HtmlView
{

//-------------------------------------------------------------------------------
// Display the list of attributes
//
function display($tpl = null)
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_CONFIG_ATTRIBUTE_NAME'), 'lad.png');
	ToolbarHelper::addNew();
	ToolbarHelper::editList();
	ToolbarHelper::publishList();
	ToolbarHelper::unpublishList();
	ToolbarHelper::deleteList();
	ToolbarHelper::cancel('cancellist');

// get the filter states

	$app = Factory::getApplication();
	$filter_state = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
    $state_list = array('' => '- '.Text::_('JLIB_HTML_SELECT_STATE').' -', 'P' => Text::_('JPUBLISHED'), 'U' => Text::_('JUNPUBLISHED'));
	$state_list_html = LARP_admin::make_list('filter_state', $filter_state, $state_list, 'ladj-change-submit');
	$numrows = count($this->attribute_list);

// Show the list of attributes

	echo '<form method="get" name="adminForm" id="adminForm" class="lad-filterform">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="boxchecked" value="0">';
	echo '<input type="hidden" name="controller" value="attribute">';
    
	echo '<div>&nbsp;<div class="lad-filterform-left"></div>';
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
    <th><?php echo Text::_('COM_RENTALOTPLUS_NAME'); ?></th>
    <th style="text-align:center"><?php echo Text::_('COM_RENTALOTPLUS_ICON'); ?></th>
    <th style="text-align:center"><?php echo LARP_admin::str_split('COM_RENTALOTPLUS_SEARCHABLE'); ?></th>
	</tr></thead>
    
	<tbody>
	<?php
	$icon_path = Uri::root(true).'/';
	for ($i=0; $i < $numrows; $i++) 
		{
		$row = $this->attribute_list[$i];
		$link = LARP_COMPONENT_LINK.'&task=edit&controller=attribute&cid[]='.$row->id;
		$checked = HTMLHelper::_('grid.id', $i, $row->id);
		$published = LARP_admin::published($row, $i);
		if ($row->searchable)
	   		$searchable = '<button type="button" class="lad-nobutton ladj-list-task" data-id="cb'.$i.'" data-task="unsearchable">
		    	<span class="icon-checkmark" style="color:#3071a9"></span></button>';
		else
	   		$searchable = '<button type="button" class="lad-nobutton ladj-list-task" data-id="cb'.$i.'" data-task="searchable">
		    	<span class="icon-remove" style="color:#3071a9"></span></button>';
		if (empty($row->icon))
			$icon = '';
		else
			$icon = '<img src="'.$icon_path.$row->icon.'" alt="" style="height:24px">';
		echo "<tr>";
		echo '<td style="text-align:center">'.HTMLHelper::link($link, $row->id).'</td>';
		echo '<td style="text-align:center">'.$checked.'</td>';
		echo '<td style="text-align:center">'.$published.'</td>';
		echo '<td>'.HTMLHelper::link($link, $row->attribute_name).'</td>';
		echo '<td style="text-align:center">'.$icon.'</td>';
		echo '<td style="text-align:center">'.$searchable.'</td>';
		echo '</tr>'."\n";
		}

    echo '</tbody>';
	echo "\n".'<tfoot><tr><td colspan="6">'.$this->pagination->getListFooter().'</td></tr></tfoot>';
	echo "\n".'</table></form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// Edit an attribute
//
function edit()
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	if ($this->attribute_data->id < 1)
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_ATTRIBUTE').' ['.Text::_('JTOOLBAR_NEW').']', 'lad.png');
	else
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_ATTRIBUTE').' '.$this->attribute_data->id, 'lad.png');
	ToolbarHelper::apply();
	ToolbarHelper::save();
	ToolbarHelper::cancel();
			
// load the form definition
			
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('attribute_form', LARP_FORMS_PATH.'/attribute.xml');
	$form->bind($this->attribute_data);

	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="id" value="'.$this->attribute_data->id.'">';
	echo '<input type="hidden" name="published" value="'.$this->attribute_data->published.'">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="controller" value="attribute">';
    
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
			$title = $tag.' '.LARP_admin::make_langtab_icon($this->attribute_data, $tag);
            echo HTMLHelper::_('uitab.addTab', 'myTab', $tag, $title);
			$field_name = 'xx_XX_attribute_name';
			$lang_field_name = str_replace('xx_XX', $tag, $field_name);			 // e.g. 'fr_FR_attribute_name'
            $form->setFieldAttribute($field_name, 'name', $lang_field_name);     // rename field            
   			if (isset($this->attribute_data->_translations[$tag]['attribute_name']))
                $field_value = $this->attribute_data->_translations[$tag]['attribute_name'];
            else
                $field_value = '';
			$form->setValue($lang_field_name, null, $field_value);
			echo $form->renderField($lang_field_name);
            $form->setFieldAttribute($lang_field_name, 'name', $field_name);     // rename field back to xx_XX for next iteration
            echo HTMLHelper::_('uitab.endTab');
            }
        echo HTMLHelper::_('uitab.endTabSet');
        }
    
    echo '</form>';	
	LARP_admin::viewEnd();
}

}