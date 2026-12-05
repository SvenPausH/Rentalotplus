// ********************************************************************
// Product      : Rentalot Plus
// Date        : 28 December 2023
// Copyright	: Les Arbres Design 2009-2023
// Contact      : https://www.lesarbresdesign.info
// Licence      : GNU General Public License
// *********************************************************************
// This file is always loaded by Rentalot Plus on the front end
// *********************************************************************
//
function rp_version() {return '20.03';}

jQuery(document).ready(function() {
	jQuery('.rpd_clickable').on('click', rp_click_handler);
    jQuery('.rpj_selectors select').on('change', rp_selector);
    jQuery('.rpj_select_month select').on('change', rp_select_month);
    jQuery('.rpj_button').on('click', rp_button);
	jQuery('.rpj_btn_search').on('click', rp_ajax_search);
    jQuery('.rpj_btn_book1_continue').on('click', rp_book1_form);
    jQuery('.rpj_btn_enquiry_send').on('click', rp_enquiry_form);  
    jQuery('.rpj_reload_captcha').on('click', rp_reload_captcha);  
    jQuery('.rpj_button_toggler').on('click', rp_toggle_button);  
    jQuery('.rpj_terms_toggler').on('click', rp_toggle_terms);      
    jQuery('.rpj_window_open').on('click', rp_window_open);  
    jQuery('.rpj_date_from').each(rp_init_date_picker); 
    jQuery('.rpj_check_avail').each(rp_init_check_avail);
    jQuery('.rpj-map-data').each(rp_map);
    rp_init_number_buttons();
    rp_init_tooltips();
    rp_check_cookie();
    if (jQuery('.rpj_timeout').length)          // used on the payment confirmation page
        setTimeout("history.back();",900000);   // 15 minutes
});

// ------------------------------------------------------------------------------------
// Changes the month shown by the "condensed" daily calendar
//
function rp_select_month()
{
    var unit_id = jQuery(this).attr('data-unit');
    var month = jQuery(this).val();
    jQuery('.rpdc_u'+unit_id).hide();
    jQuery('#rpdc_'+unit_id+'_'+month).show();
}

//-------------------------------------------------------------------------------------
// The "onclick" event handler that gets called when the user clicks on a calendar cell
// "this" is the html element the user clicked
//
function rp_click_handler()
{
    if (typeof window.rpd_state == 'undefined')
        window.rpd_state = new Array();     // a per unit array of variables 

    unit_id = rp_get_unit_id(this);

    if ((window.rpd_state[unit_id]['state'] == 1) || (window.rpd_state[unit_id]['state'] >= 3))             // expecting a start date
        {
        window.rpd_state[unit_id]['state'] = 2;                         // we now have a start date
        window.rpd_state[unit_id]['start_element'] = this;              // save the start date html element
        var start_day = this.firstChild.innerHTML;                      // the day is in a <span> in the clicked cell
        start_day = start_day.replace(/\D/g, '');                       // remove any non-numeric characters (e.g. &nbsp;)
        if (start_day.length == 1)                                      // we need it with a leading zero
            start_day = '0'+start_day;
        var node = this;                                                // we need to find the containing table
        while (node.nodeName != 'TABLE' && node.parentNode)             // until we find a <table> element
            node = node.parentNode;                                     // iterate up the dom tree
        var table_id = node.id;                                         // the <table> has an id of rpdt_YYYY-MM_UnitID
        var start_year = table_id.substring(5,9);                       // get the year
        var start_month = table_id.substring(10,12);                    // get the month
        window.rpd_state[unit_id]['start_date'] = start_year+'-'+start_month+'-'+start_day;       // store the start date in a global variable
        var hdr_id = table_id+'_hdr';                                   // id of element with month name and year in local language
        node = document.getElementById(hdr_id);                         // header element
        window.rpd_state[unit_id]['start_text'] = start_day+' '+node.innerHTML;           // the full start date in local language
        window.rpd_state[unit_id]['end_date'] = ''
        window.rpd_state[unit_id]['end_text'] = '';
        window.rpd_state[unit_id]['price_text'] = '';
        rp_set_text(window.rpd_state[unit_id]['state'], window.rpd_state[unit_id]['start_text'], window.rpd_state[unit_id]['end_text'], window.rpd_state[unit_id]['price_text']);
        }
    else                                                                // expecting an end date
        {
        window.rpd_state[unit_id]['state'] = 3;                         // we now have an end date
        window.rpd_state[unit_id]['end_element'] = this;                // save the end date html element
        var end_day = this.firstChild.innerHTML;                        // the day is in a <span> in the clicked cell
        end_day = end_day.replace(/\D/g, '');                           // remove any non-numeric characters (e.g. &nbsp;)
        if (end_day.length == 1)                                        // we need it with a leading zero
            end_day = '0'+end_day;
        var node = this;                                                // we need to find the containing table
        while (node.nodeName != 'TABLE' && node.parentNode)
            node = node.parentNode;
        var table_id = node.id;                                         // the <table> has an id of rpdt_YYYY-MM_UnitID
        var end_year = table_id.substring(5,9);
        var end_month = table_id.substring(10,12);
        window.rpd_state[unit_id]['end_date'] = end_year+'-'+end_month+'-'+end_day;
        var hdr_id = table_id+'_hdr';                                   // id of element with month name and year in local language
        node = document.getElementById(hdr_id);                         // header element
        window.rpd_state[unit_id]['end_text'] = end_day+' '+node.innerHTML;    // the full end date in local language
        daily_get_availability(unit_id);                                       // make an ajax call to the server
        window.rpd_state[unit_id]['price_text'] = '<span class="rpd_check_loading">&nbsp;</span>';
        rp_set_text(window.rpd_state[unit_id]['state'], window.rpd_state[unit_id]['start_text'], window.rpd_state[unit_id]['end_text'], window.rpd_state[unit_id]['price_text']);
        }
}

