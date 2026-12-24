<?php
/**
 * Stats    :: Current User Online
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2018-09-01
 * Modified :: 2026-12-24
 * Version  :: 10
 *
 * @uses stats/online
 */

namespace Stats;

class StatsOnline extends \Page {
	public ?string $onlineType = null;
	public object $right;

	function __construct() {
		parent::__construct([
			'onlineType' => \Request::get('show', 'en'),
			'right' => (object) [
				'admin' => is_admin(),
				'fullView' => user_access('administer contents,administer watchdogs')
			]
		]);
	}

	/**
	 * Right to build page
	 *
	 * return object|bool
	 */
	function rightToBuild(): object|bool {
		return match (true) {
			!i()->ok => error(_HTTP_ERROR_FORBIDDEN, _ERROR_MSG_ACCESS_DENIED),
			default => true
		};
	}

	/**
	 * Build page
	 *
	 * @return object
	 */
	#[\Override]
	function build(): object {
		$today = date('Y-m-d');
		$yesterday = date('Y-m-d', strtotime('-1 day'));
		$dayHits = $this->getDayHits($yesterday);

		foreach ($dayHits->items as $hit) {
			if ($hit->log_date === $today) {
				$todayHits = $hit;
			} elseif ($hit->log_date === $yesterday) {
				$yesterdayHits = $hit;
			}
		}

		return new \Scaffold(
			appBar: new \AppBar(
				title: 'Current online <b>'
					. number_format(\CounterModel::onlineCount())
					. '</b> users @'
					. sg_date(cfg('dateformat')),
				leading: '<i class="icon -material">account_circle</i>',
				navigator: [
					new \Button(
						href: \Url::link('stats'),
						icon: new \Icon('pie_chart'),
						text: 'STAT'
					),
					new \Button(
						class: 'sg-action',
						href: \Url::link('stats/online'),
						icon: new \Icon('people'),
						text: 'ALL',
						rel: '#main'
					),
					new \Button(
						class: 'sg-action',
						href: \Url::link('stats/online', ['show' => 'user']),
						icon: new \Icon('person'),
						text: 'USER',
						rel: '#main'
					),
					new \Button(
						class: 'sg-action',
						href: \Url::link('stats/online', ['show' => 'member']),
						icon: new \Icon('account_circle'),
						text: 'MEMBER',
						rel: '#main'
					),
					new \Button(
						class: 'sg-action',
						href: \Url::link('stats/online', ['show' => 'bot']),
						icon: new \Icon('block'),
						text: 'BOT',
						rel: '#main'
					),
					new \Button(
						class: 'sg-action',
						href: \Url::link('stats/list'),
						icon: new \Icon('view_list'),
						text: 'LOG',
						rel: '#main'
					)
				] // Navigator
			), // AppBar
			body: new \Card(
				children: [
					new \Header(title: 'Members Online', leading: new \Icon('groups')),
					new \Container(
						class: '-sg-paddingnorm',
						children: [
							'Today <strong>'
							. number_format($todayHits->hits)
							. '</strong> hits from <strong>'
							. number_format($todayHits->users)
							. '</strong> users. ',
							'Yesterday <strong>'
							. number_format($yesterdayHits->hits)
							. '</strong> hits from <strong>'
							. number_format($yesterdayHits->users)
							. '</strong> users.'
						]
					),
					new \Table(
						caption: 'Current online user',
						header: [
							'no' => '',
							'IP',
							'profile -center' => '',
							'Name',
							'comming -date' => 'Coming',
							'access -date' => 'Access',
							'amt hits' => 'Hits',
							'Browser/Host',
							'ban -center' => $this->right->fullView
								? '<a class="sg-action" href="'
									. \Url::link('admin/user/ban..list')
									. '" data-rel="box" data-width = "full">Ban</a>'
								: ''
						],
						children: array_map(function ($rs) {
							static $no = 0;
							$full_ip = $rs->ip;
							$show_ip = $this->right->fullView
								? $full_ip
								: sg_sub_ip($full_ip);
							$current_date = date('Y-m-d');

							return [
								++$no,
								$this->right->fullView
									? new \Button(
										href: \Url::link('stats/list', ['ip' => $full_ip]),
										text: $show_ip
									)
									: $show_ip,
								$rs->username && user_access('access user profiles')
									? ($rs->uid === 1
										? new \ProfilePhoto($rs->username, size: 'sm')
										: new \Button(
											class: 'sg-action',
											href: $rs->uid === 1
												? null
												: \Url::link('profile/' . $rs->uid),
											rel: 'box',
											boxWidth: 640,
											boxType: 'transparent',
											text: new \ProfilePhoto($rs->username, size: 'sm'),
											title: 'User profile'
										))
									: '',
								$this->right->fullView && $rs->name
									? '<a href="'
										. \Url::link('stats/list', ['user' => $rs->uid])
										. '">'
										. $rs->name
										. '</a>'
									: $rs->name,
								date(
									($current_date != date('Y-m-d', $rs->coming) ? 'Y-m-d ' : '')
										. 'H:i:s',
									$rs->coming
								),
								date(
									($current_date != date('Y-m-d', $rs->access) ? 'Y-m-d ' : '')
										. 'H:i:s',
									$rs->access
								),
								number_format($rs->hits),
								$rs->browser . ' ' . ($this->right->fullView ? $rs->host : ''),
								new \Nav(
									children: [
										$this->right->admin
											? new \Button(
												type: 'link',
												class: 'sg-action',
												href: \Url::link('system/ip..location', [
													'ip' => $full_ip
												]),
												rel: 'box',
												icon: new \Icon('place'),
												title: 'ตำแหน่งของ IP',
												boxWidth: 480
											)
											: null,

										$this->right->fullView
											? new \Button(
												type: 'link',
												class: 'sg-action',
												href: \Url::link('admin/user/ban', [
													'ip' => $full_ip,
													'host' => $rs->host
												]),
												icon: new \Icon('block'),
												rel: 'box',
												boxWidth: 900
											)
											: null
									]
								)
							];
						}, \CounterModel::onlineUsers(type: $this->onlineType)) // children
					) // Table
				] // children
			) // Widget
		);
	}

	private function getDayHits(string $date) {
		return \DB::select(
			'SELECT `log_date`, `hits`, `users`
			FROM %counter_day%
			%WHERE%
			ORDER BY `log_date` DESC
			LIMIT 2',
			where: [['`log_date` >= :yesterday', ':yesterday' => $date]]
		);
	}
}
?>
