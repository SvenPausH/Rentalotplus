<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 19 August 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Session\Session;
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
static function init_jQuery_datepicker($theme, $instance, $date_format, $startday, $date_picker_size, $mindate, $field_type='arrival')
{
    static $date_picker_loaded;
    if (isset($date_picker_loaded))
        return;
    $date_picker_loaded = true;
    
    $app = Factory::getApplication();
    $document = Factory::getDocument();  // <- Direkt so!
    $doc_type = $document->getType();
    
    if ($doc_type == 'raw')
        return;
    
    // WebAssetManager (Joomla 4+)
    $wa = $document->getWebAssetManager();
    
   // Load CSS - alte Methode, funktioniert stabil
    $css_url = LARP_SITE_ASSETS_URL.'js/jquery/themes/jquery-ui.structure.css';
    $document->addStyleSheet($css_url);
    $css_url = LARP_SITE_ASSETS_URL.'js/jquery/themes/'.$theme.'/jquery-ui.theme.css';
    $document->addStyleSheet($css_url);
    
    // Load jQuery and jQuery datepicker Javascript
    $no_of_months = 1;
    $show_button_panel = false;
    
    HTMLHelper::_('jquery.framework');
    
    $wa->registerAndUseScript('jquery-ui-core', LARP_SITE_ASSETS_URL.'js/jquery/jquery.ui.core.min.js', [], ['defer' => false], ['jquery']);
    $wa->registerAndUseScript('jquery-ui-datepicker', LARP_SITE_ASSETS_URL.'js/jquery/jquery.ui.datepicker.min.js?v=1.12.1', [], ['defer' => false], ['jquery-ui-core']);
    
    // Date format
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
        'yearSuffix' => ''
    );
    
    if ($mindate)
        $options['minDate'] = 0;
    
    $json_options = json_encode($options);
    
    // JSON-Optionen - bleibt als addCustomTag für Kompatibilität
    $document->addCustomTag('<script type="application/json" id="rp-script-date-options">'.$json_options.'</script>');
    
    // Token - kompatibel für Joomla 5/6
    $session = method_exists($app, 'getSession') ? $app->getSession() : Factory::getSession();
    $token = $session->getFormToken();
    
    $booked_label = Text::_('COM_RENTALOTPLUS_BOOKED');
    
    // Joomla controller task (login, ACL and CSRF token are checked there)
    $ajax_url = 'index.php?option=com_rentalotplus&controller=booking&task=booked_dates&format=raw';
    
    $script = "
    jQuery(document).ready(function(\$) {
        var rpDateOptions = JSON.parse(\$('#rp-script-date-options').html());
        var bookedDates = [];
        var bookedRanges = [];
        
        \$('#date_from, #booking_filter_start_date, [name=\"date_from\"], [name*=\"start_date\"]').attr('data-field-type', 'arrival');
        \$('#date_to, #booking_filter_end_date, [name=\"date_to\"], [name*=\"end_date\"]').attr('data-field-type', 'departure');
        \$('#date_booked, [name=\"date_booked\"], [name*=\"payment\"]').attr('data-field-type', 'free');
        
        // true  = the departure day of one booking may be the arrival day of the next (turnover day)
        // false = every day from arrival to departure of an existing booking is blocked
        var allowTurnover = true;
        var bookedLabel = " . json_encode($booked_label) . ";
        
        function loadBooked() {
            var propertyId = \$('#unit_id').val() || \$('select[name=\\\"unit_id\\\"]').val() || 0;
            var bookingId = \$('#adminForm input[name=\\\"id\\\"]').val() || 0;
            bookedDates = [];
            bookedRanges = [];
            
            if (propertyId > 0) {
                \$.ajax({
                    url: '" . $ajax_url . "',
                    type: 'POST',
                    data: {
                        unit_id: propertyId,
                        exclude_id: bookingId,
                        '" . $token . "': 1
                    },
                    dataType: 'json',
                    success: function(response) {
                        if (response.success) {
                            bookedDates = Object.values(response.dates);
                            bookedRanges = response.ranges || [];
                        }
                        initDatepickers();
                    },
                    error: function(xhr, status, err) {
                        console.error('Rentalot Plus: booked dates could not be loaded:', status, err, xhr.status);
                        initDatepickers();
                    }
                });
            } else {
                initDatepickers();
            }
        }
        
        loadBooked();
        \$('#unit_id, select[name=\\\"unit_id\\\"]').on('change', loadBooked);
        
        function initDatepickers() {
            \$('.rp-date-picker').datepicker('destroy');
            rpDateOptions.numberOfMonths = 1;
            rpDateOptions.showButtonPanel = false;
            
            \$('.rp-date-picker').each(function() {
                var \$field = \$(this);
                var fieldType = \$field.data('field-type') || 'arrival';
                var options = \$.extend({}, rpDateOptions);
                
                if (fieldType === 'departure') {
                    var fieldName = \$field.attr('name');
                    var arrivalFieldName = fieldName.replace('end_date', 'start_date').replace('date_to', 'date_from');
                    var \$arrivalField = \$('[name=\"' + arrivalFieldName + '\"]');
                    
                    if (\$arrivalField.length) {
                        var arrivalDate = \$arrivalField.datepicker('getDate');
                        if (arrivalDate) {
                            options.defaultDate = arrivalDate;
                            options.minDate = arrivalDate;
                        }
                        
                        \$arrivalField.on('change', function() {
                            var newArrivalDate = \$(this).datepicker('getDate');
                            if (newArrivalDate) {
                                \$field.datepicker('option', 'defaultDate', newArrivalDate);
                                \$field.datepicker('option', 'minDate', newArrivalDate);
                            }
                        });
                    }
                }
                
                options.beforeShowDay = function(date) {
                    if (fieldType === 'free') {
                        return [true, '', ''];
                    }
                    
                    var dateString = \$.datepicker.formatDate('yy-mm-dd', date);
                    var isBlocked = false;
                    
                    // the selected arrival date (needed so a stay cannot run over a later booking)
                    var arrivalString = '';
                    var nextCheckIn = '';
                    if (fieldType === 'departure') {
                        var depName = \$field.attr('name') || '';
                        var \$arr = \$('[name=\\\"' + depName.replace('end_date', 'start_date').replace('date_to', 'date_from') + '\\\"]');
                        var arrDate = \$arr.length ? \$arr.datepicker('getDate') : null;
                        if (arrDate) {
                            arrivalString = \$.datepicker.formatDate('yy-mm-dd', arrDate);
                            for (var j = 0; j < bookedRanges.length; j++) {
                                var ci = bookedRanges[j].check_in;
                                if (ci >= arrivalString && (nextCheckIn === '' || ci < nextCheckIn)) {
                                    nextCheckIn = ci;
                                }
                            }
                        }
                    }
                    
                    for (var i = 0; i < bookedRanges.length; i++) {
                        var checkIn = bookedRanges[i].check_in;
                        var checkOut = bookedRanges[i].check_out;
                        
                        if (fieldType === 'arrival') {
                            // occupied nights: check-in day up to the day before check-out
                            if (dateString >= checkIn && (allowTurnover ? dateString < checkOut : dateString <= checkOut)) {
                                isBlocked = true;
                                break;
                            }
                        } else if (fieldType === 'departure') {
                            if (dateString <= checkOut && (allowTurnover ? dateString > checkIn : dateString >= checkIn)) {
                                isBlocked = true;
                                break;
                            }
                        }
                    }
                    
                    // departure: nothing behind the next existing booking
                    if (!isBlocked && fieldType === 'departure' && nextCheckIn !== '' &&
                        (allowTurnover ? dateString > nextCheckIn : dateString >= nextCheckIn)) {
                        isBlocked = true;
                    }
                    
                    if (isBlocked) {
                        return [false, 'booked-date', bookedLabel];
                    }
                    return [true, '', ''];
                };
                
                \$field.datepicker(options);
            });
        }
    });
    ";
    
    // CSS bleibt inline
    $style = "
    <style>
    .ui-datepicker td.booked-date,
    .ui-datepicker td.booked-date span {
        background: #d9d9d9 !important;
        color: #888 !important;
        cursor: not-allowed;
        opacity: 1 !important;
    }
        </style>
    ";
    
if ($app->isClient('administrator'))		// this script (booked days from the booking controller) is only for the back end
        $wa->addInlineScript($script);
    $document->addCustomTag($style);
}

//---------------------------------------------------------------------------------------------
// Make a date picker field for the FRONT END
//
static function make_date_field($config_data, $field_type, $date_value, $instance='', $unit_id=0)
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
    
    self::init_jQuery_datepicker('blue', '', $date_format, $first_day, 1, false, $field_type);  // <- field_type übergeben
    $class = 'rp-date-picker form-control lad-input-inline '.$extra_class;
    $html = '<input type="text" name="'.$field_name.'" id="'.$field_name.'" value="'.$date_value.'" autocomplete="off" class="'.$class.'" data-field-type="'.$field_type.'">'; // <- data-field-type hinzufügen
    return $html;
}

}