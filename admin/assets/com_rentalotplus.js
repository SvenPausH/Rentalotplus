// ********************************************************************
// Product     : Rentalot Plus
// Date        : 12 April 2024
// Copyright   : Les Arbres Design 2009-2024, modifications by Sven
// Contact     : https://github.com/SvenPausH/Rentalotplus
// Licence     : GNU General Public License
// Description : All back end Javascript
// *********************************************************************

document.addEventListener('DOMContentLoaded', function() 
    {
    if (!window.jQuery)
        document.getElementById('system-message-container').innerHTML = '<div class="alert alert-error">ERROR: jQuery is not loaded - Rentalot Plus will not work correctly</div>'; 
    });

// Lists of templates and CSS files: keep the Delete button disabled while a file or template of the system is selected

window.addEventListener('load', function() 
    {
    var form = document.getElementById('adminForm');
    if (!form || !form.boxchecked || !document.querySelector('tr.rpj-no-delete'))
        return;
    form.boxchecked.addEventListener('change', function()
        {
        setTimeout(function()                                   // after Joomla's own listener, which enables the button
            {
            var button = document.querySelector('joomla-toolbar-button[task="remove"], joomla-toolbar-button[task="delete"]');
            if (button && button.setDisabled && document.querySelector('tr.rpj-no-delete input[name="cid[]"]:checked'))
                button.setDisabled(true);
            }, 0);
        });
    });

jQuery(document).ready(function() {
    jQuery('.ladj-change-submit').on('change', lad_submit); 
    jQuery('.ladj-click-submit').on('click', lad_submit); 
    jQuery('form.lad-filterform').on('keydown', 'input[type="text"], input[type="search"]', lad_filter_enter);
    jQuery('.ladj-check-all').on('click', function() {Joomla.checkAll(this)}); 
    jQuery('.ladj-list-task').on('click', lad_list_task); 
    jQuery('.ladj-copy-to-clipboard').on('click', lad_copy_to_clipboard);     
    jQuery('.ladj-window-open').on('click', lad_window_open);
    jQuery('.ladj-save-order').on('click', lad_save_order);
    jQuery('.ladj-reset-task').on('submit', lad_reset_task);
    jQuery('.ladj-numbers-only').on('keypress', lad_numbers_only);
    jQuery('.ladj-html-preview').on('input',lad_html_preview);
    jQuery('.ladj-html-preview').each(lad_html_preview);
    jQuery('.rpj-doc-task').on('click', rp_doc_task);
    jQuery('.rpj-check-toggle').on('click', rp_check_toggle);
jQuery('.rpj-price-set-checked').on('click', rp_price_set_checked);
    jQuery('.rp-clean').on('change blur', rp_clean_field);
    jQuery('.rp-clean').on('paste', function() { var el = this; setTimeout(function() { rp_clean_field.call(el); }, 0); });
    jQuery('.rpj-booking-search').on('input',rp_booking_search).trigger('input'); // trigger on page load
    jQuery('#category').on('change',rp_template_fields).trigger('change');
    jQuery('.rpj_update').on('keyup', rp_booking_update_totals);
    if (jQuery('.rpj_update').length)
        {
        rp_booking_update_totals();     // run once on loading the booking page
        rp_format_amounts();
        }
    rp_init_date_pickers();
    rp_init_default_extras();
    rp_init_ttax_seasons();
});

//-------------------------------------------------------------------------------------
// The table of seasons of a tourist tax rule: add and remove rows, show the columns for the selected type of rates
//
function rp_init_ttax_seasons()
{
    var table = document.querySelector('.rpj-ttax-seasons');
    if (!table)
        return;
    var body = table.querySelector('tbody');
    var rate_type = document.querySelector('select[name="rate_type"]');
    var template = document.getElementById('rpj-ttax-row');

    function show_columns()
        {
        var name = {1: 'person', 2: 'booking', 3: 'percent'}[rate_type.value];
        table.closest('form').querySelectorAll('[data-rate]').forEach(function(element)
            {
            element.hidden = (element.dataset.rate.split(' ').indexOf(name) == -1);
            });
        }

    function add_row()
        {
        body.appendChild(template.content.cloneNode(true));
        show_columns();
        }

    rate_type.addEventListener('change', show_columns);
    document.querySelector('.rpj-ttax-add').addEventListener('click', function()
        {
        add_row();
        body.lastElementChild.querySelector('input').focus();
        });
    body.addEventListener('click', function(e)
        {
        var button = e.target.closest('.rpj-ttax-remove');
        if (!button)
            return;
        button.closest('tr').remove();
        if (!body.rows.length)
            add_row();
        });
    show_columns();
}

