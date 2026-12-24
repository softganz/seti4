<?php
/**
 * Core is a first file for each process request
 *
 * @package core
 * @copyright Copyright (c) 2000-present , The SoftGanz Group By Panumas Nontapan
 * @author Panumas Nontapan <webmaster@softganz.com> , https://www.softganz.com
 * @created :: 2006-12-16
 * @modify  :: 2026-12-24
 * @version :: 77
 * ============================================
 * This program is free software. You can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License.
 * ============================================
 */
declare(strict_types=1);

error_reporting(E_ALL);

global $request;

$coreFolder = preg_replace('/(\/|\\\\)core$/i', '', dirname(__FILE__));

// Core switch is disabled by default; call coreSwitch() to enable it.
$coreFolder = coreSwitch($coreFolder) ?? $coreFolder;

if (!defined('_CORE_CACHE_TIME')) {
	define('_CORE_CACHE_TIME', 3 * 24 * 60 * 60); // 3 days * 24 hour * 60 min * 60 second)
}
define('_CORE_FOLDER', $coreFolder);
define(
	'_CORE_CONTROLLER_FILE',
	_CORE_FOLDER . '/core/lib/class.core.controller.php'
);
define('_CORE_LIB_FILE', _CORE_FOLDER . '/core/lib/class.core.function.php');
define('_CORE_INIT_FILE', _CORE_FOLDER . '/core/lib/class.core.init.php');
define('_CORE_MODULE_FOLDER', _CORE_FOLDER . '/core/modules');
if (!defined('_USER_CAN_LOGAS')) {
	define('_USER_CAN_LOGAS', '');
}

if (!defined('_CONFIG_FILE')) {
	define('_CONFIG_FILE', 'conf.web.php');
}

cfg('core.version.name', 'Seti');
cfg('core.version.major', 4);
cfg('core.version.code', 76);
cfg('core.version', '4.5');
cfg('core.release', '2026-12-21');
cfg('core.location', ini_get('include_path'));
cfg('core.folder', _CORE_FOLDER);
cfg('core.config', _CONFIG_FILE);

// Current version will compare with version.install for upgrade database table
cfg('core.version.install', '4.0');

// set to the user defined error handler
set_error_handler('sgErrorHandler');
register_shutdown_function('sgShutdown');
spl_autoload_register('sg_autoloader');

// Set Garbage Collection
ini_set('session.gc_divisor', 1000);
ini_set('session.gc_maxlifetime', 1440);
ini_set('session.gc_probability', 1);

// Test error trigger
// echo 'error_reporting()='.error_reporting().'('.E_ALL.')'.'<br />';
//trigger_error("This is a test of trigger error", E_USER_WARNING);

unset($coreFolder);

if ($_SERVER['SERVER_SOFTWARE'] === 'FrankenPHP') {
	return;
}

$request = requestString();

$ext = strtolower(substr($request, strrpos($request, '.') + 1));

if (
	preg_match('/^(js|css)\//', $request) ||
	(in_array($ext, ['js', 'css']) && basename($request) != 'theme.css')
) {
	// echo '/* Load JS/CSS ' . $request . " */\r\n";
	loadJS($request, $ext);
	// die('@' . date('H:i:s'));
	die();
} elseif (
	in_array($ext, [
		'ico',
		'jpg',
		'gif',
		'png',
		'htm',
		'html',
		'php',
		'xml',
		'pdf',
		'doc',
		'swf'
	])
) {
	die(fileNotFound() ?? '');
} elseif (file_exists(_CORE_CONTROLLER_FILE)) {
	require _CORE_CONTROLLER_FILE;
	if (file_exists(_CORE_LIB_FILE)) {
		require _CORE_LIB_FILE;
	}
	if (file_exists(_CORE_INIT_FILE)) {
		require _CORE_INIT_FILE;
	}
} else {
	die('SORRY!!!! Core Function Not Exists.');
}

// \DB::select('xxx');
/* Core Process Load End */

/* Core Function */

/**
 * Switch core location from ?core= / cookie (disabled by default)
 *
 * @param string $defaultFolder
 * @return string|null Switched core folder, or null to keep the default
 */
