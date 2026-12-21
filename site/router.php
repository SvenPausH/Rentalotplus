<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Component\Router\RouterBase;

class RentalotplusRouter extends RouterBase
{

public function build(&$query)
{
	unset($query['view']);
	return array();
}

public function parse(&$segments)
{
	return array();
}

} 