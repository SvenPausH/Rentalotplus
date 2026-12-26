<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 9 May 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;

#[\AllowDynamicProperties]
class LARP_notifier
{

//-------------------------------------------------------------------------------
// This function is called by every component and plugin request
// About once per hour, it adds an Ajax call to the <head> of the document
//
static function notify_check()
{
	$notifier_enabled = LARP_Util::get_config_value('notifier_enabled');
    if (!$notifier_enabled)
        return;

	$last_hourly_check = LARP_Util::get_config_value('last_hourly_check');
	if ((time() - $last_hourly_check) < (3600))
		return;													// if an hour has not passed since the last run, stop here

    LARP_trace::trace(date("d/m/y H:i")." - Notifier hourly check due (last_hourly_check = $last_hourly_check)");
    
// it's time to add our Ajax script to the current response (but don't use Ajax requests)

	$jinput = Factory::getApplication()->input;
    $format = $jinput->get('format','', 'STRING');
    if ($format != '')                                          // e.g. format=raw etc.
        return;
    $tmpl = $jinput->get('tmpl','', 'STRING');
    if ($tmpl != '')                                            // e.g. tmpl=component etc.
        return;
	$requested_with = $jinput->server->getString('HTTP_X_REQUESTED_WITH','');
	if ($requested_with == 'XMLHttpRequest')
        return;

// load the Javascript to call the notifier with Ajax
// the Javascript needs to pass the last_hourly_check as a parameter to prevent unwanted calls
//  (the notifier checks that the correct value was passed in)
// the Ajax request always goes to the front end, even if this request is in the back end

	$document = Factory::getDocument();
    LARP_trace::trace("Adding notifier Javascript with 'last' = $last_hourly_check");
    $options = array('last' => $last_hourly_check);
    $json_options = json_encode($options);    
    $document->addCustomTag('<script type="application/json" id="rpf_info">'.$json_options.'</script>');
    $document->addScript(LARP_SITE_ASSETS_URL.'js/run.js');
}

//-------------------------------------------------------------------------------
// This function should run about once per hour, and when a booking is made on the front end
// It is called by the Ajax call we inserted above so the page does not wait for this to complete
// We are running on the front end, directly from the Rentalot Plus entry point; the helper files are already included
// But no language file is loaded yet
// No-one will see any output from this process. For testing, call directly at:
// index.php?option=com_rentalotplus&task=hc&entry=XXXXXXXXX&format=raw&tmpl=component
//
function hourly_check()
{
    LARP_trace::trace("Notifier hourly_check: Start");
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/log.php';
    $this->log_model = new RentalotplusModelLog;

    set_exception_handler(array($this, 'handle_exception'));

    set_error_handler(array($this, 'handle_error'));

	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/config.php';
	$this->config_model = new RentalotplusModelConfig;
   	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_NOTIFIER);

// the entry parameter must = last_hourly_check to prevent unauthorised runs (also helps to prevents multiple runs)
    
    $jinput = Factory::getApplication()->input;
    $entry = $jinput->get('entry','');
    if ($entry != $config_data->last_hourly_check)
        {
        LARP_trace::trace("hourly_check invalid entry: $entry != ".$config_data->last_hourly_check);
        return;
        }

// we must not update last_hourly_check unless we get here, because some clients don't process Ajax calls
                
    $time = time();        
    $this->config_model->update('last_hourly_check', $time);
    LARP_trace::trace("hourly_check: last_hourly_check updated to $time");
    
// we should get here about once per hour
// load the language file for the configured admin email language, if any
        
    LARP_Util::load_language($config_data->admin_email_language);        
    $this->hourly();

// once per day, we do daily housekeeping   

    $today = date('Y-m-d');
    if ($config_data->last_daily_check == $today)
        {
        LARP_trace::trace("hourly_check: Complete (not doing daily run)");
        return;
        }

// first we attempt to acquire an exclusive lock on a file to prevent multiple runs

    LARP_trace::trace("hourly_check: Requesting lock for daily run");
    if (!$this->acquire_lock())
        {
        LARP_trace::trace("hourly_check: Cannot acquire lock for daily run");
        return;
        }
    LARP_trace::trace("hourly_check: Acquired lock for daily run, setting last_daily_check to $today");
    $this->config_model->update('last_daily_check', $today);
        
// do the daily housekeeping        
        
