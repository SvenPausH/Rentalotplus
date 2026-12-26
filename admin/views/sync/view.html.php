<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 13 June 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Toolbar\ToolbarHelper;

class RentalotplusViewSync extends HtmlView
{

//-------------------------------------------------------------------------------
// Display the list of sync tasks
//
function display($tpl = null)
{
	LARP_admin::addSubMenu('sync');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_SYNC_TASKS'), 'lad.png');
	ToolbarHelper::custom('new_ical_import', 'save-new.png', 'save-new.png', 'COM_RENTALOTPLUS_ICAL_IMPORT', false);
	ToolbarHelper::custom('new_ical_export', 'save-new.png', 'save-new.png',    'COM_RENTALOTPLUS_ICAL_EXPORT', false);
	ToolbarHelper::custom('new_carddav', 'save-new.png', 'save-new.png', 'COM_RENTALOTPLUS_CARDDAV', false);
	ToolbarHelper::editList();
	ToolbarHelper::publishList();
	ToolbarHelper::unpublishList();
	ToolbarHelper::custom('copy', 'copy.png', 'copy_f2.png', 'COM_RENTALOTPLUS_COPY', true);
	ToolbarHelper::deleteList();
	ToolbarHelper::cancel('cancellist');
	HTMLHelper::_('bootstrap.tooltip', 'span.hasTooltip', ['trigger' => 'hover focus']);

// get the filter states and create the filter lists	

	$app = Factory::getApplication();
	$filter_state = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
	$filter_type = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_type','filter_type','','word');
	$filter_order = $app->getUserStateFromRequest(LARP_COMPONENT.'.sfilter_order', 'filter_order', 'NAME');
	$filter_order_Dir = $app->getUserStateFromRequest(LARP_COMPONENT.'.sfilter_order_Dir', 'filter_order_Dir', 'ASC');
	$states = array();
	$states[''] = Text::_('COM_RENTALOTPLUS_ALL_STATUSES');
	$states['P'] = Text::_('JPUBLISHED');
	$states['U'] = Text::_('JUNPUBLISHED');
	$types = array();
	$types[''] = Text::_('JALL');
	$types['IE'] = Text::_('COM_RENTALOTPLUS_ICAL_EXPORT');
	$types['II'] = Text::_('COM_RENTALOTPLUS_ICAL_IMPORT');
	$types['CD'] = Text::_('COM_RENTALOTPLUS_CARDDAV');
	$state_filter_html = LARP_admin::make_list('filter_state', $filter_state, $states, 'ladj-change-submit');
	$type_filter_html = LARP_admin::make_list('filter_type', $filter_type, $types, 'ladj-change-submit');
	$numrows = count($this->sync_list);
        
// Show the list

	echo '<form method="get" name="adminForm" id="adminForm" class="lad-filterform">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="boxchecked" value="0">';
	echo '<input type="hidden" name="controller" value="sync">';
	echo '<input type="hidden" name="filter_order" value="'.$filter_order.'">';
	echo '<input type="hidden" name="filter_order_Dir" value="'.$filter_order_Dir.'">';
	echo '<div>&nbsp;<div class="lad-filterform-left"></div>';
	echo '<div class="lad-filterform-right">';
    echo $type_filter_html.' '.$state_filter_html;
    echo ' <button type="button" class="btn btn-primary ladj-click-submit" data-task="reset_search">'.Text::_('JSEARCH_RESET').'</button>';
	echo '</div></div>';
	echo '<table class="table table-striped">';
	echo '<thead><tr>';
	echo '<th style="text-align:center;width:20px">'.HTMLHelper::_('grid.sort', 'JGLOBAL_FIELD_ID_LABEL', 'ID', $filter_order_Dir, $filter_order).'</th>';
	echo '<th style="text-align:center;width:20px"><input type="checkbox" name="toggle" class="form-check-input ladj-check-all"></th>';
	echo '<th style="text-align:center">'.HTMLHelper::_('grid.sort', LARP_admin::str_split('JPUBLISHED'), 'PUBLISHED', $filter_order_Dir, $filter_order).'</th>';
	echo '<th>'.HTMLHelper::_('grid.sort', 'COM_RENTALOTPLUS_TYPE', 'TYPE', $filter_order_Dir, $filter_order).'</th>';
	echo '<th>'.HTMLHelper::_('grid.sort', 'COM_RENTALOTPLUS_NAME', 'NAME', $filter_order_Dir, $filter_order).'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_UNITS').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_LAST_RUN_TIME').'</th>';
	echo '</tr></thead>';
    echo '<tbody>';
	for ($i=0; $i < $numrows; $i++) 
		{
		$row = $this->sync_list[$i];
		$link = LARP_COMPONENT_LINK.'&task=edit&controller=sync&id='.$row->id;
		$checked = HTMLHelper::_('grid.id', $i, $row->id);
		$published = LARP_admin::published($row, $i);
        $sync_info = self::sync_info($row->type);
        $unit_name = $this->list_unit_name($row);
        $class = '';
        $sync_type = $sync_info['icon'].' '.HTMLHelper::link($link, $sync_info['name']);
        if (($row->type == LARP_SYNC_ICAL_IMPORT) && ($row->state != LARP_SYNC_IMPORT_OK))
            {
            $sync_type .= ' <span class="icon-notification-2 hasTooltip" style="font-size:18px;color:red" title="'.$row->notes.'"></span>';
            $class = ' class="lad-row-error"';
            }
		echo '<tr'.$class.'>';
		echo '<td style="text-align:center">'.HTMLHelper::link($link, $row->id).'</td>';
		echo '<td style="text-align:center">'.$checked.'</td>';
		echo '<td style="text-align:center">'.$published.'</td>';
		echo '<td>'.$sync_type.'</td>';
		echo '<td>'.HTMLHelper::link($link, $row->sync_name).'</td>';
		echo '<td>'.$unit_name.'</td>';
		echo '<td>'.$row->last_time.'</td>';
		echo "</tr>\n";
		}
	echo '</tbody></table></form>';
	LARP_admin::viewEnd();
}

