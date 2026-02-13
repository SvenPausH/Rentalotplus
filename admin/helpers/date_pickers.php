<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 19 August 2024
Copyright	: Les Arbres Design 2009-2024
Contact		: https://www.lesarbresdesign.info
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;

define("LARP_DATEFROM", 0);					// make a datefrom field
define("LARP_DATETO", 1);					// make a dateto field

// these date formats are for the Jquery date picker

define("JS_DATE_FORMAT_1", "D dd M y");		// Mon 03 Jan 17
define("JS_DATE_FORMAT_2", "D MM d");		// Mon January 3
define("JS_DATE_FORMAT_3", "DD MM d");		// Monday January 3
define("JS_DATE_FORMAT_4", "MM d");			// January 3
define("JS_DATE_FORMAT_5", "d MM y");		// 3 January 17
define("JS_DATE_FORMAT_6", "dd MM y");		// 03 January 17
define("JS_DATE_FORMAT_7", "dd-mm-y");		// 31-01-17
define("JS_DATE_FORMAT_8", "mm-dd-y");		// 01-31-17
define("JS_DATE_FORMAT_9", "DD d MM yy");	// Monday 3 January 2017
define("JS_DATE_FORMAT_10", "yy-mm-dd");	// 2017-01-31
define("JS_DATE_FORMAT_11", "dd.mm.yy");	// 31.01.2017
define("JS_DATE_FORMAT_12", "mm-dd-yy"); 	// 01-31-2017
define("JS_DATE_FORMAT_18", "dd-mm-yy"); 	// 31-12-2017

class LARP_date_picker
{

//---------------------------------------------------------------------------------------------
// Load the JQuery date picker on the back end or the front end
//
static function init_jQuery_datepicker($theme, $instance, $date_format, $startday, $date_picker_size, $mindate)
{
	static $date_picker_loaded;
	if (isset($date_picker_loaded))
		return;
    $date_picker_loaded = true;
	$document = Factory::getDocument();
	$doc_type = $document->getType();
    if ($doc_type == 'raw')
		return;					// don't do this for Ajax requests

// Load CSS

	$css_url = LARP_SITE_ASSETS_URL.'js/jquery/themes/jquery-ui.structure.css';
	$document->addStyleSheet($css_url);
	$css_url = LARP_SITE_ASSETS_URL.'js/jquery/themes/'.$theme.'/jquery-ui.theme.css';
	$document->addStyleSheet($css_url);

// Load jQuery and jQuery datepicker Javascript

	HTMLHelper::_('jquery.framework');           // make sure jQuery loads first ... 
	$document->addScript(LARP_SITE_ASSETS_URL.'js/jquery/jquery.ui.core.min.js');
	$document->addScript(LARP_SITE_ASSETS_URL.'js/jquery/jquery.ui.datepicker.min.js?v=1.12.1');

// make the regional options with Joomla translations and load into the page header as JSON data

	$date_format_string = constant("JS_DATE_FORMAT_".$date_format);
	$options = array(
		'prevText' => Text::_('JPREV'), 
		'nextText' => Text::_('JNEXT'),
		'monthNames' => array(Text::_('JANUARY'), Text::_('FEBRUARY'), Text::_('MARCH'), Text::_('APRIL'), Text::_('MAY'), Text::_('JUNE'), Text::_('JULY'), Text::_('AUGUST'), Text::_('SEPTEMBER'), Text::_('OCTOBER'), Text::_('NOVEMBER'), Text::_('DECEMBER')),
		'dayNamesMin' => array(mb_substr(Text::_('SUN'),0,2,'UTF-8'), mb_substr(Text::_('MON'),0,2,'UTF-8'), mb_substr(Text::_('TUE'),0,2,'UTF-8'), mb_substr(Text::_('WED'),0,2,'UTF-8'), mb_substr(Text::_('THU'),0,2,'UTF-8'), mb_substr(Text::_('FRI'),0,2,'UTF-8'), mb_substr(Text::_('SAT'),0,2,'UTF-8')),
		'dateFormat' => $date_format_string,
		'firstDay' => $startday,
		'isRTL' => false,
		'showMonthAfterYear' => false,
		'shortYearCutoff' => 99,
		'yearSuffix' => '');
	if ($mindate)
		$options['minDate'] = 0;
	$json_options = json_encode($options);
	$document->addCustomTag('<script type="application/json" id="rp-script-date-options">'.$json_options.'</script>');
}

//---------------------------------------------------------------------------------------------
// Make a date picker field for the FRONT END
//
static function make_date_field($config_data, $field_type, $date_value, $instance='')
{	
	$front_calendar = $config_data->front_calendar;
	$date_format = $config_data->date_format_input;
	$startday    = $config_data->daily_startday;
	$pickers = array(101=>'sunny', 103=>'blue', 104=>'black', 105=>'green', 106=>'brown', 107=>'red', 108=>'orange');
	if (isset($pickers[$front_calendar]))
		$theme = $pickers[$front_calendar];
	else
		$theme = 'default';	// 100 => grey

	self::init_jQuery_datepicker($theme, $instance, $config_data->date_format_input, $config_data->daily_startday, $config_data->date_picker_size, true);

	if ($field_type == LARP_DATEFROM)
		$attribs = ' name="datefrom" id="datefrom'.$instance.'" class="rp_date_field rpj_date_from" data-inst="'.$instance.'"';
	else
		$attribs = ' name="dateto" id="dateto'.$instance.'" class="rp_date_field"';

	return '<input type="text"'.$attribs.' value="'.$date_value.'" autocomplete="off" readonly>';
}

//---------------------------------------------------------------------------------------------
// Make a date picker field for the BACK END
//
static function make_calendar_field($date_value, $field_name, $date_format, $extra_class='', $first_day=null)
{
    // Wenn kein first_day übergeben wurde, aus Komponenten-Config holen
    if ($first_day === null) {
		$first_day = (int)LARP_Util::get_config_value('daily_startday');
    }	
	self::init_jQuery_datepicker('blue', '', $date_format, $first_day, 14, false);
	$class = 'rp-date-picker form-control lad-input-inline '.$extra_class;
    $html = '<input type="text" name="'.$field_name.'" id="'.$field_name.'" value="'.$date_value.'" autocomplete="off" class="'.$class.'">';
    return $html;
}

}