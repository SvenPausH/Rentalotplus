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
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Toolbar\ToolbarHelper;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/email_helper.php';

class RentalotplusViewTemplate extends HtmlView
{

//-------------------------------------------------------------------------------
// Show the list of templates
//
function display($tpl = null)
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_CONFIG_TEMPLATE_NAME'), 'lad.png');
	ToolbarHelper::addNew();
	ToolbarHelper::editList();
	ToolbarHelper::custom('edithtml', 'file-2.png', 'file-2.png', 'JTOOLBAR_EDIT_HTML', true);
	ToolbarHelper::deleteList();
	ToolbarHelper::cancel('cancellist');

// get the filter states

	$app = Factory::getApplication();
	$search = $app->getUserStateFromRequest(LARP_COMPONENT.'.text_search','text_search','','string');
	$filter_category = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_category','filter_category',0,'int');
    $template_types = array();
    $template_types[0] = Text::_('COM_RENTALOTPLUS_ALL_TEMPLATES');
    $template_types[CONFIG_CATEGORY_TEMPLATE_USER] = Text::_('COM_RENTALOTPLUS_CONFIG_TEMPLATE_USER');
    $template_types[CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT] = Text::_('COM_RENTALOTPLUS_CONFIG_TEMPLATE_EMAIL_USER');
    $template_types[CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN] = Text::_('COM_RENTALOTPLUS_CONFIG_TEMPLATE_EMAIL_ADMIN');
    $template_types[CONFIG_CATEGORY_TEMPLATE_TEXT_NO_MERGE] = Text::_('COM_RENTALOTPLUS_TEXT');
    $template_types[CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE] = Text::_('COM_RENTALOTPLUS_CONFIG_TEMPLATE_TEXT_MERGE');
    $template_types[CONFIG_CATEGORY_MY_BOOKING_TEMPLATE] = Text::_('COM_RENTALOTPLUS_MY_BOOKING_TEMPLATE');
    $template_select_html = LARP_admin::make_list('filter_category',$filter_category, $template_types, 'ladj-change-submit');

// filter the list

    if (!empty($search))
        foreach ($this->template_list as $key => $template) 
            if (!stristr(json_encode($template), $search))    // if the template does not include the search term ...
                unset($this->template_list[$key]);            // .. remove it from the array

// re-order the list

	foreach ($this->template_list as &$row) 
        {
        switch ($row->category)
            {
            case CONFIG_CATEGORY_TEMPLATE_USER:             $row->_order = 1; break;
            case CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN:  $row->_order = 2; break;
            case CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT: $row->_order = 3; break;
            case CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE:       $row->_order = 4; break;
            case CONFIG_CATEGORY_TEMPLATE_TEXT_NO_MERGE:    $row->_order = 5; break;
            case CONFIG_CATEGORY_MY_BOOKING_TEMPLATE:       $row->_order = 6; break;
            default:                                        $row->_order = 0;
            }
        }
    unset($row);    // unset loop variable after foreach by reference - https://bugs.php.net/bug.php?id=29992
    usort($this->template_list, array(self::class, 'usort_cmp_func'));

	HTMLHelper::_('bootstrap.tooltip', '.hasTooltip', ['trigger' => 'hover focus']);
	echo '<form method="get" name="adminForm" id="adminForm" class="lad-filterform">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="boxchecked" value="0">';
	echo '<input type="hidden" name="controller" value="template">';
	
	echo '<table class="table table-striped">';
	echo '<thead><tr><th></th><th style="width:20px"></th>';
    echo '<th>'.Text::_('COM_RENTALOTPLUS_TYPE').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_NAME').'</th>';
	echo '<th>'.Text::_('JGLOBAL_DESCRIPTION').'</th>';
	echo '</tr></thead>';
	echo '<tbody>';

