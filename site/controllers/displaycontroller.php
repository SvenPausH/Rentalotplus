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
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\Utilities\ArrayHelper;

class RentalotplusControllerDisplay extends BaseController
{

function schedule($cachable = false, $urlparams = false)
{
	$app = Factory::getApplication();
	$link = $app->getMenu()->getActive()->link;
	if (!strstr($link, 'option=com_rentalotplus&view=schedule'))
		{
		LARP_trace::trace("Schedule view called from wrong type of menu item: $link");
		echo Text::_('JERROR_ALERTNOAUTHOR');		// not called by a schedule menu  item
		return;
		}
	$menu_params = $app->getParams();
	$units = $menu_params->get('unit_ids', '');
	$unit_array = explode(',',$units);
	$unit_array = ArrayHelper::toInteger($unit_array);
	$units = implode(',',$unit_array);
	$this->addModelPath(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models');
	$config_model = $this->getmodel('config');
	$unit_model = $this->getModel('unit');
	$report_model = $this->getModel('report');
	$report_model->config_data = $config_model->getData(CONFIG_CATEGORY_GENERAL);
	$model_result = $report_model->schedule_report($units);
    if ($model_result === false)
		{
		LARP_trace::trace("report_model->schedule_report() failed with ".$report_model->ladb_error_text);
		return;
		}
	$view = $this->getView('schedule', 'html');
	$view->sb_people = $config_model->getData('sb_people');
	$view->unit_list = $unit_model->getUnitArray();
	$view->list_data = $report_model->list_data;
	$view->schedule();
}

}