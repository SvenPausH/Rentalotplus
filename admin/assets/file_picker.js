// ********************************************************************
// Product     : Multiple
// Date        : 13 March 2024
// Copyright   : Les Arbres Design 2009-2024, modifications by Sven
// Contact     : https://github.com/SvenPausH/Rentalotplus
// Licence     : GNU General Public License
// *********************************************************************
//
// File picker Javascript for MediaShop
//
jQuery(document).ready(function() {
	jQuery('.fpj_close').on('click', function(e) {				// close button
        e.preventDefault();    
		window.parent.lad_modal_close(); 
		});
	jQuery('.fpj_save').on('click', function(e) {				// save button
        e.preventDefault();    
        var selected_file = jQuery('#fp_file_selected').val();
		var return_path = jQuery(this).attr('data-return-path');
        var return_field = jQuery(this).attr('data-return-field');
        window.parent.document.getElementById(return_field).value = return_path + selected_file;
        if (typeof(jQuery(this).attr('data-return-icon')) != 'undefined') 
            {
            var return_icon_field = jQuery(this).attr('data-return-icon');
            var jroot = jQuery(this).attr('data-jroot');
            window.parent.document.getElementById(return_icon_field).src = jroot + '/' + return_path + selected_file; 
            }
        window.parent.lad_modal_close();
		});
    jQuery('.fpj_file_item').on('click', function() {          // file item line
        var filename = jQuery(this).attr('id');
        var images = document.getElementsByName('fp_file');
        for (var i = 0; i < images.length; i++)
            images[i].className = 'fp_inactive';
        document.getElementById(filename).className = 'fp_active';
        document.getElementById('fp_filename').innerHTML = filename;
        document.fp_form.fp_file_selected.value = filename;	
        document.getElementById('fp_save_button').disabled=false;
		});
});