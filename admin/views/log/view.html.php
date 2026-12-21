<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 19 August 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;

class RentalotplusViewLog extends HtmlView
{

//-----------------------------------------------------------------------------
// Show the log list
//
function display($tpl = null)
{
	LARP_admin::addSubMenu('log');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_SYSTEM_LOG'), 'lad.png');
   	ToolbarHelper::custom('run_now', 'cog.png', 'cog_f2.png', 'COM_RENTALOTPLUS_RUN_NOW',false);
	ToolbarHelper::deleteList();
	HTMLHelper::_('bootstrap.popover', 'span.hasPopover', ['trigger' => 'hover focus']);

// get the filter states and make the filter html

	$app = Factory::getApplication();
	$search = $app->getUserStateFromRequest(LARP_COMPONENT.'.log_search','log_search','','string');
	$search	 = mb_strtolower($search);
	$limit = $app->getUserStateFromRequest(LARP_COMPONENT.'.log_limit', 'log_limit', $app->get('list_limit'), 'int');
    $limits = array('10' => '10', '20' => '20', '50' => '50', '100' => '100', '200' => '200', '500' => '500');
    if (!in_array($limit, $limits))
        $limits[$limit] = $limit;
	$limit_html = LARP_admin::make_list('log_limit', $limit, $limits, 'ladj-change-submit');					

	echo '<form method="get" name="adminForm" id="adminForm" class="lad-filterform">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" id="task" value="">';
	echo '<input type="hidden" name="boxchecked" value="0">';
	echo '<input type="hidden" name="controller" value="log">';
        
	echo '<div>&nbsp;<div class="lad-filterform-left">';
	$icon = '<span class="icon-search lad-list-icon"></span>';
	echo '<span class="hasPopover" title="'.Text::_('JSEARCH_FILTER').'" data-bs-content="'.Text::_('COM_RENTALOTPLUS_SEARCH_LOG').'">'.$icon.'</span>';
    echo ' <input type="text" name="log_search" id="log_search" class="form-control lad-input-inline" value="'.$search.'">';
    echo ' <button type="button" class="btn btn-primary ladj-click-submit">'.Text::_('COM_RENTALOTPLUS_GO').'</button>';
	echo '</div>';
	echo '<div class="lad-filterform-right">';
	echo $limit_html;
    echo ' <button type="button" class="btn btn-primary ladj-click-submit" data-task="reset_search">'.Text::_('JSEARCH_RESET').'</button>';
	echo '</div></div>';

	echo '<table class="table table-striped">';
	echo '<thead><tr>';
	echo '<th style="text-align:center;width:20px"><input type="checkbox" name="toggle" class="form-check-input ladj-check-all"></th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_DATE_TIME').'</th>';
	echo '<th style="width:42px"></th>';  // icon
	echo '<th>'.Text::_('JGLOBAL_DESCRIPTION').'</th>';
	echo '</tr></thead>';
    
	echo '<tbody>';
    $i = 0;
	foreach ($this->log_list as $row) 
		{
        $log_type_info = $this->get_info($row);
		$link = LARP_COMPONENT_LINK.'&task=edit&controller=log&cid[]='.$row->id;
		$checked = HTMLHelper::_('grid.id', $i, $row->id);
        if ($log_type_info['error'])
            echo '<tr class="lad-row-error">';
        else
    		echo "<tr>";
		echo '<td style="text-align:center">'.$checked.'</td>';
        if (empty($row->detail))
    		echo '<td>'.$row->date_time.'</td>';
        else
    		echo '<td>'.HTMLHelper::link($link, $row->date_time).'</td>';
		echo '<td style="text-align:center">'.$log_type_info['icon'].'</td>';
        if (empty($row->detail))
            echo '<td>'.$log_type_info['title'].'</td>';
        else
            echo '<td>'.HTMLHelper::link($link, $log_type_info['title']).'</td>';
		echo "</tr>";
		$i ++;
		}
        
	echo '</tbody>';
	echo '<tfoot><tr><td colspan="4">'.$this->pagination->getListFooter().'</td></tr></tfoot>';
    echo '</table></form>';
	LARP_admin::viewEnd();
}