    $this->daily();

// release the lock

    $this->release_lock();
    LARP_trace::trace("hourly_check: Complete (after daily housekeeping)");
}

//-------------------------------------------------------------------------------
// This function is called once per hour to execute any published sync input tasks
//
function hourly()
{
    LARP_trace::trace("Notifier hourly()");
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/sync.php';
    $sync_model = new RentalotplusModelSync;
    $sync_model->process_incoming_sync_tasks();
    LARP_trace::trace("Hourly run completed");
}

//-------------------------------------------------------------------------------
// Perform Daily Housekeeping
//
function daily()
{
    LARP_trace::trace("daily: starting");
	$this->db = new LARP_model;
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/currency.php';
   	$this->currency_model = new RentalotplusModelCurrency;
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/email_helper.php';    
    $lang = Factory::getLanguage();

    $component_version = LARP_Util::getComponentVersion();
    $version_text = 'Component version '.$component_version;
    $this->log_model->create_new(LARP_LOG_NOTIFIER_START, '', $version_text);
    $this->final_details = '';

// get the configs we need

   	$config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_NOTIFIER.','.CONFIG_CATEGORY_SELFBOOK);
	if ($config_data === false)
		{
        $this->log_model->create_new(LARP_LOG_DATABASE_ERROR, 'Failed to get config data', $this->config_model->ladb_error_text);
        LARP_trace::trace("daily: failed to get config data: ".$this->config_model->ladb_error_text);
		return;
		}
        
// delete or anonymise records according to the configured number of days

    if ($config_data->dr_anonymise_bookings > 0)
        {
        $query = "UPDATE `#__rentalot_plus_bookings` SET `forenames` = SUBSTRING(`forenames`,1, 1), `surname` = SUBSTRING(`surname`,1, 1), 
            `address1` = '', `address2` = '', `postcode` = '', `email` = '', `phone_home` = '', `phone_mobile` = ''
            WHERE (`email` != '' OR CHAR_LENGTH(`surname`) > 1)
            AND  (`state` = 2 OR `state` = 3)
            AND `date_to` < (CURDATE() - INTERVAL ".$config_data->dr_anonymise_bookings." DAY)";
		$this->db_status = $this->db->ladb_execute($query);
    	$count_dr_anonymise_bookings = $this->db->db->getAffectedRows();
        LARP_trace::trace("Anonymised $count_dr_anonymise_bookings rows from #__rentalot_plus_bookings");
        }

    if ($config_data->dr_delete_bookings > 0)
        {
        $query = "DELETE FROM `#__rentalot_plus_bookings`
            WHERE (`state` = 2 OR `state` = 3)
            AND `date_to` < (CURDATE() - INTERVAL ".$config_data->dr_delete_bookings." DAY)";
		$this->db_status = $this->db->ladb_execute($query);
    	$count_dr_delete_bookings = $this->db->db->getAffectedRows();
        LARP_trace::trace("Deleted $count_dr_delete_bookings rows from #__rentalot_plus_bookings");
        }

    if ($config_data->dr_anonymise_enquiries > 0)
        {
        $query = "UPDATE `#__rentalot_plus_enquiries` SET `forenames` = SUBSTRING(`forenames`,1, 1), `surname` = SUBSTRING(`surname`,1, 1), 
            `email` = '', `phone` = '', `address1` = '', `postcode` = '', `comments` = '',
            `udf1` = '', `udf2` = '', `udf3` = '', `udf4` = '', `udf5` = ''
            WHERE (CHAR_LENGTH(`surname`) > 1 OR CONCAT(`email`,`phone`,`address1`,`postcode`,`comments`,`udf1`,`udf2`,`udf3`,`udf4`,`udf5`) != '')
            AND `date_enquired` < (CURDATE() - INTERVAL ".$config_data->dr_anonymise_enquiries." DAY)";
		$this->db_status = $this->db->ladb_execute($query);
    	$count_dr_anonymise_enquiries = $this->db->db->getAffectedRows();
        LARP_trace::trace("Anonymised $count_dr_anonymise_enquiries rows from #__rentalot_plus_enquiries");
        }

    if ($config_data->dr_delete_enquiries > 0)
        {
        $query = "DELETE FROM  `#__rentalot_plus_enquiries` 
            WHERE `date_enquired` < (CURDATE() - INTERVAL ".$config_data->dr_delete_enquiries." DAY)";
		$this->db_status = $this->db->ladb_execute($query);
    	$count_dr_delete_enquiries = $this->db->db->getAffectedRows();
        LARP_trace::trace("Anonymised $count_dr_delete_enquiries rows from #__rentalot_plus_enquiries");
        }

    if ($config_data->dr_delete_prices > 0)
        {
        $query = "DELETE FROM #__rentalot_plus_prices WHERE `date_to` < (CURDATE() - INTERVAL ".$config_data->dr_delete_prices." DAY)";
		$this->db_status = $this->db->ladb_execute($query);
    	$count_dr_delete_prices = $this->db->db->getAffectedRows();
        LARP_trace::trace("Deleted $count_dr_delete_prices rows from #__rentalot_plus_prices");
        }

    if ($config_data->dr_delete_logs > 0)
        {
        $query = "DELETE FROM #__rentalot_plus_log WHERE DATE(`date_time`) < (CURDATE() - INTERVAL ".$config_data->dr_delete_logs." DAY)";
		$this->db_status = $this->db->ladb_execute($query);
    	$count_dr_delete_logs = $this->db->db->getAffectedRows();
        LARP_trace::trace("Deleted $count_dr_delete_logs rows from #__rentalot_plus_log");
        }

    if ($config_data->dr_delete_booking_documents > 0)
        {
       	$sb_document_dir = $this->config_model->getData('sb_document_dir');
    	$sb_document_dir = str_replace('%SITE_ROOT%', JPATH_ROOT, $sb_document_dir);
        $this->purge_old_documents($sb_document_dir, $config_data->dr_delete_booking_documents);
        }

