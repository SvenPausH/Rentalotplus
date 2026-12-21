<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\MVC\Controller\BaseController;

Class RentalotplusControllerImpex extends BaseController
{
var $impex_model;

function __construct()
{
	parent::__construct();
	$this->impex_model = $this->getModel('impex');
}

function display($cachable = false, $urlparams = false)
{
	$row_counts = $this->impex_model->get_row_counts();
	$view = $this->getView('impex','html');
	$view->setModel($this->impex_model);
	$view->row_counts = $row_counts;
	$view->display();
}

//-------------------------------------------------------------------------------
// Export all Rentalot Plus data in SQL format
//
function export_all()
{
	$this->checkToken();
	$ret = $this->impex_model->export_all();
	if ($ret === false)
		{
		$this->setRedirect(LARP_COMPONENT_LINK."&controller=impex",$impex_model->ladb_error_text,'error');
		return;
		}
}

//-------------------------------------------------------------------------------
// Import SQL data
//
function sql_import()
{
	LARP_admin::check_super_user();
	$this->checkToken();
	$this->impex_model->import();
	$this->setRedirect(LARP_COMPONENT_LINK."&controller=impex");
}

}