//-------------------------------------------------------------------------------------
// Show relevant text and styling for the clickable daily calendar
//
function rp_set_text(state, start_text, end_text, price_text)
{  
    var text = '';
    switch(state)
        {
        case 1:                     // initialised and expecting a start date
            break;
            
        case 2:                     // got a start date, expecting an end date
            jQuery('td').removeClass('rpd_active_arrival');
            jQuery('td').removeClass('rpd_active_depart');
            jQuery(window.rpd_state[unit_id]['start_element']).addClass('rpd_active_arrival');
            var rp_click_depart = Joomla.getOptions('rp_click_depart', '');
            text = '<div class="rpd_selected_dates">'+rp_click_depart+'</div>';
            rp_time_message(text);
            break;
            
        case 3:                     // got an end date, expecting a new start date
            jQuery(window.rpd_state[unit_id]['end_element']).addClass('rpd_active_depart');
            text = '<div class="rpd_selected_dates">'+start_text+' - '+end_text+'</div>'+price_text;
            rp_show_message(text);
            break;

        case 4:                     // got a response, expecting a new start date
            text = '<div class="rpd_selected_dates">'+start_text+' - '+end_text+'</div>'+price_text;
            rp_show_message(text);
            break;
        }
}

//-------------------------------------------------------------------------------------
// Get availability for the clickable daily views
//
function daily_get_availability(unit_id)
{
    if (window.rpd_state[unit_id]['start_date'] > window.rpd_state[unit_id]['end_date'])
        {       // user entered dates the wrong way round, so swap everything round for him
        var t = window.rpd_state[unit_id]['start_date'];
        window.rpd_state[unit_id]['start_date'] = window.rpd_state[unit_id]['end_date'];
        window.rpd_state[unit_id]['end_date'] = t;
        t = window.rpd_state[unit_id]['start_element'];
        window.rpd_state[unit_id]['start_element'] = window.rpd_state[unit_id]['end_element'];
        window.rpd_state[unit_id]['end_element'] = t;
        jQuery(window.rpd_state[unit_id]['start_element']).removeClass('rpd_active_depart');
        jQuery(window.rpd_state[unit_id]['start_element']).addClass('rpd_active_arrival');
        jQuery(window.rpd_state[unit_id]['end_element']).removeClass('rpd_active_arrival');
        jQuery(window.rpd_state[unit_id]['end_element']).addClass('rpd_active_depart');
        t = window.rpd_state[unit_id]['start_text'];
        window.rpd_state[unit_id]['start_text'] = window.rpd_state[unit_id]['end_text'];
        window.rpd_state[unit_id]['end_text'] = t;
        }
    var date_from = rp_reformat_date(window.rpd_state[unit_id]['start_date']);
    var date_to = rp_reformat_date(window.rpd_state[unit_id]['end_date']);
    rp_set_cookie(unit_id, null, date_from, date_to, null);
    var url = '?option=com_rentalotplus&controller=check&task=ajax_get_availability&format=raw&tmpl=component&version=daily&datefrom='
        +date_from+'&dateto='+date_to+'&unit_id='+unit_id;
        
    jQuery.ajax({url: url, dataType: "text", type: "GET",
        success: function(responseText, status, xhr) {
            window.rpd_state[unit_id]['price_text'] = responseText;
            if (responseText.indexOf('rpd_check_yes') != -1)
                window.rpd_state[unit_id]['state'] = 4;
            rp_set_text(window.rpd_state[unit_id]['state'], window.rpd_state[unit_id]['start_text'], window.rpd_state[unit_id]['end_text'], window.rpd_state[unit_id]['price_text']);
            jQuery('.rpj_button').on('click', rp_button);
            },
        error: function(xhr, status, error) 
            {rp_show_message('Ajax error: ['+status+'] '+ error + xhr.responseText);}
        });        
}

