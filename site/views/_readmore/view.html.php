<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\MVC\View\HtmlView;

class RentalotplusView_Readmore extends HtmlView
{
function display($tpl = null)
{
	$params = LARP_view::get_menu_params('usearch');
	echo "\n".'<div class="rp_page'.$params['pageclass_sfx'].'">';

	echo LARP_view::draw_UnitHeading($this->config_data, $this->unit_data, $this->unit_attributes);
				
	$description = LARP_view::splitReadMore($this->unit_data, true);
	echo $description->introtext;
	if (!empty($description->moretext))
		echo $description->moretext;
	    
	if (!$this->unit_data->bookable_online)
		$book_button = false;
	$unit_id = $this->unit_id;
	LARP_trace::trace("Readmore view drawing buttons for unit $unit_id");
	echo LARP_view::draw_buttons(true, $this->config_data->usearch_enq_button, $this->config_data->usearch_book_button, $unit_id);
	echo "\n</div>"; // class="rp_page"
}

}