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
use Joomla\CMS\Editor\Editor;
use Joomla\CMS\Toolbar\ToolbarHelper;

class RentalotplusViewCss extends HtmlView
{
function display($tpl = null)
{
	LARP_admin::addSubMenu('config');
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_CONFIG_CSS_NAME'), 'lad.png');
	ToolbarHelper::custom('list_copy', 'copy.png', 'copy_f2.png', 'COM_RENTALOTPLUS_COPY', true);
	ToolbarHelper::deleteList('','delete');
	ToolbarHelper::editList('edit');
	ToolbarHelper::custom('activate', 'star.png', '', 'COM_RENTALOTPLUS_ACTIVATE', true);
	ToolbarHelper::cancel('cancellist');
	LARP_admin::viewStart();
	HTMLHelper::_('bootstrap.tooltip', '.hasTooltip', ['trigger' => 'hover focus']);
     
// get a list of css files 
    
	$css_files = glob(LARP_SITE_ASSETS_PATH.'/css/*.css');  // get all .css files in the front end assets directory
	if (empty($css_files))
		{
    	$app = Factory::getApplication();
		$app->enqueueMessage(Text::_('COM_RENTALOTPLUS_CSS_MISSING'), 'error');
        LARP_admin::viewEnd();
		return;
		}
    $css_array = array();
    $i = 0;
	$active_exists = false;
	foreach ($css_files as $path)
		{
        $filename = basename($path);
        $description = '';
		$handle = @fopen($path, 'r');
        if ($handle != false)
            {
            $line = fgets($handle);         // Get the first line
            fclose($handle);
            if (strpos($line, '/*') !== false)
                {
                $line = str_replace('/*', '', $line);
                $line = str_replace('*/', '', $line);
                $description = trim($line);
                }
            }
        $css_array[$i]['filename'] = $filename;
        $css_array[$i]['description'] = $description;
        $css_array[$i]['datetime'] = filemtime(LARP_SITE_ASSETS_PATH.'/css/'.$filename);
        if ($this->config_data->active_css_file == $filename)
			{
            $css_array[$i]['active'] = true;
			$active_exists = true;
			}
        else
            $css_array[$i]['active'] = false;
        $i++;
		}
	if (!$active_exists)
		{
    	$app = Factory::getApplication();
		$app->enqueueMessage(Text::_('COM_RENTALOTPLUS_NO_ACTIVE_CSS'), 'error');
		}

	echo '<form method="post" name="adminForm" id="adminForm" >';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="css">';
	echo '<input type="hidden" name="task" value="">';
	echo '<input type="hidden" name="boxchecked" value="0">';
    
    ?>
	<table class="table table-striped"><thead><tr>
	<th></th>
    <th style="text-align:center;width:20px"><?php echo Text::_('COM_RENTALOTPLUS_ACTIVE');?></th>
	<th><?php echo Text::_('COM_RENTALOTPLUS_FILENAME');?></th>
	<th style="text-align:center"><?php echo Text::_('COM_RENTALOTPLUS_DATE_TIME');?></th>
    <th><?php echo Text::_('JGLOBAL_DESCRIPTION');?></th>
	</tr></thead>
    
    <?php
    $numrows = count($css_array);
	for ($i=0; $i < $numrows; $i++) 
		{
		$row = $css_array[$i];
		$link = LARP_COMPONENT_LINK.'&controller=css&task=edit&cid[]='.$row['filename'];
		$checked = HTMLHelper::_('grid.id', $i, $row['filename']);
		$filename = HTMLHelper::link($link, $row['filename']);
        $date = date('Y-m-d',$row['datetime']);
        if ($row['active'])
            $active = '<span class="icon-featured" style="color:orange"></span>';
        elseif ($row['filename'] == 'rp_datepicker.css')
            $active = '';								// always loaded, cannot be activated
        else
			$active = '<button type="button" class="lad-nobutton hasTooltip ladj-list-task" data-id="cb'.$i.'" data-task="activate" 
				title="'.Text::_('COM_RENTALOTPLUS_ACTIVATE').'"><span class="icon-unfeatured" style="color:lightgray"></span></button>';        
		if (RentalotplusControllerCss::is_protected($row['filename']))
			echo '<tr class="rpj-no-delete">';			// belongs to Rentalot Plus, cannot be deleted
		else
			echo '<tr>';
		echo '<td style="text-align:center">'.$checked.'</td>';
		echo '<td style="text-align:center">'.$active.'</td>';
		echo '<td class="lad-break-word">'.$filename.'</td>';
		echo '<td style="text-align:center">'.$date.'</td>';
		echo '<td>'.$row['description'].'</td>';
		echo '</tr>';
		}
	echo '</tbody></table></form>';
	LARP_admin::viewEnd();
}

//---------------------------------------------------------------------------------------------
// Edit a front end CSS file
//
function edit()
{	
	LARP_admin::addSubMenu('config');
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_CONFIG_CSS_NAME').': '.$this->file_name, 'lad.png');
	switch ($this->file_name)
		{
		case 'rentalotplus_base.css':
		case 'rp_datepicker.css':
		   	$app = Factory::getApplication();
			$app->enqueueMessage(Text::_('COM_RENTALOTPLUS_CANNOT_EDIT_OR_COPY_FILE'), 'notice');
			break;
		case 'rentalotplus_blue.css':
		case 'rentalotplus_brown.css':
		case 'rentalotplus_green.css':
		case 'rentalotplus_dark.css':
		   	$app = Factory::getApplication();
			$app->enqueueMessage(Text::_('COM_RENTALOTPLUS_CANNOT_EDIT_FILE'), 'notice');
			ToolbarHelper::custom('edit_copy', 'copy.png', 'copy_f2.png', 'COM_RENTALOTPLUS_COPY', false);
			break;
		default:
			ToolbarHelper::custom('edit_copy', 'copy.png', 'copy_f2.png', 'COM_RENTALOTPLUS_COPY', false);
			ToolbarHelper::apply('apply');
			ToolbarHelper::save('save');
		}
	ToolbarHelper::cancel();

	$css_file = LARP_SITE_ASSETS_PATH.'/css/'.$this->file_name;

    $error = '';
	if (!is_writable($css_file)) 
		$error = Text::_('COM_RENTALOTPLUS_FILE_NOT_WRITEABLE').'<br>'.$css_file; 
	if (!is_readable($css_file)) 
		$error = Text::_('COM_RENTALOTPLUS_FILE_NOT_READABLE').'<br>'.$css_file; 
	if (!file_exists($css_file))
        $error = Text::_('COM_RENTALOTPLUS_CSS_MISSING').'<br>'.$css_file;
    if ($error != '')
        {
    	$app = Factory::getApplication();
		$app->redirect(LARP_COMPONENT_LINK.'&controller=css&task=display', $error, 'error');
		return;
		}
	LARP_admin::viewStart();
	echo '<form method="post" name="adminForm" id="adminForm" >';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="css">';
	echo '<input type="hidden" name="task" value="">';
   	echo '<input type="hidden" name="file_name" value="'.$this->file_name.'">';

	$css_contents = @file_get_contents($css_file);
	$editor = Editor::getInstance('codemirror');
	echo '<div>';
	echo $editor->display('css_contents', htmlspecialchars($css_contents, ENT_QUOTES),'','','','',false,'css_contents','','',array('syntax' => 'css'));
	echo '</div>';
	echo '</form>';	
	LARP_admin::viewEnd();
}

//---------------------------------------------------------------------------------------------
// Get the new file name for a copy of a front end CSS file
//
function copy()
{	
	LARP_admin::addSubMenu('config');
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_CONFIG_CSS_NAME'), 'lad.png');
	ToolbarHelper::save('copy_save');
	ToolbarHelper::cancel();
	LARP_admin::viewStart();
	echo '<h3>'.Text::sprintf('COM_RENTALOTPLUS_COPYING_FILE', $this->file_name).'</h3>';
	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal" >';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
	echo '<input type="hidden" name="controller" value="css">';
	echo '<input type="hidden" name="task" value="copy_save">';
   	echo '<input type="hidden" name="file_name" value="'.$this->file_name.'">';
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
   	$form = Form::getInstance('css', LARP_FORMS_PATH.'/css.xml');
	$form->setValue('new_file_name', null, $this->new_file_name);	   
	echo $form->renderField('new_file_name');
	echo $form->renderField('submit1');
	echo '</form>';	
	LARP_admin::viewEnd();
}

}