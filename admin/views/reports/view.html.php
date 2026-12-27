<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 13 June 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/date_pickers.php';

class RentalotplusViewReports extends HtmlView
{
//-------------------------------------------------------------------------------
// Show the report menu
//
function report_menu()
{
	LARP_admin::addSubMenu('report');
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_REPORTS'), 'lad.png');
	LARP_admin::viewStart();
	$report_table = array(
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=financial_report',
			'name' => 'COM_RENTALOTPLUS_REPORT_FINANCE',
			'desc' => 'COM_RENTALOTPLUS_REPORT_FINANCE_DESC',
			'icon' => '<span class="icon-list lad-menu-icon"></span>'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=financial_bar',
			'name' => 'COM_RENTALOTPLUS_REPORT_FINANCE_BAR_TITLE',
			'desc' => 'COM_RENTALOTPLUS_REPORT_FINANCE_BAR_DESC',
			'icon' => '<span class="icon-bars lad-menu-icon"></span>'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=payments_due',
			'name' => 'COM_RENTALOTPLUS_REPORT_PAYMENTS_DUE',
			'desc' => 'COM_RENTALOTPLUS_REPORT_PAYMENTS_DUE_DESC',
			'icon' => '<span class="icon-list lad-menu-icon"></span>'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=schedule_report',
			'name' => 'COM_RENTALOTPLUS_REPORT_SCHEDULE',
			'desc' => 'COM_RENTALOTPLUS_REPORT_SCHEDULE_DESC',
			'icon' => '<span class="icon-list lad-menu-icon"></span>'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=booking_timeline',
			'name' => 'COM_RENTALOTPLUS_REPORT_CALENDAR',
			'desc' => 'COM_RENTALOTPLUS_REPORT_CALENDAR_DESC',
			'icon' => '<span class="icon-calendar lad-menu-icon"></span>'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=leadsource_pie',
			'name' => 'COM_RENTALOTPLUS_REPORT_LEADSOURCE_PIE_TITLE',
			'desc' => 'COM_RENTALOTPLUS_REPORT_LEADSOURCE_PIE_DESC',
			'icon' => '<span class="icon-pie lad-menu-icon"></span>'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=leadsource_report',
			'name' => 'COM_RENTALOTPLUS_REPORT_LEADSOURCE',
			'desc' => 'COM_RENTALOTPLUS_REPORT_LEADSOURCE_DESC',
			'icon' => '<span class="icon-list lad-menu-icon"></span>'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=extra_bar',
			'name' => 'COM_RENTALOTPLUS_REPORT_EXTRA_BAR_TITLE',
			'desc' => 'COM_RENTALOTPLUS_REPORT_EXTRA_BAR_DESC',
			'icon' => '<span class="icon-bars lad-menu-icon"></span>'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=housekeeping',
			'name' => 'COM_RENTALOTPLUS_REPORT_HOUSEKEEPING',
			'desc' => 'COM_RENTALOTPLUS_REPORT_HOUSEKEEPING_DESC',
			'icon' => '<span class="icon-list lad-menu-icon"></span>'),
		array(
			'link' => LARP_COMPONENT_LINK.'&controller=report&function=stats_chart',
			'name' => 'COM_RENTALOTPLUS_REPORT_STATS_DAILY',
			'desc' => 'COM_RENTALOTPLUS_REPORT_STATS_DAILY_DESC',
			'icon' => '<span class="icon-chart lad-menu-icon"></span>'));
    
// show the list of reports

