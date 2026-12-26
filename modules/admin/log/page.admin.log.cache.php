<?php
/**
 * Admin    :: List of Cache Log
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2018-03-07
 * Modified :: 2026-12-26
 * Version  :: 6
 *
 * @uses admin/log/cache
 */

use Softganz\SetDataModel;

class AdminLogCache extends Page {
	public string $view = 'cache';
	public ?array $clearCaches = [];
	public ?string $showData = null;
	public ?string $token = null;
	public ?string $user = null;
	public string $order = 'expire';
	public string $sort = 'ASC';

	function __construct() {
		parent::__construct([
			'view' => \Request::all('view', 'en', $this->view),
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
		return new Scaffold(
			appBar: new AppBar(
				title: 'Cache viewer {{ .Total }} items.',
				navigator: [
					new Button(
						class: 'sg-action',
						href: \Url::link('admin/log/cache..cache'),
						text: 'CACHE',
						icon: new \Icon('cached'),
						rel: '#main'
					),
					new Button(
						class: 'sg-action',
						href: \Url::link('admin/log/cache..session'),
						text: 'SESSION',
						icon: new \Icon('join'),
						rel: '#main'
					)
				]
			), // AppBar
			body: $this->cache()
		);
	}

	function cache() {
		if ($this->clearCaches) {
			$this->deleteCache();
		}

		$data = $this->getCacheData();
		$ctime = time();
		return new Form(
			// crossAxisAlignment: 'center',
			class: 'sg-form form-report',
			action: \Url::link('admin/log/cache..cache'),
			rel: '#main',
			children: [
				'user' => [
					'type' => 'select',
					'onChange' => 'submit',
					'value' => $this->user,
					'choices' => ['' => 'All users'] + $this->getCacheUser()
				],
				new Row(
					class: '-gap-8',
					children: [
						'<button class="btn" type="submit" name="delete" value="Delete"><i class="icon -material">delete</i><span>DELETE SELECTED CACHES</span></button>',
						new \Button(
							type: 'danger',
							class: 'sg-action',
							href: \Url::link('admin/log/cache/clear'),
							rel: 'none',
							confirmTitle: 'Clear All Caches',
							confirmText: 'การล้างแคชทั้งหมดจะส่งผลกระทบคือทุกคนที่กำลัง log in อยู่ จะถูกบังคับ log out ทั้งหมด<br><br>ต้องการล้างแคชทั้งหมด กรุณายืนยัน?',
							text: 'CLEAR ALL CACHES'
						),
						new \Button(
							type: 'link',
							class: 'sg-action',
							href: \Url::link('admin/log/cache'),
							icon: new \Icon('refresh'),
							text: 'Refresh',
							rel: '#main'
						)
					] // children
				),
				new ScrollView(
					child: new Table(
						caption: 'Cache viewer',
						header: [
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
						children: array_map(function ($cache) use ($ctime) {
							return [
								'<input type="checkbox" name="cid[]" value="'
								. $cache->cid
								. '" />',
								'<strong><a class="sg-action" href="'
								. \Url::link('admin/log/cache', ['user' => $cache->headers])
								. '" data-rel="#main">'
								. $cache->headers
								. '</a></strong><br />'
								. $cache->name,
								$cache->roles,
								// $cache->remain .'-'. $ctime.'='.($cache->remain - $ctime),
								sg_remain2day($cache->remain - $ctime),
								date('Y-m-d H:i:s', $cache->created),
								$cache->last_login,
								'<a class="sg-action" href="'
								. \Url::link('admin/log/cache..detail', [
									'detail' => $cache->cid
								])
								. '" data-rel="box" data-width="full">'
								. $cache->cid
								. '</a>'
								// '<details><summary>'.$cache->cid.'</summary>'
								// . '<pre>'.print_r(preg_match('/^\{/', $cache->data) ? json_decode($cache->data) : unserialize($cache->data), 1).'</pre>'
								// . '</details>'
							];
						}, (array) $data->items) // children
					) // Table
				) // ScrollView
				// 	if ($showData) $tables->children[] = '<tr><td colspan="7">'.$cache->data.'</td></tr>';
			] // children
		);
	}

	function session() {
		if ($this->clearCaches) {
			$this->deleteSession();
		}

		$data = $this->getSessionData();

		return new Form(
			// crossAxisAlignment: 'center',
			class: 'sg-form form-report',
			action: \Url::link('admin/log/cache..session'),
			rel: '#main',
			children: [
				'user' => [
					'type' => 'select',
					'onChange' => 'submit',
					'value' => $this->user,
					'choices' => ['' => 'All users'] + $this->getSessionUser()
				],
				new Row(
					class: '-gap-8',
					children: [
						'<button class="btn" type="submit" name="delete" value="Delete"><i class="icon -material">delete</i><span>DELETE SELECTED SESSIONS</span></button>',
						new \Button(
							type: 'danger',
							class: 'sg-action',
							href: \Url::link('admin/log/cache..clear.session'),
							rel: 'none',
							confirmTitle: 'Clear All Sessions',
							confirmText: 'การล้าง session ทั้งหมดจะส่งผลกระทบคือทุกคนที่กำลัง log in อยู่ จะถูกบังคับ log out ทั้งหมด<br><br>ต้องการล้าง session ทั้งหมด กรุณายืนยัน?',
							text: 'CLEAR ALL SESSIONS'
						),
						new \Button(
							type: 'link',
							class: 'sg-action',
							href: \Url::link('admin/log/cache..session'),
							icon: new \Icon('refresh'),
							text: 'Refresh',
							rel: '#main'
						)
					] // children
				),
				new ScrollView(
					child: new Table(
						caption: 'Sessions viewer',
						header: [
							'',
							'headers -nowrap' =>
								'<a class="sg-action" href="'
								. \Url::link('admin/log/cache..session', [
									'user' => $this->user,
									'order' => 'headers'
								])
								. '" data-rel="#main">User</a>',
							'roles -nowrap' =>
								'<a class="sg-action" href="'
								. \Url::link('admin/log/cache..session', [
									'user' => $this->user,
									'order' => 'roles'
								])
								. '" data-rel="#main">Roles</a>',
							'start -date' => 'Session start',
							'remain -nowrap' =>
								'<a class="sg-action" href="'
								. \Url::link('admin/log/cache..session', [
									'user' => $this->user,
									'order' => 'expire'
								])
								. '" data-rel="#main">Remain time</a>',
							'created -nowrap' =>
								'<a class="sg-action" href="'
								. \Url::link('admin/log/cache..session', [
									'user' => $this->user,
									'order' => 'created',
									'sort' => 'DESC'
								])
								. '" data-rel="#main">Last access time</a>',
							'data -nowrap' => 'Data'
						],
						children: array_map(function ($session) {
							return [
								'<input type="checkbox" name="cid[]" value="'
								. $session->sessId
								. '" />',
								'<strong><a class="sg-action" href="'
								. \Url::link('admin/log/cache..session.view', [
									'user' => $session->sessId
								])
								. '" data-rel="#main">'
								. ($session->user ?: '-')
								. '</a></strong><br />'
								. $session->name,
								$session->roles,
								$session->start,
								sg_remain2day(strtotime($session->start) + $session->expire - time()),
								$session->lastAccess,
								$session->data
							];
						}, (array) $data->items) // children
					) // Table
				) // ScrollView
				// 	if ($showData) $tables->children[] = '<tr><td colspan="7">'.$session->data.'</td></tr>';
			] // children
		);
	}

	private function getCacheData() {
		return \DB::select(
			'SELECT
			`cache`.*
			, `expire` AS `remain`
			, `user`.`name`, `user`.`last_login`, `user`.`roles`
			FROM %cache% AS `cache`
				LEFT JOIN %users% AS `user` ON `user`.`username` = `cache`.`headers`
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
			]
		);
	}

	private function getSessionData() {
		return \DB::select(
			'SELECT
			`session`.`sess_id` AS `sessId`
			, `session`.`user`
			, `session`.`sess_start` AS `start`
			, `session`.`expire`
			, `session`.`sess_last_acc` AS `lastAccess`
			, `user`.`name`, `user`.`last_login`, `user`.`roles`
			, `session`.`sess_data` AS `data`
			FROM %session% AS `session`
				LEFT JOIN %users% AS `user` ON `user`.`username` = `session`.`user`
			%WHERE%
			ORDER BY (`session`.`user` IS NULL OR `session`.`user` IN ("", "0")) ASC, $ORDER$ $SORT$, `session`.`user` ASC',
			where: [
				$this->user
					? ['`session`.`user` = :user', ':user' => $this->user]
					: null,
				$this->order === 'roles' ? ['`user`.`roles` != ""'] : null
			],
			var: [
				'$ORDER$' => addslashes($this->order),
				'$SORT$' => addslashes($this->sort)
			]
		);
	}

	private function getCacheUser() {
		return \DB::select(
			'SELECT `cache`.`headers`, `user`.`name`
			FROM %cache% AS `cache`
				LEFT JOIN %users% AS `user` ON `cache`.`headers` = `user`.`username`
			GROUP BY `headers`
			ORDER BY CONVERT(`name` USING tis620) ASC',
			key: 'headers',
			value: 'name'
		)->items;
	}

	private function getSessionUser() {
		return \DB::select(
			'SELECT `session`.`user`, `user`.`name`
			FROM %session% AS `session`
				LEFT JOIN %users% `user` ON `session`.`user` = `user`.`username`
			GROUP BY `session`.`user`
			ORDER BY CONVERT(`user`.`name` USING tis620) ASC',
			key: 'user',
			value: 'name'
		)->items;
	}

	private function deleteCache() {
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

	private function deleteSession() {
		if (empty($this->clearCaches)) {
			return error(_HTTP_ERROR_NOT_ACCEPTABLE, 'ไม่ระบุรายการที่ต้องการลบ');
		}

		\DB::query(
			'DELETE FROM %session%
			WHERE `sess_id` IN ( :cid )',
			var: [
				':cid' => new SetDataModel($this->clearCaches)
			]
		);
	}

	function detail() {
		if (empty($token)) {
			return error(_HTTP_ERROR_BAD_REQUEST, 'ไม่ระบุ');
		}

		$data = \DB::select(
			'SELECT `data` FROM %cache% WHERE `cid` = :token LIMIT 1',
			var: [':token' => $this->token]
		)->valueOf('data');

		return new ScrollView(
			child: '<pre>'
				. print_r(
					preg_match('/^\{/', $data) ? json_decode($data) : unserialize($data),
					1
				)
				. '</pre>'
		);
	}
}
?>
