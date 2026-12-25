<?php
/**
 * Paper    :: Topics List Page
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2019-01-01
 * Modified :: 2026-12-25
 * Version  :: 8
 *
 * @uses paper/list
 */

use Paper\Model\PaperModel;
use Paper\Widget\PaperListWidget;

class PaperList extends Page {
	public ?int $userId = null;
	public ?string $tags = null;
	public ?string $searchText = null;
	public string $listStyle = 'div';
	public int $page = 1;
	public int $items = 10;
	public string $order = 'nodeId';

	private const LISTSTYLE = 'div';
	private const ITEMS = 10;
	private const ORDERBY = 'nodeId';

	function __construct() {
		parent::__construct([
			'tags' => \Request::all('tags', 'en'),
			'searchText' => \Request::all('q'),
			'listStyle' => \Request::all('listStyle', 'en', $this->listStyle),
			'page' => \Request::all('page', 'int', $this->page),
			'items' => \Request::all('items', 'int', $this->items),
			'order' => \Request::all('order', 'en', $this->order)
		]);
	}

	function build() {
		head('<meta name="robots" content="noindex,nofollow">');

		// event_tricker('paper.listing.init',$self,$topics,$para);

		$topics = PaperModel::items([
			'user' => $this->userId,
			'tags' => $this->tags,
			'searchText' => $this->searchText,
			'options' => [
				'debug' => false,
				'field' => 'detail,photo',
				'page' => $this->page,
				'items' => $this->items,
				'order' => $this->order
			]
		]);
		// debugMsg($topics->debug, '$debug');

		event_tricker('paper.listing.start', $self, $topics, $para);

		$pageCondition = [
			'items' => $this->items,
			'page' => $this->page,
			'total' => $topics->total,
			'url' => q(),
			'cleanUrl' => true,
			'pagePara' => [
				'tags' => $this->tags,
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
			'appBar' => null, // AppBar
			'body' => new Container([
				'id' => 'content-paper',
				'class' => 'content-paper -style-' . $this->listStyle,
				'children' => [
					'<form class="search-box" method="get" action="'
					. url('paper/list')
					. '" style="flex: 1">'
					. '<input type="text" class="form-text -fill" name="q" value="'
					. htmlspecialchars($this->searchText ?? '')
					. '" placeholder="ป้อนหัวข้อที่ต้องการค้นหา" />' // . '<button class="btn -link" type="submit" name="" value=""><i class="icon -material">search</i></button>'
					. '</form>',
					$pagenv->show,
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
					$pagenv->show
				] // children
			]) // Container
		]);
	}
}
?>
