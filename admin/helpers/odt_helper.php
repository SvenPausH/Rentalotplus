<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 26 December 2026
Copyright   : Les Arbres Design 2009-2024, modifications by Sven
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Language\Text;

require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/helpers/email_helper.php';

//-------------------------------------------------------------------------------
// Fill OpenDocument text files (.odt or .ott) with the data of a booking
//
// - the variables are the same as in the email templates, including { optional text } and %IF(...)%
// - a table row (or a paragraph) with %T_ITEM_NAME% or %T_ITEM_PRICE% is repeated for each item
//   of the booking, i.e. each extra and each line of the tourist tax, or removed if there are none
// - a table row with variables that are all empty is removed
//
class LARP_odt
{
const NS_TEXT = 'urn:oasis:names:tc:opendocument:xmlns:text:1.0';
const NS_TABLE = 'urn:oasis:names:tc:opendocument:xmlns:table:1.0';
const MIME_ODT = 'application/vnd.oasis.opendocument.text';
const TOKEN_REGEX = '#\{[^{}]*\}|%IF\(.*?\)%|%T_[^%]*%#s';		// { ... }, %IF(...)% or %T_...%

//-------------------------------------------------------------------------------
// Check a file. Returns an error text, or '' if we can use it
//
static function check($data)
{
	if (!class_exists('ZipArchive') || !class_exists('DOMDocument'))
		return Text::_('COM_RENTALOTPLUS_ODT_NO_ZIP');
	$file = self::write_temp_file($data);
	$zip = new ZipArchive;
	$error = Text::_('COM_RENTALOTPLUS_ODT_BAD_FILE');
	if ($zip->open($file) === true)
		{
		$mime_type = trim((string) $zip->getFromName('mimetype'));
		$content = $zip->getFromName('content.xml');
		if ((($mime_type == self::MIME_ODT) || ($mime_type == self::MIME_ODT.'-template')) && $content && self::load_xml($content))
			$error = '';
		$zip->close();
		}
	@unlink($file);
	return $error;
}

//-------------------------------------------------------------------------------
// Fill a document. $items is an array of array('name' => , 'price' => )
// Returns the new file as a string, or false
//
static function fill($data, $booking_data, $items, $date_format)
{
	$file = self::write_temp_file($data);
	$zip = new ZipArchive;
	if ($zip->open($file) !== true)
		{
		@unlink($file);
		return false;
		}
	foreach (array('content.xml', 'styles.xml') as $name)				// the header and footer are in styles.xml
		{
		$xml = $zip->getFromName($name);
		$document = ($xml === false) ? false : self::load_xml($xml);
		if (!$document)
			continue;
		self::fill_document($document, $booking_data, $items, $date_format);
		$zip->addFromString($name, $document->saveXML());
		}

// the result is a document, even if we started with a template

	$zip->addFromString('mimetype', self::MIME_ODT);
	$zip->setCompressionName('mimetype', ZipArchive::CM_STORE);
	$manifest = $zip->getFromName('META-INF/manifest.xml');
	if ($manifest !== false)
		$zip->addFromString('META-INF/manifest.xml', str_replace(self::MIME_ODT.'-template', self::MIME_ODT, $manifest));
	$result = $zip->close() ? file_get_contents($file) : false;
	@unlink($file);
	return $result;
}

static function fill_document($document, $booking_data, $items, $date_format)
{
	$xpath = new DOMXPath($document);
	$xpath->registerNamespace('text', self::NS_TEXT);
	$xpath->registerNamespace('table', self::NS_TABLE);

// LibreOffice placeholder fields that contain one of our variables are changed to normal text

	foreach (iterator_to_array($xpath->query('//text:placeholder')) as $node)
		if (strpos($node->textContent, '%') !== false)
			$node->parentNode->replaceChild($document->createTextNode(trim($node->textContent, '<> ')), $node);

// repeat the rows or paragraphs for the items

	$done = array();
	foreach (iterator_to_array($xpath->query('//text:p | //text:h')) as $paragraph)
		{
		if (!preg_match('/%T_ITEM_(NAME|PRICE)%/', self::get_text($xpath, $paragraph)))
			continue;
		$row = $xpath->query('ancestor::table:table-row[1]', $paragraph)->item(0);
		$block = $row ? $row : $paragraph;
		if (in_array($block, $done, true))
			continue;
		$done[] = $block;
		foreach ($items as $item)
			{
			$copy = $block->cloneNode(true);
			$block->parentNode->insertBefore($copy, $block);
			$values = array('%T_ITEM_NAME%' => $item['name'], '%T_ITEM_PRICE%' => $item['price']);
			foreach (iterator_to_array($xpath->query('descendant-or-self::text:p | descendant-or-self::text:h', $copy)) as $node)
				self::replace_tokens($xpath, $node, '#%T_ITEM_(?:NAME|PRICE)%#', function($token) use ($values) { return $values[$token]; });
			}
		$block->parentNode->removeChild($block);
		}

	$resolve = function($token) use ($booking_data, $date_format) { return self::resolve($token, $booking_data, $date_format); };

// remove table rows with variables that are all empty

	foreach (iterator_to_array($xpath->query('//table:table-row[not(.//table:table)]')) as $row)
		{
		$text = '';
		foreach ($xpath->query('.//text:p | .//text:h', $row) as $paragraph)
			$text .= self::get_text($xpath, $paragraph)."\n";
		if (!preg_match_all(self::TOKEN_REGEX, $text, $matches))
			continue;
		if (trim(implode('', array_map($resolve, $matches[0]))) === '')
			$row->parentNode->removeChild($row);
		}

	foreach (iterator_to_array($xpath->query('//text:p | //text:h')) as $paragraph)
		self::replace_tokens($xpath, $paragraph, self::TOKEN_REGEX, $resolve);
}

//-------------------------------------------------------------------------------
// Resolve a variable, an { optional text } or an %IF(...)%. Returns plain text, "\n" is a line break
//
static function resolve($token, $booking_data, $date_format)
{
	if (strpos($token, '%IF(') !== false)									// word processors like to change the quotes
		$token = str_replace(array('„','“','”','»','«'), '"', $token);
	$text = LARP_email::email_merge($booking_data, $token, $date_format);
	if (preg_match('#<(br|table|tr|td|p|div|b|strong|a)\b#i', $text))		// some variables are made for HTML emails
		$text = strip_tags(preg_replace('#<br[^>]*>|</tr>|</p>|</div>#i', "\n", $text));
	$text = str_replace("\xC2\xA0", ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
	$text = str_replace(array("\r\n", "\r"), "\n", $text);
	return trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text), "\n");
}

