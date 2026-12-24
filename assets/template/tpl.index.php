<!DOCTYPE html>
<html lang="th">
<head>
<?php if (cfg('web.init')) {
	ob_start();
	eval('?>' . cfg('web.init'));
	echo ob_get_clean() . _NL;
} ?>
<meta charset="<?php echo cfg('client.characterset'); ?>">
<title>{{ .Title }}</title>
<meta name="generator" content="www.softganz.com">
<meta name="formatter" content="Little Bear by SoftGanz Group">
<meta name="author" content="<?php echo cfg('web.title'); ?>">
<meta name="viewport" content="viewport-fit=cover, width=device-width, initial-scale=<?php echo cfg(
	'system'
)->initialScale; ?>, minimum-scale=<?php echo cfg('system')
	->minimumScale; ?>, maximum-scale=<?php echo cfg('system')
	->maximumScale; ?>, user-scalable=yes">
<meta name="format-detection" content="telephone=no">
<meta name="msapplication-tap-highlight" content="no">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black">
<meta http-equiv="X-UA-Compatible" content="IE=edge">

<?php if (cfg('head.include.first')) {
	echo implode(_NL, head());
} ?>

<?php if (cfg('favicon')) {
	echo cfg('favicon');
} ?>
<script type="text/javascript">
	let ENV = {
		runOnHost: <?php echo cfg('server') ? 'true' : 'false'; ?>,
		cleanUrl: <?php echo cfg('clean_url') ? 'true' : 'false'; ?>,
		rootUrl: "<?php echo _URL; ?>",
		googleMapKeyApi: <?php echo cfg('gmapkey')
  	? '"' . cfg('gmapkey') . '"'
  	: 'null'; ?>,
	}
	let url = ENV.rootUrl;
	let googleMapKeyApi = ENV.googleMapKeyApi;
</script>
<link rel="stylesheet" type="text/css" href="<?php echo cfg('theme.stylesheet')
	. cfg('theme.stylesheet.para'); ?>">
<?php
if (file_exists(cfg('theme.absfolder') . '/style.inc.css')) {
	echo '<link rel="stylesheet" type="text/css" href="'
		. cfg('theme')
		. 'style.inc.css">'
		. _NL;
}
if (is_home() && file_exists(cfg('theme.absfolder') . '/home.css')) {
	echo '<link rel="stylesheet" type="text/css" href="'
		. cfg('theme')
		. 'home.css">'
		. _NL;
}
if (cfg('theme.' . cfg('theme.name') . '.css')) {
	echo '<link rel="stylesheet" type="text/css" href="'
		. cfg('theme')
		. 'theme.css">'
		. _NL;
}
if (isset($_REQUEST['bw']) && $_REQUEST['bw'] == '0') {
	//
} elseif (cfg('theme.backandwhite')) {
	echo '<link rel="stylesheet" type="text/css" href="https://softganz.com/themes/bw/bw.css">'
		. _NL;
}
?>
<script src="<?php echo Url::js(
	'js/jquery'
		. (cfg('jquery.version') ? '-' . cfg('jquery.version') : '')
		. '.js'
); ?>"></script>
<script src="<?php echo Url::js('js/jquery.ui.datepicker.js'); ?>"></script>
<script src="<?php echo Url::js('js/jquery.colorbox.js'); ?>"></script>
<script src="<?php echo Url::js('js/jquery.jeditable.js'); ?>"></script>
<script src="<?php echo Url::js('js/jquery.form.js'); ?>"></script>
<script src="<?php echo Url::js('js/jquery.confirm.js'); ?>"></script>
<!-- <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.0/jquery-confirm.min.css"> -->
<!-- <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-confirm/3.3.0/jquery-confirm.min.js"></script> -->

<!--
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://npmcdn.com/flatpickr/dist/l10n/th.js"></script>
-->

<script src="<?php echo Url::js(
	'js/library'
		. (cfg('library.version') ? '-' . cfg('library.version') : '')
		. (_DEV_MODE ? '.js' : '.min.js'),
	cfg('theme.stylesheet.para')
); ?>"></script>
<script src="<?php echo Url::js(
	_DEV_MODE ? 'js/sgui.js' : 'js/sgui.min.js',
	cfg('theme.stylesheet.para')
); ?>"></script>