//-------------------------------------------------------------------------------------
// New booking: extras that are only offered for some units get their default quantity when one of these units is selected
// and 0 for the other units. Extras for all units already have their default quantity, see setDefaultQuantities()
//
function rp_init_default_extras()
{
    var table = document.querySelector('.rpj-booking-extras');
    var unit = document.querySelector('select[name="unit_id"]');
    if (!table || !unit || !table.querySelector('tr[data-units]'))
        return;
    unit.addEventListener('change', rp_default_extras);
    if (table.dataset.new)                                  // not after "Get Prices": keep what was entered
        rp_default_extras();
}

function rp_default_extras()
{
    var unit_id = document.querySelector('select[name="unit_id"]').value;
    document.querySelectorAll('.rpj-booking-extras tr[data-units]').forEach(function(row)
        {
        var quantity = row.querySelector('input[name^="extra_quantity_"]');
        var price = row.querySelector('input[name^="extra_total_price_"]');
        if (row.dataset.units.split(',').indexOf(unit_id) == -1)
            {
            quantity.value = 0;
            price.value = 0;
            }
        else if (!(quantity.value > 0))
            quantity.value = row.dataset.default;
        });
    rp_booking_update_totals();
}

//-------------------------------------------------------------------------------------
// Enter in a text field of a filter form (e.g. the booking search) does the same as the "Go" button
// - the buttons are type="button", so the browser does not submit the form by itself
// - forms without a "Go" button are left alone
//
function lad_filter_enter(e)
{
    if ((e.key !== 'Enter') || e.isComposing)
        return;
    var go = jQuery(this.form).find('button.ladj-click-submit').filter(function() {
        return jQuery(this).attr('data-task') !== 'reset_search';
        }).first();
    if (go.length == 0)
        return;
    e.preventDefault();
    if (window.RPDatePicker)
        RPDatePicker.hide();
    go.trigger('click');
}

function lad_submit(e)
{
    e.preventDefault();    
    if (typeof(jQuery(this).attr('data-controller')) != 'undefined') 
        this.form.controller.value = jQuery(this).attr('data-controller');
    if (typeof(jQuery(this).attr('data-task')) != 'undefined') 
        this.form.task.value = jQuery(this).attr('data-task');
    this.form.submit();
}

function lad_list_task(e)
{
    e.preventDefault();    
    var id = jQuery(this).attr('data-id'); 
    var task = jQuery(this).attr('data-task'); 
    Joomla.listItemTask(id, task);
}

function lad_copy_to_clipboard()
{
    if (typeof(jQuery(this).attr('data-value')) != 'undefined') 
        var data = jQuery(this).attr('data-value');
    else
        var data = this.innerHTML; 
    var ta = document.createElement('textarea');
    ta.id = 'ta'; 
    ta.style.height = 0; 
    document.body.appendChild(ta);
    ta.value = data; 
    ta.select();
    document.execCommand('copy'); 
    document.body.removeChild(ta);
    var text_copy = Joomla.JText._('COM_RENTALOTPLUS_COPY');
    var text_copied = Joomla.JText._('COM_RENTALOTPLUS_COPIED');
    if (typeof(bootstrap) == 'undefined')
        {  // Bootstrap 3 (Joomla 3)
        jQuery('.hasTooltip').attr('title',text_copy).tooltip('fixTitle');
        jQuery(this).attr('title', text_copied).tooltip('fixTitle').tooltip('show');
        }
    else
        {  // Bootstrap > 3 (Joomla 4)
        jQuery('.hasTooltip').attr('data-bs-original-title', text_copy).tooltip('_fixTitle');
        jQuery(this).attr('data-bs-original-title', text_copied).tooltip('_fixTitle').tooltip('show');
        }
}

