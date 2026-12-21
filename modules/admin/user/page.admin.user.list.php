<?php
/**
 * Admin    :: List All Member
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2019-09-01
 * Modified :: 2026-12-21
 * Version  :: 7
 *
 * @uses admin/user/list
 */

declare(strict_types=1);

namespace Admin;

class AdminUserList extends \Page {
	protected ?string $role = null;
	protected ?string $status = null;
	protected ?string $search = null;
	protected ?int $uid = null;
	protected ?string $order = 'uid';
	protected ?string $sort = 'ASC';
	protected ?int $items = 100;
	protected ?int $page = 1;

	function __construct() {
		parent::__construct([
			'role' => \Request::all('r'),
			'status' => \Request::all('s'),
			'search' => \Request::all('q'),
			'uid' => \Request::all('sid', 'int'),
			'order' => \Request::all('order', 'en', $this->order),
			'sort' => \Request::all('sort', 'en', $this->sort),
			'items' => \Request::all('items', 'int', $this->items),
			'page' => \Request::all('page', 'int', $this->page)
		]);

		if ($this->role) {
			$this->order = 'role';
		}
	}

	function build() {
		$dbs = $this->getUsers();

		$pagePara['r'] = $this->role;
		$pagePara['s'] = $this->status;
		$pagePara['q'] = $this->search;
		$pagePara['page'] = $this->page;
		$pagePara['items'] = $this->items;
		$pagePara['order'] = $this->order;
		$pagePara['sort'] = $this->sort;

		$pageNav = new \PageNavigator(
			$this->items,
			$this->page,
			$dbs->foundRows,
			q(),
			false,
			$pagePara
		);

		$currentUrl = q();
		$nextSort = $this->sort === 'ASC' ? 'DESC' : 'ASC';

		return new \Scaffold(
			appBar: new \AdminAppBarWidget([
				'title' => 'Web Site Members'
			]), // AdminAppBarWidget
			body: new \Widget(
				children: [
					new \ScrollView(child: $pageNav),
					new \ScrollView(
						child: new \Table(
							class: 'user-list',
							caption: 'User listing',
							header: [
								'',
								'name -nowrap' =>
									'Name <a href="'
									. \Url::link(
										$currentUrl,
										['order' => 'name', 'sort' => $nextSort] + $pagePara
									)
									. '"><i class="icon -material'
									. ($this->order === 'name' ? ' -sg-active' : ' -sg-inactive')
									. ' -no-print">unfold_more</i></a>',
								'roles' =>
									'Roles <a href="'
									. \Url::link(
										$currentUrl,
										['order' => 'role', 'sort' => $nextSort] + $pagePara
									)
									. '"><i class="icon -material'
									. ($this->order === 'role' ? ' -sg-active' : ' -sg-inactive')
									. ' -no-print">unfold_more</i></a>',
								'hits -center' => 'Hits',
								'reg -date' =>
									'Register date <a href="'
									. \Url::link(
										$currentUrl,
										['order' => 'reg', 'sort' => $nextSort] + $pagePara
									)
									. '"><i class="icon -material'
									. ($this->order === 'reg' ? ' -sg-active' : ' -sg-inactive')
									. ' -no-print">unfold_more</i></a>',
								'currentIn -date' => 'Current Login',
								'last -date' =>
									'Last login <a href="'
									. \Url::link(
										$currentUrl,
										['order' => 'login', 'sort' => $nextSort] + $pagePara
									)
									. '"><i class="icon -material'
									. ($this->order === 'login' ? ' -sg-active' : ' -sg-inactive')
									. ' -no-print">unfold_more</i></a>',
								'remark' => 'Admin remark',
								'icons -hover-parent' => ''
							],
							children: array_map(function ($rs) {
								if ($rs->uid == 1) {
									return null;
								}
								$rolesList = [];
								foreach (explode(',', $rs->roles) as $value) {
									$rolesList[] =
										'<a href="'
										. \Url::link('admin/user/list', ['r' => $value])
										. '">'
										. $value
										. '</a>';
								}

								return [
									new \Button(
										class: 'sg-action',
										href: \Url::link('profile/' . $rs->uid),
										title: 'View user profile',
										rel: 'box',
										text: new \ProfilePhoto($rs->username),
										boxWidth: 640,
										boxType: 'transparent'
									),
									new \Button(
										class: 'sg-action',
										href: \Url::link('profile/' . $rs->uid),
										title: 'View user profile',
										rel: 'box',
										text: '<strong>' . $rs->name . '</strong>',
										boxWidth: 640,
										boxType: 'transparent',
										description: $rs->username
											. '('
											. $rs->uid
											. ')<br>'
											. $rs->email
									),
									$rolesList ? implode(', ', $rolesList) : '',
									number_format($rs->hits),
									sg_date($rs->datein, 'M j, Y @G:i'),
									$rs->login_time
										? sg_date($rs->login_time, 'M j, Y @G:i')
										: '',
									$rs->last_login
										? sg_date($rs->last_login, 'M j, Y @G:i')
										: '',
									$rs->admin_remark,
									new \Nav(
										class: '-hover -no-print',
										children: [
											new \Button(
												type: 'link',
												class: 'sg-action',
												href: \Url::link('profile/' . $rs->uid),
												title: 'View user profile',
												rel: 'box',
												boxWidth: 640,
												boxType: 'transparent',
												icon: new \Icon('find_in_page')
											),
											new \Button(
												type: 'link',
												class: 'sg-action',
												href: \Url::link('admin/user/edit/' . $rs->uid),
												title: 'dit user property',
												rel: 'box',
												boxWidth: 640,
												boxType: 'transparent',
												icon: new \Icon('edit')
											)
										]
									),
									'config' => [
										'class' => 'user-' . $rs->status,
										'title' => 'User was ' . $rs->status
									]
								];
							}, $dbs->items) // children
						) // Table
					), // ScrollView
					new \ScrollView(child: $pageNav)
				] // children
			) // Widget
		);
	}