// If we have more than one currency and an openexchangerates_app_id, try to update the currency rates

    $this->currency_model->_data = $this->currency_model->getCurrencyArray(1);  // get published currencies only
    $num_currencies = count($this->currency_model->_data);                      // count published currencies
    $currency_update_result = 0;                                                // we test this later so must create it

    if ($num_currencies > 1)
        {
        if (empty($config_data->openexchangerates_app_id))
            $this->final_details .= '<h4 class="lad_error_msg">'.Text::_('COM_RENTALOTPLUS_NO_FX_CONFIG').' - the openexchangerates App ID is empty</h4>';
        else
            {
            $currency_update_result = $this->currency_model->updateRates($config_data->openexchangerates_app_id);
            switch ($currency_update_result)
                {
                case 0:         // success
                    LARP_trace::trace("daily: updateRates ok");
                    $this->log_model->create_new(LARP_LOG_EXCHANGE_RATE_UPDATE_OK, '', $this->currency_model->currency_update_detail);
                    break;
                case 1:         // database error
                case 2:         // download error
                    LARP_trace::trace("daily: updateRates failed: ".$this->currency_model->error_message);
                    $this->log_model->create_new(LARP_LOG_EXCHANGE_RATE_UPDATE_FAIL, '', $this->currency_model->error_message);
                    break;
                }
            }
        }
        
// if there is no admin email address, there is no point going any further

	if (empty($config_data->email_to))
		{
        $this->log_model->create_new(LARP_LOG_OTHER_ERROR, Text::_('COM_RENTALOT_PLUS_NOTIFIER_ERROR_NO_EMAIL'), 'Cannot continue. Please setup an admin email address in General Configuration.');
        LARP_trace::trace("daily: cannot continue with no email address");
		return;
		}

// if there is an error stored from updating the rates, send an email

	if ($currency_update_result != 0)
		$this->send_admin_email($config_data,Text::_('COM_RENTALOT_PLUS_NOTIFIER_ERROR_CURRENCY_UPDATES_FAILED'),$this->currency_model->error_message);
		
