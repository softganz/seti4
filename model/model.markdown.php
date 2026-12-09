<?php
/**
 * Markdown :: Model
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2026-12-09
 * Modified :: 2026-12-09
 * Version  :: 1
 *
 * @uses import('model:markdown.php')
 * @uses new Markdown()
 * @uses Markdown::function($conditions)
 */

declare(strict_types=1);

import('package:external/parsedown/Parsedown.php'); // From http://parsedown.org

class Markdown {
	public static function text(string $str): string {
		$parser = new \Parsedown();

		return $parser->text($str);
	}
}
