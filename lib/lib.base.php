<?php
/**
 * core     :: SG Base library
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2019-12-08
 * Modified :: 2026-12-31
 * Version  :: 34
 */

namespace SG;

if (!defined('_NL')) {
	define('_NL', "\r\n");
}

function uniqid($len = 10) {
	$token_id =
		'0'
		. substr(
			// md5(
			str_shuffle(
				'0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ'
			),
			// )
			0,
			$len
		);
	return $token_id;
	// return \uniqid(0);
}

function debug($value = null) {
	static $debugValue = false;
	if ($value === true || $value === false) {
		$debugValue = $value;
	}
	return $debugValue;
}

function debugStart() {
	debug(true);
}

function debugStop() {
	debug(false);
}

function print_o() {
	$echo = false;
	$inline = false;
	$args = func_get_args();
	if (empty($args)) {
		return;
	}

	$ret = '';

	$last_arg = $args[count($args) - 1];
	if ($last_arg === 1 || $last_arg === true) {
		$echo = true;
		array_pop($args);
	}
	if ($last_arg === 2) {
		$inline = true;
		array_pop($args);
	}
	foreach ($args as $key => $value) {
		if (is_string($value)) {
			continue;
		}
		$next_value = isset($args[$key + 1]) ? $args[$key + 1] : null;
		$title = is_string($next_value) ? $next_value : '';
		$varTitle =
			'<b>'
			. $title
			. (is_object($value) ? ' [' . get_class($value) . ']' : '')
			. '</b>';
		if ($echo) {
			echo $varTitle;
			echo new \DebugMsg($value, $title)->build();
		} else {
			$ret .= $varTitle;
			$ret .= new \DebugMsg($value, $title)->build();
		}
		unset($title);
	}
	return $ret;
}

/**
 * Get first value of parameter that not null and not empty string
 *
 * @param mixed ...$values
 *
 * @return mixed
 */
function getFirst(mixed ...$values): mixed {
	foreach ($values as $value) {
		if (!(is_null($value) || $value === '')) {
			return $value;
		}
	}
	return null;
}

/**
 * Get first value of parameter that numeric
 *
 * @param mixed ...$values
 *
 * @return ?int
 */
function getFirstInt(mixed ...$values): ?int {
	foreach ($values as $value) {
		if (is_numeric($value)) {
			return intval($value);
		}
	}
	return null;
}

function valid(mixed $value, string $regx, $debug = false) {
	if ($debug) {
		debugMsg(
			'Debug of function SG\valid of <b>'
				. $value
				. '</b> with regx <b>'
				. $regx
				. '</b>'
		);
	}

	if (is_array($value) || is_object($value) || is_null($value)) {
		return null;
	}

	switch ($regx) {
		case 'int':
			$regx = '/^[0-9]+\z/';
			break;
		case 'number':
		case 'numeric':
			$regx = '/^[0-9]+\z/';
			break;
		case 'money':
			$regx = '/^[+-]?(\d{1,3}(,\d{3})*|\d+)(\.\d+)?\z/';
			break;
		case 'en':
			$regx = '/^[a-z0-9_\-.]+\z/i';
			break;
		case 'email':
			$regx =
				'/^[a-z0-9_%+\-]+(\.[a-z0-9_%+\-]+)*@[a-z0-9]([a-z0-9\-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9\-]*[a-z0-9])?)*\.[a-z]{2,}\z/i';
			break;
		case 'date':
			$regx = '/^\d{4}[-\/](0?[1-9]|1[0-2])[-\/](0?[1-9]|[12][0-9]|3[01])\z/';
			break;
		case 'year':
			$regx = '/^(\d{4}|\*)\z/';
			break;
		case 'safeString':
			$regx = "/^[^'\\\";]*\z/";
			break;
	}

	$valid = preg_match($regx, (string) $value, $out);
	if ($debug) {
		debugMsg($out, '$out');
	}

	return $valid ? $value : null;
}

/**
 * Get API from external website
 *
 * @param string $url
 * @param ?string $method
 * @param ?bool $returnTransfer
 * @param ?string $postField
 * @param ?string $result
 *
 * @return mixed
 */
