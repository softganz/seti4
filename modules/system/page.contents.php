<?php
/**
 * Contents :: List Of Content
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2008-07-19
 * Modified :: 2026-12-25
 * Version  :: 5
 *
 * @param string $contentTypes
 *
 * @uses contents/{type}
 */

use Paper\Model\PaperModel;
use Paper\Widget\PaperListWidget;

class Contents extends Page {
	public ?string $contentTypes = null;
	public string $listStyle = 'div';
	public int $page = 1;
	public int $items = 10;
	public string $order = 'nodeId';
	public object $right;

	private const LISTSTYLE = 'div';
	private const PAGE = 1;
	private const ITEMS = 10;
	private const ORDERBY = 'nodeId';

	function __construct($contentTypes = null) {
		$singleType =
			!preg_match('/,/', $contentTypes) &&
			user_access('create ' . $contentTypes . ' paper');

		parent::__construct([
			'contentTypes' => $contentTypes,
			'listStyle' => \Request::all('listStyle', 'en', $this->listStyle),
			'page' => \Request::all('page', 'int', $this->page),
			'items' => \Request::all('items', 'int', $this->items),
			'order' => \Request::all('order', 'en', $this->order),
			'singleType' => $singleType,
			'right' => (object) [
				'create' => $singleType ? true : false
			]
		]);
	}

	function build() {
		head('<meta name="robots" content="noindex,nofollow">');

		// $types = BasicModel::get_topic_type($this->contentTypes);

		event_tricker('paper.listing.init', $self, $topics, $para);

		$conditions = [
			'type' => $this->contentTypes,
			'options' => [
				'debug' => false,
				'field' => 'detail,photo',
				'page' => $this->page,
				'items' => $this->items,
				'order' => $this->order
			]
		];

		$topics = PaperModel::items($conditions);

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
		// debugMsg($pageCondition, '$pageConfition');

		$pagenv = PaperModel::pageNavigator($pageCondition);

		event_tricker('paper.listing.complete', $self, $topics, $para);

		if ($this->singleType) {
			$title = \DB::select(
				'SELECT `name` FROM %topic_types% WHERE `type` = :type LIMIT 1',
				var: [':type' => $this->contentTypes]
			)->valueOf('name');
		} else {
			$title = 'Contents';
		}

		return new Scaffold([
			'appBar' => new AppBar([
				'title' => $title,
				'trailing' => new Row([
					'children' => [
						$this->right->create
							? new Button([
								'type' => 'primary',
								'href' => url('paper/post/' . $this->contentTypes),
								'text' => 'สร้าง ' . $title,
								'icon' => new Icon('add')
							])
							: null // Button
					] // children
				]) // Row
			]), // AppBar
			'body' => new Widget([
				'children' => [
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
			]) // Widget
		]);
	}
}
?>