// ------------------------------------------------------------------------------------
// find the unit_id for any element of a daily availability table
// - find the parent <table> element and get the unit_id from the id
//
function rp_get_unit_id(node)
{
    while (node.nodeName != "TABLE" && node.parentNode)
        node = node.parentNode;
    unit_id = node.id.substring(13);        // id should be of the form "rpdt_YYYY-MM_UnitID"
    
// if global variables exist for this unit, we're done

    if (typeof window.rpd_state[unit_id] !== 'undefined')
        return unit_id;

// create and initialise variables for this unit_id
        
    window.rpd_state[unit_id] = new Array();
    window.rpd_state[unit_id]['state'] = 1;             // 1 = expecting a start date; 2 = expecting an end date; 
                                                        // 3 = waiting for a response or got a negative response, expecting a new start date
                                                        // 4 = got a positive response, expecting a new start date
    window.rpd_state[unit_id]['start_date'] = '';       // selected start date YYYY-MM-DD
    window.rpd_state[unit_id]['start_text'] = '';       // selected start date DD MMMM YYYY
    window.rpd_state[unit_id]['end_date'] = '';         // selected end date YYYY-MM-DD
    window.rpd_state[unit_id]['end_text'] = '';         // selected end date DD MMMM YYYY
    window.rpd_state[unit_id]['price_text'] = '';       // the price text returned by Ajax
    window.rpd_state[unit_id]['start_element'] = '';    // the start date html element
    window.rpd_state[unit_id]['end_element'] = '';      // the end date html element
    return unit_id;
}

// ------------------------------------------------------------------------------------
// re-format a date from YYYY-MM-DD to input date format. The input date formats are:
//   7: 31-12-17
//   8: 12-31-17
//  10: 2017-12-31
//  11: 31.12.2017
//  12: 12-31-2017
//  18: 31-12-2017
//
function rp_reformat_date(input_date)
{
    var yyyy = input_date.substring(0,4);
    var yy = input_date.substring(2,4);
    var mm = input_date.substring(5,7);
    var dd = input_date.substring(8);
    var input_date_format = Joomla.getOptions('rp_idf', '10');
    switch (input_date_format)
        {
        case '7':  return dd+'-'+mm+'-'+yy;
        case '8':  return mm+'-'+dd+'-'+yy;
        case '10': return input_date;
        case '11': return dd+'.'+mm+'.'+yyyy;
        case '12': return mm+'-'+dd+'-'+yyyy;
        case '18': return dd+'-'+mm+'-'+yyyy;
        }
}

//-------------------------------------------------------------------------------------
// Show a message in the middle of the page, that is dismissed by a click anywhere on the page
//
function rp_show_message(message)
{
    var msg_div = jQuery('#rp_js_msg1');
    if (!msg_div.length)
        msg_div = jQuery("<div>", {id: "rp_js_msg1", "class": "rpd_js_msg_outer"}).appendTo(document.body);
	msg_div.html('<div class="rpd_js_msg_inner">'+message+'</div>');
    jQuery('#rp_js_msg1').addClass('rpd_js_msg_dark');
	jQuery('#rp_js_msg1').on("click", function (event) {
        jQuery('#rp_js_msg1').removeClass('rpd_js_msg_dark');
        setTimeout(function() {jQuery('#rp_js_msg1').remove();}, 1000); });
}

//-------------------------------------------------------------------------------------
// Create a message in the middle of the page that disappears by itself after 2 seconds
//
function rp_time_message(message)
{
    var msg_div = jQuery('#rp_js_msg2');
    if (!msg_div.length)
        msg_div = jQuery("<div>", {id: "rp_js_msg2", "class": "rpd_js_msg_outer"}).appendTo(document.body);
	msg_div.html('<div class="rpd_js_msg_inner">'+message+'</div>');
	setTimeout(function() {jQuery('#rp_js_msg2').remove();}, 1000);
}

// ------------------------------------------------------------------------------------
// Handle the Search button for the search view and the plugin search function
// if the responseText includes 'rp_error' (e.g. <div class="rp_error_large">...)", we show it in #rp_search_response
// if the responseText is anything else, we treat it as a URL to redirect to
//
function rp_ajax_search(event)
{
    event.preventDefault();
    jQuery('#rp_search_response').html('');
    var form = jQuery('#rp_search_form');
    var date_from = form.find('input[name="datefrom"]').val();
    var date_to = form.find('input[name="dateto"]').val();
    var nights = form.find('input[name="nights"]').val();
    var currency = form.find('select[name="currency"]').val();
    rp_set_cookie(null, currency, date_from, date_to, nights);

    var form_data = jQuery('#rp_search_form').serialize();
    var url = '?option=com_rentalotplus&controller=usearch&task=ajax_search&format=raw&tmpl=component&'+form_data;        
    jQuery.ajax({url: url, dataType: "text", type: "GET",
        success: function(responseText, status, xhr)
            {
            if (responseText.indexOf('rp_error') != -1)
                jQuery('#rp_search_response').html(responseText);
            else
                {
                var form = jQuery('<form action="'+responseText+'" method="post"></form>');
                form.append('<input name="option" value="com_rentalotplus">');
                form.append('<input name="controller" value="usearch">');
                form.append('<input name="task" value="search">');
                form.appendTo('body');
                form.submit();
                }
            },
        error: function(xhr, status, error) {jQuery('#rp_search_response').html('Ajax error: ['+status+'] '+ error + xhr.responseText); }
        });     
}