function list_unit_name($row)
{
    if (empty($row->unit_list) && ($row->type == LARP_SYNC_ICAL_IMPORT))
        return Text::_('COM_RENTALOTPLUS_FROM_LOCATION');
    if (empty($row->unit_list) && (($row->type == LARP_SYNC_ICAL_EXPORT) || ($row->type == LARP_SYNC_CARDDAV)))
        return Text::_('COM_RENTALOTPLUS_ALL_UNITS');
    if (strstr($row->unit_list, ','))
        return $row->unit_list;
    if (isset($this->unit_list[$row->unit_list]))
        return $this->unit_list[$row->unit_list];
    return $row->unit_list;    
}

//-------------------------------------------------------------------------------
// Edit a sync task
//
function edit()
{
	LARP_admin::viewStart();
    $sync_info = self::sync_info($this->sync_object->type);
	if (empty($this->sync_object->id))
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.$sync_info['name'].' ['.Text::_('JTOOLBAR_NEW').']', 'lad.png');
	else
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.$sync_info['name'].' '.$this->sync_object->id, 'lad.png');
	ToolbarHelper::apply();
	ToolbarHelper::save();
    if ($sync_info['input'] && ($this->sync_object->id > 0))
        {
    	ToolbarHelper::custom('import_preview', 'search.png', '', 'COM_RENTALOTPLUS_PREVIEW',false);
    	ToolbarHelper::custom('import_now', 'upload.png', '', 'COM_RENTALOTPLUS_IMPORT_NOW',false);
    	ToolbarHelper::custom('import_download', 'download.png', 'download.png', Text::_('COM_RENTALOTPLUS_DOWNLOAD'), false);
        }
    if (($this->sync_object->type == LARP_SYNC_CARDDAV) && ($this->sync_object->id > 0))
        {
    	ToolbarHelper::custom('carddav_preview', 'search.png', '', 'COM_RENTALOTPLUS_PREVIEW',false);
    	ToolbarHelper::custom('carddav_new_password', 'key.png', '', 'COM_RENTALOTPLUS_CARDDAV_NEW_PASSWORD',false);
        }
    elseif (!$sync_info['input'] && ($this->sync_object->id > 0))
        {
    	ToolbarHelper::custom('export_preview', 'search.png', '', 'COM_RENTALOTPLUS_PREVIEW',false);
    	ToolbarHelper::custom('export_download', 'download.png', 'download.png', Text::_('COM_RENTALOTPLUS_DOWNLOAD'), false);
        }
	ToolbarHelper::cancel();