<?php if (!cfg('head.include.first')) {
	echo implode(_NL, head());
} ?>
<?php if (cfg('tracking') && _ON_HOST) {
	foreach (cfg('tracking') as $tracker => $track_id) {
		switch ($tracker) {
			case 'GTAG':
				echo '<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id='
					. $track_id
					. '"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag("js", new Date());
  gtag("config", "'
					. $track_id
					. '");
</script>'
					. _NL
					. _NL;
				break;
			case 'GA4':
				echo '<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({"gtm.start":
new Date().getTime(),event:"gtm.js"});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!="dataLayer"?"&l="+l:"";j.async=true;j.src=
"https://www.googletagmanager.com/gtm.js?id="+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,"script","dataLayer","GTM-PSQLWGS");</script>
<!-- End Google Tag Manager -->'
					. _NL
					. _NL;
				break;
			case 'google':
				echo '<!-- Global site tag (gtag.js) - Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id='
					. $track_id
					. '"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag("js", new Date());
  gtag("config", "'
					. $track_id
					. '");
</script>
'
					. _NL
					. _NL;
				break;
		}
	}
} ?>
<!-- <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/cookieconsent@3/build/cookieconsent.min.css" /> -->
<?php if (cfg('system')->themeModeFromOS) { ?>
<script>
//determines if the user has a set theme
function detectColorScheme(){
	let theme = "light";    //default to light

	//local storage is used to override OS theme settings
	if(localStorage.getItem("theme")){
		if(localStorage.getItem("theme") == "dark") theme = "dark";
	} else if(!window.matchMedia) {
		//matchMedia method not supported
		return false;
	} else if(window.matchMedia("(prefers-color-scheme: dark)").matches) {
		//OS theme setting detected as dark
		theme = "dark";
	}

	//dark theme preferred, set document with a `data-theme` attribute
	if (theme == "dark") {
		document.body.classList.add("theme-dark");
	}
}
</script>
<?php } ?>
</head>

<body<?php echo (cfg('page_id') ? ' id="' . cfg('page_id') . '"' : '')
	. ' class="'
	. page_class()
	. '"'
	. (cfg('body_attr') ? ' ' . cfg('body_attr') : ''); ?>>
<?php if (cfg('system')->themeModeFromOS) {
	echo '<script>detectColorScheme();</script>';
} ?>
<?php if (R::option('fullpage') || cfg('web.fullpage')) {
	echo $GLOBALS['request_result'] . '</body>' . _NL . '</html>';
	return;
} ?>
<?php if (cfg('web.navigator')) {
	echo is_string(cfg('web.navigator'))
		? cfg('web.navigator')
		: '<ul><li><a href="'
			. url()
			. '">Home</a></li><li><a href="'
			. url('help')
			. '">Help</a></li><li><a href="'
			. url('my')
			. '">Login</a></li><li><a href="'
			. url('user/register')
			. '">Register</a></li></ul>';
} ?>
<div id="page-wrapper" class="page -page">
<?php if (cfg('core.message')) {
	echo '<div id="core-message">' . cfg('core.message') . '</div>' . _NL;
} ?>
<?php if (cfg('web.header') === false) {
} else {
	$navigator = \SG\getFirst(
		cfg('navigator.' . q(0) . '.' . q(1)),
		cfg('navigator.' . q(0)),
		cfg('navigator')
	);
	echo '<div id="header-wrapper" class="page -header">'
		. _NL
		. '<div class="wrapper">'
		. '<header><h1><a href="'
		. url(cfg('web.url'))
		. '" title="'
		. htmlspecialchars(cfg('web.title'))
		. '"><span>'
		. cfg('web.title')
		. '</span></a></h1>'
		. (cfg('web.slogan') ? '<p>' . cfg('web.slogan') . '</p>' . _NL : '')
		. '</header>'
		. process_widget(eval_php($navigator, _NL, _NL))
		. '</div><!--wrapper-->'
		. _NL
		. '</div><!--header-wrapper-->'
		. _NL;
} ?>