// Do we have any provisional bookings older than sb_days_to_keep?
// If so, email the admin and then set them to cancelled

	if ($config_data->sb_days_to_keep > 0)
		{
		$email_body = '';
		$query = "SELECT U.`unit_name`, B.`forenames`, B.`salutation`, B.`surname`, B.`date_from`, B.`date_to` 
					FROM `#__rentalot_plus_bookings` as B, `#__rentalot_plus_units` as U
					WHERE U.`id` = B.`unit_id` 
						AND  `state` = '".STATE_PROVISIONAL."' 
						AND DATEDIFF(CURDATE(),`date_booked`) > ".$config_data->sb_days_to_keep."
                    ORDER BY U.`unit_name`, B.`date_from` ";
		$rows = $this->db->ladb_loadObjectList($query);
		if ($rows === false)
			{
            $this->log_model->create_new(LARP_LOG_DATABASE_ERROR, '', $this->db->ladb_error_text);
            LARP_trace::trace("daily: database error: ".$this->db->ladb_error_text);
			return;
			}
        foreach ($rows as $row)
            {
            $full_name = LARP_Util::full_name($row->salutation, $row->forenames, $row->surname);
            $email_body .= '<p>'.$row->unit_name.': '.$full_name.', '.$row->date_from.' - '.$row->date_to.'</p>';
            }
		$query = "UPDATE `#__rentalot_plus_bookings` SET `state` = '".STATE_INACTIVE."' WHERE `state` = '".STATE_PROVISIONAL."' and DATEDIFF(CURDATE(),`date_booked`) > ".$config_data->sb_days_to_keep;
		$this->db_status = $this->db->ladb_execute($query);
		if ($this->db_status === false)
			{
            $this->log_model->create_new(LARP_LOG_DATABASE_ERROR, '', $this->db->ladb_error_text);
            LARP_trace::trace("daily: database error: ".$this->db->ladb_error_text);
			return;
			}
        if ($email_body != '')
            {
            $count = count($rows);
			$email_subject = $count.' '.Text::sprintf('COM_RENTALOT_PLUS_NOTIFIER_PROVISIONAL_BOOKINGS_CANCELLED',$config_data->sb_days_to_keep);
			$this->send_admin_email($config_data,$email_subject,$email_body);
            }
		}

// send any reminder emails due

	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/unit.php';
	$this->unit_model = new RentalotplusModelUnit;
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/extra.php';
	$this->extra_model = new RentalotplusModelExtra;
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/leadsource.php';
	$this->leadsource_model = new RentalotplusModelLeadsource;

    $this->reminder_count = 0;

// payment reminders to admin - any number of bookings are included in one email
// - the email subject is merged with the last booking on the list so should not use booking variables

    if ($config_data->remind_payments_admin)
        {
        $this->final_details .= '<h4>'.Text::_('COM_RENTALOTPLUS_CONFIG_PAYMENT_REMINDERS_ADMIN').'</h4>';
    	$sql_date = date('Y-m-d', time() + ($config_data->remind_payments_admin_days_before * 86400));
    	$this->final_details .= $config_data->remind_payments_admin_days_before.' '.Text::_('COM_RENTALOTPLUS_CONFIG_DAYS_BEFORE').' = '.$sql_date.'<br>';
        $where = "(`payment1_due` = '$sql_date' AND `payment1_paid` = 0)
                    OR (`payment2_due` = '$sql_date' AND `payment2_paid` = 0)
                    OR (`payment3_due` = '$sql_date' AND `payment3_paid` = 0)
                    OR (`payment4_due` = '$sql_date' AND `payment4_paid` = 0)";
        $bookings = $this->get_bookings($where);
        if (empty($bookings))
            $this->final_details .= Text::_('JNONE').'<br><br>';
        else
        	$template = $this->get_template('TEMPLATE_PAYMENT_DUE_ADMIN', $config_data->admin_email_language);

        $email_body = '';
        LARP_Util::load_language($config_data->admin_email_language);        
    	foreach ($bookings as $booking_data)    // the email body is repeated for each booking
            {
            $email_body .= LARP_email::email_merge($booking_data, $template->value, $config_data->date_format_email);
            $email_body .= '<br><br>';
            }
        if (!empty($bookings))
            {
            $email_subject = LARP_email::email_merge($booking_data, $template->subject, $config_data->date_format_email);
            $this->send_admin_email($config_data, $email_subject, $email_body);
            }
        }