//-------------------------------------------------------------------------------------
// Initialise event handlers to detect any change that requires re-checking availability or pricing
//
function rp_init_check_avail()
{
    var instance = jQuery(this).attr('data-inst');
    if (typeof instance === 'undefined')
        instance = '';
    jQuery('#rp_book1_form select').on('change',function(event) {rp_availability_change(event, instance);});  // unit and currency selectors
    jQuery('#rp_book1_form select').on('change',rp_book1_replace_extras);                                     // book1 only
    jQuery('#voucher_code').on('keyup',function(event) {rp_availability_change(event, instance)});            // book1 only
    jQuery('#datefrom'+instance+',#dateto'+instance).on('change',function(event) {rp_availability_change(event, instance);});
    jQuery('#datefrom'+instance+',#dateto'+instance).on('keyup',function(event) {rp_availability_change(event, instance);});
    jQuery('#nights'+instance).keyup(function(event) {rp_availability_change(event, instance);});
    jQuery('#nights'+instance).on('change', function(event) {rp_availability_change(event, instance);});
    rp_get_availability('detailed', instance);
}

//-------------------------------------------------------------------------------------
// Called when user changes a price sensitive field on the book1 page or a check view
//
function rp_availability_change(event, instance)
{
    if (typeof instance === 'undefined')
        instance = '';
    jQuery('#rp_detailed_av_updating'+instance).css("display","block");
    jQuery('#rp_detailed_av_price'+instance).css("display","none");
    rp_get_availability('detailed', instance);
}

//-------------------------------------------------------------------------------------
// Get availability and pricing for the availability views including book1
// if instance is non-blank, it's a specific unit_id (preceded by an underscore)
//
function rp_get_availability(version, instance)
{
    if (typeof instance === 'undefined')
        {
        instance = '';
        unit_id = 0;
        }
    else
        unit_id = instance.substring(1);                    // instance = _unit_id
    if ((unit_id == 0) && (jQuery('#unit_id').length))
        unit_id = jQuery('#unit_id').val();
    var date_from = jQuery('#datefrom'+instance).val();
    var currency = jQuery('#currency').val();
    var url = '?option=com_rentalotplus&controller=check&task=ajax_get_availability&format=raw&tmpl=component&version='+version
        +'&datefrom='+date_from+'&currency='+currency+'&instance='+instance;
    if (unit_id != 0)
        url += '&unit_id='+unit_id;
    var date_to = jQuery('#dateto'+instance).val();
    if (typeof date_to !== 'undefined')
        url += '&dateto='+date_to;
    var nights = jQuery('#nights'+instance).val();
    if (typeof nights !== 'undefined')
        url += '&nights='+nights;
    var voucher_code = jQuery('#voucher_code').val();
    if (typeof voucher_code !== 'undefined')
        url += '&voucher_code='+voucher_code;
    rp_set_cookie(unit_id, currency, date_from, date_to, nights);
        
    jQuery.ajax({url: url, dataType: "text", type: "GET",
        success: function(responseText, status, xhr)
            {
            jQuery('#rp_detailed_availability'+instance).html(responseText);
            jQuery('.rpj_toggle_pop').on('click', function() {rp_toggle_info_pop(instance);});
            },
        error: function(xhr, status, error) 
            {jQuery('#rp_detailed_availability'+instance).html('Ajax error: ['+status+'] '+ error + xhr.responseText); }
        });   

// initiate any active incoming booking synchronisation tasks

    var url = '?option=com_rentalotplus&controller=check&task=ajax_sync_in&format=raw&tmpl=component';
    jQuery.ajax({url: url, dataType: "text", type: "GET", timeout: 1000});
}

//-------------------------------------------------------------------------------------
// Replace extras on book1 when the unit or currency changes
//
function rp_book1_replace_extras()
{
    var unit_id = jQuery('#unit_id').val();
    var currency = jQuery('#currency').val();
    var url = '?option=com_rentalotplus&controller=booking&task=ajax_get_extras&format=raw&tmpl=component&unit_id='+unit_id+'&currency='+currency;
        
    jQuery.ajax({url: url, dataType: "text", type: "GET",
        success: function(responseText, status, xhr) { 
            jQuery('#rp_book1_extra_details').html(responseText); 
            rp_init_number_buttons();
            },
        error: function(xhr, status, error) {
            jQuery('#rp_book1_extra_details').html('Ajax error: ['+status+'] '+ error + xhr.responseText); 
            }
        });        
}

//-------------------------------------------------------------------------------------
// Toggle visibility of an "rp_info_pop" div 
// - used to show price details
//
function rp_toggle_info_pop(instance)
{
    if (typeof instance === 'undefined')
        instance = '';
    if (jQuery('#rp_info_pop'+instance).css('display') == 'none')
        {
        jQuery('#rp_info_pop'+instance).css('display','block');
        jQuery('body').on('click.book1', function() {
            if (typeof book1_detail_click_count === 'undefined')
                {
                book1_detail_click_count = 1;
                return false;                   // ignore the first click
                }
            else
                {
                jQuery('.rp_info_pop').css('display','none');  // 2nd click on body hides all instances
                jQuery('body').off('click.book1');
                delete book1_detail_click_count;
                }
            });
        }
    else
        jQuery('#rp_info_pop'+instance).css('display','none');
}


