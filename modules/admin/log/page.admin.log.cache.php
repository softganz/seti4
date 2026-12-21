<?php
/**
 * Admin    :: List of Cache Log
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2018-03-07
 * Modified :: 2026-12-21
 * Version  :: 4
 *
 * @uses admin/log/cache
 */

use Softganz\SetDataModel;

class AdminLogCache extends Page {
	public ?string $clearCaches = null;
	public ?string $showData = null;
	public ?string $token = null;
	public ?string $user = null;
	public string $order = 'expire';
	public string $sort = 'ASC';

	function __construct() {
		parent::__construct([
			'clearCaches' => \Request::all('cid'),
			'showData' => \Request::all('data'),
			'token' => \Request::all('detail'),
			'user' => \Request::all('user', 'en'),
			'order' => \Request::all('order', 'en', $this->order),
			'sort' => \Request::all('sort', 'en', $this->sort)
		]);
	}

	function rightToBuild() {
		return true;
	}

	function build() {
		if ($this->clearCaches) {
			$this->delete();
		}

		$data = $this->data();

		return new Scaffold([
			'appBar' => new AppBar([
				'title' => 'Cache viewer ' . number_format($data->count) . ' sessions.',
				'child' => new Form([
					'class' => 'sg-form form-report',
					'action' => \Url::link('admin/log/cache'),
					'rel' => '#main',
					'children' => [
						'user' => [
							'type' => 'select',
							'onChange' => 'submit',
							'value' => $this->user,
							'choices' => ['' => 'All users'] + $this->getUser()
						]
					] // children
				])
			]), // AppBar
			'body' => $this->list($data)
		]);
	}

	private function data() {
		return \DB::select(
			'SELECT
			`cache`.*,
			`expire` as `remain`,
			`user`.`name`, `user`.`last_login`, `user`.`roles`
			FROM %cache% `cache`
				LEFT JOIN %users% `user` ON `user`.`username` = `cache`.`headers`
			%WHERE%
			ORDER BY $ORDER$ $SORT$, `cache`.`headers` ASC',
			where: [
				$this->user
					? ['`cache`.`headers` = :user', ':user' => $this->user]
					: null,
				$this->order === 'roles' ? ['`user`.`roles` != ""'] : null
			],
			var: [
				'$ORDER$' => addslashes($this->order),
				'$SORT$' => addslashes($this->sort)
			],
			debug: true
		);
	}

	private function getUser() {
		return \DB::select(
			'SELECT `cache`.`headers`, `user`.`name`
			FROM %cache% `cache`
				LEFT JOIN %users% `user` ON `cache`.`headers` = `user`.`username`
			GROUP BY `headers`
			ORDER BY CONVERT(`name` USING tis620) ASC',
			key: 'headers',
			value: 'name'
		)->items;
	}

	private function delete() {
		if (empty($this->clearCaches)) {
			return error(_HTTP_ERROR_NOT_ACCEPTABLE, 'ไม่ระบุรายการที่ต้องการลบ');
		}

		\DB::query(
			'DELETE FROM %cache%
			WHERE cid IN ( :cid )',
			var: [
				':cid' => new SetDataModel($this->clearCaches)
			]
		);
	}

	function list(object $data) {
		$ctime = time();
		return new Form([
			'class' => 'sg-form',
			'action' => \Url::link('admin/log/cache'),
			'rel' => '#main',
			'children' => [
				new Row([
					'style' => 'gap: 8px; margin-bottom: 16px;',
					'children' => [
						'<button class="btn" type="submit" name="delete" value="Delete"><i class="icon -material">delete</i><span>DELETE SELECTED CACHES</span></button>',
						'<a class="btn" href="'
						. \Url::link('admin/log/cache')
						. '"><i class="icon -material">refresh</i><span>REFRESH</span></a>',
						'<a class="sg-action btn -danger" href="'
						. \Url::link('admin/log/cache/clear')
						. '" data-rel="none" data-title="Clear All Caches" data-confirm="ต้องการล้างแคชทั้งหมด กรุณายืนยัน?"><span>CLEAR ALL CACHES</span></a>'
					] // children
				]),
				new ScrollView([
					'child' => new Table([
						'caption' => 'Cache viewer',
						'thead' => [
							'',
							'headers -nowrap' =>
								'<a class="sg-action" href="'
								. \Url::link('admin/log/cache', [
									'user' => $this->user,
									'order' => 'headers'
								])
								. '" data-rel="#main">User</a>',
							'roles -nowrap' =>
								'<a class="sg-action" href="'
								. \Url::link('admin/log/cache', [
									'user' => $this->user,
									'order' => 'roles'
								])
								. '" data-rel="#main">Roles</a>',
							'remain -nowrap' =>
								'<a class="sg-action" href="'
								. \Url::link('admin/log/cache', [
									'user' => $this->user,
									'order' => 'expire'
								])
								. '" data-rel="#main">Remain time</a>',
							'created -nowrap' =>
								'<a class="sg-action" href="'
								. \Url::link('admin/log/cache', [
									'user' => $this->user,
									'order' => 'created',
									'sort' => 'DESC'
								])
								. '" data-rel="#main">Cache create time</a>',
							'login -nowrap' =>
								'<a class="sg-action" href="'
								. \Url::link('admin/log/cache', [
									'user' => $this->user,
									'order' => 'last_login',
									'sort' => 'DESC'
								])
								. '" data-rel="#main">Last login time</a>',
							'cid -nowrap' =>
								'<a class="sg-action" href="'
								. \Url::link('admin/log/cache', [
									'user' => $this->user,
									'order' => 'cid'
								])
								. '" data-rel="#main">Cache ID</a>'
						],
						'children' => array_map(function ($rs) use ($ctime) {
							return [
								'<input type="checkbox" name="cid[]" value="'
								. $rs->cid
								. '" />',
								'<strong><a class="sg-action" href="'
								. \Url::link('admin/log/cache', ['user' => $rs->headers])
								. '" data-rel="#main">'
								. $rs->headers
								. '</a></strong><br />'
								. $rs->name,
								$rs->roles,
								// $rs->remain .'-'. $ctime.'='.($rs->remain - $ctime),
								sg_remain2day($rs->remain - $ctime),
								date('Y-m-d H:i:s', $rs->created),
								$rs->last_login,
								'<a class="sg-action" href="'
								. \Url::link('admin/log/cache..detail', ['detail' => $rs->cid])
								. '" data-rel="box" data-width="full">'
								. $rs->cid
								. '</a>'
								// '<details><summary>'.$rs->cid.'</summary>'
								// . '<pre>'.print_r(preg_match('/^\{/', $rs->data) ? json_decode($rs->data) : unserialize($rs->data), 1).'</pre>'
								// . '</details>'
							];
						}, (array) $data->items) // children
					]) // Table
				]) // ScrollView
				// 	if ($showData) $tables->children[] = '<tr><td colspan="7">'.$rs->data.'</td></tr>';
			] // children
		]);
	}

	function detail() {
		if (empty($token)) {
			return error(_HTTP_ERROR_BAD_REQUEST, 'ไม่ระบุ');
		}

		$data = \DB::select(
			'SELECT `data` FROM %cache% WHERE `cid` = :token LIMIT 1',
			var: [':token' => $this->token]
		)->valueOf('data');

		return new ScrollView([
			'child' =>
				'<pre>'
				. print_r(
					preg_match('/^\{/', $data) ? json_decode($data) : unserialize($data),
					1
				)
				. '</pre>'
		]);
	}
}
?>