// payment reminders to clients - one email per booking

    if ($config_data->remind_payments_client)
        {
        $this->final_details .= '<h4>'.Text::_('COM_RENTALOTPLUS_CONFIG_PAYMENT_REMINDERS_CLIENT').'</h4>';
    	$sql_date = date('Y-m-d', time() + ($config_data->remind_payments_client_days_before * 86400));
    	$this->final_details .= $config_data->remind_payments_client_days_before.' '.Text::_('COM_RENTALOTPLUS_CONFIG_DAYS_BEFORE').' = '.$sql_date.'<br>';
        $where = "(`payment1_due` = '$sql_date' AND `payment1_paid` = 0)
                    OR (`payment2_due` = '$sql_date' AND `payment2_paid` = 0)
                    OR (`payment3_due` = '$sql_date' AND `payment3_paid` = 0)
                    OR (`payment4_due` = '$sql_date' AND `payment4_paid` = 0)";
        $bookings = $this->get_bookings($where);
        if (empty($bookings))
            $this->final_details .= Text::_('JNONE').'<br><br>';
    	foreach ($bookings as $booking_data)
            {
        	$template = $this->get_template('TEMPLATE_PAYMENT_DUE_CLIENT', $booking_data->language);
            LARP_Util::load_language($booking_data->language);        
            $email_subject = LARP_email::email_merge($booking_data, $template->subject, $config_data->date_format_email);
            $email_body = LARP_email::email_merge($booking_data, $template->value, $config_data->date_format_email);
            $this->send_client_email($config_data, $booking_data->email, $email_subject, $email_body);
            }
        }

// arrival reminders to admin - any number of bookings are included in one email

    if ($config_data->remind_arrival_admin)
        {
        $this->final_details .= '<h4>'.Text::_('COM_RENTALOTPLUS_CONFIG_ARRIVAL_REMINDERS_ADMIN').'</h4>';
    	$sql_date = date('Y-m-d', time() + ($config_data->remind_arrival_admin_days_before * 86400));
    	$this->final_details .= $config_data->remind_arrival_admin_days_before.' '.Text::_('COM_RENTALOTPLUS_CONFIG_DAYS_BEFORE').' = '.$sql_date.'<br>';
        $bookings = $this->get_bookings("`date_from` = '$sql_date'");
        if (empty($bookings))
            $this->final_details .= Text::_('JNONE').'<br><br>';
        else
        	$template = $this->get_template('TEMPLATE_ARRIVAL_REMINDER_ADMIN', $config_data->admin_email_language);
        $email_body = '';
        LARP_Util::load_language($config_data->admin_email_language);        
    	foreach ($bookings as $booking_data)    // the email body is repeated for each booking
            {
            $email_body .= LARP_email::email_merge($booking_data, $template->value, $config_data->date_format_email);
            $email_body .= '<br><br>';
            }
        if (!empty($bookings))
            {
            $email_subject = LARP_email::email_merge($booking_data, $template->subject, $config_data->date_format_email);
            $this->send_admin_email($config_data, $email_subject, $email_body);
            }
        }

// arrival reminders to clients - one email per booking

    if ($config_data->remind_arrival_client)
        {
        $this->final_details .= '<h4>'.Text::_('COM_RENTALOTPLUS_CONFIG_ARRIVAL_REMINDERS_CLIENT').'</h4>';
    	$sql_date = date('Y-m-d', time() + ($config_data->remind_arrival_client_days_before * 86400));
    	$this->final_details .= $config_data->remind_arrival_client_days_before.' '.Text::_('COM_RENTALOTPLUS_CONFIG_DAYS_BEFORE').' = '.$sql_date.'<br>';
        $bookings = $this->get_bookings("`date_from` = '$sql_date'");
        if (empty($bookings))
            $this->final_details .= Text::_('JNONE').'<br><br>';
    	foreach ($bookings as $booking_data)
            {
            if (empty($booking_data->email))
                {
                LARP_trace::trace("Skipping arrival reminder for booking ".$booking_data->id." because no email");
                continue;
                }
        	$template = $this->get_template('TEMPLATE_ARRIVAL_REMINDER_CLIENT', $booking_data->language);
            LARP_Util::load_language($booking_data->language);        
            $email_subject = LARP_email::email_merge($booking_data, $template->subject, $config_data->date_format_email);
            $email_body = LARP_email::email_merge($booking_data, $template->value, $config_data->date_format_email);
            $this->send_client_email($config_data, $booking_data->email, $email_subject, $email_body);
            }
        }

