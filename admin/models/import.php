<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;

class RentalotplusModelImport extends LARP_model
{

//-------------------------------------------------------------------------------
// Get details of the data in free Rentalot
// Returns html if Rentalot data is present, false otherwise
//
function get_rentalot_free_status()
{
	if (!$this->table_exists('#__rentalot_config'))
		return false;

	$html = '<table class="table table-striped table-bordered width-auto"><tbody>';

	$count = $this->ladb_loadResult("SELECT COUNT(*) FROM `#__rentalot_units`");
	$html .= '<tr><td>'.Text::_('COM_RENTALOTPLUS_UNITS').'</td><td>'.$count.'</td></tr>';

	$count = $this->ladb_loadResult("SELECT COUNT(*) FROM `#__rentalot_currencies`");
	$html .= '<tr><td>'.Text::_('COM_RENTALOTPLUS_CONFIG_CURRENCY_NAME').'</td><td>'.$count.'</td></tr>';

	$count = $this->ladb_loadResult("SELECT COUNT(*) FROM `#__rentalot_prices`");
	$html .= '<tr><td>'.Text::_('COM_RENTALOTPLUS_PRICES').'</td><td>'.$count.'</td></tr>';

	$query = "SELECT DISTINCT(lead_source) FROM `#__rentalot_bookings` WHERE `lead_source` != ''";
	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
        LARP_trace::trace($this->ladb_error_text);
        $this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}
	$count = count($rows);
	$html .= '<tr><td>'.Text::_('COM_RENTALOTPLUS_CONFIG_LEADSOURCE_NAME').'</td><td>'.$count.'</td></tr>';

	$count = $this->ladb_loadResult("SELECT COUNT(*) FROM `#__rentalot_bookings`");
	$html .= '<tr><td>'.Text::_('COM_RENTALOTPLUS_BOOKINGS').'</td><td>'.$count.'</td></tr>';

	$html .= '</table>';	
	return $html;
}

//-------------------------------------------------------------------------------
// Check the data in Rentalot Plus
// Returns html showing the current Rentalot Plus data
//
function get_rentalot_plus_status()
{
	$html = '<table class="table table-striped table-bordered width-auto"><tbody>';

	$count = $this->ladb_loadResult("SELECT COUNT(*) FROM `#__rentalot_plus_units`");
	$html .= '<tr><td>'.Text::_('COM_RENTALOTPLUS_UNITS').'</td><td>'.$count.'</td></tr>';

	$count = $this->ladb_loadResult("SELECT COUNT(*) FROM `#__rentalot_plus_currencies`");
	$html .= '<tr><td>'.Text::_('COM_RENTALOTPLUS_CONFIG_CURRENCY_NAME').'</td><td>'.$count.'</td></tr>';

	$count = $this->ladb_loadResult("SELECT COUNT(*) FROM `#__rentalot_plus_prices`");
	$html .= '<tr><td>'.Text::_('COM_RENTALOTPLUS_PRICES').'</td><td>'.$count.'</td></tr>';

	$count = $this->ladb_loadResult("SELECT COUNT(*) FROM `#__rentalot_plus_leadsources`");
	$html .= '<tr><td>'.Text::_('COM_RENTALOTPLUS_CONFIG_LEADSOURCE_NAME').'</td><td>'.$count.'</td></tr>';

	$count = $this->ladb_loadResult("SELECT COUNT(*) FROM `#__rentalot_plus_bookings`");
	$html .= '<tr><td>'.Text::_('COM_RENTALOTPLUS_BOOKINGS').'</td><td>'.$count.'</td></tr>';
	
	$html .= '</table>';	
	return $html;
}

