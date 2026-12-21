<?php
/********************************************************************
Product		: RentalotPlus
Date        : 5 August 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

define("LARP_CAPTCHA_NONE", 0);
define("LARP_CAPTCHA_WORDS_EASY", 1);
define("LARP_CAPTCHA_WORDS_HARD", 2);
define("LARP_CAPTCHA_MATHS_EASY", 3);
define("LARP_CAPTCHA_MATHS_HARD", 4);

class Secure_captcha
{

// -------------------------------------------------------------------------------
// Display the secureimage captcha image and reload button
//
static function show_secure_captcha($config_data, $error)
{
	if ($error != '')
		$field_class = 'class="rp_error_field"';
	else
		$field_class = '';
	$lang_info = LARP_Util::get_lang_info('CURRENT');
	$s_img_src = Uri::root(true).'/index.php?option='.LARP_COMPONENT.$lang_info['url_param'].'&tmpl=component&controller=enquiry&task=captcha_image&r='.rand();	
	LARP_trace::trace("show_secure_captcha: $s_img_src");
	$captcha_img = '<img class="rp_captcha_img" src="'.$s_img_src.'" id="captcha_img" height="50" width="120" alt="'.$config_data->enq_captcha_prompt.'">';		
	$reload_image = '<span class="rp_captcha_reload rpdTooltip rpj_reload_captcha" title="'.Text::_('COM_RENTALOTPLUS_CAPTCHA_RELOAD').'" ></span>';
	$html = '<div class="rp_captcha_inner">';
	$html .= '<label for="secure_captcha_code">'.$config_data->enq_captcha_prompt.'</label>';
	$html .= '<input type="text" name="secure_captcha_code" id="secure_captcha_code" autocomplete="off" spellcheck="false" '.$field_class.'> ';
	$html .= $captcha_img.$reload_image;
	if ($error != '')
		$html .= '<br><div class="rp_error">'.$error.'</div>';
	$html .= '</div>';
	return $html;
}

// -------------------------------------------------------------------------------
// Serve the current captcha image to the browser
//
static function show_image($config_data)
{
	require_once(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/captcha/securimage.php');
	$s_img = new securimage();
	switch ($config_data->enq_captcha)
		{
		case LARP_CAPTCHA_WORDS_EASY:
			$s_img->captcha_type = Securimage::SI_CAPTCHA_STRING;
			$s_img->num_lines    = 0;
			$s_img->perturbation = 0.75;
			$s_img->noise_level  = 1;
			break;
		case LARP_CAPTCHA_WORDS_HARD:
			$s_img->captcha_type = Securimage::SI_CAPTCHA_STRING;
			$s_img->num_lines    = 5;
			$s_img->perturbation = 0.85;
			$s_img->noise_level  = 2;
			break;
		case LARP_CAPTCHA_MATHS_EASY:
			$s_img->captcha_type = Securimage::SI_CAPTCHA_MATHEMATIC;
			$s_img->num_lines    = 0;
			$s_img->perturbation = 0.75;
			break;
		case LARP_CAPTCHA_MATHS_HARD:
			$s_img->captcha_type = Securimage::SI_CAPTCHA_MATHEMATIC;
			$s_img->num_lines    = 8;
			$s_img->perturbation = 0.85;
			$s_img->noise_level  = 1;
			break;
		}
	$s_img->use_wordlist = true;
	$s_img->wordlist_file = JPATH_ROOT.'/administrator/components/com_rentalotplus/helpers/captcha/words.txt';
	$s_img->namespace = LARP_COMPONENT;
	$s_img->image_height = 50;
	$s_img->image_width = 120;
	$s_img->image_bg_color = new Securimage_Color('#FFFFFF');
	if (strstr($config_data->enq_captcha_colour, '#'))
		$s_img->text_color = new Securimage_Color($config_data->enq_captcha_colour);
	else
		$s_img->text_color = new Securimage_Color('#'.$config_data->enq_captcha_colour);
	$s_img->line_color = new Securimage_Color('#BABCFF');
	$s_img->show(LARP_SITE_ASSETS_PATH.'images/cap_back.png');
}

// -------------------------------------------------------------------------------
// Check if the user entered the correct code
// returns true for yes
//         false for no
//
static function check($code_entered)
{
	require_once(JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/captcha/securimage.php');
	$s_img = new securimage();
	$s_img->namespace = LARP_COMPONENT;
	$ret = $s_img->check($code_entered);
	if ($ret)
		LARP_trace::trace("Captcha code [$code_entered] PASS");
	else
		LARP_trace::trace("Captcha code [$code_entered] FAIL");
	return $ret;
}

}