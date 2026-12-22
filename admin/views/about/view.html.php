<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Http\HttpFactory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Toolbar\ToolbarHelper;

Class RentalotplusViewAbout extends HtmlView
{
function display($tpl = null)
{
	LARP_admin::addSubMenu('about');
	LARP_admin::viewStart();
	ToolbarHelper::title(LARP_COMPONENT_NAME.': '.Text::_('COM_RENTALOTPLUS_ABOUT'), 'lad.png');
		
// we need a form for the trace controls

	echo '<form method="post" name="adminForm" id="adminForm" class="form-horizontal">';
	echo HTMLHelper::_('form.token');
    echo '<input type="hidden" name="option" value="com_rentalotplus">';
    echo '<input type="hidden" name="task" value="">';
    echo '<input type="hidden" name="controller" value="about">';

// get the latest version info

    $this->latest_version = '';
	$this->get_version();
	if (($this->latest_version != '') && LARP_update_channel::test_channel())
		$this->latest_version .= ' ('.Text::_('COM_RENTALOTPLUS_UPDATE_CHANNEL_TEST').')';
    
// build the about page

	$about['name'] = LARP_COMPONENT_NAME;
	$about['prefix'] = 'COM_RENTALOTPLUS';
	$about['current_version'] = LARP_Util::getComponentVersion();
    $about['latest_version'] = $this->latest_version;
	$about['reference'] = 'rentalotplus';
	$about['link_version'] = "https://github.com/SvenPausH/Rentalotplus";
	$about['link_doc'] = "https://github.com/SvenPausH/Rentalotplus";
	//$about['link_rating'] = "https://extensions.joomla.org/extension/vertical-markets/booking-a-reservations/rentalot-plus/";
	$about['link_rating'] = "https://github.com/SvenPausH/Rentalotplus";
	$this->draw_about($about);
	echo '<p></p>';
	Form::addFieldPath(LARP_FORM_FIELD_PATH);
	$form = Form::getInstance('about_form', LARP_FORMS_PATH.'/about.xml');
    $form->bind($this);
	echo $form->renderField('buttons');  
	echo '</form>';    
	LARP_admin::viewEnd();
}

//------------------------------------------------------------------------------
// draw the about screen - this is the same in all our components
//
function draw_about($about)
{
	echo '<h3>'.$about['name'].': '.Text::_($about['prefix'].'_HELP_TITLE').'</h3>';

	echo '<h4>'.Text::_($about['prefix'].'_HELP_RATING').' ';
	echo HTMLHelper::link($about['link_rating'], 'GitHub', 'target="_blank"').'</h4>';

	echo '<table class="table table-striped table-bordered width-auto">';
	
	echo '<tr><td>'.Text::_($about['prefix'].'_VERSION').'</td>';
	echo '<td>'.$about['current_version'].'</td></tr>';
	
	if ($about['latest_version'] != '')
		echo '<tr><td>'.Text::_($about['prefix'].'_LATEST_VERSION').'</td><td>'.$about['latest_version'].'</td></tr>';

	echo '<tr><td>'.Text::_($about['prefix'].'_HELP_CHECK').'</td>';
	echo '<td>'.HTMLHelper::link($about['link_version'], 'RentaLotPlus - '.$about['name'], 'target="_blank"').'</td></tr>';

	echo '<tr><td>'.Text::_($about['prefix'].'_HELP_DOC').'</td>';
	echo '<td>'.HTMLHelper::link($about['link_doc'], "https://github.com/SvenPausH/Rentalotplus", 'target="_blank"').'</td></tr>';

	echo '<tr><td>'.Text::_($about['prefix'].'_HELP_LES_ARBRES').'</td>';
	echo '<td>'.HTMLHelper::link("https://github.com/SvenPausH/Rentalotplus", 'RentaLotPlus', 'target="_blank"').'</td></tr>';
		
	if (!empty($about['extra']))
		foreach($about['extra'] as $row)
			echo '<tr><td>'.$row['left'].'</td><td>'.$row['right'].'</td></tr>';

	echo '</table>';
}
	
//------------------------------------------------------------------------------
// get the latest version info
//
function get_version()
{
// The latest version comes from the update file of the chosen update channel (the same file Joomla
// uses as update server): updates.xml of the latest GitHub release, or updates-test.xml for test versions. It is cached for one hour in Joomla's tmp folder, never in the component
// folder: the installer would try to read a stray xml file there.
	@unlink(JPATH_ROOT.'/administrator/components/com_rentalotplus/latest_version.xml');	// left by older versions
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/update_channel_helper.php';
	$test = LARP_update_channel::test_channel();
	$cache_file = Factory::getApplication()->get('tmp_path').'/rentalotplus_latest_version'.($test ? '_test' : '').'.txt';
	if (file_exists($cache_file) && ((time() - @filemtime($cache_file)) < 3600))
		{
		$this->latest_version = trim((string) @file_get_contents($cache_file));
		return;
		}
	$version = '';
	try
		{
		$http = HttpFactory::getHttp();
		$response = $http->get(LARP_update_channel::feed_url(), array(), 10);
		if ($response->code == 200)
			$version = trim(self::str_between($response->body, '<version>', '</version>'));
		}
	catch (\Throwable $e)
		{
		LARP_trace::trace("About: latest version not available: ".$e->getMessage());
		}
	if (!preg_match('/^[0-9][0-9.]*(-[a-z]+[0-9]*)?$/i', $version))
		$version = '';
	@file_put_contents($cache_file, $version);		// also cache a failure, so the page doesn't wait every time
	$this->latest_version = $version;
}
				
function str_between($string, $start, $end)
{
    $string = ' '.$string;
    $pos = strpos($string, $start);
    if ($pos == 0)
        return '';
    $pos += strlen($start);
    $len = strpos($string, $end, $pos) - $pos;
    return substr($string, $pos, $len);
}

		
}

			