    ?>
    <form method="post" name="adminForm" id="adminForm">
    <input type="hidden" name="option" value="<?php echo LARP_COMPONENT ?>">
    <input type="hidden" name="task" value="">
    <input type="hidden" name="controller" value="report">
    <table class="table table-striped"><tbody>
	<?php
	foreach ($report_table as $report)
		{
		echo '<tr><td style="text-align:center">'.$report['icon'].'</td>';
        echo '<td>'.HTMLHelper::link($report['link'], Text::_($report['name'])).'</td>';
        echo '<td>'.Text::_($report['desc']).'</td></tr>';
		}
	echo '</tbody></table></form><p></p>';
	LARP_admin::viewEnd();
}
//-------------------------------------------------------------------------
// The housekeeping report: bookings with the number of people and the quantities of the extras that are marked "show in report",
// for example as an overview for the cleaning team. Without guest details it can be passed on as it is.
//
// The table is made to be copied into an e-mail or a spreadsheet: it has inline styles only, and a click on a cell
// colors it (new / changed, cancelled, none); a click on the booking reference colors the whole row.
// The colors are not saved. Cancelled bookings start in red.
//
function housekeeping()
{
    LARP_admin::viewStart();
    ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_REPORT_HOUSEKEEPING'), 'rentalot.png');
    ToolbarHelper::cancel();
    self::make_filters('housekeeping','date,unit,guest,notes');
    if ($this->model_result === false)
        {
    	LARP_admin::viewEnd();
        return;
        }

    $show_guest = (LARP_admin::getPersistentFilterState('report_filter_guest', 1, 'int') == 1);
    $show_notes = (LARP_admin::getPersistentFilterState('report_filter_notes', 0, 'int') > 0);
    $extras = is_array($this->extras_columns) ? $this->extras_columns : array();

    if (empty($extras))
        echo '<div class="alert alert-info">'.Text::_('COM_RENTALOTPLUS_REPORT_HK_NO_EXTRAS').'</div>';

    $cell = 'border:1px solid #000;padding:3px 8px;white-space:nowrap;';
    $head = $cell.'text-align:center;font-weight:bold;';
    $colour_new = '#66FFFF';
    $colour_cancelled = '#FF0000';

// the legend

    echo '<table style="border-collapse:collapse;font-family:Arial,sans-serif;font-size:13px;margin-bottom:6px;"><tr>';
    echo '<td style="padding:3px 8px;">'.Text::_('COM_RENTALOTPLUS_REPORT_HK_LEGEND').':</td>';
    echo '<td style="border:1px solid #000;padding:3px 8px;background-color:'.$colour_new.';">'.Text::_('COM_RENTALOTPLUS_REPORT_HK_LEGEND_NEW').'</td>';
    echo '<td style="border:1px solid #000;padding:3px 8px;background-color:'.$colour_cancelled.';">'.Text::_('COM_RENTALOTPLUS_REPORT_HK_LEGEND_CANCELLED').'</td>';
    echo '</tr></table>';

// the table

    echo '<table id="rp-hk-table" style="border-collapse:collapse;font-family:Arial,sans-serif;font-size:13px;"><thead><tr>';
    echo '<th style="'.$head.'">'.Text::_('COM_RENTALOTPLUS_BOOKING_REF').'</th>';
    echo '<th style="'.$head.'">'.Text::_('COM_RENTALOTPLUS_REPORT_HK_PERIOD').'</th>';
    echo '<th style="'.$head.'">'.Text::_('COM_RENTALOTPLUS_NIGHTS').'</th>';
    if ($show_guest)
        {
        echo '<th style="'.$head.'">'.Text::_('COM_RENTALOTPLUS_NAME').'</th>';
        echo '<th style="'.$head.'">'.Text::_('COM_RENTALOTPLUS_MOBILE_PHONE').'</th>';
        }
    echo '<th style="'.$head.'">'.Text::_('COM_RENTALOTPLUS_PEOPLE').'</th>';
    foreach ($extras as $extra)
        echo '<th style="'.$head.'">'.LARP_Util::h($extra->extra_name).'</th>';
    if ($show_notes)
        echo '<th style="'.$head.'">'.Text::_('COM_RENTALOTPLUS_BOOKING_NOTES').'</th>';
    echo '</tr></thead><tbody>';

    foreach ($this->list_data as $row)
        {
        $cancelled = ($row->state == STATE_INACTIVE);
        $colour = $cancelled ? 'background-color:'.$colour_cancelled.';' : '';
        $state = $cancelled ? 'r' : '';
        $reference = ($row->booking_ref !== '' && $row->booking_ref !== null) ? $row->booking_ref : $row->id;
        $centre = '<td data-rp-color="'.$state.'" style="'.$cell.'text-align:center;'.$colour.'">';
        echo '<tr>';
        echo '<td class="rp-hk-ref" data-rp-color="'.$state.'" style="'.$cell.'text-align:center;cursor:pointer;'.$colour.'">'.LARP_Util::h($reference).'</td>';
        echo $centre.LARP_Util::h($row->dates).'</td>';
        echo $centre.(int) $row->num_periods.'</td>';
        if ($show_guest)
            {
            echo '<td data-rp-color="'.$state.'" style="'.$cell.$colour.'">'.LARP_Util::h($row->surname).'</td>';
            echo '<td data-rp-color="'.$state.'" style="'.$cell.$colour.'">'.LARP_Util::h($row->phone_mobile).'</td>';
            }
        echo $centre.($row->num_people > 0 ? (int) $row->num_people : '').'</td>';
        foreach ($extras as $extra)
            {
            $quantity = isset($row->extra_quantity[(int) $extra->id]) ? (int) $row->extra_quantity[(int) $extra->id] : 0;
            if ($quantity <= 0)
                $value = '';
            elseif ($extra->report_mode == 2)
                $value = 'X';
            else
                $value = $quantity;
            echo $centre.$value.'</td>';
            }
        if ($show_notes)
            echo '<td data-rp-color="'.$state.'" style="padding:3px 8px;border:1px solid #000;'.$colour.'">'.LARP_Util::h($row->notes).'</td>';
        echo "</tr>\n";
        }
    echo '</tbody></table>';

    echo '<p class="text-muted" style="margin-top:8px;">'.Text::_('COM_RENTALOTPLUS_REPORT_HK_HINT').'</p>';
    echo $this->pagination->getListFooter();

// a click on the booking reference colors the row, a click on another cell colors that cell: none > new > cancelled > none

    $js = <<<'JS'
(function () {
    // The script may run in the page head, before the table exists, so the click is handled on the document.
    if (window.rpHousekeepingColours) { return; }
    window.rpHousekeepingColours = true;
    var COLORS = {'': '', 'c': '#66FFFF', 'r': '#FF0000'};
    var NEXT = {'': 'c', 'c': 'r', 'r': ''};
    function paint(cell, state) {
        cell.setAttribute('data-rp-color', state);
        cell.style.backgroundColor = COLORS[state];
    }
    document.addEventListener('click', function (event) {
        var table = document.getElementById('rp-hk-table');
        if (!table) { return; }
        if (window.getSelection && String(window.getSelection()).length > 0) { return; }   // text is selected for copying
        var cell = event.target.closest ? event.target.closest('td') : null;
        if (!cell || !table.contains(cell)) { return; }
        var state = NEXT[cell.getAttribute('data-rp-color') || ''];
        if (cell.classList.contains('rp-hk-ref')) {
            var cells = cell.parentNode.querySelectorAll('td');
            for (var i = 0; i < cells.length; i++) { paint(cells[i], state); }
        } else {
            paint(cell, state);
        }
    });
})();
JS;
    Factory::getApplication()->getDocument()->getWebAssetManager()->addInlineScript($js);
    LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------
// The financial report
//
function financial_report()
{
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_REPORT_FINANCE'), 'lad.png');
	ToolbarHelper::custom('financial_export', 'download.png', 'download.png', 'COM_RENTALOTPLUS_EXPORT', false);
	ToolbarHelper::cancel();
    self::make_filters('financial_report','date,unit');
    if ($this->model_result === false)
        {
    	LARP_admin::viewEnd();
        return;
        }
    ?>	
	<div class="lad-scroll-container">
	<table class="table table-striped lad-report-table">
	<thead>
	<tr>
		<th><?php echo Text::_('COM_RENTALOTPLUS_ARRIVAL');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_DEPARTURE');?></th>
		<th><?php echo ucfirst(Text::_('COM_RENTALOTPLUS_NIGHTS'));?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_STATE');?></th>
		<?php
		if ($this->multiple_units)
			echo '<th>'.Text::_('COM_RENTALOTPLUS_UNIT').'</th>';
		?>
		<th><?php echo Text::_('COM_RENTALOTPLUS_NAME');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_CUR_RATE');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_BASE');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_DISCOUNT');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_EXTRAS');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_DEPOSIT');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_TOTAL');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_RECEIVED');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_RETURNED');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_DUE_IN');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_DUE_OUT');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_PROFIT');?></th>
	</tr>
	</thead>
	<?php
	$n = count($this->list_data);	
	$sum_total_nights = 0;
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
	echo '<tbody>';
	for ($i=0; $i < $n; $i++) 
		{
		$row = $this->list_data[$i];
		$rate = $row->currency_rate;
		if (empty($rate))				// shouldn't happen but just in case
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
		$refund_due = 0;
		$refunded = 0;
		if ($row->deposit_returned)
			$refunded = $bc_deposit_return_amount;
		else
			$refund_due = $bc_deposit_return_amount;
		$nights = LARP_Util::number_of_nights($row->date_to, $row->date_from);
		$sum_total_nights   += $nights;
		$sum_base_price		+= $bc_base_price;
		$sum_discount		+= $bc_discount;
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
		echo '<td>'.$row->date_from.'</td>';
		echo '<td>'.$row->date_to.'</td>';
		echo '<td>'.$nights.'</td>';
		echo '<td>'.$state.'</td>';
		if ($this->multiple_units)
			echo '<td>'.$row->unit_name.'</td>';
		$name = LARP_Util::full_name($row->salutation, $row->forenames, $row->surname);
		echo '<td>'.$name.'</td>';
		echo '<td>'.$currency.'</td>';
		echo '<td>'.LARP_Util::format_money($base_price, $this->base_currency_row->currency_format).'</td>';
		echo '<td>'.LARP_Util::format_money($discount, $this->base_currency_row->currency_format).'</td>';
		echo '<td>'.LARP_Util::format_money($extras, $this->base_currency_row->currency_format).'</td>';
		echo '<td>'.LARP_Util::format_money($deposit, $this->base_currency_row->currency_format).'</td>';
		echo '<td>'.LARP_Util::format_money($total_cost, $this->base_currency_row->currency_format).'</td>';
		echo '<td>'.LARP_Util::format_money($paid_total, $this->base_currency_row->currency_format).'</td>';
		echo '<td>'.LARP_Util::format_money($refunded, $this->base_currency_row->currency_format).'</td>';
		echo '<td>'.LARP_Util::format_money($due_total, $this->base_currency_row->currency_format).'</td>';
		echo '<td>'.LARP_Util::format_money($refund_due, $this->base_currency_row->currency_format).'</td>';
		echo '<td>'.LARP_Util::format_money($profit, $this->base_currency_row->currency_format).'</td>';
		echo "</tr>";
		}
	echo '</tbody>';
	$sum_base_price = number_format($sum_base_price,2);
	$sum_discount   = number_format($sum_discount,2);
	$sum_extras     = number_format($sum_extras,2);
	$sum_deposit    = number_format($sum_deposit,2);
	$sum_total_cost = number_format($sum_total_cost,2);
	$sum_paid_total = number_format($sum_paid_total,2);
	$sum_due_total  = number_format($sum_due_total,2);
	$sum_refund     = number_format($sum_refund,2);
	$sum_profit     = number_format($sum_profit,2);
	$sum_refunded   = number_format($sum_refunded,2);
	echo '<tfoot>';
	echo '<tr class="lad-totals"><td></td><td></td><td>'.$sum_total_nights.'</td><td></td>';
	if ($this->multiple_units)
		echo '<td></td>';
	echo '<td></td><td></td>';
	echo '<td>'.LARP_Util::format_money($sum_base_price, $this->base_currency_row->currency_format).'</td>';
	echo '<td>'.LARP_Util::format_money($sum_discount, $this->base_currency_row->currency_format).'</td>';
	echo '<td>'.LARP_Util::format_money($sum_extras, $this->base_currency_row->currency_format).'</td>';
	echo '<td>'.LARP_Util::format_money($sum_deposit, $this->base_currency_row->currency_format).'</td>';
	echo '<td>'.LARP_Util::format_money($sum_total_cost, $this->base_currency_row->currency_format).'</td>';
	echo '<td>'.LARP_Util::format_money($sum_paid_total, $this->base_currency_row->currency_format).'</td>';
	echo '<td>'.LARP_Util::format_money($sum_refunded, $this->base_currency_row->currency_format).'</td>';
	echo '<td>'.LARP_Util::format_money($sum_due_total, $this->base_currency_row->currency_format).'</td>';
	echo '<td>'.LARP_Util::format_money($sum_refund, $this->base_currency_row->currency_format).'</td>';
	echo '<td>'.LARP_Util::format_money($sum_profit, $this->base_currency_row->currency_format).'</td>';
    echo '</tr>';
	echo '<tr><td colspan="20" style="text-align:right">'.Text::sprintf('COM_RENTALOTPLUS_REPORT_FINANCE_COMMENT',$this->base_currency_row->code).'</td></tr>';
    echo '<tr><td colspan="16">'.$this->pagination->getListFooter().'</td></tr>';
    echo '</tfoot>';
	echo '</table></div></form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------