function coreSwitch(string $defaultFolder): ?string {
	if (!defined('_CORE_SWITCH_ENABLED') || !_CORE_SWITCH_ENABLED) {
		return null;
	}

	if (array_key_exists('core', $_GET)) {
		$setCore = $_GET['core'];
		if ($setCore === 'clear') {
			setcookie('core', '', time() - 1000, '/');
			unset($_COOKIE['core']);
		} else {
			setcookie('core', $setCore, time() + 10 * 365 * 24 * 60 * 60, '/');
			$_COOKIE['core'] = $setCore;
		}
	}

	if (array_key_exists('core', $_COOKIE)) {
		$include_path = '/Users/httpdocs/cms/' . $_COOKIE['core'];
		if (is_dir($include_path)) {
			ini_set('include_path', $include_path);
			return $include_path;
		}
	}

	return null;
}

/**
 * Generate file not found from include file
 *
 * @param string $message
 * @return string
 */
function fileNotFound($message = null, mixed $menu = null) {
	return showError([
		'template' => '404',
		'Title' => '404 Not Found',
		'RequestUri' => $_SERVER['REQUEST_URI'],
		'ServerName' => $_SERVER['SERVER_NAME'],
		'Message' => htmlspecialchars(
			$message ?? 'The requested resource was not found.',
			ENT_QUOTES,
			'UTF-8'
		),
		'Menu' =>
			$menu && user_access('access debugging program')
				? '<strong> Load file detail</strong><br />' . print_o($menu, '$menu')
				: ''
	]);
}

/**
 * Load module JS file
 *
 * @param string $requestFile
 * @param string $ext
 * @return string file content
 */
function loadJS($requestFile, $ext) {
	$cacheTime = defined('_DEV_MODE') && _DEV_MODE ? 0 : _CORE_CACHE_TIME; // $cacheTime = 3 * 24 * 60 * 60; // in minutes
	$dir = explode('/', dirname($requestFile));
	$module = end($dir);

	$allowedExt = [
		'js' => 'text/javascript; charset=utf-8',
		'css' => 'text/css; charset=utf-8',
		'png' => 'image/png',
		'gif' => 'image/gif',
		'jpg' => 'image/jpeg'
	];
	if (!isset($allowedExt[$ext])) {
		http_response_code(404);
		return '';
	}

	if (preg_match('/^(js|css)\//', $requestFile)) {
		// Core js/css
		$baseDir = _CORE_FOLDER . '/core';
		$fileName = $baseDir . '/' . $requestFile;
	} elseif (is_dir(_CORE_FOLDER . '/core/modules/' . $module)) {
		// Module is core module
		$baseDir = _CORE_FOLDER . '/core/modules/' . $module;
		$fileName = $baseDir . '/' . basename($requestFile);
	} else {
		// Module is user module
		$baseDir = _CORE_FOLDER . '/modules';
		$fileName = $baseDir . '/' . $requestFile;
	}

	$realBase = realpath($baseDir);
	$realFile = $realBase !== false ? realpath($fileName) : false;
	// echo '$fileName=' . $fileName;
	if (
		$realBase === false ||
		$realFile === false ||
		!is_file($realFile) ||
		!str_starts_with($realFile, $realBase . DIRECTORY_SEPARATOR)
	) {
		http_response_code(404);
		return '';
	}
	$fileName = $realFile;

	header('Content-Type: ' . $allowedExt[$ext]);
	sendSecurityHeaders($ext === 'css' ? 'text/css' : 'text/javascript');

	if ($cacheTime > 0) {
		header('Cache-Control: public, max-age=' . $cacheTime); // HTTP/1.1
		header(
			'Expires: ' . gmdate('D, d M Y H:i:s', time() + $cacheTime) . ' GMT'
		);
	} else {
		header('Pragma: no-cache'); // HTTP/1.0
		header('Cache-Control: no-cache, must-revalidate'); // HTTP/1.1
		header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
	}

	$fileTime = filemtime($fileName);
	$etag = '"' . md5($fileName . $fileTime . filesize($fileName)) . '"';
	header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $fileTime) . ' GMT');
	header('ETag: ' . $etag);

	// Send 304 when the browser copy is still current to save bandwidth
	$ifNoneMatch = $_SERVER['HTTP_IF_NONE_MATCH'] ?? '';
	$ifModifiedSince = isset($_SERVER['HTTP_IF_MODIFIED_SINCE'])
		? strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE'])
		: false;

	if (
		($ifNoneMatch !== '' && $ifNoneMatch === $etag) ||
		($ifNoneMatch === '' &&
			$ifModifiedSince !== false &&
			$ifModifiedSince >= $fileTime)
	) {
		http_response_code(304);
		return '';
	}

	readfile($fileName);

	return '';
}

