<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\Filter\InputFilter;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/config_base.php';

class RentalotplusModelConfig extends RentalotplusModelConfig_Base
{
var $_data = null;
var $template_list = null;
var $errors;
var $warnings;

//-------------------------------------------------------------------------------
// initialise the data - this is used when creating new user templates
//
function initData($category)	
{
	$this->_data = new stdClass();
	$this->_data->id = 0;
	$this->_data->category = $category;
	$this->_data->name = '';
	$this->_data->description = '';
	$this->_data->subject = '';
	$this->_data->value = '';
	$this->_data->auto = 0;
	$this->_data->translations = '';
	return $this->_data;
}

//------------------------------------------------------------------
// Get all the config data for config maintenance in the back end
//
function getAll()
{
	$query = "Select * from `#__rentalot_plus_config`";

	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
   		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return $rows;       // can only be false
		}
	
   	$this->_data = new stdClass();
	
    foreach ($rows as $row)
        {
		$name = $row->name;
		$this->_data->$name = $row->value;
        }

// add an array of all existing translations

   	$this->_data->_translations = array();
    foreach ($rows as $row)
        {
		$name = $row->name;
        if (!empty($row->translations))
            $this->_data->_translations[$name] = unserialize($row->translations, ['allowed_classes' => ['stdClass']]);
        }
        
//    LARP_trace::trace("config getAll() returning: ".print_r($this->_data,true));
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Check whether an entry with the given name already exists
//
function _exists($name)
{
	$query = "SELECT COUNT(*) FROM `#__rentalot_plus_config` WHERE `name` = ".$this->_db->Quote($name);
	$count = $this->ladb_loadResult($query);

	if ($count === 0)
		return false;

	if ($count > 0)
		return true;
	else
		return false;

}

//-------------------------------------------------------------------------------
// Get a list of Templates
//
function getTemplateList($categories, $auto=false, $language_tag='')
{
	$query = 'Select * From `#__rentalot_plus_config`';
    $query_where = ' WHERE `category` IN ('.$categories.')';        
    if ($auto)
        $query_where .= " AND `auto` = '1'";        
    $query_order = ' Order by `category`, `name`';
    $query .= $query_where.$query_order;
	$this->template_list = $this->ladb_loadObjectList($query);
	if ($this->template_list === false)
        {
        LARP_trace::trace($query.' '.$this->ladb_error_text);
        if ($this->app->isClient('administrator'))
    		$this->app->enqueueMessage($this->ladb_error_text, 'error');
        return false;
        }
        
    foreach ($this->template_list as &$row)
        $row->_translations = unserialize($row->translations, ['allowed_classes' => ['stdClass']]);
        
    if ($language_tag == '')     // no need to translate
        return true;

    foreach ($this->template_list as &$row)
		{
        if (!empty($row->_translations[$language_tag]['value']))
            $row->value = $row->_translations[$language_tag]['value'];
        if (!empty($row->_translations[$language_tag]['subject']))
            $row->subject = $row->_translations[$language_tag]['subject'];
        if (!empty($row->_translations[$language_tag]['name']))
            $row->name = $row->_translations[$language_tag]['name'];
		}
	return true;
}

//-------------------------------------------------------------------------------
// Delete (can only delete user defined templates)
//
function delete()
{
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get( 'cid', array(), 'ARRAY' );
	$cids = ArrayHelper::toInteger($cids);
    $can_delete = array(CONFIG_CATEGORY_TEMPLATE_USER, CONFIG_CATEGORY_MY_BOOKING_TEMPLATE);

	foreach ($cids as $cid)
		{
        $row = $this->getOne($cid);
		if ($row === false)
			continue;
			
		if (!in_array($row->category, $can_delete))
			{
			$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_TEMPLATE_NO_DELETE_DEFAULT'), 'error');
			return false;
			}

		$query = "DELETE FROM `#__rentalot_plus_config` WHERE `id` = $cid";
					
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
		
	return true;
}

//-------------------------------------------------------------------------------
// Get an array of all Templates for the dropdown Template selector
// If $extra is non-blank, it is added as an extra item in the array
//
function getTemplateArray($key, $extra='')
{
    $templates = array();
	$query = 'SELECT `id`, `category`, `name` FROM `#__rentalot_plus_config`
				WHERE `category` IN ('.$key.') 
				ORDER BY `category`, `name`';
	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return $templates;
		}
	if ($extra != '')
		$templates[0] = $extra;
	foreach ($rows as $row)
		switch ($row->category)
			{
            case CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT:
            case CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN:
            case CONFIG_CATEGORY_TEMPLATE_TEXT_NO_MERGE:
            case CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE:
                $templates[$row->id] = Text::_('COM_RENTALOTPLUS_'.$row->name);
                break;
            default:
                $templates[$row->id] = $row->name;
			}
	return $templates;
}

//-------------------------------------------------------------------------------
// Get an array of all front end languages for the dropdown language selector
// If $extra is non-blank, it is added as an extra item in the array
//
function getLanguageArray($extra='')
{
	$langs = array();
    $published_languages = LARP_Util::get_site_languages();
    if (count($published_languages) <= 1)
        return $langs;
	if ($extra != '')
		$langs[0] = $extra;
    foreach ($published_languages as $tag => $title)
        $langs[$tag] = $title;
	return $langs;
}

//-------------------------------------------------------------------------------
// Get the post data, copy it to $this->_data, and return it
//
function getPostData_config_enq()
{
	$this->_data = LARP_admin::get_form_data('config_enq');
	$jinput = Factory::getApplication()->input;
    $languages = LARP_Util::get_site_languages();
	foreach ($languages as $tag => $title)
        {
        $this->_data->_translations['enq_captcha_prompt'][$tag]['value'] = $jinput->get($tag.'_enq_captcha_prompt', '', 'string');
        $this->_data->_translations['enq_area_prompt'][$tag]['value'] = $jinput->get($tag.'_enq_area_prompt', '', 'string');
        $this->_data->_translations['enq_recaptcha_language'][$tag]['value'] = $jinput->get($tag.'_enq_recaptcha_language', '', 'string');
        }
}

//-------------------------------------------------------------------------------
// Get the post data for the User Defined Fields config
//
function getPostData_config_udf()
{
	$this->_data = LARP_admin::get_form_data('config_udf');
	$jinput = Factory::getApplication()->input;
    $languages = LARP_Util::get_site_languages();
	foreach ($languages as $tag => $title)
        {
        $this->_data->_translations['udf_list_prompt'][$tag]['value'] = $jinput->get($tag.'_udf_list_prompt', '', 'string');
        $this->_data->_translations['udf_list_list'][$tag]['value'] = $jinput->get($tag.'_udf_list_list', '', 'string');
        $this->_data->_translations['udf_prompt1'][$tag]['value'] = $jinput->get($tag.'_udf_prompt1', '', 'string');
        $this->_data->_translations['udf_prompt2'][$tag]['value'] = $jinput->get($tag.'_udf_prompt2', '', 'string');
        $this->_data->_translations['udf_prompt3'][$tag]['value'] = $jinput->get($tag.'_udf_prompt3', '', 'string');
        $this->_data->_translations['udf_prompt4'][$tag]['value'] = $jinput->get($tag.'_udf_prompt4', '', 'string');
        $this->_data->_translations['udf_prompt5'][$tag]['value'] = $jinput->get($tag.'_udf_prompt5', '', 'string');
        }
}

//-------------------------------------------------------------------------------
// Get the post data for the Config Availability page
//
function getPostData_config_avail()
{
	$this->_data = LARP_admin::get_form_data('config_avail');
	$jinput = Factory::getApplication()->input;
    $languages = LARP_Util::get_site_languages();
	foreach ($languages as $tag => $title)
        {
        $this->_data->_translations['booked_price_text'][$tag]['value'] = $jinput->get($tag.'_booked_price_text', '', 'string');
        $this->_data->_translations['state_avail'][$tag]['value'] = $jinput->get($tag.'_state_avail', '', 'string');
        $this->_data->_translations['state_prov'][$tag]['value'] = $jinput->get($tag.'_state_prov', '', 'string');
        $this->_data->_translations['state_booked'][$tag]['value'] = $jinput->get($tag.'_state_booked', '', 'string');
        $this->_data->_translations['usearch_panel_title'][$tag]['value'] = $jinput->get($tag.'_usearch_panel_title', '', 'string');
        }
}

//-------------------------------------------------------------------------------
// Get the post data, copy it to $this->_data, and return it
//
function getPostData_general()
{
	$this->_data = LARP_admin::get_form_data('config_general');
	$jinput = Factory::getApplication()->input;	
    $languages = LARP_Util::get_site_languages();
	foreach ($languages as $tag => $title)
        {
        $this->_data->_translations['front_unit_name'][$tag]['value'] = $jinput->get($tag.'_front_unit_name', '', 'string');
        $this->_data->_translations['front_extras_name'][$tag]['value'] = $jinput->get($tag.'_front_extras_name', '', 'string');
        }
 }

//-------------------------------------------------------------------------------
// Get post data, copy it to $this->_data, and return it
//
function getPostData_template()
{
	$this->_data = new stdClass();
	$jinput = Factory::getApplication()->input;
	$this->_data->id = $jinput->get('id', 0, 'int');
	$this->_data->category = $jinput->get('category', '', 'string');
	$this->_data->name = $jinput->get('name', '', 'string');
	$this->_data->description = $jinput->get('description', '', 'string');
	$this->_data->auto = $jinput->get('auto', '0', 'string');             
	$this->_data->subject = $jinput->get('subject', '', 'string');
	$this->_data->value = $jinput->get('template_text', '', 'raw');
	if (!Factory::getApplication()->getIdentity()->authorise('core.admin'))							// if not Super Admin
		{
		$safeHtmlFilter = InputFilter::getInstance(array(), array(), 1, 1);
		$this->_data->value = $safeHtmlFilter->clean($this->_data->value, 'html');
		}
        
    $languages = LARP_Util::get_site_languages();
	foreach ($languages as $tag => $title)
        {
        $this->_data->_translations[$tag]['value'] = $jinput->get($tag.'_template_text', '', 'raw');
		if (!Factory::getApplication()->getIdentity()->authorise('core.admin'))
			$this->_data->_translations[$tag]['value'] = $safeHtmlFilter->clean($this->_data->_translations[$tag]['value'], 'html');
        $this->_data->_translations[$tag]['subject'] = $jinput->get($tag.'_subject', '', 'string');
        $this->_data->_translations[$tag]['name'] = $jinput->get($tag.'_name', '', 'string');
        }
}

//-------------------------------------------------------------------------------
// Get post data, copy it to $this->_data, and return it
//
function getPostData_config_discount()
{
	$this->_data = new stdClass();
	$jinput = Factory::getApplication()->input;
	
	$this->_data->early_discount_days_01 = $jinput->get('early_discount_days_01', 0, 'int');
	if ($this->_data->early_discount_days_01 > 0)
		$this->_data->early_discount_amount_01 = $jinput->get('early_discount_amount_01', 0, 'float');
	else
		$this->_data->early_discount_amount_01 = 0;
	$this->_data->early_discount_type_01 = $jinput->get('early_discount_type_01', 0, 'int');

	for ($i = 0; $i < LARP_MAX_DISCOUNT_NUM; $i ++)
		{
    	$field_name = sprintf("num_periods_%02d",$i);
		$num_periods = $jinput->get($field_name, 0, 'int');
    	$field_name = sprintf("amount_%02d",$i);
		$amount = $jinput->get($field_name, 0, 'float');
    	$field_name = sprintf("type_%02d",$i);
		$type = $jinput->get($field_name, 0, 'int');
		$field_name = 'discount_'.$i;
		if ($num_periods != 0)
			$this->_data->$field_name = $type.':'.$num_periods.':'.$amount;
		else
			$this->_data->$field_name = '';
		}
}

//-------------------------------------------------------------------------------
// Get post data, copy it to $this->_data, and return it
//
function getPostData_tax()
{
	$this->_data = LARP_admin::get_form_data('config_tax');
	$jinput = Factory::getApplication()->input;	
    $languages = LARP_Util::get_site_languages();
	foreach ($languages as $tag => $title)
        {
        $this->_data->_translations['accommodation_tax_description'][$tag]['value'] = $jinput->get($tag.'_accommodation_tax_description', '', 'string');
        $this->_data->_translations['extras_tax_description'][$tag]['value'] = $jinput->get($tag.'_extras_tax_description', '', 'string');
        $this->_data->_translations['ttax_name'][$tag]['value'] = $jinput->get($tag.'_ttax_name', '', 'string');
        $this->_data->_translations['ttax_description'][$tag]['value'] = $jinput->get($tag.'_ttax_description', '', 'string');
        $this->_data->_translations['ttax_reduced_hint'][$tag]['value'] = $jinput->get($tag.'_ttax_reduced_hint', '', 'string');
        }
}

// ------------------------------------------------------------------------------------
// Validate Enquiry Config
//
function check_config_enq()
{
	if (!LARP_Util::is_string($this->_data->enq_area_prompt, 0, LARP_MAX_PROMPT_LENGTH))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_CONFIG_MESSAGE_PROMPT');	      

	if (!LARP_Util::is_string($this->_data->enq_captcha_prompt, 0, LARP_MAX_PROMPT_LENGTH))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_CAPTCHA_PROMPT');	      

	if (!LARP_Util::is_posint($this->_data->enq_area_height, 1))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_CONFIG_HEIGHT');	      
}

// ------------------------------------------------------------------------------------
// Validate User Defined Fields
//
function check_config_udf()
{
	if (!LARP_Util::is_string($this->_data->udf_list_prompt, 0, LARP_MAX_PROMPT_LENGTH))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_CONFIG_LIST_FIELD').' '.Text::_('COM_RENTALOTPLUS_CONFIG_PROMPT');	      
		
	if (!LARP_Util::is_string($this->_data->udf_list_list, 0, 0, false))		// a list of numbers is fine
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_CONFIG_LIST_ITEMS');

	for ($i=1; $i <= 5; $i++)
		{
		$promptname = 'udf_prompt'.$i;
		if (!LARP_Util::is_string($this->_data->$promptname, 0, LARP_MAX_PROMPT_LENGTH))
			$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_CONFIG_PROMPT').' '.$i;	      
		}
}

// ------------------------------------------------------------------------------------
// Validate map config
//
function check_config_map()
{
	if (!empty(($this->_data->map_api_key) && strlen($this->_data->map_api_key) < 30))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_MAP_API_KEY');	      
        
	if (!LARP_Util::is_posint($this->_data->map_zoom, false, 1, 25))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_MAP_ZOOM');

	if (!LARP_Util::is_number($this->_data->map_centre_lat, true, -90, 90))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_MAP_CENTRE').' '.Text::_('COM_RENTALOTPLUS_LATITUDE');
        
    if (!LARP_Util::is_number($this->_data->map_centre_long, true, -180, 180))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_MAP_CENTRE').' '.Text::_('COM_RENTALOTPLUS_LONGITUDE');
}

// ------------------------------------------------------------------------------------
// Validate tax config
//
function check_config_tax()
{
	if (!LARP_Util::is_number($this->_data->accommodation_tax_rate, true, 0, 100))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_TAX').' - '.Text::_('COM_RENTALOTPLUS_ACCOMMODATION');
	
	if (!LARP_Util::is_number($this->_data->extras_tax_rate, true, 0, 100))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_TAX').' - '.Text::_('COM_RENTALOTPLUS_EXTRAS');

	if (!LARP_Util::is_number($this->_data->ttax_max_nights, true, 0, 999))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_TAX').' - '.Text::_('COM_RENTALOTPLUS_MAX_NIGHTS_CHARGED');

	if (!LARP_Util::is_number($this->_data->ttax_booking_rate, true, 0))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_TOURIST_TAX').' - '.Text::_('COM_RENTALOTPLUS_BOOKING');

	if (!LARP_Util::is_number($this->_data->ttax_adult_rate, true, 0))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_TOURIST_TAX').' - '.Text::_('COM_RENTALOTPLUS_ADULTS');

	if (!LARP_Util::is_number($this->_data->ttax_child_rate, true, 0))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_TOURIST_TAX').' - '.Text::_('COM_RENTALOTPLUS_CHILDREN');

	if (!LARP_Util::is_number($this->_data->ttax_baby_rate, true, 0))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_TOURIST_TAX').' - '.Text::_('COM_RENTALOTPLUS_BABIES');

	if (!LARP_Util::is_number($this->_data->ttax_adults_free, true, 0, 999))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_PEOPLE_INCLUDED').' - '.Text::_('COM_RENTALOTPLUS_ADULTS');

	if (!LARP_Util::is_number($this->_data->ttax_children_free, true, 0, 999))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_PEOPLE_INCLUDED').' - '.Text::_('COM_RENTALOTPLUS_CHILDREN');

	if (!LARP_Util::is_number($this->_data->ttax_babies_free, true, 0, 999))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_PEOPLE_INCLUDED').' - '.Text::_('COM_RENTALOTPLUS_BABIES');	
}

// ------------------------------------------------------------------------------------
// Validate Classic Availability Config
//
function check_config_avail()
{
	if (!LARP_Util::is_string($this->_data->booked_price_text, 0, 40))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_P_BOOKED_PRICE_TEXT_LABEL');	      

	if (!LARP_Util::is_string($this->_data->state_avail, 0, 40))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_P_STATE_AVAIL_LABEL');	      

	if (!LARP_Util::is_string($this->_data->state_prov, 0, 40))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_P_STATE_PROV_LABEL');	      

	if (!LARP_Util::is_string($this->_data->state_booked, 0, 40))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_P_STATE_BOOKED_LABEL');	      

	if (!LARP_Util::is_posint($this->_data->avail_daylength,false,1,10))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_P_AVAIL_DAY_LENGTH_LABEL');	      
		
	if (!LARP_Util::is_posint($this->_data->avail_maxcalendars))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_P_AVAIL_MAX_MONTHS_LABEL');	      

	if (!LARP_Util::is_posint($this->_data->day_offset, false,0,6))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_DAY_OFFSET');	      
}

// ------------------------------------------------------------------------------------
// Validate the Booking Config
//
function check_config_book()
{
	if (!LARP_Util::is_posint($this->_data->sb_days_to_keep))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_SB_DAYS_TO_KEEP_LABEL');

    $account_groups = explode(',',$this->_data->account_group);
    if (count($account_groups) > 2)
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_ACCOUNT_GROUP');
    foreach ($account_groups as $account_group)
        if (!LARP_Util::is_posint($account_group))
            $this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_ACCOUNT_GROUP');	      	      

	if (!Factory::getApplication()->getIdentity()->authorise('core.admin'))							// if not Super Admin ... no warning ...
		unset($this->_data->sb_document_dir);									// ... but can't change sb_document_dir

	if (!empty($this->_data->sb_document_dir))
		{
    	$sb_document_dir = str_replace('%SITE_ROOT%', JPATH_ROOT, $this->_data->sb_document_dir);	//resolve %SITE_ROOT% if present
        $sb_document_dir = rtrim($sb_document_dir, '/\\');   // remove trailing slash if present
    
        if ((substr($sb_document_dir,0,1) != '\\')
        && (substr($sb_document_dir,0,1) != '/')
        && (substr($sb_document_dir,1,1) != ':'))                         // if it's not an absolute path
            $sb_document_dir = JPATH_SITE.'/'.$sb_document_dir;		// .. make it relative to the site
            
        if (!is_dir($sb_document_dir))
            if (@mkdir($sb_document_dir))
                $this->warnings[] = Text::_('COM_RENTALOTPLUS_CREATED').' '.$sb_document_dir;	 
            else
                $this->errors[] = Text::_('COM_RENTALOTPLUS_NOT_CREATED').' '.$sb_document_dir;
                
        if (!is_writeable($sb_document_dir))
            $this->errors[] = Text::_('COM_RENTALOTPLUS_FOLDER_NOT_WRITEABLE').': '.$sb_document_dir;
        else
            {
            require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/document_helper.php';
            if (!LARP_doc::protect_directory($sb_document_dir))
                $this->warnings[] = LARP_Util::text_or_english('COM_RENTALOTPLUS_DOC_DIR_UNPROTECTED');
            }

		$this->_data->sb_document_dir = str_replace(JPATH_ROOT, '%SITE_ROOT%', $sb_document_dir); // replace JPATH_ROOT with '%SITE_ROOT%'
        }
}

// ------------------------------------------------------------------------------------
// Validate General Configuration
//
function check_general()
{
	if (!LARP_Util::is_string($this->_data->front_unit_name, 2, 60))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_FRONT_UNIT_NAME');	     

	foreach ($this->_data->_translations['front_unit_name'] as $lang => $data)
		{
		$value = $data['value'];
		if (!LARP_Util::is_string($value, 0, 60))
			$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_FRONT_UNIT_NAME')." [$lang]";
		$this->_data->_translations['front_unit_name'][$lang]['value'] = $value;  // update with cleanups made by is_string()
		}

	if (!LARP_Util::is_string($this->_data->front_extras_name, 2, 60))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_FRONT_EXTRA_NAME');	      

	foreach ($this->_data->_translations['front_extras_name'] as $lang => $data)
		{
		$value = $data['value'];
		if (!LARP_Util::is_string($value, 0, 60))
			$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_FRONT_EXTRA_NAME')." [$lang]";
		$this->_data->_translations['front_extras_name'][$lang]['value'] = $value;  // update with cleanups made by is_string()
		}

	if (!LARP_Util::is_email($this->_data->email_to))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID_EMAIL_ADDRESS').': '.Text::_('COM_RENTALOTPLUS_CONFIG_EMAIL_TO');	      

	if (!LARP_Util::is_email($this->_data->email_cc))
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID_EMAIL_ADDRESS').': '.Text::_('COM_RENTALOTPLUS_CONFIG_EMAIL_CC');	      

	if (empty($this->errors))
		{
		$this->switch_calendar_cache();
		$this->switch_update_channel();
		}
}

// ------------------------------------------------------------------------------------
// Switch the update channel (option update_channel): add or remove the update site for test versions
//
function switch_update_channel()
{
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/update_channel_helper.php';
	$test = (isset($this->_data->update_channel) && ($this->_data->update_channel == '1'));
	$this->_data->update_channel = $test ? '1' : '0';
	$result = LARP_update_channel::apply($test);
	if ($result === true)
		$this->app->enqueueMessage(Text::_($test ? 'COM_RENTALOTPLUS_UPDATE_CHANNEL_TEST_ON' : 'COM_RENTALOTPLUS_UPDATE_CHANNEL_TEST_OFF'));
	elseif ($result === null)
		$this->warnings[] = Text::_('COM_RENTALOTPLUS_UPDATE_CHANNEL_ERROR');
}

// ------------------------------------------------------------------------------------
// Switch the calendar acceleration on or off (option cal_cache)
// - switching on first checks whether the database server allows it (procedure, first rebuild);
//   if not, the option stays off and a warning says why, the other settings are saved anyway
//
function switch_calendar_cache()
{
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/cal_cache_helper.php';
	$want = (isset($this->_data->cal_cache) && ($this->_data->cal_cache == '1'));
	$this->_data->cal_cache = $want ? '1' : '0';
	$is_on = LARP_cal_cache::enabled();

	if (!$want)
		{
		if ($is_on)
			{
			LARP_cal_cache::disable();
			$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_CAL_CACHE_DISABLED'));
			}
		return;
		}

	if ($is_on && (LARP_cal_cache::routine_exists() !== false))
		return;                                                     // already on, nothing to do

	$error = '';
	$notes = array();
	if (LARP_cal_cache::enable($error, $notes))
		{
		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_CAL_CACHE_ENABLED'));
		if (in_array('no_event', $notes))
			$this->warnings[] = Text::_('COM_RENTALOTPLUS_CAL_CACHE_NO_EVENT');
		if (in_array('event_scheduler_off', $notes))
			$this->warnings[] = Text::_('COM_RENTALOTPLUS_CAL_CACHE_EVENT_SCHEDULER_OFF');
		return;
		}

	LARP_trace::trace("Calendar acceleration cannot be switched on: ".$error);
	LARP_cal_cache::disable();
	$this->_data->cal_cache = '0';
	$message = Text::sprintf('COM_RENTALOTPLUS_CAL_CACHE_NOT_POSSIBLE', htmlspecialchars($error, ENT_QUOTES));
	if (stripos($error, 'denied') !== false)
		$message .= '<br>'.Text::_('COM_RENTALOTPLUS_CAL_CACHE_NO_RIGHTS');
	$this->warnings[] = $message;
}

// ------------------------------------------------------------------------------------
// Validate the Payment Schedule
//
function check_schedule()
{
    $this->errors = array();
	
    $full_balance = false;
	for ($i=1; $i <= 4; $i++)
		{
		$p_type_field = 'payment'.$i.'_type';
        if ($full_balance)
            $this->_data->$p_type_field = PAYMENT_TYPE_NONE;        // set all types after full balance to NONE
		$p_type = $this->_data->$p_type_field;
		$p_amount_field = 'payment'.$i.'_amount';
		$p_time_type_field = 'payment'.$i.'_time_type';
		$p_time_field = 'payment'.$i.'_time';
		if ($this->_data->$p_time_type_field == PAYMENT_TIME_NOW)
			$this->_data->$p_time_field = 0;
		switch ($p_type)
			{
			case PAYMENT_TYPE_NONE:
				$this->_data->$p_amount_field = 0;					// force to zero
				$this->_data->$p_time_type_field = PAYMENT_TIME_NOW;
				$this->_data->$p_time_field = 0;					// force to zero
				break;
			case PAYMENT_TYPE_FULL:
				$this->_data->$p_amount_field = 0;	// force to zero
                $full_balance = true;
				break;
			case PAYMENT_TYPE_PERCENT:
				if (!LARP_Util::is_number($this->_data->$p_amount_field,false,0,100))
					$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_AMOUNT').' '.$i;	      
				break;
			case PAYMENT_TYPE_FIXED:
				if (!LARP_Util::is_number($this->_data->$p_amount_field))
					$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_AMOUNT').' '.$i;	      
			}
		if (($p_type != PAYMENT_TYPE_NONE) && !LARP_Util::is_posint($this->_data->$p_time_field))
			$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_('COM_RENTALOTPLUS_WHEN_DUE').' '.$i;	      
		}
		
// last payment must be full balance

	for ($i = 4; $i > 0; $i--)
		{
		$p_type_field = 'payment'.$i.'_type';
		$p_type = $this->_data->$p_type_field;
		if ($p_type == PAYMENT_TYPE_NONE)
			continue;
		if ($p_type == PAYMENT_TYPE_FULL)
			break;
		$this->errors[] = Text::_('COM_RENTALOTPLUS_FINAL_PAYMENT_FULL_VALUE');
        break;
		}
        
// a full balance payment other than the first element cannot be set to immediate

	for ($i = 4; $i > 1; $i--)
		{
		$p_type_field = 'payment'.$i.'_type';
        $p_time_type_field = 'payment'.$i.'_time_type';
		if ( ($this->_data->$p_type_field == PAYMENT_TYPE_FULL)
        && ($this->_data->$p_time_type_field == PAYMENT_TIME_NOW) )
            {
    		$this->errors[] = Text::_('COM_RENTALOTPLUS_PLEASE_SELECT_TIME_TYPE');
            break;
            }
		}
}

// ------------------------------------------------------------------------------------
// Validate a Text Template
//
function check_template()
{
	if ($this->_data->category == 0)
        $this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_TYPE');

	if ($this->_data->name == '')
		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_NAME');
        
// don't allow underscores in user defined names
        
	if ( ($this->_data->category == CONFIG_CATEGORY_TEMPLATE_USER) || ($this->_data->category == CONFIG_CATEGORY_MY_BOOKING_TEMPLATE) )
        if (strstr($this->_data->name,'_'))
    		$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_NAME');

// Only check the subject if it's an email Template

	if ( ($this->_data->category == CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT) 
	|| ($this->_data->category == CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN)
	|| ($this->_data->category == CONFIG_CATEGORY_TEMPLATE_USER) )
		if ($this->_data->subject == '')
			$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_SUBJECT');	   

// if it's a My Booking template, check that the document directory is writeable

	if ($this->_data->category == CONFIG_CATEGORY_MY_BOOKING_TEMPLATE)
		{
		$sb_document_dir = $this->getData('sb_document_dir');
		$sb_document_dir = str_replace('%SITE_ROOT%', JPATH_ROOT, $sb_document_dir);
	    if (empty($sb_document_dir))
			$this->warnings[] = Text::_('COM_RENTALOTPLUS_MYDOC_FOLDER_EMPTY');
		else
			if (!is_writeable($sb_document_dir))
	            $this->warnings[] = Text::_('COM_RENTALOTPLUS_MYDOC_FOLDER_ERROR').': '.Text::_('COM_RENTALOTPLUS_FOLDER_NOT_WRITEABLE').' ( '.$sb_document_dir.' )';
		}

// check that any %IF(...)% blocks are correctly formatted		

	$this->check_template_text($this->_data->value);
	foreach ($this->_data->_translations as $translation)
		$this->check_template_text($translation['value']);
}

// ------------------------------------------------------------------------------------
// check template text. For now, we only check the syntax of the IF blocks:
//   %IF("First operand", "Condition", "Second operand", "True value", "False value")
//
function check_template_text($template_text)
{
   	$if_regex = "#%IF\((.*?)\)%#s";
	preg_match_all($if_regex, $template_text, $matches, PREG_SET_ORDER);
	foreach ($matches as $match)
        {
		if (strstr($match[1],'%IF('))
			{
			$this->errors[] = Text::sprintf('COM_RENTALOTPLUS_IF_NOT_NESTED_XX','%IF( )%',$match[0]);
			continue;
			}
		$parsed = str_getcsv($match[1]);
		if (count($parsed) != 5)
			{
			$this->errors[] = Text::sprintf('COM_RENTALOTPLUS_IF_WRONG_PARAMS_X',$match[0]);
			continue;
			}
		if (substr_count($match[1],'"') < 10)
			$this->errors[] = Text::sprintf('COM_RENTALOTPLUS_IF_WRONG_QUOTES_X',$match[0]);
		if (!in_array($parsed[1],array('=','!=','>','>=','<','<=','IN','!IN')))
			$this->errors[] = Text::sprintf('COM_RENTALOTPLUS_IF_UNKNOWN_OPERATOR_XX','"'.htmlentities($parsed[1]).'"',htmlentities($match[0]));
		}
}

// ------------------------------------------------------------------------------------
// Validate Discount Config
//
function check_config_discount()
{
    if (!empty($this->_data->early_discount_days_01))
        {
        if (($this->_data->early_discount_type_01 == DISCOUNT_PERCENT) 
		&& (($this->_data->early_discount_amount_01 < 0) || ($this->_data->early_discount_amount_01 > 100)))
            $this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_EARLY_DISCOUNT').' '.Text::_('COM_RENTALOTPLUS_AMOUNT').' ('.$this->_data->early_discount_amount_01.')';
        }
			
// Format of the discount_nn field is Type:Periods:Amount
	
	$check_array = array();
	for ($i = 0; $i < LARP_MAX_DISCOUNT_NUM; $i ++)
		{
		$field_name = 'discount_'.$i;
		if (empty($this->_data->$field_name))		
			continue;
		else
			$discount_array = explode(':',$this->_data->$field_name);
			
		if (($discount_array[0] == DISCOUNT_PERCENT) 
		&& (($discount_array[2] < -100) || $discount_array[2] > 100))
			$this->errors[] = Text::_('COM_RENTALOTPLUS_INVALID').' '.Text::_('COM_RENTALOTPLUS_MULTI_DISCOUNT').' '.Text::_('COM_RENTALOTPLUS_AMOUNT').' ('.$discount_array[2].')';
			
// Valid numbers - check whether there are any duplicates
        
		if (in_array($discount_array[1], $check_array))
			$this->errors[] = Text::_('COM_RENTALOTPLUS_DUPLICATE_DISCOUNT').' ('.$discount_array[1].')';
		else
			array_push($check_array, $discount_array[1]);
		}
}

//---------------------------------------------------------------
// Save the Configuration data for a view
// Returns TRUE on success or FALSE if there is an error
//
function saveConfig($form_name)
{
    $this->errors = array();
    $this->warnings = array();
	$this->_data = array();
	switch ($form_name)
		{
		case 'config_general':
			$this->getPostData_general();
			$this->check_general();
			$this->_data->category = CONFIG_CATEGORY_GENERAL;
			break;
		case 'config_schedule':
			$this->_data = LARP_admin::get_form_data('config_schedule');
			$this->check_schedule();
			$this->_data->category = CONFIG_CATEGORY_SCHEDULE;
			break;
		case 'config_notifier':
			$this->_data = LARP_admin::get_form_data('config_notifier');
			$this->_data->category = CONFIG_CATEGORY_NOTIFIER;
			break;
		case 'config_enq':
			$this->getPostData_config_enq();
			$this->check_config_enq();
			$this->_data->category = CONFIG_CATEGORY_ENQUIRY;
			break;
		case 'config_avail':
			$this->getPostData_config_avail();
			$this->check_config_avail();
			$this->_data->category = CONFIG_CATEGORY_CLASSIC;
			break;
		case 'config_book':
			$this->_data = LARP_admin::get_form_data('config_book');
			$this->check_config_book();
			$this->_data->category = CONFIG_CATEGORY_SELFBOOK;
			break;
		case 'config_discount':
			$this->getPostData_config_discount();
			$this->check_config_discount();
			$this->_data->category = CONFIG_CATEGORY_SELFBOOK;
			break;
		case 'template':
			$this->getPostData_template();
			$this->check_template();
			break;
		case 'config_udf':
			$this->getPostData_config_udf();
			$this->check_config_udf();
			$this->_data->category = CONFIG_CATEGORY_GENERAL;
			break;
		case 'config_map':
			$this->_data = LARP_admin::get_form_data('config_map');
			$this->check_config_map();
			$this->_data->category = CONFIG_CATEGORY_MAP;
			break;
		case 'config_data_retention':
			$this->_data = LARP_admin::get_form_data('config_data_retention');
			$this->_data->category = CONFIG_CATEGORY_NOTIFIER;
			break;
		case 'config_tax':
			$this->getPostData_tax();
			$this->check_config_tax();
			$this->_data->category = CONFIG_CATEGORY_SELFBOOK;
			break;
		}

	if (!empty($this->warnings))
		$this->app->enqueueMessage(implode('<br>',$this->warnings), 'notice');

	if (!empty($this->errors))
		{
		$this->app->enqueueMessage(implode('<br>',$this->errors), 'error');
		return false;
		}
        
// Store a Template - need to be treated differently since it is only ever 1 row but multiple columns
// - works by ID because in some cases the user can change the name of the template

	if ($form_name == 'template')
		{
       	$this->_data->translations = serialize($this->_data->_translations);	    // the language translations
        $query = $this->ladb_makeQuery($this->_data, '#__rentalot_plus_config');

		$result = $this->ladb_execute($query);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
			
		$new_id = $this->_db->insertId();	// if this was an insert, get the id of the new row
	
		if ($new_id > 0)					// if it was an insert
			$this->_data->id = $new_id;		// save the new id
		
		return true;
		}

// Store multiple rows of non-Template config items
// - works by name because the names cannot change
// there may be translations for some rows but not all rows have translations

    LARP_trace::trace("Store non-template data: ".print_r($this->_data,true));
	foreach ($this->_data as $name => $value)
		{
        if (substr($name,0,1) == '_')				// names beginning with '_' are not stored, e.g. _translations
            continue;
        if ($name == 'admin_date_format_input')
            $this->handle_admin_date_format_input($value);
		$quoted_category = $this->_db->Quote($this->_data->category);
		$quoted_name = $this->_db->Quote($name);
		$quoted_value = $this->_db->Quote($value);
        if (isset($this->_data->_translations[$name]))
            {
        	$translations = serialize($this->_data->_translations[$name]);
            $quoted_translations = $this->_db->Quote($translations);
            }
        else
            $quoted_translations = $this->_db->Quote('');

		if ($this->_exists($name))
			$query = "Update `#__rentalot_plus_config`
						Set `value` = $quoted_value, `category` = $quoted_category, `translations` = $quoted_translations
						Where `name` = $quoted_name";
		else
			$query = "Insert into `#__rentalot_plus_config`
						(`category`, `name`, `value`, `translations`) Values ($quoted_category, $quoted_name, $quoted_value, $quoted_translations)";

		$result = $this->ladb_execute($query);
		if ($result === false)
			{
            LARP_trace::trace($query.' '.$this->ladb_error_text);
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}			
		}

	return true;
}

//---------------------------------------------------------------
// Special handling for admin_date_format_input
// - when it changes, we need to delete all the saved CONFIG_CATEGORY_FILTER_STATE items
//
function handle_admin_date_format_input($new_value)
{
	$query = "Select `value` from `#__rentalot_plus_config` where `name` = 'admin_date_format_input'";
    $old_value = $this->ladb_loadResult($query);
    if ($old_value === false)
        {
        LARP_trace::trace($query.' '.$this->ladb_error_text);
        return;
        }

    if ($old_value == $new_value)
        return;
        
    $query = "Delete from `#__rentalot_plus_config` where `category` = ".CONFIG_CATEGORY_FILTER_STATE;
    $result = $this->ladb_execute($query);
    if ($result === false)
        LARP_trace::trace($query.' '.$this->ladb_error_text);
}

//---------------------------------------------------------------
// Update a single configuration item that must already exist
// Returns TRUE on success or FALSE if there is an error
//
function update($name, $value)
{
    $query = "Update `#__rentalot_plus_config` Set `value` = ".$this->_db->Quote($value)."
                Where `name` = ".$this->_db->Quote($name);

    $result = $this->ladb_execute($query);
    if ($result === false)
        {
		if ($this->app->isClient('administrator'))
            $this->app->enqueueMessage($this->ladb_error_text, 'error');
        return false;
        }
    return true;
}

//-------------------------------------------------------------------------------
// Get the TID if it has been stored on the update_sites record
//
function get_tid()
{
    $component = ComponentHelper::getComponent('com_installer');
    $params = $component->params;
    $cache_timeout = $params->get('cachetimeout', 6, 'int');
    if ($cache_timeout == 0)
        $this->ladb_execute("UPDATE `#__update_sites` SET `enabled` = 0 WHERE `name` LIKE 'Rentalot Plus%'");		

    $query = "SELECT count(*) FROM `#__update_sites` WHERE `type` = 'extension' AND `name` = 'Rentalot Plus Component'";
    $result = $this->ladb_loadResult($query);
	if ($result == 0)
		return '';

    $query = "SELECT `extra_query` FROM `#__update_sites` WHERE `type` = 'extension' AND `name` = 'Rentalot Plus Component'";
    $result = $this->ladb_loadResult($query);

    if (strlen($result) == 36)
        return substr($result,4);
    else
        return '';	// no TID
}

//-------------------------------------------------------------------------------
// save the TID on the update site record
//
function save_tid($purchase_id)
{
    $extra_query = 'tid='.$purchase_id;
    $query = "UPDATE `#__update_sites` SET `extra_query` = ".$this->_db->quote($extra_query).
         " WHERE `type` = 'extension' AND `name` LIKE '%Rentalot Plus%'";
	$result = $this->ladb_execute($query);
	if ($result === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}
	return true;
}

}