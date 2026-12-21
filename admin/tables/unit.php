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

class TableUnit extends Table
{
	var $id = null;
	var $unit_name = null;
	var $published = null;
	var $ordering = null;
	var $max_people = null;
	var $description = null;

	function __construct(& $db)	
	{
		parent::__construct('#__rentalot_plus_units', 'id', $db);	// table name, key name
	}

}





