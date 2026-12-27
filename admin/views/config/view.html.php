<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 19 August 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;

class RentalotplusViewConfig extends HtmlView
{
function display($tpl = null)
{
	LARP_admin::addSubMenu('config');
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_CONFIGURATION'), 'lad.png');
    if (Factory::getApplication()->getIdentity()->authorise('core.admin'))
		ToolbarHelper::preferences('com_rentalotplus');
	LARP_admin::viewStart();

	$config_table = array(
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=config&function=edit_form&form_name=config_general',
		'icon' => 'config_general.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_GENERAL_NAME',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_GENERAL_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=css&task=display',
		'icon' => 'config_css.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_CSS_NAME',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_CSS_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=unit',
		'icon' => 'config_units.png',
		'name' => 'COM_RENTALOTPLUS_UNITS',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_UNIT_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=attribute',
		'icon' => 'config_attributes.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_ATTRIBUTE_NAME',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_ATTRIBUTE_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=config&function=config_schedule',
		'icon' => 'config_schedule.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_SCHEDULE_NAME',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_SCHEDULE_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=config&function=edit_form&form_name=config_avail',
		'icon' => 'config_availability.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_CLASSIC_NAME',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_CLASSIC_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=config&function=edit_form&form_name=config_enq',
		'icon' => 'config_enquiries.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_ENQUIRY_NAME',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_ENQUIRY_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=config&function=edit_form&form_name=config_book',
		'icon' => 'config_bookings.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_SELFBOOK_NAME',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_SELFBOOK_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=config&function=edit_form&form_name=config_map',
		'icon' => 'config_map.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_MAP_NAME',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_MAP_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=config&function=config_notifier&form_name=config_notifier',
		'icon' => 'config_notifier.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_NOTIFIER_NAME',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_NOTIFIER_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=config&function=edit_form&form_name=config_udf',
		'icon' => 'config_fields.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_UDF',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_UDF_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=currency',
		'icon' => 'config_currencies.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_CURRENCY_NAME',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_CURRENCY_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=config&function=edit_form&form_name=config_tax',
		'icon' => 'config_tax.png',
		'name' => 'COM_RENTALOTPLUS_TAX',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_TAX_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=ttax',
		'icon' => 'config_tax.png',
		'name' => 'COM_RENTALOTPLUS_TTAX_RULES',
		'desc' => 'COM_RENTALOTPLUS_TTAX_RULES_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=odt',
		'icon' => 'config_text.png',
		'name' => 'COM_RENTALOTPLUS_ODT_TEMPLATES',
		'desc' => 'COM_RENTALOTPLUS_ODT_TEMPLATES_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=extra',
		'icon' => 'config_extras.png',
		'name' => 'COM_RENTALOTPLUS_EXTRAS',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_EXTRA_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=leadsource',
		'icon' => 'config_lead_sources.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_LEADSOURCE_NAME',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_LEADSOURCE_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=template',
		'icon' => 'config_text.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_TEMPLATE_NAME',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_TEMPLATE_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=config&function=config_discount',
		'icon' => 'config_discounts.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_DISCOUNT_NAME',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_DISCOUNT_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=voucher',
		'icon' => 'config_discounts.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_VOUCHER',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_VOUCHER_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=country',
		'icon' => 'config_countries.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_COUNTRY',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_COUNTRY_DESC'),
	array(
		'link' => LARP_COMPONENT_LINK.'&controller=config&function=edit_form&form_name=config_data_retention',
		'icon' => 'config_data_retention.png',
		'name' => 'COM_RENTALOTPLUS_CONFIG_DATA_RETENTION',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_DATA_RETENTION_DESC'));

// if rentalot data exists, show the import option

	if ($this->rentalot_free_status)
		$config_table[] = array(
		'link' => LARP_COMPONENT_LINK.'&controller=config&function=import_rentalot',
		'icon' => 'config_import.png',
		'name' => 'COM_RENTALOTPLUS_IMPORT',
		'desc' => 'COM_RENTALOTPLUS_CONFIG_IMPORT_DESC');

	echo '<form method="post" name="adminForm" id="adminForm">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="controller" value="config">';
	echo '<input type="hidden" name="view" value="config">';
	echo '<table class="table table-striped">';
	echo '<thead><tr><th></th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_CONFIG_NAME').'</th>';
    echo '<th>'.Text::_('COM_RENTALOTPLUS_CONFIG_DESC').'</th>';
	echo '</tr></thead>';
	foreach ($config_table as $config)
		{
		echo '<tr><td style="text-align:center;"><img src="'.LARP_ADMIN_ASSETS_URL.$config['icon'].'" alt=""></td>';
		echo '<td>'.HTMLHelper::link($config['link'], Text::_($config['name'])).'</td>';
		echo '<td>'.Text::_($config['desc']).'</td></tr>';
		}
	echo '</table></form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// Handle form-based config pages
//
function edit_form()
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	$title = self::get_title($this->form_name);
    ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_($title), 'lad.png');

	if ($this->form_name == 'config_general')
       	ToolbarHelper::custom('email_test', 'mail.png', '', 'COM_RENTALOTPLUS_TEST_EMAIL', false);
	ToolbarHelper::apply();
	ToolbarHelper::save();
	ToolbarHelper::cancel();

	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="config">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="function" value="'.$this->function.'">';
	echo '<input type="hidden" name="form_name" value="'.$this->form_name.'">';

// load the form and get the html for all the fieldsets that are not called 'translatables' - the translatable fields

	Form::addFieldPath(LARP_FORM_FIELD_PATH);
    try
        {
    	$form = Form::getInstance($this->form_name, LARP_FORMS_PATH.'/'.$this->form_name.'.xml');
        }
	catch (RuntimeException $e)
		{
        $app = Factory::getApplication();
        $app->enqueueMessage('Unable to load form '.$this->form_name.'.xml - '.$e->getMessage(), 'error');
		LARP_admin::viewEnd();
        return;
        }

// bind the config data to the form

	$form->bind($this->config_data);

	if (($this->form_name == 'config_book') && !Factory::getApplication()->getIdentity()->authorise('core.admin'))
		{
		$form->setValue('sb_document_dir', null, Text::_('JACTION_ADMIN_GLOBAL').' '.Text::_('JONLY'));
		$form->setFieldAttribute('sb_document_dir', 'readonly', 'true');
		}

// tabs?

    $form_has_tabs = false;
    $form_has_translations = false;
	$field_sets = $form->getFieldsets();
	foreach ($field_sets as $fieldset_name => $fieldset)
        {
        if (isset($fieldset->class) && (strstr($fieldset->class,'lad-fieldset-tab')))
            $form_has_tabs = true;        
        if ($fieldset_name == 'translatables')
            $form_has_translations = true;
        }
       
// translation tabs?

    $languages = LARP_Util::get_site_languages();
    $num_languages = count($languages);

    if ($form_has_translations && ($num_languages > 1))
        $translate_tabs = true;
    else
        $translate_tabs = false;
    
// initialise tabs

    if ($form_has_tabs || $translate_tabs)
        echo HTMLHelper::_('uitab.startTabSet','config_tabs', array('active' => 'details', 'recall' => true));
        
// forms can optionally specify tabs using the 'lad-fieldset-tab' class
// if a form uses tabs, all the fieldsets must use tabs, and the first one must be called 'details'
// if the form does not use tabs but does have translations, we force all the fieldsets into a tab called 'details'

    if (!$form_has_tabs && $translate_tabs)
        echo HTMLHelper::_('uitab.addTab', 'config_tabs', 'details', Text::_('COM_RENTALOTPLUS_DETAILS'));

	foreach ($field_sets as $fieldset_name => $fieldset)
        {
        if ($fieldset_name == 'translatables')              // don't render this fieldset yet (it must be the last fieldset in the form)
            break;
        if (isset($fieldset->class))
			if (strstr($fieldset->class,'lad-fieldset-tab'))
	            echo HTMLHelper::_('uitab.addTab', 'config_tabs', $fieldset_name, Text::_($fieldset->label));
			else
				{
				echo '<fieldset class="'.$fieldset->class.'">';
				if ($fieldset->label != '')
					echo '<legend>'.Text::_($fieldset->label).'</legend>';
				}
		echo $form->renderFieldset($fieldset_name);
        if (isset($fieldset->class))
			if (strstr($fieldset->class,'lad-fieldset-tab'))
	            echo HTMLHelper::_('uitab.endTab');
			else
				echo '</fieldset>';
        }
        
    if (!$form_has_tabs && $translate_tabs)
        echo HTMLHelper::_('uitab.endTab');
    
// if the form has a fieldset called 'translatables' and the site has multiple languages, draw the language tabs
// note that for values stored in the config table, the _translations array has a slightly different format from
// the _translations array in the other tables - _translations[$value_name][$tag]['value']
// instead of _translations[$tag][$value_name] in the other tables

    if ($translate_tabs)
        {
		$field_list = array();										// translatable fields in this config form
       	$fields = $form->getFieldset('translatables');              // get the fields of the 'translatables' fieldset
		foreach ($fields as $field)
			{
			$field_name = $field->name;                             // the field name with the xx_XX_ prepended
			$value_name = substr($field_name, 6);                   // the original field name without the xx_XX_
            $field_type = $form->getFieldAttribute($field_name,'type','');
			if ($field_type != 'note')                              // note fields don't have a value
				$field_list[] = $value_name;
			}
        foreach ($languages as $tag => $title)
            {
			$title = $tag.' '.self::make_langtab_icon($this->config_data, $field_list, $tag);
            echo HTMLHelper::_('uitab.addTab', 'config_tabs', $tag, $title);
            foreach ($fields as $field)
                {
    			$field_name = $field->name;                                       // the field name with the xx_XX_ prepended
				$lang_field_name = str_replace('xx_XX', $tag, $field_name);		  // e.g. 'fr_FR_description'
            	$form->setFieldAttribute($field_name, 'name', $lang_field_name);  // rename field            
                $value_name = substr($field_name, 6);                             // the original field name without the xx_XX_
				if (isset($this->config_data->_translations[$value_name][$tag]['value']))
					$field_value = $this->config_data->_translations[$value_name][$tag]['value'];
				else
					$field_value = $this->config_data->$value_name;
                $form->setValue($lang_field_name, null, $field_value);
				echo $form->renderField($lang_field_name);
    	        $form->setFieldAttribute($lang_field_name, 'name', $field_name);   // rename field back to xx_XX for next iteration
                }
            echo HTMLHelper::_('uitab.endTab');
            }
        }    
    if ($form_has_tabs || $translate_tabs)
        echo HTMLHelper::_('uitab.endTabSet');

	echo '</form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// Make a language tab icon
// - this one is different from the LARP_admin version because config translations have a different structure
//
static function make_langtab_icon($data, $field_list, $tag)
{
	if (!isset($data->_translations))
		return LARP_TRANSLATE_NONE;

	$empty_count = 0;
	$used_count = 0;
	foreach ($data->_translations as $config_item => $language_array)
		{
		if (!in_array($config_item, $field_list))
			continue;
		foreach ($language_array as $language => $value_array)
			{
			if ($language != $tag)
				continue;
			if (empty($value_array['value']))
				$empty_count ++;
			else
				$used_count ++;
			}
		}
	if ($used_count == 0)
		return LARP_TRANSLATE_NONE;
	if ($empty_count == 0)
		return LARP_TRANSLATE_FULL;
	return LARP_TRANSLATE_PARTIAL;	
}

//---------------------------------------------------------------------------------------------
// Handle importing data from free Rentalot
// - this function has two modes
// - mode 1: pre-import mode (when clicking on the import menu item), called by the display() function of the config controller
// - mode 2: post-import mode (after the import), called by the import_rentalot() function of the config controller
//
function import_rentalot()
{
	LARP_admin::addSubMenu('config');
	LARP_trace::trace("Config view import_rentalot()");
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_CONFIG_IMPORT_DESC'), 'lad.png');
	ToolbarHelper::cancel();
	LARP_admin::viewStart();

	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="config">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="function" value="import_rentalot">';
	echo '<input type="hidden" name="form_name" value="import_rentalot">';

	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('import_rentalot', LARP_FORMS_PATH.'/import_rentalot.xml');

// in mode 1, show the status, the 'Yes' field, and the import button

	if ($this->mode == 1)
		{
		echo '<fieldset class="lad-fieldset width-auto lad-border lad-left"><legend>Rentalot</legend>';
		echo $this->rentalot_free_details;
		echo '</fieldset>';
		echo '<div class="lad-left" style="width:100px;margin-top:120px"><span class="icon-arrow-right-4" style="font-size:100px;color:green"></span></div>';
		echo '<fieldset class="lad-fieldset width-auto lad-border lad-left"><legend>Rentalot Plus</legend>';
		echo $this->rentalot_plus_details;
		echo '</fieldset>';
		echo '<div style="clear:left;margin-top:10px">&nbsp;</div>';
		echo '<h3 class="alert alert-error">'.Text::_('COM_RENTALOTPLUS_DATA_WILL_BE_DELETED').'</h3>';
		echo $form->renderField('yes');
		echo $form->renderField('submit1');
		}

// in mode 2, just show the status of the two datasets and a Back button

	if ($this->mode == 2)
		{
		echo '<fieldset class="lad-fieldset width-auto lad-border lad-left"><legend>Rentalot</legend>';
		echo $this->rentalot_free_details;
		echo '</fieldset>';
		echo '<fieldset class="lad-fieldset width-auto lad-border lad-left"><legend>Rentalot Plus</legend>';
		echo $this->rentalot_plus_details;
		echo '</fieldset>';
		echo '<div style="clear:left;margin-top:10px">&nbsp;</div>';
		echo $form->renderField('submit2');
		}
	
	echo '</form>';
	LARP_admin::viewEnd();
}

//---------------------------------------------------------------------------------------------
// Show the config schedule page - this one is better as a table
//
function config_schedule()
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_CONFIG_SCHEDULE_NAME'), 'lad.png');
	ToolbarHelper::apply();
	ToolbarHelper::save();
	ToolbarHelper::cancel();	

// load the form definition
			
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('voucher_form', LARP_FORMS_PATH.'/config_schedule.xml');
	$form->bind($this->config_data);

	echo '<div class="lad-border-pad">';
	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="config">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="function" value="config_schedule">';
	echo '<input type="hidden" name="form_name" value="config_schedule">';

   	echo $form->renderField('security_deposit_option');    

    echo '<table class="table table-bordered table-condensed table-striped table-centered width-auto">';
    echo '<tr style="text-align:center"><td>'.Text::_('COM_RENTALOTPLUS_PAYMENT').'</td><td colspan="2">'.Text::_('COM_RENTALOTPLUS_AMOUNT').'</td><td colspan="2">'.Text::_('COM_RENTALOTPLUS_WHEN_DUE').'</td></tr>';
	for ($i=1; $i <= 4; $i++)
		{
		echo '<tr><td>'.$i.'</td>';
		echo '<td>'.$form->getInput('payment'.$i.'_amount').'</td>';
		echo '<td>'.$form->getInput('payment'.$i.'_type').'</td>';
		echo '<td>'.$form->getInput('payment'.$i.'_time').'</td>';
		echo '<td>'.$form->getInput('payment'.$i.'_time_type').'</td>';
		echo '</tr>';
		}
    echo '</table></form></div>';
	LARP_admin::viewEnd();
}

//---------------------------------------------------------------------------------------------
// Show the config discount page - this one is better as a table
//
function config_discount()
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_CONFIG_DISCOUNT_NAME'), 'lad.png');
	ToolbarHelper::apply();
	ToolbarHelper::save();
	ToolbarHelper::cancel();
		