// load the form definition and bind the data to the form

	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('sync_edit', LARP_FORMS_PATH.'/'.$sync_info['form']);
    if ($this->sync_object->type == LARP_SYNC_CARDDAV)
        $this->sync_object->url = self::carddav_url();
    elseif (!$sync_info['input'])
        {
    	$lang_info = LARP_Util::get_lang_info('SITE');
        $this->sync_object->url = Uri::root().'index.php?format=raw'.$lang_info['url_param'].'&tmpl=component&option=com_rentalotplus&syncid='.$this->sync_object->id;
        if (!empty($this->sync_object->secret_key))
            $this->sync_object->url .= '&k='.$this->sync_object->secret_key;
        }
	$form->bind($this->sync_object);
    if ($this->sync_object->type == LARP_SYNC_CARDDAV)
        {
        if (!empty($this->new_password))         // just generated: shown this one time only
            $password_info = '<strong style="font-family:monospace;font-size:1.2em">'.htmlspecialchars($this->new_password).'</strong>'.
                ' <span class="icon-copy hasTooltip ladj-copy-to-clipboard" data-value="'.htmlspecialchars($this->new_password).'" title="'.Text::_('COM_RENTALOTPLUS_COPY').'" style="cursor:pointer;margin-left:5px;color:green"></span>'.
                '<br>'.Text::_('COM_RENTALOTPLUS_CARDDAV_PASSWORD_ONCE');
        elseif (empty($this->sync_object->id))
            $password_info = Text::_('COM_RENTALOTPLUS_CARDDAV_PASSWORD_AFTER_SAVE');
        else
            $password_info = Text::_('COM_RENTALOTPLUS_CARDDAV_PASSWORD_HIDDEN');
        $form->setValue('password_info', null, $password_info);
        }
    if (!$sync_info['input'])        // output only ..
        {
        if (empty($this->sync_object->id))  // new task, no url yet
            $form->removeField('url');
        else
            {
            Text::script('COM_RENTALOTPLUS_COPIED');	    
            HTMLHelper::_('bootstrap.tooltip', 'span.hasTooltip', ['trigger' => 'hover focus']);
            $html_link = '<a href="'.htmlspecialchars($this->sync_object->url).'" target="_blank">'.$this->sync_object->url.'</a>';
            $copy_icon = '<span class="icon-copy hasTooltip ladj-copy-to-clipboard" data-value="'.$this->sync_object->url.'" title="'.Text::_('COM_RENTALOTPLUS_COPY').'" style="cursor:pointer;margin-right:5px;color:green"></span>';
            $field_value = $copy_icon.$html_link;
            $form->setValue('url', null, $field_value);	
            }
        }
    if ($this->sync_object->last_time == 'NULL')
        $form->setValue('last_time', null, '');
	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="id" value="'.$this->sync_object->id.'">';
	echo '<input type="hidden" name="type" value="'.$this->sync_object->type.'">';
	echo '<input type="hidden" name="controller" value="sync">';
	echo '<input type="hidden" name="task" value="">';
    if (($this->sync_object->type == LARP_SYNC_ICAL_IMPORT) && !empty($this->sync_object->notes))
        echo '<div class="alert alert-error"><h4>'.Text::_('COM_RENTALOTPLUS_SYNC_ERRORS').'</h4>'.$this->sync_object->notes.'</div>';
	echo '<fieldset class="lad-fieldset lad-half">';
	echo $form->renderFieldset('details');  
	echo '</fieldset>';
    if ($this->task == 'carddav_preview')
        {
    	echo '<fieldset class="lad-fieldset lad-half">';
        $this->show_carddav_preview($this->contact_list);
    	echo '</fieldset>';
        }
    if ($this->task == 'export_preview')
        {
    	echo '<fieldset class="lad-fieldset lad-half">';
        $this->show_export_preview($this->booking_list, $this->sync_object->name_option);
    	echo '</fieldset>';
        }
    if (($this->task == 'import_preview') || ($this->task == 'import_now'))
        {
    	echo '<fieldset class="lad-fieldset width-auto">';
        $this->show_import_preview($this->booking_list, $this->sync_object->unit_list);
    	echo '</fieldset>';
        }
    echo '</form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// show the export preview
