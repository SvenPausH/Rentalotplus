// ********************************************************************
// Product      : Rentalot Plus
// Date        : 28 December 2023
// Copyright   : Les Arbres Design 2009-2024, modifications by Sven
// Contact     : https://github.com/SvenPausH/Rentalotplus
// Licence      : GNU General Public License
// *********************************************************************
//
jQuery(document).ready(function() {
	jQuery('.upj_close').on('click', function(e) {				// close button
        e.preventDefault();    
		window.parent.lad_modal_close(); 
		});
	jQuery('.upj_select').on('click', up_select);
	jQuery('.upj_save').on('click', up_save);
});

function up_select()  // flips row styles between up_active and up_inactive for the picklist
{
    var unit_id = jQuery(this).attr('data-unit');
    var cell = document.getElementById('upi_'+unit_id);
    if (cell.className == 'up_id_active')
        cell.className = 'up_id_inactive';
    else
        cell.className = 'up_id_active';
    var cell = document.getElementById('upicon_'+unit_id);
    if (cell.className == 'up_icon_active')
        cell.className = 'up_icon_inactive';
    else
        cell.className = 'up_icon_active';
} 

function up_save()  // gets the selected units and passes them back to the parent window
{
    var str = '';
    jQuery('td.up_id_active').each(function() 
        {
        if (str != '')
            str += ', ';
        str += this.innerHTML;
        });
	var field_name = jQuery(this).attr('data-field');
    if (str == '')
        {
        window.parent.jQuery('#'+field_name).prev().html(window.parent.Joomla.JText._('COM_RENTALOTPLUS_ALL_UNITS'));
        window.parent.jQuery('#'+field_name).val('');
        }
    else
        {
        window.parent.jQuery('#'+field_name).prev().html(str);
        window.parent.jQuery('#'+field_name).val(str);
        }
    window.parent.lad_modal_close();
}