<?php
/********************************************************************
Product		: Rentalot Plus
Date		: 4 May 2017
Copyright	: Les Arbres Design 2009-2017
Contact		: http://www.lesarbresdesign.info
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');
require_once JPATH_COMPONENT_ADMINISTRATOR.'/helpers/date_pickers.php';

class RentalotplusViewBooking extends JViewLegacy
{

//-------------------------------------------------------------------------------
// Show the list of bookings
//
function display($tpl = NULL)
{
	LARP_Util::viewStart();
	$numrows = count($this->booking_list);
	JToolbarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_BOOKING_MANAGE'), 'rentalot.png');
	JToolbarHelper::addNew();
	JToolbarHelper::editList();
	if ($numrows > 0)
		JToolbarHelper::custom('export_book', 'download.png', 'download.png', 'COM_RENTALOTPLUS_REPORT_EXPORT', false);
	JToolbarHelper::custom('ical_sync', 'loop.png', 'loop.png', 'COM_RENTALOTPLUS_SYNC', false);
	JToolbarHelper::deleteList();

// get the filter states

	$app = JFactory::getApplication();
    $one_month_ago   = date('Y-m-d', strtotime('-1 month'));
    $one_year_future = date('Y-m-d', strtotime('+1 year'));
	$filter_b_state = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_b_state','filter_b_state',STATE_ALL,'int');
	$filter_unit = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_unit','filter_unit',0,'int');
	$filter_start_date = $app->getUserStateFromRequest(LARP_COMPONENT.'.booking_filter_start_date','filter_start_date',$one_month_ago,'STRING');
	$filter_end_date   = $app->getUserStateFromRequest(LARP_COMPONENT.'.booking_filter_end_date','filter_end_date',$one_year_future,'STRING');
	$search = $app->getUserStateFromRequest(LARP_COMPONENT.'.search','search','','string');
	$search	 = JString::strtolower($search);

// create the html for the filter lists

	$bookingStateFilterList = LARP_Util::bookingStateFilterList();
	$onchange = 'onchange="this.form.task.value='."''".';submitform( );"';
	$state_filter_html = LARP_view::make_list('filter_b_state', $filter_b_state, $bookingStateFilterList, -4, $onchange);
	$unit_filter_html  = LARP_view::make_list('filter_unit', $filter_unit, $this->unit_list, 0, $onchange);
	$start_date_html   = LARP_date_picker::make_calendar_field($filter_start_date, 'filter_start_date', 'BR');
	$end_date_html     = LARP_date_picker::make_calendar_field($filter_end_date, 'filter_end_date', 'BR');
	
// get the order states				

	$filter_order = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_order', 'filter_order', 'date_from');
	$filter_order_Dir = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_order_Dir', 'filter_order_Dir', 'asc');
	$this->lists['order_Dir'] = $filter_order_Dir;
	$this->lists['order'] = $filter_order;

// if we only have one unit, we don't show the unit column

	if (count($this->unit_list) == 2) 		// the list includes the "All units" option
		$unit_name = end($this->unit_list);	// get the unit name
	else
		$unit_name = '';

// show the list of bookings

	?>
	<form action="index.php" method="get" name="adminForm" id="adminForm">
	<input type="hidden" name="option" value="<?php echo LARP_COMPONENT ?>" />
	<input type="hidden" name="task" value="" />
	<input type="hidden" name="boxchecked" value="0" />
	<input type="hidden" name="controller" value="booking" />
	<input type="hidden" name="filter_order" value="<?php echo $this->lists['order']; ?>" />
	<input type="hidden" name="filter_order_Dir" value="<?php echo $this->lists['order_Dir']; ?>" />
    <?php
    
    JHTML::_('bootstrap.tooltip');
    
	echo "\n".'<div>&nbsp;<div style="float:left">';
    $icon = '<img src="'.LARP_ADMIN_ASSETS_URL.'search_16.gif" alt="" style="vertical-align:text-bottom;" />';
    echo '<span class="hasTooltip" title="'.JText::_('COM_RENTALOTPLUS_SEARCH_BOOKINGS').'">'.$icon.'</span>';
    echo ' <input type="text" name="search" id="search" size="30" value="'.$search.'" /> ';
    echo JText::_('COM_RENTALOTPLUS_FROM').' '.$start_date_html.' '.JText::_('COM_RENTALOTPLUS_TO').' '.$end_date_html;
    echo ' <button class="btn" onclick="this.form.task.value='."''".';this.form.submit();">'.JText::_('COM_RENTALOTPLUS_GO').'</button>';
	echo '</div>';
	echo "\n".'<div style="float:right">';
    echo $unit_filter_html.' ';
    echo $state_filter_html.' ';
    $onclick = " onclick=\"document.getElementById('search').value='';
            document.getElementById('filter_b_state').value='-1';
            document.getElementById('filter_unit').value='0';
            document.getElementById('filter_start_date').value='".$one_month_ago."';
            document.getElementById('filter_end_date').value='".$one_year_future."';
            this.form.task.value='';
            this.form.submit();\"";
    echo '<button class="btn"'.$onclick.' >'.JText::_('COM_RENTALOTPLUS_RESET').'</button>';
	echo '</div></div>';
    
    ?>
	<table class="table table-striped">
		<thead>
			<tr>
				<th style="text-align:center;"><?php echo JHtml::_('grid.sort',  '#', "B.`id`", $this->lists['order_Dir'], $this->lists['order']); ?></th>
				<th style="width:20px; text-align:center;"><input type="checkbox" name="toggle" value="" onclick="Joomla.checkAll(this);" /></th>
				<th style="width:15%; white-space:nowrap;"><?php echo JHtml::_('grid.sort',  'COM_RENTALOTPLUS_FROM_DATE', "B.`date_from`", 
						$this->lists['order_Dir'], $this->lists['order']); ?></th>
				<th style="width:15%; white-space:nowrap;"><?php echo  JText::_('COM_RENTALOTPLUS_TO_DATE'); ?></th>
				<th style="width:5%; white-space:nowrap;"><?php echo  JText::_('COM_RENTALOTPLUS_PERIODS'); ?></th>
				<th style="width:10%; white-space:nowrap;"><?php echo  JText::_('COM_RENTALOTPLUS_STATE'); ?></th>
				<?php
				if ($unit_name == '')
					echo '<th style="white-space:nowrap;">'.JText::_('COM_RENTALOTPLUS_UNIT').'</th>';
				?>
				<th style="white-space:nowrap;"><?php echo JHtml::_('grid.sort',  'COM_RENTALOTPLUS_NAME', "B.`surname`, B.`forenames`", $this->lists['order_Dir'], $this->lists['order']); ?></th>
				<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_TOTAL_COST'); ?></th>
				<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_PAID'); ?></th>
			</tr>
		</thead>
	<tfoot>
	<tr>
		<td colspan="10">
			<?php echo $this->pagination->getListFooter(); ?>
		</td>
	</tr>
	</tfoot>
	<tbody>
    <?php
    $n = count($this->booking_list);
	$bookingState = LARP_Util::bookingState();

	for ($i=0; $i < $n; $i++) 
		{
		$row = &$this->booking_list[$i];
		$state = $bookingState[$row->state];
		$link = LARP_COMPONENT_LINK.'&cid[]='.$row->id.'&task=edit&controller=booking';
		$symbol = str_replace('_',' ',$row->symbol);
		$full_name = LARP_Util::full_name($row->salutation, $row->forenames, $row->surname);

		$d_total = $row->base_price + $row->extras_price + $row->security_price;
		$d_total = $symbol.' '.number_format($d_total,2);
		$p_total = 0;
		if ($row->payment1_paid)
			$p_total += $row->payment1_amount;
		if ($row->payment2_paid)
			$p_total += $row->payment2_amount;
		if ($row->payment3_paid)
			$p_total += $row->payment3_amount;
		if ($row->payment4_paid)
			$p_total += $row->payment4_amount;
		$p_total = $symbol.' '.number_format($p_total,2);
		$checked = JHTML::_('grid.id', $i, $row->id );
		echo "<tr>";
		echo '<td style="text-align:center;">'.$row->id.'</td>';
		echo '<td style="text-align:center;">'.$checked.'</td>';
		echo '<td>'.JHTML::link($link, $row->date_from).'</td>';
		echo '<td>'.JHTML::LINK($link, $row->date_to).'</td>';
		echo '<td>'.$row->num_periods.'</td>';
		echo '<td>'.$state.'</td>';
		if ($unit_name == '')
			echo "<td>".$row->unit_name."</td>";
		echo "<td>".$full_name."</td>
			<td>$d_total</td>
			<td>$p_total</td>
			</tr>\n";
		}
	?>
	</tbody>
	</table>
	</form>
	<?php
	LARP_Util::viewEnd();
}

//-------------------------------------------------------------------------------
// Edit a booking record
//
function edit()
{
	LARP_Util::viewStart();
    
	if ($this->booking_data->id == 0)					// creating a new record
		JToolbarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_BOOKING_NEW'), 'rentalot.png');
	else
		JToolbarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_BOOKING_EDIT').' '.$this->booking_data->id, 'rentalot.png');

	JToolbarHelper::apply();
	JToolbarHelper::save();
	JToolbarHelper::custom('get_prices', 'star.png', 'star_f2.png', 'COM_RENTALOTPLUS_GET_PRICES_BUTTON',false);
	JToolbarHelper::custom('get_schedule', 'star.png', 'star_f2.png', 'COM_RENTALOTPLUS_GET_SCHEDULE_BUTTON',false);
    jimport('joomla.mail.helper');
    if ((!empty($this->booking_data->email)) and (JMailHelper::isEmailAddress($this->booking_data->email)))
        JToolbarHelper::custom('email', 'mail.png', 'mail_f2.png', 'COM_RENTALOTPLUS_EMAIL', false);
    if (!empty($this->config_data->sb_document_dir))
        JToolbarHelper::custom('documents', 'folder.png', 'folder_f2.png', 'COM_RENTALOTPLUS_DOCUMENTS', false);
	JToolbarHelper::cancel('display');
		
	$unit_list = LARP_view::make_list('unit_id', $this->booking_data->unit_id, $this->unit_list);
	$num_leadsources = count($this->leadsource_list);
	if ($num_leadsources == 0)
		$leadsource_list = '['.JText::_('COM_RENTALOTPLUS_LEADSOURCE_NOT_EXISTS').']';
	else
		$leadsource_list = LARP_view::make_list('leadsource_id', $this->booking_data->leadsource_id, $this->leadsource_list);

	$bookingState = LARP_Util::bookingState();
	$extra_price_types = LARP_Util::extra_price_types();

	if (isset($this->booking_data->_enq_id))
		$enq_id = $this->booking_data->_enq_id;
	else
		$enq_id = null;
		
	if (isset($this->booked_extras))
		$num_bookedextras = count($this->booked_extras);	
	else
		$num_bookedextras = 0;
			
	$document = JFactory::getDocument();
	$document->addScript(LARP_ADMIN_ASSETS_URL.'rp_booking.js');
	?>
	
	<form action="index.php" method="post" name="adminForm" id="adminForm" >
	<input type="hidden" name="option" value="<?php echo LARP_COMPONENT?>" />
	<input type="hidden" name="task" value="" />
	<input type="hidden" name="controller" value="booking" />
	<input type="hidden" name="id" value="<?php echo $this->booking_data->id?>" />
	<input type="hidden" name="lid" value="<?php echo $this->booking_data->lid?>" />
	<input type="hidden" name="enq_id" value="<?php echo $enq_id?>" />
	<input type="hidden" name="accommodation_tax_rate" value="<?php echo $this->booking_data->accommodation_tax_rate?>" />
	<input type="hidden" name="extras_tax_rate" value="<?php echo $this->booking_data->extras_tax_rate?>" />
	<input type="hidden" name="jtext_difference" value="<?php echo JText::_('COM_RENTALOTPLUS_DIFFERENCE')?>" />
    
    <fieldset class="lad-fieldset lad-half">
    
	<table class="booking-table">
	<?php
	
	$html = LARP_view::make_list('state', $this->booking_data->state, $bookingState);
	echo '<tr><td>'.JText::_('COM_RENTALOTPLUS_BOOKING_STATE').'</td><td>'.$html.'</td></tr>';

	?>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_UNIT'); ?></td>
		<td>
		<?php echo $unit_list;?>
		</td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_START_DATE'); ?></td>
		<td>
			<?php
			echo LARP_date_picker::make_calendar_field($this->booking_data->date_from, 'date_from', 'BR');
			echo '&nbsp;&nbsp;'.JText::_('COM_RENTALOTPLUS_PRICE_PERIODS').'&nbsp;&nbsp;';
			echo '<input type="text" size="6" name="num_periods" value = "'.$this->booking_data->num_periods.'">';
			?>
		</td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_END_DATE'); ?></td>
		<td>
		<?php		
		echo LARP_date_picker::make_calendar_field($this->booking_data->date_to, 'date_to', 'BR');
		echo '&nbsp;'.$this->detail_list; ?>
		</td></tr>
		
	<?php
		if (($this->voucher_count > 0) or (!empty($this->booking_data->voucher_code)))
			{
			echo '<tr><td>'.JText::_('COM_RENTALOTPLUS_VOUCHER').'</td>';
			echo '<td><input type="text" size="16" name="voucher_code" value = "'.$this->booking_data->voucher_code.'" /></td>';
			echo '</tr>';
			}
		else
			echo '<input type="hidden" name="voucher_code" value="" />';
	?>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_NAME'); ?></td>
		<td>
			<?php
			echo '<input type="text" size="4" name="salutation" value = "'.$this->booking_data->salutation.'" placeholder="'.JText::_('COM_RENTALOTPLUS_SALUTATION').'" />';
			echo ' <input type="text" size="20" name="forenames" value = "'.$this->booking_data->forenames.'" placeholder="'.JText::_('COM_RENTALOTPLUS_FORENAMES').'" />';
			echo ' <input type="text" size="20" name="surname" value = "'.$this->booking_data->surname.'" placeholder="'.JText::_('COM_RENTALOTPLUS_SURNAME').'" />';
			?>
		</td>
	</tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_ADDRESS1'); ?></td>
		<td><textarea name="address1" rows="1" cols="50" class="width-auto"><?php echo $this->booking_data->address1?></textarea></td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_ADDRESS2'); ?></td>
		<td><input type="text" size="50" name="address2" value = "<?php echo $this->booking_data->address2?>" /></td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_CITY'); ?></td>
		<td><input type="text" size="50" name="city" value = "<?php echo $this->booking_data->city?>" /></td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_COUNTY'); ?></td>
		<td><input type="text" size="20" name="county" value = "<?php echo $this->booking_data->county?>" /></td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_POSTCODE'); ?></td>
		<td><input type="text" size="20" name="postcode" value = "<?php echo $this->booking_data->postcode?>" /></td></tr>

	<?php
	if (count($this->country_codes) <= 1)
		$html = '<input type="text" size="20" name="country" value = "'.$this->booking_data->country.'" />';
	else
		$html = LARP_view::make_list('country', $this->booking_data->country, $this->country_codes);
	echo '<tr><td>'.JText::_('COM_RENTALOTPLUS_COUNTRY').'</td><td>'.$html.'</td></tr>';
	?>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_EMAIL'); ?></td>
		<td><input type="text" size="60" name="email" value = "<?php echo $this->booking_data->email?>" /></td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_HOME_PHONE'); ?></td>
		<td><input type="text" size="30" name="phone_home" value = "<?php echo $this->booking_data->phone_home?>" /></td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_MOBILE_PHONE'); ?></td>
		<td><input type="text" size="30" name="phone_mobile" value = "<?php echo $this->booking_data->phone_mobile?>" /></td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_DATE_BOOKED'); ?></td>
		<td>
			<?php 
			echo LARP_date_picker::make_calendar_field($this->booking_data->date_booked, 'date_booked');
			echo "&nbsp;&nbsp;".JText::_('COM_RENTALOTPLUS_LEADSOURCE');
			echo $leadsource_list;
			?>
		</td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_BOOKING_REF'); ?></td>
		<td><input type="text" size="30" name="booking_ref" value = "<?php echo $this->booking_data->booking_ref?>" /></td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_BOOKING_NOTES'); ?></td>
		<td><textarea name="comments" rows="3" cols="50" class="width-auto"><?php echo $this->booking_data->comments?></textarea></td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_CHECKOUT_DETAILS'); ?></td>
		<td><textarea name="checkout_details" rows="3" cols="50" class="width-auto"><?php echo $this->booking_data->checkout_details?></textarea></td></tr>
	<?php
    
// user defined list

	if ( ($this->config_data->udf_list_opt != LARP_FIELD_DISABLED) and ($this->config_data->udf_list_prompt != '') )
		{
        $list_list = $this->config_data->udf_list_list;
    	$list_list = str_replace(array("\r","\n"),'',$this->config_data->udf_list_list);	// remove any CR's and LF's
        $list_array = explode(",",$list_list);					    // make it an array
        if (!empty($list_array))
            {
    		$html_list = LARP_view::make_list('udl1', $this->booking_data->udl1, $list_array);
            echo "\n".'<tr><td>'.$this->config_data->udf_list_prompt.'</td><td>'.$html_list.'</td></tr>';
            }
		}

// user defined fields 1 - 5

	for ($i = 1; $i <= 5; $i++)
		{
		$config_opt = 'udf_opt'.$i;
		$config_prompt = 'udf_prompt'.$i;
		$field_name = 'udf'.$i;
        if ( ($this->config_data->$config_opt != LARP_FIELD_DISABLED) and ($this->config_data->$config_prompt != '') )
            {
			echo "\n".'<tr><td>'.$this->config_data->$config_prompt.'</td>';
			echo "\n".'<td><input type="text" name="'.$field_name.'" size="30" value="'.$this->booking_data->$field_name.'" /></td></tr>';
			}
		}

    echo '</table></fieldset>';
                
// Right hand side

	?>
	<fieldset class="lad-fieldset lad-half">
	<table class="booking-table">
	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_CURRENCY'); ?></td>
		<td>
		<?php 
			$html = LARP_view::make_list('currency', $this->booking_data->currency, $this->currency_list,0,'onchange="document.getElementById(\'currency_rate\').value=\'\';"');
			echo $html;
		?>
		&nbsp;&nbsp;<?php echo JText::_('COM_RENTALOTPLUS_AGREED_RATE'); ?>
		<input type="text" size="10" name="currency_rate" id="currency_rate" value = "<?php echo $this->booking_data->currency_rate?>" />
		</td>
	</tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_BASE_PRICE'); ?></td>
		<td><input type="text" size="18" name="base_price" value = "<?php echo LARP_Util::format_money($this->booking_data->base_price);?>" onchange="updateTotals();" />
		&nbsp;&nbsp;<?php echo JText::_('COM_RENTALOTPLUS_DISCOUNT'); ?>
		&nbsp;&nbsp;<input type="text" size="16" name="discount" value = "<?php echo LARP_Util::format_money($this->booking_data->discount);?>" />
		</td>
	</tr>

	<?php
	echo "\n".'<tr><td style="vertical-align:top">'.JText::_('COM_RENTALOTPLUS_PRICE_NOTES').'</td>';

	echo '<td><textarea name="price_notes" rows="4" cols="50" class="width-auto">'.$this->booking_data->price_notes.'</textarea></td></tr>';
	
	echo "\n".'<tr><td colspan="2">';

	if ($num_bookedextras > 0)
		{
		echo "\n".'<table class="table table-bordered table-striped table-condensed" style="width:100%; margin-bottom:5px;"><thead><tr>';
		echo "\n".'<th>'.JText::_('COM_RENTALOTPLUS_EXTRAS').'</th>';
		echo "\n".'<th>'.JText::_('COM_RENTALOTPLUS_QUANTITY').'</th>';
		echo "\n".'<th>'.JText::_('COM_RENTALOTPLUS_MAX').'</th>';
		echo "\n".'<th>'.JText::_('COM_RENTALOTPLUS_PRICE').'</th>';
		echo "\n".'<th>'.JText::_('COM_RENTALOTPLUS_TOTAL').' ('.$this->currency_symbol.')</th>';
		echo "\n".'</tr></thead>';
		echo "\n".'<tbody>';
		foreach ($this->booked_extras as $key => $value)
			{
			$extra = $this->booked_extras[$key];
			if ($extra['max_available'] == 0)
				$max_avail = '-';
			else
				$max_avail = $extra['max_available'];
			$price_type = $extra_price_types[$extra['price_type']];
			echo "\n<tr>";
			echo "\n".'<td>'.$extra['ename'];
			echo "\n".'<input type="hidden" name="extra_id[]" value="'.$key.'" /></td>';
			echo "\n".'<td style="text-align:center"><input type="text" size="3" name="x'.$key.'_equantity" value = "'.$extra['equantity'].'" onchange="updateTotals();" /></td>';
			echo "\n".'<td style="text-align:center">'.$max_avail.'</td>';
			echo "\n".'<td>'.$this->currency_symbol.LARP_Util::format_money($extra['eprice']).' '.$price_type.'</td>';
			echo "\n".'<td style="text-align:center"><input type="text" size="5" name="x'.$key.'_totalprice" value = "'.$extra['total_price'].'" onchange="updateTotals();" /></td>';
			echo '</tr>';
			}
		echo '</tbody></table>';
		}
	else
		echo JText::_('COM_RENTALOTPLUS_EXTRA_NONE_CONFIGURED');

	echo "</td></tr>";
	?>
			
	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_TOTAL_EXTRAS'); ?></td>
	<td><input type="text" size="20" name="extras_price" value="<?php echo LARP_Util::format_money($this->booking_data->extras_price);?>" onchange="updateTotals();" /></td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_SECURITY_DEPOSIT'); ?></td>
	<td><input type="text" size="20" name="security_price" value = "<?php echo LARP_Util::format_money($this->booking_data->security_price);?>" onchange="updateTotals();" /></td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_TOTAL_DUE'); ?></td>
	<td><?php echo $this->currency_symbol ?><input class="calculated_bold" type="text" name="total_price" disabled="disabled" /></td></tr>

	<tr>
    <td colspan="2">
        <table class="table table-bordered table-condensed table-striped" style="width:100%; margin-bottom:5px;">
		<?php
		echo '<tr><th>'.JText::_('COM_RENTALOTPLUS_PAYMENTS').'</th><th>'.JText::_('COM_RENTALOTPLUS_DUE_DATE').'</th><th>'.JText::_('COM_RENTALOTPLUS_AMOUNT').'</th><th>'.JText::_('COM_RENTALOTPLUS_PAID').'</th></tr>';
		?>
		<tr><td style="text-align:center">1</td>
		<td><?php echo LARP_date_picker::make_calendar_field($this->booking_data->payment1_due, 'payment1_due');?></td>
		<td><input type="text" size="20" name="payment1_amount" value = "<?php echo LARP_Util::format_money($this->booking_data->payment1_amount)?>" onchange="updateTotals();" /></td>
		<td><?php echo LARP_view::make_checkbox('payment1_paid',$this->booking_data->payment1_paid,'', ' onchange="updateTotals();"'); ?></td>
		</tr>
		<tr><td style="text-align:center">2</td>
		<td><?php echo LARP_date_picker::make_calendar_field($this->booking_data->payment2_due, 'payment2_due');?></td>
		<td><input type="text" size="20" name="payment2_amount" value = "<?php echo LARP_Util::format_money($this->booking_data->payment2_amount)?>" onchange="updateTotals();" /></td>
		<td><?php echo LARP_view::make_checkbox('payment2_paid',$this->booking_data->payment2_paid,'', ' onchange="updateTotals();"'); ?></td>
		</tr>
		<tr><td style="text-align:center">3</td>
		<td><?php echo LARP_date_picker::make_calendar_field($this->booking_data->payment3_due, 'payment3_due');?></td>
		<td><input type="text" size="20" name="payment3_amount" value = "<?php echo LARP_Util::format_money($this->booking_data->payment3_amount)?>" onchange="updateTotals();" /></td>
		<td><?php echo LARP_view::make_checkbox('payment3_paid',$this->booking_data->payment3_paid,'', ' onchange="updateTotals();"'); ?></td>
		</tr>
		<tr><td style="text-align:center">4</td>
		<td><?php echo LARP_date_picker::make_calendar_field($this->booking_data->payment4_due, 'payment4_due');?></td>
		<td><input type="text" size="20" name="payment4_amount" value = "<?php echo LARP_Util::format_money($this->booking_data->payment4_amount)?>" onchange="updateTotals();" /></td>
		<td><?php echo LARP_view::make_checkbox('payment4_paid',$this->booking_data->payment4_paid,'', ' onchange="updateTotals();"'); ?></td>
		</tr>
		</table>
	</td>
	</tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_TOTAL_PAYMENTS'); ?></td>
    <td><?php echo $this->currency_symbol ?><input class="calculated_bold" type="text" name="total_payments" disabled="disabled" />
    <input class="calculated_bold" type="text" name="difference" disabled="disabled" size="30" />
    </td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_TOTAL_OUTSTANDING'); ?></td>
		<td><?php echo $this->currency_symbol ?><input class="calculated_bold" type="text" name="outstanding" disabled="disabled" /></td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_AMOUNT_RETURN'); ?></td>
    <td><input type="text" size="20" name="deposit_return_amount" value = "<?php echo LARP_Util::format_money($this->booking_data->deposit_return_amount)?>" /></td>
    </tr>
    
	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_RETURNED'); ?></td>
    <td><?php echo LARP_view::make_checkbox('deposit_returned', $this->booking_data->deposit_returned); ?></td>
    </tr>
    
	</table>
    
	</fieldset>
    <br />
	<?php
	
// Show the "my booking" link if we have one

    if (empty($this->my_booking_link))
        echo JText::_('COM_RENTALOTPLUS_CREATE_MY_BOOKING');
    else
        {
        echo '<h4>'.JText::_('COM_RENTALOTPLUS_MY_BOOKING_LINK').'</h4>';
        $full_link = '<a href="'.htmlspecialchars($this->my_booking_link).'" target="_blank">'.htmlspecialchars($this->my_booking_link).'</a>';
        echo $full_link;
        }

// if enhanced address validation is on, show any validation errors

	if ($this->config_data->sb_address_validation > 0)
		{
		require_once JPATH_COMPONENT_ADMINISTRATOR.'/helpers/address_helper.php';
		$address_errors = LARP_address::check_address($this->booking_data, $this->config_data->sb_address_validation);
		if (!empty($address_errors))
			{
			echo '<br />'.JText::_('COM_RENTALOTPLUS_PAYMENT_LINK_NOTE');
			foreach ($address_errors as $error)
				echo '<br />&nbsp;&nbsp;'.JText::_($error['name']).': '.$error['error'];
			}
		}

    echo '</form>';
	echo '<script type="text/javascript">updateTotals();</script>';
	LARP_Util::viewEnd();
}

//-------------------------------------------------------------------------------
// Show the email template selector
//
function email()
{
// the controller has already populated the data into:
// $this->booking_data
// $this->templates
// $this->email_data

	LARP_Util::viewStart();
	JToolbarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_EMAIL_SEND'), 'rentalot.png');
	if (!$this->phase_one)
		JToolbarHelper::custom('sendemail', 'mail.png', 'mail_f2.png', 'COM_RENTALOTPLUS_SEND_BUTTON', false);
	JToolbarHelper::cancel('edit');


	$template_list = LARP_view::make_list('template_id', $this->email_data->template_id, $this->templates, 0, ' onchange="submitform( );"');

	$editor = JFactory::getEditor();
		
	?>
	<form action="index.php" method="post" name="adminForm" id="adminForm">
	<input type="hidden" name="option" value="<?php echo LARP_COMPONENT ?>" />
	<input type="hidden" name="id" value="<?php echo $this->booking_data->id; ?>" />
	<input type="hidden" name="controller" value="booking" />
	<?php
	
	if ($this->phase_one)
		echo '<input type="hidden" name="task" value="email" />';
	else
		echo '<input type="hidden" name="task" value="email_edit" />';

	echo "\n<table>";
	echo "\n<tr>";
	echo '<td>'.JText::_('COM_RENTALOTPLUS_TEMPLATE').'</td>';
	echo '<td>'.$template_list;
	echo '</td>';
	echo "\n</tr>";
	
	if ($this->phase_one == false)
		{
		echo "\n<tr>";
		echo '<td>'.JText::_('COM_RENTALOTPLUS_EMAIL').'</td>';
		echo '<td><input type="text" size="30" name="email_to" value = "'.$this->email_data->email_to.'" />';
		if (isset($this->email_data->copyMe))
			$copyMe = $this->email_data->copyMe;
		else
			$copyMe = false;
		echo ' '.LARP_view::make_checkbox('copyMe', $copyMe,'','style="vertical-align:baseline"');
		echo ' '.JText::_('COM_RENTALOTPLUS_COPY_ME').'</td>';
		echo "\n</tr>";
		
		echo "\n<tr>";
		echo '<td>'.JText::_('COM_RENTALOTPLUS_SUBJECT').'</td>';
		echo '<td><input type="text" size="80" name="subject" value="'.$this->email_data->subject.'" /></td>';
		echo "\n</tr>";
		echo "\n</table>";
		
		echo "\n<table>";
		echo "\n<tr>";
			echo '<td>';
			echo $editor->display('body', htmlspecialchars($this->email_data->body, ENT_QUOTES),'700','250','60','20',array('pagebreak', 'readmore', 'article'));
			echo '</td>';
		echo "\n</tr>";
		echo "\n</table>";
		}

	LARP_Util::viewEnd();
}

//-------------------------------------------------------------------------------
// The iCal sync page
//
function sync()
{
require_once JPATH_COMPONENT_ADMINISTRATOR.'/helpers/ical_helper.php';

	LARP_Util::viewStart();
	JToolbarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_SYNC_BOOKINGS'), 'rentalot.png');
	JToolbarHelper::cancel('display');

	?>
	<form action="index.php" method="post" name="adminForm" id="adminForm">
	<input type="hidden" name="option" value="<?php echo LARP_COMPONENT ?>" />
	<input type="hidden" name="task" value="" />
	<input type="hidden" name="controller" value="booking" />
    <?php
    
    echo '<div style="font-size:large;">';
    
// export

	echo '<fieldset class="lad-fieldset lad-border width-auto">';
	echo '<legend>'.JText::_('COM_RENTALOTPLUS_REPORT_EXPORT').'</legend>';
    
    $ical_file_path = JPATH_ROOT.'/'.$this->config_data->ical_file_name;
    if (file_exists($ical_file_path))
        {
        $ical_file_url = JURI::root().$this->config_data->ical_file_name;
        echo '<p>'.JText::_('COM_RENTALOTPLUS_ICAL_FILE').': <span style="border:2px solid lightgray; padding:3px;">'.$ical_file_url.'</span></p>';
        }
        
    if (empty($this->config_data->ical_last_export))
        echo '<p>'.JText::_('COM_RENTALOTPLUS_LAST_EXPORT').': '.JText::_('JNONE').'</p>';
    else
        echo '<p>'.JText::_('COM_RENTALOTPLUS_LAST_EXPORT').': '.$this->config_data->ical_last_export.'</p>';
    
	$numrows = count($this->booking_list);
    echo '<p>'.JText::sprintf('COM_RENTALOTPLUS_X_SELECTED_FOR_EXPORT',$numrows).'</p>';        
    
    $onclick = ' onclick="document.adminForm.task.value=\'ical_export\'; document.adminForm.submit();"';
    echo '<button class="btn btn-success"'.$onclick.'>'.JText::_('COM_RENTALOTPLUS_REPORT_EXPORT').'</button><p></p>';
    
    if (isset($this->exported))
        echo '<p style="color:red;">'.JText::sprintf('COM_RENTALOTPLUS_X_BOOKINGS_EXPORTED',$this->exported).'</p>';
        
    echo '</fieldset>';

// import

    echo '<div></div>';
	echo '<fieldset class="lad-fieldset lad-border width-auto">';
	echo '<legend>'.JText::_('COM_RENTALOTPLUS_REPORT_IMPORT').'</legend>';
    
    if (empty($this->config_data->ical_last_import_time))
        echo '<p>'.JText::_('COM_RENTALOTPLUS_LAST_IMPORT').': '.JText::_('JNONE').'</p>';
    else
        echo '<p>'.JText::_('COM_RENTALOTPLUS_LAST_IMPORT').': '.$this->config_data->ical_last_import_time.'</p>';

    if (empty($this->config_data->ical_last_import_file))
        echo '<p>'.JText::_('COM_RENTALOTPLUS_LAST_IMPORT_FILE').': '.JText::_('JNONE').'</p>';
    else
        echo '<p>'.JText::_('COM_RENTALOTPLUS_LAST_IMPORT_FILE').': '.$this->config_data->ical_last_import_file.'</p>';
        
    if (isset($this->ical_import_url))
        $import_url = $this->ical_import_url;
    else
        $import_url = $this->config_data->ical_last_import_file;
        
    echo '<p>'.JText::_('COM_RENTALOTPLUS_PASTE_IMPORT_URL_HERE').': ';        
    echo '<input type="text" size="60" name="ical_import_url" value = "'.$import_url.'" /></p>';
    
    $unit_list_html = LARP_view::make_list('unit_id', $this->unit_id, $this->unit_list, 0);
    echo '<p>'.JText::_('COM_RENTALOTPLUS_UNIT').': '.$unit_list_html.'</p>';
    
    $name_options = array(LARP_ICAL_NAME_FROM_SUMMARY => JText::_('COM_RENTALOTPLUS_FROM_SUMMARY'), LARP_ICAL_NAME_FROM_DESCRIPTION => JText::_('COM_RENTALOTPLUS_FROM_DESCRIPTION'));
    $name_options_html = LARP_view::make_list('name_option', $this->name_option, $name_options, 0);
    echo '<p>'.JText::_('COM_RENTALOTPLUS_NAME').': '.$name_options_html;
    echo ''.JText::_('COM_RENTALOTPLUS_REMOVE_TEXT').': ';        
    echo '<input type="text" size="30" name="name_remove_text" value = "'.$this->name_remove_text.'" /></p>';

    $onclick = ' onclick="document.adminForm.task.value=\'ical_import_preview\'; document.adminForm.submit();"';
    echo '<button class="btn btn-info"'.$onclick.'>'.JText::_('COM_RENTALOTPLUS_PREVIEW').'</button> ';

    $onclick = ' onclick="document.adminForm.task.value=\'ical_import\'; document.adminForm.submit();"';
    echo '<button class="btn btn-warning"'.$onclick.'>'.JText::_('COM_RENTALOTPLUS_REPORT_IMPORT').'</button><p></p>';
        
    if (isset($this->import_message))
        echo '<p style="color:red;">'.$this->import_message.'</p>';
        
    if (isset($this->bookings))
        {
        JHTML::_('bootstrap.tooltip');
        echo '<p><table class="table table-striped"><tr><th></th><th>'.JText::_('COM_RENTALOTPLUS_FROM_DATE').'</th><th>'.JText::_('COM_RENTALOTPLUS_TO_DATE').
            '</th><th>'.JText::_('COM_RENTALOTPLUS_STATE').'</th><th>'.JText::_('COM_RENTALOTPLUS_UNIT').'</th><th>'.JText::_('COM_RENTALOTPLUS_NAME').'</th></tr>';
        foreach ($this->bookings as $booking)
            {
    		$state = LARP_Util::getBookingState($booking['status']);
            if ($this->unit_id == 0)
                {
                $unit = $booking['unit'];       // get unit name from file
                if ($unit == '')
                    $unit = JText::_('JNONE');
                }
            else
                $unit = $this->unit_list[$this->unit_id];
            if (!in_array($unit,$this->unit_list))
                $unit = '<span style="color:red;">'.$unit.'</span>';
            $icon = '';
            switch ($booking['action'])
                {
                case LARP_ICAL_ACTION_NEW:           $icon = 'plus_16.png'; break;
                case LARP_ICAL_ACTION_NO_CHANGE:     $icon = 'yes_16.png'; break;
                case LARP_ICAL_ACTION_UPDATE_STATUS: $icon = 'update_16.png'; break;
                case LARP_ICAL_ACTION_ERROR:         $icon = 'e_unaction.png'; break;
                }
            $icon_html = '<img src="'.LARP_ADMIN_ASSETS_URL.$icon.'" alt="" title="'.$booking['message'].'" class="hasTooltip" />';
            echo '<tr><td>'.$icon_html.'</td><td style="white-space:nowrap;">'.$booking['date_from'].'</td><td style="white-space:nowrap;">'.$booking['date_to'].
                '</td><td>'.$state.'</td><td>'.$unit.'</td><td>'.$booking['name'].'</tr>';
            }
        echo '</table></p>';
        }
    
    echo '</fieldset>';
            
	echo '</div></form>';
	LARP_Util::viewEnd();
}

//-------------------------------------------------------------------------------
// Show documents for the current booking
//
function document_management()
{
	LARP_Util::viewStart();
	JToolbarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_DOCUMENTS').' ('.JText::_('COM_RENTALOTPLUS_BOOKING').' '.$this->id.')', 'rentalot.png');
	JToolbarHelper::cancel('edit');                 // the booking edit page
	
    JHTML::_('bootstrap.tooltip');
    
// one form for all purposes

	echo '<form action="index.php" method="post" name="adminForm" id="adminForm" enctype="multipart/form-data">';
	echo '<input type="hidden" name="option" value="'.LARP_COMPONENT.'" />';
 	echo '<input type="hidden" name="controller" value="booking" />';
	echo '<input type="hidden" name="task" id="task" value="" />';
	echo '<input type="hidden" name="id" value="'.$this->id.'" />';
	echo '<input type="hidden" name="doc_index" id="doc_index" value="" />';           // used by the edit and delete icons
    if (isset($this->edit_file))
    	echo '<input type="hidden" name="edit_file" value="'.$this->edit_file.'" />';
    
// show the list of documents for the current booking

	echo '<fieldset class="lad-fieldset lad-border width-auto" style="float:left">';
	echo '<legend>'.JText::_('COM_RENTALOTPLUS_DOCUMENTS').'</legend>';
	echo '<table class="table table-striped table-bordered width-auto">';
    echo '<thead><tr>';
	echo '<th>'.JText::_('COM_RENTALOTPLUS_REPORT_FILENAME').'</th>';
	echo '<th style="white-space:nowrap;">'.JText::_('COM_RENTALOTPLUS_CREATED').'</th>';
	echo '<th style="white-space:nowrap;">'.JText::_('COM_RENTALOTPLUS_PUBIC_NAME').'</th>';
    echo '<th colspan="3"></th>';
	echo "\n</tr></thead>";
    echo '<tbody>';
    $i = 0;
    foreach ($this->doc_list as $index => $doc)
        {
        $doc_url = $this->my_booking_link.'&amp;doc='.$index.'&amp;tmpl=component&amp;format=raw';
        $popup = 'onclick="window.open('."'".$doc_url."', 'mbdoc', 'width=640,height=480,scrollbars=1,location=0,menubar=0,resizable=1'); return false;".'"';
        $eye  = '<span class="icon-eye hasTooltip" title="'.JText::_('COM_RENTALOTPLUS_VIEW').'"></span>';
        $view_icon = JHTML::link($doc_url, $eye, 'target="_blank" '.$popup);
        $onclick = "document.getElementById('task').value='document_edit'; document.getElementById('doc_index').value='".$index."'; document.getElementById('adminForm').submit();";
        $file_extension = pathinfo($doc['filename'], PATHINFO_EXTENSION);
        if ( ($file_extension == 'html') or ($file_extension == 'txt') )
            $edit_icon = '<span class="icon-edit hasTooltip" title="'.JText::_('JTOOLBAR_EDIT').'" onclick="'.$onclick.'" style="cursor:pointer;"></span>';
        else
            $edit_icon = '';
        $onclick = "document.getElementById('task').value='document_delete'; document.getElementById('doc_index').value='".$index."'; document.getElementById('adminForm').submit();";
        $delete_icon = '<span class="icon-delete hasTooltip" title="'.JText::_('JTOOLBAR_DELETE').'" onclick="'.$onclick.'" style="cursor:pointer;"></span>';
        echo "\n<tr>";
        echo '<td style="white-space:nowrap;">'.$doc['filename'].'</td>';
        echo '<td style="white-space:nowrap;">'.date("d F Y H:i",$doc['datetime']).'</td>';
        echo '<td style="white-space:nowrap;">'.$doc['shortname'].'</td>';
        echo '<td>'.$view_icon.'</td><td>'.$edit_icon.'</td><td>'.$delete_icon.'</td>';
        $i ++;
        }
    echo '</tbody></table></fieldset>';
    
// show the upload panel - we use a separate form

	echo '<fieldset class="lad-fieldset lad-border width-auto" style="float:left">';
	echo '<legend>'.JText::_('COM_RENTALOTPLUS_UPLOAD').'</legend>';
    echo '<input type="file" size="200" name="file_upload" id="file_upload" style="line-height:normal; vertical-align: baseline;" />';
    $onclick = "this.form.task.value='document_upload'; this.form.submit();";
    echo ' <button class="btn btn-primary" onclick="'.$onclick.'">'.JText::_('COM_RENTALOTPLUS_UPLOAD').'</button>';
    echo '</fieldset>';
    
// if we have any My Booking templates, show the "New" panel

    if (count($this->template_list) > 0)
        {
        $template_list = LARP_view::make_list('template_id', 0, $this->template_list);
        echo '<fieldset class="lad-fieldset lad-border width-auto" style="float:left">';
        echo '<legend>'.JText::_('JTOOLBAR_NEW').'</legend>';
        echo $template_list;
        $onclick = "this.form.task.value='document_create'; this.form.submit();";
        echo ' <button class="btn btn-primary" onclick="'.$onclick.'">'.JText::_('COM_RENTALOTPLUS_GO').'</button>';    
        echo '</fieldset>';
        }
    
// if we are in edit mode, show the editor

    if (isset($this->edit_file))
        {
    	$editor = JFactory::getEditor();
        echo '<fieldset class="lad-fieldset lad-border width-auto">';
        echo '<legend>'.JText::_('JTOOLBAR_EDIT').'</legend>';
    	echo $editor->display('file_text', htmlspecialchars($this->file_contents, ENT_QUOTES),'98%','200px','100','20',array('pagebreak', 'readmore', 'article', 'module'));
        echo '<div style="clear:left; margin-top:8px; border:1px solid lightgray; padding:8px;">';
        $onclick = "this.form.task.value='document_save'; this.form.submit();";
        echo ' <button class="btn btn-info" onclick="'.$onclick.'">'.JText::_('JTOOLBAR_APPLY').'</button>';    
        $onclick = "this.form.task.value='documents'; this.form.submit();";
        echo ' <button class="btn btn-info" onclick="'.$onclick.'">'.JText::_('JTOOLBAR_CANCEL').'</button> ';
        echo '<strong>'.JText::sprintf('COM_RENTALOTPLUS_FILE_WILL_BE_SAVED_AS',$this->edit_file). '</strong>';
        echo '</div>';
        echo '</fieldset>';
        }

    echo '</form>';

// show the My Booking link, if we have one (it doesn't always appear)

    if (isset($this->my_booking_link))
        {
        echo '<div style="clear:both;">&nbsp;</div>';
        echo '<h4>'.JText::_('COM_RENTALOTPLUS_MY_BOOKING_LINK').'</h4>';
        $full_link = '<a href="'.htmlspecialchars($this->my_booking_link).'" target="_blank">'.htmlspecialchars($this->my_booking_link).'</a>';
        echo $full_link;
        }
    
	LARP_Util::viewEnd();
}

}