function lad_window_open(e)
{
    e.preventDefault();
    var link = this.getAttribute('href');
    window.open(link, 'lad_win', 'width=640,height=480,scrollbars=1,location=0,menubar=0,resizable=1');
}

function lad_save_order(e)
{
    e.preventDefault();    
    jQuery('[id^=cb]').prop('checked', true);
    Joomla.submitform('saveorder');
}

function lad_reset_task()
{
    if (jQuery('#task').val() != '')
        setTimeout(function () {
            jQuery('#task').val('');}, 2000);
}

// ------------------------------------------------------------------------------------
// Constrain a field so that the user can only enter the characters 0 - 9 and . and -
// Called by the 'onkeypress' event of numeric text fields
// - doesn't stop a user pasting alpha characters in so field must still be validated when submitted
//
function lad_numbers_only(e) 
{
    var code = e.charCode?e.charCode:e.keyCode;
    if ((code == 45) || (code == 46) || (code > 47 && code < 58))
        return true;
    return false;
}

function rp_doc_task(e)
{
    e.preventDefault();    
    document.getElementById('task').value = jQuery(this).attr('data-task');
    document.getElementById('doc_index').value = jQuery(this).attr('data-index');
    document.getElementById('adminForm').submit();
}

// ------------------------------------------------------------------------------------
// The back end booking page
// - update totals when amounts change
//
function rp_booking_update_totals()
{
    var extras_total = 0.0;
    jQuery('input[name^="extra_total_price_"]').each(function() {
        var v = this.value;
        if (isNaN(v))
            this.value = 0.00;
        else
            extras_total += (v * 1);
        });
    extras_total = extras_total.toFixed(2);
    jQuery('#_total_extras').val(extras_total);     // on the Extras tab
    jQuery('#extras_price').val(extras_total);      // on the Payments tab

// tourist tax	

var tourist_tax = document.adminForm.tourist_tax.value;
if (isNaN(tourist_tax))
	{
	tourist_tax = 0;
	document.adminForm.tourist_tax.value = 0;
	}

// calculate the total amount due for the entire booking

var base_price = document.adminForm.base_price.value;
if (isNaN(base_price))
	base_price = 0;
var security_price = document.adminForm.security_price.value;
if (isNaN(security_price))
	security_price = 0;
var due_total = (base_price * 1) + (extras_total * 1) + (tourist_tax * 1) + (security_price * 1);
document.adminForm._total_price.value = due_total.toFixed(2);

// calculate total payments made

var p1 = document.adminForm.payment1_amount.value;
if (isNaN(p1))
	p1 = 0;
var p2 = document.adminForm.payment2_amount.value;
if (isNaN(p2))
	p2 = 0;
var p3 = document.adminForm.payment3_amount.value;
if (isNaN(p3))
	p3 = 0;
var p4 = document.adminForm.payment4_amount.value;
if (isNaN(p4))
	p4 = 0;
var pay_total = (p1 * 1) + (p2 * 1) + (p3 * 1) + (p4 * 1);
document.adminForm._total_payments.value = pay_total.toFixed(2);

// if there is a difference between the total due and the total payments, show it

if (due_total.toFixed(2) != pay_total.toFixed(2))
	{
	var diff = pay_total - due_total;
	document.adminForm.difference.value = diff.toFixed(2);
    jQuery('#rpj_difference').show();
	}
else
	{
	document.adminForm.difference.value = '';
    jQuery('#rpj_difference').hide();
	}

// calculate and show the total amount currently outstanding

var outstanding = due_total;
if (document.adminForm.payment1_paid1.checked)
	outstanding = outstanding - p1;
if (document.adminForm.payment2_paid1.checked)
	outstanding = outstanding - p2;
if (document.adminForm.payment3_paid1.checked)
	outstanding = outstanding - p3;
if (document.adminForm.payment4_paid1.checked)
	outstanding = outstanding - p4;
document.adminForm._outstanding.value = outstanding.toFixed(2);
}

