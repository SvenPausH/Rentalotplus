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
use Joomla\CMS\HTML\HTMLHelper;

class RentalotplusViewMyBooking extends HtmlView
{

function display($tpl = null)
{
	$params = LARP_view::get_menu_params('mybooking');
	if ($params['page_hdr'] == '')
		$params['page_hdr'] = Text::_('COM_RENTALOTPLUS_MY_BOOKING');
	LARP_view::draw_view_top($params);

// count the number of documents

    if (isset($this->doc_list))
        $this->num_docs = count($this->doc_list);
    else
        $this->num_docs = 0;

// show the booking summary

	$this->show_summary();

// show documents, if there are any

    if ($this->num_docs > 0)
		$this->show_documents();

// if there is a message show it and stop
// - this can be TEMPLATE_BOOKING_COMPLETE, TEMPLATE_BOOKING_CANCELLED, or TEMPLATE_PAYMENT_COMPLETE

	if (!empty($this->message))
		{
        echo '<div class="rp_form_wrapper rpmb_message_details">'.$this->message.'</div>';
		LARP_view::draw_view_bottom($params);
        return;
        }    

// Payment Summary and Schedule

	$this->show_payment_summary();

// if payments are due and there isn't a pending payment outstanding, show the payment buttons
// payment_due_status:
//         0 if no payments are due
//         1 if one or more payments are overdue
//         2 if a payment is due in the future
//         3 if there is a pending payment outstanding

	if (($this->payment_due_status == 1) || ($this->payment_due_status == 2))
		{
		echo $this->payment_buttons['html'];		// show the payment buttons
		echo '<div class="rpj_timeout"></div>';  	// JS will go back after 20 minutes
		}

	LARP_view::draw_view_bottom($params);
}

// -------------------------------------------------------------------------------
// Show the booking summary
// - this is show in an outer frame <div class="rp_form_wrapper rpmb_book_details">
// - with two inner frames that can sit side by side on a wide enough screen
//   - <div class="rpmb_book_inner_1"> and <div class="rpmb_book_inner_2">
//
function show_summary()
{
	echo '<div class="rp_form_wrapper rpmb_book_details">';
    echo '<div class="rpmb_book_inner_1">';
	echo '<h3>'.Text::_('COM_RENTALOTPLUS_BOOKING_DETAILS').'</h3>';
	echo '<table class="rp_border_table">';
	
	echo '<tr><td>'.Text::_('COM_RENTALOTPLUS_NAME').'</td>';
	$fullname = LARP_Util::full_name($this->booking_data->salutation, $this->booking_data->forenames, $this->booking_data->surname);
	echo '<td class="rp_right">'.$fullname.'</td></tr>';

	echo '<tr><td>'.$this->config_data->front_unit_name.'</td>';
	echo '<td class="rp_right">'.$this->unit_name.'</td></tr>';

	$date_info = LARP_Util::get_date_info();
	echo '<tr><td>'.Text::_($date_info['datefrom']).'</td>';
	echo '<td class="rp_right">'.LARP_Util::format_date($this->booking_data->date_from, $this->config_data->date_format).'</td></tr>';

	echo '<tr><td>'.Text::_($date_info['dateto']).'</td>';
	echo '<td class="rp_right">'.LARP_Util::format_date($this->booking_data->date_to, $this->config_data->date_format).'</td></tr>';

	echo '<tr><td>'.Text::_('COM_RENTALOTPLUS_STATUS').'</td>';
	echo '<td class="rp_right">'.LARP_Util::getBookingState($this->booking_data->state).'</td></tr>';

	echo "</table>";
    echo "</div>";        // class="rpmb_book_inner_1"
    
    echo '<div class="rpmb_book_inner_2">';
    echo '<h3>'.$this->config_data->front_extras_name.'</h3>';
	echo '<table class="rp_border_table">';
    
    foreach ($this->extras_list as $extra)
        {
        if ($extra['equantity'] == 0)
            continue;
    	echo '<tr><td>'.$extra['extra_name'].'</td><td>'.$extra['equantity'].'</td></tr>';
        }
		
	echo "</table>";
    echo "</div>";        // class="rpmb_book_inner_2"
    
// if there is a document called "More Booking Details", show it here
// - still inside the outer summary frame but below the two inner frames

    foreach ($this->doc_list as $index => $doc)
        {
        if (stristr($doc['shortname'],'More Booking Details'))
            {
			$sb_document_dir = str_replace('%SITE_ROOT%', JPATH_ROOT, $this->config_data->sb_document_dir);
            $file_contents = file_get_contents($sb_document_dir.'/'.$doc['filename']);
            echo '<br>'.$file_contents;
            $this->num_docs --;                   // this doc doesn't count as it's not shown as a link
            }
        }
	echo "</div>";		// class="rp_form_wrapper rpmb_book_details"
}

// -------------------------------------------------------------------------------
// show the documents for this booking
//
function show_documents()
{
	echo '<div class="rp_form_wrapper rpmb_doc_details">';
	echo '<h3>'.Text::_('COM_RENTALOTPLUS_DOCUMENTS').'</h3>';
	echo '<table class="rp_border_table">';
	foreach ($this->doc_list as $index => $doc)
		{
		if (stristr($doc['shortname'],'More Booking Details'))      // don't show this one as a link
			continue;
		$docname = $doc['shortname'];
		$doc_url = $this->my_booking_link.'&doc='.$index.'&tmpl=component&format=raw';
		$link = HTMLHelper::link($doc_url, $docname, 'target="_blank" class="rpj_window_open"');
		echo '<tr><td>'.$link.'</td></tr>';
		}    
	echo "</table>";
	echo "</div>";		// class="rp_form_wrapper rpmb_doc_details"
}

// -------------------------------------------------------------------------------
// Show the Payment Summary and Schedule
//
function show_payment_summary()
{
	echo '<div class="rp_form_wrapper rpmb_payment_details">';
	echo "<h3>".Text::_('COM_RENTALOTPLUS_PAYMENT_DETAILS').'</h3>';

	echo '<table class="rp_border_table">';
	
	$total_cost = $this->booking_data->payment1_amount + $this->booking_data->payment2_amount + $this->booking_data->payment3_amount + $this->booking_data->payment4_amount;
	echo "<tr><td>".Text::_('COM_RENTALOTPLUS_TOTAL_COST').'</td>';
	echo "<td>".LARP_Util::format_money($total_cost, $this->currency_format,$this->currency_symbol).'</td></tr>';
	
	echo "<tr><td>".Text::_('COM_RENTALOTPLUS_PAID').'</td>';
	echo "<td>".LARP_Util::format_money($this->total_paid, $this->currency_format,$this->currency_symbol).'</td></tr>';

	if ($this->payment_due_status == 1)		// one or more payments are overdue
		{
		echo "<tr><td>".Text::_('COM_RENTALOTPLUS_AMOUNT_OVERDUE').'</td>';
		echo "<td>".LARP_Util::format_money($this->expected_payment_amount, $this->currency_format,$this->currency_symbol).'</td></tr>';
		}
	if ($this->payment_due_status == 2)		// a payment is due in the future
		{
		echo "<tr><td>".Text::_('COM_RENTALOTPLUS_NEXT_DATE_DUE').'</td>';
		echo "<td>".LARP_Util::format_date($this->payment_due_date, $this->config_data->date_format).'</td></tr>';
		echo "<tr><td>".Text::_('COM_RENTALOTPLUS_NEXT_AMOUNT_DUE').'</td>';
		echo "<td>".LARP_Util::format_money($this->expected_payment_amount, $this->currency_format,$this->currency_symbol).'</td></tr>';
		}
		
	$total_outstanding = $total_cost - $this->total_paid;
	echo '<tr><td><strong>'.Text::_('COM_RENTALOTPLUS_TOTAL_OUTSTANDING').'</strong></td>';
	echo '<td><strong>'.LARP_Util::format_money($total_outstanding, $this->currency_format,$this->currency_symbol).'</strong></td></tr>';
	echo "</table>";

	if ($this->payment_due_status == 3)		// there is a pending payment outstanding
		{
		echo '<p>'.Text::_('COM_RENTALOTPLUS_PENDING_PAYMENTS_OUTSTANDING').' (';
		echo LARP_Util::format_money($this->expected_payment_amount, $this->currency_format,$this->currency_symbol).')</p>';
		echo '<p>'.Text::_('COM_RENTALOTPLUS_PENDING_PAYMENTS_NO_MORE').'</p>';
		}

	echo "</div>";		// class="rpmb_payment_details"
}

}