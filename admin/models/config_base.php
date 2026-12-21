<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 12 April 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Language\Text;

class RentalotplusModelConfig_Base extends LARP_model
{
var $_data = null;

//------------------------------------------------------------------
// Get config values:
//		getData('email_to');	// get one config item               - DOES NOT AFFECT $this->data
// 		getData('ALL');			// get all config items              - RESULTS ARE STORED IN $this->data
// 		getData(1);				// get all of category 1             - RESULTS ARE STORED IN $this->data
//		getData(1,2,3);			// get all of categories 1, 2, and 3 - RESULTS ARE STORED IN $this->data
//
function getData($key)
{
	$key_string = strval($key);

// get a single config item

	if (($key_string != 'ALL') && (!is_numeric(substr($key_string,0,1))))		// can be a list of categories, e.g. 1,2,10,3
		{
		$query = "Select `id`, `value`, `translations` from `#__rentalot_plus_config` where `name` = ".$this->_db->Quote($key_string);
		$row = $this->ladb_loadObject($query);
		if ($row === false)
			{
			LARP_trace::trace("** config model getData($key) returning empty string due to db error: ".$this->ladb_error_code.' - '.$this->ladb_error_text);
			$row = '';
			return $row;
			}
		if (empty($row))
			{
			LARP_trace::trace("** config model getData($key) returning empty string because row not found");
			$row = '';
			return $row;
			}
        if ($this->app->isClient('site'))
            {
            $active_language = '';
            $languages = LARP_Util::get_site_languages($active_language);
            if (count($languages) > 1)
                {
                $translations = unserialize($row->translations, ['allowed_classes' => ['stdClass']]);
                if (!empty($translations[$active_language]['value']))
                    $row->value = $translations[$active_language]['value'];
                }
            }
		return $row->value;
		}

// if key starts numeric, treat it as a list of categories, else get all items

	if (is_numeric(substr($key_string,0,1)))
		$query = "Select * from `#__rentalot_plus_config` where `category` IN ($key_string)";
	else
		$query = "Select * from `#__rentalot_plus_config`";

	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
		LARP_trace::trace("** config model getData($key) returning false due to db error: ".$this->ladb_error_code.' - '.$this->ladb_error_text);
		if ($this->app->isClient('administrator'))
    		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return $rows;       // can only be false
		}
		
    $active_language = '';
    if ($this->app->isClient('site'))
        $languages = LARP_Util::get_site_languages($active_language);

// we return an object that just contains values, translated if required

	$this->_data = new stdClass();
	foreach ($rows as $row)
		{
		$property_name = $row->name;
		$this->_data->$property_name = $row->value;
        if ($active_language != '')
            {
            $translations = unserialize($row->translations, ['allowed_classes' => ['stdClass']]);
            if (!empty($translations[$active_language]['value']))
                $this->_data->$property_name = $translations[$active_language]['value'];
            }
		}

	return $this->_data;
}

//-------------------------------------------------------------------------------
// get a full config row by the specified key
// - this is used to get Templates, where we want the value (text) and the subject
//
function getOne($value, $column='id', $language_tag='')
{
	$query = "SELECT * FROM `#__rentalot_plus_config` WHERE `$column` = ".$this->_db->Quote($value);
	$data = $this->ladb_loadObject($query);
	if (empty($data))
		{
        LARP_trace::trace("Template not found: $column = $value");
		if ($this->app->isClient('administrator'))
    		$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_RECORD_NOT_FOUND'), 'error');
		return false;
		}
        
    $data->_translations = unserialize($data->translations, ['allowed_classes' => ['stdClass']]);
    $active_language = '';
    $languages = LARP_Util::get_site_languages($active_language);
    
	$language_loaded = '';
    if ($this->app->isClient('site') && (count($languages) > 1))
        {
        if (!empty($data->_translations[$active_language]['value']))
            $data->value = $data->_translations[$active_language]['value'];
        if (!empty($data->_translations[$active_language]['subject']))
            $data->subject = $data->_translations[$active_language]['subject'];
        if (!empty($data->_translations[$active_language]['name']))
            $data->name = $data->_translations[$active_language]['name'];
		$language_loaded = $active_language;
        }
        
    if ($language_tag != '')                     // get data for a specific language ..
        {
        if (!empty($data->_translations[$language_tag]['value']))
            $data->value = $data->_translations[$language_tag]['value'];
        if (!empty($data->_translations[$language_tag]['subject']))
            $data->subject = $data->_translations[$language_tag]['subject'];
        if (!empty($data->_translations[$language_tag]['name']))
            $data->name = $data->_translations[$language_tag]['name'];
		$language_loaded = $language_tag;
        }
    LARP_trace::trace("Loaded template: ".$data->name." [$language_loaded]");
	return $data;
}

}