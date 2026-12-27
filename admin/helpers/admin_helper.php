<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 19 August 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Editor\Editor;
use Joomla\CMS\HTML\Helpers\Sidebar;
use Joomla\CMS\Uri\Uri;

define("LARP_FORM_FIELD_PATH",JPATH_ADMINISTRATOR.'/components/com_rentalotplus/fields'); 
define("LARP_FORMS_PATH", JPATH_ADMINISTRATOR.'/components/com_rentalotplus/forms_j4');

define("LARP_TRANSLATE_NONE",   '<span class="icon-cancel" style="color:red"></span>');
define("LARP_TRANSLATE_PARTIAL",'<span class="icon-checkbox-checked" style="color:orange"></span>');
define("LARP_TRANSLATE_FULL",   '<span class="icon-checkbox-checked" style="color:green"></span>');

define("IMPORT_HEADING_UNIT",         'Unit');            // Price Import/Export constants
define("IMPORT_HEADING_PUBLISHED",    'Published');
define("IMPORT_HEADING_DATE_FROM",    'Arrival Date');
define("IMPORT_HEADING_DATE_TO",      'Departure Date');
define("IMPORT_HEADING_PRICE",        'Price');
define("IMPORT_HEADING_DISCOUNTABLE", 'Discountable');
define("IMPORT_HEADING_UNIT_NAME",    'Unit Name');
define("IMPORT_COLUMN_UNIT",         0);
define("IMPORT_COLUMN_PUBLISHED",    1);
define("IMPORT_COLUMN_DATE_FROM",    2);
define("IMPORT_COLUMN_DATE_TO",      3);
define("IMPORT_COLUMN_PRICE",        4);
define("IMPORT_COLUMN_DISCOUNTABLE", 5);
define("IMPORT_COLUMN_UNIT_NAME",    6);
define("IMPORT_HEADING_PRICE_1",     'Price Tariff 1');  // optional columns, after the unit name (older files without them still work)
define("IMPORT_HEADING_PRICE_2",     'Price Tariff 2');
define("IMPORT_COLUMN_PRICE_1",      7);
define("IMPORT_COLUMN_PRICE_2",      8);
define("IMPORT_HEADING_COMMENT",     'Comment');         // optional, always the last column (after the tariff prices, if any)
define("IMPORT_MAX_ROWS", 10000);
	