function api(
	string $url,
	?string $method = null,
	?bool $returnTransfer = true,
	?string $postField = null,
	?string $result = null
): mixed {
	// Get file from camera with curl function
	$ch = curl_init();

	$options = [
		CURLOPT_URL => $url,
		CURLOPT_RETURNTRANSFER => $returnTransfer,
		// CURLOPT_RETURNTRANSFER => true,

		CURLOPT_SSL_VERIFYHOST => 0,
		CURLOPT_SSL_VERIFYPEER => false,
		CURLOPT_VERBOSE => 0
	];

	if ($method === 'post') {
		$options[CURLOPT_POST] = 1;
	}
	if ($postField) {
		$options[CURLOPT_POSTFIELDS] = $postField;
	}

	// curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_ANY);
	// curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_ALL);
	// curl_setopt($ch, CURLOPT_TIMEOUT, 240);
	// curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
	// curl_setopt($ch, CURLOPT_VERBOSE, 0);
	// if (isset($username) && isset($password)) curl_setopt($ch, CURLOPT_USERPWD, $username.':'.$password);
	// if (isset($port)) curl_setopt($ch, CURLOPT_PORT, $port);

	//curl_setopt($ch, CURLOPT_FRESH_CONNECT, true);
	//$headers = array("Cache-Control: no-cache",);
	//curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

	//curl_setopt($ch, CURLOPT_FILE, $fh);

	curl_setopt_array($ch, $options);

	$result = curl_exec($ch);
	$info = curl_getinfo($ch);
	$info['error'] = curl_error($ch);

	if ($result === 'json') {
		if (debug()) {
			debugMsg($result);
		}
		// $info['text'] = $result;
		// $info['result'] = \json_decode($result);
		return \json_decode($result);
	} elseif ($result === 'text') {
		return $result; //['result'];
	} else {
		return $result;
	}
}

/**
 * Merge array recursive with object
 *
 * @param array ...$arrays
 * @return array
 */
function array_merge_recursive(array ...$arrays): array {
	if (count($arrays) === 0) {
		return [];
	}
	if (count($arrays) === 1) {
		return $arrays[0];
	}

	$result = $arrays[0];

	for ($i = 1; $i < count($arrays); $i++) {
		$array2 = $arrays[$i];
		foreach ($array2 as $key => $value) {
			if (isset($result[$key])) {
				// Handle if both elements are objects
				if (is_object($result[$key]) && is_object($value)) {
					$result[$key] = (object) array_merge_recursive(
						(array) $result[$key],
						(array) $value
					);
				}
				// Handle if both elements are arrays
				elseif (is_array($result[$key]) && is_array($value)) {
					$result[$key] = array_merge_recursive($result[$key], $value);
				}
				// Handle string keys vs numeric keys overwrite behavior
				else {
					if (is_string($key)) {
						$result[$key] = $value; // Overwrite string key
					} else {
						$result[] = $value; // Append numeric key
					}
				}
			} else {
				$result[$key] = $value;
			}
		}
	}

	return $result;
}

/**
 * @return object
 */
function object_merge_recursive() {
	// $debug = R('debug');
	$args = func_get_args();
	//$flag = is_numeric($args[count($args) - 1]) ? array_pop($args) : 0;
	$firstArg = array_shift($args);
	$result = is_object($firstArg) ? clone $firstArg : $firstArg;
	// if ($debug) debugMsg($firstArg, '\SG\ObjectMerge $firstArg');
	// if ($debug) debugMsg($args,'\SG\ObjectMerge $args');

	foreach ($args as $arg) {
		if (gettype($arg) == 'NULL') {
			continue;
		}
		foreach ($arg as $key => $value) {
			if (is_object($value)) {
				// if ($debug) debugMsg('Merge object key '.$key);
				if (!isset($result->{$key})) {
					$result->{$key} = (object) [];
				}
				$result->{$key} = object_merge_recursive($result->{$key}, $value);
			} elseif (is_array($value)) {
				// debugMsg('ARRAY KEY = '.$key);
				// debugMsg($value,'$value');
				// debugMsg($result->{$key},'$result');
				// debugMsg('gettype(reset($value) = '.gettype(reset($value)));
				if (!isset($result->{$key})) {
					$result->{$key} = [];
				}
				if (gettype(reset($value)) == 'object') {
					//debugMsg($value,'$valueObject');
					$result->{$key} = $value;
				} else {
					//debugMsg($value,'$valueArray');
					$result->{$key} = object_merge_recursive($result->{$key}, $value);
				}
			} elseif (is_array($result)) {
				//debugMsg($result,'is_array($result)');
				$result[$key] = $value;
			} else {
				// if ($debug) debugMsg('SET $result->'.$key.' = '.$value.' ('.gettype($value).')');
				$result->{$key} = $value;
			}
		}
	}
	return $result;
}

