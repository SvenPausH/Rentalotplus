<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 24 December 2026
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Session\Session;

define("LARP_DATEFROM", 0);					// make a datefrom field
define("LARP_DATETO", 1);					// make a dateto field

class LARP_date_picker
{

//---------------------------------------------------------------------------------------------
// Load our date picker on the back end or the front end
// - the settings are passed to Javascript in Joomla.getOptions('rp_date_picker')
// - rp_front.js (front end) and com_rentalotplus.js (back end) connect it with the date fields
//
static function load_date_picker($theme, $date_format, $startday)
{
    static $date_picker_loaded;
    if (isset($date_picker_loaded))
        return;
    $date_picker_loaded = true;

    $app = Factory::getApplication();
    $document = $app->getDocument();
    if ($document->getType() != 'html')
        return;

    $formats = array(7 => 'dd-mm-yy', 8 => 'mm-dd-yy', 10 => 'yyyy-mm-dd', 11 => 'dd.mm.yyyy', 12 => 'mm-dd-yyyy', 18 => 'dd-mm-yyyy');	// the input date formats

    $options = array(
        'theme'    => $theme,
        'format'   => $formats[(int) $date_format] ?? $formats[10],
        'startday' => (int) $startday,
        'months'   => array(Text::_('JANUARY'), Text::_('FEBRUARY'), Text::_('MARCH'), Text::_('APRIL'), Text::_('MAY'), Text::_('JUNE'), Text::_('JULY'), Text::_('AUGUST'), Text::_('SEPTEMBER'), Text::_('OCTOBER'), Text::_('NOVEMBER'), Text::_('DECEMBER')),
        'days'     => array(Text::_('SUNDAY'), Text::_('MONDAY'), Text::_('TUESDAY'), Text::_('WEDNESDAY'), Text::_('THURSDAY'), Text::_('FRIDAY'), Text::_('SATURDAY')),
        'prev'     => Text::_('JPREV'),
        'next'     => Text::_('JNEXT'),
        'booked'   => Text::_($app->isClient('administrator') ? 'COM_RENTALOTPLUS_BOOKED' : 'COM_RENTALOTPLUS_UNAVAILABLE')
        );

    if ($app->isClient('administrator'))		// the booked days on the back end (login, ACL and CSRF token are checked in the controller)
        {
        $options['booked_url'] = 'index.php?option=com_rentalotplus&controller=booking&task=booked_dates&format=raw';
        $options['token'] = Session::getFormToken();
        }

    $document->addScriptOptions('rp_date_picker', $options);
    $document->addStyleSheet(LARP_SITE_ASSETS_URL.'css/rp_datepicker.css?'.@filemtime(LARP_SITE_ASSETS_PATH.'css/rp_datepicker.css'));
    $document->getWebAssetManager()->registerAndUseScript('com_rentalotplus.datepicker',
        LARP_SITE_ASSETS_URL.'js/rp_datepicker.js?'.@filemtime(LARP_SITE_ASSETS_PATH.'js/rp_datepicker.js'), [], ['defer' => true], ['core']);
}

//---------------------------------------------------------------------------------------------
// Make a date picker field for the FRONT END
//
static function make_date_field($config_data, $field_type, $date_value, $instance='', $unit_id=0)
{	
	$front_calendar = $config_data->front_calendar;
	$pickers = array(101=>'sunny', 103=>'blue', 104=>'black', 105=>'green', 106=>'brown', 107=>'red', 108=>'orange');
	if (isset($pickers[$front_calendar]))
		$theme = $pickers[$front_calendar];
	else
		$theme = 'default';	// 100 => grey

	self::load_date_picker($theme, $config_data->date_format_input, $config_data->daily_startday);

$unit_attrib = ((int) $unit_id > 0) ? ' data-unit="'.((int) $unit_id).'"' : '';	// lets the date picker hide booked days
	if ($field_type == LARP_DATEFROM)
		$attribs = ' name="datefrom" id="datefrom'.$instance.'" class="rp_date_field rpj_date_from" data-inst="'.$instance.'"'.$unit_attrib;
	else
		$attribs = ' name="dateto" id="dateto'.$instance.'" class="rp_date_field"'.$unit_attrib;

	return '<input type="text"'.$attribs.' value="'.$date_value.'" autocomplete="off" readonly>';
}

//---------------------------------------------------------------------------------------------
// Make a date picker field for the BACK END
//
static function make_calendar_field($date_value, $field_name, $date_format, $extra_class='', $first_day=null, $field_type='arrival')
{
    if ($first_day === null) {
        $first_day = (int)LARP_Util::get_config_value('daily_startday');
    }
    
    self::load_date_picker('blue', $date_format, $first_day);
    $class = 'rp-date-picker form-control lad-input-inline '.$extra_class;
    $html = '<input type="text" name="'.$field_name.'" id="'.$field_name.'" value="'.$date_value.'" autocomplete="off" class="'.$class.'" data-field-type="'.$field_type.'">';
    return $html;
}

}