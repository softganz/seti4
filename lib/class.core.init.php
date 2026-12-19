<?php
/**
 * Core     :: Init Web
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2023-08-01
 * Modified :: 2026-12-05
 * Version  :: 47
 */

global $R;

global $request;

$domainName = '';

if ($_SERVER['HTTP_HOST']) {
	$domainName = $_SERVER['HTTP_HOST'];
} elseif ($_SERVER['SERVER_NAME']) {
	$domainName = $_SERVER['SERVER_NAME'];
}

if (isset($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
	$schema = $_SERVER['HTTP_X_FORWARDED_PROTO'];
} else {
	$schema = isset($_SERVER['REQUEST_SCHEME'])
		? $_SERVER['REQUEST_SCHEME']
		: 'http';
}

if (!cfg('domain')) {
	cfg('domain', $schema . '://' . $domainName);
}
if (!cfg('domain.short')) {
	cfg('domain.short', $domainName);
}
//if (!cfg('cookie.domain')) cfg('cookie.domain', $_SERVER['SERVER_NAME']);

unset($domainName, $schema); // clear unused variable

cfg(
	'folder.abs',
	dirname(
		isset($_SERVER['PATH_TRANSLATED'])
			? $_SERVER['PATH_TRANSLATED']
			: $_SERVER['SCRIPT_FILENAME']
	) . '/'
);
cfg(
	'url',
	in_array(dirname($_SERVER['PHP_SELF']), ['/', '\\'])
		? '/'
		: dirname($_SERVER['PHP_SELF']) . '/'
);

define('_DOMAIN', cfg('domain'));
define('_DOMAIN_SHORT', cfg('domain.short'));
define('_ON_LOCAL', cfg('domain.short') == 'localhost');
define('_ON_HOST', cfg('domain.short') != 'localhost');
define('_URL', cfg('url'));
define('_url', cfg('url'));

$protocol = 'http';

if (
	(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
	(isset($_SERVER['HTTP_X_FORWARDED_PROTO']) &&
		$_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
	(!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
) {
	$protocol = 'https';
}
define('_PROTOCOL', $protocol);

// Extract template from request url using url format (template)/module/path
if (preg_match('/^\((.*)\)\/(.*)/', $request, $out)) {
	$request = $out[2];
	cfg('template', $out[1]);
}

$R = new R();

R('request', $request);
R(
	'configFolder',
	isset($_GET['setting:conf']) ? $_GET['setting:conf'] : 'conf.d'
);

$includeFileList = [
	'lib/lib.define.php',
	'lib/lib.base.php',
	'lib/lib.function.php',
	'lib/lib.sg.php',
	'lib/class.common.php',
	'lib/class.module.php',
	'interface/interface.db.engine.php',
	'lib/class.db.php',
	'lib/class.mydb.php',
	'lib/class.view.php',
	'lib/class.sg.php',
	'lib/class.poison.php',
	'model/model.base.php',
	'model/model.basic.php',
	'model/model.user.php',
	'model/model.counter.php',
	'widget/widget.systems.php'
	// Extend Library
	// 'lib/lib.corefunction.v'.cfg('core.version.major').'.php',
];

foreach ($includeFileList as $file) {
	load_lib($file);
}

// Global alias for \DB, skip if a global DB class already exists
if (!class_exists('DB', false)) {
	class_alias(Softganz\DB::class, 'DB');
}

// Load core config
R(
	'core',
	json_decode(
		FileModel::getJsonFile(_CORE_FOLDER . '/core/assets/conf/conf.core.json')
	)
);

SgCore::processSetting($R);

$httpDomain = str_ireplace('www.', '', parse_url(cfg('domain'), PHP_URL_HOST));
$httpReferer = isset($_SERVER['HTTP_REFERER'])
	? str_ireplace('www.', '', parse_url($_SERVER['HTTP_REFERER'], PHP_URL_HOST))
	: '';

//debugMsg('<br />HTTP_USER_AGENT='.$_SERVER['HTTP_USER_AGENT']);

//debugMsg(cfg('domain'));
//debugMsg('0='.$_SERVER['HTTP_X_REQUESTED_WITH'].' 1='.$httpDomain.' 2='.$httpReferer);

$appFormat = '/(Softganz)\/(.*)\s*+\(([a-zA-Z0-9; ].*)\)/i';
$userAgent = isset($_SERVER['HTTP_USER_AGENT'])
	? $_SERVER['HTTP_USER_AGENT']
	: '';

//$appFormat = '/(Softganz)\/(.*)\s*+\((.*)\;\s*+(.*)\)/i';
// $userAgent = 'Softganz/0.1.13 (App; Android)';
// $userAgent =
// 	'Mozilla/5.0 (Linux; Android 9; AMN-LX2 Build/HUAWEIAMN-LX2; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/85.0.4183.127 Mobile Safari/537.36 Softganz/0.1.03 (OTOU; Android)';

if (isset(R('setting')->app)) {
	$userAgent =
		'Mozilla/5.0 (Linux; Android 9; Nokia 6.1 Plus Build/PPR1.180610.011; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/75.0.3770.101 Mobile Safari/537.36 '
		. (isset(R('setting')->app->dev) ? R('setting')->app->dev : 'Unknown')
		. '/'
		. (isset(R('setting')->app->ver) ? R('setting')->app->ver : 'Unknown')
		. ' ('
		. (isset(R('setting')->app->type) ? R('setting')->app->type : 'Unknown')
		. '; '
		. (isset(R('setting')->app->OS) ? R('setting')->app->OS : 'Unknown')
		. '; '
		. (isset(R('setting')->app->theme) ? R('setting')->app->theme . ';' : '')
		. ')';
}
// if (R('setting')->app) {
// 	$userAgent =
// 		'Mozilla/5.0 (Linux; Android 9; Nokia 6.1 Plus Build/PPR1.180610.011; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/75.0.3770.101 Mobile Safari/537.36 Softganz/0.1.13 (Web;Android)';
// }

// debugMsg('$userAgent = '.$userAgent);

$callFromApp = preg_match($appFormat, $userAgent, $out);
if ($callFromApp) {
	//debugMsg('Call from '.($callFromApp ? 'APP' : 'WEB'));
	//debugMsg($_SERVER['HTTP_USER_AGENT']);
	// debugMsg($out,'$out');
	$appAgent = (object) [
		'dev' => trim($out[1]),
		'ver' => trim($out[2]),
		'type' => '',
		'OS' => '',
		'theme' => ''
	];
	$appType = preg_split('/\;/', $out[3]);
	$appAgent->type = trim($appType[0]);
	$appAgent->OS = trim($appType[1]);
	if (isset($appType[2])) {
		$appAgent->theme = trim($appType[2]);
	}
	R('appAgent', $appAgent);

	if (R('appAgent')->dev == 'Softganz') {
		[$appVer, $appSubVer] = explode('.', R('appAgent')->ver);
		$pageClass =
			'-softganz-app -os-'
			. strtolower(R('appAgent')->OS)
			. ' -app-ver-'
			. $appVer
			. '-'
			. $appSubVer
			. (R('appAgent')->theme ? ' -app-theme-' . R('appAgent')->theme : '');
		page_class($pageClass);
	}
}

if (isset($_GET['setting:'])) {
	print_o(R('setting'), 'R(\'setting\')', 1);
	if (!empty(R('options'))) {
		print_o(R('options'), 'R(\'options\')', 1);
	}
	if (R('appAgent')) {
		print_o(R('appAgent'), 'R(appAgent)', 1);
	}
	die();
}

if (isset(R('appAgent')->theme) && R('appAgent')->theme) {
	R('colorScheme', R('appAgent')->theme);
} else {
	R(
		'colorScheme',
		isset($_COOKIE['color-scheme']) ? $_COOKIE['color-scheme'] : null
	);
}
if (R('colorScheme') === 'dark') {
	page_class('theme-dark');
}

/*
die;

$ret .= 'HTTP_X_REQUESTED_WITH = '.$_SERVER['HTTP_X_REQUESTED_WITH'].'<br />';
//$ret .= print_o($_SERVER,'$_SERVER');

if ($callFromApp) page_class('-app'));
$ret .= page_class();
*/

define('_HOST', $httpDomain);
define('_REFERER', $httpReferer);
define('_CALL_FROM_APP', $callFromApp ? R('appAgent')->type : false);
define(
	'_AJAX',
	(isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
		$_SERVER['HTTP_X_REQUESTED_WITH'] == 'XMLHttpRequest' &&
		$httpDomain == $httpReferer) ||
		preg_match('/^ajax\//i', $request) ||
		isset($_GET['ajax'])
);
define('_HTML', isset($_REQUEST['html']));
define('_API', isset($_REQUEST['api']));

// die(_AJAX?'AJAX Call':'Normal call');
// echo (_AJAX?'AJAX Call':'Normal call').'<br />';
// debugMsg('HTTP_X_REQUESTED_WITH = '.$_SERVER['HTTP_X_REQUESTED_WITH'].' , domain = '.cfg('domain').' , httpDomain = '.$httpDomain.' , httpReferer = '.$httpReferer.' , SERVER_NAME = '.$_SERVER['SERVER_NAME']);

q(R('request'));

R('timer', new Timer());

// Clear module folder don't exists
// $old_error = error_reporting(0);
$_module_folder = [];

foreach (explode(PATH_SEPARATOR, ini_get('include_path')) as $_folder) {
	if (!is_dir($_folder . '/modules')) {
		continue;
	}
	if (is_dir($_folder . '/modules')) {
		$_module_folder[] = $_folder . '/modules';
	}
	if (is_dir($_folder . '/modules/apps')) {
		$_module_folder[] = $_folder . '/modules/apps';
	}
}
// error_reporting($old_error);

cfg('module.folder', $_module_folder);
unset($_module_folder, $_folder); // clear unused variable

// Load configuration file
if (R('core')) {
	foreach (R('core') as $key => $value) {
		cfg($key, $value);
	}
}
initConfig(R('configFolder'));

// Load DB engine by scheme of cfg('db'), mysql:// = MariaDB, progress:// = ProgressDB
$dbScheme = strtolower((string) parse_url((string) cfg('db'), PHP_URL_SCHEME));
load_lib(
	$dbScheme === 'progress'
		? 'lib/class.db.engine.progress.php'
		: 'lib/class.db.engine.mariadb.php'
);

error_reporting(cfg('error_reporting'));

//echo 'error after load config '.error_reporting().' : '.decbin(error_reporting()).'<br />';

// Create new mydb database constant, If cannot connect DB class will throw exception
$dbArgs = [
	'connection' => [
		'uri' => cfg('db'),
		'characterSetName' => cfg('db.character_set_name')
	]
];
try {
	R('DB')->connection = new \DB($dbArgs);
} catch (Exception $exception) {
	throw new Exception(
		'[Database Connection]' . $exception->getMessage(),
		_HTTP_ERROR_SERVICE_UNAVAILABLE
	);
}

// <strong>อุ๊บ!!! เว็บไซท์ของเราให้บริการไม่ทันเสียแล้ว</strong><br /><br />ขออภัยด้วยนะคะ มีความเป็นไปได้สูงว่าเครื่องเซิร์ฟเวอร์กำลังทำงานหนักจนไม่สามารถให้บริการได้ทัน เว็บไซท์จึงหยุดการบริการชั่วคราว อีกสักครู่ขอให้ท่านแวะมาดูใหม่นะคะ

// // Retry the connection once if the first attempt is slow
// if (
// 	R('DB')->connection->connectionTime() > cfg('system')->maxDbConnectionTime
// ) {
// 	R('DB')->connection = new \DB($dbArgs);
// 	if (
// 		R('DB')->connection->connectionTime() > cfg('system')->maxDbConnectionTime
// 	) {
// 		throw new Exception(
// 			'+ฐานข้อมูลยังไม่สามารถรองรับการใช้งานหนักได้',
// 			_HTTP_ERROR_SERVICE_UNAVAILABLE
// 		);
// 	}
// }

// If connect database error, end process
try {
	R('myDb', new MyDb(cfg('db')));

	// Get mysql version from string eg "mysqlnd 8.2.19"
	R(
		'mysql',
		(object) [
			'clientInfo' => mysqli_get_client_info(),
			'version' => preg_filter(
				'/^\w*\s([\d\.].*)$/i',
				'$1',
				mysqli_get_client_info()
			),
			'verionCode' => intval(
				preg_filter('/^\w*\s([\d])[\.\d]*/i', '$1', mysqli_get_client_info())
			)
		]
	);
} catch (Exception $exception) {
	throw new Exception(
		'[Database Connection]' . $exception->getMessage(),
		$exception->getCode()
	);
}

R('DB')->version = \DB::select('SELECT VERSION() `version` LIMIT 1')->version;

// Load config variable from table
try {
	SgCore::loadConfig(cfg_db());
} catch (Exception $exception) {
	// die(showError(['Title' => 'Oops! An Configuration Error Occurred']));
}

// Ban request from IP and hostname
if (banRequest(getenv('REMOTE_ADDR'), gethostbyaddr(getenv('REMOTE_ADDR')))) {
	http_response_code(_HTTP_ERROR_NOT_FOUND);
	die('Sorry!!!! You were banned.');
}

// Return robot text
if ($request == 'robots.txt') {
	die(cfg('robots.txt'));
}

// Clear user_access
user_access('reset');

// DEFINE from config
define('_DATE_FORMAT', cfg('dateformat'));
define('_img', cfg('img'));

// Redirect website to other site if set redirect and not admin page
if (
	cfg('site.redirection') != '' &&
	cfg('site.redirection') != cfg('domain') . $_SERVER['REQUEST_URI'] &&
	!in_array(q(0), ['admin', 'signout'])
) {
	header('Location: ' . cfg('site.redirection') . '/' . q());
	echo 'Site rediection to <a href="'
		. cfg('site.redirection')
		. '/'
		. q()
		. '">'
		. cfg('site.redirection')
		. '/'
		. q()
		. '</a>';
	flush();
	die();
}

// Return theme.css store in config theme.(theme.name).css
if (basename($request) === 'theme.css') {
	sendheader('text/css');
	echo '/* Load theme : theme.' . cfg('theme.name') . '.css */' . _NL;
	die(cfg('theme.' . cfg('theme.name') . '.css'));
}

cfg(
	'url.abs',
	preg_match('/^http\:/', cfg('url'))
		? cfg('url')
		: '//' . $_SERVER['SERVER_NAME'] . cfg('url')
);
if (!cfg('upload.folder')) {
	cfg('upload.folder', cfg('folder.abs') . cfg('upload') . '/');
}
if (!cfg('upload.url')) {
	cfg('upload.url', cfg('url') . cfg('upload') . '/');
}

// Set language
SgCore::setLang();

// set the cache expire to 1 minutes
// session_cache_expire(1);
// echo session_cache_expire();

// ini_set('session.gc_probability', '1');
// ini_set('session.gc_divisor', '10'); // 1 หาร 1 = 100% โอกาสทำงานเต็มที่

// // ลองตั้งค่าให้ session หมดอายุเร็วขึ้น เช่น 10 วินาที เพื่อทดสอบลบข้อมูลเก่า
// ini_set('session.gc_maxlifetime', '10');

// Start session handler register using database
// Session use database
try {
	session_set_save_handler(new Session(), true);
	session_start();
} catch (Exception $exception) {
}

// Check request rate limit and die if over limit 60 requests per 60 seconds
rateLimit(
	cfg('system')->rateAccessLimit->maxAccessTimes,
	cfg('system')->rateAccessLimit->waitSeconds
);

// Set JS Min file, ?jsMin=no/yes/clear

// Set develope mode
setDevMode();

/**
 * Process normal and AJAX request
 *
 * do not call debug() before here , It posible mistake roles from table
 */

// Check user login state or new sign in from database
// It'll error on install
try {
	R('user', UserModel::checkLogin());
	if (isset(R('user')->signInResult) && R('user')->signInResult) {
		sendHeader('application/json');
		http_response_code(R('user')->ok ? _HTTP_OK : _HTTP_ERROR_UNAUTHORIZED);
		die(\SG\json_encode(R('user')));
	} elseif (
		isset(R('user')->signInErrorMessage) &&
		R('user')->signInErrorMessage
	) {
		R('message')->signInErrorInSignForm = R('user')->signInErrorMessage;
	}

	if (is_object(R('user'))) {
		R('user')->admin = is_admin();
	}
} catch (Exception $exception) {
}

// Check site status
if (cfg('web.status') == 0 && !R('user')->admin) {
	die(R::view('site.maintenance'));
}

// Set header for AJAX request
if (_AJAX) {
	header('Content-Type: text/html; charset=' . cfg('client.characterset'));
	header('Cache-Control: no-cache, must-revalidate'); // HTTP/1.1
	header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
}

// Hit counter and store counter/online
$logCounter =
	cfg('system')->logCounter &&
	!isset($_REQUEST['logCounter']) &&
	\DB::tableExists('%counter_log%');
if ($logCounter) {
	CounterModel::hit();
}
R('counter', cfg('counter'));

set_theme();

cfg('core.message', core_version_check());

// Initialize web from all php files in folder init at web config root folder
foreach (glob(R('configFolder') . '/init/*.php') ?: [] as $initFile) {
	if (is_file($initFile)) {
		include_once $initFile;
	}
}

// End of core init process

?>