function isWidget(mixed $var) {
	return is_object($var) && method_exists($var, 'build');
}

/**
 * @param mixed
 * 	-> parameter $var1, $var2, ... $default = '{}'
 * @return object
 * Last arg is default value
 * Eg. \SG\json_decode($option2,$option1,$default)
 */
function json_decode() {
	$regex = '/(,|\{)[ \t\n]*(\w+)[ ]*:[ ]*/';
	$result = (object) [];
	// Last argument is default, so reverse argument to process last argument first
	$args = array_reverse(func_get_args());

	if (debug()) {
		debugMsg($args, '\SG\json_decode $args');
	}

	foreach ($args as $i => $json) {
		//debugMsg('parameter = '.$json);
		if (is_string($json)) {
			$json = trim($json);
		}

		if (is_array($json)) {
			// Do nothing
		} elseif (is_object($json)) {
			// Do nothing
		} elseif (is_string($json) && in_array(substr($json, 0, 1), ['{', '['])) {
			$json = preg_replace($regex, '$1"$2":', $json);
			if (debug()) {
				debugMsg('\SG\json_decode $jsonString = ' . $json);
			}
			$json = \json_decode($json);
			if (debug()) {
				debugMsg($json, '\SG\json_decode $jsonObject');
			}
		} elseif (is_string($json) && substr($json, 0, 1) == 'O') {
			$json = unserialize($json);
		} else {
			$json = null;
		}
		//debugMsg('START MERGE #'.$i);
		//debugMsg($result, 'First');
		//debugMsg($json, 'With');
		$result = object_merge_recursive($result, $json);
		//debugMsg($result, '$sg_json_decode result #'.$i);
	}
	//debugMsg($result, '$sg_json_decode');
	return $result;
}

function json_encode(mixed $input = []) {
	if (defined('JSON_UNESCAPED_UNICODE')) {
		return \json_encode(
			$input,
			JSON_UNESCAPED_UNICODE + JSON_PRETTY_PRINT + JSON_UNESCAPED_SLASHES
		);
	} else {
		return preg_replace_callback(
			'/\\\\u([0-9a-zA-Z]{4})/',
			function ($matches) {
				return mb_convert_encoding(pack('H*', $matches[1]), 'UTF-8', 'UTF-16');
			},
			\json_encode($input)
		);
	}
}

function isJson(?string $string) {
	json_decode($string);
	return json_last_error() === JSON_ERROR_NONE;
}

/**
 * @param $value
 * @return mixed
 */
function escapeJsonString(?string $value) {
	# list from www.json.org: (\b backspace, \f formfeed)
	$escapers = ['\\', '/', "\"", "\n", "\r", "\t", "\x08", "\x0c"];
	$replacements = ['\\\\', '\\/', "\\\"", "\\n", "\\r", "\\t", "\\f", '\\b'];
	$result = str_replace($escapers, $replacements, $value);
	return $result;
}

function json_escape(mixed $value) {
	$escapers = ['\\', '/', "\"", "\n", "\r", "\t", "\x08", "\x0c"];
	$replacements = ['\\\\', '\\/', "\\\"", "\\n", "\\r", "\\t", "\\f", '\\b'];
	$escapers = ['"'];
	$replacements = ['\"'];
	// $result = str_replace($escapers, $replacements, $value);
	if (is_array($value)) {
		foreach ((array) $value as $key => $item) {
			$value[$key] = json_escape($item);
		}
		return $value;
	} else {
		return str_replace($escapers, $replacements, $value);
	}
}