// departure reminders to admin - any number of bookings are included in one email

    if ($config_data->remind_departure_admin)
        {
        $this->final_details .= '<h4>'.Text::_('COM_RENTALOTPLUS_CONFIG_DEPARTURE_REMINDERS_ADMIN').'</h4>';
    	$sql_date = date('Y-m-d', time() + ($config_data->remind_departure_admin_days_before * 86400));
    	$this->final_details .= $config_data->remind_departure_admin_days_before.' '.Text::_('COM_RENTALOTPLUS_CONFIG_DAYS_BEFORE').' = '.$sql_date.'<br>';
        $bookings = $this->get_bookings("`date_to` = '$sql_date'");
        if (empty($bookings))
            $this->final_details .= Text::_('JNONE').'<br><br>';
        else
        	$template = $this->get_template('TEMPLATE_DEPARTURE_REMINDER_ADMIN', $config_data->admin_email_language);
        $email_body = '';
        LARP_Util::load_language($config_data->admin_email_language);        
    	foreach ($bookings as $booking_data)    // the email body is repeated for each booking
            {
            $email_body .= LARP_email::email_merge($booking_data, $template->value, $config_data->date_format_email);
            $email_body .= '<br><br>';
            }
        if (!empty($bookings))
            {
            $email_subject = LARP_email::email_merge($booking_data, $template->subject, $config_data->date_format_email);
            $this->send_admin_email($config_data, $email_subject, $email_body);
            }
        }

// departure reminders to clients - one email per booking

    if ($config_data->remind_departure_client)
        {
        $this->final_details .= '<h4>'.Text::_('COM_RENTALOTPLUS_CONFIG_DEPARTURE_REMINDERS_CLIENT').'</h4>';
    	$sql_date = date('Y-m-d', time() + ($config_data->remind_departure_client_days_before * 86400));
    	$this->final_details .= $config_data->remind_departure_client_days_before.' '.Text::_('COM_RENTALOTPLUS_CONFIG_DAYS_BEFORE').' = '.$sql_date.'<br>';
        $bookings = $this->get_bookings("`date_to` = '$sql_date'");
        if (empty($bookings))
            $this->final_details .= Text::_('JNONE').'<br><br>';
    	foreach ($bookings as $booking_data)
            {
            if (empty($booking_data->email))
                {
                LARP_trace::trace("Skipping departure reminder for booking ".$booking_data->id." because no email");
                continue;
                }
        	$template = $this->get_template('TEMPLATE_DEPARTURE_REMINDER_CLIENT', $booking_data->language);
            LARP_Util::load_language($booking_data->language);        
            $email_subject = LARP_email::email_merge($booking_data, $template->subject, $config_data->date_format_email);
            $email_body = LARP_email::email_merge($booking_data, $template->value, $config_data->date_format_email);
            $this->send_client_email($config_data, $booking_data->email, $email_subject, $email_body);
            }
        }

    LARP_Util::load_language($config_data->admin_email_language);        
	if ($this->reminder_count == 0)
        $log_title = Text::_('COM_RENTALOTPLUS_NOTIFIER_END').' - '.Text::_('COM_RENTALOT_PLUS_NOTIFIER_OK_NO_REMINDERS');
    else
        {
        $log_title = Text::_('COM_RENTALOTPLUS_NOTIFIER_END');
        if (!empty($this->final_details))
            $log_title .= ' ...';
        }
    $this->log_model->create_new(LARP_LOG_OK, $log_title, $this->final_details);
    LARP_trace::trace("daily: completed");
}