// The financial bar chart
//
function financial_bar()
{
	LARP_admin::addSubMenu('report');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_REPORT_FINANCE_BAR_TITLE'), 'lad.png');
	ToolbarHelper::cancel();
    self::make_filters('financial_bar','date,unit');
    echo '</form>';     // no pagination here
    if ($this->model_result === true)
        {
        echo '<h4>'.$this->base_currency_row->name.'</h4>';
        $this->plotalot_chart();
        }
    LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------
// The Payments Due report
//
function payments_due()
{
	LARP_admin::addSubMenu('report');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_REPORT_PAYMENTS_DUE'), 'lad.png');
	ToolbarHelper::cancel();
    self::make_filters('payments_due','unit');
    if ($this->model_result === false)
        {
    	LARP_admin::viewEnd();
        return;
        }
    ?>
	<div class="lad-scroll-container">
	<table class="table table-striped lad-report-table">
	<thead>
	<tr>
		<th><?php echo Text::_('COM_RENTALOTPLUS_DUE_DATE');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_PAYMENT_DUE');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_CUR_RATE');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_NAME');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_ARRIVAL');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_STATE');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_BOOKING');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_UNIT');?></th>
	</tr>
	</thead>
	<tbody>
	<?php
    $this->bookingState = LARP_admin::bookingState(true);
    $n = count($this->list_data);
	$date_today = date('Y-m-d');
	for ($i=0; $i < $n; $i++) 
		{
		$row = $this->list_data[$i];
		$state = $this->bookingState[$row->state];
		$rate = $row->currency_rate;
		if (empty($rate))
			$rate =1;
		if (strcmp($row->currency,$this->base_currency_row->code) == 0)
			$currency = $row->currency;
		else
			$currency = $row->currency.'/'.$row->currency_rate;	
		$amount = $row->amount / $rate;
		$amount = number_format($amount,2);
		if ($row->payment_due < $date_today)
			$payment_due_date = '<span style="color:red">'.$payment_due_date = $row->payment_due.'</span>';
		else
			$payment_due_date = $row->payment_due;
		echo '<tr>';
        echo '<td>'.$payment_due_date.'</td>';
        echo '<td>'.$amount.'</td>';
        echo '<td>'.$currency.'</td>';
        $name = LARP_Util::full_name($row->salutation, $row->forenames, $row->surname);
        echo '<td>'.$name.'</td>';
        echo '<td>'.$row->date_from.'</td>';
        echo '<td>'.$state.'</td>';		
        $link = LARP_COMPONENT_LINK.'&task=edit&controller=booking&cid[]='.$row->id;
        echo '<td>'.HTMLHelper::link($link, Text::_('COM_RENTALOTPLUS_BOOKING')).'</td>';
        echo '<td>'.$row->unit_name.'</td>';
		echo "</tr>";
		}
	echo '</tbody>';
	echo '<tfoot><tr class="lad-totals">';
    if ($this->total_data > 0)
        {
        echo '<td></td>';
        echo '<td>'.LARP_Util::format_money($this->total_data, $this->base_currency_row->currency_format).'</td>';
        echo '<td colspan="6">'.Text::sprintf('COM_RENTALOTPLUS_REPORT_FINANCE_COMMENT',$this->base_currency_row->code).'</td>';
        echo '</tr>';
        }
    echo '<tr><td colspan="10">'.$this->pagination->getListFooter().'</td></tr>';
    echo '</tfoot>';
	echo '</table></div></form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------
