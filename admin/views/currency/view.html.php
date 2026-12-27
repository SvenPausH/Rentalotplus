<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 14 June 2024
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

require_once (JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/currency_helper.php');

class RentalotplusViewCurrency extends HtmlView
{

//-------------------------------------------------------------------------------
// Show the currency list
//
function display($tpl = null)
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_CONFIG_CURRENCY_NAME'), 'lad.png');
	if ($this->base_currency != 'XXX')
		ToolbarHelper::addNew();
	ToolbarHelper::editList();
	ToolbarHelper::publishList();
	ToolbarHelper::unpublishList();
	ToolbarHelper::custom('update_all_rates', 'star.png', '', 'COM_RENTALOTPLUS_UPDATE_RATES',false);
	ToolbarHelper::deleteList();
	ToolbarHelper::custom('configure', 'wrench.png', '', 'COM_RENTALOTPLUS_CONFIGURE',false);
	ToolbarHelper::cancel('cancellist');

// get the filter states

	$app = Factory::getApplication();
	$filter_state = $app->getUserStateFromRequest(LARP_COMPONENT.'.filter_state','filter_state','','word');
    $state_list = array('' => '- '.Text::_('JLIB_HTML_SELECT_STATE').' -', 'P' => Text::_('JPUBLISHED'), 'U' => Text::_('JUNPUBLISHED'));
	$state_list_html = LARP_admin::make_list('filter_state', $filter_state, $state_list, 'ladj-change-submit');

// Show the list of currencies

	echo '<form method="get" name="adminForm" id="adminForm" class="lad-filterform">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="boxchecked" value="0">';
	echo '<input type="hidden" name="controller" value="currency">';
    
	echo '<div>&nbsp;<div class="lad-filterform-left"></div>';
	echo '<div class="lad-filterform-right">';
	echo $state_list_html;
    echo ' <button type="button" class="btn btn-primary ladj-click-submit" data-task="reset_search">'.Text::_('JSEARCH_RESET').'</button>';
	echo '</div></div>';

    ?>
	<table class="table table-striped">
	<thead><tr>
    <th style="text-align:center"><input type="checkbox" name="toggle" class="form-check-input ladj-check-all"></th>
    <th style="text-align:center"><?php echo LARP_admin::str_split('JPUBLISHED'); ?></th>
    <th style="text-align:center"><?php echo Text::_('COM_RENTALOTPLUS_CODE'); ?></th>
    <th><?php echo Text::_('COM_RENTALOTPLUS_NAME'); ?></th>
    <th style="text-align:center"><?php echo LARP_admin::str_split('COM_RENTALOTPLUS_SYMBOL'); ?></th>
    <th><?php echo Text::_('COM_RENTALOTPLUS_FORMAT'); ?></th>
    <th><?php echo Text::_('COM_RENTALOTPLUS_LATEST_UPDATE'); ?></th>
    <th class="lad-num"><?php echo Text::_('COM_RENTALOTPLUS_LATEST_RATE'); ?></th>
    <th class="lad-num"><?php echo Text::_('COM_RENTALOTPLUS_ADJUSTMENT_FACTOR'); ?></th>
    <th class="lad-num"><?php echo Text::_('COM_RENTALOTPLUS_CUSTOMER_RATE'); ?></th>
	</tr></thead>
	<tbody>
	<?php
	$numrows = count($this->currency_list);

	for ($i=0; $i < $numrows; $i++) 
		{
		$row = $this->currency_list[$i];
		$link = LARP_COMPONENT_LINK.'&task=edit&controller=currency&cid[]='.$row->id;
		$checked = HTMLHelper::_('grid.id', $i, $row->id);
		$published = LARP_admin::published($row, $i);
		$customer_rate = number_format($row->customer_rate, 4);
		$code = $row->code;
		if ($row->base_currency)
			{
			$code = '<strong>'.$row->code.'</strong>';
			$published = '<span class="icon-featured" style="font-size:larger;color:orange" title="'.Text::_('COM_RENTALOTPLUS_CURRENCY_BASE').'"></span>';
			}
		$name = $row->name;
		if ($row->base_currency)
			$name = '<strong>'.$row->name.'</strong>';
		$currency_format = constant("CURRENCY_FORMAT_".$row->currency_format);
		echo "<tr>";
		echo '<td style="text-align:center">'.$checked.'</td>';
		echo '<td style="text-align:center">'.$published.'</td>';
		echo '<td style="text-align:center">'.HTMLHelper::link($link, $code).'</td>';
		echo '<td>'.HTMLHelper::link($link, $name).'</td>';
		echo '<td style="text-align:center">'.$row->symbol.'</td>';
		echo '<td>'.$currency_format.'</td>';
		echo '<td>'.$row->latest_update.'</td>';
		echo '<td class="lad-num">'.$row->latest_rate.'</td>';
		echo '<td class="lad-num">'.$row->adjust_factor.'</td>';
		echo '<td class="lad-num">'.$customer_rate.'</td>';
		echo "</tr>";
		}
	echo '</tbody></table></form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// Edit a currency
//
function edit()
{
	LARP_admin::addSubMenu('config');
	if ($this->currency_data->id < 1)
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_CURRENCY').' ['.Text::_('JTOOLBAR_NEW').']', 'lad.png');
	else
		{
		$title = Text::_('COM_RENTALOTPLUS_CURRENCY').' '.$this->currency_data->code;
		if ($this->currency_data->base_currency)
			$title .= ' - '.Text::_('COM_RENTALOTPLUS_CURRENCY_BASE');
		ToolbarHelper::title(LARP_COMPONENT_NAME.': '.$title, 'lad.png');
		if (!$this->currency_data->base_currency)
			ToolbarHelper::custom('update_rate', 'star.png', 'star_f2.png', 'COM_RENTALOTPLUS_UPDATE_RATE',false);
		}
		
	ToolbarHelper::apply();
	ToolbarHelper::save();
	ToolbarHelper::cancel();
	LARP_admin::viewStart();
	if (!isset($this->currency_data->currency_format))
		$this->currency_data->currency_format = 1;
		
// load the form definition
			
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('currency_form', LARP_FORMS_PATH.'/currency.xml');
	$form->bind($this->currency_data);

// Disable the currency code field for the base currency or if payments or bookings already exist

	if ($this->protect)
		$form->setFieldAttribute('code', 'readonly', 'true');
		
	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="id" value="'.$this->currency_data->id.'">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="controller" value="currency">';
	echo '<input type="hidden" name="base_currency" value="'.$this->currency_data->base_currency.'">';
	echo '<input type="hidden" name="published" value="'.$this->currency_data->published.'">';

	echo $form->renderFieldset('details_1');        
	if (!$this->currency_data->base_currency)
		echo $form->renderFieldset('details_2');    

	echo '</form>';
	LARP_admin::viewEnd();
}

//-------------------------------------------------------------------------------
// The currency config page
//
function configure($tpl = null)
{
	LARP_admin::addSubMenu('config');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_EXCHANGE_RATE_CONFIG'), 'lad.png');
	ToolbarHelper::cancel('display');
	ToolbarHelper::apply('apply_config');
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('currency_form', LARP_FORMS_PATH.'/currency.xml');
	$form->bind($this);

	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="currency">';
	echo '<input type="hidden" name="task" value="">';

	echo $form->renderFieldset('config');    
    echo '</form>';
	LARP_admin::viewEnd();
}

}