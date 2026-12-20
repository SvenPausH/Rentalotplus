<?php
/********************************************************************
Product		: Rentalot Plus
Date        : 20 December 2026
Copyright   : Sven (fork of original by Chris)
Contact     : https://github.com/SvenPausH/Rentalotplus
Licence		: GNU General Public License
*********************************************************************/
defined('_JEXEC') or die('Restricted Access');

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;

//-------------------------------------------------------------------------------
// Read-only CardDAV server (prototype)
//
// URL: https://example.com/index.php?option=com_rentalotplus&task=carddav
// (some clients like the Fritzbox append a slash: task=carddav/ - that is accepted too)
//
// The URL is at the same time principal, address book home and address book,
// so clients find the address book whether they do a full discovery or not.
// The single vCards are addressed as ...&task=carddav&card=<uid>.vcf
//
// Supported: OPTIONS, GET, HEAD, PROPFIND (Depth 0/1), REPORT (addressbook-multiget, addressbook-query)
// Everything that would change data (PUT, DELETE, MKCOL, PROPPATCH, ...) is refused with 403.
//
// The login decides which address book the client gets: every CardDAV address book
// (Booking Sync > CardDAV address book) has its own generated user name and password.
// The address book contains the guests of the bookings selected by its settings.
//
class LARP_carddav_server
{

const NS_DAV  = 'DAV:';
const NS_CARD = 'urn:ietf:params:xml:ns:carddav';
const NS_CS   = 'http://calendarserver.org/ns/';

private $base_href = '';
private $contacts = null;
private $book = null;				// the sync object of the address book, set by authenticate()
private $sync_model = null;

//-------------------------------------------------------------------------------
// Entry point - handles the request completely and sends the answer
//
function handle()
{
	// throw away anything Joomla has buffered so far, we send our own answer

	while (ob_get_level() > 0)
		ob_end_clean();

	$method = strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET');
	$depth = isset($_SERVER['HTTP_DEPTH']) ? trim($_SERVER['HTTP_DEPTH']) : '';
	$card = $this->card_from_request();
	$this->base_href = $this->make_base_href();
	LARP_trace::trace("CardDAV $method depth=[$depth] card=[$card] base=[".$this->base_href."]");

	if (in_array($method, array('PROPFIND', 'REPORT')))
		LARP_trace::trace("CardDAV request body: ".substr($this->read_body(), 0, 2000));

	if ($method == 'OPTIONS')
		{
		$this->send_options();
		return;
		}

	if (!$this->authenticate())
		{
		header('WWW-Authenticate: Basic realm="Rentalot Plus CardDAV", charset="UTF-8"');
		$this->send_text(401, 'Unauthorized');
		return;
		}

	switch ($method)
		{
		case 'GET':
		case 'HEAD':
			$this->do_get($card, $method == 'HEAD');
			return;
		case 'PROPFIND':
			$this->do_propfind($card, $depth);
			return;
		case 'REPORT':
			$this->do_report($card);
			return;
		default:
			// read-only: no PUT, DELETE, MOVE, COPY, MKCOL, PROPPATCH, POST, LOCK ...
			LARP_trace::trace("CardDAV refused method $method (read-only)");
			$this->send_text(403, 'This address book is read-only');
			return;
		}
}

//-------------------------------------------------------------------------------
// The contacts of the address book
// Returns an array of uid => array of fields (one contact per booking)
//
function get_contacts()
{
	if ($this->contacts !== null)
		return $this->contacts;
	$this->contacts = array();
	foreach ($this->sync_model->get_carddav_contacts($this->book) as $booking)
		$this->contacts['rentalotplus-'.$booking->id] = self::contact_fields($booking);
	return $this->contacts;
}

//-------------------------------------------------------------------------------
// The fields of one contact from a booking row
// Phone numbers are converted to the international format (+49...); a number that can't be
// converted is left out, so the clients don't get rubbish
//
static function contact_fields($booking)
{
	$country_code = LARP_Util::get_config_value('phone_country_code');
	if (($country_code === null) || ($country_code === false))
		$country_code = '49';
	$firstname = trim($booking->forenames);
	$lastname = trim($booking->surname);
	if (($firstname == '') && ($lastname == ''))
		$lastname = trim($booking->email);
	return array(
		'firstname' => $firstname,
		'lastname'  => $lastname,
		'email'     => trim($booking->email),
		'phone'     => LARP_Util::normalize_phone($booking->phone_home, $country_code),
		'mobile'    => LARP_Util::normalize_phone($booking->phone_mobile, $country_code),
		);
}

//-------------------------------------------------------------------------------
// Build the vCard (version 3.0, understood by Fritzbox, iOS, DAVx5, EGroupware, Thunderbird)
//
function build_vcard($uid, $c)
{
	$fn = trim($c['firstname'].' '.$c['lastname']);
	$lines = array();
	$lines[] = 'BEGIN:VCARD';
	$lines[] = 'VERSION:3.0';
	$lines[] = 'PRODID:-//Rentalot Plus//CardDAV//DE';
	$lines[] = 'UID:'.$this->escape($uid);
	$lines[] = 'N:'.$this->escape($c['lastname']).';'.$this->escape($c['firstname']).';;;';
	$lines[] = 'FN:'.$this->escape($fn);
	if (!empty($c['email']))
		$lines[] = 'EMAIL;TYPE=INTERNET:'.$this->escape($c['email']);
	if (!empty($c['phone']))
		$lines[] = 'TEL;TYPE=HOME,VOICE:'.$this->escape($c['phone']);
	if (!empty($c['mobile']))
		$lines[] = 'TEL;TYPE=CELL,VOICE:'.$this->escape($c['mobile']);
	$lines[] = 'END:VCARD';

	$out = '';
	foreach ($lines as $line)
		$out .= $this->fold($line)."\r\n";
	return $out;
}

//-------------------------------------------------------------------------------
// GET / HEAD
// With a card: that vCard. Without: all vCards in one file (handy for a test in the browser)
//
private function do_get($card, $head_only)
{
	$contacts = $this->get_contacts();
	if ($card != '')
		{
		if (!isset($contacts[$card]))
			{
			$this->send_text(404, 'Not found');
			return;
			}
		$body = $this->build_vcard($card, $contacts[$card]);
		header('ETag: '.$this->etag($body));
		}
	else
		{
		$body = '';
		foreach ($contacts as $uid => $c)
			$body .= $this->build_vcard($uid, $c);
		header('ETag: "'.$this->ctag().'"');
		}
	http_response_code(200);
	header('Content-Type: text/vcard; charset=utf-8');
	header('Content-Length: '.strlen($body));
	$this->no_cache_headers();
	if (!$head_only)
		echo $body;
}

//-------------------------------------------------------------------------------
// PROPFIND
//
private function do_propfind($card, $depth)
{
	$request = $this->parse_props($this->read_body());
	$contacts = $this->get_contacts();
	$responses = array();

	if ($card != '')
		{
		if (!isset($contacts[$card]))
			{
			$this->send_text(404, 'Not found');
			return;
			}
		$responses[] = $this->card_response($card, $contacts[$card], $request);
		}
	else
		{
		$responses[] = $this->collection_response($request);
		if ($depth !== '0')						// "1", "infinity" or missing: list the cards too
			foreach ($contacts as $uid => $c)
				$responses[] = $this->card_response($uid, $c, $request);
		}
	$this->send_multistatus($responses);
}

//-------------------------------------------------------------------------------
// REPORT: addressbook-multiget and addressbook-query
//
private function do_report($card)
{
	$body = $this->read_body();
	$doc = $this->load_xml($body);
	if ($doc === null)
		{
		$this->send_text(400, 'Bad request');
		return;
		}
	$root = $doc->documentElement;
	$report = $root->localName;
	$request = $this->parse_props_from_doc($doc);
	$contacts = $this->get_contacts();
	$responses = array();
	LARP_trace::trace("CardDAV REPORT $report");

	switch ($report)
		{
		case 'addressbook-multiget':
			foreach ($root->getElementsByTagNameNS(self::NS_DAV, 'href') as $href_node)
				{
				$href = trim($href_node->textContent);
				$uid = $this->card_from_href($href);
				if (($uid != '') && isset($contacts[$uid]))
					$responses[] = $this->card_response($uid, $contacts[$uid], $request);
				else
					$responses[] = '<d:response><d:href>'.$this->xml($href).'</d:href><d:status>HTTP/1.1 404 Not Found</d:status></d:response>';
				}
			break;

		case 'addressbook-query':				// filters are ignored, we always return everything
			if ($card != '')
				{
				if (isset($contacts[$card]))
					$responses[] = $this->card_response($card, $contacts[$card], $request);
				}
			else
				foreach ($contacts as $uid => $c)
					$responses[] = $this->card_response($uid, $c, $request);
			break;

		default:								// e.g. sync-collection, which we don't offer
			$this->send_text(403, 'Report not supported');
			return;
		}
	$this->send_multistatus($responses);
}

//-------------------------------------------------------------------------------
// OPTIONS
//
private function send_options()
{
	http_response_code(200);
	header('DAV: 1, 3, addressbook');
	header('Allow: OPTIONS, GET, HEAD, PROPFIND, REPORT');
	header('Content-Length: 0');
}

//-------------------------------------------------------------------------------
// The response block for the address book itself
//
private function collection_response($request)
{
	$href = $this->xml($this->base_href);
	$known = array(
		self::NS_DAV.' resourcetype'              => '<d:collection/><card:addressbook/>',
		self::NS_DAV.' displayname'               => $this->xml($this->display_name()),
		self::NS_CS.' getctag'                    => $this->ctag(),
		self::NS_DAV.' current-user-principal'    => '<d:href>'.$href.'</d:href>',
		self::NS_DAV.' principal-URL'             => '<d:href>'.$href.'</d:href>',
		self::NS_CARD.' addressbook-home-set'     => '<d:href>'.$href.'</d:href>',
		self::NS_DAV.' current-user-privilege-set' => '<d:privilege><d:read/></d:privilege>',
		self::NS_DAV.' supported-report-set'      => '<d:supported-report><d:report><card:addressbook-multiget/></d:report></d:supported-report>'
		                                            .'<d:supported-report><d:report><card:addressbook-query/></d:report></d:supported-report>',
		self::NS_CARD.' supported-address-data'   => '<card:address-data-type content-type="text/vcard" version="3.0"/>',
		self::NS_CARD.' addressbook-description'  => $this->xml($this->display_name()),
		);
	return $this->build_response($this->base_href, $known, $request);
}

//-------------------------------------------------------------------------------
// The response block for one vCard
//
private function card_response($uid, $c, $request)
{
	$vcard = $this->build_vcard($uid, $c);
	$known = array(
		self::NS_DAV.' resourcetype'               => '',
		self::NS_DAV.' getetag'                    => $this->xml($this->etag($vcard)),
		self::NS_DAV.' getcontenttype'             => 'text/vcard; charset=utf-8',
		self::NS_DAV.' getcontentlength'           => strlen($vcard),
		self::NS_DAV.' displayname'                => $this->xml(trim($c['firstname'].' '.$c['lastname'])),
		self::NS_DAV.' current-user-privilege-set' => '<d:privilege><d:read/></d:privilege>',
		self::NS_CARD.' address-data'              => $this->xml($vcard),
		);
	// address-data only when asked for, not with allprop
	if ($request === null)
		unset($known[self::NS_CARD.' address-data']);
	return $this->build_response($this->card_href($uid), $known, $request);
}

//-------------------------------------------------------------------------------
// Build one <d:response>
// $request is null for allprop, otherwise an array of "namespace localname" => [ns, name]
// Known properties go into a 200 propstat, unknown requested ones into a 404 propstat
//
private function build_response($href, $known, $request)
{
	$found = '';
	$missing = '';
	if ($request === null)
		{
		foreach ($known as $key => $value)
			$found .= $this->prop_xml($key, $value);
		}
	else
		{
		foreach ($request as $key => $parts)
			{
			if (array_key_exists($key, $known))
				$found .= $this->prop_xml($key, $known[$key]);
			else
				$missing .= $this->prop_xml($key, null);
			}
		}

	$out = '<d:response><d:href>'.$this->xml($href).'</d:href>';
	if ($found != '')
		$out .= '<d:propstat><d:prop>'.$found.'</d:prop><d:status>HTTP/1.1 200 OK</d:status></d:propstat>';
	if ($missing != '')
		$out .= '<d:propstat><d:prop>'.$missing.'</d:prop><d:status>HTTP/1.1 404 Not Found</d:status></d:propstat>';
	$out .= '</d:response>';
	return $out;
}

//-------------------------------------------------------------------------------
// One property element; $value null = empty element (for 404)
//
private function prop_xml($key, $value)
{
	list($ns, $name) = explode(' ', $key, 2);
	switch ($ns)
		{
		case self::NS_DAV:  $tag = 'd:'.$name; $attr = ''; break;
		case self::NS_CARD: $tag = 'card:'.$name; $attr = ''; break;
		case self::NS_CS:   $tag = 'cs:'.$name; $attr = ''; break;
		default:            $tag = 'x:'.$name; $attr = ' xmlns:x="'.$this->xml($ns).'"'; break;
		}
	if (($value === null) || ($value === ''))
		return '<'.$tag.$attr.'/>';
	return '<'.$tag.$attr.'>'.$value.'</'.$tag.'>';
}

//-------------------------------------------------------------------------------
// Send a 207 Multi-Status answer
//
private function send_multistatus($responses)
{
	$body = '<?xml version="1.0" encoding="utf-8"?>'."\n"
		.'<d:multistatus xmlns:d="DAV:" xmlns:card="'.self::NS_CARD.'" xmlns:cs="'.self::NS_CS.'">'
		.implode('', $responses)
		.'</d:multistatus>';
	LARP_trace::trace("CardDAV answer: 207 Multi-Status with ".count($responses)." response(s)");
	http_response_code(207);
	header('Content-Type: application/xml; charset=utf-8');
	header('Content-Length: '.strlen($body));
	header('DAV: 1, 3, addressbook');
	$this->no_cache_headers();
	echo $body;
}

private function send_text($code, $text)
{
	LARP_trace::trace("CardDAV answer: $code $text");
	http_response_code($code);
	header('Content-Type: text/plain; charset=utf-8');
	header('Content-Length: '.strlen($text));
	$this->no_cache_headers();
	echo $text;
}

private function no_cache_headers()
{
	header('Cache-Control: no-cache, no-store, must-revalidate');
	header('Pragma: no-cache');
}

//-------------------------------------------------------------------------------
// HTTP Basic authentication
// The Authorization header doesn't always reach PHP (CGI/FastCGI). Joomla's .htaccess
// passes it on with: RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
//
private function authenticate()
{
	$user = null;
	$password = null;

	if (isset($_SERVER['PHP_AUTH_USER']))
		{
		$user = $_SERVER['PHP_AUTH_USER'];
		$password = isset($_SERVER['PHP_AUTH_PW']) ? $_SERVER['PHP_AUTH_PW'] : '';
		}
	else
		{
		$header = '';
		foreach (array('HTTP_AUTHORIZATION', 'REDIRECT_HTTP_AUTHORIZATION') as $key)
			if (!empty($_SERVER[$key]))
				{
				$header = $_SERVER[$key];
				break;
				}
		if (($header == '') && function_exists('getallheaders'))
			foreach (getallheaders() as $name => $value)
				if (strtolower($name) == 'authorization')
					$header = $value;
		if (stripos($header, 'basic ') === 0)
			{
			$decoded = base64_decode(substr($header, 6), true);
			if (($decoded !== false) && (strpos($decoded, ':') !== false))
				list($user, $password) = explode(':', $decoded, 2);
			}
		}

	if ($user === null)
		{
		LARP_trace::trace("CardDAV: no login data received");
		return false;
		}
	require_once JPATH_ADMINISTRATOR.'/components/com_rentalotplus/models/sync.php';
	$this->sync_model = new RentalotplusModelSync;
	$book = $this->sync_model->get_carddav_book((string) $user, (string) $password);
	if ($book === false)
		{
		LARP_trace::trace("CardDAV: login for user [$user] refused (unknown user, unpublished address book or wrong password)");
		return false;
		}
	$this->book = $book;
	$this->sync_model->update_time($book->id);
	LARP_trace::trace("CardDAV: login for user [$user] accepted, address book ".$book->id." [".$book->sync_name."]");
	return true;
}

//-------------------------------------------------------------------------------
// Parse the requested properties of a PROPFIND
// Returns null for allprop (or empty body), otherwise "namespace localname" => true
//
private function parse_props($body)
{
	if (trim($body) == '')
		return null;
	$doc = $this->load_xml($body);
	if ($doc === null)
		return null;
	return $this->parse_props_from_doc($doc);
}

private function parse_props_from_doc($doc)
{
	if ($doc->getElementsByTagNameNS(self::NS_DAV, 'allprop')->length > 0)
		return null;
	$props = $doc->getElementsByTagNameNS(self::NS_DAV, 'prop');
	if ($props->length == 0)
		return null;
	$request = array();
	foreach ($props->item(0)->childNodes as $node)
		if ($node->nodeType == XML_ELEMENT_NODE)
			$request[$node->namespaceURI.' '.$node->localName] = true;
	return $request;
}

private function load_xml($body)
{
	if (trim($body) == '')
		return null;
	// some clients (e.g. Fritzbox) send hrefs with a bare & instead of &amp; - that is no valid XML,
	// so escape every & that doesn't start an entity
	$body = preg_replace('/&(?!(?:[A-Za-z][A-Za-z0-9]*|#[0-9]+|#x[0-9A-Fa-f]+);)/', '&amp;', $body);
	$doc = new DOMDocument();
	$old = libxml_use_internal_errors(true);
	$ok = $doc->loadXML($body, LIBXML_NONET);
	libxml_clear_errors();
	libxml_use_internal_errors($old);
	return $ok ? $doc : null;
}

private function read_body()
{
	$body = file_get_contents('php://input');
	return ($body === false) ? '' : $body;
}

//-------------------------------------------------------------------------------
// URLs
// The base href is taken from the request itself, so the client gets back exactly
// the URL it used (with or without index.php, with or without Itemid, ...)
//
private function make_base_href()
{
	// use the raw request URI and only remove the card parameter, so nothing gets re-encoded
	// (e.g. task=carddav/ from a Fritzbox must not come back as task=carddav%2F)
	$request_uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
	if ($request_uri == '')
		{
		$uri = clone Uri::getInstance();
		$uri->delVar('card');
		return $uri->toString(array('path', 'query'));
		}
	$request_uri = preg_replace('/#.*$/', '', $request_uri);
	$parts = explode('?', $request_uri, 2);
	if (count($parts) < 2)
		return $parts[0];
	$query = array();
	foreach (explode('&', $parts[1]) as $pair)
		if (($pair != '') && !preg_match('/^card=/i', $pair))
			$query[] = $pair;
	return $parts[0].(empty($query) ? '' : '?'.implode('&', $query));
}

private function card_href($uid)
{
	$sep = (strpos($this->base_href, '?') === false) ? '?' : '&';
	return $this->base_href.$sep.'card='.rawurlencode($uid).'.vcf';
}

private function card_from_request()
{
	$card = Factory::getApplication()->input->getString('card', '');
	return $this->clean_card($card);
}

private function card_from_href($href)
{
	$query = parse_url($href, PHP_URL_QUERY);
	if (empty($query))
		return '';
	parse_str($query, $vars);
	return isset($vars['card']) ? $this->clean_card($vars['card']) : '';
}

private function clean_card($card)
{
	$card = preg_replace('/\.vcf$/i', '', trim((string) $card));
	return preg_replace('/[^A-Za-z0-9_.-]/', '', $card);
}

//-------------------------------------------------------------------------------
// Helpers
//
private function display_name()
{
	if (($this->book !== null) && (trim($this->book->sync_name) != ''))
		return trim($this->book->sync_name);
	return trim(Factory::getApplication()->get('sitename'));
}

private function etag($vcard)
{
	return '"'.md5($vcard).'"';
}

// changes whenever any card changes
private function ctag()
{
	$all = '';
	foreach ($this->get_contacts() as $uid => $c)
		$all .= $uid.md5($this->build_vcard($uid, $c));
	return md5($all);
}

private function xml($text)
{
	return htmlspecialchars((string) $text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

// escape a vCard text value
private function escape($text)
{
	$text = str_replace(array("\\", "\r\n", "\n", "\r", ',', ';'), array("\\\\", '\n', '\n', '\n', '\,', '\;'), (string) $text);
	return $text;
}

// fold vCard lines at 75 octets without splitting UTF-8 characters
private function fold($line)
{
	if (strlen($line) <= 75)
		return $line;
	$out = '';
	$current = '';
	$limit = 75;
	foreach (preg_split('//u', $line, -1, PREG_SPLIT_NO_EMPTY) as $char)
		{
		if (strlen($current) + strlen($char) > $limit)
			{
			$out .= $current."\r\n ";
			$current = '';
			$limit = 74;					// continuation lines start with a space
			}
		$current .= $char;
		}
	return $out.$current;
}

}
