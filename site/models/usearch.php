<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

class RentalotplusModelUsearch extends LARP_model
{
var $unit_list = null;

//---------------------------------------------------------------
// Validate the search data
// This is only intended to show logic errors like "Check-in date must be before check-out date"
// Any malformed data is caught by LARP_Util::update_context_from_inputs()
//
function check_data($context, &$response_message)
{
	$response_message = LARP_Util::validate_dates($context, true);
	if (!empty($response_message))
		return GA_DATE_ERROR;
	return GA_VALID;
}

// -------------------------------------------------------------------------------
// Load unit_list with the unit-ids which match the context
// Return unit_list - either empty or not, depending upon search results
//
function getList($context, $config_data)
{
	LARP_trace::trace("USEARCH getList context: ".print_r($context,true));
	$usearch_type = $config_data->usearch_type;
	$usearch_order = $config_data->usearch_order;
	$usearch_max_results = $config_data->usearch_max_results;

// get all published units

	$query_count = "SELECT count(Distinct(U.`id`)) ";
	$query_cols = "SELECT Distinct(U.`id`) AS `unit_id` ";
	$query_from = "FROM `#__rentalot_plus_units` AS U ";
	$query_where = "WHERE U.`published` = 1 ";

// if attributes are specified ...

	if (!empty($context['attributes']))
		{
		switch ($usearch_type)
			{
			case 0:								// ANY attribute ?
				$attributes = '';
				foreach ($context['attributes'] as $attribute_id => $value)
					$attributes .= $this->_db->Quote($attribute_id).',';
				$attributes = rtrim($attributes,',');
				$query_where .= "\nAND EXISTS (SELECT `id` FROM `#__rentalot_plus_unitattributes` AS UA
                WHERE UA.`attribute_id` IN ($attributes) AND UA.`unit_id` = U.`id`) ";
				break;

			case 1:								// ALL attributes ?
				foreach ($context['attributes'] as $attribute_id => $value)
					$query_where .= "\nAND EXISTS (SELECT `id` FROM `#__rentalot_plus_unitattributes` AS UA
					WHERE UA.`attribute_id` = ".$this->_db->Quote($attribute_id)." AND UA.`unit_id` = U.`id`) ";
			}
		}

// if max people is specified ...

	if (is_numeric($context['max_people']) && ($context['max_people'] > 0))
		$query_where .= "AND ((U.`max_people` >= ".$context['max_people'].") OR (U.`max_people` = 0)) ";

// if dates are specified, make sure the required period has at least one price

	if (($context['datefrom_yyyy_mm_dd'] != '') && ($context['dateto_yyyy_mm_dd'] != ''))
		{
		$date_from = $this->_db->Quote($context['datefrom_yyyy_mm_dd']);
		$date_to = $this->_db->Quote($context['dateto_yyyy_mm_dd']);
        $query_where .= "AND EXISTS
                          (SELECT id FROM `#__rentalot_plus_prices` AS P
                            WHERE P.published = 1
                             AND ( (P.date_from <= $date_from AND P.date_to >  $date_from)
                                  OR (P.date_from < $date_to AND P.date_to >= $date_to)
                                  OR (P.date_from >= $date_from AND P.date_to <= $date_to) )
                             AND P.unit_id = U.id) ";

// make sure there are no bookings for the specified dates

        $query_where.= "AND NOT EXISTS
                         (SELECT id FROM `#__rentalot_plus_bookings` AS B
                           WHERE ( (($date_from >= B.date_from AND $date_from < B.date_to)
                                    OR ($date_to > B.date_from AND $date_to <= B.date_to))
                                  OR ((B.date_from >= $date_from AND B.date_from < $date_to) OR (B.date_to > $date_from AND B.date_to <= $date_to)) )
AND B.state NOT IN (".STATE_INACTIVE.", ".STATE_ENQUIRIES.")
                            AND B.unit_id = U.id ) ";
		}

	if ($usearch_order == 0)
		$order_by = ' ORDER BY `ordering`';
	else
		{
		$hour = date('H');
		$order_by = " ORDER BY RAND($hour)";	// ordering will change about once per hour
		}

	$count_query = $query_count.$query_from.$query_where;
	LARP_trace::trace("Unit search count query: $count_query");
	$total = $this->ladb_loadResult($count_query);
	LARP_trace::trace("Unit search count query returned $total");
	if ($total === false)
		{
		LARP_trace::trace("Database error loading search count: ".$this->ladb_error_text);
		return array();
		}

	$main_query = $query_cols.$query_from.$query_where.$order_by;
	LARP_trace::trace("Unit search main query: $main_query");
	$this->unit_list = $this->ladb_loadObjectList($main_query, 0, $usearch_max_results);
	if ($this->unit_list === false)
		{
        LARP_trace::trace("Database error loading search data: ".$this->ladb_error_text."\n - Query: ".$main_query);
		return array();
		}
		
	if (LARP_trace::tracing())
		{
		$unit_id_list = '';
		foreach ($this->unit_list as $row)
			$unit_id_list .= $row->unit_id.'  ';
		LARP_trace::trace("  Unit_id's returned: ".$unit_id_list);
		}

	return $this->unit_list;
}

}