	$discount_types = array ();
	$discount_types[DISCOUNT_PERCENT] = Text::_('COM_RENTALOTPLUS_PERCENT');
	$discount_types[DISCOUNT_FIXED] = Text::_('COM_RENTALOTPLUS_FIXED_AMOUNT');
	
	echo "\n".'<form method="post" name="adminForm" id="adminForm" class="form-horizontal" >';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="config">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="function" value="config_discount">';
	echo '<input type="hidden" name="form_name" value="config_discount">';
	
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('template_form', LARP_FORMS_PATH.'/config_discount.xml');
	$field_sets = $form->getFieldsets();

// Multi period discounts
//   discount config items take the form "t:n:x", where
//		t is the type of discount 0 (percentage) or 1 (fixed amount)
//		n is the number of periods
//		x is the amount
// these config items are created here, not at install time

	echo "\n".'<fieldset class="'.$field_sets['multi_period']->class.'">';
    echo '<legend>'.Text::_($field_sets['multi_period']->label).'</legend>';
    echo "<table>";
    echo '<tr><th>'.Text::_('COM_RENTALOTPLUS_PERIODS').'</td>';
    echo '<th> </th>';
    echo '<th style="text-align:center">'.Text::_('COM_RENTALOTPLUS_AMOUNT').'</th>';
    echo '<th> </th>';
    echo '<th style="text-align:center">'.Text::_('COM_RENTALOTPLUS_TYPE').'</th>';
    echo '</tr>';

