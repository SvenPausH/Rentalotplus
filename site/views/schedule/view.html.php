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
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;

class RentalotplusViewSchedule extends HtmlView
{
function schedule($tpl = null)
{
	$app = Factory::getApplication();
	$params = $app->getParams();
	LARP_view::draw_view_top($params);
	$show_names = $params->get('show_names', '0');
	if (count($this->unit_list) > 1)
		$multiple_units = true;
	else
		$multiple_units = false;
	$last_date_ymd = [];
	$unit_name = '';
	$guest_name = '';
	$icon = '';
	echo '<div class="rp_sch_outer">';
	foreach ($this->list_data as $row) 
		{
		$icon = '';
		$note = '';
		if ($row->flag == 1)  // same day turnaround
			{
			$icon = '<span class="rp_sch_icon rp_sch_time_critical"></span>';	
			$note = Text::_('COM_RENTALOTPLUS_SAME_DAY_TURNAROUND');
			}
		if ($row->flag == 2)  // arriving today
			{
			$icon = '<span class="rp_sch_icon rp_sch_arriving"></span>';
			$note = Text::_('COM_RENTALOTPLUS_ARRIVING_TODAY');	
			}
		if ($row->flag == 3)  // leaving today
			{
			$icon = '<span class="rp_sch_icon rp_sch_leaving"></span>';	
			$note = Text::_('COM_RENTALOTPLUS_LEAVING_TODAY');
			}
		if ($row->flag == 4)  // staying today
			{
			$icon = '<span class="rp_sch_icon rp_sch_staying"></span>';	
			$note = Text::_('COM_RENTALOTPLUS_STAYING_TODAY');
			}
		if ($multiple_units)
			$unit_name = '<span class="rp_sch_unit">'.$row->unit_name.'</span> ';
		if ($show_names)
			$guest_name = LARP_Util::full_name($row->salutation, $row->forenames, $row->surname);
		$state = '';
		if ($row->state != STATE_BOOKED)
			$state = ' ('.Text::_('COM_RENTALOTPLUS_PROVISIONAL').')';
		$details = str_replace("\r\n","; ",$row->comments);
		$details = trim($details,'; ');
		$extras = $row->extras_details;
		$extras = trim($extras,'; ');
		$checkout = str_replace("\r\n","; ",$row->checkout_details);
		$checkout = trim($checkout,'; ');
		if ($this->sb_people == NUM_PEOPLE)
			$people = $row->num_adults.' '.Text::plural('COM_RENTALOTPLUS_PEOPLE', $row->num_adults);
		else
			{
			$people = $row->num_adults.' '.Text::plural('COM_RENTALOTPLUS_ADULTS', $row->num_adults);
			if (!empty($row->num_children))
				$people .= ', '.$row->num_children.' '.Text::plural('COM_RENTALOTPLUS_CHILDREN', $row->num_children);
			if (!empty($row->num_babies))
				$people .= ', '.$row->num_babies.' '.Text::plural('COM_RENTALOTPLUS_BABIES', $row->num_babies);
			}
		$phone_mobile = '';
		if (!empty($row->phone_mobile))
			$phone_mobile = ' ('.$row->phone_mobile.')';			
		echo '<div class="rp_sch_cell">';
		echo '<div class="rp_sch_hdr">'.$icon.$unit_name.$row->date_from.' - '.$row->date_to.' '.$state;
		if (!empty($note))
			echo '<div class="rp_sch_note">'.$note.'</div>';
		echo '</div>'; // class="rp_sch_hdr"
		echo '<div class="rp_sch_dtl">'.$guest_name.$phone_mobile.'</div>';
		echo '<div class="rp_sch_dtl">'.$people.'</div>';
		if (!empty($details))
			echo '<div class="rp_sch_dtl">'.$details.'</div>';
		if (!empty($extras))
			echo '<div class="rp_sch_dtl">'.$extras.'</div>';
		echo '</div>'; // class="rp_sch_cell"
		$last_date_ymd[$row->unit_id] = $row->date_to_ymd;
		}
	echo '</div>';
}

}