//-------------------------------------------------------------------------------
// Import data from Free Rentalot 2.x to RentalotPlus
// - called when you click the big orange Import button
// - returns true or false
//
function import_free_rentalot()
{
    LARP_trace::trace("Import from free Rentalot");

// this check has already been done but we do it again here

    if (!$this->get_rentalot_free_status())
        {
        $this->app->enqueueMessage("Rentalot data not found", 'error');
        return false;
        }

// don't import if there is no base currency record in free Rentalot (which should be impossible, but...)

	$count = $this->ladb_loadResult("SELECT COUNT(*) FROM `#__rentalot_currencies` WHERE `base_currency` = '1'");
	if ($count == 0)
		{
        $this->app->enqueueMessage("Cannot import because the rentalot_currencies table does not have a base currency", 'error');
		return false;
		}
        
// To import config, we need to lookup the categories

	$config_array = $this->initConfigArray();
    $query = "SELECT * FROM `#__rentalot_config`";
    LARP_trace::trace($query);
	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
        LARP_trace::trace($this->ladb_error_text);
        $this->app->enqueueMessage("Error retrieving configs: ".$this->ladb_error_text, 'error');
		return false;
		}
	foreach($rows as $row)
		{
		$category = -1;
		foreach ($config_array as $item)
			if (strcmp($item['name'], $row->name) == 0)
				{
				$category = $item['category'];
				break;
				}
		if ($category == -1)
			continue;			// config item not found in master table so not used in Rentalot Plus

        $query = "Update `#__rentalot_plus_config` SET `value` = '".$row->value."' WHERE `name` = '".$row->name."'";
        LARP_trace::trace($query);
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
            LARP_trace::trace($this->ladb_error_text);
            $this->app->enqueueMessage("Error importing configs: ".$this->ladb_error_text, 'error');
			return false;
			}
		}
		
// Units

    $query = "DELETE FROM `#__rentalot_plus_units`";
    LARP_trace::trace($query);
	$result = $this->ladb_execute($query);

	if ($result === false)
		{
        LARP_trace::trace($this->ladb_error_text);
        $this->app->enqueueMessage("Error deleting units: ".$this->ladb_error_text, 'error');
		return false;
		}
	
    $query = "INSERT INTO `#__rentalot_plus_units` (`id`, `ordering`, `unit_name`, `description`, `short_description`, `translations`, `period_data`)
                SELECT `id`, `id` as `ordering`, `unit_name`, '', '', '', '' FROM `#__rentalot_units` ";
    LARP_trace::trace($query);
	$result = $this->ladb_execute($query);
	if ($result === false)
		{
        LARP_trace::trace($this->ladb_error_text);
        $this->app->enqueueMessage("Error inserting units: ".$this->ladb_error_text, 'error');
		return false;
		}
	$count = $this->db->getAffectedRows();
    LARP_trace::trace("$count Units imported");
		
// Currencies
// - the Rentalot Plus base currency is still present and needs to be deleted

    $query = "DELETE FROM `#__rentalot_plus_currencies`";
    LARP_trace::trace($query);
	$result = $this->ladb_execute($query);

	if ($result === false)
		{
        LARP_trace::trace($this->ladb_error_text);
        $this->app->enqueueMessage("Error deleting currencies: ".$this->ladb_error_text, 'error');
		return false;
		}
	
    $query = "INSERT INTO `#__rentalot_plus_currencies` 
		SELECT `id`, `base_currency`, `published`, `code`, 1 as `currency_format`, `name`, `symbol`, `latest_rate`, `latest_update`, 
			`adjust_factor`, `customer_rate`, 2 as `precision` 
		FROM `#__rentalot_currencies` ";
    LARP_trace::trace($query);
	$result = $this->ladb_execute($query);
	if ($result === false)
		{
        LARP_trace::trace($this->ladb_error_text);
        $this->app->enqueueMessage("Error inserting currencies: ".$this->ladb_error_text, 'error');
		return false;
		}
	$count = $this->db->getAffectedRows();
    LARP_trace::trace("$count Currencies imported");
		
// Prices

    $query = "DELETE FROM `#__rentalot_plus_prices`";
    LARP_trace::trace($query);
	$result = $this->ladb_execute($query);

    $query = "INSERT INTO `#__rentalot_plus_prices` 
		SELECT `id`, `published`, `unit_id`, `date_from`, `date_to`, `advertised_price`, 0 as `discountable`, '' as `comment`
		FROM `#__rentalot_prices` ";
    LARP_trace::trace($query);
	$result = $this->ladb_execute($query);
	if ($result === false)
		{
        LARP_trace::trace($this->ladb_error_text);
        $this->app->enqueueMessage("Error inserting prices: ".$this->ladb_error_text, 'error');
		return false;
		}
	$count = $this->db->getAffectedRows();
    LARP_trace::trace("$count Prices imported");
		
