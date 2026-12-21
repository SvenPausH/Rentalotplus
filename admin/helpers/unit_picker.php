<?php 
/********************************************************************
Product		: Rentalot Plus
Date        : 13 March 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access'); 

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;

class LARP_upick
{

//-------------------------------------------------------------------------------
// Show the unit picker
//
static function unit_picker()
{
	$document = Factory::getDocument();
	$document->addScript(LARP_ADMIN_ASSETS_URL.'unit_picker.js?2000');

// get the unit list

	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/unit.php';
	$unit_model = new RentalotplusModelUnit;
	$unit_list = $unit_model->getUnitArray();
	$num_units = count($unit_list);

// get the parameters

	$jinput = Factory::getApplication()->input;
	$component = $jinput->get('option','', 'STRING');
	$id_list = $jinput->get('id_list','', 'STRING');	// the list of units already selected
	$field = $jinput->get('field','', 'STRING');		// the field name where the final result goes
	$id_list_array = explode(',',$id_list);

// start the form

	echo '<form name="up_form" method="post">';
	echo '<input type="hidden" name="option" value="'.$component.'">';
	echo '<input type="hidden" name="fp_file_selected" value="">';
	echo '<input type="hidden" name="id_list" value="">';			// filled in by Javascript

// top bar - the save and cancel buttons

	$save_button = '<button type="button" class="btn btn-small btn-success upj_save" id="up_insert_button" data-field="'.$field.'"><span class="icon-apply"></span> '.Text::_('JAPPLY').'</button>';
	$cancel_button = '<button type="button" class="btn btn-small btn-success upj_close"><span class="icon-cancel"></span> '.Text::_('JTOOLBAR_CANCEL').'</button> ';
	echo '<div class="fp_hdr">';
	echo '<div class="fp_buttons">'.$save_button.' '.$cancel_button.'</div>';
	echo '<div class="fp_title">'.Text::_('COM_RENTALOTPLUS_SELECT_UNITS').'</div>';
	echo '</div>';

// show the unit list

	echo '<div class="fp_main">';
	echo '<table class="rpmu">';
	foreach ($unit_list as $unit_id => $unit_name)
		{
		if (in_array($unit_id, $id_list_array))		// unit already selected?
			{
			$id_class = 'up_id_active';
			$icon_class = 'up_icon_active';
			}
		else
			{
			$id_class = 'up_id_inactive';
			$icon_class = 'up_icon_inactive';
			}
		echo '<tr class="up_item upj_select" data-unit="'.$unit_id.'">';
		echo '<td id="upi_'.$unit_id.'" class="'.$id_class.'">'.$unit_id.'</td>';
		echo '<td id="upicon_'.$unit_id.'" class="'.$icon_class.'"><span class="up_span_active icon-publish"></span><span class="up_span_inactive icon-remove"></span></td>';
		echo '<td>'.$unit_name.'</td>';
		echo '</tr>';
		}
	echo '</table></div></form>';
}

}