/**
 * Get request string from first key of $_GET
 *
 * @return string
 */
function requestString() {
	$request = '';
	reset($_GET);

	$key = key($_GET);
	$value = $key != '' ? $_GET[$key] : '';

	reset($_GET);

	// debugMsg($_GET, '$_GET');
	// debugMsg('_URL = '._URL);

	if ($key && empty($value)) {
		$folder = isset($_SERVER['DOCUMENT_URI'])
			? dirname($_SERVER['DOCUMENT_URI'])
			: '';
		$request_string = $_SERVER['QUERY_STRING'];
		$pattern = '%^' . preg_quote(addslashes($folder)) . '%';

		// debugMsg('$folder = ['.$folder.']<br>$request_string1 = '.$request_string.'<br>reg = '.$pattern);

		$request_string = preg_replace($pattern, '', $request_string);

		// debugMsg('$request_string2 = ['.$request_string.']');

		$request_string = ltrim($request_string, '/');
		// if (preg_match('/^index.php/i', $request_string,$out)) $request_string = substr($request_string, 10);
		[$key] = explode('&', $request_string);
		$request = str_replace('%2F', '/', $key);
		if (substr($request, -1) == '=') {
			$request = substr($request, 0, -1);
		}

		// debugMsg('__FILE__ = '.__FILE__);
	}

	$request = trim($request, '/');
	// preg_replace('pattern', replacement, subject)
	// $request = preg_replace('/happy\/communeinfo\.com\//', '', $request);

	// debugMsg('$request = ['.$request.'] @'.date('Y-m-d H:i:s'));
	// debugMsg('<pre>'.print_r($_SERVER,1).'</pre>');

	// $_SERVER['SCRIPT_FILENAME']
	// $_SERVER['DOCUMENT_URI']
	return $request;
}

/**
 * Load all config file
 *
 * @param string $configFolder
 */
function initConfig($configFolder) {
	SgCore::loadConfig('conf.default.php', _CORE_FOLDER . '/core/assets/conf'); // load default config file
	SgCore::loadConfig('conf.core.json', $configFolder); // load core config file
	// echo "_CONFIG_FILE="._CONFIG_FILE.' configFolder='.$configFolder;
	SgCore::loadConfig(_CONFIG_FILE, $configFolder); // load web config file
	SgCore::loadConfig(_CONFIG_FILE, 'conf.local'); // load local config file
}

/**
 * Set auto loader file
 *
 * @param string $class
 */
function sg_autoloader(string $class) {
	// debugMsg('AUTOLOAD START => '.$class);
	if (empty($class)) {
		return false;
	}
	$class = trim($class, '\\');
	// debugMsg('AUTOLOAD BEGIN => '.$class);

	$debug = debug('autoload');
	$registerFileList = (array) R()->core?->autoLoader?->items ?? [];

	if (preg_match('/\\\\/', $class)) {
		$classList = explode('\\', $class);
		$class = end($classList);
	}

	// Load class from autoload config
	$lowerClass = strtolower($class);
	if (in_array($lowerClass, array_keys($registerFileList))) {
		load_lib($registerFileList[$lowerClass]);
		if ($debug) {
			debugMsg(
				'AUTOLOAD '
					. $class
					. ' from register list of <b style="color: green">'
					. $registerFileList[$lowerClass]
					. '</b>'
			);
		}
		return;
	}

	// Load class from import
	$pieces = preg_split('/(?=[A-Z])/', $class, -1, PREG_SPLIT_NO_EMPTY);
	$endName = strToLower(end($pieces));

	switch ($endName) {
		case 'model':
			array_pop($pieces);
			$importFile = 'model:' . implode('.', $pieces) . '.php';
			break;
		case 'widget':
			array_pop($pieces);
			$importFile = 'widget:' . implode('.', $pieces) . '.php';
			break;
		default:
			$importFile = implode('.', $pieces) . '.php';
	}
	// $importFile = $importFile ? strtolower($importFile) : null;
	$import = $importFile ? strtolower($importFile) : null;

	if ($debug) {
		debugMsg(
			'AUTOLOAD '
				. $class
				. ' '
				. ($importFile
					? 'from <b style="color: green">import("'
						. strtolower($importFile)
						. '")</b>'
					: 'not load.')
		);
	}

	if ($import) {
		import($import);
	}
}

