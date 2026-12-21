<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 10 May 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\Utilities\ArrayHelper;

class RentalotplusModelSync extends LARP_model
{
var $_data;
var $generated_password = '';

//-------------------------------------------------------------------------------
// initialise data for a new row
// the 'state' column is used differently for incoming and outgoing:
// - for outgoing it defines the booking states to be included in the export
// - for incoming it defines the status of the last import run
//
function initData()					
{
	$this->_data = new stdClass();
	$this->_data->id = 0;
	$this->_data->published = 0;
	$this->_data->type = 0;
	$this->_data->sync_name = '';
	$this->_data->notes = '';
	$this->_data->state = 0;
	$this->_data->inc_bookings = 0;
	$this->_data->del_bookings = 0;
	$this->_data->unit_list = '';
	$this->_data->last_time = '';
	$this->_data->name_option = 0;
	$this->_data->name_filter = '';
	$this->_data->multi_cons = 0;
	$this->_data->ignore_filter = '';
	$this->_data->url = '';
	$this->_data->timeout = 20;
	$this->_data->leadsource_id = 0;
$this->_data->secret_key = uniqid();
	if (LARP_Util::ensure_sync_export_columns())
		{
		$this->_data->desc_option = 0;			// 0 = booking status only, 1 = text template, 2 = none
		$this->_data->desc_template_id = 0;
		$this->_data->date_option = 0;			// 0 = whole days, 1 = with check-in and check-out time
		$this->_data->checkin_time = '16:00';
		$this->_data->checkout_time = '10:00';
		}
	if (LARP_Util::ensure_sync_carddav_columns())
		{
		$this->_data->carddav_user = '';			// generated when a CardDAV address book is created
		$this->_data->carddav_password = '';		// password hash, the password itself is only shown once
		$this->_data->days_before = 0;				// 0 = all future bookings, otherwise days before arrival
		$this->_data->weeks_after = 2;				// weeks after departure, -1 = never remove
		}
	return $this->_data;
}
	
//-------------------------------------------------------------------------------
// validate the data
//
function check()
{
	$errors = array();
if (!LARP_Util::is_string($this->_data->sync_name, 2, 60))
		$errors[] = Text::_('COM_RENTALOTPLUS_INVALID_NAME');
	foreach (array('checkin_time', 'checkout_time') as $time_field)		// HH:MM
		if (isset($this->_data->$time_field) && !preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $this->_data->$time_field))
			$errors[] = Text::_('COM_RENTALOTPLUS_INVALID').': '.Text::_($time_field == 'checkin_time' ? 'COM_RENTALOTPLUS_SYNC_CHECKIN_TIME' : 'COM_RENTALOTPLUS_SYNC_CHECKOUT_TIME');
	if (($this->_data->type == LARP_SYNC_CARDDAV) && isset($this->_data->carddav_user))
		{
		if (!preg_match('/^[A-Za-z0-9._-]{3,60}$/', $this->_data->carddav_user))
			$errors[] = Text::_('COM_RENTALOTPLUS_CARDDAV_USER_INVALID');
		else
			{
			$query = "SELECT COUNT(*) FROM `#__rentalot_plus_sync` WHERE `type` = ".LARP_SYNC_CARDDAV.
				" AND `carddav_user` = ".$this->_db->Quote($this->_data->carddav_user).
				" AND `id` != ".(int) $this->_data->id;
			if ($this->ladb_loadResult($query) > 0)
				$errors[] = Text::_('COM_RENTALOTPLUS_CARDDAV_USER_EXISTS');
			}
		}
	if (!empty($errors))
		{
		$this->app->enqueueMessage(implode('<br>',$errors), 'error');
		return false;
		}
	return true;
}
	
