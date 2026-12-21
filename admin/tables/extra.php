<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Table\Table;

class TableExtra extends Table
{
	var $id = null;
	var $ordering = null;
	var $price_type = null;
	var $extra_name = null;
	var $icon = null;
	var $price = null;
	var $published = null;
	var $description = null;
	var $max_available = null;
	var $min_allowed = null;
	var $default_num = null;
	var $unit_list = null;

	function __construct(& $db)	
	{
		parent::__construct('#__rentalot_plus_extras', 'id', $db);	// table name, key name
	}

}





