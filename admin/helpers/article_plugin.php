<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 23 August 2024
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;

#[\AllowDynamicProperties]
class LARP_article_plugin_helper
{

//-------------------------------------------------------------------------------
// This is the main code of the article plugin
// Keeping it outside the actual plugin means it isn't parsed for every article
// and means we can update plugin functionality without changing the actual plugin
//
function article_plugin(&$plugin_object, $joomla_context, &$article, &$article_params)
{
// Create an array ($matches) of {rentalot_plus} tags in the article
// $match[0] contains the entire {rentalot_plus ...} tag to be replaced
// $match[1] contains the call parameter(s)

	$regex = "#{rentalot_plus(?!_...)(.*?)}#s";
	if (preg_match_all($regex, $article->text, $matches, PREG_SET_ORDER) == 0)
		return;
	$match = $matches[0];		// the first match
	$document = Factory::getDocument();
	$doc_type = $document->getType();

// include the files we need. The main helper includes the trace_helper

	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/common_helper.php';
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/db_helper.php';
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/view_helper.php';
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/config_base.php';
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/currency.php';
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/unit.php';

// trace the call

	if (LARP_trace::tracing())
		{
		LARP_trace::trace(date("d/m/y H:i").' ================================ [Plugin Call] ================================');
		if (defined('JPATH_COMPONENT'))
			$component = basename(JPATH_COMPONENT);
		else
			$component = 'none';	// e.g. we are in a Module
		$uri = Uri::getInstance();
		$url_path = ltrim($uri->getPath(),'/\\');
		if (isset($article->id))
			LARP_trace::trace("Plugin called from: $component, Context: [".$joomla_context."], Article ID: [".$article->id."], Title: [".$article->title."], Language: [".$article->language."], Url_path [$url_path], Doc Type [$doc_type]");
		else
			LARP_trace::trace("Plugin called from: $component, Context: [".$joomla_context."], Url_path [$url_path], Doc Type [$doc_type]");
		$langObj = Factory::getLanguage();
		$language = $langObj->get('tag');			// get the current site language
		$session = Factory::getApplication()->getSession();
		$session_id = $session->getId();
		LARP_trace::trace("Site language is $language, Session id is $session_id");
		$input = Factory::getApplication()->input;
		if (!empty($input->get->getArray()))
			LARP_trace::trace("Get data: ".print_r($input->get->getArray(),true));
		if (!empty($input->post->getArray()))
			self::trace("Post data: ".print_r($input->post->getArray(),true));
		LARP_trace::trace("Plugin matches: ".print_r($matches,true));
        }

// update the user's context in the session

	$this->context = LARP_Util::update_context_from_inputs();
	LARP_trace::trace('User context: '.print_r($this->context,true));
            
// Load the component language file

	$plugin_object->loadLanguage('com_rentalotplus',JPATH_ADMINISTRATOR.'/components/com_rentalotplus');

// Get the config model

	$this->config_model = new RentalotplusModelConfig_Base;
	$this->config_data = $this->config_model->getData(CONFIG_CATEGORY_GENERAL.','.CONFIG_CATEGORY_ENQUIRY.','.CONFIG_CATEGORY_SELFBOOK.','.CONFIG_CATEGORY_SCHEDULE.','.CONFIG_CATEGORY_CLASSIC.','.CONFIG_CATEGORY_MAP);
	if ($this->config_data === false)
		{
		$html = "<strong>{rentalot_plus: Failed to get config data}</strong>";
		$article->text = str_replace($match[0], $html, $article->text);
		return;
		}

// call the notifier, in case the site only uses the plugin and does not have any component views

    require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/notifier.php';
    LARP_notifier::notify_check();

// if site_access is set to 1 (registered only), check if the user is logged in

	if ($this->config_data->site_access)
		{
		$user = LARP_Util::getUser();
		if ($user->guest)
			{
			$html = Text::_('JERROR_ALERTNOAUTHOR');
			$article->text = str_replace($match[0], $html, $article->text);
			return;
			}
		}

// Get the base currency and the current user selected currency info

	$currency_model = new RentalotplusModelCurrency;
	$this->base_currency = $currency_model->getBaseCurrencyCode();
	$this->current_currency_row = $currency_model->getCurrencyByCode($this->context['currency']);
	$this->currency_list = $currency_model->getCurrencyArray(1);
	$this->num_currencies = count($this->currency_list);

// Get the list of Units

	$this->unit_model = new RentalotplusModelUnit;
	$this->unit_list = $this->unit_model->getUnitArray('', 1); // published units only
	if ($this->unit_list === false)
		{
		$html = "<strong>{rentalot_plus: No Units found}</strong>";
		$article->text = str_replace($match[0], $html, $article->text);
		return;
		}
	$this->num_units = count($this->unit_list);
	LARP_trace::trace('Number of units: '.$this->num_units);

// Load the front-end CSS and Javascript

	LARP_view::load_assets();
	
// Iterate through the {rentalot_plus} tags
// $match[0] contains the {rentalot_plus} tag to be replaced

	$search_count = 0;
	foreach ($matches as $match)
		{
		$param_error = $this->resolve_params($match[1]);	// resolve all parameters
		if ($param_error != '')
			{
			$html = "<strong>{rentalot_plus: ".$param_error."}</strong>";
			$article->text = str_replace($match[0], $html, $article->text);
			return;
			}

// if a unit was specified, it must exist

		if (($this->resolved_params->unit_id != 0) && ($this->resolved_params->unit_id !== 'all'))
			if (!array_key_exists($this->resolved_params->unit_id,$this->unit_list))
				{
				$html = "<strong>{rentalot_plus: Unit ".$this->resolved_params->unit_id." not found}</strong>";
				$article->text = str_replace($match[0], $html, $article->text);
				return;
				}

// generate the required view

		switch ($this->resolved_params->view)
			{
            case 'nothing':
                $html = '';         // just remove the plugin call with nothing - but we have already checked if th notifier needs to run
                break;
                
			case 'check':
					$html = $this->display_check();
				break;
			
			case 'search':
				if ($search_count == 0)
					{
					$html = $this->display_search();
					$search_count ++;
					}
				else
					$html = '';		// we only allow one instance of search
				break;
			
			case 'classic':
				$html = $this->display_classic();
				break;
			
			case 'prices':
				$html = $this->display_prices();
				break;
			
			case 'daily':
				$html = $this->display_daily();
				break;
			
			case 'block':
				$html = $this->display_block();
				break;
			
			case 'extras':
				$html = $this->display_extras();
				break;
				
			case 'unit':
				$html = $this->display_unit();
				break;
			case 'unit_name':
				$html = $this->display_unit_name();
				break;
			case 'unit_short':
				$html = $this->display_unit_short();
				break;
			case 'unit_long':
				$html = $this->display_unit_long();
				break;
			case 'unit_attrib_1':
				$html = $this->display_unit_attrib_1();
				break;
			case 'unit_attrib_2':
				$html = $this->display_unit_attrib_2();
				break;
			case 'unit_attrib_3':
				$html = $this->display_unit_attrib_3();
				break;
			case 'unit_sleeps':
				$html = $this->display_unit_sleeps();
				break;
				
			case 'key':
				$html = $this->display_key();
				break;
				
			case 'buttons':
				$html = $this->display_buttons();
				break;
				
			case 'selectors':
				$html = $this->display_selectors();
				break;
				
			case 'map':
				$html = $this->display_map();
				break;
				
			case 'enquiry':
				$html = $this->display_enquiry();
				break;
				
			case 'stop':			// prevents the plugin processing any more calls on this page
				$html = '';
				break;
				
			default:
				$html = "<strong>{rentalot_plus: Unsupported view: ".$this->resolved_params->view."}</strong>";
			}
			
// merge the form into the article
// note that this will replace all occurrences of the call, even after a view=stop !

		LARP_trace::trace("Plugin replacing ".$match[0]." with ".strlen($html)." characters");
		LARP_trace::trace("... first 500:\n".substr($html,0,500));
		$article->text = str_replace($match[0], $html, $article->text);
		if ($this->resolved_params->view == 'stop')			// if view=stop, don't process any more calls
			break;
		}
}

// -------------------------------------------------------------------------------
// Display the block view
//
function display_block()
{
	$unit_id = $this->resolved_params->unit_id;
	$html = '';
	if ($this->resolved_params->show_selectors)
		{
		if (empty($unit_id))
			$unit_list = $this->unit_list;
		else
			$unit_list = array();		// called for a specific unit so do not show unit selector
		$html =  LARP_view::draw_selectors($unit_list, $this->currency_list, $this->config_data->front_unit_name);
		$html .= '<div class="rp_after_selectors"></div>';
		}

	if (empty($unit_id))
		$unit_id = $this->context['unit_id'];
		
	LARP_trace::trace("Plugin drawing block view for unit $unit_id");
		
	require_once JPATH_SITE.'/components/com_rentalotplus/models/classic.php';
	$classic_model = new RentalotplusModelClassic;
	$items = $classic_model->getData($unit_id, 
					$this->resolved_params->date_from, 
					$this->resolved_params->date_to, 
					$this->config_data->date_format, 
					$this->config_data->week_numbers, 
					$this->current_currency_row->customer_rate);
	$numrows = count($items);
	if ($numrows == 0)
		$html .= Text::_('COM_RENTALOTPLUS_NO_PRICE_UNIT');
	else
		{												// plugin parameters override config
		if ($this->resolved_params->layout != 'config')
			$this->config_data->block_layout = $this->resolved_params->layout;		// 'full' or 'scroll'
		if ($this->resolved_params->enquiry_link !== 'config')
			$this->config_data->block_enquiry_link = $this->resolved_params->enquiry_link;
		if ($this->resolved_params->book_link !== 'config')
			$this->config_data->block_book_link = $this->resolved_params->book_link;
		require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/view_block_helper.php';
		$html .= LARP_block_view::draw_block_view($items, $this->config_data, $this->current_currency_row, $unit_id);
		}
	return $html;
}

// -------------------------------------------------------------------------------
// Display the daily view
//
function display_daily()
{
	$unit_id = $this->resolved_params->unit_id;
	$html = '';
	if ($this->resolved_params->show_selectors)
		{
		if (empty($unit_id))
			$unit_list = $this->unit_list;
		else
			$unit_list = array();		// called for a specific unit so do not show unit selector
		$html =  LARP_view::draw_selectors($unit_list, $this->currency_list, $this->config_data->front_unit_name);
		$html .= '<div class="rp_after_selectors"></div>';
		}

	if (empty($unit_id))
		$unit_id = $this->context['unit_id'];
		
	LARP_trace::trace("Plugin drawing daily view for unit $unit_id");
			
	require_once JPATH_SITE.'/components/com_rentalotplus/models/classic.php';
	$classic_model = new RentalotplusModelClassic;
	$items = $classic_model->getData($unit_id, 
					$this->resolved_params->date_from, 
					$this->resolved_params->date_to, 
					$this->config_data->date_format, 
					$this->config_data->week_numbers, 
					$this->current_currency_row->customer_rate);
	$numrows = count($items);
	if ($numrows == 0)
		$html .= Text::_('COM_RENTALOTPLUS_NO_PRICE_UNIT');
	else
		{												// plugin parameters override config
		if ($this->resolved_params->layout != 'config')
			switch ($this->resolved_params->layout)				// internally we use numbers
				{
				case 'full':      $this->config_data->daily_columns = 99;  break;   // invokes full 'auto' mode
				case 'condensed': $this->config_data->daily_columns = 0;   break;   // month-selector mode
				case 'scroll':    $this->config_data->daily_columns = 200; break;   // scrolling slider mode
				case 'slider-1':  $this->config_data->daily_columns = 101; break;   // slider 1
				case 'slider-2':  $this->config_data->daily_columns = 102; break;
				case 'slider-3':  $this->config_data->daily_columns = 103; break;
				case 'slider-4':  $this->config_data->daily_columns = 104; break;
				case 'slider-5':  $this->config_data->daily_columns = 105; break;
				}
		if ($this->resolved_params->max_months != 'config')
			$this->config_data->avail_maxcalendars = $this->resolved_params->max_months;
		if ($this->resolved_params->show_key !== 'config')
			$this->config_data->daily_show_key = $this->resolved_params->show_key;
		if ($this->resolved_params->show_prices !== 'config')
			$this->config_data->avail_daily_prices = $this->resolved_params->show_prices;

		require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/view_daily_helper.php';
		$html .= LARP_daily_view::draw_daily_view($items, $this->config_data, $this->current_currency_row, $unit_id);
		}
		
// draw buttons, if required

	if ($this->resolved_params->book_button !== 'config')
		$this->config_data->daily_book_button = $this->resolved_params->book_button;

	if ($this->resolved_params->enquiry_button !== 'config')
		$this->config_data->daily_enquiry_button = $this->resolved_params->enquiry_button;

	if (($this->config_data->daily_book_button) || ($this->config_data->daily_enquiry_button))
		{
        $unit_data = $this->unit_model->getOne($unit_id);
		if ($unit_data->bookable_online)
			$book_button = $this->config_data->daily_book_button;
		else
			$book_button = false;
		$html .= LARP_view::draw_buttons(false, $this->config_data->daily_enquiry_button, $book_button, $unit_id);
		}
	
	return $html;
}

// -------------------------------------------------------------------------------
// Display the classic view
//
function display_classic()
{
	$unit_id = $this->resolved_params->unit_id;
	$html = '';
	if ($this->resolved_params->show_selectors)
		{
		if (empty($unit_id))
			$unit_list = $this->unit_list;
		else
			$unit_list = array();		// called for a specific unit so do not show unit selector
		$html =  LARP_view::draw_selectors($unit_list, $this->currency_list, $this->config_data->front_unit_name);
		$html .= '<div class="rp_after_selectors"></div>';
		}
	if (empty($unit_id))
		$unit_id = $this->context['unit_id'];		
	LARP_trace::trace("Plugin drawing classic view for unit $unit_id");
		
	require_once JPATH_SITE.'/components/com_rentalotplus/models/classic.php';
	$classic_model = new RentalotplusModelClassic;
	$items = $classic_model->getData($unit_id, 
					$this->resolved_params->date_from, 
					$this->resolved_params->date_to, 
					$this->config_data->date_format, 
					$this->config_data->week_numbers, 
					$this->current_currency_row->customer_rate,
					$this->config_data->day_offset);
	$numrows = count($items);

	if ($this->resolved_params->enquiry_link !== 'config')
		$this->config_data->classic_enquiry_link = $this->resolved_params->enquiry_link;

	if ($this->resolved_params->book_link !== 'config')
		$this->config_data->classic_book_link = $this->resolved_params->book_link;

	if ($this->resolved_params->layout == 'noarrive')
		$this->config_data->from_column = 0;

	if ($this->resolved_params->layout == 'nodepart')
		$this->config_data->to_column = 0;

	if ($numrows == 0)
		$html .= Text::_('COM_RENTALOTPLUS_NO_PRICE_UNIT');
	else
		{
		require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/view_classic_helper.php';
		$html .= LARP_classic_view::draw_classic_table($items, $this->config_data, $this->current_currency_row, $unit_id);
		}
	return $html;
}

// -------------------------------------------------------------------------------
// Display the season price table
//
function display_prices()
{
	$unit_id = $this->resolved_params->unit_id;
	$html = '';
	if ($this->resolved_params->show_selectors)
		{
		if (empty($unit_id))
			$unit_list = $this->unit_list;
		else
			$unit_list = array();
		$html =  LARP_view::draw_selectors($unit_list, $this->currency_list, $this->config_data->front_unit_name);
		$html .= '<div class="rp_after_selectors"></div>';
		}
	if (empty($unit_id))
		$unit_id = $this->context['unit_id'];
	LARP_trace::trace("Plugin drawing prices view for unit $unit_id, extras [".implode(',', $this->resolved_params->extra_ids)."]");

	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/view_prices_helper.php';
	$extra_names = array();
	$rows = LARP_prices_view::get_rows($unit_id,
					$this->resolved_params->date_from,
					$this->resolved_params->date_to,
					$this->current_currency_row->customer_rate,
					$this->resolved_params->extra_ids,
					$extra_names);
	if (is_string($rows))
		return "<strong>{rentalot_plus: ".$rows."}</strong>";
	if (empty($rows))
		return $html.Text::_('COM_RENTALOTPLUS_NO_PRICE_UNIT');

	$html .= LARP_prices_view::draw_table($rows, $this->config_data, $this->current_currency_row, $extra_names, $this->resolved_params->table_class);
	return $html;
}

// -------------------------------------------------------------------------------
// Display the extras
//
function display_extras()
{
	$unit_id = $this->resolved_params->unit_id;
	if (empty($unit_id))
		$unit_id = $this->context['unit_id'];
	LARP_trace::trace("Plugin drawing extras for unit $unit_id");	
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/extra.php';
	if (!$this->resolved_params->heading)
		$this->config_data->front_extras_name = '';
	$extra_model = new RentalotplusModelExtra;
	$extras_list = $extra_model->getOneBookingExtras(0, $this->current_currency_row->customer_rate, 1, $unit_id);
	$html = LARP_view::draw_extras($extras_list, $this->current_currency_row->currency_format, $this->current_currency_row->symbol, $this->config_data, $this->resolved_params->heading_level);
	return $html;
}

// -------------------------------------------------------------------------------
// Display the daily view key
//
function display_key()
{
	LARP_trace::trace("Plugin drawing key");
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/view_daily_helper.php';
	$html = '<div class="rp_daily_key">';
	$html .= "\n".LARP_daily_view::draw_daily_view_key($this->config_data);
	$html .= '</div>';
	return $html;
}

// -------------------------------------------------------------------------------
// Display a unit with it's full heading, name, sleeps, attributes, and long description
//
function display_unit()
{
	$unit_id = $this->resolved_params->unit_id;
	if (empty($unit_id))
		$unit_id = $this->context['unit_id'];
	LARP_trace::trace("Plugin drawing unit full display for unit $unit_id");	
	$unit_data = $this->unit_model->getOne($unit_id);							// get the Unit record	
	if ($this->resolved_params->heading)
		{
		require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/attribute.php';
		$attribute_model = new RentalotplusModelAttribute;
		$unit_attributes = $attribute_model->getOneUnitAttributes($unit_id);
		$heading = LARP_view::draw_UnitHeading($this->config_data, $unit_data, $unit_attributes);
		}
	else
		$heading = '';		
	return $heading.LARP_view::draw_UnitDescription($unit_data, array(), $this->config_data);    // don't draw the attributes
}

// -------------------------------------------------------------------------------
// Display a unit name
//
function display_unit_name()
{
	$unit_id = $this->resolved_params->unit_id;
	if (empty($unit_id))
		$unit_id = $this->context['unit_id'];
	LARP_trace::trace("Plugin drawing unit name for unit $unit_id");	
	$unit_data = $this->unit_model->getOne($unit_id);							// get the Unit record    
    return $unit_data->unit_name;
}

// -------------------------------------------------------------------------------
// Display a unit short description
//
function display_unit_short()
{
	$unit_id = $this->resolved_params->unit_id;
	if (empty($unit_id))
		$unit_id = $this->context['unit_id'];
	LARP_trace::trace("Plugin drawing unit short description for unit $unit_id");	
	$unit_data = $this->unit_model->getOne($unit_id);							// get the Unit record    
    return $unit_data->short_description;
}

// -------------------------------------------------------------------------------
// Display a unit long description
//
function display_unit_long()
{
	$unit_id = $this->resolved_params->unit_id;
	if (empty($unit_id))
		$unit_id = $this->context['unit_id'];
	LARP_trace::trace("Plugin drawing unit long description for unit $unit_id");	
	$unit_data = $this->unit_model->getOne($unit_id);							// get the Unit record    
    return $unit_data->description;
}

// -------------------------------------------------------------------------------
// Display a unit sleeps number
//
function display_unit_sleeps()
{
	$unit_id = $this->resolved_params->unit_id;
	if (empty($unit_id))
		$unit_id = $this->context['unit_id'];
	LARP_trace::trace("Plugin drawing unit sleeps for unit $unit_id");	
	$unit_data = $this->unit_model->getOne($unit_id);							// get the Unit record    
    return $unit_data->max_people;
}

// -------------------------------------------------------------------------------
// Display unit attributes the standard way
//
function display_unit_attrib_1()
{
	$unit_id = $this->resolved_params->unit_id;
	if (empty($unit_id))
		$unit_id = $this->context['unit_id'];
	LARP_trace::trace("Plugin drawing unit attrib_1 for unit $unit_id");	
	$unit_data = $this->unit_model->getOne($unit_id);							// get the Unit record    
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/attribute.php';
    $attribute_model = new RentalotplusModelAttribute;
    $attribute_array = $attribute_model->getOneUnitAttributes($unit_id);
    $html = LARP_view::draw_attribute_icons($attribute_array, $this->config_data);    
    return $html;
}

// -------------------------------------------------------------------------------
// Display unit attributes as a ul/li list, showing only attributes assigned to the unit
//
function display_unit_attrib_2()
{
	$unit_id = $this->resolved_params->unit_id;
	if (empty($unit_id))
		$unit_id = $this->context['unit_id'];
	LARP_trace::trace("Plugin drawing unit attrib_2 for unit $unit_id");	
	$unit_data = $this->unit_model->getOne($unit_id);							// get the Unit record    
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/attribute.php';
    $attribute_model = new RentalotplusModelAttribute;
    $attribute_array = $attribute_model->getOneUnitAttributes($unit_id);    
	$html = '';
    if ($this->config_data->attrib_icon_border)
        $class = ' class="rpdTooltip rp_attribute_icon rp_attribute_border"';
    else
        $class = ' class="rpdTooltip rp_attribute_icon"';
    if (empty($this->config_data->attrib_icon_size))
        $width = '';
    else
        $width = ' width="'.$this->config_data->attrib_icon_size.'"';
    if (!empty($attribute_array))
        $html .= '<ul class="rp_attribs">';
	foreach ($attribute_array as $attribute)
		if ($attribute['value'] == 1)
            {
            $html .= '<li>';
            if ($attribute['icon'] != '')
                $html .= '<img src="'.Uri::root(true).'/'.$attribute['icon'].'" title="'.$attribute['aname'].'"'.$width.$class.' alt="">';
            $html .= '<span>'.$attribute['aname'].'</span>';
            $html .= '</li>';
            }
    if (!empty($attribute_array))
        $html .= '</ul>';    
    return $html;
}

// -------------------------------------------------------------------------------
// Display unit attributes as a ul/li list, showing all attributes with different classes for assigned and not assigned
//
function display_unit_attrib_3()
{
	$unit_id = $this->resolved_params->unit_id;
	if (empty($unit_id))
		$unit_id = $this->context['unit_id'];
	LARP_trace::trace("Plugin drawing unit attrib_3 for unit $unit_id");
	$unit_data = $this->unit_model->getOne($unit_id);							// get the Unit record    
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/attribute.php';
    $attribute_model = new RentalotplusModelAttribute;
    $attribute_array = $attribute_model->getOneUnitAttributes($unit_id);    
	$html = '';
    if ($this->config_data->attrib_icon_border)
        $class = ' class="rpdTooltip rp_attribute_icon rp_attribute_border"';
    else
        $class = ' class="rpdTooltip rp_attribute_icon"';
    if (empty($this->config_data->attrib_icon_size))
        $width = '';
    else
        $width = ' width="'.$this->config_data->attrib_icon_size.'"';
    if (!empty($attribute_array))
        $html .= '<ul class="rp_attribs">';
	foreach ($attribute_array as $attribute)
        {
		if ($attribute['value'] == 1)
            $html .= '<li class="rp_attrib_y">';
        else
            $html .= '<li class="rp_attrib_n">';        
        if ($attribute['icon'] != '')
            $html .= '<img src="'.Uri::root(true).'/'.$attribute['icon'].'" title="'.$attribute['aname'].'"'.$width.$class.' alt="">';
        $html .= '<span>'.$attribute['aname'].'</span>';
        $html .= '</li>';
        }
    if (!empty($attribute_array))
        $html .= '</ul>';
    return $html;
}

// -------------------------------------------------------------------------------
// Display buttons
//
function display_buttons()
{
	LARP_trace::trace("Plugin drawing buttons for unit ".$this->resolved_params->unit_id);
	$enquiry_button = $this->resolved_params->enquiry_button;
	$book_button = $this->resolved_params->book_button;
	if (!empty($this->resolved_params->unit_id))	// if called for a specific unit, check it's bookable online
		{
		$unit_data = $this->unit_model->getOne($this->resolved_params->unit_id);
		if (!$unit_data->bookable_online)
			$book_button = false;
		}
	if (empty($this->resolved_params->unit_id))
		$html = LARP_view::draw_buttons(false, $enquiry_button, $book_button);	// use the context unit	
	else
		$html = LARP_view::draw_buttons(false, $enquiry_button, $book_button, $this->resolved_params->unit_id);		
	return $html;
}

// -------------------------------------------------------------------------------
// Display the unit and currency selectors
//
function display_selectors()
{
	LARP_trace::trace("Plugin drawing selectors for unit ".$this->resolved_params->unit_id);
	if (empty($this->resolved_params->unit_id))
		$unit_list = $this->unit_list;
	else
		$unit_list = array();		// called for a specific unit so do not show unit selector		
	return LARP_view::draw_selectors($unit_list, $this->currency_list, $this->config_data->front_unit_name);
}

// -------------------------------------------------------------------------------
// Display the check availability form
// a page can contain one of these per unit, so we use the unit_id as a suffix on all the element id's
//
function display_check()
{
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/date_pickers.php';
	LARP_trace::trace("Plugin drawing check view for unit ".$this->resolved_params->unit_id);
	$instance = '_'.$this->resolved_params->unit_id;
	$html = '<div class="rp_form_wrapper rpc_plugin_wrapper rpj_check_avail" data-inst="'.$instance.'" >';

	if ($this->resolved_params->show_selectors)
		{
		if (!empty($this->resolved_params->unit_id))	// if called for a specific unit, don't show the unit selector
			$html .= LARP_view::draw_selectors(array(), $this->currency_list, $this->config_data->front_unit_name);
		else
			$html .= LARP_view::draw_selectors($this->unit_list, $this->currency_list, $this->config_data->front_unit_name);
		}

	if ($this->resolved_params->heading)
		{
		$subtitle = str_replace(' ','&nbsp;',Text::_('COM_RENTALOTPLUS_CHECK_AVAILABILITY'));	// no wrap
		$html .= '<h3>'.$subtitle.'</h3>';
		}

	if ($this->resolved_params->show_selectors)
		$html .= '<div class="rp_after_selectors"></div>';

	$html .= LARP_view::draw_dates($this->config_data, $this->context, $instance);

// the price details are replaced by the Javascript
// we add this <div> to make the right amount of space

	$html .= '<div class="rp_line" id="rp_detailed_availability'.$instance.'"><div class="rp_price"></div></div>';

// buttons

	$book_button = $this->config_data->check_book_button;
	if ($this->resolved_params->book_button !== 'config')
		$book_button = $this->resolved_params->book_button;
	if (!empty($this->resolved_params->unit_id))	// if called for a specific unit, check it's bookable online
		{
		$unit_data = $this->unit_model->getOne($this->resolved_params->unit_id);
		if (!$unit_data->bookable_online)
			$book_button = false;
		}

	$enquiry_button = $this->config_data->check_enquiry_button;
	if ($this->resolved_params->enquiry_button !== 'config')
		$enquiry_button = $this->resolved_params->enquiry_button;

	if (empty($this->resolved_params->unit_id))
		$html .= LARP_view::draw_buttons(false, $enquiry_button, $book_button);	// use the context unit	
	else
		$html .= LARP_view::draw_buttons(false, $enquiry_button, $book_button, $this->resolved_params->unit_id);		
	$html .= '</div>';			// rp_form_wrapper
		
	return $html;
}

// -------------------------------------------------------------------------------
// Display the search form
//
function display_search()
{
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/date_pickers.php';
	LARP_trace::trace("Plugin drawing search view");

// Outer div and heading, if required

	$html = '<div class="rp_form_wrapper rps_plugin_wrapper">';
	if ($this->resolved_params->heading)
		$html .= '<h3>'.Text::_('COM_RENTALOTPLUS_CHECK_AVAILABILITY').'</h3>';
	$html .= '<form id="rp_search_form">';	                  // Javascript uses the form id to collect the form data
	$html .= '<input type="hidden" name="attrib[0]" value="0">';   // see LARP_Util::update_context_from_inputs()
	$html .= LARP_view::draw_dates($this->config_data, $this->context, '_s');
	$html .= '<div class="rp_inline rp_sp_max_people">';
	$html .= '<label for="max_people">'.Text::_('COM_RENTALOTPLUS_NUMBER_OF_PEOPLE').'</label>';
	$sleeps = ($this->context['max_people'] > 0) ? $this->context['max_people'] : '';
	$html .= LARP_view::make_number_field('max_people', $sleeps, 0, 999);
	$html .= '</div>';

// Attributes, if any
		
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/attribute.php';
	$attribute_model = new RentalotplusModelAttribute;
	$attribute_array = $attribute_model->getAllUnitAttributes(true);			// get published searchable attributes
	if (!empty($attribute_array))
		{
		$col_count = 0;
		$html .= '<div class="rps_attribs">';
		foreach ($attribute_array as $id => $attribute)
			{
			$html .= '<div class="rps_attrib">';		// to keep labels and checkboxes together
			$field_name = 'attrib['.$id.']';
			if (isset($this->context['attributes'][$id]))
				$value = 1;
			else
				$value = 0;
			$html .= LARP_view::make_checkbox($field_name, $value, $attribute['aname']);
			$html .= '</div>';
			}
		$html .= "</div>";			// class="rps_attribs"
		}

// this is where the Ajax call places the response message

	$html .= '<div id="rp_search_response" class="rps_response" ></div>';

// button

	$html .= '<div class="rp_buttons">';
	$html .= '<button id="rp_search_button" type="button" class="'.$this->config_data->button_class.' rpj_btn_search" >'.Text::_('COM_RENTALOTPLUS_SEARCH').'</button>';
	$html .= '</div>';			// rp_buttons
	$html .= '</form>';
	$html .= '</div>';			// rp_form_wrapper
	LARP_trace::trace("Plugin search view returning $html");
	return $html;
}

//-------------------------------------------------------------------------------
// Display a map of a single unit or all units
// we create an application/json script with map data, the Javascript detects it and does the rest
//
function display_map()
{
    if (($this->config_data->map_api == '1') && empty($this->config_data->map_api_key))
        return "<strong>{rentalot_plus: Please enter a Google maps API key in Configuration, Map Options}</strong>";
    if (($this->config_data->map_api == '2') && empty($this->config_data->map_api_key))
        return "<strong>{rentalot_plus: Please enter a Mapbox API key in Configuration, Map Options}</strong>";

	static $map_id = 0;
	$map_id ++;

	$map_data = array('api' => $this->config_data->map_api, 'width' => $this->config_data->map_x_size, 'height' => $this->config_data->map_y_size, 'zoom' => $this->config_data->map_zoom);
	if ($this->config_data->map_api == '2')
		$map_data['key'] = $this->config_data->map_api_key;

	$unit_id = $this->resolved_params->unit_id;
    
    if (strcasecmp($unit_id, 'all') == 0)
        { // all units
        if (empty($this->config_data->map_centre_lat) || empty($this->config_data->map_centre_long))
            return "<strong>{rentalot_plus: Please configure the map centre coordinates in Configuration, Map Options}</strong>";
        $units = $this->unit_model->getMapUnits();
        if (empty($units))
            return "<strong>{rentalot_plus: No published units have map coordinates}</strong>";
        LARP_trace::trace("Plugin drawing map for all eligible units: ".print_r($units,true));
		$map_data['latitude'] = $this->config_data->map_centre_lat;
		$map_data['longitude'] = $this->config_data->map_centre_long;
        foreach ($units as $unit_data)
			$map_data['markers'][] = array('name' => $unit_data->unit_name, 'latitude' => $unit_data->latitude, 'longitude' => $unit_data->longitude, 'content' => $this->map_content($unit_data));
        }
    else
        { // single unit
    	if (empty($unit_id))
			$unit_id = $this->context['unit_id'];
    	$unit_data = $this->unit_model->getOne($unit_id);
        if (empty($unit_data->latitude) || empty($unit_data->longitude))
            return "<strong>{rentalot_plus: Cannot draw map for unit $unit_id because it does not have map coordinates}</strong>";
    	LARP_trace::trace("Plugin drawing map for unit $unit_id ".$unit_data->unit_name." at ".$unit_data->latitude.", ".$unit_data->longitude);
		$map_data['latitude'] = $unit_data->latitude;
		$map_data['longitude'] = $unit_data->longitude;
        $content = $this->map_content($unit_data);
		$map_data['markers'][] = array('name' => $unit_data->unit_name, 'latitude' => $unit_data->latitude, 'longitude' => $unit_data->longitude, 'content' => $content);
        }

	$document = Factory::getDocument();
	if ($this->config_data->map_api == 1)
		$document->addScript("//maps.googleapis.com/maps/api/js?key=".$this->config_data->map_api_key);
	if ($this->config_data->map_api == 2)
		{
		$document->addScript("//api.mapbox.com/mapbox-gl-js/v2.12.0/mapbox-gl.js");
		$document->addStyleSheet("//api.mapbox.com/mapbox-gl-js/v2.12.0/mapbox-gl.css");
		}
	$json_map_data = json_encode($map_data);
	$document->addCustomTag('<script type="application/json" class="rpj-map-data" id="rp-map-'.$map_id.'">'.$json_map_data.'</script>');
	return '<div id="rp_map_'.$map_id.'"></div>';
}

//-------------------------------------------------------------------------------
// Get the content for a map info window
//
function map_content($unit_data)
{
    if (empty($unit_data->short_description))
        $content = '<strong>'.$unit_data->unit_name.'</strong>';
    else
        $content = $unit_data->short_description;
    
	$buttons = '';
    if ($this->config_data->map_link_enquire)
        $buttons .= $this->map_button(Text::_('COM_RENTALOTPLUS_ENQUIRE'), 'enquiry', $unit_data->id);

    switch ($this->config_data->map_link_avail)
        {
        case LARP_LINK_NONE:
            break;
        case LARP_LINK_CHECK:
            $buttons .= $this->map_button(Text::_('COM_RENTALOTPLUS_AVAILABILITY'), 'check', $unit_data->id);
            break;
        case LARP_LINK_CLASIC:
            $buttons .= $this->map_button(Text::_('COM_RENTALOTPLUS_AVAILABILITY'), 'classic', $unit_data->id);
            break;
        case LARP_LINK_DAILY:
            $buttons .= $this->map_button(Text::_('COM_RENTALOTPLUS_AVAILABILITY'), 'daily', $unit_data->id);
            break;
        case LARP_LINK_BLOCK:
            $buttons .= $this->map_button(Text::_('COM_RENTALOTPLUS_AVAILABILITY'), 'block', $unit_data->id);
            break;
		case LARP_LINK_BOOK:
            $buttons .= $this->map_button(Text::_('COM_RENTALOTPLUS_P_BOOK_NOW'), 'book', $unit_data->id);
            break;
        default:
            LARP_trace::trace("map_link_avail is not a valid value: ".$this->config_data->map_link_avail);
            break;
        }
	if (!empty($buttons))
		$content .= '<div class="rp_map_buttons">'.$buttons.'</div>';

// show prices if configured and we have dates

	if (!empty($this->context['datefrom_entered']) && !empty($this->context['dateto_entered']))
		{
		$date_from = LARP_Util::format_date($this->context['datefrom_yyyy_mm_dd']);
		$date_to = LARP_Util::format_date($this->context['dateto_yyyy_mm_dd']);
		require_once JPATH_SITE.'/components/com_rentalotplus/models/check.php';
		$check_model = new RentalotplusModelCheck;
		require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/booking.php';
		$backend_booking_model = new RentalotplusModelBooking;
		$backend_booking_model->initData($this->config_data);
		$response_message = '';		
		$price_rows = array();
		$context = $this->context;
		$context['unit_id'] = $unit_data->id;	// we want a price for this specific unit, not the user's context unit
		$response_code = $check_model->get_availability($response_message, $price_rows, $context, $this->current_currency_row, $this->config_data, $unit_data, $backend_booking_model);
		LARP_trace::trace("Map availability for unit ".$unit_data->id.": code $response_code, message: $response_message");
		if ($response_code == GA_AVAILABLE)
			{
			$content .= '<div class="rp_map_available">';
			$content .= '<span class="rp_map_dates">'.$date_from.' - '.$date_to.'</span>';
			if ($this->config_data->map_show_price == 1) 
				$content .= '<span class="rp_map_price">'.$response_message.'</span>';
			else
				$content .= '<span class="rp_map_price">'.Text::_('COM_RENTALOTPLUS_AVAILABLE').'</span>';
			$content .= '</div>';
			}
		else
			{
			$content .= '<div class="rp_map_unavailable">';
			$content .= '<span class="rp_map_dates">'.$date_from.' - '.$date_to.'</span>';
			$content .= '<span class="rp_map_price">'.Text::_('COM_RENTALOTPLUS_UNAVAILABLE').'</span>';
			$content .= '</div>';
			}
		}

    return $content;
}

function map_button($text, $view, $unit_id)
{
	switch ($view)
		{
		case 'enquiry':
			return '<button type="button" class="'.$this->config_data->button_class.' rp_map rpj_button" data-page="enq" data-unit="'.$unit_id.'">'.$text.'</button>';
		case 'book':
			return '<button type="button" class="'.$this->config_data->button_class.' rp_map rpj_button" data-page="book" data-unit="'.$unit_id.'">'.$text.'</button>';
		default:
			$url = LARP_Util::get_view_url($view, 'unit_id='.$unit_id);
			return '<button type="button" class="'.$this->config_data->button_class.' rp_map rpj_button" data-page="'.$url.'">'.$text.'</button>';
		}
}

// -------------------------------------------------------------------------------
// Display the enquiry view
//
function display_enquiry()
{
	LARP_trace::trace("Plugin drawing enquiry form");
	$errorMessages = array();
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/enquiry.php';
	$enquiry_model = new RentalotplusModelEnquiry;
	$post_data = $enquiry_model->getPostData($this->config_data);
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/leadsource.php';
	$leadsource_model = new RentalotplusModelLeadsource;
	$leadsource_list = $leadsource_model->getLeadsourceArray('', Text::_('COM_RENTALOTPLUS_SELECT'));

	require_once JPATH_SITE.'/components/com_rentalotplus/views/enquiry/view.html.php';
	$view = new RentalotplusViewEnquiry;
	$view->setModel($this->config_model);
	$view->config_data = $this->config_data;
	$view->unit_list = $this->unit_model->getUnitArray('', 1); // published units only
	$view->currency_list = $this->currency_list;
	$view->leadsource_list = $leadsource_list;
	$view->post_data = $post_data;
	$view->context = $this->context;
	$html = "\n".'<div id="rp_enquiry_form_div" class="rp_form_wrapper rp_enquiry_wrapper">';
	$html .= $view->draw_form();
	$html .= "\n</div>";		// class "rp_form_wrapper"
	
// if using recaptcha, load the Javascript and reset the solved state in the session
// once the captcha is solved, the user does not need to solve it again on the same form

	if ($this->config_data->enq_recaptcha_theme > 0)
		{
		if ($this->config_data->enq_recaptcha_language == '')
			$language = '';
		else
			$language = '?hl='.$this->config_data->enq_recaptcha_language;
		$document = Factory::getDocument();
		$document->addScript('https://www.google.com/recaptcha/api.js'.$language, array(), array('async' => true, 'defer' => true));
		$app = Factory::getApplication();
		$app->setUserState(LARP_COMPONENT."_recaptcha_passed", "N");
		}

// if using hcaptcha, load the Javascript and reset the solved state in the session
// once the captcha is solved, the user does not need to solve it again on the same form

	if ($this->config_data->enq_hcaptcha_theme > 0)
		{
		if ($this->config_data->enq_hcaptcha_language == '')
			$language = '';
		else
			$language = '?hl='.$this->config_data->enq_hcaptcha_language;
		$document = Factory::getDocument();
		$document->addScript('https://js.hcaptcha.com/1/api.js?recaptchacompat=off'.$language, array(), array('async' => true, 'defer' => true));
		$app = Factory::getApplication();
		$app->setUserState(LARP_COMPONENT."_hcaptcha_passed", "N");
		}

	return $html;
}

//-------------------------------------------------------------------------------
// Resolve the parameters. We have parameters from the plugin manager, the plugin call, and our own defaults
// - returns an empty string if parsed ok, or an error message if not
//
function resolve_params($match1)
{
// $param_info_array is the list of parameters and defaults for this plugin
// for some parameters, the default is to get the value from the component config
// in the table, these parameters have a default value of 9999 or 'default'

	$param_info_array = array(
		array('name' => 'view',           'default' => 'classic',       'bool' => false),
		array('name' => 'unit_id',        'default' => 0,               'bool' => false),
		array('name' => 'date_from',      'default' => gmdate("Y-m-d"), 'bool' => false),
		array('name' => 'date_to',        'default' => "3000-12-31",    'bool' => false),
		array('name' => 'heading',        'default' => 'yes',           'bool' => true),
		array('name' => 'show_selectors', 'default' => 'yes',           'bool' => true),
		array('name' => 'num_columns',    'default' => 'config',        'bool' => false),  // deprecated, see below
		array('name' => 'layout',         'default' => 'config',        'bool' => false),
		array('name' => 'max_months',     'default' => 'config',        'bool' => false),
		array('name' => 'show_key',       'default' => 'config',        'bool' => true),
		array('name' => 'show_prices',    'default' => 'config',        'bool' => true),
		array('name' => 'enquiry_link',   'default' => 'config',        'bool' => true),
		array('name' => 'book_link',      'default' => 'config',        'bool' => true),
		array('name' => 'enquiry_button', 'default' => 'config',        'bool' => true),
		array('name' => 'book_button',    'default' => 'config',        'bool' => true),
		array('name' => 'extra_id',       'default' => '',              'bool' => false),		// view=prices: extras included in the price, e.g. 5 or 5+7
		array('name' => 'table_class',    'default' => '',              'bool' => false),		// view=prices: own CSS class of the table instead of rpc_table
		array('name' => 'heading_level',  'default' => '3',             'bool' => false));		// view=extras: 2-6 for <h2>...<h6>, so the page has a correct heading order

// $match1 contains the unparsed call parameters for this instance, e.g:
//	  view=block  unit_id=2  date_from="Y"  date_to='y'  heading=No
// we try to extract our parameters whatever kind of mess is passed in

	LARP_trace::trace("-------------------------------------------------------------------");
	LARP_trace::trace("Raw plugin parameters: ".$match1);

	$match1 = html_entity_decode($match1, ENT_QUOTES, 'UTF-8');						// decode html entities
	$match1 = preg_replace('/["`�'."'".']/','', $match1);							// remove any kind of quotes
	$match1 = strip_tags($match1);
	$match1 = preg_replace('/[^(a-zA-Z0-9 +=~:\/_\-\.)]/',' ', $match1,-1,$count);		// replace any other unwanted characters with a space
	LARP_trace::trace("Cleaned plugin parameters: ".$match1);

	$call_params = array();
	$pairs = explode(" ", $match1);				// explode to an array of key=value pairs

	foreach ($pairs as $pair) 
		{
		$pair = trim($pair);					// trim any spaces
		$pair = strtolower($pair);				// ignore case
		if ($pair == '')
			continue;							// ignore blanks
		$parts = explode("=", $pair); 
		if (count($parts) != 2)
			continue;							// ignore incomplete pairs
		list($k, $v) = $parts;
		$k = trim($k);
		if ($k == '')
			continue;							// ignore if no name
		$v = trim($v);							// trim spaces
		if ($v == '')
			continue;							// ignore if no value
		$call_params[$k] = $v;
		}
		
	if (LARP_trace::tracing())
		LARP_trace::trace("Parameter pairs: ".print_r($call_params,true));
	
// iterate through the param_info_array array and merge in the call parameters

	$params = new stdClass();
	foreach ($param_info_array as $param_info)
		{
		$name = $param_info['name'];					// get the parameter name
		if (isset($call_params[$name]))					// if it was supplied
			$params->$name = $call_params[$name];		// .. use the given value
		else											// .. if not ..
			$params->$name = $param_info['default'];	// .. use the default from $param_info_array
		if ($param_info['bool'])						// if it's a boolean
			{											// .. it can end up as true, false, or 'config'
			$params->$name = strtolower($params->$name);
			switch ($params->$name)
				{
				case 'yes':
					$params->$name = true;
					break;
				case 'no':
					$params->$name = false;
					break;
				default:
					$params->$name = 'config';			// config or anything else => 'config'
					break;
				}
			}
		}

// resolve date_from and date_to in the standard way
// now that actual dates are no longer allowed, these cannot return an invalid date

	$params->date_from = LARP_Util::resolve_start_date($params->date_from);
	$params->date_to = LARP_Util::resolve_end_date($params->date_to);
		
// validate the non-boolean parameters

	if (($params->view != 'map') && !LARP_Util::is_posint($params->unit_id, false))
		return Text::_('COM_RENTALOTPLUS_INVALID').' unit_id='.$params->unit_id;

	if (!in_array($params->layout, array('config', 'full', 'scroll', 'condensed', 'slider-1', 'slider-2', 'slider-3', 'slider-4', 'slider-5', 'noarrive', 'nodepart')))
		return Text::_('COM_RENTALOTPLUS_INVALID').' layout='.$params->layout;

	if (($params->layout == 'config') && ($params->num_columns != 'config'))		// 'layout' has replaced 'num_columns'
		{																			// but for now we map from 'num_columns'
		$params->layout = $this->map_num_columns($params->num_columns);
		LARP_trace::trace('Mapped num_columns='.$params->num_columns.' to layout='.$params->layout);
		unset($params->num_columns);
		}

	if (($params->max_months != 'config') && !LARP_Util::is_posint($params->max_months, false))
		return Text::_('COM_RENTALOTPLUS_INVALID').' max_months='.$params->max_months;

	if (!preg_match('/^[2-6]$/', (string) $params->heading_level))
		return Text::_('COM_RENTALOTPLUS_INVALID').' heading_level='.$params->heading_level;
	$params->heading_level = (int) $params->heading_level;

	if (($params->table_class !== '') && !preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $params->table_class))
		return Text::_('COM_RENTALOTPLUS_INVALID').' table_class='.$params->table_class;

	$params->extra_ids = array();
	if ($params->extra_id !== '')
		foreach (explode('+', $params->extra_id) as $extra_id)
			{
			if (!LARP_Util::is_posint($extra_id, false, 1))
				return Text::_('COM_RENTALOTPLUS_INVALID').' extra_id='.$params->extra_id;
			$params->extra_ids[] = (int) $extra_id;
			}

	if (LARP_trace::tracing())
		LARP_trace::trace("Resolved Plugin Parameters: ".print_r($params,true));

	$this->resolved_params = $params;
	return '';
}

//-------------------------------------------------------------------------------
// map the old num_columns parameter to the new layout parameter
//
function map_num_columns($num_columns)
{
	switch ($num_columns)
		{
		case 'auto': return 'full';
		case '0': return 'condensed';
		case '101':
		case '102':
		case '103':
		case '104':
		case '105': return 'scroll';
		}
	return 'config';		// any other values have no meaning now
}

}