class LARP_admin
{

//-------------------------------------------------------------------------------
// Construct the Booking States Filter list
//
static function bookingStateFilterList()
{
	$bookingStateFilterList = array(
		STATE_ALL                 => Text::_('COM_RENTALOTPLUS_ALL_STATUSES'),
		STATE_BOOKINGS            => Text::_('COM_RENTALOTPLUS_BOOKINGS'),			// reserved + booked + completed
		STATE_PROV_BOOKED_BLOCKED => Text::_('COM_RENTALOTPLUS_PROV_BOOKED'),		// reserved + booked + blocked
		STATE_PROVISIONAL         => Text::_('COM_RENTALOTPLUS_PROVISIONAL'),
		STATE_BOOKED              => Text::_('COM_RENTALOTPLUS_BOOKED'),
		STATE_COMPLETED           => Text::_('COM_RENTALOTPLUS_COMPLETED'),
		STATE_BLOCKED             => Text::_('COM_RENTALOTPLUS_BLOCKED'),
		STATE_INACTIVE            => Text::_('COM_RENTALOTPLUS_INACTIVE'),
		STATE_ENQUIRIES           => Text::_('COM_RENTALOTPLUS_ENQUIRIES'));
		
	return $bookingStateFilterList;
}

//-------------------------------------------------------------------------------
// Construct the Booking States list
//
static function bookingState($with_classes = false)
{
	if ($with_classes)
		$bookingState = array(
			STATE_PROVISIONAL => '<span class="rp_state_provis">'.Text::_("COM_RENTALOTPLUS_PROVISIONAL").'</span>',
			STATE_BOOKED      => '<span class="rp_state_booked">'.Text::_("COM_RENTALOTPLUS_BOOKED").'</span>',
			STATE_INACTIVE    => '<span class="rp_state_inactive">'.Text::_("COM_RENTALOTPLUS_INACTIVE").'</span>',
STATE_ENQUIRIES   => '<span class="rp_state_enquiries">'.Text::_("COM_RENTALOTPLUS_ENQUIRIES").'</span>',
			STATE_BLOCKED     => '<span class="rp_state_blocked">'.Text::_("COM_RENTALOTPLUS_BLOCKED").'</span>',
			STATE_COMPLETED   => '<span class="rp_state_complete">'.Text::_("COM_RENTALOTPLUS_COMPLETED").'</span>');
	else
		$bookingState = array(
			STATE_PROVISIONAL => Text::_("COM_RENTALOTPLUS_PROVISIONAL"),
			STATE_BOOKED      => Text::_("COM_RENTALOTPLUS_BOOKED"),
			STATE_INACTIVE    => Text::_("COM_RENTALOTPLUS_INACTIVE"),
STATE_ENQUIRIES   => Text::_("COM_RENTALOTPLUS_ENQUIRIES"),
			STATE_BLOCKED     => Text::_("COM_RENTALOTPLUS_BLOCKED"),
			STATE_COMPLETED   => Text::_("COM_RENTALOTPLUS_COMPLETED"));
	return $bookingState;
}

// -------------------------------------------------------------------------------
// get and/or set a filter state in our config table
// - if the user has selected a different value, save it as the new value
//
static function getPersistentFilterState($filter_name, $default_value = null, $type = 'none' )
{
	$return_value = $default_value;
	$db	= Factory::getDBO();
	$query = "SELECT `value` FROM `#__rentalot_plus_config`
		WHERE `category` = '".CONFIG_CATEGORY_FILTER_STATE."' AND `name` = '$filter_name'";
	$db->setQuery($query);
	$old_value = $db->loadResult();
	if (!is_null($old_value))
		$return_value = $old_value;
		
// is there a value for this filter in the get or the post data?

	$jinput = Factory::getApplication()->input;
	$new_value = $jinput->get($filter_name,null,$type);
	if (is_null($new_value))
		return $return_value;		// no, so return the old value (or the default)
	if ($new_value == $return_value)
		return $return_value;		// yes and it's the same as the value we have stored

// yes, and it is different from the old value
// if the value is not already stored, insert it, otherwise update it

	if (is_null($old_value))
		$query = "INSERT INTO `#__rentalot_plus_config`
						(`category`, `name`, `value`, `translations`) 
						VALUES ('".CONFIG_CATEGORY_FILTER_STATE."', '$filter_name', '$new_value', '')";
	else
		$query = "UPDATE `#__rentalot_plus_config`
						SET `value` = '$new_value'
						WHERE `name` = '$filter_name' AND `category` = ".CONFIG_CATEGORY_FILTER_STATE;
	$db->setQuery($query);
	$db->execute();
	return $new_value;
}

// -------------------------------------------------------------------------------
// Is the optional Danalock add-on installed, enabled and usable by the current user?
//
static function isDanalockAvailable()
{
	if (!ComponentHelper::isEnabled('com_rentalotplus_danalock'))
		return false;
	return Factory::getApplication()->getIdentity()->authorise('core.manage', 'com_rentalotplus_danalock');
}

// -------------------------------------------------------------------------------
// Draw the component sub-menu and make the current item active
//
static function addSubMenu($submenu = '')
{
	self::warnFailedEmails($submenu);
	$component_params = ComponentHelper::getParams(LARP_COMPONENT);
	$params = $component_params->toObject();	
	if (!empty($params->hide_submenu))
		return;
	Sidebar::addEntry(Text::_('COM_RENTALOTPLUS_BOOKINGS'), 'index.php?option='.LARP_COMPONENT.'&controller=booking', $submenu == 'booking');
	Sidebar::addEntry(Text::_('COM_RENTALOTPLUS_PRICES'), 'index.php?option='.LARP_COMPONENT.'&controller=price', $submenu == 'price');
	Sidebar::addEntry(Text::_('COM_RENTALOTPLUS_ENQUIRIES'), 'index.php?option='.LARP_COMPONENT.'&controller=enquiry', $submenu == 'enquiry');
	Sidebar::addEntry(Text::_('COM_RENTALOTPLUS_BOOK_SYNC'), 'index.php?option='.LARP_COMPONENT.'&controller=sync', $submenu == 'sync');
	Sidebar::addEntry(Text::_('COM_RENTALOTPLUS_REPORTS'), 'index.php?option='.LARP_COMPONENT.'&controller=report', $submenu == 'report');
	Sidebar::addEntry(Text::_('COM_RENTALOTPLUS_CONFIGURATION'), 'index.php?option='.LARP_COMPONENT.'&controller=config', $submenu == 'config');
	Sidebar::addEntry(Text::_('COM_RENTALOTPLUS_SYSTEM_LOG'), 'index.php?option='.LARP_COMPONENT.'&controller=log', $submenu == 'log');
	Sidebar::addEntry(Text::_('COM_RENTALOTPLUS_IMPORT_EXPORT'), 'index.php?option='.LARP_COMPONENT.'&controller=impex', $submenu == 'impex');
	// Optional add-on: Danalock PIN management (only shown if the component is installed, enabled and permitted)
	if (self::isDanalockAvailable())
		{
		// Text comes from our own language files; fall back to a plain label for languages without the key
		$danalock_label = Text::_('COM_RENTALOTPLUS_MENU_DANALOCK');
		if ($danalock_label == 'COM_RENTALOTPLUS_MENU_DANALOCK')
			$danalock_label = 'Danalock';
		Sidebar::addEntry($danalock_label, 'index.php?option=com_rentalotplus_danalock', $submenu == 'danalock');
		}
	Sidebar::addEntry(Text::_('COM_RENTALOTPLUS_ABOUT'), 'index.php?option='.LARP_COMPONENT.'&controller=about', $submenu == 'about');
}

// -------------------------------------------------------------------------------
// Warn if enquiries arrived without an email to the admin
// - on all our pages, until the list of enquiries has been opened
//
static function warnFailedEmails($submenu)
{
	$value = LARP_Util::get_config_value('last_enq_email_fail');
	$failed = json_decode((string) $value, true);
	if (empty($failed['count']))
		return;
	$message = sprintf(LARP_Util::text_or_english('COM_RENTALOTPLUS_ENQ_WITHOUT_EMAIL'), (int) $failed['count'],
		date('d.m.Y H:i', (int) $failed['time']), htmlspecialchars($failed['reason']));
	if ($submenu == 'enquiry')
		LARP_Util::set_config_value('last_enq_email_fail', '');
	else
		$message .= ' <a href="index.php?option='.LARP_COMPONENT.'&amp;controller=enquiry">'.Text::_('COM_RENTALOTPLUS_ENQUIRIES').'</a>';
	Factory::getApplication()->enqueueMessage($message, 'error');
}

// -------------------------------------------------------------------------------
// Draw the component menu
// - called at the start of every view
//
static function viewStart()
{
	$entries = Sidebar::getEntries();
	$component_params = ComponentHelper::getParams(LARP_COMPONENT);
	$params = $component_params->toObject();	
	if (empty($params->compact_mode))
		echo '<div class="row">';
	else
		echo '<div class="row lad-compact">';
	if (empty($entries))
		echo '<div class="col-md-12">';
	else
		{
		$sidebar = Sidebar::render();
		echo '<div id="j-sidebar-container" class="col-md-2">'.$sidebar.'</div>';
		echo '<div class="col-md-10">';
		echo '<div id="j-main-container" class="j-main-container">';
		}
}

// -------------------------------------------------------------------------------
// Called at the end of every view that calls viewStart()
//
static function viewEnd()
{
	echo "</div>";                          // close "j-main-container"
	$entries = Sidebar::getEntries();
	if (!empty($entries))
		echo "</div>";                      // close "col-md-10"
	echo "</div>";                          // close "row"
}

// ---------------------------------------------------------------------------
// Get input data based on a form definition
// - gets user input data or the defaults from the form.xml file
// By default gets data for all fieldsets, but can be restricted to one fieldset
// Any dates are automatically converted from admin_date_format_input and returned as YYYY-MM-DD
//
static function get_form_data($form_name, $fieldset_specified='')
{
	$jinput = Factory::getApplication()->input;
	$admin_date_format_input = '';
	$data = new stdClass();
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance($form_name, LARP_FORMS_PATH.'/'.$form_name.'.xml');
	$field_sets = $form->getFieldsets();
	foreach ($field_sets as $fieldset_name => $fieldset)
		{
		if ( ($fieldset_specified != '') && ($fieldset_name != $fieldset_specified) )
			continue;
		if ($fieldset_name == 'translatables')
			continue;
		$fields = $form->getFieldset($fieldset->name);
		foreach ($fields as $field)
			{
			$field_name = $field->name;
			$disabled = $form->getFieldAttribute($field_name,'disabled','');
			if ($disabled)
				continue;
			$default = $form->getFieldAttribute($field_name,'default','');
			$filter = $form->getFieldAttribute($field_name,'filter','string');
			$field_type = $form->getFieldAttribute($field_name,'type','');
			$data->$field_name = $jinput->get($field_name, $default, $filter);
			if ($field_type == 'ladcalendar')
				{
				if ($admin_date_format_input == '')
					$admin_date_format_input = LARP_Util::get_config_value('admin_date_format_input');
				$data->$field_name = LARP_Util::parse_date($data->$field_name, $admin_date_format_input);
				}
			}
		}
	return $data;
}

// -------------------------------------------------------------------------------
// Load our modal dialog support and create a button that shows a modal with an iframe
// - only used in the back end
//
static function lad_modal($title, $link)
{
    static $instance;
    if (isset($instance))
        $instance ++;
    else
        $instance = 0;
	$document = Factory::getDocument();
	$document->addScript(LARP_ADMIN_ASSETS_URL.'lad_modal.js?v=2103');
    $document->addStyleSheet(LARP_ADMIN_ASSETS_URL.'lad_modal.css?v=2103');    
    $html = '<div class="btn btn-success ladj-modal-open" data-instance="'.$instance.'">'.$title.'</div>';
    $html .= '<div id="lad_modal'.$instance.'" class="lad_modal"><div class="lad_modal-container">';
    $html .= '<iframe src="'.$link.'"></iframe>';
    $html .= '</div></div>';
    return $html;
}

//-------------------------------------------------------------------------------
// Make an info button - only used in the back end
//
static function make_info($text)
{
	HTMLHelper::_('bootstrap.popover', 'span.hasPopover', ['trigger' => 'hover focus']);
	$icon = '<span class="icon-info-circle" style="font-size:24px;color:#2a69b8;vertical-align:middle"></span>';
	$html = '<span class="hasPopover" data-bs-content="'.htmlspecialchars($text, ENT_COMPAT, 'UTF-8').'">'.$icon.'</span>';
	return $html;
}

//-------------------------------------------------------------------------------
// Return the icon for published status
//
static function published($value, $id, $link=true)
{
    if (is_object($value))
        $value = $value->published;
	if ($value)
		{
		$icon = '<span class="icon-publish lad-list-icon" style="color:#00872f"></span>';
		$task = 'unpublish';
        $text = Text::_('JLIB_HTML_UNPUBLISH_ITEM');
		}
	else
		{
		$icon = '<span class="icon-remove lad-list-icon" style="color:gray"></span>';
		$task = 'publish';
        $text = Text::_('JLIB_HTML_PUBLISH_ITEM');
		} 
    if (!$link)
        return $icon;
	return '<button type="button" class="lad-nobutton ladj-list-task" data-id="cb'.$id.'" data-task="'.$task.'">'.$icon.'</button>';
}

//---------------------------------------------------------------------------------------------
// get an instance of the Joomla editor
//
static function getEditor($editor = null)
{
    if (!class_exists('Editor'))
        LARP_trace::trace('Editor class not found');
    if (is_null($editor))
    {
        $app = Factory::getApplication();
        $editor = $app->get('editor');
    }
    return Editor::getInstance($editor);
}

//-------------------------------------------------------------------------------
// Make a checkbox with the label to the right of the checkbox
// - this one is used only for the back end
// - there is a different version for the front end
//
static function make_checkbox($name, $current_value, $label='', $extra='')
{
	if ($current_value)
		$checked = 'checked="checked" ';
	else
		$checked = '';
	$html = '<input type="checkbox" name="'.$name.'" value="1" id="'.$name.'" '.$checked.' '.$extra.'>'."\n";
	if ($label != '')
		$html .= '<label for="'.$name.'" style="display:inline-block">'.$label.'</label>';
	return $html;
}

//-------------------------------------------------------------------------------
// Make a select list for the back end
//
static function make_list($name, $current_value, $items, $extra_class='')
{
	if (empty($items))
		return '';
	$class = "form-select form-control lad-input-inline";
	if (!empty($extra_class))
		$class .= ' '.$extra_class;
	$html = '<select name="'.$name.'" id="'.$name.'" class="'.$class.'">';
	foreach ($items as $key => $value)
		{
		$selected = '';
		if ($current_value == $key)
			$selected = ' selected="selected"';
		$html .= '<option value="'.$key.'"'.$selected.'>'.$value.'</option>';
		}
	$html .= '</select>'."\n";
	return $html;
}

//-------------------------------------------------------------------------------
// Make a language tab icon
// if the $include array is empty, all translatables in the $data are checked
// if the $include array is not empty, only the items in the array are checked
//
static function make_langtab_icon($data, $tag, $include = array())
{
	if (!isset($data->_translations[$tag]))
		return LARP_TRANSLATE_NONE;

	$missing = 0;
	$used_count = 0;
	$trans_count = 0;
	foreach ($data->_translations[$tag] as $name => $translation)
		{
		if (!empty($include) && !in_array($name, $include))
			continue;
		if (!empty($data->$name))
			{
			$used_count ++;
			if (empty($translation))
				$missing ++;
			}
		if (!empty($translation))
			$trans_count ++;
		}
	if (($used_count == 0) || ($trans_count == 0))
		return LARP_TRANSLATE_NONE;
	if ($missing == 0)
		return LARP_TRANSLATE_FULL;
	return LARP_TRANSLATE_PARTIAL;	
}

//-------------------------------------------------------------------------------
// Render a fieldset with a couple of extra features
//
static function renderFieldset($form, $fieldset_name)
{
    $html = '';
    $fields = $form->getFieldset($fieldset_name);
    foreach ($fields as $field)
        {
        if ($field->getAttribute('label','') == '_')
            {
            $html .= $form->getInput($field->name);
            continue;
            }
        if ($field->getAttribute('type','') == 'editor')
            {
            $html .= $form->getLabel($field->name); 
            $html .= $form->getInput($field->name);
            continue;
            }
        $html .= $field->renderField();
        }
    return $html;
}

// -------------------------------------------------------------------------------
// Download a buffer as a file
//
static function file_download($data, $file_name, $mime_type)
{
	$data_length = strlen($data);
	while (ob_get_length() !== false)
  		ob_end_clean();
	if (function_exists('apache_setenv'))
		@apache_setenv('no-gzip', 1);
	@ini_set('zlib.output_compression', 0);
	header("Content-Description: File Transfer");
	$disposition = 'attachment; filename="'.str_replace(array('"', "\r", "\n"), '', preg_replace('/[^\x00-\x7F]+/', '_', $file_name)).'"';
	if (preg_match('/[^\x00-\x7F]/', $file_name))									// the name with umlauts etc. for all current browsers
		$disposition .= "; filename*=UTF-8''".rawurlencode($file_name);
	header('Content-Disposition: '.$disposition);
	header("Content-Type: ".$mime_type);
	header("Cache-Control: public");
	header('Pragma: public');
	header("Expires: 0");
	header("Content-Length: ".$data_length);
	header("Content-Range: bytes 0-" .($data_length - 1).'/'.$data_length);
	header("Accept-Ranges: none");
	echo $data;
	@ob_flush();
	@flush();
}

//-------------------------------------------------------------------------------
// Resolve a string and add a zero-width space in the middle so the browser can break it
//
static function str_split($str)
{
	$str = Text::_($str);
	$length = mb_strlen($str, 'UTF-8');
	if ($length <= 5)
		return $str;
	$half = intdiv($length, 2);
	return mb_substr($str, 0, $half, 'UTF-8').'&#8203;'.mb_substr($str, $half, null, 'UTF-8');
}

//-------------------------------------------------------------------------------
// Truncate a string with elipses
//
static function str_truncate($str, $max_length)
{
	if (mb_strlen($str, 'UTF-8') <= $max_length)
		return $str;
	return mb_substr($str, 0, $max_length, 'UTF-8').'...';
}

//-------------------------------------------------------------------------------
// Check if super user
//
static function check_super_user()
{
    if (Factory::getApplication()->getIdentity()->authorise('core.admin'))
		return;
	$input = Factory::getApplication()->input;
	$referrer = $input->server->getString('HTTP_REFERER');
	if (!Uri::isInternal($referrer))
		$referrer = 'index.php';
	$msg = Text::_('JGLOBAL_AUTH_ACCESS_DENIED').': '.Text::_('JACTION_ADMIN_GLOBAL').' '.Text::_('JONLY');
	$app = Factory::getApplication();
	$app->enqueueMessage($msg, 'error');
	$app->redirect($referrer);
}

}
