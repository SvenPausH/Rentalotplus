<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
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
use Joomla\CMS\Toolbar\ToolbarHelper;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/date_pickers.php';

class RentalotplusViewPrice extends HtmlView
{

//-------------------------------------------------------------------------------
// Show the list of prices
//
function display($tpl = null)
{
	LARP_admin::addSubMenu('price');
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_PRICES'), 'lad.png');
	ToolbarHelper::addNew();
	ToolbarHelper::custom('edit_all', 'edit.png', 'edit_f2.png', 'COM_RENTALOTPLUS_EDIT_ALL',false);
	ToolbarHelper::publishList();
	ToolbarHelper::unpublishList();
	ToolbarHelper::custom('discount', 'smiley-2.png', 'smiley-2_f2.png', 'COM_RENTALOTPLUS_DISCOUNT',true);
	ToolbarHelper::custom('undiscount', 'smiley-sad-2.png', 'smiley-sad-2_f2.png', 'COM_RENTALOTPLUS_DISCOUNT_NO',true);
	ToolbarHelper::custom('export_csv', 'download.png', 'export', 'COM_RENTALOTPLUS_EXPORT', false);
	ToolbarHelper::custom('import_csv', 'upload.png', 'upload_f2.png', 'COM_RENTALOTPLUS_IMPORT', false);
	ToolbarHelper::custom('clone_price', 'copy.png', 'copy_f2.png', 'COM_RENTALOTPLUS_CLONE',false);
	ToolbarHelper::custom('check_gaps', 'calendar.png', 'calendar.png', 'COM_RENTALOTPLUS_PRICE_GAPS_CHECK', false);
	ToolbarHelper::custom('price_report', 'chart.png', 'chart.png', 'COM_RENTALOTPLUS_PRICE_REPORT', false);
	ToolbarHelper::deleteList();
	LARP_admin::viewStart();

// get the filter states and make the filter lists

	$app = Factory::getApplication();
    $one_week_ago      = date('Y-m-d', strtotime('-1 week'));
    $one_week_ago      = LARP_Util::format_date($one_week_ago, $this->config_data->admin_date_format_input);
    $one_year_future   = date('Y-m-d', strtotime('+1 year'));
    $one_year_future   = LARP_Util::format_date($one_year_future, $this->config_data->admin_date_format_input);
	$filter_state      = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
	$filter_unit       = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_unit','filter_unit',0,'int');
    $filter_start_date = LARP_admin::getPersistentFilterState('price_filter_start_date',$one_week_ago,'string');
    $filter_end_date   = LARP_admin::getPersistentFilterState('price_filter_end_date',$one_year_future,'string');
	$start_date_html   = LARP_date_picker::make_calendar_field($filter_start_date, 'price_filter_start_date', $this->config_data->admin_date_format_input);
	$end_date_html     = LARP_date_picker::make_calendar_field($filter_end_date, 'price_filter_end_date', $this->config_data->admin_date_format_input);
	$unit_filter_html  = LARP_admin::make_list('filter_unit', $filter_unit, $this->unit_list, 'ladj-change-submit');
	$states = array('' => Text::_('COM_RENTALOTPLUS_ALL_STATUSES'), 'P' => Text::_('JPUBLISHED'), 'U' => Text::_('JUNPUBLISHED'));
	$state_filter_html = LARP_admin::make_list('filter_state', $filter_state, $states, 'ladj-change-submit');

// if we only have one unit, don't show the unit selector or the unit column

	if (count($this->unit_list) > 2) 		// the list includes the "All units" option
		$multiple_units = true;
	else
		$multiple_units = false;

// don't show the comments column if there are no comments

$tariffs = LARP_Util::tariffs_in_use();				// columns for the tariff prices only if a lead source uses a price tariff
	$comment_column = false;
	foreach ($this->price_list as $row)
		if (!empty($row->comment))
			$comment_column = true;

    $x_of_x = Text::sprintf('COM_RENTALOTPLUS_X_OF_X',$this->total_number, $this->table_count);
	$numrows = count($this->price_list);

// Show the list of prices
// class ladj-reset-task sets the task back to blank after a file download, so that the pagination links work properly

	echo '<form method="get" name="adminForm" id="adminForm" class="lad-filterform ladj-reset-task">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" id="task" value="">';
	echo '<input type="hidden" name="boxchecked" value="0">';
	echo '<input type="hidden" name="controller" value="price">';
	echo '<div>&nbsp;<div class="lad-filterform-left">';
    echo '<label>'.Text::_('COM_RENTALOTPLUS_FROM').'</label> '.$start_date_html.' <label>'.Text::_('COM_RENTALOTPLUS_TO').'</label> '.$end_date_html;
    echo ' <button type="button" class="btn btn-primary ladj-click-submit">'.Text::_('COM_RENTALOTPLUS_GO').'</button>';
    echo ' ['.$x_of_x.']';
	echo '</div>';
	echo '<div class="lad-filterform-right">';
	if ($multiple_units)
	    echo $unit_filter_html.' ';
	echo $state_filter_html;
    echo ' <button type="button" class="btn btn-primary ladj-click-submit" data-task="reset_search">'.Text::_('JSEARCH_RESET').'</button>';
	echo '</div></div>';

	echo '<table class="table table-striped">';
	echo '<thead><tr>';
    echo '<th style="text-align:center"><input type="checkbox" name="toggle" class="form-check-input ladj-check-all"></th>';
    echo '<th style="text-align:center">'.LARP_admin::str_split('JPUBLISHED').'</th>';
    echo '<th>'.Text::_('COM_RENTALOTPLUS_ARRIVAL').'</th>';
    echo '<th>'.Text::_('COM_RENTALOTPLUS_DEPARTURE').'</th>';
	if ($multiple_units && ($filter_unit == 0))
    	echo '<th>'.Text::_('COM_RENTALOTPLUS_UNIT').'</th>';
echo '<th class="lad-num">'.Text::_('COM_RENTALOTPLUS_PRICE').'</th>';
	if ($tariffs)
		echo '<th class="lad-num">'.Text::_('COM_RENTALOTPLUS_PRICE_LIST_1').'</th><th class="lad-num">'.Text::_('COM_RENTALOTPLUS_PRICE_LIST_2').'</th>';
	if ($comment_column)
	    echo '<th>'.LARP_admin::str_split('COM_RENTALOTPLUS_COMMENT').'</th>';
    echo '<th style="text-align:center">'.LARP_admin::str_split('COM_RENTALOTPLUS_DISCOUNTABLE').'</th>';
	echo '</tr></thead>';
    
	echo '<tbody>';
	for ($i=0; $i < $numrows; $i++) 
		{
		$row = $this->price_list[$i];
		$link = LARP_COMPONENT_LINK.'&task=edit&controller=price&cid[]='.$row->id;
		$discounted = self::discounted($row, $i);
		$checked = HTMLHelper::_('grid.id', $i, $row->id);
		$published 	= LARP_admin::published($row, $i);
		echo "<tr>";
		echo '<td style="text-align:center">'.$checked.'</td>';
		echo '<td style="text-align:center">'.$published.'</td>';
		echo '<td>'.HTMLHelper::link($link, $row->date_from).'</td>';
		echo '<td>'.HTMLHelper::link($link, $row->date_to).'</td>';
		if ($multiple_units && ($filter_unit == 0))
			echo '<td>'.$row->unit_name.'</td>';
echo '<td class="lad-num">'.$row->advertised_price.'</td>';
		if ($tariffs)
			echo '<td class="lad-num">'.$row->advertised_price_1.'</td><td class="lad-num">'.$row->advertised_price_2.'</td>';
		if ($comment_column)
			echo '<td>'.LARP_admin::str_truncate($row->comment, 15).'</td>';
		echo '<td style="text-align:center">'.$discounted.'</td>';
		echo '</tr>'."\n";
		}
	
	echo '</tbody>';
	echo "\n".'<tfoot><tr><td colspan="10">'.$this->pagination->getListFooter().'</td></tr></tfoot>';
	echo "\n".'</table></form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// Return the icon for discount status
//
static function discounted($value, $id, $link=true)
{
    if (is_object($value))
        $value = $value->discountable;
    if ($value == 1)
        {
		$icon = '<span class="icon-smiley-2" style="font-size:larger;color:#5fa062"></span>';
        $task = 'undiscount';
        }
    else
        {
		$icon = '<span class="icon-smiley-sad-2" style="font-size:larger;color:#cc0606"></span>';
        $task = 'discount';
        }
    if (!$link)
        return $icon;
	return '<button type="button" class="lad-nobutton ladj-list-task" data-id="cb'.$id.'" data-task="'.$task.'">'.$icon.'</button>';
}

//-------------------------------------------------------------------------------
// Create multiple new price records
//
function new_prices()
{
	LARP_admin::addSubMenu('price');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_PRICES_NEW'), 'lad.png');
	ToolbarHelper::custom('preview_new', 'search.png', '', 'COM_RENTALOTPLUS_PREVIEW',false);
	ToolbarHelper::apply('apply_new');
	ToolbarHelper::save('save_new');
	ToolbarHelper::cancel();
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('new_price_form', LARP_FORMS_PATH.'/price_new.xml');
	$form->bind($this->new_price_data);
	self::load_price_ranges('target_unit_id', $this->price_ranges);
	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="price">';
	echo '<input type="hidden" name="task" value="submit_new">';
	echo '<fieldset class="lad-fieldset width-auto" >';
	echo $form->renderField('published');    
	echo $form->renderField('target_unit_id');    
	echo $form->renderField('date_from');    
	$info = LARP_admin::make_info(Text::_('COM_RENTALOTPLUS_NEW_PRICE_HELP'));
	echo '<div class="control-group">';
	echo '<div class="control-label"><label>'.Text::_('COM_RENTALOTPLUS_PRICE_PERIODS').' '.$info.'</label></div>';
	echo '</div>';
	$tariffs = LARP_Util::tariffs_in_use();			// columns for the tariff prices only if a lead source uses a price tariff
    $html = '<table class="table table-bordered table-condensed table-striped table-centered width-auto">';
	$html .= '<tr><th>'.Text::_('COM_RENTALOTPLUS_NUMBER_OF_NIGHTS').'</th><th>'.Text::_('COM_RENTALOTPLUS_PRICE').'</th>';
	if ($tariffs)
		$html .= '<th>'.Text::_('COM_RENTALOTPLUS_PRICE_LIST_1').'</th><th>'.Text::_('COM_RENTALOTPLUS_PRICE_LIST_2').'</th>';
	$html .= '<th>'.Text::_('COM_RENTALOTPLUS_COMMENT').'</th></tr>';
	for ($i=1; $i <= 7; $i++)
		{
		$html .= '<tr>';
		$html .= '<td>'.$form->getInput('nights_'.$i).'</td>';
		$html .= '<td>'.$form->getInput('price_'.$i).'</td>';
		if ($tariffs)
			{
			$html .= '<td>'.$form->getInput('tariff1_'.$i).'</td>';
			$html .= '<td>'.$form->getInput('tariff2_'.$i).'</td>';
			}
		$html .= '<td>'.$form->getInput('comment_'.$i).'</td>';
		$html .= '</tr>';
		}
	$html .= '</table>';
	echo $html;
	echo $form->renderField('date_to');    
	echo $form->renderField('discountable');    
	echo '</fieldset>';
	if (!empty($this->new_prices))
		$this->show_preview_prices();
	echo '</form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// Pass the periods that already have a price to the date pickers, see rp_init_date_pickers() in com_rentalotplus.js
//
static function load_price_ranges($unit_field, $ranges)
{
	Factory::getApplication()->getDocument()->addScriptOptions('rp_price_dates', array(
		'unit_field' => $unit_field,
		'label'      => Text::_('COM_RENTALOTPLUS_PRICE_EXISTS'),
		'ranges'     => (object) $ranges));
}

//-------------------------------------------------------------------------------
// Format preview prices
//
function show_preview_prices()
{
	$count = count($this->new_prices);
	if ($count > 50)
		$num_shown = 50;
	else
		$num_shown = $count;
	$comments = false;
	$tariffs = false;
	foreach ($this->new_prices as $price_period)  // any comments? any tariff prices?
		{
		if (!empty($price_period['comment']))
			$comments = true;
		if (isset($price_period['tariff_1']))
			$tariffs = true;
		}
	echo '<fieldset class="lad-fieldset width-auto" >';
	echo '<table class="table table-bordered table-condensed table-striped width-auto">';
	echo '<tr><th colspan="7">'.Text::sprintf('COM_RENTALOTPLUS_PRICES_X_OF_X',$num_shown,$count).'</th></tr>';
	echo '<tr><th>'.Text::_('COM_RENTALOTPLUS_ARRIVAL').'<th>'.Text::_('COM_RENTALOTPLUS_DEPARTURE').'</th>';
	echo '<th class="lad-num">'.ucfirst(Text::_('COM_RENTALOTPLUS_NIGHTS')).'</th><th class="lad-num">'.Text::_('COM_RENTALOTPLUS_PRICE').'</th>';
	if ($tariffs)
		echo '<th class="lad-num">'.Text::_('COM_RENTALOTPLUS_PRICE_LIST_1').'</th><th class="lad-num">'.Text::_('COM_RENTALOTPLUS_PRICE_LIST_2').'</th>';
	if ($comments)
		echo '<th>'.Text::_('COM_RENTALOTPLUS_COMMENT').'</th>';
	echo '<th></th></tr>';
	$i = 0;
	foreach ($this->new_prices as $price_period)
		{
		$date_from = LARP_Util::format_date($price_period['date_from'], 9);
		$date_to = LARP_Util::format_date($price_period['date_to'], 9);
		$published 	= LARP_admin::published($price_period['published'], 0, false);
   		$discounted = self::discounted($price_period['discountable'], 0, false);
		echo '<tr><td>'.$date_from.'</td><td>'.$date_to.'</td><td class="lad-num">'.$price_period['nights'].'</td><td class="lad-num">'.$price_period['price'].'</td>';
		if ($tariffs)
			echo '<td class="lad-num">'.($price_period['tariff_1'] ?? '').'</td><td class="lad-num">'.($price_period['tariff_2'] ?? '').'</td>';
		if ($comments)
			echo '<td>'.$price_period['comment'].'</td>';
		echo '<td>'.$published.' '.$discounted.'</td></tr>';
		if ($i++ == 50)
			break;
		}
	echo '</table>';
	echo '</fieldset>';
}

//-------------------------------------------------------------------------------
// Edit one price record
//
function edit()
{
	LARP_admin::addSubMenu('price');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_PRICE_EDIT').' '.$this->price_data->id, 'lad.png');
	ToolbarHelper::apply();
	ToolbarHelper::save();
	ToolbarHelper::cancel();

// load the form definition
			
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
$form = Form::getInstance('price_form', LARP_FORMS_PATH.'/price.xml');
	if (!LARP_Util::tariffs_in_use())			// the tariff prices only if a lead source uses a price tariff
		{
		$form->removeField('advertised_price_1');
		$form->removeField('advertised_price_2');
		}
	$form->bind($this->price_data);
	self::load_price_ranges('unit_id', $this->price_ranges);
			
	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="price">';
	echo '<input type="hidden" name="task" value="">';
	echo $form->renderFieldset('details');    
	echo '</form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// Edit up to 500 price rows on a single page
//
function edit_all()
{
	LARP_admin::viewStart();
    $count = count($this->price_list);
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_PRICES').': '.Text::_('COM_RENTALOTPLUS_EDIT_ALL').' ['.$count.']', 'lad.png');
    ToolbarHelper::apply('apply_all');
    ToolbarHelper::save('save_all');
	ToolbarHelper::cancel();
    
    if ($this->total_number > 500)
        {
    	$app = Factory::getApplication();
		$app->enqueueMessage(Text::sprintf('COM_RENTALOTPLUS_PRICE_EDIT_LIMIT',$this->total_number,500), 'notice');
        }
    
	echo '<form method="post" name="adminForm" id="adminForm">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="controller" value="price">';
	$tariffs = LARP_Util::tariffs_in_use();				// the tariff prices only if a lead source uses a price tariff
    echo '<div class="lad-filterform lad-larger lad-emphasis price_set_bar" style="margin-bottom:15px">';
	echo '<label for="check_all" style="margin-left:0">'.Text::_('COM_RENTALOTPLUS_CHECK_ALL').'</label>';
	echo '<input type="checkbox" name="check_all" class="form-check-input rpj-check-toggle" data-class=".rpj_all">';
    echo '<label for="new_price" style="margin-left:30px">'.Text::_('COM_RENTALOTPLUS_PRICE_NEW').'</label>';
    echo ' <input type="text" name="new_price" id="new_price" class="form-control lad-input-inline input-small ladj-numbers-only">';
	if ($tariffs)
		{
		echo '<label for="new_price1">'.Text::_('COM_RENTALOTPLUS_PRICE_LIST_1').'</label>';
		echo ' <input type="text" name="new_price1" id="new_price1" class="form-control lad-input-inline input-small ladj-numbers-only">';
		echo '<label for="new_price2">'.Text::_('COM_RENTALOTPLUS_PRICE_LIST_2').'</label>';
		echo ' <input type="text" name="new_price2" id="new_price2" class="form-control lad-input-inline input-small ladj-numbers-only">';
		}
    echo '<label for="new_comment">'.Text::_('COM_RENTALOTPLUS_COMMENT').'</label>';
    echo ' <input type="text" name="new_comment" id="new_comment" maxlength="255" class="form-control lad-input-inline input-medium">';
    echo ' <button type="button" class="btn btn-info rpj-price-set-checked">'.Text::_('COM_RENTALOTPLUS_SET').'</button> ';
    echo LARP_admin::make_info(Text::_('COM_RENTALOTPLUS_SET_ALL_DESC'));
    echo '</div>';
    
    $current_unit = 0;
    foreach ($this->price_list as $row)
        {
        if ($current_unit != $row->unit_id)
            {
            $checkbox_name = 'unit['.$row->unit_id.']';
            $unit_class = 'rpj_'.$row->unit_id;
			$checkbox = '<input type="checkbox" name="'.$checkbox_name.'" class="form-check-input rpj-check-toggle" data-class=".'.$unit_class.'">';
            echo '<div class="lad-filterform lad-larger lad-emphasis" style="margin-top:15px"><label for="'.$checkbox_name.'">'.$row->unit_name.'</label> '.$checkbox.'</div>';
            $current_unit = $row->unit_id;
            }
// line 1: status, dates and check box - line 2: all the prices of this period

		$published 	= LARP_admin::published($row, 0, false);
   		$discounted = self::discounted($row, 0, false);
        $date_from = LARP_Util::format_date($row->date_from, $this->config_data->admin_date_format_input);
        $date_to = LARP_Util::format_date($row->date_to, $this->config_data->admin_date_format_input);
		$checkbox = '<input type="checkbox" name="cb[]" class="form-check-input rpj_all rpj_price '.$unit_class.'" data-dbid="'.$row->id.'">';
        echo '<div class="price_cell'.($tariffs ? ' price_cell_tariffs' : '').'">';
        echo '<div class="price_cell_head">'.$published.' '.$discounted.' <span class="price_cell_dates">'.$date_from.' - '.$date_to.'</span>'.$checkbox.'</div>';
        echo '<div class="price_cell_prices">';
        echo self::price_input('price['.$row->id.']', $row->advertised_price, Text::_('COM_RENTALOTPLUS_PRICE'));
        if ($tariffs)
            {
            echo self::price_input('price1['.$row->id.']', $row->advertised_price_1 ?? '', Text::_('COM_RENTALOTPLUS_PRICE_LIST_1'));
            echo self::price_input('price2['.$row->id.']', $row->advertised_price_2 ?? '', Text::_('COM_RENTALOTPLUS_PRICE_LIST_2'));
            }
        echo '</div>';
        $comment_name = 'comment['.$row->id.']';
        echo '<div class="price_cell_comment"><label for="'.$comment_name.'">'.Text::_('COM_RENTALOTPLUS_COMMENT').'</label>'.
            '<input type="text" name="'.$comment_name.'" id="'.$comment_name.'" maxlength="255" value="'.htmlspecialchars((string) ($row->comment ?? '')).'"></div>';
        echo '</div>';
        }

	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// One price input with a small label above it, for the edit all page
//
static function price_input($name, $value, $label)
{
	$name = htmlspecialchars($name);
	return '<div><label for="'.$name.'">'.$label.'</label>'.
		'<input type="text" name="'.$name.'" id="'.$name.'" value="'.htmlspecialchars((string) $value).'" class="ladj-numbers-only"></div>';
}

//-------------------------------------------------------------------------------
// Show the price clone page
//
function clone_prices()
{
	LARP_admin::addSubMenu('price');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_CLONE_PRICES'), 'lad.png');
	ToolbarHelper::custom('preview_clone', 'search.png', '', 'COM_RENTALOTPLUS_PREVIEW',false);
	ToolbarHelper::apply('apply_clone');
	ToolbarHelper::save('save_clone');
	ToolbarHelper::cancel();

	if (empty($this->clone_data->date_from))
		$this->clone_data->date_from = LARP_Util::format_date(date('Y-01-01'), $this->admin_date_format_input);
	if (empty($this->clone_data->date_to))
		$this->clone_data->date_to = LARP_Util::format_date(date('Y-12-31'), $this->admin_date_format_input);

// load the form definition
			
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('price_form', LARP_FORMS_PATH.'/price_clone.xml');
	$form->bind($this->clone_data);
			
	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="price">';
	echo '<input type="hidden" name="task" value="submit_clone">';
	echo '<fieldset class="lad-fieldset width-auto" >';
	echo $form->renderFieldset('details');    
	echo '</fieldset>';

// if we have preview prices, show them

	if (!empty($this->new_prices))
		$this->show_preview_prices();

	echo '</form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// Show the price import page
//
function import()
{
	LARP_admin::addSubMenu('price');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_UPLOAD_TITLE'), 'lad.png');
	ToolbarHelper::custom('check_csv', 'upload.png', 'upload.png', Text::_('COM_RENTALOTPLUS_UPLOAD'), false);
	ToolbarHelper::cancel();
	echo '<form method="post" name="adminForm" id="adminForm" enctype="multipart/form-data" class="form-horizontal" >';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" id="task" value="check_csv">';
 	echo '<input type="hidden" name="controller" value="price">';
	echo '<div class="lad_error_msg">'.Text::_('COM_RENTALOTPLUS_UPLOAD_WARNING').'</div><br>';
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('price_import', LARP_FORMS_PATH.'/price_import.xml');
	$form->bind($this);
	echo $form->renderFieldset('main');    
	echo '</form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// Show the price import confirmation page
//
function importconfirm()
{
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_IMPORT_MAIN_TITLE'), 'lad.png');
	$button_text = Text::_('COM_RENTALOTPLUS_IMPORT');
	foreach ($this->file_data->summary as $unit_id => $unit_summary)
		if ($unit_summary['delete_count'] > 0)
			$button_text = Text::_('COM_RENTALOTPLUS_UPLOAD_BUTTON_DELETE');
	ToolbarHelper::custom('upload_csv', 'upload.png', 'upload.png', $button_text, false);
	ToolbarHelper::cancel();
	echo '<form method="post" name="adminForm" id="adminForm">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" id="task" value="upload_csv">';
 	echo '<input type="hidden" name="controller" value="price">';
	echo '<div class="lad_error_msg">'.Text::_('COM_RENTALOTPLUS_IMPORT_TITLE').'</div>';
	
// show the summary

	echo '<fieldset class="lad-fieldset lad-border lad-half">';
	echo '<legend>'.Text::_('COM_RENTALOTPLUS_IMPORT_TITLE_SUMMARY').'</legend>';
	echo '<table class="table table-striped table-centered">';
    echo '<thead><tr>';
    echo '<th>'.Text::_('COM_RENTALOTPLUS_UNIT').'</th>';
    echo '<th>'.Text::_('COM_RENTALOTPLUS_FROM').'</th>';
    echo '<th>'.Text::_('COM_RENTALOTPLUS_TO').'</th>';
    echo '<th style="text-align:center">'.Text::_('COM_RENTALOTPLUS_UPLOAD_DELETE').'</th>';
    echo '<th style="text-align:center">'.Text::_('COM_RENTALOTPLUS_UPLOAD_INSERT').'</th>';
    echo '</tr></thead>';
	$total_delete_count = 0;
	$total_insert_count = 0;
	foreach ($this->file_data->summary as $unit_id => $unit_summary)
        {
        if ($unit_summary['delete_count'] > 0)
			$del_class=' class="lad_error_msg"';
		else
			$del_class='';
        echo "<tr>";
        echo '<td>'.$this->unit_list[$unit_id].'</td>';
        echo '<td>'.LARP_Util::format_date($unit_summary['date_from'], 15).'</td>'; // DDD DD MMM YY
        echo '<td>'.LARP_Util::format_date($unit_summary['date_to'], 15).'</td>';
        echo '<td'.$del_class.'>'.$unit_summary['delete_count'].'</td>';
        echo '<td style="text-align:center;font-weight:bold">'.$unit_summary['insert_count'].'</td>';
        echo "</tr>";
		$total_delete_count += $unit_summary['delete_count'];
		$total_insert_count += $unit_summary['insert_count'];
        }
	echo '<tfoot><tr><td colspan="3">'.Text::_('COM_RENTALOTPLUS_TOTALS').'<td class="lad_error_msg">'.$total_delete_count.'</td>'.
		'<td class="lad-bold">'.$total_insert_count.'</td></tr></tfoot>';
	echo '</table></fieldset>';
	
// show the insertion table

	echo '<fieldset class="lad-fieldset lad-border lad-half">';
	echo '<legend>'.Text::_('COM_RENTALOTPLUS_IMPORT_TITLE_INSERT').'</legend>';
	echo '<table class="table table-striped">';
	echo '<thead><tr>';
	echo '<th style="text-align:center">'.LARP_admin::str_split('JPUBLISHED').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_ARRIVAL').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_DEPARTURE').'</th>';
	echo '<th>'.Text::_('COM_RENTALOTPLUS_UNIT').'</th>';
	echo '<th class="lad-num">'.Text::_('COM_RENTALOTPLUS_PRICE').'</th>';
	$with_tariffs = !empty($this->file_data->with_tariffs);
	if ($with_tariffs)
		echo '<th class="lad-num">'.Text::_('COM_RENTALOTPLUS_PRICE_LIST_1').'</th><th class="lad-num">'.Text::_('COM_RENTALOTPLUS_PRICE_LIST_2').'</th>';
	echo '<th style="text-align:center">'.Text::_('COM_RENTALOTPLUS_DISCOUNTABLE').'</th>';
	$comment_column = $this->file_data->comment_column ?? false;
	if ($comment_column !== false)
		echo '<th>'.Text::_('COM_RENTALOTPLUS_COMMENT').'</th>';
	echo '</tr></thead>';
		
	$count_insertions = count($this->file_data->rows);
	for ($i = 1; $i < $count_insertions; $i++)				// don't show the header row
		{
		$row = $this->file_data->rows[$i];
		echo "<tr>";
		$published = LARP_admin::published($row[IMPORT_COLUMN_PUBLISHED], $i, false);
		if ($row[IMPORT_COLUMN_DISCOUNTABLE] == 1)
			$discountable = '<span class="icon-smiley-2" style="font-size:larger;color:#5fa062"></span>';
		else
			$discountable = '<span class="icon-smiley-sad-2" style="font-size:larger;color:#cc0606"></span>';
		echo '<td style="text-align:center">'.$published.'</td>';
		echo '<td>'.LARP_Util::format_date($row[IMPORT_COLUMN_DATE_FROM], 15).'</td>';
		echo '<td>'.LARP_Util::format_date($row[IMPORT_COLUMN_DATE_TO], 15).'</td>';
		echo '<td>'.$this->unit_list[$row[IMPORT_COLUMN_UNIT]].'</td>';
		echo '<td class="lad-num">'.$row[IMPORT_COLUMN_PRICE].'</td>';
		if ($with_tariffs)
			echo '<td class="lad-num">'.$row[IMPORT_COLUMN_PRICE_1].'</td><td class="lad-num">'.$row[IMPORT_COLUMN_PRICE_2].'</td>';
		echo '<td style="text-align:center">'.$discountable.'</td>';
		if ($comment_column !== false)
			echo '<td>'.htmlspecialchars($row[$comment_column]).'</td>';
		echo '</tr>';
		}

	echo '</table></fieldset></form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// Price report: the prices of the selected period as seasons, per unit
// - a new season starts whenever a price or the comment changes; days without a price are shown as gaps
//
function price_report()
{
	LARP_admin::addSubMenu('price');
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_PRICE_REPORT'), 'lad.png');
	ToolbarHelper::cancel('cancel', 'COM_RENTALOTPLUS_BACK');
	LARP_admin::viewStart();

	$app = Factory::getApplication();
	$date_format = $this->config_data->admin_date_format_input;
	$filter_unit = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_unit','filter_unit',0,'int');
	$filter_state = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
	$one_week_ago = LARP_Util::format_date(date('Y-m-d', strtotime('-1 week')), $date_format);
	$one_year_future = LARP_Util::format_date(date('Y-m-d', strtotime('+1 year')), $date_format);
	$filter_start_date = LARP_admin::getPersistentFilterState('price_filter_start_date',$one_week_ago,'string');
	$filter_end_date = LARP_admin::getPersistentFilterState('price_filter_end_date',$one_year_future,'string');
	$tariffs = LARP_Util::tariffs_in_use();
	$multiple_units = (count($this->unit_list) > 2);		// the list includes the "All units" option

// the filters: period, unit and status, the same as on the price list

	echo '<form method="get" name="adminForm" id="adminForm" class="lad-filterform">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" id="task" value="price_report">';
	echo '<input type="hidden" name="controller" value="price">';
	echo '<div>&nbsp;<div class="lad-filterform-left">';
    echo '<label>'.Text::_('COM_RENTALOTPLUS_FROM').'</label> '.LARP_date_picker::make_calendar_field($filter_start_date, 'price_filter_start_date', $date_format);
    echo ' <label>'.Text::_('COM_RENTALOTPLUS_TO').'</label> '.LARP_date_picker::make_calendar_field($filter_end_date, 'price_filter_end_date', $date_format);
	if ($multiple_units)
	    echo ' '.LARP_admin::make_list('filter_unit', $filter_unit, $this->unit_list, 'ladj-change-submit');
	$states = array('' => Text::_('COM_RENTALOTPLUS_ALL_STATUSES'), 'P' => Text::_('JPUBLISHED'), 'U' => Text::_('JUNPUBLISHED'));
	echo ' '.LARP_admin::make_list('filter_state', $filter_state, $states, 'ladj-change-submit');
    echo ' <button type="button" class="btn btn-primary ladj-click-submit" data-task="price_report">'.Text::_('COM_RENTALOTPLUS_GO').'</button>';
	echo '</div></div>';
	echo '</form>';

// one table per unit

	$colspan = $tariffs ? 7 : 5;
	foreach ($this->seasons as $unit_id => $unit_result)
		{
		echo '<table class="table table-striped table-condensed width-auto rp-price-report" style="margin-top:15px">';
		echo '<thead>';
		if ($multiple_units)
			echo '<tr><th colspan="'.$colspan.'" class="lad-larger">'.htmlspecialchars($unit_result->unit_name).'</th></tr>';
		echo '<tr>';
		echo '<th>'.Text::_('COM_RENTALOTPLUS_FROM').'</th>';
		echo '<th>'.Text::_('COM_RENTALOTPLUS_TO').'</th>';
		echo '<th class="rp-num">'.ucfirst(Text::_('COM_RENTALOTPLUS_NIGHTS')).'</th>';
		echo '<th class="rp-num">'.Text::_('COM_RENTALOTPLUS_PRICE').'</th>';
		if ($tariffs)
			echo '<th class="rp-num">'.Text::_('COM_RENTALOTPLUS_PRICE_LIST_1').'</th><th class="rp-num">'.Text::_('COM_RENTALOTPLUS_PRICE_LIST_2').'</th>';
		echo '<th>'.Text::_('COM_RENTALOTPLUS_COMMENT').'</th>';
		echo '</tr></thead><tbody>';
		foreach ($unit_result->seasons as $season)
			{
			echo '<tr>';
			echo '<td>'.LARP_Util::format_date($season->date_from, $date_format).'</td>';
			echo '<td>'.LARP_Util::format_date($season->date_last, $date_format).'</td>';
			echo '<td class="rp-num">'.$season->nights.'</td>';
			if ($season->type == 'gap')
				echo '<td colspan="'.($colspan - 4).'" class="rp-price-gap">'.Text::_('COM_RENTALOTPLUS_PRICE_GAP').'</td><td></td>';
			else
				{
				echo '<td class="rp-num">'.self::report_price($season->price).'</td>';
				if ($tariffs)
					echo '<td class="rp-num">'.self::report_price($season->price_1).'</td><td class="rp-num">'.self::report_price($season->price_2).'</td>';
				echo '<td>'.htmlspecialchars($season->comment).'</td>';
				}
			echo '</tr>';
			}
		echo '</tbody>';
		if ($unit_result->gaps > 0)
			echo '<tfoot><tr><td colspan="'.$colspan.'" class="rp-price-gap">'.Text::sprintf('COM_RENTALOTPLUS_PRICE_GAPS_X', $unit_result->gaps).'</td></tr></tfoot>';
		echo '</table>';
		}
	if (!empty($this->seasons) && $tariffs)
		echo '<p class="small">'.Text::_('COM_RENTALOTPLUS_PRICE_REPORT_TARIFF_NOTE').'</p>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// A price of the price report, with two decimals (as in the price list)
//
static function report_price($price)
{
	return number_format((float) $price, 2, '.', '');
}

}