//-----------------------------------------------------------------------------
// Show a single log entry
//
function edit($tpl = null)
{
	LARP_admin::addSubMenu('log');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_SYSTEM_LOG'), 'lad.png');
    if ($this->log_data->log_type == LARP_LOG_CHECKOUT_STRUCT)
		ToolbarHelper::custom('convert', 'forward', 'forward_f2', 'COM_RENTALOTPLUS_CONVERT_TO_BOOKING',false);
	ToolbarHelper::cancel();		

	echo '<form method="post" name="adminForm" id="adminForm">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="id" value="'.$this->log_data->id.'">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="controller" value="log">';
    echo '</form>';

    $log_type_info = $this->get_info($this->log_data);
	echo '<h3>'.$this->log_data->date_time.' - '.$log_type_info['title'].'</h3>';
    if ($this->log_data->log_type == LARP_LOG_CHECKOUT_STRUCT)
        echo $this->format_booking_data();
    else
        echo '<div class="rp_log_entry">'.InputFilter::getInstance()->clean($this->log_data->detail, 'html').'</div>';
	LARP_admin::viewEnd();
}

//-----------------------------------------------------------------------------
// Get the default title and icon for a log entry type
//
function get_info($data)
{
    $log_type_info = array();
    $log_type_info['error'] = false;
    switch ($data->log_type)
        {
        case LARP_LOG_NOTIFIER_START:
            $log_type_info['icon'] = '<span class="icon-clock lad-list-icon" style="color:#145ac7"></span>';
            $log_type_info['title'] = Text::_('COM_RENTALOTPLUS_NOTIFIER_START');
            break;
        case LARP_LOG_OK:
            $log_type_info['icon'] = '<span class="icon-publish lad-list-icon" style="color:#00872f"></span>';
            $log_type_info['title'] = $data->title;
            break;
        case LARP_LOG_INFO:
            $log_type_info['icon'] = '<span class="icon-info-circle lad-list-icon" style="color:#1e88e5"></span>';
            $log_type_info['title'] = $data->title;
            break;
        case LARP_LOG_OTHER_ERROR:
            $log_type_info['icon'] = '<span class="icon-warning-2 lad-list-icon" style="color:red"></span>';
            $log_type_info['title'] = $data->title;
            $log_type_info['error'] = true;
            break;
        case LARP_LOG_ADMIN_EMAIL_OK:
            $log_type_info['icon'] = '<span class="icon-mail lad-list-icon" style="color:brown"></span>';
            $log_type_info['title'] = $data->title;
            break;
        case LARP_LOG_EMAIL_FAIL:
            $log_type_info['icon'] = '<span class="icon-mail lad-list-icon" style="color:red"></span>';
            $log_type_info['title'] = strtoupper(Text::_('COM_RENTALOTPLUS_EMAIL_FAILED')).': '.$data->title;
            $log_type_info['error'] = true;
            break;
        case LARP_LOG_EXCHANGE_RATE_UPDATE_OK:
            $log_type_info['icon'] = '<span class="icon-download lad-list-icon" style="color:green"></span>';
            $log_type_info['title'] = Text::_('COM_RENTALOTPLUS_NOTIFIER_RATE_UPDATE_OK');
            break;
        case LARP_LOG_EXCHANGE_RATE_UPDATE_FAIL:
            $log_type_info['icon'] = '<span class="icon-download lad-list-icon" style="color:red"></span>';
            if (empty($data->title))
                $log_type_info['title'] = Text::_('COM_RENTALOTPLUS_NOTIFIER_RATE_UPDATE_FAIL');
            else
                $log_type_info['title'] = $data->title;
            $log_type_info['error'] = true;
            break;
        case LARP_LOG_DATABASE_ERROR:
            $log_type_info['icon'] = '<span class="icon-database lad-list-icon" style="color:red"></span>';
            $log_type_info['title'] = Text::_('COM_RENTALOTPLUS_DATABASE_ERROR').' '.$data->title;
            $log_type_info['error'] = true;
            break;
        case LARP_LOG_SYNC_EXPORT:
            $log_type_info['icon'] = '<span class="icon-upload lad-list-icon" style="color:#1e88e5"></span>';
            $log_type_info['title'] = $data->title;
            break;
        case LARP_LOG_CLIENT_EMAIL_OK:
            $log_type_info['icon'] = '<span class="icon-mail lad-list-icon" style="color:green"></span>';
            $log_type_info['title'] = $data->title;
            break;
        case LARP_LOG_PAYMENT_EVENT:
            $log_type_info['icon'] = '<span class="icon-credit lad-list-icon" style="color:#1e88e5"></span>';
            $log_type_info['title'] = $data->title;
            break;
        case LARP_LOG_DOCUMENT_CREATE:
            $log_type_info['icon'] = '<span class="icon-file-2 lad-list-icon" style="color:green"></span>';
            $log_type_info['title'] = $data->title;
            break;
        case LARP_LOG_SYNC_IMPORT:
            $log_type_info['icon'] = '<span class="icon-download lad-list-icon" style="color:green"></span>';
            $log_type_info['title'] = $data->title;
            break;
        case LARP_LOG_SYNC_ERROR:
            $log_type_info['icon'] = '<span class="icon-puzzle lad-list-icon" style="color:red"></span>';
            $log_type_info['title'] = $data->title;
            $log_type_info['error'] = true;
            break;
        case LARP_LOG_CHECKOUT:				    // old checkout logs were text
        case LARP_LOG_CHECKOUT_STRUCT:			// new checkout logs are the booking record structure
            $log_type_info['icon'] = '<span class="icon-cart lad-list-icon" style="color:#1e88e5"></span>';
            $log_type_info['title'] = $data->title;
            break;
        default:
            $log_type_info['icon'] = '<span class="icon-unpublish lad-list-icon"></span>';
            $log_type_info['title'] = '?';
            break;
        }
    return $log_type_info;
}