//-------------------------------------------------------------------------------------
// Send the enquiry form - the form specifies the controller and task
//
function rp_enquiry_form(event)
{
    event.preventDefault();
    if (typeof window.rp_enquiry_sent != 'undefined')               // if the form has already been sent ..
        return;                                                     // .. don't allow further sends
    window.rp_enquiry_sent = true;
    jQuery('#enq_sending').css('display','inline');
    var form = jQuery('#rp_enquiry_form');
    var date_from = form.find('input[name="datefrom"]').val();
    var date_to = form.find('input[name="dateto"]').val();
    var nights = form.find('input[name="nights"]').val();
    rp_set_cookie(null, null, date_from, date_to, nights);
    var form_data = jQuery('#rp_enquiry_form').serialize();
    var url = '?format=raw&tmpl=component&'+form_data;                 // form has option, controller, task
    jQuery.ajax({url: url, dataType: "text", type: "GET",
        success: function(responseText, status, xhr)
            {
            if ( (responseText.indexOf('div class="rp_page"') != -1) && (jQuery('.rp_page').length) )
                {
                jQuery('.rp_page').html(responseText);              // the response wants to replace the whole page
                scroll(0,0);                                        // go to the top of the page
                }
            else
                {                                                            // validation error
                jQuery('#rp_enquiry_form_div').html(responseText);           // ... replace the form
                jQuery('.rpj_btn_enquiry_send').on('click', rp_enquiry_form);  // ... and re-initialise everything
                jQuery('.rpj_button_toggler').on('click', rp_toggle_button);  
                jQuery('.rpj_window_open').on('click', rp_window_open);  
                jQuery('.rpj_reload_captcha').on('click', rp_reload_captcha);  
                jQuery('.rpj_selectors select').on('change', rp_selector);
                jQuery('.rpj_terms_toggler').on('click', rp_toggle_terms);      
                rp_init_date_picker();
                if (document.getElementById('g-recaptcha'))         // if we are using recaptcha
                    grecaptcha.render('g-recaptcha');               // .. re-draw it
                if (document.getElementById('h-captcha'))           // if we are using hCaptcha
                    hcaptcha.render('h-captcha');                   // .. re-draw it
                delete window.rp_enquiry_sent;                      // .. and allow another send
                }
            },
        error: function(xhr, status, error) 
            {jQuery('#rp_enquiry_form_div').html('Ajax error: ['+status+'] '+ error + xhr.responseText); }
        });        
}

//-------------------------------------------------------------------------------------
// Send the book1 form - the form specifies the controller and task (ajax_book1_submit)
//
function rp_book1_form(event)
{
    event.preventDefault();
    var form_data = jQuery('#rp_book1_form').serialize();
    var url = '?format=raw&tmpl=component&'+form_data;                 // form has option, controller, task
    jQuery.ajax({url: url, dataType: "text", type: "GET",
        success: function(responseText, status, xhr)
            {
            if (responseText == '...')      // go back to book1
                {
                jQuery('#rp_book1_form input[name=task]').val('book1')
                jQuery('#rp_book1_form').submit();
                }
            else if ( (responseText.indexOf('div class="rpj_replace') != -1) && (jQuery('.rp_page').length) )
                {
                jQuery('.rp_page').html(responseText);              // the response wants to replace the whole page
                rp_init_number_buttons();
                jQuery('.rpj_button_toggler').on('click', rp_toggle_button);  
                jQuery('.rpj_terms_toggler').on('click', rp_toggle_terms);      
                jQuery('.rpj_window_open').on('click', rp_window_open);  
                scroll(0,0);                                        // go to the top of the page
                }
            else
                {
                jQuery('#rp_book1_main').html(responseText);        // just replace the main part of the form
                var pos = jQuery('.rp_book_details').position().top + jQuery('.rp_book_details').outerHeight(true);
                jQuery('.rpj_button_toggler').on('click', rp_toggle_button);  
                rp_init_number_buttons();
                window.scrollTo(0,pos);                             // scroll to the top of "Your Details"
                }
            },
        error: function(xhr, status, error) 
            {jQuery('#rp_book1_main').html('Ajax error: ['+status+'] '+ error + xhr.responseText); }
        });        
}

//-------------------------------------------------------------------------------------
// Toggle a button - used for the enquiry button and the booking continue button
//
function rp_toggle_button()
{
    if (this.checked)
        jQuery('.rpj_toggled_button').prop('disabled',false);
    else
        jQuery('.rpj_toggled_button').prop('disabled',true);
}

//-------------------------------------------------------------------------------------
// Toggle sliding Terms and Conditions
//
function rp_toggle_terms()
{
    if (jQuery('#rpj_toggled_terms').is(':visible'))
        jQuery('#rpj_toggled_terms').slideUp();
    else
        jQuery('#rpj_toggled_terms').slideDown();
}

