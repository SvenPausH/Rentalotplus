<?php
/********************************************************************
Product    : Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence    : GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/common_helper.php';
require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/trace_helper.php';
require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/db_helper.php';
require_once JPATH_SITE.'/components/com_rentalotplus/controllers/paymentcontroller.php';

//------------------------------------------------------------------------
// This function is called when a payment update arrives
// This thread was started by the payment gateway, not by any user's browser
// We cannot echo anything - there is no screen and no-one is looking
//
function payment_update($tid)
{
	LARP_trace::trace('Payment update for payment '.$tid);
	$controller = new RentalotplusControllerPayment;
	$controller->payment_update($tid);
}
