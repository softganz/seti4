<?php
/**
 * Tags     :: List Of Tags
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2008-07-19
 * Modified :: 2026-12-25
 * Version  :: 7
 *
 * @param string $tagIdList
 *
 * @uses tags/{tagIdList}
 */

use Paper\Model\PaperModel;
use Paper\Widget\PaperListWidget;

class Tags extends Page {
	public ?string $tagIdList = null;
	public string $listStyle = 'div';
	public int $page = 1;
	public int $items = 10;
	public string $order = 'nodeId';

	private const LISTSTYLE = 'div';
	private const PAGE = 1;
	private const ITEMS = 10;
	private const ORDERBY = 'nodeId';

	function __construct($tagIdList = null) {
		parent::__construct([
			'tagIdList' => $tagIdList,
			'listStyle' => \Request::all('listStyle', 'en', $this->listStyle),
			'page' => \Request::all('page', 'int', $this->page),
			'items' => \Request::all('items', 'int', $this->items),
			'order' => \Request::all('order', 'en', $this->order)
		]);
		// debugMsg($this, '$this');
	}

	function build() {
		head('<meta name="robots" content="noindex,nofollow">');

		if (empty($this->tagIdList)) {
			return $this->listTags();
		}

		return $this->listTagTopics();
	}

	// Show tags cloud
	function listTags() {
		$ret = '';

		$tagDbs = \DB::select(
			'SELECT
				t.`tid`, t.`name`, t.`process`
			, (SELECT COUNT(`tid`) AS `max` FROM %tag_topic% GROUP BY `tid` ORDER BY `max` DESC LIMIT 1) AS `max`
			, (SELECT COUNT(*) FROM %tag_topic% tp WHERE tp.`tid` = t.`tid`) AS `topics`
			FROM %tag% t
			WHERE `vid` IS NOT NULL
			ORDER BY t.`name` ASC'
		);

		foreach ($tagDbs->items as $tag) {
			if ($tag->process == -1) {
				continue;
			}
			$level = $tag->max ? round(($tag->topics * 4) / $tag->max) + 1 : 1;
			$ret .=
				'<a href="'
				. url('tags/' . $tag->tid)
				. '" class="btn -tagadelic -level'
				. $level
				. '">'
				. $tag->name
				. '</a> '
				. _NL;
		}

		return new Scaffold([
			'appBar' => new AppBar(['title' => 'Tags']),
			'body' => $ret
		]);
	}

	function listTagTopics() {
		$types = BasicModel::get_topic_type($this->tagIdList);

		// event_tricker('paper.listing.init',$self,$topics,$para);

		$topics = PaperModel::items([
			'tags' => $this->tagIdList,
			'type' => '*',
			'options' => [
				'debug' => false,
				'field' => 'detail,photo',
				'page' => $this->page,
				'items' => $this->items,
				'order' => $this->order
			]
		]);

		event_tricker('paper.listing.start', $self, $topics, $para);

		$pageCondition = [
			'items' => $this->items,
			'page' => $this->page,
			'total' => $topics->total,
			'url' => q(),
			'cleanUrl' => true,
			'pagePara' => [
				'page' => $this->page,
				'items' => $this->items == self::ITEMS ? null : $this->items,
				'order' => $this->order == self::ORDERBY ? null : $this->items,
				'listStyle' =>
					$this->listStyle == self::LISTSTYLE ? null : $this->listStyle
			]
		];

		$pagenv = PaperModel::pageNavigator($pageCondition);

		// event_tricker('paper.listing.complete',$self,$topics,$para);

		return new Scaffold([
			'appBar' => new AppBar([
				'title' => 'Topic List'
			]), // AppBar
			'body' => new Container([
				'class' => 'tag-topics -style-' . $this->listStyle,
				'children' => [
					$pagenv->show ?? null,
					new PaperListWidget([
						'listStyle' => $this->listStyle,
						'url' => q(),
						'order' => $this->order,
						'headerSortParameter' => [
							'listStyle' => $this->listStyle,
							'page' => $this->page,
							'items' => $this->items
						],
						'children' => $topics->items
					]),
					$pagenv->show ?? null
					// isset($GLOBALS['ad']->tags_list) ? new Container([
					// 	'id' => 'ad-tags_list',
					// 	'class' => 'ads',
					// 	'child' => $GLOBALS['ad']->tags_list,
					// ]) : NULL, // Container
				] // children
			]) // Container
		]);
	}
}
?>