//-------------------------------------------------------------------------------------
// A day is not offered if it belongs to an existing booking
// type 'from' = arrival date: blocked from the check-in day up to the day before check-out
// type 'to' = departure date: blocked from the day after check-in up to the check-out day,
//             and everything behind the next booking after the chosen arrival date
// (the departure day of one booking may be the arrival day of the next one)
// ranges: [{check_in: 'yyyy-mm-dd', check_out: 'yyyy-mm-dd'}, ...]; arrival: 'yyyy-mm-dd' or ''
//
function rp_day_blocked(type, date, ranges, arrival)
{
    var day = jQuery.datepicker.formatDate('yy-mm-dd', date);
    var next_in = '';
    for (var i = 0; i < ranges.length; i++)
        {
        var check_in = ranges[i].check_in;
        var check_out = ranges[i].check_out;
        if (type == 'from')
            {
            if ((day >= check_in) && (day < check_out))
                return true;
            }
        else
            {
            if ((day > check_in) && (day <= check_out))
                return true;
            if ((arrival !== '') && (check_in >= arrival) && ((next_in === '') || (check_in < next_in)))
                next_in = check_in;
            }
        }
    return (type == 'to') && (next_in !== '') && (day > next_in);
}

//-------------------------------------------------------------------------------------
// Initialise the jQuery date picker
// regional options are passed in <script type="application/json" id="rp-script-date-options">...</script>
// The booked days of the unit (data-unit on the field) are loaded from the server and are not offered
//
function rp_init_date_picker() 
{
    var instance = jQuery(this).attr('data-inst');
    if (typeof instance === 'undefined')
        instance = '';

    var option_str = jQuery('#rp-script-date-options').text();
    var options  = JSON.parse(option_str);
    jQuery.datepicker.setDefaults(options);

    var $from = jQuery('#datefrom'+instance);
    var $to = jQuery('#dateto'+instance);

    function date_of($field)
        {
        try
            {
            return jQuery.datepicker.parseDate(jQuery.datepicker._defaults.dateFormat, $field.val());
            }
        catch (e)
            {
            return null;
            }
        }

    function ymd_of($field)
        {
        var date = date_of($field);
        return date ? jQuery.datepicker.formatDate('yy-mm-dd', date) : '';
        }

    var booked = Joomla.getOptions('rp_booked', {});
    var ranges = [];
    var unit_id = parseInt($from.attr('data-unit'), 10) || 0;
    if ((unit_id > 0) && booked.url)
        jQuery.getJSON(booked.url, {unit_id: unit_id}, function(response)
            {
            if (response && response.success)
                ranges = response.ranges;
            });

    $from.datepicker(
        {
        beforeShowDay: function(date) 
            {
            if (rp_day_blocked('from', date, ranges, ''))
                return [false, 'booked-date', booked.label || ''];
            return [true, '', ''];
            },
		onSelect: function(selectedDate, inst) 
            {   // when a datefrom is selected, the minDate of the dateto picker is set to one day after the datefrom
            var mindate = jQuery.datepicker.parseDate(jQuery.datepicker._defaults.dateFormat, jQuery(this).val());
            mindate.setDate(mindate.getDate() + 1);
            $to.datepicker('option', 'minDate', mindate);
            // a dateto that is no longer possible with the new datefrom is cleared
            var to_date = date_of($to);
            if (to_date && (ymd_of($to) <= ymd_of($from) || rp_day_blocked('to', to_date, ranges, ymd_of($from))))
                $to.val('');
            jQuery(this).trigger('change');
            }
		} ); 

    $to.datepicker(
        {
        beforeShowDay: function(date) 
            {
            if (rp_day_blocked('to', date, ranges, ymd_of($from)))
                return [false, 'booked-date', booked.label || ''];
            return [true, '', ''];
            },
		beforeShow: function(el, inst) 
            {   // if dateto is empty, set it to one day after the datefrom
            var dateto = jQuery.datepicker.parseDate(jQuery.datepicker._defaults.dateFormat, jQuery('#datefrom'+instance).val());
            if (dateto === null)
                return;
            dateto.setDate(dateto.getDate() + 1);
            jQuery(this).datepicker('option', 'minDate', dateto);
            }
		} ); 

    var date_picker_size = Joomla.getOptions('rp_dps', '12');
    jQuery('.ui-datepicker').css('font-size',parseInt(date_picker_size));
    jQuery('.ui-datepicker').addClass("notranslate");    
}

//-------------------------------------------------------------------------------------
// Initialise or re-initialise tooltips
//
function rp_init_tooltips()
{
    jQuery('.rp_tip_container').remove();                       // remove any tooltips
    jQuery('.rpdTooltip').off('mouseenter mouseleave');         // remove the event handlers
    jQuery('.rpdTooltip').hover(rp_hover_in, rp_hover_out);     // add them again, including any elements with the "rpdTooltip" added
}

//-------------------------------------------------------------------------------------
// Show a tooltip
//
function rp_hover_in()
{
    if (jQuery(this).data('lad-title'))
        var content = jQuery(this).data('lad-title');
    else
        {
        var content = jQuery(this).attr('title');
        jQuery(this).data('lad-title', content);
        jQuery(this).removeAttr('title');
        }
    var parent_offset = jQuery(this).offset();
    var half_parent_width = jQuery(this).outerWidth() / 2;
    var window_width = jQuery(window).width();
    var html = '<div class="rp_tip_container"><div class="rp_tip_outer"><div class="rp_tip_inner">';
    html += content + '</div></div><span class="rp_tip_arrow"></span></div>';
    var new_element = jQuery(html);
    jQuery('body').append(new_element);
    var popup_width = new_element.outerWidth();
    var popup_height = new_element.outerHeight();
    var half_popup_width = popup_width / 2;
    var margin_left = half_popup_width - half_parent_width;                             // try to hit the centre of the icon with the tooltip
        var margin_top = popup_height + 10;                                             // add 10 to allow for the bottom arrow
    if ((parent_offset.left + half_popup_width + half_parent_width) > window_width)                     // if we would overflow the right side of the window ...
        margin_left += ((parent_offset.left + half_popup_width + half_parent_width + 1) - window_width);    // increase left margin by the amount of the overflow
    if (margin_left > parent_offset.left)                                                               // if we would overflow the left side of the window ...
        margin_left = parent_offset.left;
    new_element.css(parent_offset);
    new_element.css('margin-left', '-' + margin_left + 'px');
    new_element.css('margin-top', '-' + margin_top + 'px');
    new_element.find('.rp_tip_arrow').css('left','calc(50% - 5px)');
    new_element.fadeIn(100);     
}