//-------------------------------------------------------------------------------
// get an existing row
// return false with an error if we couldn't find it
//
function getOne($id)
{
	$query = 'SELECT * FROM `#__rentalot_plus_sync` WHERE `id` = '.$this->_db->Quote($id);
	$this->_data = $this->ladb_loadObject($query);
	if (empty($this->_data))
		{
		if ($this->app->isClient('administrator'))
			$this->app->enqueueMessage(Text::_('COM_RENTALOTPLUS_RECORD_NOT_FOUND'), 'error');
		else
	        LARP_trace::trace("Sync model getOne() called with invalid Unit ID $unit_id");
		return false;
		}
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Get the post data, copy it to $this->_data, and return it
//
function getPostData()
{	
	$jinput = Factory::getApplication()->input;
	$this->_data = new stdClass();
	$this->_data->id = $jinput->get('id', 0, 'int');
	$this->_data->published = $jinput->get('published', 0, 'int');
	$this->_data->type = $jinput->get('type', 0, 'int');
	$this->_data->sync_name = $jinput->get('sync_name', '', 'string');
	$this->_data->notes = $jinput->get('notes', '', 'string');
	$this->_data->state = $jinput->get('state', 0, 'int');
	$this->_data->inc_bookings = $jinput->get('inc_bookings', 0, 'int');
	$this->_data->del_bookings = $jinput->get('del_bookings', 0, 'int');
	$this->_data->unit_list = $jinput->get('unit_list', '', 'string');
	$this->_data->last_time = $jinput->get('last_time', '', 'string');
	$this->_data->name_option = $jinput->get('name_option', 1, 'int');
	$this->_data->name_filter = $jinput->get('name_filter', '', 'string');
	$this->_data->ignore_filter = $jinput->get('ignore_filter', '', 'string');
	$this->_data->multi_cons = $jinput->get('multi_cons', 0, 'int');
	$this->_data->leadsource_id = $jinput->get('leadsource_id', 0, 'int');
	$this->_data->secret_key = $jinput->get('secret_key', '', 'string');
	$this->_data->url = $jinput->get('url', '', 'string');
	if (!empty($this->_data->url) && (substr($this->_data->url,0,4) != 'http'))
		$this->_data->url = Uri::root().$this->_data->url;
$this->_data->timeout = $jinput->get('timeout', 0, 'int');
	if (LARP_Util::ensure_sync_export_columns())
		{
		$this->_data->desc_option = $jinput->get('desc_option', 0, 'int');
		$this->_data->desc_template_id = $jinput->get('desc_template_id', 0, 'int');
		$this->_data->date_option = $jinput->get('date_option', 0, 'int');
		$this->_data->checkin_time = trim($jinput->get('checkin_time', '16:00', 'string'));
		$this->_data->checkout_time = trim($jinput->get('checkout_time', '10:00', 'string'));
		}
	if (($this->_data->type == LARP_SYNC_CARDDAV) && LARP_Util::ensure_sync_carddav_columns())
		{
		$this->_data->carddav_user = trim($jinput->get('carddav_user', '', 'string'));
		$this->_data->days_before = $jinput->get('days_before', 0, 'int');
		$this->_data->weeks_after = $jinput->get('weeks_after', 2, 'int');
		// the password is never posted: it is generated in store() or by new_carddav_password()
		}
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Store a record
//
function store()
{	
	$this->generated_password = '';
	if (($this->_data->type == LARP_SYNC_CARDDAV) && empty($this->_data->id) && LARP_Util::ensure_sync_carddav_columns())
		{
		if (empty($this->_data->carddav_user))
			$this->_data->carddav_user = self::make_carddav_user();
		$this->generated_password = self::make_carddav_password();
		$this->_data->carddav_password = password_hash($this->generated_password, PASSWORD_DEFAULT);
		}
	if (!$this->check())				// Validate the data
		return false;					// check() may have enqueued an error message
    $this->ladb_zero_amounts(array('published','state','inc_bookings','name_option','leadsource_id','timeout','desc_option','desc_template_id','date_option','days_before','weeks_after'));
	$noquote = $this->ladb_null_dates(array('last_time'));
    $query = $this->ladb_makeQuery($this->_data, '#__rentalot_plus_sync', $noquote);    
	$result = $this->ladb_execute($query);	
	if ($result === false)
		{
		LARP_trace::trace("Sync store error: ".$this->ladb_error_text."\n$query");
		$this->app->enqueueMessage($this->ladb_error_text.'<br>'.substr($query,0,60).'...', 'error');
		return false;
		}
	$new_id = $this->_db->insertId();	// if this was an insert, get the id of the new row
	if ($new_id > 0)
		$this->_data->id = $new_id;		// save the new id in $this->_data
	return true;
}

// -------------------------------------------------------------------------------
// Update the last_time on the sync table
//
function update_time($id)
{
	$query = "UPDATE `#__rentalot_plus_sync` SET `last_time` = NOW() WHERE `id` = ".$this->_db->Quote($id);
	$result = $this->ladb_execute($query);
	if ($result === false)
		LARP_trace::trace("Sync update_time for ID $id FAILED: ".$this->ladb_error_text);
}

// -------------------------------------------------------------------------------
// Update the state and notes field on the sync table
//
function update_state($id, $state, $notes)
{
    $quoted_notes = $this->_db->Quote($notes);
	$quoted_state = $this->_db->Quote($state);
	$query = "UPDATE `#__rentalot_plus_sync` SET `state` = $quoted_state, `notes` = $quoted_notes WHERE `id` = ".$this->_db->Quote($id);
	$result = $this->ladb_execute($query);
	if ($result === false)
		LARP_trace::trace("Sync update_state($id) FAILED: ".$this->ladb_error_text);
}

//-------------------------------------------------------------------------------
// CardDAV login data
// The user name is a short random name, the password 20 random characters without characters
// that are easily confused (0/O, 1/l/I) and without special characters (some devices like the
// Fritzbox don't accept all of them)
//
static function make_carddav_user()
{
	return 'rp-'.bin2hex(random_bytes(4));
}

static function make_carddav_password()
{
	$chars = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	$password = '';
	for ($i = 0; $i < 20; $i++)
		$password .= $chars[random_int(0, strlen($chars) - 1)];
	return $password;
}

//-------------------------------------------------------------------------------
// Generate a new password for a CardDAV address book, store its hash and return the password
// Returns false on error
//
function new_carddav_password($id)
{
	if (!LARP_Util::ensure_sync_carddav_columns())
		return false;
	$password = self::make_carddav_password();
	$query = "UPDATE `#__rentalot_plus_sync` SET `carddav_password` = ".$this->_db->Quote(password_hash($password, PASSWORD_DEFAULT)).
		" WHERE `id` = ".(int) $id." AND `type` = ".LARP_SYNC_CARDDAV;
	if ($this->ladb_execute($query) === false)
		{
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return false;
		}
	return $password;
}

//-------------------------------------------------------------------------------
// Find the published CardDAV address book for a login
// Returns the sync object, or false if the user doesn't exist or the password is wrong
//
function get_carddav_book($user, $password)
{
	if (!LARP_Util::ensure_sync_carddav_columns() || ($user == '') || ($password == ''))
		return false;
	$query = "SELECT * FROM `#__rentalot_plus_sync` WHERE `type` = ".LARP_SYNC_CARDDAV." AND `published` = 1".
		" AND `carddav_user` = ".$this->_db->Quote($user);
	$book = $this->ladb_loadObject($query);
	if (empty($book) || empty($book->carddav_password))
		return false;
	if (!password_verify($password, $book->carddav_password))
		return false;
	return $book;
}

//-------------------------------------------------------------------------------
// The guests for a CardDAV address book
// - booking status, units and "made by Rentalot Plus" as with the iCal export
// - only bookings that are not over yet, or ended less than weeks_after weeks ago (-1 = all past bookings)
// - days_before > 0: only bookings that start within that many days
// - only bookings with at least one phone number or an email address
//
function get_carddav_contacts($book)
{
	$where = array();
	$where[] = "B.`unit_id` = U.`id`";
	switch ((int) $book->state)
		{
		case STATE_BOOKINGS:					// reserved + booked + completed
			$where[] = "B.`state` IN (".STATE_PROVISIONAL.", ".STATE_BOOKED.", ".STATE_COMPLETED.")";
			break;
		case STATE_PROVISIONAL:
		case STATE_BOOKED:
		case STATE_INACTIVE:
		case STATE_COMPLETED:
			$where[] = "B.`state` = ".(int) $book->state;
			break;
		default:								// all statuses of real guests: no enquiries, no blocked days
			$where[] = "B.`state` NOT IN (".STATE_ENQUIRIES.", ".STATE_BLOCKED.")";
		}
	$weeks_after = isset($book->weeks_after) ? (int) $book->weeks_after : 2;
	if ($weeks_after >= 0)
		$where[] = "B.`date_to` >= ".$this->_db->Quote(date('Y-m-d', strtotime('-'.($weeks_after * 7).' days')));
	$days_before = isset($book->days_before) ? (int) $book->days_before : 0;
	if ($days_before > 0)
		$where[] = "B.`date_from` <= ".$this->_db->Quote(date('Y-m-d', strtotime('+'.$days_before.' days')));
	$unit_ids = array_filter(array_map('intval', explode(',', (string) $book->unit_list)));
	if (!empty($unit_ids))
		$where[] = "B.`unit_id` IN (".implode(',', $unit_ids).")";
	if ($book->inc_bookings == LARP_SYNC_EXPORT_RP_BOOKINGS)
		$where[] = "B.`source` != ".LARP_BOOKING_SOURCE_ICAL;
	$where[] = "(B.`phone_home` != '' OR B.`phone_mobile` != '' OR B.`email` != '')";
	$query = "SELECT B.`id`, B.`state`, B.`date_from`, B.`date_to`, B.`salutation`, B.`forenames`, B.`surname`,
			B.`email`, B.`phone_home`, B.`phone_mobile`, U.`unit_name`
		FROM `#__rentalot_plus_bookings` AS B, `#__rentalot_plus_units` AS U
		WHERE ".implode(' AND ', $where)."
		ORDER BY B.`date_from`, B.`id`";
	$list = $this->ladb_loadObjectList($query);
	if ($list === false)
		{
		LARP_trace::trace("get_carddav_contacts error: ".$this->ladb_error_text);
		if ($this->app->isClient('administrator'))
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
		return array();
		}
	LARP_trace::trace("get_carddav_contacts for address book ".$book->id.": ".count($list)." bookings");
	return $list;
}

//-------------------------------------------------------------------------------
// delete one or more records
//
function delete()
{
	$jinput = Factory::getApplication()->input;
	$cids = $jinput->get( 'cid', array(), 'ARRAY' );
	ArrayHelper::toInteger($cids);
	$ret = true;
	foreach ($cids as $cid)
		{
		if ($this->getOne($cid) === false)
			return false;
		$query = "delete from `#__rentalot_plus_sync` where `id` = $cid";
		$result = $this->ladb_execute($query);
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
	return $ret;
}

//-------------------------------------------------------------------------------
// Get the filtered list of Sync objects
// - no pagination here as we don't expect too many rows
//
function getFilteredList()
{
// get the filter states

	$filter_state = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
	$filter_type = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.filter_type','filter_type','','word');
	$filter_order = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.sfilter_order', 'filter_order', 'NAME');
	$filter_order_Dir = $this->app->getUserStateFromRequest(LARP_COMPONENT.'.sfilter_order_Dir', 'filter_order_Dir', 'ASC');
	$query_cols = "SELECT * FROM `#__rentalot_plus_sync`";
	$query_where = " WHERE 1";
	if ($filter_state == 'P')
		$query_where .= " AND `published` = '1'";
	if ($filter_state == 'U')
		$query_where .= " AND `published` = '0'";
	if ($filter_type == 'IE')
		$query_where .= " AND `type` = '".LARP_SYNC_ICAL_EXPORT."'";
	if ($filter_type == 'II')
		$query_where .= " AND `type` = '".LARP_SYNC_ICAL_IMPORT."'";
	if ($filter_type == 'CD')
		$query_where .= " AND `type` = '".LARP_SYNC_CARDDAV."'";

// validate the $filter_order in case it contains a value from another view

	if (strcasecmp($filter_order_Dir,'ASC') != 0)	// validate 'asc' or 'desc'
		$filter_order_Dir = 'DESC';
    switch ($filter_order)
        {
        case 'ID':
			$query_order = ' ORDER BY `id` '.$filter_order_Dir;
			break;
        case 'PUBLISHED':
			$query_order = ' ORDER BY `published` '.$filter_order_Dir;
			break;
        case 'TYPE':
			$query_order = ' ORDER BY `type` '.$filter_order_Dir;
			break;
        case 'NAME':
			$query_order = ' ORDER BY `sync_name` '.$filter_order_Dir;
			break;
        default:
			$query_order = ' ORDER BY `sync_name` '.$filter_order_Dir;
        }
	$query = $query_cols.$query_where.$query_order;
	$this->_data = $this->ladb_loadObjectList($query);
	if ($this->_data === false)
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Get the full list of all sync objects
//
function getFullList()
{
	$query = "SELECT * FROM `#__rentalot_plus_sync` ORDER BY `id`";
	$this->_data = $this->ladb_loadObjectList($query);
	if ($this->_data === false)
		$this->app->enqueueMessage($this->ladb_error_text, 'error');
	return $this->_data;
}

//-------------------------------------------------------------------------------
// Publish or unpublish a list of items
//
function publish($cids, $p)					
{
	if (($p != 0) && ($p != 1))
		return;
	ArrayHelper::toInteger($cids);
	foreach ($cids as $id)
		{
		$result = $this->ladb_execute("UPDATE `#__rentalot_plus_sync` SET `published` = $p WHERE `id` = $id");
		if ($result === false)
			{
			$this->app->enqueueMessage($this->ladb_error_text, 'error');
			return false;
			}
		}
	return true;
}

//-------------------------------------------------------------------------------
// process all published incoming synchronisation tasks
// - but no more than once per minute
//
function process_incoming_sync_tasks()
{
// Claim the run in one atomic statement: of several simultaneous requests only one gets through,
	// and nothing starts if the last import was less than 60 seconds ago
	$now = time();
	$query = "UPDATE `#__rentalot_plus_config` SET `value` = '".$now."' WHERE `name` = 'last_sync_in' AND CAST(`value` AS UNSIGNED) <= ".($now - 60);
	if (!$this->ladb_execute($query))
		return;
	if ($this->_db->getAffectedRows() == 0)
		{
		$exists = $this->ladb_loadResult("SELECT COUNT(*) FROM `#__rentalot_plus_config` WHERE `name` = 'last_sync_in'");
		if ($exists != 0)					// too soon after the last import
			return;
		$this->ladb_execute("INSERT INTO `#__rentalot_plus_config` (`category`, `name`, `value`) VALUES (".CONFIG_CATEGORY_SYNC.", 'last_sync_in', '".$now."')");	// older installations
		}
	$this->getFullList();
	$all_error_details = '';
	$change_details = '';
	foreach ($this->_data as $sync_object)
		{
		if (!$sync_object->published)
			continue;
		switch ($sync_object->type)
			{
			case LARP_SYNC_ICAL_IMPORT:
	            require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/sync_ical_in.php';
			    $ical = new LARP_ical_in($sync_object);
				LARP_trace::trace("process_incoming_sync_tasks, starting task: ".$sync_object->sync_name);
				$ret = $ical->ical_import();
				LARP_trace::trace(" - import_summary:        ".$ical->import_summary);
				LARP_trace::trace(" - import_error_count:    ".$ical->import_error_count);
				LARP_trace::trace(" - import_error_report:   ".$ical->import_error_report);
				LARP_trace::trace(" - import_count_total:    ".$ical->import_count_total);
				LARP_trace::trace(" - import_count_update:   ".$ical->import_count_update);
				LARP_trace::trace(" - import_count_nochange: ".$ical->import_count_nochange);
				LARP_trace::trace(" - import_count_new:      ".$ical->import_count_new);
				if (($ret === false) || ($ical->import_error_count != 0))
					{
					$error_details = $ical->error_message.' '.$ical->import_error_report;
					$this->update_state($sync_object->id,LARP_SYNC_IMPORT_FAIL, $error_details);    // set task state to failed so we don't keep on reporting the same error
					if ($sync_object->state == LARP_SYNC_IMPORT_OK)			// only log and email a report if current state is OK
						{
						$error_details = $ical->import_summary.'<br>'.$ical->error_message.' '.$ical->import_error_report.'<br>'.$ical->import_detail_report;
						$all_error_details .= '<h4>'.$sync_object->sync_name.'</h4>'.$error_details;
						}
					}
				else                                                                                // the import was successful
					$this->update_state($sync_object->id,LARP_SYNC_IMPORT_OK, '');                  // reset status so that future errors get reported
				if (($ical->import_count_update > 0) || ($ical->import_count_new > 0))
					$change_details .= '<h4>'.$sync_object->sync_name.'</h4>'.$ical->import_summary.'<br>'.$ical->import_detail_report.'<br>';
				$this->update_time($sync_object->id);
				break;
			}
		}

// if there were any errors or changes, create log records

	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/log.php';
	$log_model = new RentalotplusModelLog;
	if (!empty($all_error_details))
		$log_model->create_new(LARP_LOG_SYNC_ERROR, Text::_('COM_RENTALOTPLUS_SYNC_ERRORS'), $all_error_details);
	if (!empty($change_details))
		$log_model->create_new(LARP_LOG_SYNC_IMPORT, Text::_('COM_RENTALOTPLUS_SYNC_CHANGES'), $change_details);

// if there were any errors, log them and send an email to the admin

	if (!empty($all_error_details))
		{
		require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/config_base.php';
		$config_model = new RentalotplusModelConfig_Base;
		$admin_email = $config_model->getData('email_to');	// Admin
		$app = Factory::getApplication();
		$sitename = $app->get('sitename');
		$email_info = array();
		$email_info['email_to'] = LARP_Util::get_config_value('email_to');
		$email_info['subject'] = $sitename.': '.Text::_('COM_RENTALOTPLUS_SYNC_ERRORS');
		$email_info['body'] = $all_error_details;
		require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/email_helper.php';    
		$return_message = '';
		$log_title = $email_info['subject'].' -> '.$admin_email;
		if (LARP_email::sendEmail($email_info, $return_message))
			{
	        $log_detail = $email_info['body'].'<br>['.Text::_('COM_RENTALOTPLUS_EMAIL_ACCEPTED').']';
            $log_model->create_new(LARP_LOG_ADMIN_EMAIL_OK, $log_title, $log_detail);
			}
		else
			{
			$log_detail = '<h4 class="lad_error_msg">'.$return_message.'</h4>'.$email_info['body'];
			$log_model->create_new(LARP_LOG_EMAIL_FAIL, $log_title, $log_detail);
			}
		}
}

//-------------------------------------------------------------------------------
// generate a dynamic sync file
// called from the front end booking model
//
function sync_out($id, $booking_model, $log_model)
{
    LARP_trace::trace("sync model sync_out($id)");
	$sync_object = $this->getOne($id);
	if ($sync_object === false)
		{
	    LARP_trace::trace("sync object $id not found");
		return;
		}
	if (!$sync_object->published)
		{
	    LARP_trace::trace("sync object $id is unpublished");
		return;
		}
	$jinput = Factory::getApplication()->input;
	$secret_key = $jinput->get('k','', 'string');
	if (!hash_equals((string) $sync_object->secret_key, (string) $secret_key))
		{
	    LARP_trace::trace("sync object $id requested with a secret_key that does not match the saved secret_key");
		return;
		}
	$this->update_time($id);
	$booking_list = $booking_model->get_sync_export_list($sync_object, $sync_object->unit_list);
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/sync_ical_out.php';
	$ical_file = LARP_ical_out::ical_export($sync_object, $booking_list, $booking_model);
	$file_length = strlen($ical_file);
    LARP_trace::trace("sync object $id sending $file_length bytes");
	while (ob_get_length() !== false)
		ob_end_clean();
	if (function_exists('apache_setenv'))
		@apache_setenv('no-gzip', 1);
	@ini_set('zlib.output_compression', 0);
	header('Cache-control: private');
	header("Content-Type: text/calendar");
	header('Content-Length: '.$file_length);
    echo $ical_file;
	@ob_flush();
	@flush();
}

}
