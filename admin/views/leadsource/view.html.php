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

Class RentalotplusViewLeadsource extends HtmlView
{

//-------------------------------------------------------------------------------
// Show the list of leadsources
//
function display($tpl = null)
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_CONFIG_LEADSOURCE_NAME'), 'lad.png');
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
	$numrows = count($this->leadsource_list);

// price tariff labels (0 = standard price, 1 = tariff 1, 2 = tariff 2)

	LARP_Util::ensure_column('#__rentalot_plus_leadsources', 'price_list', 'tinyint(1) NOT NULL DEFAULT 0');
	$tariff_names = array(0 => Text::_('COM_RENTALOTPLUS_PRICE_LIST_STANDARD'), 1 => Text::_('COM_RENTALOTPLUS_PRICE_LIST_1'), 2 => Text::_('COM_RENTALOTPLUS_PRICE_LIST_2'));

// Show the list of lead sources

	echo '<form method="get" name="adminForm" id="adminForm" class="lad-filterform">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="boxchecked" value="0">';
	echo '<input type="hidden" name="controller" value="leadsource">';
    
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
    <th style="width:15%;white-space:nowrap"><?php echo Text::_('COM_RENTALOTPLUS_LEADSOURCE_PRICE_LIST'); ?></th>
    <th style="width:65%"><?php echo Text::_('COM_RENTALOTPLUS_NAME'); ?></th>
	</tr></thead>
    
	<tbody>
	<?php
	for ($i=0; $i < $numrows; $i++) 
		{
		$row = $this->leadsource_list[$i];
		$link = LARP_COMPONENT_LINK.'&task=edit&controller=leadsource&cid[]='.$row->id;
		$checked = HTMLHelper::_('grid.id', $i, $row->id);
		$published = LARP_admin::published($row, $i);
		echo "<tr>";
		echo '<td style="text-align:center">'.$row->id.'</td>';
		echo '<td style="text-align:center">'.$checked.'</td>';
		echo '<td style="text-align:center">'.$published.'</td>';
		$tariff = isset($row->price_list) ? (int) $row->price_list : 0;
		echo '<td>'.LARP_Util::h($tariff_names[$tariff] ?? $tariff_names[0]).'</td>';
		echo '<td>'.HTMLHelper::link($link, $row->leadsource_name).'</td>';
		echo '</tr>'."\n";
		}
        
	echo '</tbody>';
	echo "\n".'<tfoot><tr><td colspan="5">'.$this->pagination->getListFooter().'</td></tr></tfoot>';
	echo "\n".'</table></form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// Edit a leadsource
//
function edit()
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	if ($this->leadsource_data->id < 1)
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_LEADSOURCE').' ['.Text::_('JTOOLBAR_NEW').']', 'lad.png');
	else
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_LEADSOURCE').' '.$this->leadsource_data->id, 'lad.png');
	ToolbarHelper::apply();
	ToolbarHelper::save();
	ToolbarHelper::cancel();

	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="id" value="'.$this->leadsource_data->id.'">';
	echo '<input type="hidden" name="published" value="'.$this->leadsource_data->published.'">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="controller" value="leadsource">';
    
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('leadsource', LARP_FORMS_PATH.'/leadsource.xml');

// if the site has multiple languages, we show a tab for each language

    $languages = LARP_Util::get_site_languages();
    $num_languages = count($languages);
    if ($num_languages > 1)
        {
        echo HTMLHelper::_('uitab.startTabSet','myTab', array('active' => 'tab1', 'recall' => true));
        echo HTMLHelper::_('uitab.addTab', 'myTab', 'tab1', Text::_('COM_RENTALOTPLUS_DETAILS'));
        }

	$form->setValue('leadsource_name', null, $this->leadsource_data->leadsource_name);	   
	echo $form->renderField('leadsource_name');
	$form->setValue('price_list', null, isset($this->leadsource_data->price_list) ? (int) $this->leadsource_data->price_list : 0);
	echo $form->renderField('price_list');
    
// if we have multiple languages, draw the language tabs

    if ($num_languages > 1)
        {
        echo HTMLHelper::_('uitab.endTab');
        foreach ($languages as $tag => $title)
            {
			$title = $tag.' '.LARP_admin::make_langtab_icon($this->leadsource_data, $tag);
            echo HTMLHelper::_('uitab.addTab', 'myTab', $tag, $title);            
			$field_name = 'xx_XX_leadsource_name';
			$lang_field_name = str_replace('xx_XX', $tag, $field_name);			 // e.g. 'fr_FR_leadsource_name'
            $form->setFieldAttribute($field_name, 'name', $lang_field_name);     // rename field
   			if (isset($this->leadsource_data->_translations[$tag]['leadsource_name']))
                $field_value = $this->leadsource_data->_translations[$tag]['leadsource_name'];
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