	private function getUsers() {
		$orderList = [
			'uid' => 'u.`uid`',
			'username' => 'u.`username`',
			'email' => 'u.`email`',
			'name' => 'CONVERT(u.`name` USING tis620)',
			'role' => 'u.`roles`',
			'reg' => 'u.`datein`',
			'login' => 'u.`last_login`'
		];

		$firstRow = $this->page > 1 ? ($this->page - 1) * $this->items : 0;

		return \DB::select(
			'SELECT SQL_CALC_FOUND_ROWS
			u.`uid`, u.`username`, u.`name`
			, u.`status`
			, u.`email`, u.`roles`, u.`datein`, u.`login_time`, u.`last_login`
			, u.`hits`
			, u.`admin_remark`
			FROM %users% AS u
			%WHERE%
			ORDER BY $ORDER$ $SORT$
			$LIMIT$',
			where: [
				match (true) {
					$this->uid => ['u.`username` = :sid', ':sid' => $this->uid],
					$this->search => [
						'(u.`username` LIKE :q OR u.`name` LIKE :q OR u.`email` LIKE :q)',
						':q' => '%' . $this->search . '%'
					],
					default => null
				},
				$this->status
					? ['u.`status` = :status', ':status' => $this->status]
					: null,
				$this->role
					? (is_numeric($this->role)
						? ['u.`roles` != ""']
						: ['u.`roles` LIKE :role', ':role' => '%' . $this->role . '%'])
					: null
			],
			var: [
				'$ORDER$' => $orderList[$this->order],
				'$SORT$' => $this->sort,
				'$LIMIT$' =>
					$this->items < 0 ? '' : 'LIMIT ' . $firstRow . ' , ' . $this->items
			]
		);
	}
}
?>