// Schedule report
//
function schedule_report()
{
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_REPORT_SCHEDULE'), 'lad.png');
	ToolbarHelper::custom('schedule_export', 'download.png', 'export', 'COM_RENTALOTPLUS_EXPORT', false);
	ToolbarHelper::cancel();
	HTMLHelper::_('bootstrap.tooltip', 'span.hasTooltip', ['trigger' => 'hover focus']);
    self::make_filters('schedule_report', 'date, unit');
    echo '</form>';     // no pagination here
    if ($this->model_result === false)
        {
    	LARP_admin::viewEnd();
        return;
        }
    ?>
	<div class="lad-scroll-container">
	<table class="table table-striped lad-report-table">
	<thead><tr>
		<th></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_DATES');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_STATE');?></th>
		<?php if ($this->multiple_units)
			echo '<th>'.Text::_('COM_RENTALOTPLUS_UNIT').'</th>';
		?>
		<th><?php echo Text::_('COM_RENTALOTPLUS_NAME');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_BOOKING_NOTES');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_EXTRAS');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_CHECKOUT_DETAILS');?></th>
	</tr></thead>
	<tbody>
	<?php
	foreach ($this->list_data as $row) 
		{
		$state = $this->bookingState[$row->state];
		$details = str_replace("\r\n","; ",$row->comments);
		$details = trim($details,'; ');
		if (!empty($details))
			$details = '<br>'.$details;
		$extras = $row->extras_details;
		$extras = trim($extras,'; ');
		$checkout = str_replace("\r\n","; ",$row->checkout_details);
		$checkout = trim($checkout,'; ');
        $people = $row->num_adults.' '.Text::plural('COM_RENTALOTPLUS_ADULTS', $row->num_adults);
		if (!empty($row->num_children))
			$people .= ', '.$row->num_children.' '.Text::plural('COM_RENTALOTPLUS_CHILDREN', $row->num_children);
		if (!empty($row->num_babies))
			$people .= ', '.$row->num_babies.' '.Text::plural('COM_RENTALOTPLUS_BABIES', $row->num_babies);
		$phone_mobile = '';
		if (!empty($row->phone_mobile))
			$phone_mobile = '<br>('.$row->phone_mobile.')';			
		if ($row->flag == 1)  // same day turnaround
			$rapid_flag = '<span class="icon-clock hasTooltip" style="font-size:20px;color:red" title="'.Text::_('COM_RENTALOTPLUS_SAME_DAY_TURNAROUND').'"></span>';
		else
			$rapid_flag = '';
		echo '<tr>';
		echo '<td style="text-align:center">'.$rapid_flag.'</td>';
		echo '<td>'.$row->date_from.' -> <br>'.$row->date_to.'</td>';
		echo '<td>'.$state.'</td>';
		if ($this->multiple_units)
			echo '<td>'.$row->unit_name.'</td>';
		$name = LARP_Util::full_name($row->salutation, $row->forenames, $row->surname);
		echo '<td>'.$name.$phone_mobile.'</td><td>'.$people.$details.'</td><td>'.$extras.'</td><td>'.$checkout.'</td>';
		echo '</tr>';
		}
	echo '</tbody>';
	echo '</table></div>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------