//-------------------------------------------------------------------------------
// get a list of bookings according to some criteria
// we can't use joins here because we need to get everything in the booking language
//
function get_bookings($where)
{
    $query = "SELECT * FROM `#__rentalot_plus_bookings` WHERE `state` IN (".STATE_PROVISIONAL.", ".STATE_BOOKED.") AND ($where)";
    LARP_trace::trace($query);
    $bookings = $this->db->ladb_loadObjectList($query);
    if ($bookings === false)
        {
        $this->log_model->create_new(LARP_LOG_DATABASE_ERROR, '', $this->db->ladb_error_text);
        LARP_trace::trace("daily: database error: ".$this->db->ladb_error_text);
        return array();
        }

    if (empty($bookings))
        return array();

// if we found some bookings, enhance the booking data so that email merging has everything it might need      

    $this->final_details .= '<table class="table table-striped table-bordered table-condensed width-auto">';
    $this->final_details .= '<tr><th>ID</th><th>Unit</th><th>Name</th><th>Arrival</th><th>Departure</th><th>Payment 1</th><th>Payment 2</th><th>Payment 3</th><th>Payment 4</th><tr>';

    foreach ($bookings as &$booking_data)
        {
        $this->reminder_count ++;
        $booking_data->unit_name = $this->unit_model->getUnitName($booking_data->unit_id, $booking_data->language);
        $booking_data->leadsource_name = $this->leadsource_model->getLeadsourceName($booking_data->leadsource_id, $booking_data->language);
        $booking_data->_extras_details = $this->extra_model->getExtraDetails($booking_data->id, $booking_data->language);
        $currency_data = $this->currency_model->getCurrencyByCode($booking_data->currency);
        if ($currency_data === false)
            {
            $booking_data->currency_symbol = '';
            $booking_data->currency_format = 1;
            }
        else
            {
            $booking_data->currency_symbol = $currency_data->symbol;
    		$booking_data->currency_format = $currency_data->currency_format;
            }

// format details of the booking for the system log

        $full_name = LARP_Util::full_name($booking_data->salutation, $booking_data->forenames, $booking_data->surname);
        $this->final_details .= '<tr><td>'.$booking_data->id.'</td><td>'.$booking_data->unit_name.'</td><td>'.$full_name.'</td><td>'.$booking_data->date_from.'</td><td>'.$booking_data->date_to.'</td>';
        for ($i=1 ; $i <= 4 ; $i++)
            {
            $payment_due_field = 'payment'.$i.'_due';
            $paid_field = 'payment'.$i.'_paid';
            $paid = ($booking_data->$paid_field) ? 'Y' : 'N';
            $this->final_details .= '<td>'.$booking_data->$payment_due_field.' '.$paid.'</td>';
            }
        $this->final_details .= '</tr>';
        }

    $this->final_details .= '</table>';
    return $bookings;
}

//-------------------------------------------------------------------------------
// Send an email to the configured admin addresses
//
function send_admin_email($config_data, $subject, $body)
{
	$email_info = array();
	$email_info['email_to'] = $config_data->email_to;	// Admin
	$email_info['email_cc'] = $config_data->email_cc;
	$email_info['subject'] = $subject;
	$email_info['body'] = $body;
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/email_helper.php';    
	$return_message = '';
    $ret = LARP_email::sendEmail($email_info, $return_message);
    
    $log_title = $subject.' -> '.$email_info['email_to'];
	if ($ret)
        {
        $log_detail = $body.'<br>['.Text::_('COM_RENTALOTPLUS_EMAIL_ACCEPTED').']';
        $this->log_model->create_new(LARP_LOG_ADMIN_EMAIL_OK, $log_title, $log_detail);
        }
	else
        $this->log_model->create_new(LARP_LOG_EMAIL_FAIL, $log_title, '<h4 class="lad_error_msg">'.$return_message.'</h4>'.$body);
}

//-------------------------------------------------------------------------------
// Send an email to the client
//
function send_client_email($config_data, $client_email, $subject, $body)
{
	$email_info = array();
	$email_info['email_to'] = $client_email;            // Client
    $email_info['reply_to'] = $config_data->email_to;	// Admin
	$email_info['subject'] = $subject;
	$email_info['body'] = $body;
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/email_helper.php';    
	$return_message = '';
    $ret = LARP_email::sendEmail($email_info, $return_message);
    
    $log_title = $subject.' -> '.$email_info['email_to'];
	if ($ret)
        {
        $log_detail = $body.'<br>['.Text::_('COM_RENTALOTPLUS_EMAIL_ACCEPTED').']';
        $this->log_model->create_new(LARP_LOG_CLIENT_EMAIL_OK, $log_title, $log_detail);
        }
	else
        {
        $this->log_model->create_new(LARP_LOG_EMAIL_FAIL, $log_title, '<h4 class="lad_error_msg">'.$return_message.'</h4>'.$body);
        }
}

//-------------------------------------------------------------------------------
// Get an email template
// - if the template we need is missing, we create a dummy one so that the notifier can continue its run
//
function get_template($template_name, $language)
{
    $template = $this->config_model->getOne($template_name, 'name', $language);
    if ($template === false)
		{
        $this->log_model->create_new(LARP_LOG_OTHER_ERROR, Text::_('COM_RENTALOT_PLUS_NOTIFIER_ERROR_EMAIL_TEMPLATES'), $template_name);
        LARP_trace::trace("daily: missing template $template_name");
        $template = new stdClass();
        $template->subject = 'Missing: '.$template_name;
        $template->value = 'The email template "'.$template_name.'" is missing.';
		}
    return $template;
}