//
function show_export_preview($bookings, $name_option)
{
    $count = count($bookings);
    if ($count > 200)
        $num_shown = 200;
    else
        $num_shown = $count;
    echo '<table class="table table-striped table-bordered table-condensed width-auto">';
	echo '<tr><th colspan="6">'.Text::sprintf('COM_RENTALOTPLUS_RECORDS_X_OF_X',$num_shown,$count).'</th></tr>';
    echo '<tr><th>'.Text::_('COM_RENTALOTPLUS_ARRIVAL').'</th><th>'.Text::_('COM_RENTALOTPLUS_DEPARTURE');
    echo '</th><th>'.Text::_('COM_RENTALOTPLUS_STATE').'</th><th>'.Text::_('COM_RENTALOTPLUS_UNIT').'</th><th>'.Text::_('COM_RENTALOTPLUS_NAME').'</th></tr>';
    $i = 0;
    foreach ($bookings as $booking)
        {
        $state = LARP_Util::getBookingState($booking->state);
        switch ($name_option)
            {
            case LARP_SYNC_NAME_FULL:
                $client_name = LARP_Util::full_name($booking->salutation, $booking->forenames, $booking->surname);
                break;
            case LARP_SYNC_NAME_INITIALS:
                $client_name = LARP_Util::full_name($booking->salutation, mb_substr($booking->forenames, 0, 1, 'UTF-8'), mb_substr($booking->surname, 0, 1, 'UTF-8'));
                break;
            case LARP_SYNC_NAME_REF:
                $client_name = Text::_('COM_RENTALOTPLUS_BOOKING').' '.$booking->booking_ref;
                break;
            }
        echo '<tr><td>'.$booking->date_from.'</td><td>'.$booking->date_to.
            '</td><td>'.$state.'</td><td>'.$booking->unit_name.'</td><td>'.$client_name.'</tr>';
        if ($i++ == 200)
            break;
        }
    echo '</table>';
}

//-------------------------------------------------------------------------------
// The address of the CardDAV address book
// The same for all address books: the login decides which address book a client gets.
// task is the last parameter because some clients (e.g. Fritzbox) append a slash
//
static function carddav_url()
{
    return Uri::root().'index.php?option=com_rentalotplus&task=carddav';
}

//-------------------------------------------------------------------------------
// show the contacts of a CardDAV address book as the clients will get them
//
function show_carddav_preview($contacts)
{
    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/carddav_server.php';
    $count = count($contacts);
    echo '<table class="table table-striped table-bordered table-condensed width-auto">';
	echo '<tr><th colspan="7">'.Text::sprintf('COM_RENTALOTPLUS_RECORDS_X_OF_X', $count, $count).'</th></tr>';
    echo '<tr><th>'.Text::_('COM_RENTALOTPLUS_ARRIVAL').'</th><th>'.Text::_('COM_RENTALOTPLUS_DEPARTURE').'</th><th>'.Text::_('COM_RENTALOTPLUS_STATE').
        '</th><th>'.Text::_('COM_RENTALOTPLUS_NAME').'</th><th>'.Text::_('COM_RENTALOTPLUS_CARDDAV_PHONE').'</th><th>'.Text::_('COM_RENTALOTPLUS_CARDDAV_MOBILE').
        '</th><th>'.Text::_('COM_RENTALOTPLUS_EMAIL').'</th></tr>';
    foreach ($contacts as $c)
        {
        $card = LARP_carddav_server::contact_fields($c);
        echo '<tr><td>'.$c->date_from.'</td><td>'.$c->date_to.'</td><td>'.LARP_Util::getBookingState($c->state).
            '</td><td>'.htmlspecialchars(trim($card['firstname'].' '.$card['lastname'])).
            '</td><td>'.self::phone_cell($c->phone_home, $card['phone']).
            '</td><td>'.self::phone_cell($c->phone_mobile, $card['mobile']).
            '</td><td>'.htmlspecialchars($card['email']).'</td></tr>';
        }
    echo '</table>';
}

// show the number as the clients get it; mark numbers that could not be converted
static function phone_cell($original, $converted)
{
    if (trim($original) == '')
        return '';
    if ($converted == '')
        return '<span style="color:red" class="hasTooltip" title="'.Text::_('COM_RENTALOTPLUS_CARDDAV_PHONE_INVALID').'">'.htmlspecialchars($original).'</span>';
    return htmlspecialchars($converted);
}