// The booking timeline chart
//
function booking_timeline()
{
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_REPORT_CALENDAR'), 'lad.png');
	ToolbarHelper::cancel();
    self::make_filters('booking_timeline','date, unit, enq');
    echo '</form>';     // no pagination here
    if ($this->model_result === true)
        $this->plotalot_chart();
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------
// The Lead Source Pie Chart
//
function leadsource_pie()
{
	LARP_admin::addSubMenu('report');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_REPORT_LEADSOURCE_PIE_TITLE'), 'lad.png');
	ToolbarHelper::cancel();
self::make_filters('leadsource_pie','date, unit, basis, enq');
    echo '</form>';     // no pagination here
    if ($this->model_result === false)
		{
	   	LARP_admin::viewEnd();
		return;
		}

// Show the list data

    echo '<div style="display:inline-block; margin-right:25px; vertical-align:top;">';
	echo '<table class="table table-striped table-bordered table-condensed width-auto">';
	echo '<thead><tr>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_LEADSOURCE').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_NUMBER').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_AMOUNT').'</th>';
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

    $this->plotalot_chart(false);
   	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------
// The Full Lead Source Report
//
function leadsource_report()
{
	LARP_admin::addSubMenu('report');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_REPORT_LEADSOURCE'), 'lad.png');
	ToolbarHelper::cancel();
self::make_filters('leadsource_report', 'date, unit, enq');
    if ($this->model_result === false)
        {
    	LARP_admin::viewEnd();
        return;
        }
	$base_currency_symbol = $this->base_currency_row->symbol;
    ?>	
	<div class="lad-scroll-container">
	<table class="table table-striped lad-report-table">
	<thead>
	<tr>
		<th><?php echo Text::_('COM_RENTALOTPLUS_LEADSOURCE');?></th>
		<?php
		if ($this->multiple_units)
			echo '<th>'.Text::_('COM_RENTALOTPLUS_UNIT').'</th>';
		?>
		<th><?php echo Text::_('COM_RENTALOTPLUS_DATE_BOOKED');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_ARRIVAL');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_DEPARTURE');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_PERIODS');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_STATE');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_NAME');?></th>
		<th><?php echo Text::_('COM_RENTALOTPLUS_BASE_PRICE');?></th>
	</tr>
	</thead>	
	<?php
	echo "<tbody>";
	$n = count($this->list_data);
	for ($i=0; $i < $n; $i++) 
		{
		$row = $this->list_data[$i];
		$state = $this->bookingState[$row->state];
		echo '<tr>';
		echo "<td>$row->lead_source</td>";
		if ($this->multiple_units)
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
	echo '</tbody>';

// Summary totals for each lead source
	
	echo '<tfoot>';
	echo '<tr style="font-weight:bold;" >';
	echo '<td>'.Text::_('COM_RENTALOTPLUS_TOTALS').'</td>';
	echo '<td>'.Text::_('COM_RENTALOTPLUS_NUMBER').'</td>';
	echo '<td>'.Text::_('COM_RENTALOTPLUS_AMOUNT').'</td>';
	echo '<td colspan="6"></td>';
	echo '</tr>';
	$n = count($this->total_data);
	$total_number = 0;
	$total_amount = 0;
	for ($i=0; $i < $n; $i++) 
		{
		$total = $this->total_data[$i];
		echo '<tr>';
		echo '<td>'.$total->lead_source.'</td>';
		echo '<td>'.number_format($total->count).'</td>';
		echo '<td>'.$base_currency_symbol.' '.number_format($total->amount,2).'</td>';
		echo '<td colspan="6"></td>';
		echo '</tr>';
		$total_number += $total->count;
		$total_amount += $total->amount;
		}
	
// The total totals row

	echo '<tr class="lad-totals">';
	echo '<td>'.Text::_('COM_RENTALOTPLUS_TOTAL').'</td>';
	echo '<td>'.number_format($total_number).'</td>';
	echo '<td>'.$base_currency_symbol.' '.number_format($total_amount,2).'</td>';
	echo '<td colspan="6"></td>';
	echo '</tr>';

// Pagination footer

	echo '<tr><td colspan="10">'.$this->pagination->getListFooter().'</td></tr></tfoot>';
	echo '</table></div></form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------
// The Extras Bar Chart
//
function extra_bar()
{
	LARP_admin::addSubMenu('report');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_REPORT_EXTRA_BAR_TITLE'), 'lad.png');
	ToolbarHelper::cancel();
self::make_filters('extra_bar','date, unit, basis, enq');
    if ($this->model_result === true)
        {
        echo '<h4>'.Text::_('COM_RENTALOTPLUS_BOOKINGS').': '.$this->booking_count.'</h4>';
        $this->plotalot_chart();
        }
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------
// The Daily Stats Chart
//
function stats_chart()
{
	LARP_admin::addSubMenu('report');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_REPORT_STATS_DAILY'), 'lad.png');
	ToolbarHelper::cancel();    
    self::make_filters('stats_chart','date, unit');
    echo '</form>';     // no pagination here
    if ($this->model_result === true)
        $this->plotalot_chart();
	LARP_admin::viewEnd();    
}

//-------------------------------------------------------------------------
// get the current filters and construct the html filter elements and input form
// - important to set task='' for the Go and Reset buttons because task is not reset after a download
// - this function starts the adminForm but does not close it because the pagination links need to be inside the form
//
function make_filters($function_name, $filters)
{
	$filter_unit = LARP_admin::getPersistentFilterState('report_filter_unit',0,'int');
    if (strstr($filters,'date'))
        {
        $default_start     = date('Y-m-d', strtotime('-6 month'));
        $default_start     = LARP_Util::format_date($default_start, $this->config_data->admin_date_format_input);
        $default_end       = date('Y-m-d', strtotime('+6 month'));
        $default_end       = LARP_Util::format_date($default_end, $this->config_data->admin_date_format_input);
    	$filter_start_date = LARP_admin::getPersistentFilterState('report_start_date',$default_start,'string');
    	$filter_end_date   = LARP_admin::getPersistentFilterState('report_end_date',$default_end,'string');
        $start_date_html   = LARP_date_picker::make_calendar_field($filter_start_date, 'report_start_date', $this->config_data->admin_date_format_input);
        $end_date_html     = LARP_date_picker::make_calendar_field($filter_end_date, 'report_end_date', $this->config_data->admin_date_format_input);
        $date_filter_html  = '<label>'.Text::_('COM_RENTALOTPLUS_FROM').'</label> '.$start_date_html.' <label>'.Text::_('COM_RENTALOTPLUS_TO').'</label> '.$end_date_html.
                             ' <button class="btn btn-primary ladj-click-submit">'.Text::_('COM_RENTALOTPLUS_GO').'</button>';
        }
	else
		{
		$date_filter_html = '<input type="hidden" name="report_start_date" value="">';
		$date_filter_html .= '<input type="hidden" name="report_end_date" value="">';
		$default_start = '';
		$default_end = '';
		}

    if ((count($this->unit_list) > 2) && ($filter_unit == 0))
        $this->multiple_units = true;		// there is only one unit, or a single unit is selected
    else
        $this->multiple_units = false;
    if (strstr($filters,'unit') && (count($this->unit_list) > 2))
    	$unit_filter_html = LARP_admin::make_list('report_filter_unit', $filter_unit, $this->unit_list, 'ladj-change-submit');
	else
		$unit_filter_html = '<input type="hidden" name="report_filter_unit" value="">';
    if (strstr($filters,'basis'))
        {
    	$filter_basis = LARP_admin::getPersistentFilterState('report_basis',0,'int');
    	$basis_array = array('0' => Text::_("COM_RENTALOTPLUS_NUMBER"),'1' => Text::_("COM_RENTALOTPLUS_AMOUNT").' ('.$this->base_currency_row->code.')');
        $basis_filter_html = LARP_admin::make_list('report_basis', $filter_basis, $basis_array, 'ladj-change-submit');
        }
	else
		$basis_filter_html = '';
    if (strstr($filters,'enq'))
        {
$enq_name = ($function_name == 'booking_timeline') ? 'report_filter_enq_timeline' : 'report_filter_enq';
    	$enq_default = ($function_name == 'booking_timeline') ? 0 : 2;
    	$filter_enq = LARP_admin::getPersistentFilterState($enq_name, $enq_default, 'int');
    	$enq_array = array('0' => Text::_('COM_RENTALOTPLUS_BOOKINGS'), '1' => Text::_('COM_RENTALOTPLUS_ENQUIRIES'), '2' => Text::_('COM_RENTALOTPLUS_REPORT_ALL_STATES'));
        $enq_filter_html = LARP_admin::make_list($enq_name, $filter_enq, $enq_array, 'ladj-change-submit');
        }
	else
		$enq_filter_html = '';
    if (strstr($filters,'guest'))
        {
    	$filter_guest = LARP_admin::getPersistentFilterState('report_filter_guest',1,'int');
    	$guest_array = array('1' => Text::_('COM_RENTALOTPLUS_REPORT_WITH_GUEST'), '0' => Text::_('COM_RENTALOTPLUS_REPORT_WITHOUT_GUEST'));
        $guest_filter_html = LARP_admin::make_list('report_filter_guest', $filter_guest, $guest_array, 'ladj-change-submit');
        }
	else
		$guest_filter_html = '';
    if (strstr($filters,'notes'))
        {
    	$filter_notes = LARP_admin::getPersistentFilterState('report_filter_notes',0,'int');
$notes_array = array('0' => Text::_('COM_RENTALOTPLUS_REPORT_NOTES_NONE'), '1' => Text::_('COM_RENTALOTPLUS_BOOKING_NOTES'));
    	for ($i = 1; $i <= 5; $i++)						// the text fields with the names that are set under Configuration > User defined fields
    		{
    		$prompt = trim((string) LARP_Util::get_config_value('udf_prompt'.$i));
    		$notes_array[(string) ($i + 1)] = ($prompt !== '') ? $prompt : Text::_('COM_RENTALOTPLUS_TEXT_FIELD').' '.$i;
    		}
        $notes_filter_html = LARP_admin::make_list('report_filter_notes', $filter_notes, $notes_array, 'ladj-change-submit');
        }
	else
		$notes_filter_html = '';
	?>
	<form method="post" name="adminForm" id="adminForm" class="lad-filterform ladj-reset-task">
	<input type="hidden" name="option" value="com_rentalotplus">
	<input type="hidden" name="task" id="task" value="">
	<input type="hidden" name="controller" value="report">
	<input type="hidden" name="function" value="<?php echo $function_name;?>">
    <?php
	echo '<div>&nbsp;<div class="lad-filterform-left">';
    echo $date_filter_html.'</div>'; 
	echo '<div class="lad-filterform-right">';
echo $guest_filter_html.' '.$notes_filter_html.' '.$enq_filter_html.' '.$basis_filter_html.' '.$unit_filter_html;
    echo ' <button type="button" class="btn btn-primary ladj-click-submit" data-task="reset_search">'.Text::_('JSEARCH_RESET').'</button>';
	echo '</div></div><br>';
	$this->bookingState = LARP_admin::bookingState(true);        
}

//-------------------------------------------------------------------------
// Load a Plotalot chart
//
function plotalot_chart($full_width=true)
{
    if (strpos($this->chart_data,'script type'))				// is it a script?
        {
        $document = Factory::getDocument();
        $document->addScript("https://www.gstatic.com/charts/loader.js");
        $document->addCustomTag($this->chart_data);				// load the chart script
        if ($full_width)
            echo '<div id="chart_1"></div>';						// create an element for the chart to be drawn in
        else
    		echo '<div id="chart_1" style="display:inline-block; margin-right:25px; vertical-align:top;"></div>';
		$document->addScript(LARP_ADMIN_ASSETS_URL.'plot_resize.js');
        }
    else
        echo $this->chart_data;
}

}
