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
use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Toolbar\ToolbarHelper;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/date_pickers.php';

class RentalotplusViewBooking extends HtmlView
{

//-------------------------------------------------------------------------------
// Show the list of bookings
//
function display($tpl = NULL)
{
	LARP_admin::addSubMenu('booking');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_BOOKINGS'), 'lad.png');
	ToolbarHelper::addNew();
ToolbarHelper::editList();
	ToolbarHelper::custom('addFromBooking', 'copy.png', 'copy.png', LARP_Util::text('COM_RENTALOTPLUS_COPY_BOOKING', 'Copy as new booking'), true);
	$numrows = count($this->booking_list);
	if ($numrows > 0)
		ToolbarHelper::custom('export_book', 'download.png', 'download.png', 'COM_RENTALOTPLUS_EXPORT', false);
	ToolbarHelper::deleteList();
	HTMLHelper::_('bootstrap.popover', 'span.hasPopover', ['trigger' => 'hover focus']);
	HTMLHelper::_('bootstrap.tooltip', 'span.hasTooltip', ['trigger' => 'hover focus']);

// get the filter states and make the filter lists

	$app = Factory::getApplication();
    $one_month_ago   = date('Y-m-d', strtotime('-1 month'));
    $one_month_ago   = LARP_Util::format_date($one_month_ago, $this->config_data->admin_date_format_input);
    $one_year_future = date('Y-m-d', strtotime('+1 year'));
    $one_year_future = LARP_Util::format_date($one_year_future, $this->config_data->admin_date_format_input);
	$filter_b_state    = LARP_admin::getPersistentFilterState('booking_filter_b_state',STATE_ALL,'int');
	$filter_unit       = LARP_admin::getPersistentFilterState('booking_filter_unit',0,'int');
    $filter_start_date = LARP_admin::getPersistentFilterState('booking_filter_start_date',$one_month_ago,'string');
    $filter_end_date   = LARP_admin::getPersistentFilterState('booking_filter_end_date',$one_year_future,'string');
	$search = $app->getUserStateFromRequest(LARP_COMPONENT.'.search','search','','string');
	$bookingStateFilterList = LARP_admin::bookingStateFilterList();
	$state_filter_html = LARP_admin::make_list('booking_filter_b_state', $filter_b_state, $bookingStateFilterList, 'ladj-change-submit');
	$start_date_html   = LARP_date_picker::make_calendar_field($filter_start_date, 'booking_filter_start_date', $this->config_data->admin_date_format_input, '', null, 'arrival');
    $end_date_html     = LARP_date_picker::make_calendar_field($filter_end_date, 'booking_filter_end_date', $this->config_data->admin_date_format_input, '', null, 'departure');
	//$start_date_html   = LARP_date_picker::make_calendar_field($filter_start_date, 'booking_filter_start_date', $this->config_data->admin_date_format_input);
	//$end_date_html     = LARP_date_picker::make_calendar_field($filter_end_date, 'booking_filter_end_date', $this->config_data->admin_date_format_input);
	$unit_filter_html  = LARP_admin::make_list('booking_filter_unit', $filter_unit, $this->unit_list, 'ladj-change-submit');
	
// if we only have one unit, don't show the unit selector or the unit column

	if (count($this->unit_list) > 2) 		// the list includes the "All units" option
		$multiple_units = true;
	else
		$multiple_units = false;

// get the order states				

	$filter_order = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_order', 'filter_order', 'DATE_FROM');
	$filter_order_Dir = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_order_Dir', 'filter_order_Dir', 'ASC');

    $x_of_x = Text::sprintf('COM_RENTALOTPLUS_X_OF_X',$this->list_total, $this->table_count);
        
// show the list of bookings    
// .ladj-reset-task sets the task back to blank after a file download, so that the pagination links work properly

	echo '<form method="get" name="adminForm" id="adminForm" class="lad-filterform ladj-reset-task">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" id="task" value="">';
	echo '<input type="hidden" name="boxchecked" value="0">';
	echo '<input type="hidden" name="controller" value="booking">';
	echo '<input type="hidden" name="filter_order" value="'.$filter_order.'">';
	echo '<input type="hidden" name="filter_order_Dir" value="'.$filter_order_Dir.'">';
        
	echo '<div>&nbsp;<div class="lad-filterform-left">';
	$icon = '<span class="icon-search lad-list-icon"></span>';
	echo '<span class="hasPopover" title="'.Text::_('JSEARCH_FILTER').'" data-bs-content="'.Text::_('COM_RENTALOTPLUS_SEARCH_BOOKINGS').'">'.$icon.'</span>';
    echo ' <input type="text" name="search" id="search" class="form-control lad-input-inline input-large rpj-booking-search" value="'.$search.'">';
    echo ' <span class="rp-date-ranges"><label class="rpj-search-hide">'.Text::_('COM_RENTALOTPLUS_FROM').'</label> '.$start_date_html.' <label>'.Text::_('COM_RENTALOTPLUS_TO').'</label> '.$end_date_html.'</span>';
    echo ' <button type="button" class="btn btn-primary ladj-click-submit">'.Text::_('COM_RENTALOTPLUS_GO').'</button>';
    echo ' ['.$x_of_x.']</div>';
	echo '<div class="lad-filterform-right">';
	if ($multiple_units)
	    echo $unit_filter_html.' ';
    echo $state_filter_html.' ';
    echo '<button type="button" class="btn btn-primary ladj-click-submit" data-task="reset_search">'.Text::_('JSEARCH_RESET').'</button>';
	echo '</div></div>';
    
    ?>
	<table class="table table-striped">
	<thead><tr>
    <th style="text-align:center;width:20px"><?php echo HTMLHelper::_('grid.sort', Text::_('JGLOBAL_FIELD_ID_LABEL'), 'ID', $filter_order_Dir, $filter_order); ?></th>
    <th style="text-align:center;width:20px"><input type="checkbox" name="toggle" class="form-check-input ladj-check-all"></th>
    <th></th>
    <th><?php echo HTMLHelper::_('grid.sort', 'COM_RENTALOTPLUS_ARRIVAL', 'DATE_FROM', $filter_order_Dir, $filter_order); ?></th>
    <th><?php echo  Text::_('COM_RENTALOTPLUS_DEPARTURE'); ?></th>
    <th class="lad-num"><?php echo LARP_admin::str_split('COM_RENTALOTPLUS_PERIODS'); ?></th>
    <th><?php echo  Text::_('COM_RENTALOTPLUS_STATE'); ?></th>
    <?php
	if ($multiple_units && ($filter_unit == 0))
        echo '<th>'.Text::_('COM_RENTALOTPLUS_UNIT').'</th>';
    ?>
    <th><?php echo HTMLHelper::_('grid.sort', 'COM_RENTALOTPLUS_NAME', 'NAME', $filter_order_Dir, $filter_order); ?></th>
    <th class="lad-num"><?php echo Text::_('COM_RENTALOTPLUS_TOTAL_COST'); ?></th>
    <th class="lad-num"><?php echo Text::_('COM_RENTALOTPLUS_PAID'); ?></th>
	</tr></thead>
    
	<tbody>
    <?php
    $n = count($this->booking_list);
	$bookingState = LARP_admin::bookingState(true);
    $date_YMD = date('Ymd');

	for ($i=0; $i < $n; $i++) 
		{
		$row = &$this->booking_list[$i];
		$state = $bookingState[$row->state];
		$link = LARP_COMPONENT_LINK.'&task=edit&controller=booking&id='.$row->id;
		$currency_symbol = str_replace('_',' ',$row->currency_symbol);
		$full_name = LARP_Util::full_name($row->salutation, $row->forenames, $row->surname);

		$d_total = $row->base_price + $row->extras_price + $row->tourist_tax + $row->security_price;
		$d_total = LARP_Util::format_money($d_total, $row->currency_format, $row->currency_symbol);
		$p_total = 0;
		if ($row->payment1_paid)
			$p_total += $row->payment1_amount;
		if ($row->payment2_paid)
			$p_total += $row->payment2_amount;
		if ($row->payment3_paid)
			$p_total += $row->payment3_amount;
		if ($row->payment4_paid)
			$p_total += $row->payment4_amount;
		$p_total = LARP_Util::format_money($p_total, $row->currency_format, $row->currency_symbol);
		$checked = HTMLHelper::_('grid.id', $i, $row->id );
        $today_icon = '';
		if ( ($row->state == STATE_BOOKED) || ($row->state == STATE_PROVISIONAL) )
			{
			if ($row->date_from_YMD == $date_YMD)
				$today_icon = ' <span class="arriving icon-key hasTooltip" title="'.Text::_('COM_RENTALOTPLUS_ARRIVING_TODAY').'"></span>';
			if ($row->date_to_YMD == $date_YMD)
				$today_icon = ' <span class="leaving icon-exit hasTooltip" title="'.Text::_('COM_RENTALOTPLUS_LEAVING_TODAY').'"></span>';
			if ( ($row->date_from_YMD < $date_YMD) && ($row->date_to_YMD > $date_YMD) )
				$today_icon = ' <span class="staying icon-home hasTooltip" title="'.Text::_('COM_RENTALOTPLUS_STAYING_TODAY').'"></span>';
			}
		if (!empty($row->status_details))
			$today_icon .= ' <span class="icon-tags hasTooltip" style="color:#fd670d;font-size:larger" title="'.LARP_Util::h($row->status_details).'" ></span>';
            
		echo "<tr>";
        echo '<td style="text-align:center">'.$row->id.'</td>';
		echo '<td style="text-align:center">'.$checked.'</td>';
        echo '<td>'.$today_icon.'</td>';
   		echo '<td>'.HTMLHelper::link($link, $row->date_from).'</td>';
		echo '<td>'.HTMLHelper::link($link, $row->date_to).'</td>';
		echo '<td class="lad-num">'.$row->num_periods.'</td>';
		echo '<td>'.$state.'</td>';
		if ($multiple_units && ($filter_unit == 0))
			echo "<td>".LARP_Util::h($row->unit_name)."</td>";
		echo "<td>".LARP_Util::h($full_name)."</td>
			<td class='lad-num'>$d_total</td>
			<td class='lad-num'>$p_total</td>
			</tr>\n";
		}
        
    echo '</tbody>';
	echo "\n".'<tfoot><tr><td colspan="11">'.$this->pagination->getListFooter().'</td></tr></tfoot>';
	echo "\n".'</table></form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// Edit a booking record
//
function edit()
{
	LARP_admin::viewStart();
	if (empty($this->booking_data->id))					// creating a new record
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_BOOKING_NEW'), 'lad.png');
	else
		{
		$name = LARP_Util::full_name($this->booking_data->salutation, $this->booking_data->forenames, $this->booking_data->surname, 0);
		$name = trim($name);
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_BOOKING').' '.$this->booking_data->id.' ('.$name.')', 'lad.png');
		}
	ToolbarHelper::apply();
	ToolbarHelper::save();
	ToolbarHelper::custom('get_prices', 'star.png', 'star_f2.png', 'COM_RENTALOTPLUS_GET_PRICES_BUTTON',false);
	ToolbarHelper::custom('get_schedule', 'star.png', 'star_f2.png', 'COM_RENTALOTPLUS_GET_SCHEDULE_BUTTON',false);
    if (LARP_Util::is_email($this->booking_data->email, false) && !empty($this->booking_data->id))
        ToolbarHelper::custom('email', 'mail.png', 'mail_f2.png', 'COM_RENTALOTPLUS_EMAIL', false);
    if (!empty($this->booking_data->id))
        ToolbarHelper::custom('documents', 'folder.png', 'folder_f2.png', 'COM_RENTALOTPLUS_DOCUMENTS', false);
    if (!empty($this->booking_data->id))
        ToolbarHelper::custom('addFromBooking', 'copy.png', 'copy.png', LARP_Util::text('COM_RENTALOTPLUS_COPY_BOOKING', 'Copy as new booking'), false);
	ToolbarHelper::cancel();
		
		
	if (isset($this->booked_extras))
		$num_bookedextras = count($this->booked_extras);	
	else
		$num_bookedextras = 0;

// load the form definition
// for single language sites remove the language because Joomla generates a PHP Notice error for it
			
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('booking_form', LARP_FORMS_PATH.'/booking.xml');
	$form->bind($this->booking_data);

    $languages = LARP_Util::get_site_languages();
    $num_languages = count($languages);
	if ($num_languages == 1)
		$form->removeField('language');

// populate the _my_booking_link field

    if (empty($this->booking_data->_my_booking_link))
    	$field_value = Text::_('COM_RENTALOTPLUS_CREATE_MY_BOOKING');
	else
		{
		Text::script('COM_RENTALOTPLUS_COPIED');	    
		HTMLHelper::_('bootstrap.tooltip', 'span.hasTooltip', ['trigger' => 'hover focus']);
		$html_link = '<a href="'.htmlspecialchars($this->booking_data->_my_booking_link).'" target="_blank">'.$this->booking_data->_my_booking_link.'</a>';
    	$copy_icon = '<span class="icon-copy hasTooltip ladj-copy-to-clipboard" data-value="'.$this->booking_data->_my_booking_link.'" title="'.Text::_('COM_RENTALOTPLUS_COPY').'" style="cursor:pointer;margin-right:5px;color:green"></span>';
		$field_value = $copy_icon.$html_link;
		}
	$form->setValue('_my_booking_link', null, $field_value);	

	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="controller" value="booking">';
	echo '<input type="hidden" name="id" value="'.$this->booking_data->id.'">';
	echo '<input type="hidden" name="lid" value="'.$this->booking_data->lid.'">';
	echo '<input type="hidden" name="_enq_id" value="'.$this->booking_data->_enq_id.'">';
	echo '<input type="hidden" name="num_periods" value="<'.$this->booking_data->num_periods.'">';

	echo HTMLHelper::_('uitab.startTabSet','myTab', array('active' => 'tab1', 'recall' => true));

// the Details tab is two fieldsets, side by side on wide enough screens	

	echo HTMLHelper::_('uitab.addTab', 'myTab', 'tab1', Text::_('COM_RENTALOTPLUS_DETAILS'));
	echo '<fieldset class="lad-fieldset width-auto">';
	if (($this->config_data->ttax_basis ?? 0) != 9)				// 9 = LARP_TTAX_RULES, only the rules have a reduced rate
		$form->setFieldAttribute('num_reduced', 'type', 'hidden');
	echo $form->renderFieldset('details_1');    
	echo '</fieldset>';
	echo '<fieldset class="lad-fieldset width-auto">';
	echo $form->renderFieldset('details_2'); 
	echo '</fieldset>';
    echo HTMLHelper::_('uitab.endTab');

// the Notes tab includes the user defined fields

	echo HTMLHelper::_('uitab.addTab', 'myTab', 'tab2', Text::_('COM_RENTALOTPLUS_NOTES'));
	echo $form->renderFieldset('notes');   
	if ( ($this->config_data->udf_list_opt != LARP_FIELD_DISABLED) && ($this->config_data->udf_list_prompt != '') )
		{
		$form->setFieldAttribute('udl1', 'label', $this->config_data->udf_list_prompt);
		echo $form->renderField('udl1');
		}
	for ($i = 1; $i <= 5; $i++)
		{
		$config_opt = 'udf_opt'.$i;
		$config_prompt = 'udf_prompt'.$i;
		$field_name = 'udf'.$i;
        if (($this->config_data->$config_opt != LARP_FIELD_DISABLED) && ($this->config_data->$config_prompt != ''))
            {
			$form->setFieldAttribute($field_name, 'label', $this->config_data->$config_prompt);
			echo $form->renderField($field_name);
			}
		}
    echo HTMLHelper::_('uitab.endTab');

// Extras tab	

	echo HTMLHelper::_('uitab.addTab', 'myTab', 'tab3', Text::_('COM_RENTALOTPLUS_EXTRAS'));
	if ($num_bookedextras > 0)
		{
		echo "\n".'<table class="table table-bordered table-striped width-auto rpj-booking-extras"'.(empty($this->new_defaults) ? '' : ' data-new="1"').'><thead><tr>';
		echo '<th>'.Text::_('COM_RENTALOTPLUS_EXTRAS').'</th>';
		echo '<th class="lad-num">'.Text::_('COM_RENTALOTPLUS_QUANTITY').'</th>';
		echo '<th class="lad-num">'.Text::_('COM_RENTALOTPLUS_MAX').'</th>';
		echo '<th>'.Text::_('COM_RENTALOTPLUS_PRICE').' ('.trim(str_replace('_', ' ', $this->currency_symbol)).')</th>';
		echo '<th class="lad-num">'.Text::_('COM_RENTALOTPLUS_TOTAL').' ('.trim(str_replace('_', ' ', $this->currency_symbol)).')</th>';
		echo '</tr></thead><tbody>';
		foreach ($this->booked_extras as $extra_id => $value)
			{
			$extra = $this->booked_extras[$extra_id];
			if ($extra['max_available'] == 0)
				$max_avail = '-';
			else
				$max_avail = $extra['max_available'];
			$price_type = LARP_Util::extra_price_text($extra);
			$unit_default = '';									// see rp_default_extras() in com_rentalotplus.js
			if (empty($this->booking_data->id) && !empty($extra['unit_list']) && !empty($extra['published']))
				$unit_default = ' data-units="'.LARP_Util::h($extra['unit_list']).'" data-default="'.((int) $extra['default_num']).'"';
			echo "\n<tr".$unit_default."><td>".$extra['extra_name'];
			echo '<input type="hidden" name="extra_id[]" value="'.$extra_id.'"></td>';
			$field_name = 'extra_quantity_'.$extra_id;
			$form->setFieldAttribute('_extra_quantity_xx', 'name', $field_name);            
			$form->setValue($field_name, null, $extra['equantity']);
			echo '<td>'.$form->getInput($field_name).'</td>';
	       	$form->setFieldAttribute($field_name, 'name', '_extra_quantity_xx');            
			echo '<td class="lad-num">'.$max_avail.'</td>';
			echo '<td>'.LARP_Util::format_money($extra['extra_price']).' '.$price_type.'</td>';
			$field_name = 'extra_total_price_'.$extra_id;
			$form->setFieldAttribute('_extra_total_price_xx', 'name', $field_name);            
			$form->setValue($field_name, null, $extra['total_price']);
			echo '<td>'.$form->getInput($field_name).'</td>';
	       	$form->setFieldAttribute($field_name, 'name', '_extra_total_price_xx');            
			echo '</tr>';
			}
		echo '</tbody></table>';
		echo $form->renderField('_total_extras');
		}
	else
		echo Text::_('COM_RENTALOTPLUS_EXTRA_NONE_CONFIGURED');
    echo HTMLHelper::_('uitab.endTab');

// Payments tab	
	
	echo HTMLHelper::_('uitab.addTab', 'myTab', 'tab4', Text::_('COM_RENTALOTPLUS_PAYMENTS'));
	echo '<fieldset class="lad-fieldset width-auto">';
	echo $form->renderFieldset('payments_1');   
	echo '</fieldset>';

	echo '<fieldset class="lad-fieldset width-auto">';
    echo '<table class="table table-bordered table-condensed table-striped table-centered rp-booking-payment-table">';
	echo '<tr><th>'.Text::_('COM_RENTALOTPLUS_PAYMENTS').'</th><th>'.Text::_('COM_RENTALOTPLUS_DUE_DATE').'</th><th>'.Text::_('COM_RENTALOTPLUS_AMOUNT').'</th><th>'.Text::_('COM_RENTALOTPLUS_PAID').'</th></tr>';
	for ($i=1; $i <= 4; $i++)
		{
		echo '<tr><td>'.$i.'</td>';
		echo '<td>'.$form->getInput('payment'.$i.'_due').'</td>';
		echo '<td>'.$form->getInput('payment'.$i.'_amount').'</td>';
		echo '<td>'.$form->getInput('payment'.$i.'_paid').'</td>';
		echo '</tr>';
		}
	echo '</table>';

	if (!empty($this->payment_list) && file_exists(JPATH_ADMINISTRATOR.'/components/com_payage/api.php'))
		{
		require_once JPATH_ADMINISTRATOR.'/components/com_payage/api.php';
		echo "\n".'<div class="control-group">';
		echo '<div> Payage '.Text::_('COM_RENTALOTPLUS_PAYMENTS').'</div>';
	    echo '<table class="table table-bordered table-condensed table-striped">';
		foreach ($this->payment_list as $payment)
			{
			$link = 'index.php?option=com_payage&controller=payment&task=detail&cid[]='.$payment->id;
			$date_link = '<a href="'.$link.'">'.$payment->date_time_initiated.'</a>';
			$status = PayageApi::get_status_description($payment->pg_status_code);
			$amount = $payment->currency.' '.$payment->gross_amount;
			echo '<tr><td>'.$date_link.'</td><td>'.$status.'</td><td>'.$amount.'</td></tr>';
			}
		echo '</table></div>';
		}

    echo "\n".'<div class="control-group alert alert-error" id="rpj_difference"><div class="control-label"><label>'.Text::_('COM_RENTALOTPLUS_DIFFERENCE').'</label></div>';
	echo '<div class="controls"><input class="lad-bold" type="text" name="difference" disabled></div></div>';

    echo $form->getLabel('price_notes');
    echo $form->getInput('price_notes');
	echo '<br>';
    echo $form->getLabel('tourist_tax_detail');
    echo $form->getInput('tourist_tax_detail');

	echo '</fieldset>';
    echo HTMLHelper::_('uitab.endTab');

    echo HTMLHelper::_('uitab.endTabSet');
    echo '</form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// The email page
//
function email()
{
	LARP_admin::viewStart();
	$name = LARP_Util::full_name($this->booking_data->salutation, $this->booking_data->forenames, $this->booking_data->surname, 0);
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_EMAIL_SEND').' ('.Text::_('COM_RENTALOTPLUS_BOOKING').' '.$this->booking_data->id.' '.$name.')', 'lad.png');
	if (!empty($this->email_data->template_id))
		ToolbarHelper::custom('sendemail', 'mail.png', 'mail_f2.png', 'COM_RENTALOTPLUS_SEND_BUTTON', false);
	ToolbarHelper::cancel('edit');

	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="id" value="<'.$this->booking_data->id.'">';
	echo '<input type="hidden" name="controller" value="booking">';
	echo '<input type="hidden" name="task" value="email">';

	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('booking_email', LARP_FORMS_PATH.'/booking_email.xml');
	$form->bind($this->email_data);
    if (!Multilanguage::isEnabled())
		$form->removeField('language_tag');
	echo $form->renderFieldset('main'); 
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// Show documents for the current booking
//
function document_management()
{
	LARP_admin::viewStart();
	$name = LARP_Util::full_name($this->booking_data->salutation, $this->booking_data->forenames, $this->booking_data->surname, 0);
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_DOCUMENTS').' ('.Text::_('COM_RENTALOTPLUS_BOOKING').' '.$this->id.' '.$name.')', 'lad.png');
	ToolbarHelper::cancel('edit');                 // the booking edit page
	
	HTMLHelper::_('bootstrap.tooltip', 'span.hasTooltip', ['trigger' => 'hover focus']);
    
// if we have any ODT templates, show a form to make a document. The user downloads it, we do not store it

	if (!empty($this->odt_list))
		{
		$odt_list = array();
		foreach ($this->odt_list as $odt)
			$odt_list[$odt->id] = LARP_Util::h($odt->template_name);
		echo '<form method="post" action="index.php">';
		echo HTMLHelper::_('form.token');
		echo '<input type="hidden" name="option" value="com_rentalotplus">';
		echo '<input type="hidden" name="controller" value="odt">';
		echo '<input type="hidden" name="task" value="create">';
		echo '<input type="hidden" name="id" value="'.(int) $this->id.'">';
		echo '<fieldset class="lad-fieldset lad-border width-auto">';
		echo '<legend>'.Text::_('COM_RENTALOTPLUS_ODT_CREATE').'</legend>';
		echo LARP_admin::make_list('odt_id', 0, $odt_list, 'width-auto');
		echo ' <button type="submit" class="btn btn-primary"><span class="icon-download" aria-hidden="true"></span> '.Text::_('COM_RENTALOTPLUS_ODT_DOWNLOAD').'</button>';
		echo '</fieldset></form>';
		}

// we use one form for everything else

	echo '<form method="post" name="adminForm" id="adminForm" enctype="multipart/form-data">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
 	echo '<input type="hidden" name="controller" value="booking">';
	echo '<input type="hidden" name="task" id="task" value="">';
	echo '<input type="hidden" name="id" value="'.$this->id.'">';
	echo '<input type="hidden" name="doc_index" id="doc_index" value="">';           // used by the edit and delete icons
    if (isset($this->edit_file))
    	echo '<input type="hidden" name="edit_file" value="'.$this->edit_file.'">';
    
// without a document directory there is nothing else on this page

	if (empty($this->sb_document_dir))
		{
		echo '</form>';
		if (empty($this->odt_list))
			echo '<p>'.Text::_('COM_RENTALOTPLUS_ODT_NOTHING_YET').'</p>';
		LARP_admin::viewEnd();
		return;
		}

// show the list of documents for the current booking

	echo '<fieldset class="lad-fieldset lad-border width-auto" style="float:left">';
	echo '<legend>'.Text::_('COM_RENTALOTPLUS_DOCUMENTS').'</legend>';
	echo '<table class="table table-striped table-bordered width-auto">';
    echo '<thead><tr>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_FILENAME').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_CREATED').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_PUBIC_NAME').'</th>';
    echo '<th colspan="3"></th>';
	echo "\n</tr></thead>";
    echo '<tbody>';
    $i = 0;
    foreach ($this->doc_list as $index => $doc)
        {
        $doc_url = $this->my_booking_link.'&doc='.$index.'&tmpl=component&format=raw';
        $eye  = '<span class="icon-eye hasTooltip" title="'.Text::_('COM_RENTALOTPLUS_VIEW').'"></span>';
        $view_icon = HTMLHelper::link($doc_url, $eye, 'target="_blank" class="ladj-window-open" ');
        $file_extension = pathinfo($doc['filename'], PATHINFO_EXTENSION);
        if ( ($file_extension == 'html') || ($file_extension == 'txt') )
            $edit_icon = '<span class="icon-edit hasTooltip rpj-doc-task" data-task="document_edit" data-index="'.$index.'" title="'.Text::_('JTOOLBAR_EDIT').'" style="cursor:pointer;"></span>';
        else
            $edit_icon = '';
        $delete_icon = '<span class="icon-delete hasTooltip rpj-doc-task" data-task="document_delete" data-index="'.$index.'" title="'.Text::_('JTOOLBAR_DELETE').'" style="cursor:pointer;"></span>';
        echo "\n<tr>";
        echo '<td>'.$doc['filename'].'</td>';
        echo '<td>'.date("d F Y H:i",$doc['datetime']).'</td>';
        echo '<td>'.$doc['shortname'].'</td>';
        echo '<td>'.$view_icon.'</td><td>'.$edit_icon.'</td><td>'.$delete_icon.'</td>';
        $i ++;
        }
    echo '</tbody></table></fieldset>';
    
// show the upload panel

	echo '<fieldset class="lad-fieldset lad-border width-auto" style="float:left">';
	echo '<legend>'.Text::_('COM_RENTALOTPLUS_UPLOAD').'</legend>';
	echo '<div>';
    echo '<input type="file" name="file_upload" id="file_upload" class="form-control input-xlarge lad-field-inline">';
    echo ' <button class="btn btn-primary ladj-click-submit" data-task="document_upload">'.Text::_('COM_RENTALOTPLUS_UPLOAD').'</button>';
	echo '</div>';
    echo '</fieldset>';
    
// if we have any My Booking templates, show the "New" panel

    if (count($this->template_list) > 0)
        {
        $template_list = LARP_admin::make_list('template_id', 0, $this->template_list, 'width-auto');
        echo '<fieldset class="lad-fieldset lad-border width-auto" style="float:left">';
        echo '<legend>'.Text::_('JTOOLBAR_NEW').'</legend>';
		echo '<div>'.$template_list;
        echo ' <button type="button" class="btn btn-primary ladj-click-submit" data-task="document_create">'.Text::_('COM_RENTALOTPLUS_GO').'</button></div>';   
		if (!empty($this->lang_array))
			{ 
			$language_list = LARP_admin::make_list('language_tag', $this->booking_data->language, $this->lang_array);
			echo '<div style="margin-top:8px">'.Text::_('JFIELD_LANGUAGE_LABEL').'<br>'.$language_list.'</div>';
			}
        echo '</fieldset>';
        }
    
// if we are in edit mode, show the editor

    if (isset($this->edit_file))
        {
    	$editor = LARP_admin::getEditor();
        echo '<fieldset class="lad-fieldset lad-border">';
        echo '<legend>'.Text::_('JTOOLBAR_EDIT').'</legend>';
		if ($editor)
	    	echo $editor->display('file_text', htmlspecialchars($this->file_contents, ENT_QUOTES),'98%','200px','100','20',array('pagebreak','readmore','article','module','menu','contact'),'file_text');
		else
			echo '<textarea id="file_text" name="file_text" rows="15" cols="80" class="lad-full-width">'.htmlspecialchars($this->file_contents, ENT_QUOTES).'</textarea>';
        echo '<div style="clear:left;margin-top:8px;border:1px solid lightgray;padding:8px">';
        echo ' <button type="button" class="btn btn-info ladj-click-submit" data-task="document_save">'.Text::_('JTOOLBAR_APPLY').'</button>';    
        echo ' <button type="button" class="btn btn-info ladj-click-submit" data-task="documents">'.Text::_('JTOOLBAR_CANCEL').'</button> ';
        echo '<strong>'.Text::sprintf('COM_RENTALOTPLUS_FILE_WILL_BE_SAVED_AS',$this->edit_file). '</strong>';
        echo '</div>';
        echo '</fieldset>';
        }

    echo '</form>';

// show the My Booking link, if we have one (it doesn't always appear)

    if (isset($this->my_booking_link))
        {
        echo '<div style="clear:both;">&nbsp;</div>';
        echo '<h4>'.Text::_('COM_RENTALOTPLUS_MY_BOOKING_LINK').'</h4>';
        $full_link = '<a href="'.htmlspecialchars($this->my_booking_link).'" target="_blank">'.htmlspecialchars($this->my_booking_link).'</a>';
        echo $full_link;
        }
    
	LARP_admin::viewEnd();
}

}