function confirm() {
	return strtoupper(\Request::all('confirm') ?? '') ===
		strtoupper(_CONFIRM_VALUE);
}

/**
 * Grenerate QR-Code Image
 * @param string $url // Url with urlencode()
 */
// @deprecated
function qrcode($url, $options = '{}') {
	$defaults =
		'{text: "", showUrl: true, domain: false, width: 160, height: 160, imgWidth: "100%", imgHeight: "100%", attribute: []}';
	$options = json_decode($options, $defaults);

	return new \QrCodeWidget([
		'url' => $url,
		'width' => $options->width,
		'height' => $options->height,
		'imgWidth' => $options->imgWidth,
		'imgHeight' => $options->imgHeight,
		'showUrl' => $options->showUrl,
		'text' => $options->text,
		'attribute' => $options->attribute
	])->build();
}

/**
 * Show field for inline edit
 *
 * @param string/array $fld
 * @param string $text
 * @param bool $is_edit
 * @param string $input_type
 * @param array $data
 * @return string
 */
function inlineEdit(
	$fld = [],
	$text = null,
	$is_edit = null,
	$input_type = 'text',
	$data = [],
	$emptytext = '...'
) {
	$ret = '';
	$attr = '';

	if (is_string($fld)) {
		$t = $fld;
		$fld = [];
		$fld['fld'] = $t;
	}

	$fld = array_replace(
		[
			'label' => null,
			'class' => null,
			'fld' => null,
			'options' => null,
			'container' => null,
			'desc' => null,
			'posttext' => null,
			'min-value' => null,
			'max-value' => null,
			'value' => null,
			'button' => null,
			'ret' => null,
			'name' => null,
			'updateUrl' => null,
			'require' => null
		],
		(array) $fld
	);

	$dataOptions = (object) [];
	if (array_key_exists('options', $fld)) {
		$dataOptions = json_decode($fld['options']);
		unset($fld['options']);
	}

	$dataOptions = (object) array_replace(
		[
			'class' => null,
			'noEmptyChoice' => null,
			'rawValue' => null
		],
		(array) ($dataOptions ?? [])
	);

	if (isset($fld['container'])) {
		$container = json_decode($fld['container']);
		unset($fld['container']);
	}

	$container = (object) array_replace(
		[
			'class' => null,
			'id' => null,
			'placeholder' => null
		],
		(array) ($container ?? [])
	);

	$desc = '';
	if (isset($fld['desc'])) {
		$desc = $fld['desc'];
		unset($fld['desc']);
	}

	$posttext = '';
	if (isset($fld['posttext'])) {
		$posttext = $fld['posttext'];
		unset($fld['posttext']);
	}

	if (is_null($fld['min-value'])) {
		unset($fld['min-value']);
	}
	if (is_null($fld['max-value'])) {
		unset($fld['max-value']);
	}

	$ret .=
		'<span'
		. ' class="widget-inlineedit inline-edit-item'
		. ($container->class ? ' ' . $container->class : '')
		. ($input_type ? ' -' . $input_type : '')
		. '"'
		. ($container->id ? ' id="' . $container->id . '"' : '')
		. ($fld['updateUrl'] ? ' data-update-url="' . $fld['updateUrl'] . '"' : '')
		. '>';
	if ($fld['label']) {
		$ret .= '<label class="inline-edit-label">' . $fld['label'] . '</label>';
	}

	$class = getFirst($fld['class'], $dataOptions->class);
	if ($dataOptions->class) {
		unset($fld['class']);
	}

	if ($is_edit) {
		if ($dataOptions->noEmptyChoice) {
		} elseif (is_string($data)) {
			$data = explode(',', '==เลือก==,' . $data);
		} elseif (is_array($data) && count($data) > 0) {
			$data = ['==เลือก=='] + $data;
		}

		if ($fld['fld']) {
			$attr .= 'data-fld="' . $fld['fld'] . '" ';
		}
		unset($fld['fld']);

		if (!is_null($fld['value'])) {
			$value = $dataOptions->rawValue
				? $fld['value']
				: htmlspecialchars($fld['value'] ?? '');
			unset($fld['value']);
		}
		// debugMsg('$fld[value] = ' . $fld['value'] . ' value=' . $value . (isset($value) ? 'SET' : 'NOT SET') . ' text = ' . $text);
		//debugMsg(sg_json_encode($dataOptions));

		$placeholder = getFirst($dataOptions->placeholder ?? null, $emptytext);

		if ($input_type == 'textarea' && $fld['button'] != 'no') {
			$fld['button'] = 'yes';
		}

		foreach ($fld as $k => $v) {
			if (is_null($v)) {
				continue;
			}
			$attr .= 'data-' . $k . '="' . $v . '" ';
		}

		if ($dataOptions) {
			$attr .= ' data-options=\'' . sg_json_encode($dataOptions) . '\'';
		}

		if (is_array($text)) {
			$ret .= '<ul>' . _NL;
			foreach ($text as $k => $v) {
				$ret .=
					'<li><span class="inlineedit-field inline-edit-field" data-fld="'
					. $k /*':'.$fld.*/
					. '" data-type="'
					. $input_type
					. '" '
					. _NL
					. 'data-data="'
					. htmlspecialchars(json_encode($data))
					. '" data-value="'
					. htmlspecialchars($v)
					. '">'
					. getFirst(trim($v), $emptytext)
					. '</span></li>'
					. _NL;
			}
			$ret .= '</ul>' . _NL;
		} else {
			$text = trim($text ?? '');
			$value = isset($value) ? $value : $text;
			$require = $fld['require'] ? '<span class="require">!</span>' : '';
			if ($input_type === 'datepicker') {
				$value = $value ? sg_date($value, 'd/m/Y') : date('d/m/Y');
			}
			if (is_null($text) || $text == '') {
				$text =
					'<span class="placeholder -no-print">' . $placeholder . '</span>';
				$class .= ' -empty';
			} elseif ($fld['ret'] == 'nl2br') {
				$text = trim(nl2br($text));
			} elseif ($fld['ret'] == 'html') {
				$text = trim(sg_text2html($text));
			} elseif ($fld['ret'] == 'text') {
				$text = trim(str_replace("\n", '<br />', $text));
			} elseif ($fld['ret'] == 'money' && $text != '') {
				$text = number_format(sg_strip_money($text), 2);
			} elseif (substr($fld['ret'] ?? '', 0, 4) == 'date' && $text) {
				[$retType, $retFormat] = explode(':', $fld['ret']);
				if (!$retFormat) {
					$retFormat = 'ว ดดด ปปปป';
				}
				$text = sg_date($value, $retFormat);
			}
			if ($input_type == 'textfield') {
				$ret .= '<span class="inline-edit-view">' . $text . '</span>';
			} elseif (in_array($input_type, ['radio', 'checkbox'])) {
				[$choice, $label, $info] = array_pad(explode(':', $text), 3, '');
				$choice = trim($choice);
				$name = getFirst($fld['name'], $fld['fld'] ?? null);
				if ($label == '' && strpos($text, ':') == false) {
					$label = $choice;
				}
				$label = trim($label);
				$ret .=
					'<label><input class="inlineedit-field inline-edit-field '
					. '-'
					. $input_type
					. ($class ? ' ' . $class : '')
					. '" '
					. (!empty($dataOptions->id) ? 'id="' . $dataOptions->id . '"' : '')
					. 'type="'
					. $input_type
					. '" '
					. 'data-type="'
					. $input_type
					. '" '
					. 'name="'
					. $name
					. '" '
					. 'value="'
					. $choice
					. '"'
					. (isset($value) && $value == $choice ? ' checked="checked"' : '')
					. ' onclick="" '
					. $attr
					. ' style="width: 1.1em; min-width: 1.1em; vertical-align:middle;" '
					. '/> '
					. $label
					. '</label>'
					. $require
					. ($info ? '<sup class="sg-info" title="' . $info . '">?</sup>' : '')
					. $posttext;
			} else {
				$ret .=
					'<span class="inlineedit-field inline-edit-field -text '
					. '-'
					. $input_type
					. ($class ? ' ' . $class : '')
					. '" '
					. (!empty($dataOptions->id) ? 'id="' . $dataOptions->id . '"' : '')
					. 'onclick="" '
					. $attr
					. ' '
					. 'data-type="'
					. $input_type
					. '" '
					. 'data-value="'
					. $value
					. '" '
					. ($data
						? ' data-data="'
							. htmlspecialchars(\json_encode($data, JSON_UNESCAPED_UNICODE))
							. '"'
						: '')
					. ' title="คลิกเพื่อแก้ไข">'
					. '<span class="-for-input">'
					. $text
					. '</span>'
					. '</span>'
					. $require
					. $posttext;
			}
			if ($desc) {
				$ret .= '<div class="inline-edit-desc">' . $desc . '</div>';
			}
		}
	} else {
		$ret .=
			'<span class="inline-edit-view '
			. '-'
			. $input_type
			. ($class ? ' ' . $class : '')
			. '" '
			. '>';
		if (is_array($text)) {
			foreach ($text as $k => $v) {
				$ret .= implode(' , ', $text);
			}
		} else {
			if ($fld['ret'] == 'html') {
				$ret .= trim(sg_text2html($text));
			} elseif ($fld['ret'] == 'text') {
				$ret .= trim(str_replace("\n", '<br />', $text));
			} elseif ($input_type == 'money') {
				$ret .= number_format(sg_strip_money($text), 2);
			} elseif (in_array($input_type, ['radio', 'checkbox'])) {
				[$choice, $label, $info] = array_pad(explode(':', $text), 3, '');
				$choice = trim($choice);
				$name = getFirst($fld['name'], $fld['fld']);
				if ($label == '' && strpos($text, ':') == false) {
					$label = $choice;
				}
				$label = trim($label);
				$ret .=
					'<input type="'
					. $input_type
					. '" '
					. ($fld['value'] == $choice
						? 'checked="checked" readonly="readonly" disabled="disabled"'
						: 'disabled="disabled"')
					. ' style="margin:0;margin-top: -1px; display:inline-block;min-width: 1em; vertical-align: middle;" /> '
					. $label;
			} elseif (substr($fld['ret'] ?? '', 0, 4) === 'date') {
				$format = substr($fld['ret'], 5);
				$ret .= $text ? sg_date($text, $format) : '';
			} else {
				$ret .= $text;
			}
		}
		$ret .= $posttext;
		$ret .= '</span>';
	}
	$ret .= '</span>';
	return $ret;
}