// ------------------------------------------------------------------------------------
// format amounts for all fields that have class ladj-numbers-only
//
function rp_format_amounts()
{
    jQuery('input.ladj-numbers-only').each(function() {
        var v = this.value;
        if (isNaN(v) || (v == 0))
            this.value = '';
        else
            this.value = (v * 1).toFixed(2);
        });
}

// ------------------------------------------------------------------------------------
// hide the date fields when there are characters in the search field
//
function rp_booking_search()
{
    if (jQuery(this).val().trim().length === 0)
        jQuery(this).next().show();
    else
        jQuery(this).next().hide();
}

// ------------------------------------------------------------------------------------
// HTML preview field type
// Propagate content from the HTML div to the preview div
//
function lad_html_preview() 
{
    var rp_base=Joomla.getOptions('rp_base','');
    var html = jQuery(this).val();
    var content = html.replace('src=\"images', 'src=\"' + rp_base + '/images');
    var preview_id = jQuery(this).attr('id') + '_preview';
    jQuery('#'+preview_id).html(content); 
}

// ------------------------------------------------------------------------------------
// Edit all prices page ...
// Toggle the state of all the checkboxes selected by the target element
//
function rp_check_toggle()
{
    var targets = jQuery(this).attr('data-class'); 
    var target_value = jQuery(this).prop('checked'); // true or false
    jQuery(targets).prop('checked', target_value);
}

// ------------------------------------------------------------------------------------
// Edit all prices page ...
// - Check the new prices (standard, tariff 1, tariff 2) and propagate them to all price fields that have their checkbox checked
// - an empty new price field leaves that price unchanged
//
function rp_price_set_checked()
{
    var fields = [['#new_price', 'price'], ['#new_price1', 'price1'], ['#new_price2', 'price2']];
    var values = [];
    var ok = true;
    for (var f = 0; f < fields.length; f++)
        {
        var field = jQuery(fields[f][0]);
        if (field.length == 0)
            continue;
        var value = String(field.val()).trim().replace(',', '.');
        field.css({backgroundColor:''});
        if (value === '')
            continue;
        if (!jQuery.isNumeric(value))
            {
            field.css({backgroundColor:'#f5adad'});
            ok = false;
            continue;
            }
        values.push([fields[f][1], value]);
        }
    if (!ok)
        return;
    var comment = jQuery('#new_comment');                // the comment is text, an empty field leaves it unchanged
    if ((comment.length != 0) && (String(comment.val()).trim() !== ''))
        values.push(['comment', String(comment.val()).trim()]);
    if (values.length == 0)
        {
        jQuery('#new_price').css({backgroundColor:'#f5adad'});
        return;
        }
    var checkboxes = jQuery('.rpj_price:checkbox:checked');
    for (var i = 0; i < checkboxes.length; i++)
        {
        var db_id = jQuery(checkboxes[i]).attr('data-dbid');
        for (var v = 0; v < values.length; v++)
            {
            var input = document.getElementById(values[v][0]+'['+db_id+']');
            if (input)
                input.value = values[v][1];
            }
        }
    return true;
}

// ------------------------------------------------------------------------------------
// Text template edit page
// - Customise the template editor for the specific template type
//
function rp_template_fields()
{
    var value = jQuery('#category').val();  // get list or hidden field value
    rp_hide_by_class('rpj_all');            // hide all elements with class 'rpj_all'
    switch(parseInt(value))
    {
    case 8: // CONFIG_CATEGORY_TEMPLATE_USER
        rp_show_by_class('rpj_desc');
        rp_show_by_class('rpj_subj');
        rp_show_by_class('rpj_name');
        break;
    case 9:  // CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_CLIENT
    case 17: // CONFIG_CATEGORY_TEMPLATE_SYS_EMAIL_ADMIN
        rp_show_by_class('rpj__desc');
        rp_show_by_class('rpj_subj');
        break;
    case 11: // CONFIG_CATEGORY_TEMPLATE_TEXT_NO_MERGE
        rp_show_by_class('rpj__desc');
        break;
    case 12: // CONFIG_CATEGORY_TEMPLATE_TEXT_MERGE
        rp_show_by_class('rpj__desc');
        break;
    case 16: // CONFIG_CATEGORY_MY_BOOKING_TEMPLATE
        rp_show_by_class('rpj_desc');
        rp_show_by_class('rpj_auto');
        rp_show_by_class('rpj_name');
        break;
    }
}