// Lead Sources

    $query = "DELETE FROM `#__rentalot_plus_leadsources`";
    LARP_trace::trace($query);
	$result = $this->ladb_execute($query);

	$query = "SELECT DISTINCT(lead_source) FROM `#__rentalot_bookings` WHERE `lead_source` != ''";
    LARP_trace::trace($query);
	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
        LARP_trace::trace($this->ladb_error_text);
        $this->app->enqueueMessage("Error retrieving lead sources: ".$this->ladb_error_text, 'error');
		return false;
		}
	$count = count($rows);
	if ($count > 0)
		{
		$query = "INSERT INTO `#__rentalot_plus_leadsources` (`leadsource_name`, `published`) VALUES ";
		$comma = '';
		foreach($rows as $row)
			{
			if ($row->lead_source == '')
				continue;
			$query .= $comma.'('.$this->_db->Quote($row->lead_source).',1)';
			$comma = ',';
			}
		$query .= ';';
        LARP_trace::trace($query);
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
            LARP_trace::trace($this->ladb_error_text);
            $this->app->enqueueMessage("Error inserting lead sources: ".$this->ladb_error_text, 'error');
			return false;
			}
		$count = $this->db->getAffectedRows();
		}
    LARP_trace::trace("$count Lead Sources imported");

// We need a list of Lead Sources to add to the bookings

	$query = "SELECT * FROM `#__rentalot_plus_leadsources`";
    LARP_trace::trace($query);
	$lead_source_rows = $this->ladb_loadObjectList($query);
	if ($lead_source_rows === false)
		{
        LARP_trace::trace($this->ladb_error_text);
        $this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}

// Bookings		

    $query = "DELETE FROM `#__rentalot_plus_bookings`";
    LARP_trace::trace($query);
	$result = $this->ladb_execute($query);

	$query = "SELECT * FROM `#__rentalot_bookings`";
    LARP_trace::trace($query);
	$rows = $this->ladb_loadObjectList($query);
	if ($rows === false)
		{
        LARP_trace::trace($this->ladb_error_text);
        $this->app->enqueueMessage("Error retrieving bookings: ".$this->ladb_error_text, 'error');
		return false;
		}
	$count = count($rows);
	if ($count > 0)
		{
		$query = "INSERT INTO `#__rentalot_plus_bookings` 
			(`unit_id`, `date_from`, `date_to`, `num_periods`, `state`, `source`, `forenames`, `address1`, `email`,
				`phone_home`, `phone_mobile`, `date_booked`, `leadsource_id`, `booking_ref`, `comments`,
				`currency`, `currency_rate`, `base_price`, `extras_price`, `price_notes`, `security_price`, 
				`payment1_due`, `payment1_amount`, `payment1_paid`, 
				`payment2_due`, `payment2_amount`, `payment2_paid`,
				`payment3_due`, `payment3_amount`, `payment3_paid`,
				`payment4_due`, `payment4_amount`, `payment4_paid`,
				`checkout_details`, `deposit_return_amount`, `deposit_returned`) VALUES ";
		$comma = '';
		foreach($rows as $row)
			{
				$leadsource_id = 0;
				foreach($lead_source_rows as $lead_source_row)
					if ($lead_source_row->leadsource_name == $row->lead_source)
						$leadsource_id = $lead_source_row->id; 

				$query .= $comma.'('.
					$this->_db->Quote($row->unit_id).','.
					$this->_db->Quote($row->date_from).','.
					$this->_db->Quote($row->date_to).','.
					$this->_db->Quote($row->num_periods).','.
					$this->_db->Quote($row->state).','.
					$this->_db->Quote(LARP_BOOKING_SOURCE_FREE).','.					
					$this->_db->Quote($row->name).','.
					$this->_db->Quote($row->address).','.
					$this->_db->Quote($row->email).','.
					$this->_db->Quote($row->phone_home).','.
					$this->_db->Quote($row->phone_mobile).','.
					$this->_db->Quote($row->date_booked).','.
					$this->_db->Quote($leadsource_id).','.
					$this->_db->Quote($row->booking_ref).','.
					$this->_db->Quote($row->comments).','.
					$this->_db->Quote($row->currency).','.
					$this->_db->Quote($row->currency_rate).','.
					$this->_db->Quote($row->base_price).','.
					$this->_db->Quote($row->extras_price).','.
					$this->_db->Quote($row->extras_details).','.	// extras_details get imported into price_notes
					$this->_db->Quote($row->security_price).','.
					(empty($row->payment1_due)? 'NULL' : $this->_db->Quote($row->payment1_due)).','.
					$this->_db->Quote($row->payment1_amount).','.
					$this->_db->Quote($row->payment1_paid).','.
					(empty($row->payment2_due)? 'NULL' : $this->_db->Quote($row->payment2_due)).','.
					$this->_db->Quote($row->payment2_amount).','.
					$this->_db->Quote($row->payment2_paid).','.
					(empty($row->payment3_due)? 'NULL' : $this->_db->Quote($row->payment3_due)).','.
					$this->_db->Quote($row->payment3_amount).','.
					$this->_db->Quote($row->payment3_paid).','.
					(empty($row->payment4_due)? 'NULL' : $this->_db->Quote($row->payment4_due)).','.
					$this->_db->Quote($row->payment4_amount).','.
					$this->_db->Quote($row->payment4_paid).','.
					$this->_db->Quote($row->checkout_details).','.
					$this->_db->Quote($row->deposit_return_amount).','.
					$this->_db->Quote($row->deposit_returned).
					')';
				$comma = ',';
			}
		$query .= ';';
        LARP_trace::trace($query);
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
            LARP_trace::trace($this->ladb_error_text);
            $this->app->enqueueMessage("Error inserting bookings: ".$this->ladb_error_text, 'error');
			return false;
			}
		$count = $this->db->getAffectedRows();
		}
    LARP_trace::trace("$count Bookings imported");
		
	return true;
}

