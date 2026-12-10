<?php
/**
 * Docs     :: Docs Page Controller
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2024-07-14
 * Modified :: 2026-12-10
 * Version  :: 7
 *
 * @uses docs
 */

class Docs extends PageController {
	public array $path = [];
	public object $right;

	function __construct() {
		parent::__construct([
			'path' => func_get_args() ?: (array) \Request::all('file'),
			'right' => (object) [
				'admin' => is_admin()
			]
		]);
	}

	function build() {
		return new Scaffold([
			'appBar' => new AppBar([
				'title' => 'Documentation',
				'navigator' => [
					'<a href="' . Url::link('docs') . '">Overview</a>',
					'<a href="' . Url::link('docs/guides') . '">Giudes</a>',
					'<a href="' . Url::link('docs/reference') . '">Reference</a>',
					'<a href="' . Url::link('docs/page/docs/samples') . '">Samples</a>',
					'<a href="' . Url::link('docs/libraies') . '">Libraries</a>'
				]
			]),
			'sideBar' => $this->load('docs.list'),
			'body' => new Widget([
				'children' => [
					empty($this->path) ? $this->load('overview') : $this->loadPage(),
					$this->script()
				] // children
			])
		]);
	}

	private function loadPage() {
		return new Widget([
			'children' => [
				new Container([
					'class' => 'docs-article',
					'tagName' => 'article',
					'child' => new Container([
						'class' => 'docs-article-body',
						'child' => (function () {
							// if ($this->path[0] == 'page') {
							// 	array_shift($this->path);
							// 	$page = implode('.',$this->path);
							// 	return R::pageWidget($page);
							// } else {
							// 	if (count($this->path) >= 3) {
							// 		$file = implode('/',array_slice($this->path,0,2)).'/'.implode('.',array_slice($this->path,2));
							// 	} else if (count($this->path) >= 2) {
							// 		$file = implode('/',array_slice($this->path,0,1)).'/'.implode('.',array_slice($this->path,1));
							// 	} else {
							// 		$file = $this->path[0];
							// 	}
							// 	$ret .= $this->load($file);
							// }
							$file = implode('/', (array) $this->path);

							return $this->load($file);
						})() // child
					]) // Container
				]) // Container
			] // children
		]);
	}

	private function load(string $file) {
		if (preg_match('/^\//', $file)) {
			// Load file from core root
			if (!$this->right->admin) {
				return error(_HTTP_ERROR_FORBIDDEN, _ERROR_MSG_ACCESS_DENIED);
			}
			$file = _CORE_FOLDER . $file . '.md';
		} else {
			$file = dirname(__FILE__) . '/../page/' . $file . '.md';
		}

		$ret = file_get_contents($file);
		$ret = preg_replace_callback(
			'/\{([a-z0-9_\-\/\.]+)\}/i',
			'Docs::url_replace',
			$ret
		);
		$ret = preg_replace_callback(
			'#\<code(.*?)\>(.*?)\</code\>#si',
			'__sg_encode_code_callback',
			$ret
		); // [code]...[/code]

		$ret = \Markdown::text($ret);

		return $ret;
	}

	public static function url_replace(array $m) {
		return ' ' . Url::link('docs/' . $m[1]);
	}

	private function script() {
		return '<style type="text/css">
		body {font: 400 16px/24px Roboto,sans-serif;}
		h1, h2, h3, h4, h5, h6 {margin: 0; padding:8px 0;font-family: Roboto,sans-serif; font-weight: normal; color: #ccc;}
		h2 {font-size:1.4em;}
		h3 {font-size:1.2em;}
		h4 {font-size:1.1em;}
		h2.title {margin:0; padding:24px 8px;background:#039be5; color:#fff;font-size:1.4em;letter-spacing:0.1em;}
		.nav.-page {margin:0 0 16px 0; background:#039BE5;}
		.nav.-page a {color:#BBE4F8; text-transform:uppercase;letter-spacing:0.1em;}
		.nav.-page a:hover {color:#fff;}

		#footer-wrapper {clear:both;}
		</style>';
	}
}
?>
