<?php
/********************************************************************
Product		: Rentalot Plus
Date		: 20 July 2016
Copyright	: Les Arbres Design 2009-2016
Contact		: http://www.lesarbresdesign.info
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');
require_once JPATH_COMPONENT_ADMINISTRATOR.'/helpers/date_pickers.php';

class RentalotplusViewBooking extends JViewLegacy
{
function display($tpl = null)
{
// on entry we must have:
// $this->id
// $this->booking_data
// $this->unit_list
// $this->currency_list
// $this->currency_symbol
// $this->leadsource_list
// $this->booked_extras
// $this->country_codes
// $this->config_data

	if ($this->booking_data->id < 1)					// creating a new record
		JToolBarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_BOOKING_NEW'), 'rentalot.png');
	else
		{
		JToolBarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_BOOKING_EDIT').' '.$this->booking_data->id, 'rentalot.png');
		jimport('joomla.mail.helper');
		if ((!empty($this->booking_data->email)) and (JMailHelper::isEmailAddress($this->booking_data->email)))
			JToolBarHelper::custom('email', 'mail.png', 'mail_f2.png', 'COM_RENTALOTPLUS_EMAIL', false);
		}
	JToolBarHelper::custom('get_prices', 'star.png', 'star_f2.png', 'COM_RENTALOTPLUS_GET_PRICES_BUTTON',false);
	JToolBarHelper::custom('get_schedule', 'star.png', 'star_f2.png', 'COM_RENTALOTPLUS_GET_SCHEDULE_BUTTON',false);
	JToolBarHelper::save();
	JToolBarHelper::apply();
	JToolBarHelper::cancel();
		
	LARP_Util::viewStart();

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
	$document->addScript(LARP_ADMIN_ASSETS_URL.LARP_COMPONENT.'.js');
	?>
	
	<form action="index.php" method="post" name="adminForm" id="adminForm" class="lad-form">
	<input type="hidden" name="option" value="<?php echo LARP_COMPONENT?>" />
	<input type="hidden" name="task" value="" />
	<input type="hidden" name="controller" value="booking" />
	<input type="hidden" name="id" value="<?php echo $this->booking_data->id?>" />
	<input type="hidden" name="lid" value="<?php echo $this->booking_data->lid?>" />
	<input type="hidden" name="enq_id" value="<?php echo $enq_id?>" />
	<input type="hidden" name="accommodation_tax_rate" value="<?php echo $this->booking_data->accommodation_tax_rate?>" />
	<input type="hidden" name="extras_tax_rate" value="<?php echo $this->booking_data->extras_tax_rate?>" />
	<input type="hidden" name="jtext_difference" value="<?php echo JText::_('COM_RENTALOTPLUS_DIFFERENCE')?>" />
    
    <fieldset fieldset class="lad-fieldset lad-half">
    
	<table>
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
			<div class="rentalot_cal">
			<?php
			echo LARP_date_picker::make_calendar_field($this->booking_data->date_from, 'date_from', 'BR');
			echo '&nbsp;&nbsp;'.JText::_('COM_RENTALOTPLUS_PRICE_PERIODS').'&nbsp;&nbsp;';
			echo '<input type="text" size="6" name="num_periods" value = "'.$this->booking_data->num_periods.'">';
			?>
			</div>
		</td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_END_DATE'); ?></td>
		<td>
		<div class="rentalot_cal">
		<?php		
		echo LARP_date_picker::make_calendar_field($this->booking_data->date_to, 'date_to', 'BR');
		echo '&nbsp;'.$this->detail_list; ?>
		</div>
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
		<td><textarea name="address1" rows="1" cols="50"><?php echo $this->booking_data->address1?></textarea></td></tr>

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
			<div class="rentalot_cal">
			<?php 
			echo LARP_date_picker::make_calendar_field($this->booking_data->date_booked, 'date_booked');
			echo "&nbsp;&nbsp;".JText::_('COM_RENTALOTPLUS_LEADSOURCE');
			echo $leadsource_list;
			?>
			</div>
		</td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_BOOKING_REF'); ?></td>
		<td><input type="text" size="30" name="booking_ref" value = "<?php echo $this->booking_data->booking_ref?>" /></td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_BOOKING_NOTES'); ?></td>
		<td><textarea name="comments" rows="3" cols="50"><?php echo $this->booking_data->comments?></textarea></td></tr>

	<tr><td><?php echo JText::_('COM_RENTALOTPLUS_CHECKOUT_DETAILS'); ?></td>
		<td><textarea name="checkout_details" rows="3" cols="50"><?php echo $this->booking_data->checkout_details?></textarea></td></tr>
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
	<fieldset fieldset class="lad-fieldset lad-half">
	<table>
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

	echo '<td><textarea name="price_notes" rows="4" cols="50">'.$this->booking_data->price_notes.'</textarea></td></tr>';
	
	echo "\n".'<tr><td colspan="2">';

	if ($num_bookedextras > 0)
		{
		echo "\n".'<table class="table table-bordered table-condensed" style="margin:auto; width:auto;"><thead><tr>';
		echo "\n".'<th align="left">'.JText::_('COM_RENTALOTPLUS_EXTRAS').'</th>';
		echo "\n".'<th align="left">'.JText::_('COM_RENTALOTPLUS_QUANTITY').'</th>';
		echo "\n".'<th align="center">'.JText::_('COM_RENTALOTPLUS_MAX').'</th>';
		echo "\n".'<th align="left">'.JText::_('COM_RENTALOTPLUS_PRICE').'</th>';
		echo "\n".'<th align="left">'.JText::_('COM_RENTALOTPLUS_TOTAL').' ('.$this->currency_symbol.')</th>';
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
			echo "\n".'<td><input type="text" size="3" name="x'.$key.'_equantity" value = "'.$extra['equantity'].'" onchange="updateTotals();" /></td>';
			echo "\n".'<td style="text-align:center">'.$max_avail.'</td>';
			echo "\n".'<td>'.$this->currency_symbol.LARP_Util::format_money($extra['eprice']).' '.$price_type.'</td>';
			echo "\n".'<td><input type="text" size="5" name="x'.$key.'_totalprice" value = "'.$extra['total_price'].'" onchange="updateTotals();" /></td>';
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

	<tr><td colspan="2" style="text-align:center">
        <table class="table table-bordered table-condensed" style="margin:auto; width:auto;">
		<?php
			echo '<tr style="text-align:center"><td>'.JText::_('COM_RENTALOTPLUS_PAYMENTS').'</td><td>'.JText::_('COM_RENTALOTPLUS_DUE_DATE').'</td><td>'.JText::_('COM_RENTALOTPLUS_AMOUNT').'</td><td>'.JText::_('COM_RENTALOTPLUS_PAID').'</td></tr>';
		?>
		<tr>
			<td style="text-align:center">1</td>
			<td>
				<div class="rentalot_cal">
				<?php 
				echo LARP_date_picker::make_calendar_field($this->booking_data->payment1_due, 'payment1_due');
				?>
				</div>
			</td>
			<td><input type="text" size="20" name="payment1_amount" value = "<?php echo LARP_Util::format_money($this->booking_data->payment1_amount)?>" onchange="updateTotals();" /></td>
			<td><?php echo LARP_view::make_checkbox('payment1_paid',$this->booking_data->payment1_paid,'', ' onchange="updateTotals();"'); ?></td>
		</tr>
		<tr>
			<td style="text-align:center">2</td>
			<td>
				<div class="rentalot_cal">
				<?php 
				echo LARP_date_picker::make_calendar_field($this->booking_data->payment2_due, 'payment2_due');
				?>
				</div>
			</td>
			<td><input type="text" size="20" name="payment2_amount" value = "<?php echo LARP_Util::format_money($this->booking_data->payment2_amount)?>" onchange="updateTotals();" /></td>
			<td><?php echo LARP_view::make_checkbox('payment2_paid',$this->booking_data->payment2_paid,'', ' onchange="updateTotals();"'); ?></td>
		</tr>
		<tr>
			<td style="text-align:center">3</td>
			<td>
				<div class="rentalot_cal">
				<?php 
				echo LARP_date_picker::make_calendar_field($this->booking_data->payment3_due, 'payment3_due');
				?>
				</div>
			</td>
			<td><input type="text" size="20" name="payment3_amount" value = "<?php echo LARP_Util::format_money($this->booking_data->payment3_amount)?>" onchange="updateTotals();" /></td>
			<td><?php echo LARP_view::make_checkbox('payment3_paid',$this->booking_data->payment3_paid,'', ' onchange="updateTotals();"'); ?></td>
		</tr>
		<tr>
			<td style="text-align:center">4</td>
			<td>
				<div class="rentalot_cal">
				<?php 
				echo LARP_date_picker::make_calendar_field($this->booking_data->payment4_due, 'payment4_due');
				?>
				</div>
			</td>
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
		<td><input type="text" size="20" name="deposit_return_amount" value = "<?php echo LARP_Util::format_money($this->booking_data->deposit_return_amount)?>" />
			&nbsp;&nbsp;
			<?php 
				echo LARP_view::make_checkbox('deposit_returned', $this->booking_data->deposit_returned, JText::_('COM_RENTALOTPLUS_RETURNED'));
			?>
		</td></tr>
	</table>
	</td></tr>
	</table>
	</fieldset>
	<?php
	
// Only show the payment link if we have an email address 

	if (empty($this->booking_data->email))
		echo JText::_('COM_RENTALOTPLUS_SHOW_PAYMENT_LINK');
	else
		if (empty($this->payment_link))
			echo JText::_('COM_RENTALOTPLUS_CREATE_PAYMENT_LINK');
		else
			{
			echo JText::_('COM_RENTALOTPLUS_PAYMENT_LINK').': ';
			$full_link = '<a href="'.htmlspecialchars($this->payment_link).'" target="_blank">'.htmlspecialchars($this->payment_link).'</a>';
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
		
	?>
	</form>
	<script type="text/javascript">updateTotals();</script>
	<?php
	LARP_Util::viewEnd();
}
}
