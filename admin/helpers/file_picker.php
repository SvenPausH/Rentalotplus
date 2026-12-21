<?php 
/********************************************************************
Product		: Multiple
Date        : 20 May 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access'); 

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;

class LA_file_pick
{

//-------------------------------------------------------------------------------
// Show the file picker
//
static function file_picker()
{         
	$component = basename(JPATH_COMPONENT);
	$document = Factory::getDocument();
	$document->addScript(Uri::root(true).'/administrator/components/'.$component.'/assets/'.'file_picker.js?2');

// get the parameters
// ------------------
// mode = "file" or "image"
//  - in file mode, base_dir is the absolute path of the directory to browse, retrieved from the session
//  - in image mode, base_dir is the current site, but we only allow access to /media and /images
// dir  = current sub_directory relative to base_dir

	$jinput = Factory::getApplication()->input;
	$mode = $jinput->get('mode','file', 'string');
	$current_dir = $jinput->get('dir','', 'string');
	$initial_file = $jinput->get('ifile','', 'string');	// filename on entry
	$return_field = $jinput->get('return_field','', 'string');
	$return_icon_field = $jinput->get('return_icon_field','', 'string');
	if ($mode == 'file')
		{
		$app = Factory::getApplication();
		$base_dir = $app->getUserState($component.'.fpicker.base_dir', '');
		}
	else
		$base_dir = JPATH_SITE;

// make the link to call ourself

	$link = 'index.php?option='.$component.'&task=fp_picker&tmpl=component&mode='.$mode.
		'&return_field='.$return_field.'&return_icon_field='.$return_icon_field;

// get the absolute path of the current directory

	if (empty($current_dir))
        $abs_path = $base_dir;
    else
		$abs_path = $base_dir.'/'.$current_dir;

	if (str_replace('\\', '/', realpath($abs_path)) != str_replace('\\', '/', $abs_path))		// for Windows
		{
		$abs_path = $base_dir;
		$current_dir = '';
		}

	if ($mode == 'image')
		{
		$parts = explode('/',$current_dir);
		if (!in_array($parts[0], array('','media','images')))
			{
			$abs_path = $base_dir;
			$current_dir = '';
			}
		}

//	LAxx_trace::trace("File Picker ($mode): base_dir = $base_dir, current_dir = $current_dir, abs_path = $abs_path");

	if (empty($current_dir))
		$return_path = '';
	else
		$return_path = $current_dir.'/';

// start the form

	echo '<form name="fp_form" class="fp_form" method="post">';
	echo '<input type="hidden" name="option" value="'.$component.'">';
	echo '<input type="hidden" name="fp_file_selected" id="fp_file_selected" value="">';
		
// if we are not in our base folder, show the 'up' button

	if (empty($current_dir))
		$up_button = '';
	else
		{
		$parent_abs = dirname($abs_path);						// get full absolute parent dir
		$parent_rel = substr($parent_abs, strlen($base_dir)+1);		// make it relative to base
		$up_link = $link.'&dir='.$parent_rel;
		$up_text = '<span class="icon-folder"></span> <span class="icon-arrow-up-4"></span>';
		$up_button = '<a href="'.$up_link.'"><button type="button" class="btn btn-small btn-success">'.$up_text.'</button></a> ';
		}
	if ($return_icon_field == '')
		$return_icon_attribs = '';
	else
		$return_icon_attribs = ' data-return-icon="'.$return_icon_field.'" data-jroot="'.Uri::root(true).'"';
	$save_button = '<button type="button" class="btn btn-small btn-success fpj_save"'. 
		' data-return-path="'.$return_path.'" data-return-field="'.$return_field.'"'.$return_icon_attribs.' id="fp_save_button" disabled="disabled">'.
		'<span class="icon-apply"></span> '.Text::_('JAPPLY').'</button>';
	$cancel_button = '<button type="button" class="btn btn-small btn-success fpj_close"><span class="icon-cancel"></span> '.Text::_('JTOOLBAR_CANCEL').'</button>';

// top bar - the current directory, save and cancel buttons

	echo '<div class="fp_hdr">';
	echo '<div class="fp_buttons">'.$up_button.' '.$save_button.' '.$cancel_button.'</div>';
	echo '<div class="lad-break-word"><span>'.$current_dir.'</span>/<span id="fp_filename">&nbsp;</span></div>';
	echo '</div>';
	echo '<div class="fp_main">';

// draw folder icons

	$folders = glob($abs_path.'/*', GLOB_ONLYDIR);
	foreach ($folders as $folder)
		{
		$site_relative_folder = str_replace(JPATH_SITE.'/', '', $folder);
		if (($mode == 'image') && empty($current_dir) && !in_array($site_relative_folder, array('images', 'media')))
			continue;
		if (($mode == 'image') && !self::dir_contains_images($folder))
			continue;
		$folder = basename($folder);
		$folder_icon = '<span class="icon-folder" title="'.$folder.'"></span>';
		if (empty($current_dir))
			$path = $folder;
		else
			$path = $current_dir.'/'.$folder;
		$dir_link = $link.'&dir='.urlencode($path);
		echo '<div class="fp_item" style="display:inline-block;overflow:hidden"><a href="'.$dir_link.'"><div class="fp_folder">'.$folder_icon.'<br>'.$folder.'</div></a></div>';
		}
		
// show files or icons

	if ($mode == 'file')
		$files = glob($abs_path.'/*');
	else
		$files = glob($abs_path.'/*.{jpg,gif,png,GIF,PNG,JPG}', GLOB_BRACE);
	foreach ($files as $i => $filename)
		{
		$filename = basename($filename);
		if (is_dir($abs_path.'/'.$filename))		// don't show directories in the file list
			continue;
		if ($mode == 'file')
			echo self::make_text($abs_path, $filename, $i);
		else
			echo self::make_image($current_dir, $filename);
		}
	echo "</form></div>";
}

//-------------------------------------------------------------------------------
// Make an icon and a line of text for a single file
//
static function make_text($abs_path, $filename, $row)
{
	$icon = self::icon($filename);
	if ($row & 1)
		$style = 'fp_odd';
	else
		$style = 'fp_even';
	$size = self::_filesize($abs_path.'/'.$filename);
	$date_time = self::_filetime($abs_path.'/'.$filename);
	$line = '<div id="'.$filename.'" name="fp_file" class="fpj_file_item fp_inactive">';
	$line .= '<div class="fp_txtcol1">'.$icon.'</div>';
	$line .= '<div class="fp_txtcol2">'.$filename.'</div>';
	$line .= '<div class="fp_txtcol3">'.$size.'</div>';
	$line .= '<div class="fp_txtcol4">'.$date_time.'</div>';
	$line .= '</div>';
	return '<div class="fp_item '.$style.'">'.$line.'</div>';
}

//-------------------------------------------------------------------------------
// Make an image tag - don't show images in the root directory
//
static function make_image($current_dir, $filename)
{
	if (empty($current_dir))
		return '';
	$img_tag = '<img id="'.$filename.'" name="fp_file" src="'.Uri::root(true).'/'.$current_dir.'/'.$filename.'" alt=""'.
		' title="'.$filename.'" class="fpj_file_item fp_inactive">';
	return '<div class="fp_img_outer"><div></div>'.$img_tag.'</div>';
}

//-------------------------------------------------------------------------------
// Get an icon for a file type
//
static function icon($filename)
{
	$extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (in_array($extension, array('png','jpg','jpeg','gif','tif','tiff')))
		return '<span class="icon-image lad-list-icon" style="color:#1e88e5"></span>';
    if (in_array($extension, array('mp4','mpg','avi','flv','mpeg')))
		return '<span class="icon-video lad-list-icon" style="color:#1e88e5"></span>';
    if (in_array($extension, array('mp3','aac','flac','wma','alac')))
		return '<span class="icon-music lad-list-icon" style="color:#1e88e5"></span>';
	switch ($extension)
		{
		case 'zip':  return '<span class="icon-file lad-list-icon" style="color:black"></span>'; 
		case 'pdf':  return '<span class="icon-printer lad-list-icon" style="color:#e6252b"></span>'; 
		default:     return '<span class="icon-file lad-list-icon" style="color:#1e88e5"></span>';  
		}
}

//-------------------------------------------------------------------------------
// Get the file size for a file
//
static function _filesize($path)
{
	if ($path == '')
		return '';
	if (!is_file($path))
		return '';
	$size = filesize($path);
	$txt = array("b","Kb","Mb","Gb","Tb","Pb","Eb","Zb","Yb");
	$factor = floor((strlen($size) - 1) / 3);
	return sprintf("%.2f", $size / pow(1024, $factor)).$txt[$factor];
}

//-------------------------------------------------------------------------------
// Get the file date and time for a file
//
static function _filetime($path)
{
	if ($path == '')
		return '';
	if (!is_file($path))
		return '';
	$time = filemtime($path);
	return date("d M Y, H:i", $time);
}

//-------------------------------------------------------------------------------
// return true if a directory contains any images
//
static function dir_contains_images($path)
{
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
    foreach ($it as $filename)
        {
        if ($filename->isDir())
            continue;
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (in_array($extension, array('png','jpg','jpeg','gif','tif','tiff')))
            return true;
        }
    return false;
}

}