/**
 * Exlpode address to array
 *
 * @param $address
 * @return array
 */
function explode_address($address = '', $areacode = null) {
	$address = trim(preg_replace('/  /', ' ', $address));
	$result = [
		'house' => '',
		'village' => '',
		'tambon' => '',
		'ampur' => '',
		'changwat' => '',
		'villageCode' => '',
		'tambonCode' => '',
		'ampurCode' => '',
		'changwatCode' => '',
		'zipCode' => ''
	];

	if (preg_match('/\s*([0-9]{5})$/', $address, $out)) {
		$result['zipCode'] = $out[1];
	} else {
		$result['zipCode'] = '';
	}

	if (preg_match('/(.*)((หมู่|หมู่ที่|ม\.)\s*([0-9]+))/', $address, $out)) {
		if (in_array($out[3], ['หมู่', 'หมู่ที่', 'ม.']) && is_numeric($out[4])) {
			$result['village'] = $out[4];
			// $house = $out[1];
			$address = str_replace($out[2], '', $address);
			$address = trim(preg_replace('/  /', ' ', $address));
		}
		// debugMsg($house);
		// debugMsg($out,'$outVillage');
	}

	// If Tambon
	if (preg_match('/(.*)(แขวง|ตำบล|ต\.)(.*)/', $address, $out)) {
		if (!isset($house)) {
			$house = trim($out[1]);
		}
		[$tambon] = explode(' ', trim($out[3]));
		$result['tambon'] = $result['tambonName'] = $tambon;
		// debugMsg($out,'$outTambon');
	}

	// If Ampur
	if (preg_match('/(.*)(เขต|อำเภอ|อ\.)(.*)/', $address, $out)) {
		if (!isset($house)) {
			$house = trim($out[1]);
		}
		[$ampur] = explode(' ', trim($out[3]));
		$result['ampur'] = $result['ampurName'] = $ampur;
		//debugMsg($out,'$outAmpur');
	}

	// If Changwat
	if (preg_match('/(.*)(จังหวัด|จ\.)(.*)/', $address, $out)) {
		if (!isset($house)) {
			$house = trim($out[1]);
		}
		[$changwat] = explode(' ', trim($out[3]));
		$result['changwat'] = $result['changwatName'] = $changwat;
		//debugMsg($out,'$outChangwat');
	}

	if (!isset($house)) {
		$house = $address;
	}

	$result['house'] = trim($house);

	if (empty($areacode)) {
		$rs = \DB::select(
			'SELECT cos.`subdistid` `areacode`, CONCAT(`subdistname`, " ", `distname`, " ", `provname`) `address`
			FROM %co_subdistrict% cos
				LEFT JOIN %co_district% cod ON cod.`distid` = LEFT(cos.`subdistid`,4)
				LEFT JOIN %co_province% cop ON cop.`provid` = LEFT(cos.`subdistid`,2)
			WHERE cos.`subdistname` = :tambonName AND cod.`distname` = :ampurName AND cop.`provname` = :changwatName
			LIMIT 1',
			var: [
				':tambonName' => $result['tambonName'],
				':ampurName' => $result['ampurName'],
				':changwatName' => $result['changwatName']
			]
		);
		$areacode = $rs->areacode;
	}

	$result['tambonCode'] = substr($areacode, 4, 2);
	$result['ampurCode'] = substr($areacode, 2, 2);
	$result['changwatCode'] = substr($areacode, 0, 2);
	$result['villageCode'] = $result['village']
		? sprintf('%02d', $result['village'])
		: '';

	if (empty($result['tambonCode'])) {
		$result['tambonCode'] = '';
	}
	if (empty($result['ampurCode'])) {
		$result['ampurCode'] = '';
	}
	if (empty($result['changwatCode'])) {
		$result['changwatCode'] = '';
	}
	if (empty($result['villageCode'])) {
		$result['villageCode'] = '';
	}
	$result['areaCode'] = null;
	if ($areacode) {
		$result['areaCode'] =
			str_pad($result['changwatCode'], 2, '0', STR_PAD_RIGHT)
			. str_pad($result['ampurCode'], 2, '0', STR_PAD_RIGHT)
			. str_pad($result['tambonCode'], 2, '0', STR_PAD_RIGHT)
			. str_pad($result['villageCode'], 2, '0', STR_PAD_RIGHT);
	}
	if (strlen($result['areaCode'] == 6 && $result['villageCode'])) {
		$result['areaCode'] .= $result['villageCode'];
	}
	//debugMsg($result,'$result');
	return $result;
}

