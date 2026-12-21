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

class RentalotplusViewPostPay extends HtmlView
{

function display($tpl = null)
{
	$params = LARP_view::get_menu_params('postpay');
	LARP_view::draw_view_top($params);

	echo '<div class="rp_page">'.$this->message.'</div>';

	LARP_view::draw_view_bottom($params);
}

}