//-------------------------------------------------------------------------------
// Get the text nodes of a paragraph, without those of paragraphs inside it (e.g. in text frames)
//
static function get_text_nodes($xpath, $paragraph)
{
	$nodes = array();
	foreach ($xpath->query('.//text()', $paragraph) as $node)
		if ($xpath->query('ancestor::*[self::text:p or self::text:h][1]', $node)->item(0)->isSameNode($paragraph))
			$nodes[] = $node;
	return $nodes;
}

static function get_text($xpath, $paragraph)
{
	$text = '';
	foreach (self::get_text_nodes($xpath, $paragraph) as $node)
		$text .= $node->data;
	return $text;
}

//-------------------------------------------------------------------------------
// Replace all tokens in a paragraph
// Word processors often split a word into several parts, so a token can start in one text node and end in another
// The new text goes to the node where the token starts, so it gets the format of the first character
//
static function replace_tokens($xpath, $paragraph, $regex, $callback)
{
	$nodes = self::get_text_nodes($xpath, $paragraph);
	$text = '';
	$starts = array();
	foreach ($nodes as $node)
		{
		$starts[] = strlen($text);
		$text .= $node->data;
		}
	if (!preg_match_all($regex, $text, $matches, PREG_OFFSET_CAPTURE))
		return;
	$new = array();
	foreach ($nodes as $node)
		$new[] = $node->data;
	foreach (array_reverse($matches[0]) as $match)							// from the end, so that the offsets stay valid
		{
		$from = $match[1];
		$to = $from + strlen($match[0]);
		$is_first = true;
		foreach ($nodes as $i => $node)
			{
			$start = max($from, $starts[$i]) - $starts[$i];
			$end = min($to, $starts[$i] + strlen($node->data)) - $starts[$i];
			if ($start >= $end)
				continue;
			$new[$i] = substr_replace($new[$i], $is_first ? $callback($match[0]) : '', $start, $end - $start);
			$is_first = false;
			}
		}
	foreach ($nodes as $i => $node)
		{
		if ($new[$i] === $node->data)
			continue;
		$parts = explode("\n", $new[$i]);
		$parent = $node->parentNode;
		foreach ($parts as $j => $part)
			{
			if ($j > 0)
				$parent->insertBefore($node->ownerDocument->createElementNS(self::NS_TEXT, 'text:line-break'), $node);
			if ($part !== '')
				$parent->insertBefore($node->ownerDocument->createTextNode($part), $node);
			}
		$parent->removeChild($node);
		}
}

//-------------------------------------------------------------------------------
// Get the items of a booking from the database, with the names in the specified language
//
static function get_booking_items($booking_data, $language = '', $tourist_tax_details = true)
{
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/extra.php';
	$extra_model = new RentalotplusModelExtra;
	$language = (string) $language;
	$ttax_name = $extra_model->ladb_loadObject("SELECT `value`, `translations` FROM `#__rentalot_plus_config` WHERE `name` = 'ttax_name'");
	$name = $ttax_name ? trim((string) $ttax_name->value) : '';
	$translations = ($ttax_name && !empty($ttax_name->translations)) ? @unserialize($ttax_name->translations, ['allowed_classes' => ['stdClass']]) : array();
	if (($language != '') && !empty($translations[$language]['value']))
		$name = $translations[$language]['value'];
	if ($name == '')
		$name = Text::_('COM_RENTALOTPLUS_TOURIST_TAX');
	return self::get_items($booking_data, $extra_model->getBookedExtras($booking_data->id, $language), $name, $tourist_tax_details);
}