/**
 * Implode address
 *
 * @param object $rs
 * @return string
 */
function implode_address($rs, $type = 'long') {
	if (is_array($rs)) {
		$rs = (object) $rs;
	}
	$areaCode = getFirst($rs->areaCode ?? null, $rs->areacode ?? null);
	$isBangkok = substr($areaCode ?? '', 0, 2) === '10';

	$words['short'] = [
		'village' => 'ม.',
		'tambon' => $isBangkok ? 'แขวง' : 'ต.',
		'ampur' => $isBangkok ? 'เขต' : 'อ.',
		'changwat' => $isBangkok ? 'จังหวัด' : 'จ.',
		'zip' => ' '
	];
	$words['long'] = [
		'village' => 'หมู่ที่ ',
		'tambon' => $isBangkok ? 'แขวง' : 'ตำบล',
		'ampur' => $isBangkok ? 'เขต' : 'อำเภอ',
		'changwat' => $isBangkok ? 'จังหวัด' : 'จังหวัด',
		'zip' => 'รหัสไปรษณีย์'
	];

	$ampurName = getFirst($rs->ampurName ?? null, $rs->distname ?? null);
	$tambonName = getFirst($rs->tambonName ?? null, $rs->subdistname ?? null);
	$changwatName = getFirst($rs->changwatName ?? null, $rs->provname ?? null);
	$zipCode = getFirst(
		$rs->zipCode ?? null,
		$rs->zip ?? null,
		$rs->zipcode ?? null
	);

	$result = trim(
		($rs->house ?? '')
			. ($rs->soi ?? null ? ' ซอย' . $rs->soi : '')
			. ($rs->road ?? null ? ' ถนน' . $rs->road : '')
			. ($rs->village ?? null
				? ' ' . $words[$type]['village'] . intval($rs->village)
				: '')
			. ($rs->villname ?? null ? ' บ้าน' . $rs->villname : '')
			. ($tambonName ?? null ? ' ' . $words[$type]['tambon'] . $tambonName : '')
			. ($ampurName ?? null ? ' ' . $words[$type]['ampur'] . $ampurName : '')
			. ($changwatName ?? null
				? ' ' . $words[$type]['changwat'] . $changwatName
				: '')
			. ($zipCode ?? null ? ' ' . $zipCode : '')
	);

	return $result;
}

