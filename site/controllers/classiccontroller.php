<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Uri\Uri;

class RentalotplusControllerClassic extends BaseController
{

function display($cachable = false, $urlparams = false)
{
	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
	$attribute_model = $this->getModel('attribute');
	$currency_model = $this->getModel('currency');
	$classic_model = $this->getModel('classic');
	$config_model = $this->getModel('config_base');
	$unit_model = $this->getModel('unit');
	$extra_model = $this->getModel('extra');
	$config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_CLASSIC.','.CONFIG_CATEGORY_SELFBOOK);		

// Get the context and unit data

	$context = LARP_Util::get_context();
	$view = $this->input->get('view', '', 'STRING');		// view can be daily, classic or block
	$menu_params = LARP_view::get_menu_params($view);
	if (empty($menu_params['menu_unit_id']))
		{
		$unit_list = $unit_model->getUnitArray('', 1);
		$unit_id = $context['unit_id'];
		}
	else
		{
		$unit_list = array();		// called for a specific unit so do not show unit selector
		$unit_id = $menu_params['menu_unit_id'];
		}
	LARP_trace::trace("$view view for unit [$unit_id] and ".count($unit_list)." units");

	$unit_data = $unit_model->getOne($unit_id);
	if ($unit_data === false)
		{
		if ($unit_id == $menu_params['menu_unit_id'])	           // bad unit_id in menu item
			{
			LARP_trace::trace("$view view has unit_id [$unit_id] but unit not found. Redirecting to home page.");
			$this->setRedirect(Uri::root());
			}
		else                                                       // bad unit_id in context, probably from URL unit_id param
			{
			LARP_trace::trace("$view view called for unit [$unit_id] but unit not found. Resetting context and redirecting to same page.");
			LARP_Util::init_context();                             // reset the context
			$this->setRedirect(Uri::current());       			   // redirect back to the same page with no URL params
			}
		return;
		}

	$currency_list = $currency_model->getCurrencyArray(1);
	$current_currency_row = $currency_model->getCurrencyByCode($context['currency']);
	if ($current_currency_row == false)
		{
		LARP_Util::init_context();                             // reset the context
		$this->setRedirect(Uri::current());        		   // redirect back to the same page with no query
		return;
		}
	$extras_list = $extra_model->getOneBookingExtras(0, $current_currency_row->customer_rate, 1, $unit_id);

// Call the view

	$view = $this->getView($view,'html');
	$view->unit_list = $unit_list;
	$view->unit_data = $unit_data;
	$view->currency_list = $currency_list;
	$view->current_currency_row = $current_currency_row;
	$view->config_data = $config_data;
	$view->extras_list = $extras_list;
	$view->setModel($classic_model, true);
	$view->setModel($attribute_model);
	$view->display();
}

}