//-------------------------------------------------------------------------------
// Build the list of config items in free Rentalot, with their category numbers in Rentalot Plus
//
function initConfigArray()
{
	$config = array(
		array('category' => 1, 'name' => 'email_cc'),
		array('category' => 1, 'name' => 'email_to'),
		array('category' => 5, 'name' => 're_days_before'),
		array('category' => 5, 'name' => 'remind_end'),
		array('category' => 5, 'name' => 'remind_start'),
		array('category' => 5, 'name' => 'rs_days_before'),
		array('category' => 6, 'name' => 'payment1_amount'),
		array('category' => 6, 'name' => 'payment1_time'),
		array('category' => 6, 'name' => 'payment1_time_type'),
		array('category' => 6, 'name' => 'payment1_type'),
		array('category' => 6, 'name' => 'payment2_amount'),
		array('category' => 6, 'name' => 'payment2_time'),
		array('category' => 6, 'name' => 'payment2_time_type'),
		array('category' => 6, 'name' => 'payment2_type'),
		array('category' => 6, 'name' => 'payment3_amount'),
		array('category' => 6, 'name' => 'payment3_time'),
		array('category' => 6, 'name' => 'payment3_time_type'),
		array('category' => 6, 'name' => 'payment3_type'),
		array('category' => 6, 'name' => 'payment4_amount'),
		array('category' => 6, 'name' => 'payment4_time'),
		array('category' => 6, 'name' => 'payment4_time_type'),
		array('category' => 6, 'name' => 'payment4_type'),
		array('category' => 6, 'name' => 'security_deposit'),
		);

	return $config;
}

//-------------------------------------------------------------------------------
// Check whether a table exists in the database. Returns TRUE if exists, FALSE if it doesn't
//
function table_exists($table)
{
	$query = "SELECT 1 FROM `$table` LIMIT 1";
	try
		{
		$this->_db->setQuery($query);
		$this->_db->loadResult();
        return true;                // if no error, table exists
		}
	catch (RuntimeException $e)
		{
		$result = false;            // if error, table doesn't exist
		}
	return $result;
}

}