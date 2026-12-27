<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/date_pickers.php';

class RentalotplusViewVoucher extends HtmlView
{

//-------------------------------------------------------------------------------
// Show the list of vouchers
//
function display($tpl = null)
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_CONFIG_VOUCHER'), 'lad.png');
	ToolbarHelper::addNew();
	ToolbarHelper::editList();
	ToolbarHelper::publishList();
	ToolbarHelper::unpublishList();
	ToolbarHelper::deleteList();
	ToolbarHelper::cancel('cancellist');

// get the filter states and create the html for the filter lists

	$app = Factory::getApplication();
	$filter_state = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_v_state','filter_v_state','','word');
	$filter_active = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_v_active','filter_v_active','','word');
	$filter_year = LARP_admin::getPersistentFilterState('filter_voucher_year',0,'int');
	$states = array('' => Text::_('COM_RENTALOTPLUS_ALL_STATUSES'), 'P' => Text::_('JPUBLISHED'), 'U' => Text::_('JUNPUBLISHED'));
	$active = array('' => Text::_('JALL'), 'A' => Text::_('COM_RENTALOTPLUS_ACTIVE'), 'E' => Text::_('COM_RENTALOTPLUS_VOUCHER_EXPIRED'));
	$filter_state_html = LARP_admin::make_list('filter_v_state', $filter_state, $states, 'ladj-change-submit');
	$filter_active_html = LARP_admin::make_list('filter_v_active', $filter_active, $active, 'ladj-change-submit');
	$filter_year_html = LARP_admin::make_list('filter_voucher_year', $filter_year, $this->year_list, 'ladj-change-submit');
	$numrows = count($this->voucher_list);

// show the list of vouchers

	echo '<form method="get" name="adminForm" id="adminForm" class="lad-filterform">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="boxchecked" value="0">';
	echo '<input type="hidden" name="controller" value="voucher">';
    
	echo '<div>&nbsp;<div class="lad-filterform-left"></div>';
	echo '<div class="lad-filterform-right">';
    echo ' '.$filter_year_html.' '.$filter_active_html.' '.$filter_state_html;
    echo ' <button type="button" class="btn btn-primary ladj-click-submit" data-task="reset_search">'.Text::_('JSEARCH_RESET').'</button>';
	echo '</div></div>';

    ?>
	<table class="table table-striped">
	<thead><tr>
    <th style="text-align:center;width:20px"><?php echo Text::_('JGLOBAL_FIELD_ID_LABEL'); ?></th>
    <th style="text-align:center;width:20px"><input type="checkbox" name="toggle" class="form-check-input ladj-check-all"></th>
    <th style="text-align:center"><?php echo LARP_admin::str_split('JPUBLISHED'); ?></th>
    <th><?php echo Text::_('COM_RENTALOTPLUS_CODE'); ?></th>
    <th><?php echo Text::_('JGLOBAL_DESCRIPTION'); ?></th>
    <th><?php echo Text::_('COM_RENTALOTPLUS_START_DATE'); ?></th>
    <th><?php echo Text::_('COM_RENTALOTPLUS_END_DATE'); ?></th>
    <th class="lad-num"><?php echo Text::_('COM_RENTALOTPLUS_AMOUNT'); ?></th>
    <th class="lad-num"><?php echo Text::_('COM_RENTALOTPLUS_VOUCHER_MAX_USES'); ?></th>
    <th class="lad-num"><?php echo Text::_('COM_RENTALOTPLUS_VOUCHER_TIMES_USED'); ?></th>
	</tr></thead>
    
	<tbody>
	<?php
    for ($i=0; $i < $numrows; $i++) 
        {
        $row = $this->voucher_list[$i];
        $link = LARP_COMPONENT_LINK.'&task=edit&controller=voucher&cid[]='.$row->id;
        $checked = HTMLHelper::_('grid.id', $i, $row->id );
		$published = LARP_admin::published($row, $i);
        if ($row->voucher_type == VOUCHER_PERCENT)
            $amount = $row->amount."%";
        else
            $amount = LARP_Util::format_money($row->amount, $this->currency_format, $this->currency_symbol);
        echo "<tr>";
        echo '<td style="text-align:center">'.$row->id.'</td>';
        echo '<td style="text-align:center">'.$checked.'</td>';
        echo '<td style="text-align:center">'.$published.'</td>';
        echo "<td>".HTMLHelper::link($link, $row->voucher_code)."</td>
            <td>$row->description</td>
            <td>$row->date_from</td>
            <td>$row->date_to</td>
            <td class='lad-num'>$amount</td>
            <td class='lad-num'>$row->max_uses</td>
            <td class='lad-num'>$row->times_used</td>
            </tr>\n";
        }	
	echo '</tbody>';
	echo "\n".'<tfoot><tr><td colspan="10">'.$this->pagination->getListFooter().'</td></tr></tfoot>';
	echo "\n".'</table></form>';
	LARP_admin::viewEnd();
}
    
//-------------------------------------------------------------------------------
// Edit a voucher
//
function edit()
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	if ($this->voucher_data->id < 1)
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_VOUCHER').' ['.Text::_('JTOOLBAR_NEW').']', 'lad.png');
	else
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_VOUCHER').' '.$this->voucher_data->id.', '.$this->voucher_data->voucher_code, 'lad.png');
	ToolbarHelper::apply();
	ToolbarHelper::save();
	ToolbarHelper::cancel();
	
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('voucher_form', LARP_FORMS_PATH.'/voucher.xml');
	$form->bind($this->voucher_data);

	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="id" value="'.$this->voucher_data->id.'">';
	echo '<input type="hidden" name="published" value="'.$this->voucher_data->published.'">';
	echo '<input type="hidden" name="times_used" value="'.$this->voucher_data->times_used.'">';
	echo '<input type="hidden" name="booking_ids" value="'.$this->voucher_data->booking_ids.'">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="controller" value="voucher">';

   	echo $form->renderFieldset('details');    
	echo '</form>';

	if (!empty($this->bookings))
		{
		$text = $this->bookings.' '.Text::_('COM_RENTALOTPLUS_BOOKINGS');
		$link = LARP_COMPONENT_LINK.'&controller=booking&search=V%3D'.$this->voucher_data->voucher_code;
		echo '<h4>'.HTMLHelper::link($link, $text).'</h4>';
		echo $this->voucher_data->booking_ids;
		}
	
	LARP_admin::viewEnd();
}

}