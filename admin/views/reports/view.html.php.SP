<?php
/********************************************************************
Product		: Rentalot Plus
Date		: 19 January 2017
Copyright	: Les Arbres Design 2009-2017
Contact		: http://www.lesarbresdesign.info
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted access');
require_once JPATH_COMPONENT_ADMINISTRATOR.'/helpers/date_pickers.php';

Class RentalotplusViewReports extends JViewLegacy
{
//-------------------------------------------------------------------------------
// Show the report menu
//
function report_menu()
{
	JToolbarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_REPORTS'), 'rentalot.png');
	LARP_Util::viewStart();

	$report_table = array(
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=financial_report',
			'name' => 'COM_RENTALOTPLUS_REPORT_FINANCE',
			'desc' => 'COM_RENTALOTPLUS_REPORT_FINANCE_DESC',
			'icon' => 'i_report.gif'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=financial_bar',
			'name' => 'COM_RENTALOTPLUS_REPORT_FINANCE_BAR_TITLE',
			'desc' => 'COM_RENTALOTPLUS_REPORT_FINANCE_BAR_DESC',
			'icon' => 'i_bar.gif'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=payments_due',
			'name' => 'COM_RENTALOTPLUS_REPORT_PAYMENTS_DUE',
			'desc' => 'COM_RENTALOTPLUS_REPORT_PAYMENTS_DUE_DESC',
			'icon' => 'i_report.gif'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=schedule_report',
			'name' => 'COM_RENTALOTPLUS_REPORT_SCHEDULE',
			'desc' => 'COM_RENTALOTPLUS_REPORT_SCHEDULE_DESC',
			'icon' => 'i_report.gif'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=booking_timeline',
			'name' => 'COM_RENTALOTPLUS_REPORT_CALENDAR',
			'desc' => 'COM_RENTALOTPLUS_REPORT_CALENDAR_DESC',
			'icon' => 'i_timeline.gif'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=leadsource_pie',
			'name' => 'COM_RENTALOTPLUS_REPORT_LEADSOURCE_PIE_TITLE',
			'desc' => 'COM_RENTALOTPLUS_REPORT_LEADSOURCE_PIE_DESC',
			'icon' => 'i_hybrid.png'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=leadsource_report',
			'name' => 'COM_RENTALOTPLUS_REPORT_LEADSOURCE',
			'desc' => 'COM_RENTALOTPLUS_REPORT_LEADSOURCE_DESC',
			'icon' => 'i_report.gif'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=extra_bar',
			'name' => 'COM_RENTALOTPLUS_REPORT_EXTRA_BAR_TITLE',
			'desc' => 'COM_RENTALOTPLUS_REPORT_EXTRA_BAR_DESC',
			'icon' => 'i_bar.gif'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=stats_chart',
			'name' => 'COM_RENTALOTPLUS_REPORT_STATS_DAILY',
			'desc' => 'COM_RENTALOTPLUS_REPORT_STATS_DAILY_DESC',
			'icon' => 'i_combo.gif'));
    
// show the list of reports

    ?>
    <form action="index.php" method="post" name="adminForm" id="adminForm">
    <input type="hidden" name="option" value="<?php echo LARP_COMPONENT ?>" />
    <input type="hidden" name="task" value="" />
    <input type="hidden" name="controller" value="report" />
    <table class="table table-striped">
    <thead>
    <tr>
    <th></th>
    <th style="width:20%; white-space:nowrap;"><?php echo  JText::_('COM_RENTALOTPLUS_REPORT_NAME'); ?></th>
    <th style="width:80%; white-space:nowrap;"><?php echo  JText::_('COM_RENTALOTPLUS_REPORT_DESC'); ?></th>
    </tr>
    </thead>
    <tbody>
    
	<?php
	foreach ($report_table as $report)
		echo "<tr>
              <td><img src=".'"'.LARP_ADMIN_ASSETS_URL.$report['icon'].'" alt=""'."</td>
              <td>".JHTML::link($report['link'], JText::_($report['name']))."</td>
              <td>".JText::_($report['desc'])."</td>
              </tr>";
	echo '</tbody></table></form><p></p>';
	LARP_Util::viewEnd();
}

//-------------------------------------------------------------------------
// The financial report
//
function financial_report()
{
	LARP_Util::viewStart();
	JToolbarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_REPORT_FINANCE'), 'rentalot.png');
	JToolbarHelper::custom('financial_export', 'download.png', 'download.png', 'COM_RENTALOTPLUS_REPORT_EXPORT', false);
    
    self::make_filters('financial_report','date,unit');

    if ($this->model_result === false)
        {
    	LARP_Util::viewEnd();
        return;
        }
    
    ?>	
	<table class="table table-striped">
	<thead>
	<tr>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_FROM_DATE');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_TO_DATE');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_STATE');?></th>
		<?php
		if ($this->unit_name == '')
			echo '<th style="white-space:nowrap;">'.JText::_('COM_RENTALOTPLUS_UNIT').'</th>';
		?>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_NAME');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_CUR_RATE');?></th>
		<th class="title" nowrap="nowrap"><?php echo JText::_('COM_RENTALOTPLUS_NIGHTS');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_BASE');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_DISCOUNT');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_EXTRAS');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_DEPOSIT');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_TOTAL');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_RECEIVED');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_RETURNED');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_DUE_IN');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_DUE_OUT');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_PROFIT');?></th>
	</tr>
	</thead>
	<?php
	$n = count($this->list_data);
	
	$sum_base_price = 0;
	$sum_extras = 0;
	$sum_deposit = 0;
	$sum_total_cost = 0;
	$sum_paid_total = 0;
	$sum_due_total = 0;
	$sum_refund = 0;
	$sum_profit = 0;
	$sum_refunded = 0;
	$sum_discount = 0;

	for ($i=0; $i < $n; $i++) 
		{
		$row = $this->list_data[$i];
		$rate = $row->currency_rate;
		if ($rate == 0)				// shouldn't happen but just in case
			$rate = 1;
		$state = $this->bookingState[$row->state];
		if (strcmp($row->currency,$this->base_currency_row->code) == 0)
			$currency = $row->currency;
		else
			$currency = $row->currency.'/'.$row->currency_rate;
		
		$bc_base_price = $row->base_price / $rate;
		$bc_extras_price = $row->extras_price / $rate;
		$bc_security_price = $row->security_price / $rate;
		$bc_deposit_return_amount = $row->deposit_return_amount / $rate;
		$bc_discount = $row->discount / $rate;
		$bc_payment1_amount = $row->payment1_amount / $rate;
		$bc_payment2_amount = $row->payment2_amount / $rate;
		$bc_payment3_amount = $row->payment3_amount / $rate;
		$bc_payment4_amount = $row->payment4_amount / $rate;
		
		$total_cost = $bc_base_price + $bc_extras_price + $bc_security_price;
		$profit = $total_cost - $bc_deposit_return_amount;
		$paid_total = 0;
		$due_total = 0;
		if ($row->payment1_paid)
			$paid_total += $bc_payment1_amount;
		else
			$due_total += $bc_payment1_amount;
			
		if ($row->payment2_paid)
			$paid_total += $bc_payment2_amount;
		else
			$due_total += $bc_payment2_amount;
			
		if ($row->payment3_paid)
			$paid_total += $bc_payment3_amount;
		else
			$due_total += $bc_payment3_amount;
			
		if ($row->payment4_paid)
			$paid_total += $bc_payment4_amount;
		else
			$due_total += $bc_payment4_amount;
//SP Nächte start
				// http://php.net/manual/de/datetime.createfromformat.php
				$calc_date_from = date_create_from_format('Y-m-j', $row->date_from);
				$calc_date_to = date_create_from_format('Y-m-j', $row->date_to);
				$nights = date_diff($calc_date_from, $calc_date_to)->format('%a');;
				$sum_total_nights   += $nights;
//SP Nächte ende
		
		$refund_due = 0;
		$refunded = 0;
		if ($row->deposit_returned)
			$refunded = $bc_deposit_return_amount;
		else
			$refund_due = $bc_deposit_return_amount;
		
		$sum_base_price		+= $bc_base_price;
		$sum_discount			+= $bc_discount;
		$sum_extras			+= $bc_extras_price;
		$sum_deposit		+= $bc_security_price;
		$sum_total_cost		+= $total_cost;

		$sum_profit			+= $profit;
		$sum_paid_total		+= $paid_total;
		$sum_due_total		+= $due_total;
		$sum_refund			+= $refund_due;
		$sum_refunded		+= $refunded;

		$base_price 	= number_format($bc_base_price,2);
		$discount 	    = number_format($bc_discount,2);
		$extras 		= number_format($bc_extras_price,2);
		$deposit 		= number_format($bc_security_price,2);
		$profit 		= number_format($profit,2);
		$total_cost 	= number_format($total_cost,2);
		$paid_total 	= number_format($paid_total,2);
		$due_total 		= number_format($due_total,2);
		$refund_due 	= number_format($refund_due,2);
		$refunded 		= number_format($refunded,2);

		echo "<tr>";
		echo '<td style="white-space:nowrap;">'.$row->date_from.'</td>';
		echo '<td style="white-space:nowrap;">'.$row->date_to.'</td>';
		echo '<td>'.$state.'</td>';
		if ($this->unit_name == '')
			echo '<td>'.$row->unit_name.'</td>';
		$name = LARP_Util::full_name($row->salutation, $row->forenames, $row->surname);
// SP Nächte
		echo "<td>".$name."</td>
			<td>$currency</td>
			<td>$nights</td>
			<td>".LARP_Util::format_money($base_price, $this->base_currency_row->currency_format)."</td>
			<td>".LARP_Util::format_money($discount, $this->base_currency_row->currency_format)."</td>
			<td>".LARP_Util::format_money($extras, $this->base_currency_row->currency_format)."</td>
			<td>".LARP_Util::format_money($deposit, $this->base_currency_row->currency_format)."</td>
			<td>".LARP_Util::format_money($total_cost, $this->base_currency_row->currency_format)."</td>
			<td>".LARP_Util::format_money($paid_total, $this->base_currency_row->currency_format)."</td>
			<td>".LARP_Util::format_money($refunded, $this->base_currency_row->currency_format)."</td>
			<td>".LARP_Util::format_money($due_total, $this->base_currency_row->currency_format)."</td>
			<td>".LARP_Util::format_money($refund_due, $this->base_currency_row->currency_format)."</td>
			<td>".LARP_Util::format_money($profit, $this->base_currency_row->currency_format)."</td>
			</tr>\n";
		}

	$sum_base_price 	= number_format($sum_base_price,2);
	$sum_discount 		= number_format($sum_discount,2);
	$sum_extras 		= number_format($sum_extras,2);
	$sum_deposit 		= number_format($sum_deposit,2);
	$sum_total_cost 	= number_format($sum_total_cost,2);
	$sum_paid_total 	= number_format($sum_paid_total,2);
	$sum_due_total 	= number_format($sum_due_total,2);
	$sum_refund 		= number_format($sum_refund,2);
	$sum_profit 		= number_format($sum_profit,2);
	$sum_refunded		= number_format($sum_refunded,2);
		
	if ($this->unit_name == '')
		$colspan = 6;
	else
		$colspan = 5;
		
	echo '<tfoot>';
	echo '<tr>';
	echo '	<td colspan="'.$colspan.'">'.JText::sprintf('COM_RENTALOTPLUS_REPORT_FINANCE_COMMENT',$this->base_currency_row->code).'</td>';
	echo '	<td style="text-align:left; font-weight:bold;">'.$sum_total_nights.'</td>';
	echo '	<td style="text-align:left; font-weight:bold;">'.LARP_Util::format_money($sum_base_price, $this->base_currency_row->currency_format).'</td>';
	echo '	<td style="text-align:left; font-weight:bold;">'.LARP_Util::format_money($sum_discount, $this->base_currency_row->currency_format).'</td>';
	echo '	<td style="text-align:left; font-weight:bold;">'.LARP_Util::format_money($sum_extras, $this->base_currency_row->currency_format).'</td>';
	echo '	<td style="text-align:left; font-weight:bold;">'.LARP_Util::format_money($sum_deposit, $this->base_currency_row->currency_format).'</td>';
	echo '	<td style="text-align:left; font-weight:bold;">'.LARP_Util::format_money($sum_total_cost, $this->base_currency_row->currency_format).'</td>';
	echo '	<td style="text-align:left; font-weight:bold;">'.LARP_Util::format_money($sum_paid_total, $this->base_currency_row->currency_format).'</td>';
	echo '	<td style="text-align:left; font-weight:bold;">'.LARP_Util::format_money($sum_refunded, $this->base_currency_row->currency_format).'</td>';
	echo '	<td style="text-align:left; font-weight:bold;">'.LARP_Util::format_money($sum_due_total, $this->base_currency_row->currency_format).'</td>';
	echo '	<td style="text-align:left; font-weight:bold;">'.LARP_Util::format_money($sum_refund, $this->base_currency_row->currency_format).'</td>';
	echo '	<td style="text-align:left; font-weight:bold;">'.LARP_Util::format_money($sum_profit, $this->base_currency_row->currency_format).'</td>';
    echo '</tr>';
    echo '<tr><td colspan="16">'.$this->pagination->getListFooter().'</td></tr>';
    echo '</tfoot></table></form>';

	LARP_Util::viewEnd();
}

//-------------------------------------------------------------------------
// The financial bar chart
//
function financial_bar()
{
	LARP_Util::viewStart();
	JToolbarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_REPORT_FINANCE_BAR_TITLE'), 'rentalot.png');

    self::make_filters('financial_bar','date,unit');
    echo '</form>';     // no pagination here

    if ($this->model_result === true)
        {
        echo '<h4>'.$this->base_currency_row->name.'</h4>';
        $this->plotalot_chart();
        }

    LARP_Util::viewEnd();
}

//-------------------------------------------------------------------------
// The Payments Due report
//
function payments_due()
{
	LARP_Util::viewStart();
	JToolbarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_REPORT_PAYMENTS_DUE'), 'rentalot.png');
		
    self::make_filters('payments_due','unit');

    if ($this->model_result === false)
        {
    	LARP_Util::viewEnd();
        return;
        }
        
    ?>
	<table class="table table-striped">
	<thead>
	<tr>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_DUE_DATE');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_PAYMENT_DUE');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_CUR_RATE');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_NAME');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_FROM_DATE');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_STATE');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_BOOKING');?></th>
		<?php
		if ($this->unit_name == '')
			echo '<th style="white-space:nowrap;">'.JText::_('COM_RENTALOTPLUS_UNIT').'</th>';
		?>
	</tr>
	</thead>
    
	<tbody>
	<?php
	$n = count($this->list_data);
	
	for ($i=0; $i < $n; $i++) 
		{
		$row = $this->list_data[$i];
		$state = $this->bookingState[$row->state];
		$rate = $row->currency_rate;
		if ($rate == 0)
			$rate =1;
		if (strcmp($row->currency,$this->base_currency_row->code) == 0)
			$currency = $row->currency;
		else
			$currency = $row->currency.'/'.$row->currency_rate;
			
		$amount = $row->amount / $rate;
		$amount = number_format($amount,2);
		
		echo '<tr style="vertical-align:top;">';
        echo '<td style="white-space:nowrap;">'.$row->payment_due.'</td>';
        echo '<td style="white-space:nowrap;">'.$amount.'</td>';
        echo '<td style="white-space:nowrap;">'.$currency.'</td>';
        $name = LARP_Util::full_name($row->salutation, $row->forenames, $row->surname);
        echo '<td style="white-space:nowrap;">'.$name.'</td>';
        echo '<td style="white-space:nowrap;">'.$row->date_from.'</td>';
        echo '<td style="white-space:nowrap;">'.$state.'</td>';		
        $link = LARP_COMPONENT_LINK.'&task=edit&controller=booking&cid[]='.$row->id;
        echo '<td>'.JHTML::link($link, JText::_('COM_RENTALOTPLUS_BOOKING')).'</td>';
        if ($this->unit_name == '')
            echo '<td>'.$row->unit_name.'</td>';
		echo "</tr>\n";
		}

	echo '</tbody>';
    
	echo '<tfoot><tr>';
    if ($this->total_data > 0)
        {
        echo '<td></td>';
        echo '<td style="text-align:left;">'.LARP_Util::format_money($this->total_data, $this->base_currency_row->currency_format).'</td>';
        echo '<td style="text-align:left;" colspan="5">'.JText::sprintf('COM_RENTALOTPLUS_REPORT_FINANCE_COMMENT',$this->base_currency_row->code).'</td>';
        echo '</tr>';
        }
    echo '<tr><td colspan="5">'.$this->pagination->getListFooter().'</td></tr>';
    echo '</tfoot></table></form>';

	LARP_Util::viewEnd();
}

//-------------------------------------------------------------------------
// Schedule report
//
function schedule_report()
{
	LARP_Util::viewStart();
	JToolbarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_REPORT_SCHEDULE'), 'rentalot.png');
	JToolbarHelper::custom('schedule_export', 'download.png', 'export', 'COM_RENTALOTPLUS_REPORT_EXPORT', false);
    
    self::make_filters('schedule_report', 'date, unit, status');
    echo '</form>';     // no pagination here

    if ($this->model_result === false)
        {
    	LARP_Util::viewEnd();
        return;
        }
    
    ?>
	<table class="table table-striped">
	<thead><tr>
		<th style="white-space:nowrap;"></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_DATES');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_STATE');?></th>
		<?php
		if ($this->unit_name == '')
			echo '<th style="white-space:nowrap;">'.JText::_('COM_RENTALOTPLUS_UNIT').'</th>';
		?>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_NAME');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_BOOKING_NOTES');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_EXTRA_DETAILS');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_CHECKOUT_DETAILS');?></th>
	</tr></thead>
    
	<tfoot><tr><td colspan="11"><?php echo $this->pagination->getListFooter(); ?></td></tr></tfoot>
    
	<tbody>
	<?php
	$n = count($this->list_data);
	$date_check = '';
	$unit_check = '';
	
	for ($i=0; $i < $n; $i++) 
		{
		$row = $this->list_data[$i];

		$state = $this->bookingState[$row->state];
		$details = str_replace("\r\n","<br />",$row->comments);
		$extras = str_replace("\r\n","<br />",$row->extras_details);
		$checkout = str_replace("\r\n","<br />",$row->checkout_details);
		
		if ($row->phone_mobile == '')
			$phone_mobile = '';
		else
			$phone_mobile = '<br />('.$row->phone_mobile.')';
			
		if (($row->date_from == $date_check) AND ($row->unit_name == $unit_check))
			$rapid_flag = '<img src="'.LARP_ADMIN_ASSETS_URL.'clock_16.png" alt="" title="'.JText::_('COM_RENTALOTPLUS_REPORT_QUICK_DESC').'" />';
		else
			$rapid_flag = '';
		
		echo '<tr style="vertical-align:top;">';
		echo '<td style="text-align:center;">'.$rapid_flag.'</td>';
		echo '<td style="white-space:nowrap;">'.$row->date_from.' ->'."<br />".$row->date_to." (".$row->num_periods.")</td>";
		echo "<td>".$state."</td>";
		if ($this->unit_name == '')
			echo '<td>'.$row->unit_name.'</td>';
		$name = LARP_Util::full_name($row->salutation, $row->forenames, $row->surname);
		echo '<td>'.$name.$phone_mobile.'</td>';
		echo "<td>$details</td>
			<td>$extras</td>
			<td>$checkout</td>
			</tr>\n";
		$date_check = $row->date_to;
		$unit_check = $row->unit_name;
		}
	
	echo '</tbody></table>';
	LARP_Util::viewEnd();
}

//-------------------------------------------------------------------------
// The booking timeline chart
//
function booking_timeline()
{
	LARP_Util::viewStart();
	JToolbarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_REPORT_CALENDAR'), 'rentalot.png');

    self::make_filters('booking_timeline','date');
    echo '</form>';     // no pagination here

    if ($this->model_result === true)
        $this->plotalot_chart();

	LARP_Util::viewEnd();
}

//-------------------------------------------------------------------------
// The Lead Source Pie Chart
//
function leadsource_pie()
{
	LARP_Util::viewStart();
	JToolbarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_REPORT_LEADSOURCE_PIE_TITLE'), 'rentalot.png');

    self::make_filters('leadsource_pie','date, unit, basis');
    echo '</form>';     // no pagination here

// Show the list data

    echo '<div style="display:inline-block; margin-right:25px; vertical-align:top;">';
	echo '<table class="table table-striped table-bordered table-condensed width-auto">';
	echo '<thead><tr>';
	echo '<th style="white-space:nowrap;">'.JText::_('COM_RENTALOTPLUS_LEADSOURCE').'</th>';
	echo '<th style="white-space:nowrap;">'.JText::_('COM_RENTALOTPLUS_NUMBER').'</th>';
	echo '<th style="white-space:nowrap;">'.JText::_('COM_RENTALOTPLUS_AMOUNT').'</th>';
	echo '</tr></thead>';
    
    echo '<tbody>';
    foreach ($this->list_data as $row)
        {
        echo '<tr>';
        echo '<td>'.$row->leadsource_name.'</td>';
        echo '<td>'.$row->number.'</td>';
		echo '<td>'.$this->base_currency_row->symbol.' '.number_format($row->amount,2).'</td>';
        echo '</tr>';
        }

	echo '</tbody></table></div>';
    
// Show the pie chart

    if ($this->model_result === true)
        $this->plotalot_chart(false);

   	LARP_Util::viewEnd();
}

//-------------------------------------------------------------------------
// The Full Lead Source Report
//
function leadsource_report()
{
	LARP_Util::viewStart();
	JToolbarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_REPORT_LEADSOURCE'), 'rentalot.png');

    self::make_filters('leadsource_report', 'date, unit');

    if ($this->model_result === false)
        {
    	LARP_Util::viewEnd();
        return;
        }

	$base_currency_symbol = $this->base_currency_row->symbol;

    ?>	
	<table class="table table-striped">
	<thead>
	<tr>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_LEADSOURCE');?></th>
		<?php
		if ($this->unit_name == '')
			echo '<th style="white-space:nowrap;">'.JText::_('COM_RENTALOTPLUS_UNIT').'</th>';
		?>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_DATE_BOOKED');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_FROM_DATE');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_TO_DATE');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_PERIODS');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_STATE');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_NAME');?></th>
		<th style="white-space:nowrap;"><?php echo JText::_('COM_RENTALOTPLUS_BASE_PRICE');?></th>
	</tr>
	</thead>
	
	<?php

// Display the summary totals for each lead source
	
	echo '<tfoot>';
	echo '<tr style="font-weight:bold;" >';
	echo '<td style="text-align:left;">'.JText::_('COM_RENTALOTPLUS_TOTALS').'</td>';
	echo '<td style="text-align:left;">'.JText::_('COM_RENTALOTPLUS_NUMBER').'</td>';
	echo '<td style="text-align:left;">'.JText::_('COM_RENTALOTPLUS_AMOUNT').'</td>';
	echo '<td colspan="6"></td>';
	echo '</tr>';
	$n = count($this->total_data);
	$total_number = 0;
	$total_amount = 0;
	for ($i=0; $i < $n; $i++) 
		{
		$total = $this->total_data[$i];
		echo '<tr>';
		echo '<td style="text-align:left;">'.$total->lead_source.'</td>';
		echo '<td style="text-align:left;">'.number_format($total->count).'</td>';
		echo '<td style="text-align:left;">'.$base_currency_symbol.' '.number_format($total->amount,2).'</td>';
		echo '<td colspan="6"></td>';
		echo '</tr>';
		$total_number += $total->count;
		$total_amount += $total->amount;
		}
	
// display the total totals row

	echo '<tr style="font-weight:bold;" >';
	echo '<td style="text-align:left;">'.JText::_('COM_RENTALOTPLUS_TOTAL').'</td>';
	echo '<td style="text-align:left;">'.number_format($total_number).'</td>';
	echo '<td style="text-align:left;">'.$base_currency_symbol.' '.number_format($total_amount,2).'</td>';
	echo '<td colspan="6"></td>';
	echo '</tr>';

// display the pagination footer

	?>
	<tr><td colspan="10"><?php echo $this->pagination->getListFooter(); ?></td></tr>
	</tfoot>
	<?php

// now the body of the report

	echo "\n<tbody>";
	$n = count($this->list_data);

	for ($i=0; $i < $n; $i++) 
		{
		$row = $this->list_data[$i];
		$state = $this->bookingState[$row->state];
		
		echo '<tr style="vertical-align:top;">';
		echo "<td>$row->lead_source</td>";
		if ($this->unit_name == '')
			echo '<td>'.$row->unit_name.'</td>';
		$name = LARP_Util::full_name($row->salutation, $row->forenames, $row->surname);
		echo "<td>$row->date_booked</td>
			<td>$row->date_from</td>
			<td>$row->date_to</td>
			<td>$row->num_periods</td>
			<td>$state</td>
		    <td>".$name."</td>
		    <td>".$base_currency_symbol.' '.number_format($row->base_currency_amount,2)."</td>
			</tr>";
		}
	echo '</tbody></table></form>';
	LARP_Util::viewEnd();
}

//-------------------------------------------------------------------------
// The Extras Bar Chart
//
function extra_bar()
{
	LARP_Util::viewStart();
	JToolbarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_REPORT_EXTRA_BAR_TITLE'), 'rentalot.png');

    self::make_filters('extra_bar','date, unit, basis');

    if ($this->model_result === true)
        {
        echo '<h4>'.JText::_('COM_RENTALOTPLUS_BOOKINGS').': '.$this->booking_count.'</h4>';
        $this->plotalot_chart();
        }
        
	LARP_Util::viewEnd();
}

//-------------------------------------------------------------------------
// The Daily Stats Chart
//
function stats_chart()
{
	LARP_Util::viewStart();
	JToolbarHelper::title(LARP_COMPONENT_NAME.': '.JText::_('COM_RENTALOTPLUS_REPORT_STATS_DAILY'), 'rentalot.png');
    
    self::make_filters('stats_chart','date, unit');
    echo '</form>';     // no pagination here

    if ($this->model_result === true)
        $this->plotalot_chart();
        
	LARP_Util::viewEnd();    
}

//-------------------------------------------------------------------------
// get the current filters and construct the html filter elements and input form
// - important to set task='' for the Go and Reset buttons because task is not reset after a download
// - this function starts the adminForm but does not close it because the pagination links need to be inside the form
//
function make_filters($function_name, $filters)
{
	$this->app              = JFactory::getApplication();
	$this->filter_order     = $this->app->getUserStateFromRequest('com_rentalotplus.report_filter_order', 'filter_order', 'month');
	$this->filter_order_Dir = $this->app->getUserStateFromRequest('com_rentalotplus.report_filter_order_Dir', 'filter_order_Dir', 'DESC');
	$filter_unit            = $this->app->getUserStateFromRequest('com_rentalotplus.report_unit','filter_unit',0,'int');
        
    if (strstr($filters,'date'))
        {
        $default_start     = date('Y-m-d', strtotime('-6 month'));
        $default_end       = date('Y-m-d', strtotime('+6 month'));
        $filter_start_date = $this->app->getUserStateFromRequest('com_rentalotplus.report_start_date','filter_start_date',$default_start,'STRING');
        $filter_end_date   = $this->app->getUserStateFromRequest('com_rentalotplus.report_end_date','filter_end_date',$default_end,'STRING');
        $start_date_html   = LARP_date_picker::make_calendar_field($filter_start_date, 'filter_start_date', 'BR');
        $end_date_html     = LARP_date_picker::make_calendar_field($filter_end_date, 'filter_end_date', 'BR');
        $date_filter_html  = JText::_('COM_RENTALOTPLUS_FROM').' '.$start_date_html.' '.JText::_('COM_RENTALOTPLUS_TO').' '.$end_date_html.
                             ' <button class="btn" onclick="this.form.task.value=\'\'; this.form.submit();">'.JText::_('COM_RENTALOTPLUS_GO').'</button>';
        }
    else
        {
        $default_end       = '0';        // for the reset Javascript
        $default_start     = '0';
        $date_filter_html  = '<input type="hidden" name="filter_start_date" id="filter_start_date" value="0" />'.
            '<input type="hidden" name="filter_end_date" id="filter_end_date" value="0" />';
        }
        
    if (strstr($filters,'state'))
        {
    	$filter_state           = $this->app->getUserStateFromRequest('com_rentalotplus.report_state','filter_state',STATE_ALL,'int');
    	$bookingStateFilterList = LARP_Util::bookingStateFilterList();
        $state_filter_html      = LARP_view::make_list('filter_state', $filter_state, $bookingStateFilterList, -4, 'onchange="submitform();"');
        }
    else
        $state_filter_html = '<input type="hidden" name="filter_state" id="filter_state" value="-1" />';
        
    if (count($this->unit_list) > 2)
        {
        $this->multiple_units = true;       // the system has more than one unit
		$this->unit_name = '';
        }
    else
        {
        $this->multiple_units = false;              // there is only one unit
		$this->unit_name = end($this->unit_list);	// get the unit name
        }

    if (strstr($filters,'unit') and ($this->multiple_units))
    	$unit_filter_html = LARP_view::make_list('filter_unit', $filter_unit, $this->unit_list, 0, 'onchange="submitform();"');
    else
        $unit_filter_html = $this->unit_name.' <input type="hidden" name="filter_unit" id="filter_unit" value="0" />';
        
    if (strstr($filters,'basis'))
        {
    	$filter_basis = $this->app->getUserStateFromRequest('com_rentalotplus.report_basis','filter_basis',0,'int');
    	$basis_array = array('0' => JText::_("COM_RENTALOTPLUS_NUMBER"),'1' => JText::_("COM_RENTALOTPLUS_AMOUNT").' ('.$this->base_currency_row->code.')');
        $basis_filter_html = LARP_view::make_list('filter_basis', $filter_basis, $basis_array, 0, 'onchange="submitform( );"');
        }
    else
        $basis_filter_html = '<input type="hidden" name="filter_basis" id="filter_basis" value="0" />';
        
	?>
	<form action="index.php" method="post" name="adminForm" id="adminForm">
	<input type="hidden" name="option" value="com_rentalotplus" />
	<input type="hidden" name="task" value="" />
	<input type="hidden" name="controller" value="report" />
	<input type="hidden" name="function" value="<?php echo $function_name;?>" />
	<input type="hidden" name="filter_order" value="<?php echo $this->filter_order; ?>" />
	<input type="hidden" name="filter_order_Dir" value="<?php echo $this->filter_order_Dir; ?>" />
    <?php
    
	echo "\n".'<div>&nbsp;<div style="float:left; font-weight:bold; color:#333;">';
    echo $date_filter_html;
	echo '</div>'; 
	echo "\n".'<div style="float:right">'; 
    echo $basis_filter_html.' '.$unit_filter_html.' '.$state_filter_html;
    echo ' <button class="btn" onclick="'."
            this.form.task.value='';
            document.getElementById('filter_start_date').value='".$default_start."';
            document.getElementById('filter_end_date').value='".$default_end."';
            document.getElementById('filter_unit').value='0';
            document.getElementById('filter_state').value='-1';
            document.getElementById('filter_basis').value='0';
            this.form.submit();".'">'.JText::_('JSEARCH_RESET').'</button>';
	echo '</div></div>';
    
	$this->bookingState = LARP_Util::bookingState();        
}

//-------------------------------------------------------------------------
// Load a Plotalot chart
//
function plotalot_chart($full_width=true)
{
    if (strpos($this->chart_data,'script type'))				// is it a script?
        {
        $document = JFactory::getDocument();
        $document->addScript("https://www.google.com/jsapi");	// load the Google jsapi
        $document->addCustomTag($this->chart_data);				// load the chart script
        if ($full_width)
            echo '<div id="chart_1"></div>';						// create an element for the chart to be drawn in
        else
    		echo '<div id="chart_1" style="display:inline-block; margin-right:25px; vertical-align:top;"></div>';
        self::plotalot_resize();
        }
    else
        echo $this->chart_data;

// Show the Plotalot logo

    $plotalot_logo = '<img src="'.LARP_ADMIN_ASSETS_URL.'plotalot.png" alt="" >';
	echo '<div style="clear:both; text-align:right; margin:10px;">'.JHtml::link(LARP_PLOTALOT_LINK, $plotalot_logo, 'target="_blank"').'</div>';
}

//-------------------------------------------------------------------------
// Add a script to resize the chart if the window resizes
//
static function plotalot_resize()
{
	$script = "\n".'<script type="text/javascript">';
	$script .= "\n"."window.addEventListener('resize', plotalot_resize);";
	$script .= "\n".'function plotalot_resize() {';
	$script .= "\n"."if (typeof window.plotalot_resize_function != 'undefined')";
	$script .= "\n".'{';
	$script .= "\n".'window.plotalot_resize_function = null;';
	$script .= "\n".'clearTimeout(window.plotalot_resize_function);';
	$script .= "\n".'}';
	$script .= "\n".'window.plotalot_resize_function = setTimeout(plotalot_resize_chart,250);';
	$script .= "\n".'}';
	$script .= "\n".'function plotalot_resize_chart() {';
	$script .= "\n"."if (typeof window.plotalot_chart_1_options != 'undefined') {";
	$script .= "\n"."  window.plotalot_chart_1_options.width = document.getElementById('chart_1').clientWidth;";
	$script .= "\n"."  window.plotalot_chart_1_options.height = document.getElementById('chart_1').clientHeight;";
	$script .= "\n"."  window.plotalot_chart_1.draw(window.plotalot_chart_1_data, window.plotalot_chart_1_options); }";
	$script .= "\n".'}';
	$script .= "\n</script>";
	$document = JFactory::getDocument();
	$document->addCustomTag($script);		
}

}