//-----------------------------------------------------------------------------
// Format a LARP_LOG_CHECKOUT_STRUCT
//
function format_booking_data()
{
    $data = unserialize($this->log_data->detail, ['allowed_classes' => ['stdClass']]);
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('booking_form', LARP_FORMS_PATH.'/booking.xml');
    $html = '';

// Details

    $html .= '<fieldset class="lad-fieldset lad-border width-auto lad-left">';
    $html .= '<legend>'.Text::_('COM_RENTALOTPLUS_DETAILS').'</legend><table class="log_details width-auto">';
    $fields = $form->getFieldset('details_1');
    $html .= '<table class="log_details width-auto">';
    foreach ($fields as $field)
        {
        $field_name = $field->name;
        $label = Text::_($form->getFieldAttribute($field_name,'label',''));
        if (isset($data->booking_data->$field_name))
            $html .= '<tr><td>'.$label.'</td><td>'.$data->booking_data->$field_name.'</td></tr>';
        }
    $fields = $form->getFieldset('details_2');
    foreach ($fields as $field)
        {
        $field_name = $field->name;
        $label = Text::_($form->getFieldAttribute($field_name,'label',''));
        if (isset($data->booking_data->$field_name))
            $html .= '<tr><td>'.$label.'</td><td>'.$data->booking_data->$field_name.'</td></tr>';
        }
    if (!empty($data->info->client_ip))
        $html .= '<tr><td>IP address</td><td>'.$data->info->client_ip.'</td></tr>';
    $html .= '</table></fieldset>';

// payments

    $html .= '<fieldset class="lad-fieldset lad-border width-auto lad-left">';
    $html .= '<legend>'.Text::_('COM_RENTALOTPLUS_PAYMENTS').'</legend><table class="log_details width-auto">';
    $fields = $form->getFieldset('payments_1');
    $html .= '<table class="log_details width-auto">';
    foreach ($fields as $field)
        {
        $field_name = $field->name;
        $label = Text::_($form->getFieldAttribute($field_name,'label',''));
        if (isset($data->booking_data->$field_name))
            $html .= '<tr><td>'.$label.'</td><td>'.$data->booking_data->$field_name.'</td></tr>';
        }
    $html .= '<tr><td>'.Text::_('COM_RENTALOTPLUS_PRICE_NOTES').'</td><td>'.nl2br($data->booking_data->price_notes).'</td></tr>';
    $html .= '<tr><td>'.Text::_('COM_RENTALOTPLUS_TOURIST_TAX').'</td><td>'.nl2br($data->booking_data->tourist_tax_detail).'</td></tr>';
    $html .= '</table>';
    $html .= '<br><h4>'.Text::_('COM_RENTALOTPLUS_CONFIG_SCHEDULE_NAME').'</h4>';
    $html .= '<table class="log_details width-auto">';
    $html .= '<tr><td>#</td><td>'.Text::_('COM_RENTALOTPLUS_DUE_DATE').'</td><td>'.Text::_('COM_RENTALOTPLUS_AMOUNT').'</td></tr>';
	for ($i=1; $i <= 4; $i++)
		{
		$html .= '<tr><td>'.$i.'</td>';
        $field = 'payment'.$i.'_due';
		$html .= '<td>'.$data->booking_data->$field.'</td>';
        $field = 'payment'.$i.'_amount';
		$html .= '<td>'.$data->booking_data->$field.'</td>';
		$html .= '</tr>';
		}
    $html .= '</table></fieldset>';

// notes and user defined fields

    $notes = false;
    $notes_html = '<fieldset class="lad-fieldset lad-border width-auto lad-left">';
    $notes_html .= '<legend>'.Text::_('COM_RENTALOTPLUS_NOTES').'</legend><table class="log_details width-auto">';
    $notes_html .= '<table class="log_details width-auto">';
    if (!empty($data->booking_data->comments))
        {
        $notes_html .= '<tr><td>'.Text::_('COM_RENTALOTPLUS_BOOKING_NOTES').'</td><td>'.nl2br($data->booking_data->comments).'</td></tr>';
        $notes = true;
        }
	if (($this->config_data->udf_list_opt != LARP_FIELD_DISABLED) && ($this->config_data->udf_list_prompt != ''))
		{
        $label = $this->config_data->udf_list_prompt;
        $notes_html .= '<tr><td>'.$label.'</td><td>'.$data->booking_data->udl1.'</td></tr>';
        $notes = true;
		}
	for ($i = 1; $i <= 5; $i++)
		{
		$config_opt = 'udf_opt'.$i;
		$config_prompt = 'udf_prompt'.$i;
		$field_name = 'udf'.$i;
        if (($this->config_data->$config_opt != LARP_FIELD_DISABLED) && ($this->config_data->$config_prompt != ''))
            if (isset($data->booking_data->$field_name))
                {
                $label = $this->config_data->$config_prompt;
                $notes_html .= '<tr><td>'.$label.'</td><td>'.$data->booking_data->$field_name.'</td></tr>';
                $notes = true;
                }
		}
    $notes_html .= '</table></fieldset>';
    if ($notes)
        $html .= $notes_html;

// extras

    $html .= '<fieldset class="lad-fieldset lad-border width-auto lad-left">';
    $html .= '<legend>'.Text::_('COM_RENTALOTPLUS_EXTRAS').'</legend>';
	$extra_text = '';
	foreach ($data->extras_data as $extra)
		if ($extra['equantity'] > 0)
			$extra_text .= '<tr><td>'.$extra['extra_name'].'</td><td>'.$extra['equantity'].'</td><td>'.$data->booking_data->currency.' '.$extra['total_price'].'</td></tr>';
	if ($extra_text == '')
		$html .= Text::_('JNONE');
    else
        $html .= '<table class="log_details width-auto">'.$extra_text.'</table>';
    $html .= '</fieldset>';

// if trace is on, show raw data

    if (LARP_trace::tracing())
        {
        $html .= '<br style="clear:left"><h3>Raw Data</h3>';
        $html .= '<pre style="font-size:small">'.print_r($data,true).'</pre>';
        }
    return $html;
}

}