//-------------------------------------------------------------------------------
// show the import preview
//
function show_import_preview($bookings, $sync_unit_list)
{
    if (empty($bookings))
        return;
    $count = count($bookings);
    if ($count > 200)
        $num_shown = 200;
    else
        $num_shown = $count;
	HTMLHelper::_('bootstrap.tooltip', 'span.hasTooltip', ['trigger' => 'hover focus']);
    echo '<p><table class="table table-striped table-bordered table-condensed width-auto">';
	echo '<tr><th colspan="6">'.Text::sprintf('COM_RENTALOTPLUS_RECORDS_X_OF_X',$num_shown,$count).'</th></tr>';
    echo '<tr><th></th><th>'.Text::_('COM_RENTALOTPLUS_ARRIVAL').'</th><th>'.Text::_('COM_RENTALOTPLUS_DEPARTURE');
    echo '</th><th>'.Text::_('COM_RENTALOTPLUS_STATE').'</th><th>'.Text::_('COM_RENTALOTPLUS_UNIT').'</th><th>'.Text::_('COM_RENTALOTPLUS_NAME').'</th></tr>';
    $i = 0;
    foreach ($bookings as $booking)
        {
        $state = LARP_Util::getBookingState($booking['status']);
        if (empty($sync_unit_list))                // the "From SUMMARY" option
            {
            $unit = $booking['unit'];       // get unit name from file
            if ($unit == '')
                $unit = Text::_('JNONE');
            }
        else
            $unit = $this->unit_list[$sync_unit_list];
        if (!in_array($unit,$this->unit_list))
            $unit = '<span style="color:red;">'.$unit.'</span>';
        $attribs = '';
        switch ($booking['action'])
            {
            case LARP_SYNC_ACTION_NEW:           $attribs = 'class="icon-new hasTooltip" style="color:green"'; break;
            case LARP_SYNC_ACTION_NO_CHANGE:     $attribs = 'class="icon-publish hasTooltip" style="color:green"'; break;
            case LARP_SYNC_ACTION_UPDATE_STATUS: $attribs = 'class="icon-redo hasTooltip" style="color:green"'; break;
            case LARP_SYNC_ACTION_ERROR:         $attribs = 'class="icon-unpublish hasTooltip" style="color:red"'; break;
            case LARP_SYNC_ACTION_OVERLAP:       $attribs = 'class="icon-unpublish hasTooltip" style="color:red"'; break;
            case LARP_SYNC_ACTION_IGNORE:        $attribs = 'class="icon-delete hasTooltip"'; break;
            }
        $icon_html = '<span title="'.$booking['message'].'" '.$attribs.'></span>';
        echo '<tr><td>'.$icon_html.'</td><td>'.$booking['date_from'].'</td><td>'.$booking['date_to'].
            '</td><td>'.$state.'</td><td>'.$unit.'</td><td>'.$booking['name'].'</tr>';
        if ($i++ == 200)
            break;
        }
    echo '</table></p>';
}

//-------------------------------------------------------------------------------
// get details for the sync type
//
static function sync_info($sync_type)
{
    $info = array();
    $info['name'] = '';
	switch ($sync_type)
        {
        case LARP_SYNC_ICAL_EXPORT: 
            $info['name'] = Text::_('COM_RENTALOTPLUS_ICAL_EXPORT'); 
            $info['icon'] = '<span class="icon-upload lad-list-icon" style="color:#1e88e5"></span>';
            $info['form'] = 'icalexport.xml';
            $info['input'] = false;
           break;
        case LARP_SYNC_CARDDAV:
            $info['name'] = Text::_('COM_RENTALOTPLUS_CARDDAV');
            $info['icon'] = '<span class="icon-address lad-list-icon" style="color:#2e7d32"></span>';
            $info['form'] = 'carddav.xml';
            $info['input'] = false;
           break;
        case LARP_SYNC_ICAL_IMPORT: 
            $info['name'] = Text::_('COM_RENTALOTPLUS_ICAL_IMPORT'); 
            $info['icon'] = '<span class="icon-download lad-list-icon" style="color:brown"></span>';
            $info['form'] = 'icalimport.xml';
            $info['input'] = true;
           break;
        }
    return $info;
}

}