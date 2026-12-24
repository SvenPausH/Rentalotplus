// ********************************************************************
// Product     : Rentalot Plus
// Date        : 24 December 2026
// Copyright   : Sven
// Contact     : https://github.com/SvenPausH/Rentalotplus
// Licence     : GNU General Public License
// Description : Date picker for the front end and the back end, needs no jQuery
// *********************************************************************
// The settings come from LARP_date_picker::load_date_picker() in Joomla.getOptions('rp_date_picker')
//
// RPDatePicker.attach(input, options)   options (all optional):
//     blocked(ymd)      true if the day 'yyyy-mm-dd' cannot be selected
//     minDate()         first day that can be selected, 'yyyy-mm-dd' or '' for no limit
//     startDate()       the day shown first if the field is empty, 'yyyy-mm-dd' or '' for today
//     label             the tooltip of the blocked days, if it is not the default
//     onSelect()        called after a day was selected, before the change event of the field
// RPDatePicker.get(input)               the date of the field as 'yyyy-mm-dd', '' if it is empty or not a date
// RPDatePicker.set(input, ymd)          write a date into the field ('' clears it), without a change event
// RPDatePicker.addDays(ymd, days)       calculate with 'yyyy-mm-dd' dates
// RPDatePicker.today()                  today as 'yyyy-mm-dd'
// RPDatePicker.hide()                   close the date picker
// RPDatePicker.refresh()                draw an open date picker again, e.g. when the booked days have been loaded
//
window.RPDatePicker = (function()
{
    'use strict';

    var popup = null;           // the popup element, there is only one on the page
    var field = null;           // the input field that the popup is open for
    var month = '';             // the month shown, 'yyyy-mm'
    var active = '';            // the day that has the keyboard focus, 'yyyy-mm-dd'
    var no_open = false;        // true while the focus is put back into the field
    var fields = new WeakMap(); // the options of each field

    function settings()
    {
        return Joomla.getOptions('rp_date_picker', {});
    }

//-------------------------------------------------------------------------------------
// Dates are handled as 'yyyy-mm-dd' strings, they can be compared directly
// (Date objects are only used to calculate, at noon, so daylight saving time does not matter)
//
    function pad(number, length)
    {
        return String(number).padStart(length, '0');
    }

    function to_date(ymd)
    {
        return new Date(parseInt(ymd.substring(0,4), 10), parseInt(ymd.substring(5,7), 10) - 1, parseInt(ymd.substring(8,10), 10), 12);
    }

    function to_ymd(date)
    {
        return pad(date.getFullYear(), 4) + '-' + pad(date.getMonth() + 1, 2) + '-' + pad(date.getDate(), 2);
    }

    function today()
    {
        return to_ymd(new Date());
    }

    function add_days(ymd, days)
    {
        var date = to_date(ymd);
        date.setDate(date.getDate() + days);
        return to_ymd(date);
    }

    function add_months(ymd, months)        // 31 January + 1 month = 28 or 29 February
    {
        var first = to_date(ymd.substring(0,7) + '-01');
        first.setMonth(first.getMonth() + months);
        var last_day = new Date(first.getFullYear(), first.getMonth() + 1, 0, 12).getDate();
        return to_ymd(first).substring(0,8) + pad(Math.min(parseInt(ymd.substring(8,10), 10), last_day), 2);
    }

//-------------------------------------------------------------------------------------
// The input date format consists of dd, mm, yy (2 digit year), yyyy and separators, e.g. dd.mm.yyyy
//
    function format(ymd)
    {
        if (ymd === '')
            return '';
        return settings().format.replace(/yyyy|yy|mm|dd/g, function(part)
            {
            switch (part)
                {
                case 'yyyy': return ymd.substring(0,4);
                case 'yy':   return ymd.substring(2,4);
                case 'mm':   return ymd.substring(5,7);
                default:     return ymd.substring(8,10);
                }
            });
    }

    function parse(text)                    // 1.1.28 is accepted as well as 01.01.2028, like LARP_Util::pad_date()
    {
        var numbers = String(text).trim().match(/^(\d{1,4})\D(\d{1,2})\D(\d{1,4})$/);
        if (!numbers)
            return '';
        var parts = settings().format.match(/yyyy|yy|mm|dd/g);
        var value = {};
        for (var i = 0; i < 3; i++)
            value[parts[i].substring(0,1)] = parseInt(numbers[i+1], 10);
        if (value.y < 100)
            value.y += 2000;
        if ((value.y < 1000) || (value.m < 1) || (value.m > 12) || (value.d < 1))
            return '';
        var date = new Date(value.y, value.m - 1, value.d, 12);
        return (date.getDate() === value.d) ? to_ymd(date) : '';        // no 31 February
    }

    function get(input)
    {
        return input ? parse(input.value) : '';
    }

    function set(input, ymd)
    {
        input.value = format(ymd);
    }

//-------------------------------------------------------------------------------------
// What the options of the current field say
//
    function get_min_date()
    {
        var options = fields.get(field);
        return options.minDate ? options.minDate() : '';
    }

    function get_start_date()
    {
        var options = fields.get(field);
        return (options.startDate && options.startDate()) || today();
    }

    function is_blocked(ymd)
    {
        var options = fields.get(field);
        return !!(options.blocked && options.blocked(ymd));
    }

    function can_select(ymd)
    {
        var min_date = get_min_date();
        return ((min_date === '') || (ymd >= min_date)) && !is_blocked(ymd);
    }

//-------------------------------------------------------------------------------------
// Build the popup
//
    function element(tag, class_name, attributes, text)
    {
        var node = document.createElement(tag);
        node.className = class_name;
        for (var name in attributes)
            node.setAttribute(name, attributes[name]);
        if (text !== undefined)
            node.textContent = text;
        return node;
    }

    function create_popup()
    {
        var config = settings();
        popup = element('div', 'rp-dp rp-dp-' + config.theme + ' notranslate', {'id': 'rp-dp', 'role': 'dialog', 'translate': 'no'});
        popup.style.fontSize = (parseInt(Joomla.getOptions('rp_dps', '12'), 10) || 12) + 'px';
        popup.hidden = true;
        popup.addEventListener('mousedown', function(event) {event.preventDefault();});     // the focus stays in the field
        popup.addEventListener('click', popup_click);
        popup.addEventListener('keydown', popup_key);
        document.body.appendChild(popup);
    }

    function draw()
    {
        var config = settings();
        var min_date = get_min_date();
        var selected = get(field);
        var now = today();
        var blocked_label = fields.get(field).label || config.booked;
        var year = parseInt(month.substring(0,4), 10);
        var month_number = parseInt(month.substring(5,7), 10);
        var title = config.months[month_number - 1] + ' ' + year;
        var i, attributes;

        popup.textContent = '';
        popup.setAttribute('aria-label', title);

        var header = element('div', 'rp-dp-header', {});
        attributes = {'type': 'button', 'data-step': '-1', 'aria-label': config.prev, 'title': config.prev};
        if ((min_date !== '') && (month <= min_date.substring(0,7)))
            attributes['disabled'] = 'disabled';
        header.appendChild(element('button', 'rp-dp-nav', attributes, '\u2039'));
        header.appendChild(element('div', 'rp-dp-title', {'aria-live': 'polite'}, title));
        header.appendChild(element('button', 'rp-dp-nav', {'type': 'button', 'data-step': '1', 'aria-label': config.next, 'title': config.next}, '\u203a'));
        popup.appendChild(header);

        var grid = element('div', 'rp-dp-grid', {'role': 'grid', 'aria-label': title});
        var row = element('div', 'rp-dp-row', {'role': 'row'});
        for (i = 0; i < 7; i++)
            {
            var week_day = (config.startday + i) % 7;
            row.appendChild(element('div', 'rp-dp-weekday', {'role': 'columnheader', 'aria-label': config.days[week_day]}, config.days[week_day].substring(0,2)));
            }
        grid.appendChild(row);

        var first = to_date(month + '-01');
        var empty = (first.getDay() - config.startday + 7) % 7;             // empty cells before the first day
        var last_day = new Date(year, month_number, 0, 12).getDate();
        for (i = 0; i < Math.ceil((empty + last_day) / 7) * 7; i++)
            {
            if (i % 7 === 0)
                {
                row = element('div', 'rp-dp-row', {'role': 'row'});
                grid.appendChild(row);
                }
            var cell = element('div', 'rp-dp-cell', {'role': 'gridcell'});
            row.appendChild(cell);
            var day = i - empty + 1;
            if ((day < 1) || (day > last_day))
                continue;
            var ymd = month + '-' + pad(day, 2);
            var class_name = 'rp-dp-day';
            attributes = {'type': 'button', 'data-day': ymd, 'tabindex': (ymd === active) ? '0' : '-1',
                'aria-label': config.days[to_date(ymd).getDay()] + ', ' + day + ' ' + title};
            if (!can_select(ymd))
                {
                attributes['aria-disabled'] = 'true';
                if (is_blocked(ymd))
                    {
                    class_name += ' rp-dp-booked';
                    attributes['title'] = blocked_label;
                    attributes['aria-label'] += ', ' + blocked_label;
                    }
                }
            if (ymd === now)
                {
                class_name += ' rp-dp-today';
                attributes['aria-current'] = 'date';
                }
            if (ymd === selected)
                {
                class_name += ' rp-dp-selected';
                cell.setAttribute('aria-selected', 'true');
                }
            cell.appendChild(element('button', class_name, attributes, String(day)));
            }
        popup.appendChild(grid);
    }

//-------------------------------------------------------------------------------------
// Below the field, or above it if there is more space (small screens: fixed, see the css)
//
    function position()
    {
        var rect = field.getBoundingClientRect();
        var view_width = document.documentElement.clientWidth;
        var view_height = document.documentElement.clientHeight;
        var top = rect.bottom + 2;
        if ((top + popup.offsetHeight > view_height) && (rect.top - popup.offsetHeight - 2 >= 0))
            top = rect.top - popup.offsetHeight - 2;
        var left = Math.max(0, Math.min(rect.left, view_width - popup.offsetWidth - 5));

        popup.style.top = '0';                      // measure where 0,0 is, the body can have a position or a margin
        popup.style.left = '0';
        var origin = popup.getBoundingClientRect();
        popup.style.top = (top - origin.top) + 'px';
        popup.style.left = (left - origin.left) + 'px';
    }

    function show_day(ymd)                          // show the month of this day and make it the active day
    {
        var min_date = get_min_date();
        if ((min_date !== '') && (ymd < min_date))
            ymd = min_date;
        active = ymd;
        month = ymd.substring(0,7);
        draw();
    }

    function show(input)
    {
        if (input.disabled || ((field === input) && !popup.hidden))
            return;
        if (popup === null)
            create_popup();
        field = input;
        show_day(get(field) || get_start_date());
        popup.hidden = false;
        field.setAttribute('aria-expanded', 'true');
        position();
    }

    function hide()
    {
        if ((popup === null) || popup.hidden)
            return;
        popup.hidden = true;
        field.setAttribute('aria-expanded', 'false');
    }

    function focus_field()                          // back to the field without opening the popup again
    {
        no_open = true;
        field.focus();
        no_open = false;
    }

    function focus_day()
    {
        var button = popup.querySelector('[data-day="' + active + '"]');
        if (button)
            button.focus();
    }

    function select_day(ymd)
    {
        if (!can_select(ymd))
            return;
        var input = field;
        if (popup.contains(document.activeElement))
            focus_field();
        hide();
        set(input, ymd);
        var options = fields.get(input);
        if (options.onSelect)
            options.onSelect();
        input.dispatchEvent(new Event('change', {bubbles: true}));
    }

//-------------------------------------------------------------------------------------
// Mouse, touch and keyboard
//
    function popup_click(event)
    {
        var button = event.target.closest('button');
        if (!button || button.disabled)
            return;
        if (button.hasAttribute('data-day'))
            {
            select_day(button.getAttribute('data-day'));
            return;
            }
        var step = button.getAttribute('data-step');
        var had_focus = popup.contains(document.activeElement);
        show_day(add_months(month + '-01', parseInt(step, 10)));
        if (had_focus)
            {
            button = popup.querySelector('[data-step="' + step + '"]');
            if (button.disabled)
                focus_day();
            else
                button.focus();
            }
    }

    function popup_key(event)
    {
        if (event.key === 'Escape')
            {
            event.preventDefault();
            event.stopPropagation();
            focus_field();
            hide();
            return;
            }
        if (event.key === 'Tab')                    // stay in the popup: previous month, next month, day
            {
            var stops = Array.from(popup.querySelectorAll('.rp-dp-nav:not([disabled]), [tabindex="0"]'));
            var index = stops.indexOf(document.activeElement) + (event.shiftKey ? -1 : 1);
            event.preventDefault();
            stops[(index + stops.length) % stops.length].focus();
            return;
            }
        if (!event.target.hasAttribute('data-day'))
            return;                                 // Enter and Space on the other buttons are clicks

        var week_day = (to_date(active).getDay() - settings().startday + 7) % 7;
        var day;
        switch (event.key)
            {
            case 'ArrowLeft':  day = add_days(active, -1); break;
            case 'ArrowRight': day = add_days(active, 1); break;
            case 'ArrowUp':    day = add_days(active, -7); break;
            case 'ArrowDown':  day = add_days(active, 7); break;
            case 'Home':       day = add_days(active, -week_day); break;
            case 'End':        day = add_days(active, 6 - week_day); break;
            case 'PageUp':     day = add_months(active, event.shiftKey ? -12 : -1); break;
            case 'PageDown':   day = add_months(active, event.shiftKey ? 12 : 1); break;
            default: return;
            }
        event.preventDefault();
        show_day(day);
        focus_day();
    }

    function field_key(event)
    {
        var is_open = popup && !popup.hidden && (field === this);
        switch (event.key)
            {
            case 'ArrowDown':
                event.preventDefault();
                show(this);
                focus_day();
                break;
            case 'Enter':                           // close the popup first, do not submit the form
                if (is_open)
                    {
                    event.preventDefault();
                    hide();
                    }
                break;
            case 'Escape':
                if (is_open)
                    {
                    event.stopPropagation();
                    hide();
                    }
                break;
            }
    }

    function field_input()                          // a date was typed: show it
    {
        if (popup && !popup.hidden && (field === this) && get(this))
            show_day(get(this));
    }

    function field_open()
    {
        if (!no_open)
            show(this);
    }

    function outside(event)
    {
        if (popup && !popup.hidden && (event.target !== field) && !popup.contains(event.target))
            hide();
    }

//-------------------------------------------------------------------------------------
// Connect a field with the date picker
//
    function attach(input, options)
    {
        var is_new = !fields.has(input);
        fields.set(input, options || {});
        if (!is_new)
            return;
        input.classList.add('hasDatepicker');       // same name as before: css files use it for the calendar icon
        input.setAttribute('aria-haspopup', 'dialog');
        input.setAttribute('aria-expanded', 'false');
        input.addEventListener('focus', field_open);
        input.addEventListener('click', field_open);
        input.addEventListener('keydown', field_key);
        input.addEventListener('input', field_input);
    }

    document.addEventListener('mousedown', outside);
    document.addEventListener('focusin', outside);
    window.addEventListener('resize', function() {if (popup && !popup.hidden) position();});

    return {
        attach: attach,
        get: get,
        set: set,
        addDays: add_days,
        today: today,
        hide: hide,
        refresh: function() {if (popup && !popup.hidden) draw();}
        };
})();