/**
 * Extract name into name and lastname seperate by space
 *
 * @param string $name
 * @param string $sep
 * @return (object)(preName, firstName, lastName)
 */
function explodeName(string $name = '', string $sep = ' ') {
	$name = preg_replace('/[' . $sep . ']{2,}/', $sep, $name);

	// preg_match('/(*)'.$sep.'(*)/', $name, $out);
	// debugMsg($out, '$out');

	[$firstName] = explode($sep, $name);
	$preName = '';
	$firstName = trim($firstName);
	$lastName = trim(substr($name, strlen($firstName) + 1));

	return (object) [
		'preName' => $preName,
		'firstName' => $firstName,
		'lastName' => $lastName
	];
}

/**
 * Convert parameter array/JSON/object to object
 *
 * @param mixed $param
 * @return object
 */
function paramToObject($param) {
	if (is_string($param) && preg_match('/^{/', $param)) {
		$param = \SG\json_decode($param);
	} elseif (is_object($param)) {
		// Do nothing
	} elseif (is_array($param)) {
		$param = (object) $param;
	} else {
		$id = $param;
		unset($param);
		$param = (object) ['id' => $id];
	}
	return $param;
}

/**
 * Replace string contain {{ .var }} with value
 *
 * @param string $str
 * @param object $value
 * @return string
 */