    for ($i = 0; $i < LARP_MAX_DISCOUNT_NUM; $i ++)
        {
        $field_name = 'discount_'.$i;
        if (empty($this->config_data->$field_name))
            $discount_array = array(0 => '', 1 => '', 2 =>'');
        else
            $discount_array = explode(':',$this->config_data->$field_name);
    	$field_name = sprintf("num_periods_%02d",$i);
       	$form->setFieldAttribute('num_periods_xx', 'name', $field_name);            
        $form->setValue($field_name, null, $discount_array[1]);
		echo '<tr><td>'.$form->getInput($field_name).'</td>';
       	$form->setFieldAttribute($field_name, 'name', 'num_periods_xx');            
        echo '<td> </td>';
    	$field_name = sprintf("amount_%02d",$i);
       	$form->setFieldAttribute('amount_xx', 'name', $field_name);            
        $form->setValue($field_name, null, $discount_array[2]);
		echo '<td>'.$form->getInput($field_name).'</td>';
       	$form->setFieldAttribute($field_name, 'name', 'amount_xx');            
        echo '<td> </td>';
    	$field_name = sprintf("type_%02d",$i);
       	$form->setFieldAttribute('type_xx', 'name', $field_name);            
        $form->setValue($field_name, null, $discount_array[0]);
		echo '<td>'.$form->getInput($field_name).'</td>';
       	$form->setFieldAttribute($field_name, 'name', 'type_xx');            
        echo "</tr>";
        }
    echo "</tr></table>";
    echo "</fieldset>";
    
// Early Booking Discount