//-------------------------------------------------------------------------------
// Get the items of a booking: the extras and the tourist tax
// If somebody changed the totals in the booking, the items must still add up to them
//
static function get_items($booking_data, $extras, $tourist_tax_name, $tourist_tax_details)
{
	$money = function($amount) use ($booking_data) { return LARP_Util::format_money($amount, $booking_data->currency_format, $booking_data->currency_symbol); };
	$items = array();
	$total = 0;
	foreach ($extras as $extra)
		{
		if ($extra->quantity <= 0)
			continue;
		$name = ($extra->quantity > 1) ? ((int) $extra->quantity).' × '.$extra->extra_name : $extra->extra_name;
		$items[] = array('name' => $name, 'price' => $money($extra->total_price));
		$total += $extra->total_price;
		}
	$difference = round($booking_data->extras_price - $total, 2);
	if ($difference != 0)
		$items[] = array('name' => Text::_('COM_RENTALOTPLUS_ODT_OTHER_EXTRAS'), 'price' => $money($difference));

	if ($booking_data->tourist_tax != 0)
		foreach (self::get_tourist_tax_items($booking_data->tourist_tax_detail, $money($booking_data->tourist_tax), $tourist_tax_name, $tourist_tax_details) as $item)
			$items[] = $item;
	return $items;
}

//-------------------------------------------------------------------------------
// $detail is the text that LARP_ttax::add_info() made: lines like "1.3.2027 - 5.3.2027: 2 Adults x 5 Days x 2.00 = 20.00" and perhaps a total
//
static function get_tourist_tax_items($detail, $formatted_total, $name, $with_details)
{
	$items = array();
	$people = array();
	$sum = 0;
	$lines = array_values(array_filter(array_map('trim', explode("\n", (string) $detail))));
	if (count($lines) > 1)
		array_pop($lines);													// the last one is the total
	foreach ($lines as $line)
		{
		$pos = strrpos($line, ' = ');
		if ($pos === false)
			continue;
		$price = substr($line, $pos + 3);
		$text = preg_replace('#\b(\d\d?)([./])(\d\d?)[./]20\d\d\b#', '$1$2$3$2', substr($line, 0, $pos));		// no year, the line is long enough
		$text = preg_replace('#(\d/\d\d?)/#', '$1', $text);
		$text = preg_replace('#\b20\d\d-(\d\d-\d\d)\b#', '$1', $text);
		$items[] = array('name' => $name.' '.$text, 'price' => $price);
		$sum += (int) preg_replace('/[^0-9]/', '', $price);
		if (preg_match('/^(?:[^:]*: )?(\d+ [^×]+?) ×/u', $line, $matches) && !preg_match('/\d+ ('.preg_quote(Text::_('COM_RENTALOTPLUS_TTAX_DAYS'), '/').'|'.preg_quote(Text::_('COM_RENTALOTPLUS_TTAX_NIGHTS'), '/').')$/u', $matches[1]))
			$people[$matches[1]] = $matches[1];
		}
	if ($with_details && !empty($items) && ($sum == (int) preg_replace('/[^0-9]/', '', $formatted_total)))
		return $items;
	return array(array('name' => trim($name.' '.implode(', ', $people)), 'price' => $formatted_total));
}

//-------------------------------------------------------------------------------
// Make a file name from a pattern with variables, without the extension
//
static function make_file_name($pattern, $booking_data, $date_format)
{
	$name = str_replace("\n", ' ', self::resolve($pattern, $booking_data, $date_format));
	$name = preg_replace('#[/\\\\]#', '-', $name);
	$name = preg_replace('/[\x00-\x1F\x7F:*?"<>|]/u', '', $name);			// not allowed in file names
	$name = trim(preg_replace('/\s+/u', ' ', $name), ' .');
	return ($name === '') ? 'B'.$booking_data->id : mb_substr($name, 0, 150, 'UTF-8');
}

static function load_xml($xml)
{
	$document = new DOMDocument;
	$previous = libxml_use_internal_errors(true);
	$result = $document->loadXML($xml, LIBXML_NONET);
	libxml_clear_errors();
	libxml_use_internal_errors($previous);
	return $result ? $document : false;
}

static function write_temp_file($data)
{
	$file = tempnam(\Joomla\CMS\Factory::getApplication()->get('tmp_path', sys_get_temp_dir()), 'rpodt');
	file_put_contents($file, $data);
	return $file;
}

}