function replaceValue(string $str, object $value): string {
	return preg_replace_callback(
		'/\{\{\s*\.(\w+)\s*\}\}/',
		fn($matches) => (string) ($value->{$matches[1]} ?? ''),
		$str
	);
}

class Arrays {
	static function value($arr = [], $name = '', $options = []) {
		if ($name && is_object($arr)) {
			$prefix = '->';
			$suffix = '';
		} elseif ($name && is_array($arr)) {
			$prefix = '[';
			$suffix = ']';
		} else {
			$prefix = $suffix = '';
		}

		$result =
			'<ul class="array-value '
			. (isset($options['class']) ? $options['class'] : '')
			. '" style="margin:0 0 0 15px;padding:0px;">'
			. _NL;
		if (is_object($arr) || (is_array($arr) and count($arr) > 0)) {
			foreach ($arr as $key => $value) {
				$vtype = GetType($value);
				$result .=
					'<li><span style="color:#ff9a56">'
					. $name
					. $prefix
					. $key
					. $suffix
					. '</font> <font color=gray>['
					. (is_object($value) ? get_class($value) . ' ' : '')
					. $vtype
					. ']</font> : ';
				switch ($vtype) {
					case 'boolean':
						$result .= $value ? 'true' : 'false';
						break;
					case 'array':
						$result .= self::value($value, $name . $prefix . $key . $suffix);
						break;
					case 'object':
						$result .= self::value($value, $name . $prefix . $key . $suffix);
						break;
					default:
						$result .= '<font color="#ff9a56">' . $value . '</font>';
						break;
				}
				$result .= '</li>' . _NL;
			}
		} else {
			$result .= '<li>(empty)</li>' . _NL;
		}
		$result .= '</ul>' . _NL;

		return $result;
	}
}
?>