	echo '<div>&nbsp;<div class="lad-filterform-left">';
	$icon = '<span class="icon-search lad-list-icon"></span>';
	echo '<span class="hasTooltip" title="'.Text::_('JSEARCH_FILTER').'">'.$icon.'</span>';
    echo ' <input type="text" class="form-control lad-input-inline input-large" name="text_search" id="text_search" value="'.$search.'">';
    echo ' <button type="button" class="btn btn-primary ladj-click-submit">'.Text::_('COM_RENTALOTPLUS_GO').'</button>';
	echo '</div>';
	echo '<div class="lad-filterform-right">';
    echo $template_select_html;
    echo ' <button type="button" class="btn btn-primary ladj-click-submit" data-task="reset_search">'.Text::_('JSEARCH_RESET').'</button>';
	echo '</div></div>';

	foreach ($this->template_list as $i => $row) 
		{
        $template_details = self::get_template_details($row);
        $description = $template_details['description'];
        if ($description == '')
            $description = $row->subject;
		$link = LARP_COMPONENT_LINK.'&task=edit&controller=template&cid[]='.$row->id;
		$checked = HTMLHelper::_('grid.id', $i, $row->id);
		if ($template_details['fixed_name'])
			echo '<tr class="rpj-no-delete">';			// system templates cannot be deleted
		else
			echo '<tr>';
		echo '<td style="text-align:center">'.$checked.'</td>';
		echo '<td style="text-align:center">'.$template_details['image'].'</td>';
		echo '<td>'.$template_details['type_name'].'</td>';
		echo '<td>'.HTMLHelper::link($link, $template_details['name']).'</td>';
		echo '<td>'.$description.'</td>';
		echo "</tr>\n";
		}
        
	echo '</tbody></table></form>';
	LARP_admin::viewEnd();	
}

static function usort_cmp_func($a, $b)
{
    if ($a->_order > $b->_order)
        return 1;
    else
        return -1;
}

//-------------------------------------------------------------------------------
// Edit a template
//
function edit()
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
    $template_details = self::get_template_details($this->template_data);
	if (empty($this->template_data->id))					// creating a new record
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_TEMPLATE').' ['.Text::_('JTOOLBAR_NEW').']', 'lad.png');
	else
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_TEMPLATE').' '.$this->template_data->id.', '.$template_details['name'], 'lad.png');
	ToolbarHelper::apply();
	ToolbarHelper::save();
    ToolbarHelper::cancel();
		        
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('template_form', LARP_FORMS_PATH.'/config_template.xml');
	$form->bind($this->template_data);

	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="id" value="'.$this->template_data->id.'">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="controller" value="template">';
	echo '<input type="hidden" name="editor" value="'.$this->editor.'">';
	
    echo HTMLHelper::_('uitab.startTabSet','myTab', array('active' => 'tab1', 'recall' => true));
    echo HTMLHelper::_('uitab.addTab', 'myTab', 'tab1', Text::_('COM_RENTALOTPLUS_DETAILS'));
    
    if (empty($this->template_data->id))
		echo $form->renderField('category');    // render as select list
    else
        {
		$form->setFieldAttribute('category', 'type', 'ladinfo');
		$form->setValue('category', null, $template_details['type_name']);
		echo $form->renderField('category');  	// render as ladinfo
        echo '<input type="hidden" name="category" id="category" value="'.$this->template_data->category.'">';
        }

    if ($template_details['fixed_name'])
		$form->setFieldAttribute('name', 'type', 'hidden');
    echo $form->renderField('name');

	$form->setValue('description', null, $template_details['description']);    // one or other of these will be hidden
    echo $form->renderField('description');

	$form->setValue('_description', null, $template_details['description']);    // one or other of these will be hidden
    echo $form->renderField('_description');

    echo $form->renderField('auto');

    echo $form->renderField('subject');

    if ($this->editor == 'edithtml')              // 'edit' or 'edithtml'
        {
		$form->setFieldAttribute('template_text', 'editor', 'codemirror|none');
        $form->setFieldAttribute('xx_XX_template_text', 'editor', 'codemirror|none');
        }
	$form->setValue('template_text', null, $this->template_data->value);
    echo $form->getLabel('template_text');
    echo $form->getInput('template_text');

    echo HTMLHelper::_('uitab.endTab');
    