//-------------------------------------------------------------------------------
// Purge any old documents
// $sb_document_dir has already been resolved
//
function purge_old_documents($sb_document_dir, $dr_delete_booking_documents)
{
    $this->ignore_error = true;             // tell the error handlers not to log errors - we will handle them here
    $dir = @opendir($sb_document_dir);
    if ($dir === false)
        {
        $this->log_model->create_new(LARP_LOG_OTHER_ERROR, 'Document directory error', "The document directory either does not exist or is not readable: ".$sb_document_dir);
        unset($this->ignore_error);
        return;
        }
    $max_age_in_seconds = $dr_delete_booking_documents * 86400;
    while (($file = readdir($dir)) !== false)
        {
        if (($file == '.') or ($file == '..'))
            continue;
        if (!strstr($file,'_'))                                     // must have at least one underscore
            continue;
        $first_char = substr($file,0,1);
        if ($first_char != 'B')                                     // if it's not a booking-specific document, skip it
            continue;
        $age = time() - filemtime($sb_document_dir.'/'.$file);                           // file age in seconds
        if ($age > $max_age_in_seconds)                             // if older than max age, delete it
            {
            LARP_trace::trace('Deleting '.$sb_document_dir.'/'.$file);
            $ret = @unlink($sb_document_dir.'/'.$file);
            if (!$ret)
                {
                $this->log_model->create_new(LARP_LOG_OTHER_ERROR, 'Document directory error', "Document(s) could not be deleted from ".$sb_document_dir.'<br>Please check the directory permissions.');
                unset($this->ignore_error);
                return;
                }
            }
        }
    @closedir($dir);
    unset($this->ignore_error);
}

//-------------------------------------------------------------------------------
// returns true if we can acquire an exclusive lock on the lock file
// - the file handle cannot be local, because when the handle is destroyed, the file is unlocked
//
function acquire_lock()
{
	$app = Factory::getApplication();
	$tmp_path = $app->get('tmp_path');	// get the site temp directory from Joomla global configuration
	$lock_file_path = $tmp_path.'/rentalot_plus.lock';
	if (!file_exists($lock_file_path))
        {
        if (@touch($lock_file_path) === false)
            {
            LARP_trace::trace("Unable to create lock file $lock_file_path. Notifier cannot run.");
            return false;
            }
        }
    $this->lock_handle = @fopen($lock_file_path, 'w');
    if ($this->lock_handle === false) 
        {
        LARP_trace::trace("Unable to open lock file $lock_file_path. Notifier cannot run.");
        return false;
        }
    $ret = flock($this->lock_handle, (LOCK_EX | LOCK_NB), $wouldblock); // returns true on success or false on failure
    LARP_trace::trace("flock returned ".($ret ? 'true':'false').', '.($wouldblock ? 'true':'false'));
    if (!$ret || $wouldblock)
        return false;
    return true;
}

//-------------------------------------------------------------------------------
// release the lock
// - note that we don't delete the lock file, to ensure all tasks use the same inode
//
function release_lock()
{
    flock ($this->lock_handle, LOCK_UN);
    fclose($this->lock_handle);
}

function handle_exception($e)
{
    if (isset($this->ignore_error))
        return;
    $message = "Notifier exception: ".$e->getMessage();
    LARP_trace::trace($message);
    $this->log_model->create_new(LARP_LOG_OTHER_ERROR, '*** NOTIFIER ERROR *** [EXCEPTION] ... ', $message);
}

function handle_error($errno, $errstr, $errfile, $errline)
{
    if ($errno == 8192)     // don't report PHP deprecation error
        return;
	if ($errno == 16384)	// don't report Joomla deprecation errors
		return;
    if (isset($this->ignore_error))
        return;
    $message = "Notifier Error $errno [$errstr] line $errline of $errfile";
    LARP_trace::trace($message);
    $this->log_model->create_new(LARP_LOG_OTHER_ERROR, '*** NOTIFIER ERROR *** [RUNTIME ERROR] ... ', $message);
}

}