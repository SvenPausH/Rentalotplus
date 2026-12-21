<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 28 December 2023
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Http\HttpFactory;

class LARP_currency
{
var $error_message;

//-------------------------------------------------------------------------------
// Get exchange rates for all currencies in a single call to openexchangerates.org
// The first currency in the list must be the Rentalot Plus base currency
//
function openexchangerates($app_id, $base_currency, $currency_list)
{
    $currency_list .= ','.$base_currency;
    $url = "https://openexchangerates.org/api/latest.json?app_id=$app_id&symbols=$currency_list";
    LARP_trace::trace("Calling ".$url);
    $this->error_message = '';
    
    try
        {
        $http = HttpFactory::getHttp();
        $response = $http->get($url, array(), 20);
        }
    catch (RuntimeException $e)
        {
        $error = $e->getMessage();
        LARP_trace::trace("openexchangerates error ".$url.' '.$error);
		$this->error_message = Text::_('COM_RENTALOTPLUS_RATE_LOAD_FAIL_URL').' '.$error;
        return false;
        }
        
    if ($response->code != 200)
        {
        LARP_trace::trace("openexchangerates returned: ".print_r($response,true));
        $rate_object = json_decode($response->body);
		$this->error_message = Text::_('COM_RENTALOTPLUS_RATE_LOAD_FAIL_BAD').' '.$response->code.'<br>'.$rate_object->description;
        return false;
        }
        
    LARP_trace::trace("openexchangerates response = ".print_r($response,true));     
    $rate_object = json_decode($response->body);
    
    if (count((array) $rate_object->rates) < 2)
        {
        LARP_trace::trace("openexchangerates returned less than two rates");
		$this->error_message = Text::_('COM_RENTALOTPLUS_RATE_LOAD_FAIL_BAD');
        return false;
        }
        
    $usd_base = $rate_object->rates->$base_currency;     
    $usd_base_reciprocal = 1 / $usd_base;
    LARP_trace::trace("openexchangerates usd_base = $usd_base, reciprocal = $usd_base_reciprocal");
    
    $rates_array = array();
    foreach ($rate_object->rates as $currency => $rate)
        {
        if ($currency == $base_currency)
            continue;
        $rates_array[$currency] = round(($rate * $usd_base_reciprocal), 4);
        }
        
    LARP_trace::trace("openexchangerates cross rates: ".print_r($rates_array,true));
    return $rates_array;
}


}
