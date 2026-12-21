<?php
/********************************************************************
Product     : Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence     : GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

class RentalotplusView_Payment extends HtmlView
{

function display($tpl = null)
{
	echo '<div class="rp_page">';
	echo '<h2>'.Text::_('COM_RENTALOTPLUS_PAYMENT_PAGE_HEADER').'</h2>';

// show the booking summary

	echo '<div class="rp_form_wrapper rp_payment_wrapper">';
	echo "<h3>".Text::_('COM_RENTALOTPLUS_BOOKING_DETAILS').'</h3>';
	echo '<table class="rp_border_table">';
	
	echo "<tr><td>".$this->config_data->front_unit_name.'</td>';
	echo "<td>".$this->unit_data->unit_name.'</td></tr>';

	$date_info = LARP_Util::get_date_info();
	echo "<tr><td>".Text::_($date_info['datefrom']).'</td>';
	echo "<td>".LARP_Util::format_date($this->context['datefrom_yyyy_mm_dd'], $this->config_data->date_format).'</td></tr>';

	echo "<tr><td>".Text::_($date_info['dateto']).'</td>';
	echo "<td>".LARP_Util::format_date($this->context['dateto_yyyy_mm_dd'], $this->config_data->date_format).'</td></tr>';
	
	echo "<tr><td>".Text::_('COM_RENTALOTPLUS_PAYMENT_DUE_NOW').'</td>';
	echo "<td>".LARP_Util::format_money($this->expected_payment_amount, $this->currency_format,$this->currency_symbol).'</td></tr>';

	echo "</table>";
	echo '</div>';		// class="rp_form_wrapper"

// if we failed to get payment buttons, don't go any further

	if (!$this->payment_buttons['status'])
		{
		echo '<br>'.$this->payment_buttons['html'];
		return;
		}

// if there is nothing to pay, show a message and the "change details" and "continue" buttons

	if ($this->expected_payment_amount <= 0)
		{
		$action = Uri::getInstance()->current();	// gets the current URI, minus the query
		echo '<div class="rp_form_wrapper rp_book2_wrapper">';
		echo '<div class="rp_buttons">';
		echo '<div>'.Text::_('COM_RENTALOTPLUS_NOTHING_TO_PAY').'</div>';
		echo '<input type="submit" name="change_button" class="'.$this->config_data->button_class.' rpj_button" data-page="book" value="'.Text::_('COM_RENTALOTPLUS_CHANGE_BUTTON').'">';
		$tid = $this->payment_buttons['html'];
		$url = LARP_Util::get_view_url('postpay',"tid=$tid");
		echo ' <input type="submit" name="continue_button" class="'.$this->config_data->button_class.' rpj_button" data-page="'.$url.'" value="'.Text::_('COM_RENTALOTPLUS_CONTINUE_BUTTON').'">';
		echo '</div>';			// class="rp_buttons"
		echo "</div>";		    // class="rp_page"
		return;
		}

	echo $this->payment_buttons['html'];				// show the payment buttons
	echo '<div class="rp_prepay_text">'.$this->config_data->TEMPLATE_SB_PREPAY_TEXT.'</div>';
	echo "</div>";									// class="rp_page"
	echo '<div class="rpj_timeout"></div>';			// JS will go back after 20 minutes
}

}