/**
 * Set & get config value
 *
 * @param mixed $key
 * @param mixed $new_value
 * @param string $action
 * @return mixed
 */
function cfg($key = null, $new_value = null, $action = null) {
	static $cfg = [];
	// Set config with array
	if (is_array($key)) {
		$cfg = array_merge($cfg, $key);
		ksort($cfg);
	} elseif (isset($key) && isset($new_value)) {
		$cfg[$key] = $new_value;
		ksort($cfg);
	}

	// Remove config name and value
	if ($action == 'delete' && array_key_exists($key, $cfg)) {
		unset($cfg[$key]);
	}

	// Return value of key
	if (isset($key) && is_string($key)) {
		$ret = array_key_exists($key, $cfg) ? $cfg[$key] : null;
		if (is_string($ret) && substr(trim($ret), 0, 1) == '{') {
			$ret = json_decode($ret);
		}
	} else {
		$ret = $cfg;
	}

	if (is_array($ret)) {
		reset($ret);
	}
	return $ret;
}

/**
 * Send security headers
 *
 * @param string $type Content type of the response
 */
function sendSecurityHeaders($type = 'text/html') {
	header('X-Content-Type-Options: nosniff');
	header('Referrer-Policy: strict-origin-when-cross-origin');
	header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

	$isHtml = str_contains($type, 'text/html');
	if ($isHtml) {
		header('X-Frame-Options: SAMEORIGIN');
		// Report-only: the app uses inline scripts/eval, so enforce after auditing.
		header(
			"Content-Security-Policy-Report-Only: default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https://fonts.googleapis.com https://maps.googleapis.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://fonts.gstatic.com; img-src 'self' data: blob: https:; font-src 'self' data: https://fonts.gstatic.com; connect-src 'self' https: wss:; frame-src 'self' https:; object-src 'none'; base-uri 'self'; form-action 'self'"
		);
	}

	$isHttps =
		(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
		($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ||
		($_SERVER['SERVER_PORT'] ?? '') == 443;
	if ($isHttps) {
		header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
	}
}

/**
 * send header
 *
 * @param string $type eg. text/html, text/css, text/xml,
 */
function sendHeader($type = 'text/html') {
	header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
	header('Date: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
	header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
	header('Cache-Control: no-cache, must-revalidate'); // HTTP/1.1
	header('Pragma: no-cache'); // HTTP/1.0
	header('Content-Type: ' . $type . '; charset=' . cfg('client.characterset'));
	sendSecurityHeaders($type);
	cfg('Content-Type', $type);
}

/**
 * Store debug message and display in div class="debug" of page
 *
 * @param mixed $message Information to show in debug
 * 		"clear" : Clear all value
 * 		string  : Show string value
 * 		array   : Show array value
 * 		object  : Show object value
 * @param string $varname Show as name of array or object
 * @return string
 */
function debugMsg($message = null, $varname = null): string {
	static $debugMsg = '';
	if ($message === 'clear') {
		return $debugMsg = '';
	}

	$callerFrom = debug_backtrace();

	// No need to check "access debugging program" because will check in index.tpl.php

	if (isset($message)) {
		if (in_array('DebugMsg', get_declared_classes())) {
			$debugMsgObject = new DebugMsg($message, $varname, $callerFrom);
			$message = $debugMsgObject->build();
		} else {
			$message =
				'<div class="debug-msg">'
				. htmlspecialchars(print_r($message, true), ENT_QUOTES, 'UTF-8')
				. '</div>';
		}

		$debugMsg .= $message;

		return $message;
	}

	return $debugMsg;
}

/**
 * Show Error Message
 *
 * @param array $message
 * @return string
 */
function showError($message = []) {
	ini_set('display_errors', 'off');
	$isDebug =
		(function_exists('i') && i()->uid == 1) ||
		(function_exists('user_access') && user_access('access debugging program'));
	$debugMsg = $isDebug ? debugMsg() : '';

	$allowedTemplates = ['404', 'error', 'fatal', 'access_denied', 'rate_limit'];
	$templateFile = isset($message['template'])
		? $message['template']
		: (_AJAX
			? 'error'
			: 'fatal');
	if (!in_array($templateFile, $allowedTemplates, true)) {
		$templateFile = 'fatal';
	}
	$content = file_get_contents(
		__DIR__ . '/assets/template/' . $templateFile . '.html'
	);

	$var = array_replace_recursive(
		[
			'Title' => 'Oops! An Error Occurred',
			'Version' => $isDebug ? '@PHP Version ' . phpversion() : '',
			'Url' => _DOMAIN . ($_SERVER['REQUEST_URI'] ?? ''),
			'ServerName' => $_SERVER['SERVER_NAME'] ?? '',
			'Message' => '',
			'DebugMessage' => $isDebug && $debugMsg ? $debugMsg : ''
		],
		(array) $message
	);
	unset($var['template']);

	// Url/ServerName come from the request and are reflected in templates;
	// escape them so a crafted URL cannot inject markup into the error page.
	foreach (['Url', 'ServerName', 'RequestUri'] as $key) {
		if (isset($var[$key])) {
			$var[$key] = htmlspecialchars((string) $var[$key], ENT_QUOTES, 'UTF-8');
		}
	}

	// Replace {{ .Name }} with variable
	$content = preg_replace_callback(
		'/\{\{\s*\.([\w]*)\s*\}\}/s',
		function ($m) use ($var) {
			return isset($var[$m[1]]) ? $var[$m[1]] : $m[0];
		},
		$content
	);

	return $content;
}

/**
 * Custom error handler
 *
 * @param integer $code
 * @param string $description
 * @param string $file
 * @param int $line
 * @return boolean
 */
function sgErrorHandler($code, $description, $file = null, $line = null) {
	static $count = 0;

	$displayErrors = strtolower(ini_get('display_errors'));
	$isDebug =
		(function_exists('i') && isset(i()->ok) && i()->uid == 1) ||
		(function_exists('user_access') && user_access('access debugging program'));

	if ($displayErrors === 'off') {
		return false;
	} elseif (!(error_reporting() & $code)) {
		// This error code is not included in error_reporting.
		return false;
	} elseif (sgIsFatalError($code)) {
		// On fatal error
		// Memory safety guard: if we are already critically low on memory (e.g. the
		// original error was a memory exhaustion), do NOT attempt the heavy reporting
		// work (backtrace, log send, HTML render) because it will only fail again with
		// another "Allowed memory size ... exhausted" error and mask the real cause.
		// $memoryLimit = intval(ini_get('memory_limit'));
		// if ($memoryLimit > 0) {
		// 	$memoryUsed = memory_get_usage(true);
		// 	if ($memoryUsed >= $memoryLimit * 0.9) {
		// 		$clean = preg_replace('/^(Uncaught Exception\: |Uncaught Error: )/i', '', $description);
		// 		$clean = preg_match('/(.*)( in )/', $clean, $out) ? $out[1] : $clean;
		// 		$clean = trim($clean);
		// 		if (empty($clean)) $clean = 'Fatal Error';
		// 		die(
		// 			showError([
		// 				'Title' => $clean.' [code = '.$code.']',
		// 				'Message' => 'Memory limit ('.$memoryLimit. ' | '.$memoryUsed . ' | '.round($memoryUsed / (1024 * 1024), 2).'MB) was exhausted. '
		// 					. 'The error handler could not build a full report because the process '
		// 					. 'is critically low on memory.<br /><br />'
		// 					. 'Error at line <b>'.$line.'</b> of <b>'.$file.'</b>',
		// 			])
		// 		);
		// 	}
		// }

		$reportFileName = $file;
		if (!$isDebug) {
			$reportFileName = basename($file);
			$reportFileName = preg_replace('/^class\.|func\./', '', $reportFileName);
			$reportFileName = preg_replace('/\.php$/', '', $reportFileName);
		}

		$errorType = 'Fatal Error';
		$isDbError = preg_match(
			'/DbException|Update data to database was error/',
			$description
		);
		$description = preg_replace(
			'/^(Uncaught Exception\: |Uncaught Error: )/i',
			'',
			$description
		);

		if (preg_match('/^(\[(\w.*)\])/', $description, $out)) {
			$errorType = $out[2];
			$description = str_replace($out[1], '', $description);
		}

		$escapedDescription = htmlspecialchars($description, ENT_QUOTES, 'UTF-8');
		$fullDescription =
			'<ul><li>'
			. implode('</li><li>', explode("\n", $escapedDescription))
			. '</li></ul>';
		$errorDescription = explode(
			"\n",
			str_replace('\\', '\\\\', $escapedDescription)
		);

		if (count($errorDescription) === 1) {
			$errorDescription[0] .=
				' in '
				. htmlspecialchars((string) $file, ENT_QUOTES, 'UTF-8')
				. ':'
				. (int) $line;
			foreach (debug_backtrace() as $key => $value) {
				if (isset($value['file'])) {
					$errorDescription[] =
						htmlspecialchars($value['file'], ENT_QUOTES, 'UTF-8')
						. ' @line '
						. (int) $value['line']
						. (isset($value['function'])
							? ' in '
								. htmlspecialchars($value['function'], ENT_QUOTES, 'UTF-8')
								. '()'
							: '');
					continue;
				}
				if (isset($value['function'])) {
					$errorDescription[] =
						'function '
						. htmlspecialchars($value['function'], ENT_QUOTES, 'UTF-8')
						. '()';
				}
			}
		}

		if ($isDebug && $isDbError) {
			$dbErrorMessage =
				'<pre style="white-space: pre-wrap; font-size: 80%;">'
				. R('query')
				. '</pre>';
			$errorDescription[] = $dbErrorMessage;
			$fullDescription .= $dbErrorMessage;
		}

		sgSendLog([
			'file' => $file,
			'line' => $line,
			'type' => $errorType,
			'user' => function_exists('i') ? i()->uid : null,
			'name' => function_exists('i') ? i()->name : null,
			'description' => $errorDescription
		]);

		if ($isDbError) {
			$cleanDescription = 'เกิดความผิดพลาดในการดำเนินการกับฐานข้อมูล';
		} else {
			// Remove "Uncaught Exception: +" prefix if present
			$cleanDescription = preg_replace(
				'/^(Uncaught Exception\: |Uncaught Error: )/',
				'',
				$description
			);

			// Extract short description (everything before " in ")
			$cleanDescription = preg_match('/(.*)( in )/', $cleanDescription, $out)
				? $out[1]
				: '';

			// If first charactoe is + then force show that error message
			if (substr($cleanDescription, 0, 1) === '+') {
				$cleanDescription = htmlspecialchars(
					substr($cleanDescription, 1),
					ENT_QUOTES,
					'UTF-8'
				);
			} else {
				$cleanDescription = 'Oops! An Error Occurred';
			}
			$cleanDescription .= ' [code = ' . $code . ']';
		}

		$memoryLimit = intval(ini_get('memory_limit'));
		$memoryUsed = memory_get_usage(true);

		die(
			showError([
				'Title' => $cleanDescription,
				'Message' => $isDebug
					? 'There is error in <b>'
						. htmlspecialchars((string) $reportFileName, ENT_QUOTES, 'UTF-8')
						. '</b> '
						. ' at line <b>'
						. (int) $line
						. '</b>.<br>'
						. 'Memory used '
						. round($memoryUsed / (1024 * 1024), 2)
						. '/'
						. $memoryLimit
						. 'MB.'
						. $fullDescription
					: ''
			])
		);
	} elseif ($isDebug) {
		// Do not throw an Exception for deprecation warnings as new or unexpected
		// deprecations would break the application.
		$errorDescription = [];
		foreach (debug_backtrace() as $key => $value) {
			if (isset($value['file'])) {
				$errorDescription[] =
					htmlspecialchars($value['file'], ENT_QUOTES, 'UTF-8')
					. ' @line '
					. (int) $value['line']
					. (isset($value['function'])
						? ' in '
							. htmlspecialchars($value['function'], ENT_QUOTES, 'UTF-8')
							. '()'
						: '');
				continue;
			}
			if (isset($value['function'])) {
				$errorDescription[] =
					'function '
					. htmlspecialchars($value['function'], ENT_QUOTES, 'UTF-8')
					. '()';
			}
		}
		cfg(
			'web.message',
			cfg('web.message')
				. '<div class="debug-msg"><div><b>'
				. htmlspecialchars(getErrorTypeName($code), ENT_QUOTES, 'UTF-8')
				. ':</b> '
				. htmlspecialchars($description, ENT_QUOTES, 'UTF-8')
				. ' in '
				. htmlspecialchars((string) $file, ENT_QUOTES, 'UTF-8')
				. ' on line <b>'
				. (int) $line
				. '</b></div>'
				. '<span class="widget-button -link sg-expand" data-rel="next"><i class="icon -material">expand_more</i></span>'
				. '<ul class="-hidden"><li>'
				. implode('</li><li>', $errorDescription)
				. '</ul>'
				. '</div>'
		);

		return false;
	}

	return false;
}

/**
 * Function to convert error codes to string names
 *
 * @param Int $code
 * @return string
 */
function getErrorTypeName($code) {
	$constants = get_defined_constants(true)['Core'];
	foreach ($constants as $name => $value) {
		if (str_starts_with($name, 'E_') && $value === $code) {
			return $name;
		}
	}
	return 'Unknown Error Type';
}

/**
 * Function to send error to service site
 *
 * @param array $data
 */
function sgSendLog($data = []) {
	$forceSend = \Request::all('forceSend');
	$sendLogToUrl = cfg('error')->sendLog->toUrl;
	$domainNotSendLog = (array) cfg('error')->sendLog->domainNotSend;
	if (empty($sendLogToUrl)) {
		return;
	}

	$data = array_replace_recursive(
		[
			'url' => _DOMAIN . $_SERVER['REQUEST_URI'],
			'referer' => $_SERVER['HTTP_REFERER'],
			'agent' => $_SERVER['HTTP_USER_AGENT'],
			'date' => date('Y-m-d H:i:s'),
			'user' => function_exists('i') ? i()->uid ?? null : null,
			'name' => function_exists('i') ? i()->name ?? null : null,
			'type' => null,
			'file' => null,
			'line' => null,
			'sendRequest' => true,
			'description' => null,
			'data' => (object) [
				'get' => (object) Request::get(),
				'post' => (object) Request::post()
			]
		],
		(array) $data
	);

	if (isset($data['data']->post->register)) {
		unset(
			$data['data']->post->register['password'],
			$data['data']->post->register['repassword'],
			$data['data']->post->register['verify']
		);
	}

	if (
		$data['description'] &&
		(is_object($data['description']) || is_array($data['description']))
	) {
		$data['description'] = json_encode(
			$data['description'],
			JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
		);
	}

	if ($data['sendRequest']) {
		$data['data'] = json_encode(
			$data['data'],
			JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
		);
	} else {
		unset($data['data']);
	}

	if ($forceSend || !in_array(_DOMAIN_SHORT, $domainNotSendLog)) {
		try {
			ApiModel::send(
				url: $sendLogToUrl,
				method: 'POST',
				postFields: $data,
				result: 'json',
				debug: false,
				followLocation: false
			);
		} catch (\Throwable $exception) {
			// Logging must never break the error page itself
		}
	}
}

/**
 * Function check error to is fatal error
 *
 * @param int $code
 * @return boolean
 */
function sgIsFatalError($code) {
	return in_array($code, [
		E_PARSE,
		E_ERROR,
		E_CORE_ERROR,
		E_COMPILE_ERROR,
		E_USER_ERROR
	]);
}

/**
 * Function to run when progrom is done
 */
function sgShutdown() {
	$error = error_get_last();
	if (sgIsFatalError($error['type'])) {
		sgErrorHandler(
			$error['type'],
			$error['message'],
			$error['file'],
			$error['line']
		);
	}
}
?>