//-------------------------------------------------------------------------------------
// Close a tooltip
//
function rp_hover_out()
{
    jQuery('.rp_tip_container').remove(); 
}

//-------------------------------------------------------------------------------------
// Open a link in a popup window
//
function rp_window_open(event)
{
    event.preventDefault();
    var link = jQuery(this).attr('href');
    window.open(link, 'rp_terms', 'width=640,height=480,scrollbars=1,location=0,menubar=0,resizable=1');
}

//-------------------------------------------------------------------------------------
// Called when a unit_id or currency selector changes
//
function rp_selector()
{
    if (this.name == 'currency')
        rp_context_jump('', 0, 0, 0, this.value);
    if (this.name == 'unit_id')
        rp_context_jump('', this.value);
}

//-------------------------------------------------------------------------------------
// Replace the secure captcha image
//
function rp_reload_captcha()
{
    var src = jQuery('#captcha_img').attr('src');
    src = src.split('&r=')[0] + '&r=' + Math.random();
    jQuery('#captcha_img').attr('src', src);
}

//-------------------------------------------------------------------------------------
// Called when a button is clicked
//
function rp_button()
{
    var b = jQuery(this);
    var page = b.attr('data-page');
    var unit = b.attr('data-unit');
    var from = b.attr('data-from');
    var to = b.attr('data-to');
    rp_context_jump(page, unit, from, to, null);
}

//-------------------------------------------------------------------------------------
// Change the context and load the required page without using a POST
// - we want to use location.reload() if possible to keep the page position
//
function rp_context_jump(page, unit_id, date_from, date_to, currency)
{
    rp_set_cookie(unit_id, currency, date_from, date_to, null);
    switch(page)
        {
        case '': 
            location.reload(); 
            break;
        case 'no_unit':         // the back button on the read more page
            if (window.location.href.indexOf('&unit') != -1) 
                location = window.location.href.split('&unit')[0];
            else
                location = window.location.href.split('?unit')[0]; 
            break;
        case 'enq': 
            location = Joomla.getOptions('rp_enq_url', ''); 
            break;
        case 'book': 
            location = Joomla.getOptions('rp_book_url', ''); 
            break;
        default: 
            location = page;
        }
}

//-------------------------------------------------------------------------------------
// Set our session cookie with the user's date selections etc
// the 'rp_' cookie has 6 parts: 'rp', unit_id, currency, date_from, date_to, nights
//
function rp_set_cookie(unit_id, currency, date_from, date_to, nights) 
{
    var contents = rp_get_cookie('rp_');
    if (contents == 'x')
        contents = 'rp,0,x,x,x,x';  
    var parts = contents.split(',');
    var current_unit_id = parts[1];
    var current_currency = parts[2];
    var current_date_from = parts[3];
    var current_date_to = parts[4];
    var current_nights = parts[5];
    if ((typeof unit_id !== 'undefined') && (unit_id))
        current_unit_id = unit_id;
    if ((typeof currency !== 'undefined') && (currency))
        current_currency = currency;
    if ((typeof date_from !== 'undefined') && (date_from))
        current_date_from = date_from;
    if ((typeof date_to !== 'undefined') && (date_to))
        {
        current_date_to = date_to;
        current_nights = 'x';
        }
    if ((typeof nights !== 'undefined') && (nights))
        {
        current_nights = nights;
        current_date_to = 'x';
        }
    document.cookie = 'rp_=rp,'+current_unit_id+','+current_currency+','+current_date_from+','+current_date_to+','+current_nights+';path=/;SameSite=Strict;';
}

function rp_get_cookie(name) 
{
    var name_eq = name + "=";
    var ca = document.cookie.split(';');
    for (var i=0;i < ca.length;i++) 
        {
        var c = ca[i];
        while (c.charAt(0) == ' ') 
            c = c.substring(1, c.length);
        if (c.indexOf(name_eq) == 0) 
            return c.substring(name_eq.length, c.length);
        }
    return 'x';
}

function rp_check_cookie() 
{
    var value = rp_get_cookie('rp_');
    if (value.substring(0,2) == 'rp')
        return;
    document.cookie = 'rp_=rp,0,x,x,x,x;path=/;SameSite=Strict;';
    value = rp_get_cookie('rp_');
    if (value == 'rp,0,x,x,x,x')
        return;
    var html = '<div class="rp_footer_msg">' + Joomla.JText._('COM_RENTALOTPLUS_COOKIE_BLOCKED') + '</div>';
    var new_element = jQuery(html);
    jQuery('body').append(new_element);
}

