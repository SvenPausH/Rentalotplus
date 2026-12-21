// ********************************************************************
// Product      : Multiple
// Date        : 28 December 2023
// Copyright   : Les Arbres Design 2009-2024, modifications by Sven
// Contact     : https://github.com/SvenPausH/Rentalotplus
// Licence      : GNU General Public License
// *********************************************************************
//
jQuery(document).ready(function() {
	jQuery('.lad_modal').on('click', function(event) {				// close the modal on a click on the outer div
		if (jQuery(event.target).is(jQuery('.lad_modal')))
			jQuery('.lad_modal').removeClass('is-visible');
		});
	jQuery(document).keyup(function(event) {						// close the modal on the esc key
	   	if (event.which == '27')
    		jQuery('.lad_modal').removeClass('is-visible');
		});
	jQuery('.ladj-modal-open').on('click', function() {				// open the modal when a ladj-modal-open button is clicked
		var instance = jQuery(this).attr('data-instance');
		jQuery('#lad_modal'+instance).addClass('is-visible')
		});
});

function lad_modal_close()
{
	jQuery('.lad_modal').removeClass('is-visible');
}