<div id="content-wrapper" class="page -content">
<?php echo user_access('access debugging program') ? debugMsg() : ''; ?>
<?php if (cfg('web.primary')) {
	echo '<main id="primary" class="page -primary">' . _NL;
} ?>
<?php if (cfg('web.message')) {
	echo '<div id="web-message">' . cfg('web.message') . '</div>' . _NL;
} ?>
<?php echo $GLOBALS['request_result']; ?>
<?php if (cfg('web.primary')) {
	echo '</main><!--primary-->' . _NL;
} ?>

<?php if (is_string(cfg('web.secondary'))) {
	echo process_widget(
		eval_php(
			cfg('web.secondary'),
			_NL . '<aside id="secondary" class="page -secondary">' . _NL,
			_NL . '</aside><!--secondary-->' . _NL
		)
	);
} ?>
<div id="content-footer" class="page -content-footer"></div>
</div><!--content-wrapper-->

<?php if (cfg('web.footer')) {
	echo '	<footer id="footer-wrapper" class="page -footer">
	<div class="wrapper warpper--footer">
	'
		. process_widget(eval_php(cfg('web.footer'), null, _NL))
		. '
	</div>
	</footer><!--footer-wrapper-->';
} ?>

</div><!--page-wrapper-->
<?php
echo eval_php(cfg('web.complete'), _NL, _NL);
if (cfg('firebase')) {
	// Public attribute only
	$firebase = new Firebase(cfg('firebase'));
	$firebaseCfg = (object) [
		'databaseURL' => 'https://' . $firebase->host(),
		'projectId' => $firebase->projectId(),
		'table' => trim(cfg('firebase')->table ?? '', '/')
	];
	echo '<script src="https://www.gstatic.com/firebasejs/4.7.0/firebase.js"></script>'
		. _NL;
	echo '<script>
		// Initialize Firebase
		firebaseConfig = '
		. json_encode($firebaseCfg)
		. ';
		firebase.initializeApp(firebaseConfig);
		</script>'
		. _NL;
}
if (!(R('appAgent') === 'web' || i()->ok)) {
	echo '
	<script src="https://cdn.jsdelivr.net/npm/cookieconsent@3/build/cookieconsent.min.js" data-cfasync="false"></script>
	<script>
	window.cookieconsent.initialise({
		"palette": {
			"popup": {
				"background": "#f2f2f2"
			},
			"button": {
				"background": "#4285f4"
			}
		},
		"theme": "edgeless",
		"position": "bottom-right",
		"content": {
			"message": "เราใช้คุกกี้เพื่อเพิ่มประสบการณ์และความพึงพอใจในการใช้งานเว็บไซต์ หากคุณกด \"ยอมรับ\" หรือใช้งานเว็บไซต์ของเราต่อ ถือว่าคุณยินยอมให้มีการใช้งานคุกกี้",
			"dismiss": "ยอมรับ",
			"link": "อ่านต่อ",
			"href": "<?php echo url(\'cookies/policy\');?>"
		}
	});
	</script>';
}
echo '<script type="module">
	import {init} from "'
	. \Url::js(
		_DEV_MODE ? 'js/sg.init.js' : 'js/sg.init.min.js',
		cfg('theme.stylesheet.para')
	)
	. '";
	import {test} from "'
	. \Url::js(
		_DEV_MODE ? 'js/sg.lib.js' : 'js/sg.lib.min.js',
		cfg('theme.stylesheet.para')
	)
	. '";
	init();
</script>';
echo cfg('mainScript') . _NL;
if (debug('query')) {
	echo '<strong>Total '
		. count((array) R('DB')->queryItems)
		. ' queries in '
		. number_format(R('DB')->queryTimes, 2)
		. ' ms.</strong><br />';
	echo '<b>DB()</b><ol>';
	foreach ((array) R('DB')->queryItems as $query) {
		echo '<li>' . $query . '</li>';
	}
	echo '</ul>';
	echo '<b>mydb()</b><ol>';
	foreach (mydb()->_query_items as $query) {
		echo '<li>' . $query . '</li>';
	}
	echo '</ul>';
}
?>
</body>
</html>