//-------------------------------------------------------------------------------------
// Handle the +/- buttons on the custom number input controls
//
function rp_number_button(event)
{
    event.preventDefault();
    var div = jQuery(this).parent();
    var input = jQuery(this).parent().find('input');
    var value = parseInt(input.val());
    if (isNaN(value) || (value > div.attr('data-max')) || (value < div.attr('data-min')) )
        value = div.attr('data-min') * 1;
    var old_value = value;
    div.find('button').prop('disabled',false);
    if (jQuery(this).text() == '+')
        {
        if (value < div.attr('data-max'))
            value += 1;
        if (value >= div.attr('data-max'))
            jQuery(this).prop('disabled', true);
        }
    else
        {
        if (value > div.attr('data-min'))
            value -= 1;
        if (value <= div.attr('data-min'))
            jQuery(this).prop('disabled', true);
        }
    input.val(value);
    if (old_value != value)
        input.trigger('change');
}

//-------------------------------------------------------------------------------------
// Initialise number buttons
// - remove all even handlers first so that there can't be multiple handlers
//
function rp_init_number_buttons()
{
    jQuery('.rp_ne button').off('click', rp_number_button);
    jQuery('.rp_ne button').on('click', rp_number_button);
}

//-------------------------------------------------------------------------------------
// Draw a map based on json data in the document head
//
function rp_map()
{
    var map_id_attr = jQuery(this).attr('id');  // e.g. "rp-map-3"
    var map_id = map_id_attr.substring(7);      // e.g. "3"
    var map_str = jQuery(this).text();          // the map data as a Javascript object
    if (typeof window.map_data === 'undefined')
        window.map_data = new Array();
    window.map_data[map_id] = JSON.parse(map_str);
    jQuery('#'+'rp_map_'+map_id).height(window.map_data[map_id]['height']);
    jQuery('#'+'rp_map_'+map_id).width(window.map_data[map_id]['width']);
    if (window.map_data[map_id]['api'] == '1')
        rp_google_map(map_id);
    if (window.map_data[map_id]['api'] == '2')
        rp_mapbox_map(map_id);
}

//-------------------------------------------------------------------------------------
// Draw a Google map based on json data in the document head
//
function rp_google_map(map_id)
{
    if (typeof(google) === 'undefined')
        {
        jQuery('#' + 'rp_map_' + map_id).text('The Google Maps Javascript failed to load');
        return;
        }
    var map_options = {center: {lat: parseFloat(window.map_data[map_id]['latitude']), lng: parseFloat(window.map_data[map_id]['longitude'])}, zoom: parseInt(window.map_data[map_id]['zoom']), mapTypeId:google.maps.MapTypeId.ROADMAP};
	var map_object = new google.maps.Map(document.getElementById('rp_map_'+map_id), map_options); 
    var iw = new google.maps.InfoWindow();
    for (var i = 0; i < window.map_data[map_id]['markers'].length; i++) 
        {
        var marker_data = window.map_data[map_id]['markers'][i];
        var marker_options = {rp_map_id:map_id, rp_marker_id:i, position:{lat: parseFloat(marker_data['latitude']), lng: parseFloat(marker_data['longitude'])}, map:map_object, title:marker_data['name']}
        marker = new google.maps.Marker(marker_options);
        google.maps.event.addListener(marker, 'click', function() {
            var map_id = this.rp_map_id;
            var marker_id = this.rp_marker_id;
            var content = window.map_data[map_id]['markers'][marker_id]['content'];
            iw.setContent(content);
            iw.open(map_object, this);
            setTimeout(function() {jQuery('.rpj_button').on('click',rp_button);},500);
            });
        }
}

//-------------------------------------------------------------------------------------
// Draw a Mapbox map based on json data in the document head
//
function rp_mapbox_map(map_id)
{
    if (typeof(mapboxgl) === 'undefined')
        {
        jQuery('#' + 'rp_map_' + map_id).text('The MapBox Javascript failed to load');
        return;
        }
    mapboxgl.accessToken = window.map_data[map_id]['key'];
    var map_object = new mapboxgl.Map({container:'rp_map_'+map_id, style:'mapbox://styles/mapbox/streets-v12', center:[parseFloat(window.map_data[map_id]['longitude']), parseFloat(window.map_data[map_id]['latitude'])], zoom:parseInt(window.map_data[map_id]['zoom'])});
    for (var i = 0; i < window.map_data[map_id]['markers'].length; i++) 
        {
        var marker_data = window.map_data[map_id]['markers'][i];
        var content = marker_data['content'];
        var popup = new mapboxgl.Popup({offset:0,maxWidth:'none',closeButton:false}).setHTML(content);
        var marker = new mapboxgl.Marker().setLngLat([parseFloat(marker_data['longitude']), parseFloat(marker_data['latitude'])])
            .setPopup(popup)
            .addTo(map_object);
        popup.on('open', () => {jQuery('.rpj_button').on('click',rp_button);});
        }
}