	$form->bind($this->config_data);
	echo "\n".'<fieldset class="'.$field_sets['early_booking']->class.'">';
    echo '<legend>'.Text::_($field_sets['early_booking']->label).'</legend>';
	echo $form->renderFieldset('early_booking');
	echo '</fieldset>';
    echo "</form>";
	LARP_admin::viewEnd();
}

//---------------------------------------------------------------------------------------------
// Show the config notifier page - this page is customised
//
function config_notifier()
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_CONFIG_NOTIFIER_NAME'), 'lad.png');
	ToolbarHelper::apply();
	ToolbarHelper::save();
	ToolbarHelper::cancel();	

// load the form definition and bind the data to it
			
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('voucher_form', LARP_FORMS_PATH.'/config_notifier.xml');
	$form->bind($this->config_data);

	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="config">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="function" value="config_notifier">';
	echo '<input type="hidden" name="form_name" value="config_notifier">';

   	echo $form->renderField('notifier_enabled');    
   	echo $form->renderField('remind_imported');    

    echo '<table class="table table-bordered table-striped width-auto">';
    echo '<tr><td colspan="2"></td><td>'.Text::_('COM_RENTALOTPLUS_CONFIG_DAYS_BEFORE').'</td></tr>';
    echo '<tr><td>'.Text::_('COM_RENTALOTPLUS_CONFIG_PAYMENT_REMINDERS_ADMIN').'</td><td>'.$form->getInput('remind_payments_admin').'</td><td>'.$form->getInput('remind_payments_admin_days_before').'</td></tr>';
    echo '<tr><td>'.Text::_('COM_RENTALOTPLUS_CONFIG_PAYMENT_REMINDERS_CLIENT').'</td><td>'.$form->getInput('remind_payments_client').'</td><td>'.$form->getInput('remind_payments_client_days_before').'</td></tr>';
    echo '<tr><td>'.Text::_('COM_RENTALOTPLUS_CONFIG_ARRIVAL_REMINDERS_ADMIN').'</td><td>'.$form->getInput('remind_arrival_admin').'</td><td>'.$form->getInput('remind_arrival_admin_days_before').'</td></tr>';
    echo '<tr><td>'.Text::_('COM_RENTALOTPLUS_CONFIG_ARRIVAL_REMINDERS_CLIENT').'</td><td>'.$form->getInput('remind_arrival_client').'</td><td>'.$form->getInput('remind_arrival_client_days_before').'</td></tr>';
    echo '<tr><td>'.Text::_('COM_RENTALOTPLUS_CONFIG_DEPARTURE_REMINDERS_ADMIN').'</td><td>'.$form->getInput('remind_departure_admin').'</td><td>'.$form->getInput('remind_departure_admin_days_before').'</td></tr>';
    echo '<tr><td>'.Text::_('COM_RENTALOTPLUS_CONFIG_DEPARTURE_REMINDERS_CLIENT').'</td><td>'.$form->getInput('remind_departure_client').'</td><td>'.$form->getInput('remind_departure_client_days_before').'</td></tr>';
    echo '</table></form>';

	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// Map config functions to language strings for the page title
//
static function get_title($function)
{
    switch ($function)
        {
        case 'config_general':  return 'COM_RENTALOTPLUS_CONFIG_GENERAL_NAME';
	    case 'config_notifier': return 'COM_RENTALOTPLUS_CONFIG_NOTIFIER_NAME';
	    case 'config_map':      return 'COM_RENTALOTPLUS_CONFIG_MAP_NAME';
	    case 'config_enq':      return 'COM_RENTALOTPLUS_CONFIG_ENQUIRY_NAME';
        case 'config_udf':      return 'COM_RENTALOTPLUS_CONFIG_UDF';
        case 'config_avail':    return 'COM_RENTALOTPLUS_CONFIG_CLASSIC_NAME';
        case 'config_book':     return 'COM_RENTALOTPLUS_CONFIG_SELFBOOK_NAME';
		case 'config_tax':      return 'COM_RENTALOTPLUS_TAX';
		case 'config_data_retention': return 'COM_RENTALOTPLUS_CONFIG_DATA_RETENTION';
        return $function;
        }
}

}