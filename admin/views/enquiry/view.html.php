<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 19 August 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/email_helper.php';

class RentalotplusViewEnquiry extends HtmlView
{

//-------------------------------------------------------------------------------
// Show the list of enquiries
//
function display($tpl = null)
{
	LARP_admin::addSubMenu('enquiry');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_ENQUIRIES'), 'lad.png');
	ToolbarHelper::editList();
	ToolbarHelper::custom('convert', 'arrow-right-2', 'arrow-right-2_f2', 'COM_RENTALOTPLUS_CONVERT_TO_BOOKING',true);
	ToolbarHelper::custom('action', 'apply.png', 'apply_f2.png', 'COM_RENTALOTPLUS_ENQUIRY_CMD_ACTION',true);
	ToolbarHelper::custom('unaction', 'cancel.png', 'cancel_f2.png', 'COM_RENTALOTPLUS_ENQUIRY_CMD_UNACTION',true);
	ToolbarHelper::deleteList();
	HTMLHelper::_('bootstrap.popover', 'span.hasPopover', ['trigger' => 'hover focus']);

// if we only have one unit, don't show the unit selector or the unit column

	if (count($this->unit_list) > 2) 		// the list includes the "All units" option
		$multiple_units = true;
	else
		$multiple_units = false;

// get the filter states and make the filter lists

	$app = Factory::getApplication();
	$filter_e_state = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_e_state','filter_e_state',-1,'int');
	$filter_leadsource = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_leadsource','filter_leadsource',0,'int');
	$filter_unit = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_unit','filter_unit',0,'int');
	$filter_enq_year = LARP_admin::getPersistentFilterState('filter_enq_year',0,'int');
	$search = $app->getUserStateFromRequest(LARP_COMPONENT.'.search','search','','string');
	$search	 = mb_strtolower($search);
	$e_state_array = array(-1 => Text::_('COM_RENTALOTPLUS_ALL_STATUSES'), 0 => Text::_('COM_RENTALOTPLUS_ENQUIRY_CMD_UNACTION'), 1 => Text::_('COM_RENTALOTPLUS_ENQUIRY_CMD_ACTION'));
	$filter_e_state_html = LARP_admin::make_list('filter_e_state', $filter_e_state, $e_state_array, 'ladj-change-submit');
	$filter_leadsource_html = LARP_admin::make_list('filter_leadsource', $filter_leadsource, $this->leadsource_list, 'ladj-change-submit');
	$filter_unit_html = LARP_admin::make_list('filter_unit', $filter_unit, $this->unit_list, 'ladj-change-submit');
	$filter_enq_year_html = LARP_admin::make_list('filter_enq_year', $filter_enq_year, $this->year_list, 'ladj-change-submit');
	$filter_order = $app->getUserStateFromRequest(LARP_COMPONENT.'.efilter_order', 'filter_order', 'DATE_ENQUIRED');
	$filter_order_Dir = $app->getUserStateFromRequest(LARP_COMPONENT.'.efilter_order_Dir', 'filter_order_Dir', 'DESC');
	$numrows = count($this->enquiry_list);

// show the list of enquiries

	echo '<form method="get" name="adminForm" id="adminForm" class="lad-filterform">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="boxchecked" value="0">';
	echo '<input type="hidden" name="controller" value="enquiry">';
	echo '<input type="hidden" name="filter_order" value="'.$filter_order.'">';
	echo '<input type="hidden" name="filter_order_Dir" value="'.$filter_order_Dir.'">';
    
	echo '<div>&nbsp;<div class="lad-filterform-left">';
	$icon = '<span class="icon-search lad-list-icon"></span>';
	echo '<span class="hasPopover" title="'.Text::_('JSEARCH_FILTER').'" data-bs-content="'.Text::_('COM_RENTALOTPLUS_FILTER_NAME').'">'.$icon.'</span>';
    echo ' <input type="text" name="search" id="search" class="form-control lad-input-inline input-large" value="'.$search.'">';
    echo ' <button type="button" class="btn btn-primary ladj-click-submit">'.Text::_('COM_RENTALOTPLUS_GO').'</button>';
	echo '</div>';
	echo '<div class="lad-filterform-right">';
    echo ' '.$filter_leadsource_html;
    echo ' '.$filter_enq_year_html;
	if ($multiple_units)
	    echo ' '.$filter_unit_html;
    echo ' '.$filter_e_state_html;
    echo ' <button type="button" class="btn btn-primary ladj-click-submit" data-task="reset_search">'.Text::_('JSEARCH_RESET').'</button>';
	echo '</div></div>';
    
    ?>
	<table class="table table-striped">
	<thead><tr>
    <th style="text-align:center"><input type="checkbox" name="toggle" class="form-check-input ladj-check-all"></th>
    <th style="text-align:center"><?php echo HTMLHelper::_('grid.sort', LARP_admin::str_split('COM_RENTALOTPLUS_ENQUIRY_ACTION'), 'ACTIONED', $filter_order_Dir, $filter_order); ?></th>
    <th><?php echo HTMLHelper::_('grid.sort',  'COM_RENTALOTPLUS_ENQUIRY_DATE', 'DATE_ENQUIRED', $filter_order_Dir, $filter_order); ?></th>
    <th><?php echo HTMLHelper::_('grid.sort',  'COM_RENTALOTPLUS_NAME', 'NAME', $filter_order_Dir, $filter_order); ?></th>
    <th><?php echo Text::_('JGLOBAL_EMAIL'); ?></th>
    <th><?php echo HTMLHelper::_('grid.sort',  'COM_RENTALOTPLUS_ARRIVAL', 'DATEFROM', $filter_order_Dir, $filter_order); ?></th>
    <th><?php echo Text::_('COM_RENTALOTPLUS_DEPARTURE'); ?></th>
    <?php
	if ($multiple_units && ($filter_unit == 0))
        echo '<th>'.Text::_('COM_RENTALOTPLUS_UNIT').'</th>';
    ?>
    <th style="width:10px"><?php echo Text::_('COM_RENTALOTPLUS_BOOKING'); ?></th>
	</tr></thead>
    
	<tbody>
	<?php
	$n = count($this->enquiry_list);

	for ($i=0; $i < $n; $i++) 
		{
		$row = $this->enquiry_list[$i];
		if (empty($row->booking_id))
			$booking = '';
		else
			{
			$link = LARP_COMPONENT_LINK.'&task=edit&controller=booking&id='.$row->booking_id;
			$booking = HTMLHelper::link($link, Text::_('COM_RENTALOTPLUS_BOOKING'));
			}
		$link = LARP_COMPONENT_LINK.'&task=edit&controller=enquiry&cid[]='.$row->id;
   		$full_name = LARP_Util::full_name($row->salutation, $row->forenames, $row->surname);
        if ($row->actioned)
			$action_image = '<button type="button" class="lad-nobutton ladj-list-task" data-id="cb'.$i.'" data-task="unaction">
		        <span class="icon-publish lad-list-icon" style="color:#00872f"></span></button>';
        else
			$action_image = '<button type="button" class="lad-nobutton ladj-list-task" data-id="cb'.$i.'" data-task="action">
		        <span class="icon-remove lad-list-icon" style="color:#c12e00"></span></button>';
		$checked = HTMLHelper::_('grid.id', $i, $row->id);

		echo '<tr>';
		echo '<td style="text-align:center">'.$checked."</td>";
		echo '<td style="text-align:center">'.$action_image."</td>";
		echo '<td>'.HTMLHelper::link($link,  $row->format_date_enquired).'</td>';
		echo '<td class="lad-break-word">'.LARP_Util::h($full_name).'</td>';
		echo '<td class="lad-break-word">'.LARP_Util::h($row->email).'</td>';
		echo "<td>$row->datefrom</td>";
		echo "<td>$row->dateto</td>";
		if ($multiple_units && ($filter_unit == 0))
			echo "<td>".LARP_Util::h($row->unit_name)."</td>";
		echo "<td>$booking</td>";
		echo '</tr>';
		}
        
	echo '</tbody>';
	echo '<tfoot><tr><td colspan="10">'.$this->pagination->getListFooter().'</td></tr></tfoot>';
	echo '</table></form>';
	LARP_admin::viewEnd();
}
	
//-------------------------------------------------------------------------------
// Edit an enquiry record
//
function edit($tpl = null)
{
	LARP_admin::addSubMenu('enquiry');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_ENQUIRY_EDIT').' '.$this->enquiry_data->id, 'lad.png');
	if (empty($this->enquiry_data->booking_id))
		ToolbarHelper::custom('convertenq', 'forward', 'forward_f2', 'COM_RENTALOTPLUS_CONVERT_TO_BOOKING',false);
	ToolbarHelper::save();
	ToolbarHelper::apply();
	ToolbarHelper::cancel();

	if (isset($this->unit_list[$this->enquiry_data->unit_id]))
		$unit_name = $this->unit_list[$this->enquiry_data->unit_id];
	else
		$unit_name = Text::_('COM_RENTALOTPLUS_UNIT').' '.$this->enquiry_data->unit_id;

	$leadsource = '';
	if (isset($this->leadsource_list[$this->enquiry_data->leadsource_id]))
		$leadsource = $this->leadsource_list[$this->enquiry_data->leadsource_id];
	if ($leadsource == '')
		$leadsource = $this->enquiry_data->leadsource_id;
	
	$full_name = LARP_Util::full_name($this->enquiry_data->salutation, $this->enquiry_data->forenames, $this->enquiry_data->surname);
	$comments = LARP_Util::h(strip_tags($this->enquiry_data->comments));
    	
	echo '<form method="post" name="adminForm" id="adminForm">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="controller" value="enquiry">';
	echo '<input type="hidden" name="id" value="'.$this->enquiry_data->id.'">';
    
	echo '<fieldset class="lad-fieldset width-auto" >';
	echo '<p class="lad-bold">'.Text::_('COM_RENTALOTPLUS_ENQUIRY_DETAILS').'</p>';
   	echo '<table class="table table-striped table-condensed table-bordered width-auto">';
    echo '<tr>';
	echo '<tr><td class="lad-bold">'.Text::_('COM_RENTALOTPLUS_NAME').'</td><td class="lad-break-word">'.LARP_Util::h($full_name).'</td></tr>';
	echo '<tr><td class="lad-bold">'.Text::_('JGLOBAL_EMAIL').'</td><td>'.LARP_Util::h($this->enquiry_data->email).'</td></tr>';
	if (!empty($this->enquiry_data->language))
		echo '<tr><td class="lad-bold">'.Text::_('JFIELD_LANGUAGE_LABEL').'</td><td>'.LARP_Util::h($this->enquiry_data->language).'</td></tr>';
	echo '<tr><td class="lad-bold">'.Text::_('COM_RENTALOTPLUS_STATE').'</td>';
    if ($this->enquiry_data->actioned == 1)
        echo '<td>'.Text::_('COM_RENTALOTPLUS_ENQUIRY_CMD_ACTION').'</td></tr>';
    else
        echo '<td>'.Text::_('COM_RENTALOTPLUS_ENQUIRY_CMD_UNACTION').'</td></tr>';
	echo '<tr><td class="lad-bold">'.Text::_('COM_RENTALOTPLUS_ENQUIRY_DATE').'</td><td>'.$this->enquiry_data->format_date_enquired.'</td></tr>';
	echo '<tr><td class="lad-bold">'.Text::_('COM_RENTALOTPLUS_UNIT').'</td><td>'.$unit_name.'</td></tr>';
	echo '<tr><td class="lad-bold">'.Text::_('COM_RENTALOTPLUS_LEADSOURCE').'</td><td>'.$leadsource.'</td></tr>';
	echo '<tr><td class="lad-bold">'.Text::_('COM_RENTALOTPLUS_ARRIVAL').'</td><td>'.$this->enquiry_data->format_datefrom.'</td></tr>';
	echo '<tr><td class="lad-bold">'.Text::_('COM_RENTALOTPLUS_DEPARTURE').'</td><td>'.$this->enquiry_data->format_dateto.'</td></tr>';
	echo '<tr><td class="lad-bold">'.Text::_('COM_RENTALOTPLUS_BOOKING').'</td>';
    if (empty($this->enquiry_data->booking_id))
        echo '<td>'.Text::_('JNONE').'</td></tr>';
    else
        {
        $link = LARP_COMPONENT_LINK.'&task=edit&controller=booking&cid[]='.$this->enquiry_data->booking_id;
        echo '<td>'.HTMLHelper::link($link, Text::_('COM_RENTALOTPLUS_BOOKING').' '.$this->enquiry_data->booking_id).'</td></tr>';
        }
    
// contact details, people and extras, if the guest was asked for them

	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/address_helper.php';
	$country = $this->enquiry_data->country;
	if (strlen($country) == 2)
		$country = LARP_address::get_country_name($country);
	$details = array(
		'COM_RENTALOTPLUS_ENQ_PHONE' => $this->enquiry_data->phone,
		'COM_RENTALOTPLUS_ENQ_STREET' => $this->enquiry_data->address1,
		'COM_RENTALOTPLUS_POSTCODE' => $this->enquiry_data->postcode,
		'COM_RENTALOTPLUS_CITY' => $this->enquiry_data->city,
		'COM_RENTALOTPLUS_COUNTRY' => $country);
	if ($this->enquiry_data->num_adults > 0)
		{
		$details['COM_RENTALOTPLUS_NUMBER_OF_ADULTS'] = $this->enquiry_data->num_adults;
		if ($this->enquiry_data->num_reduced > 0)
			$details['COM_RENTALOTPLUS_NUMBER_REDUCED'] = $this->enquiry_data->num_reduced;
		$details['COM_RENTALOTPLUS_NUMBER_OF_CHILDREN'] = $this->enquiry_data->num_children;
		$details['COM_RENTALOTPLUS_NUMBER_OF_BABIES'] = $this->enquiry_data->num_babies;
		}
	foreach ($details as $label => $value)
		if ((string) $value !== '')
			echo '<tr><td class="lad-bold">'.LARP_Util::text_or_english($label).'</td><td class="lad-break-word">'.LARP_Util::h($value).'</td></tr>';
	if ($this->extras_text != '')
		echo '<tr><td class="lad-bold">'.Text::_('COM_RENTALOTPLUS_EXTRAS').'</td><td class="lad-break-word">'.$this->extras_text.'</td></tr>';

// user defined list

	if (in_array($this->config_data->udf_list_opt, array(LARP_FIELD_ENQ_OPTIONAL, LARP_FIELD_ENQ_MANDATORY, LARP_FIELD_BOTH_OPTIONAL, LARP_FIELD_BOTH_MANDATORY))
		&& ($this->config_data->udf_list_prompt != ''))
    	echo '<tr><td class="lad-bold">'.$this->config_data->udf_list_prompt.'</td><td>'.LARP_Util::h($this->enquiry_data->udl1_value).'</td></tr>';

// fields 1 - 5

	for ($i = 1; $i <= 5; $i++)
		{
		$config_opt = 'udf_opt'.$i;
		$config_prompt = 'udf_prompt'.$i;
		$field_name = 'udf'.$i;
        if (in_array($this->config_data->$config_opt, array(LARP_FIELD_ENQ_OPTIONAL, LARP_FIELD_ENQ_MANDATORY, LARP_FIELD_BOTH_OPTIONAL, LARP_FIELD_BOTH_MANDATORY))
        && ($this->config_data->$config_prompt != ''))
        	echo '<tr><td class="lad-bold">'.$this->config_data->$config_prompt.'</td><td class="lad-break-word">'.LARP_Util::h($this->enquiry_data->$field_name).'</td></tr>';
		}
    echo "</table></fieldset>";
        
// comments

	echo '<fieldset class="lad-fieldset width-auto" >';
	echo '<p class="lad-bold">'.$this->config_data->enq_area_prompt.'</p>';
	echo '<textarea name="comments" rows="15" cols="100" class="lad-full-width">'.$comments.'</textarea>';
    echo "</fieldset>";
	echo "</form>";
	LARP_admin::viewEnd();
}

}