// If this is a mergeable template show the variable list
	
	if ($template_details['mergeable'])
        {
        echo HTMLHelper::_('uitab.addTab', 'myTab', 'vars', Text::_('COM_RENTALOTPLUS_TEMPLATE_VARIABLES'));
		echo $this->variable_key();
        echo HTMLHelper::_('uitab.endTab');
        }
        
// if we have multiple languages, draw the language tabs

    $languages = LARP_Util::get_site_languages();
    $num_languages = count($languages);
    if ($num_languages > 1)
        {
        foreach ($languages as $tag => $title)
            {
			$title = $tag.' '.LARP_admin::make_langtab_icon($this->template_data, $tag);
            echo HTMLHelper::_('uitab.addTab', 'myTab', $tag, $title);
        	$fields = $form->getFieldset('translatables');              // get the fields of the 'translatables' fieldset
            foreach ($fields as $field)
                {
    			$field_name = $field->name;                             		  // the field name with the xx_XX_ prepended
				$lang_field_name = str_replace('xx_XX', $tag, $field_name);		  // e.g. 'fr_FR_description'
            	$form->setFieldAttribute($field_name, 'name', $lang_field_name);  // rename field            
                $value_name = substr($field_name, 6);                             // the original field name without the xx_XX_
                if ($value_name == 'template_text')
                    $value_name = 'value';
                if (isset($this->template_data->_translations[$tag][$value_name]))
                    $field_value = $this->template_data->_translations[$tag][$value_name];
                else
                    $field_value = '';
                $form->setValue($lang_field_name, null, $field_value);
		        $type = $field->getAttribute('type','');
				if ($type == 'editor')
            		{
            		echo $form->getLabel($lang_field_name);
            		echo $form->getInput($lang_field_name);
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

//-------------------------------------------------------------------------------
// Make a language tab title
// - this one is different from the LARP_admin version because the translatable fields depend on the template type
// - some types have subject and text, some just have text
//
static function make_langtab_icon($data, $tag)
{
	if (!isset($data->_translations[$tag]))
		return LARP_TRANSLATE_NONE;

	$empty_count = 0;
	$used_count = 0;

    if (empty($data->_translations[$tag]['value']))
        $empty_count ++;
    else
        $used_count ++;

    if ( ($data->category == CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT) 
    || ($data->category == CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN)
    || ($data->category == CONFIG_CATEGORY_TEMPLATE_USER) )
        {
        if (empty($data->_translations[$tag]['subject']))
            $empty_count ++;
        else
            $used_count ++;
        }

    if ($data->category == CONFIG_CATEGORY_MY_BOOKING_TEMPLATE)
        {
        if (empty($data->_translations[$tag]['name']))
            $empty_count ++;
        else
            $used_count ++;
        }

	if ($used_count == 0)
		return LARP_TRANSLATE_NONE;
	if ($empty_count == 0)
		return LARP_TRANSLATE_FULL;
	return LARP_TRANSLATE_PARTIAL;	
}

//--------------------------------------------------------------------	
// Get details of the template type
//
function get_template_details($template_data)
{
    $details = array();
    switch ($template_data->category)
        {
        case CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT:
            $details['icon'] = '<span class="icon-mail lad-list-icon" style="color:green"></span>';
            $details['type_name'] = Text::_('COM_RENTALOTPLUS_CONFIG_TEMPLATE_EMAIL_USER');
            $details['mergeable'] = true;
            $details['fixed_name'] = true;
            $details['name'] = Text::_('COM_RENTALOTPLUS_'.$template_data->name);
            $details['description'] = Text::_('COM_RENTALOTPLUS_'.$template_data->name.'_DESC');
            break;
        case CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN:
            $details['icon'] = '<span class="icon-mail lad-list-icon" style="color:brown"></span>';
            $details['type_name'] = Text::_('COM_RENTALOTPLUS_CONFIG_TEMPLATE_EMAIL_ADMIN');
            $details['mergeable'] = true;
            $details['fixed_name'] = true;
            $details['name'] = Text::_('COM_RENTALOTPLUS_'.$template_data->name);
            $details['description'] = Text::_('COM_RENTALOTPLUS_'.$template_data->name.'_DESC');
            break;
        case CONFIG_CATEGORY_TEMPLATE_USER:
            $details['icon'] = '<span class="icon-mail lad-list-icon" style="color:#1e88e5"></span>';
            $details['type_name'] = Text::_('COM_RENTALOTPLUS_CONFIG_TEMPLATE_USER');
            $details['mergeable'] = true;
            $details['fixed_name'] = false;
            $details['name'] = $template_data->name;
            $details['description'] = $template_data->description;
            break;
        case CONFIG_CATEGORY_TEMPLATE_TEXT_NO_MERGE:
            $details['icon'] = '<span class="icon-file-2 lad-list-icon" style="color:#1e88e5"></span>';
            $details['type_name'] = Text::_('COM_RENTALOTPLUS_TEXT');
            $details['mergeable'] = false;
            $details['fixed_name'] = true;
            $details['name'] = Text::_('COM_RENTALOTPLUS_'.$template_data->name);
            $details['description'] = Text::_('COM_RENTALOTPLUS_'.$template_data->name.'_DESC');
            break;
        case CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE:
            $details['icon'] = '<span class="icon-file-2 lad-list-icon" style="color:darkblue"></span>';
            $details['type_name'] = Text::_('COM_RENTALOTPLUS_CONFIG_TEMPLATE_TEXT_MERGE');
            $details['mergeable'] = true;
            $details['fixed_name'] = true;
            $details['name'] = Text::_('COM_RENTALOTPLUS_'.$template_data->name);
            $details['description'] = Text::_('COM_RENTALOTPLUS_'.$template_data->name.'_DESC');
            break;
        case CONFIG_CATEGORY_MY_BOOKING_TEMPLATE:
            if ($template_data->auto)
                {
                $details['icon'] = '<span class="icon-file-2 lad-list-icon" style="color:red"></span>';
                $details['type_name'] = Text::_('COM_RENTALOTPLUS_MY_BOOKING_TEMPLATE').' ('.Text::_('JGLOBAL_AUTO').')';
                }
            else
                {
                $details['icon'] = '<span class="icon-file-2 lad-list-icon" style="color:orange"></span>';
                $details['type_name'] = Text::_('COM_RENTALOTPLUS_MY_BOOKING_TEMPLATE');
                }
            if ($template_data->name == 'More Booking Details')
                {
                if ($template_data->auto)
                    $details['icon'] = '<span class="icon-comments lad-list-icon" style="color:red"></span>';
                else
                    $details['icon'] = '<span class="icon-comments lad-list-icon" style="color:orange"></span>';
                }
            $details['mergeable'] = true;
            $details['fixed_name'] = false;
            $details['name'] = $template_data->name;
            $details['description'] = $template_data->description;
            break;
        default:                            // here for a "New"
            $details['icon'] = '';
            $details['type_name'] = '';
            $details['mergeable'] = true;
            $details['fixed_name'] = false;
            $details['name'] = '';
            $details['description'] = '';
            break;
        }
        
	$details['image'] = '<span>'.$details['icon'].'</span>';
    return $details;
}

//--------------------------------------------------------------------	
// make the variable list
// For the enquiry acknowledgement text, there are a lot less variables
//
function variable_key($more_keys = array())
{
	HTMLHelper::_('bootstrap.tooltip', 'span.hasTooltip', ['trigger' => 'hover focus']);
	Text::script('COM_RENTALOTPLUS_COPY');	
	Text::script('COM_RENTALOTPLUS_COPIED');	    
    $app = Factory::getApplication();
    $sitename = $app->get('sitename');
    
// this group is the variables for enquiries    
    $keys_1 = array(
        T_ANREDE      => Text::_('COM_RENTALOTPLUS_SALUTATION_FEMALE').' / '.Text::_('COM_RENTALOTPLUS_SALUTATION_MALE'),
        T_NAME        => Text::_('COM_RENTALOTPLUS_NAME_FULL'),
        T_SALUTATION  => Text::_('COM_RENTALOTPLUS_SALUTATION'),
        T_TITLE       => Text::_('COM_RENTALOTPLUS_TITLE'),
        T_FORENAME    => Text::_('COM_RENTALOTPLUS_FORENAME'),
        T_INITIAL     => Text::_('COM_RENTALOTPLUS_INITIAL'),
        T_FORENAMES   => Text::_('COM_RENTALOTPLUS_FORENAMES'),
        T_SURNAME     => Text::_('COM_RENTALOTPLUS_SURNAME'),
        T_EMAIL       => Text::_('JGLOBAL_EMAIL'),
        T_UNIT_NAME   => Text::_('COM_RENTALOTPLUS_UNIT_NAME'),
        T_START_DATE  => Text::_('COM_RENTALOTPLUS_ARRIVAL'),
        T_END_DATE    => Text::_('COM_RENTALOTPLUS_DEPARTURE'),
        T_START_DAY   => Text::_('COM_RENTALOTPLUS_START_DAY'),
        T_END_DAY     => Text::_('COM_RENTALOTPLUS_END_DAY'),
        T_NIGHTS      => Text::_('COM_RENTALOTPLUS_NUMBER_OF_NIGHTS'),
        T_DAYS        => Text::_('COM_RENTALOTPLUS_NUMBER_OF_DAYS'),
        T_B_NOTES     => Text::_('COM_RENTALOTPLUS_NOTES'),
        T_UDF1        => Text::_('COM_RENTALOTPLUS_CONFIG_UDF'),
        T_UDL1        => Text::_('COM_RENTALOTPLUS_CONFIG_LIST_FIELD'),
		T_LEAD_SOURCE => Text::_('COM_RENTALOTPLUS_LEADSOURCE'),
        T_SITE_URL    => Uri::root(),
        T_DATE_TODAY  => Text::_('COM_RENTALOTPLUS_DATE_TODAY'),
        T_DATE_TIME   => Text::_('COM_RENTALOTPLUS_DATE_TIME'),
        T_SITE_NAME   => $sitename,
        T_PG_INV_LINK => Text::_('COM_RENTALOTPLUS_PG_INVOICE_LINK')
        );

// all other templates also include this group
    $keys_2 = array(
		T_ADDRESS          => Text::_('COM_RENTALOTPLUS_FULL_ADDRESS'),
		T_ADDRESS1         => Text::_('COM_RENTALOTPLUS_ADDRESS1'),
		T_ADDRESS2         => Text::_('COM_RENTALOTPLUS_ADDRESS2'),
		T_CITY             => Text::_('COM_RENTALOTPLUS_CITY'),
		T_COUNTY           => Text::_('COM_RENTALOTPLUS_COUNTY'),
		T_POSTCODE         => Text::_('COM_RENTALOTPLUS_POSTCODE'),
		T_COUNTRY          => Text::_('COM_RENTALOTPLUS_COUNTRY'),
		T_HOME_PHONE       => Text::_('COM_RENTALOTPLUS_HOME_PHONE'),
		T_MOBILE_PHONE     => Text::_('COM_RENTALOTPLUS_MOBILE_PHONE'),
		T_B_REF            => Text::_('COM_RENTALOTPLUS_BOOKING_REF'),
		T_B_DETAILS        => Text::_('COM_RENTALOTPLUS_COMBINED_DETAILS'),
		'%T_ITEM_NAME%'    => Text::_('COM_RENTALOTPLUS_ODT_ITEM_NAME'),
		'%T_ITEM_PRICE%'   => Text::_('COM_RENTALOTPLUS_ODT_ITEM_PRICE'),
		T_EXTRAS           => Text::_('COM_RENTALOTPLUS_EXTRAS'),
		T_TOURIST_TAX_DETAIL => Text::_('COM_RENTALOTPLUS_TOURIST_TAX').' '.Text::_('COM_RENTALOTPLUS_DETAILS'),
		T_MYBOOKING_LINK   => Text::_('COM_RENTALOTPLUS_MY_BOOKING_LINK'),
		T_VOUCHER_CODE     => Text::_('COM_RENTALOTPLUS_VOUCHER'),
        T_DISCOUNT         => Text::_('COM_RENTALOTPLUS_DISCOUNT'),
		T_FULL_PRICE       => Text::_('COM_RENTALOTPLUS_FULL_PRICE'),
        T_FULL_NET         => Text::_('COM_RENTALOTPLUS_FULL_PRICE').' '.Text::_('COM_RENTALOTPLUS_NET'),
        T_FULL_TAX         => Text::_('COM_RENTALOTPLUS_FULL_PRICE').' '.Text::_('COM_RENTALOTPLUS_TAX'),
		T_NIGHT_PRICE      => Text::_('COM_RENTALOTPLUS_NIGHT_PRICE'),
		T_BASE_PRICE       => Text::_('COM_RENTALOTPLUS_BASE_PRICE'),
        T_BASE_NET         => Text::_('COM_RENTALOTPLUS_BASE_PRICE').' '.Text::_('COM_RENTALOTPLUS_NET'),
        T_BASE_TAX         => Text::_('COM_RENTALOTPLUS_BASE_PRICE').' '.Text::_('COM_RENTALOTPLUS_TAX'),
        T_UOPA_AMOUNT      => Text::_('COM_RENTALOTPLUS_OCCUPANCY_ADJUSTMENT').', '.Text::_('COM_RENTALOTPLUS_AMOUNT'),
        T_UOPA_PEOPLE      => Text::_('COM_RENTALOTPLUS_OCCUPANCY_ADJUSTMENT').', '.Text::_('COM_RENTALOTPLUS_NUMBER_OF_PEOPLE'),
		T_EXTRAS_PRICE     => Text::_('COM_RENTALOTPLUS_TOTAL_EXTRAS'),
        T_EXTRAS_NET       => Text::_('COM_RENTALOTPLUS_EXTRAS').' '.Text::_('COM_RENTALOTPLUS_NET'),
        T_EXTRAS_TAX       => Text::_('COM_RENTALOTPLUS_EXTRAS').' '.Text::_('COM_RENTALOTPLUS_TAX'),
        T_TOURIST_TAX      => Text::_('COM_RENTALOTPLUS_TOURIST_TAX'),
        T_TOTAL_PRICE      => Text::_('COM_RENTALOTPLUS_TOTAL_PRICE'),
        T_TOTAL_NET        => Text::_('COM_RENTALOTPLUS_TOTAL_PRICE').' '.Text::_('COM_RENTALOTPLUS_NET'),
        T_TOTAL_TAX        => Text::_('COM_RENTALOTPLUS_TOTAL_PRICE').' '.Text::_('COM_RENTALOTPLUS_TAX'),
        T_DEPOSIT          => Text::_('COM_RENTALOTPLUS_SECURITY_DEPOSIT'),    
		T_TOTAL_COST       => Text::_('COM_RENTALOTPLUS_TOTAL_COST'),
		T_AMOUNT_PAID      => Text::_('COM_RENTALOTPLUS_AMOUNT_PAID'),
		T_TOTAL_DUE        => Text::_('COM_RENTALOTPLUS_TOTAL_OUTSTANDING'),
		T_TOTAL_DUE_NOW    => Text::_('COM_RENTALOTPLUS_TOTAL_OUTSTANDING_NOW'),
		T_AMOUNT_DUE       => Text::_('COM_RENTALOTPLUS_NEXT_AMOUNT_DUE'),
		T_DATE_DUE         => Text::_('COM_RENTALOTPLUS_NEXT_DATE_DUE'),
		T_PAYMENT_AMOUNT_1 => Text::_('COM_RENTALOTPLUS_PAYMENT').' 1 '.Text::_('COM_RENTALOTPLUS_AMOUNT'),
		T_PAYMENT_DATE_1   => Text::_('COM_RENTALOTPLUS_PAYMENT').' 1 '.Text::_('COM_RENTALOTPLUS_DUE_DATE'),
		T_PAYMENT_AMOUNT_2 => Text::_('COM_RENTALOTPLUS_PAYMENT').' 2 '.Text::_('COM_RENTALOTPLUS_AMOUNT'),
		T_PAYMENT_DATE_2   => Text::_('COM_RENTALOTPLUS_PAYMENT').' 2 '.Text::_('COM_RENTALOTPLUS_DUE_DATE'),
		T_PAYMENT_AMOUNT_3 => Text::_('COM_RENTALOTPLUS_PAYMENT').' 3 '.Text::_('COM_RENTALOTPLUS_AMOUNT'),
		T_PAYMENT_DATE_3   => Text::_('COM_RENTALOTPLUS_PAYMENT').' 3 '.Text::_('COM_RENTALOTPLUS_DUE_DATE'),
		T_PAYMENT_AMOUNT_4 => Text::_('COM_RENTALOTPLUS_PAYMENT').' 4 '.Text::_('COM_RENTALOTPLUS_AMOUNT'),
		T_PAYMENT_DATE_4   => Text::_('COM_RENTALOTPLUS_PAYMENT').' 4 '.Text::_('COM_RENTALOTPLUS_DUE_DATE'),
		T_NUM_ADULTS       => Text::_('COM_RENTALOTPLUS_NUMBER_OF_ADULTS'),
		T_NUM_REDUCED      => Text::_('COM_RENTALOTPLUS_NUMBER_REDUCED'),
		T_NUM_CHILDREN     => Text::_('COM_RENTALOTPLUS_NUMBER_OF_CHILDREN'),
		T_NUM_BABIES       => Text::_('COM_RENTALOTPLUS_NUMBER_OF_BABIES'),
		T_NUM_PEOPLE       => Text::_('COM_RENTALOTPLUS_NUMBER_OF_PEOPLE'),
		T_GUESTS           => Text::_('COM_RENTALOTPLUS_GUESTS_TEXT'),
        T_BOOKING_DATE     => Text::_('COM_RENTALOTPLUS_DATE_BOOKED'));
    
    if (in_array($this->template_data->name, array('TEMPLATE_ENQ_ACKNOWLEDGE_TEXT', 'TEMPLATE_ENQUIRY_ADMIN', 'TEMPLATE_ENQUIRY_USER')))
        $keys = $keys_1;
    else
        $keys = array_merge($more_keys, $keys_1, $keys_2);

    $num_keys = count($keys);
    $max = ceil($num_keys / 3);     // split them into 3 panels
    $keypanel = '<h5>'.Text::_('COM_RENTALOTPLUS_CLICK_TO_COPY').'</h5>';
    $keypanel .= '<fieldset class="lad-fieldset width-auto">';
	$keypanel .= '<table class="table table-striped table-bordered table-condensed width-auto">';
    $i = 0;
    foreach ($keys as $key => $value)
        {
        $keypanel .= '<tr><td><span class="hasTooltip lad-key ladj-copy-to-clipboard" title="'.Text::_('COM_RENTALOTPLUS_COPY').'">'.$key.'</span></td><td>'.$value.'</td></tr>';            
        $i ++;
        if ($i == $max)
            {
            $keypanel .= '</table></fieldset>'; 
            $keypanel .= '<fieldset class="lad-fieldset width-auto">';
            $keypanel .= '<table class="table table-striped table-bordered table-condensed width-auto">';
            $i = 0;
            }            
        }
	$keypanel .= '</table>';
    $keypanel .= '</fieldset>'; 
    $keypanel .= '<fieldset class="lad-fieldset width-auto lad-border">';
    $keypanel .= '<p class="lad-larger lad-emphasis">'.Text::_('COM_RENTALOTPLUS_OPTIONAL_TEXT').': { ... }</p>';
    $text = Text::_('COM_RENTALOTPLUS_TEXT');
    $keypanel .= '<p class="lad-larger lad-emphasis">'.Text::_('COM_RENTALOTPLUS_CONDITIONAL_TEXT').': %IF("'.$text.' 1", "= | != | > | < | >= | <= | IN | !IN", "'.$text.' 2", "'.Text::_('JYES').'", "'.Text::_('JNO').'")%</p>';
    $keypanel .= '</fieldset>'; 
    return $keypanel;            
}

}