function rp_hide_by_class(classname) 
{
    jQuery('.'+classname).parents('div[class=\"control-group\"]').hide();
}

function rp_show_by_class(classname)
{
    jQuery('.'+classname).parents('div[class=\"control-group\"]').show(); // restores the original display property
}

//-------------------------------------------------------------------------------------
// Clean text that was typed or pasted into the booking fields (same rules as LARP_Util::clean_text() on the server)
// - removes invisible characters that are often copied from HTML e-mails
// - turns special blanks into normal ones, collapses repeated blanks, trims both ends
// - e-mail fields: no blanks at all, "Name <a@b.de>" becomes "a@b.de", lower case domain
//
function rp_clean_value(value, is_email)
{
    value = value.replace(/[\u00AD\u034F\u115F\u1160\u17B4\u17B5\u180B-\u180E\u200B\u2060-\u2064\u206A-\u206F\u3164\uFE00-\uFE0F\uFEFF\uFFA0\uFFF9-\uFFFB]/g, '');
    var non_latin = true;                                   // joiners and direction marks belong to some scripts, keep them there
    try
        {
        non_latin = new RegExp('\\p{L}', 'u').test(value.replace(new RegExp('\\p{Script=Latin}', 'gu'), ''));
        }
    catch (e) {}                                            // old browser: be careful and keep them
    if (!non_latin)
        value = value.replace(/[\u061C\u200C-\u200F\u202A-\u202E\u2066-\u2069]/g, '');
    value = value.replace(/[\u00A0\u0085\u1680\u2000-\u200A\u2028\u2029\u202F\u205F\u3000]/g, ' ');
    value = value.replace(/\s+/g, ' ').trim();
    if (is_email)
        {
        var m = value.match(/<([^<>\s]+@[^<>\s]+)>/);
        if (m)
            value = m[1];
        value = value.replace(/^mailto:/i, '').replace(/\s+/g, '');
        value = value.replace(/^[.,;:'"<>()\[\]]+|[.,;:'"<>()\[\]]+$/g, '');
        var at = value.lastIndexOf('@');
        if (at !== -1)
            value = value.substring(0, at + 1) + value.substring(at + 1).toLowerCase();
        }
    return value;
}

function rp_clean_field()
{
    var $field = jQuery(this);
    var old_value = $field.val();
    var new_value = rp_clean_value(old_value, $field.hasClass('rp-clean-email'));
    if (new_value !== old_value)
        $field.val(new_value);
}

//-------------------------------------------------------------------------------------
// Connect the date fields with our date picker (rp_datepicker.js)
// - booking: the days of existing bookings are not offered for the arrival and departure date of the selected unit
// - price: the days that already have a price are not offered, see load_price_ranges() in the price view
//
function rp_init_date_pickers() 
{
    var settings = Joomla.getOptions('rp_date_picker', null);
    if (!settings || !window.RPDatePicker)
        return;
    var ranges = [];                                // [{check_in: 'yyyy-mm-dd', check_out: 'yyyy-mm-dd'}, ...]
    var prices = Joomla.getOptions('rp_price_dates', null);
    if (prices)
        {
        var price_unit = document.getElementById(prices.unit_field);
        document.querySelectorAll('.rp-date-picker').forEach(function(field) {
            rp_init_date_field(field, function() {return (price_unit && prices.ranges[price_unit.value]) || [];}, prices.label);
            });
        return;
        }
    document.querySelectorAll('.rp-date-picker').forEach(function(field) {
        rp_init_date_field(field, function() {return ranges;});
        });

    var unit = document.getElementById('unit_id') || document.querySelector('select[name="unit_id"]');
    var controller = document.querySelector('#adminForm input[name="controller"]');
    if (!unit || !controller || (controller.value !== 'booking'))     // only when editing a booking
        return;
    var request = 0;

    function load_booked()
    {
        var this_request = ++request;               // only the answer for the last selected unit counts
        ranges = [];
        if (!(parseInt(unit.value, 10) > 0))
            return;
        var booking_id = document.querySelector('#adminForm input[name="id"]');
        var data = new URLSearchParams();
        data.append('unit_id', unit.value);
        data.append('exclude_id', booking_id ? booking_id.value : 0);
        data.append(settings.token, 1);
        fetch(settings.booked_url, {method: 'POST', body: data, credentials: 'same-origin'})
            .then(function(response) {return response.json();})
            .then(function(answer)
                {
                if (this_request !== request)
                    return;
                if (answer.success)
                    ranges = answer.ranges || [];
                RPDatePicker.refresh();
                })
            .catch(function(error) {console.error('Rentalot Plus: booked dates could not be loaded:', error);});
    }

    load_booked();
    jQuery(unit).on('change', load_booked);         // jQuery also gets the events that other scripts trigger with jQuery
}

//-------------------------------------------------------------------------------------
// Initialise a single date field
// - arrival: date_from, ...start_date; departure: date_to, ...end_date; free: all days can be selected
// - the departure date cannot be before the arrival date
// - the departure day of one booking may be the arrival day of the next one
// - price_label is only passed for prices: the tooltip of the blocked days, the date picker then opens at the first day without a price
//
function rp_init_date_field(field, get_ranges, price_label)
{
    var type = field.getAttribute('data-field-type') || 'arrival';
    if ((field.name == 'date_from') || field.name.includes('start_date'))
        type = 'arrival';
    if ((field.name == 'date_to') || field.name.includes('end_date'))
        type = 'departure';
    if ((field.name == 'date_booked') || field.name.includes('payment'))
        type = 'free';

    var arrival_field = null;
    if (type == 'departure')
        {
        var arrival_name = field.name.replace('end_date', 'start_date').replace('date_to', 'date_from');
        arrival_field = document.querySelector('input[name="' + arrival_name + '"]');
        }

    function arrival()
    {
        return arrival_field ? RPDatePicker.get(arrival_field) : '';
    }

    function blocked(day)
    {
        if (type == 'free')
            return false;
        var arrival_day = arrival();
        var next_in = '';                           // the next existing booking after the arrival date
        var ranges = get_ranges();
        for (var i = 0; i < ranges.length; i++)
            {
            var check_in = ranges[i].check_in;
            var check_out = ranges[i].check_out;
            if (type == 'arrival')
                {
                if ((day >= check_in) && (day < check_out))
                    return true;
                continue;
                }
            if ((day > check_in) && (day <= check_out))
                return true;
            if ((arrival_day !== '') && (check_in >= arrival_day) && ((next_in === '') || (check_in < next_in)))
                next_in = check_in;
            }
        return (next_in !== '') && (day > next_in);
    }

    function first_free_day()                       // the ranges are sorted by date
    {
        var day = RPDatePicker.today();
        get_ranges().forEach(function(range) {
            if ((day >= range.check_in) && (day < range.check_out))
                day = range.check_out;
            });
        return day;
    }

    var options = {blocked: blocked, minDate: arrival};
    if (price_label)
        {
        options.label = price_label;
        options.startDate = first_free_day;
        }
    RPDatePicker.attach(field, options);

    if (arrival_field)
        arrival_field.addEventListener('change', function()
            {   // a departure date before the new arrival date is moved to the arrival date
            var departure = RPDatePicker.get(field);
            if (departure && arrival() && (departure < arrival()))
                RPDatePicker.set(field, arrival());
            });
}
