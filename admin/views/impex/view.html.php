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
use Joomla\CMS\Form\Form;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;

class RentalotplusViewImpex extends HtmlView
{
function display($tpl = null)
{
	LARP_admin::addSubMenu('impex');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_IMPORT_EXPORT'), 'lad.png');
	$impex_model = $this->getModel('impex');

	Form::addFieldPath(LARP_FORM_FIELD_PATH);
	$form = Form::getInstance('import_export', LARP_FORMS_PATH.'/import_export.xml');    

	foreach ($impex_model->dataset_labels as $set => $label)
		$form->setFieldAttribute('option_'.$set, 'label', Text::_($label).' ('.$this->row_counts[$set].')');

	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal" enctype="multipart/form-data">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="impex" />';
	echo '<input type="hidden" name="task" value="" />';

	$field_sets = $form->getFieldsets();
	foreach ($field_sets as $fieldset_name => $fieldset)	
		{
		if (isset($fieldset->class))
			$class = ' class="'.$fieldset->class.'"';
		else
			$class = '';
		echo '<fieldset'.$class.'>';
		if (!empty($fieldset->label))
			echo '<legend>'.Text::_($fieldset->label).'</legend>';
		echo LARP_admin::renderFieldset($form, $fieldset_name);
		echo '</fieldset>';
		}

    echo '</form>';  	
    LARP_admin::viewEnd();
}

}