<?php
/**
 * Admin    :: List of Rate Limit for Signin
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2026-12-14
 * Modified :: 2026-12-25
 * Version  :: 8
 *
 * @uses admin/log/rate
 */

declare(strict_types=1);

namespace Admin;

class AdminLogRate extends \Page {
	function __construct() {
		parent::__construct();
	}

	/**
	 * Right to build page
	 *
	 * return object|bool
	 */
	function rightToBuild(): object|bool {
		return match (true) {
			!is_admin() => error(_HTTP_ERROR_FORBIDDEN, _ERROR_MSG_ACCESS_DENIED),
			default => true
		};
	}

	/**
	 * Build page
	 *
	 * @return object
	 */
	#[\Override]
	public function build(): object {
		return new \Scaffold(
			appBar: new \AppBar(
				title: 'Rate Limit Logs',
				navigator: [
					new \Button(
						href: \Url::link('admin/log/rate/signin'),
						text: 'Signin',
						icon: new \Icon('lock_clock')
					),
					new \Button(
						class: 'sg-action',
						href: \Url::link('admin/log/rate..access'),
						text: 'Access',
						icon: new \Icon('public_off'),
						rel: '#main'
					)
				]
			),
			body: $this->signin()
		);
	}

	/**
	 * List of rate limits
	 */
	public function signin(): object {
		$signinData = $this->getSigninData();
		return new \Widget(
			children: [
				new \Header(
					title: 'Sign in rate limit logs ' . $signinData->count . ' items.',
					leading: new \Icon('lock_clock')
				),
				new \ScrollView(
					child: new \Table(
						header: [
							'no' => '',
							'status -center' => '',
							'',
							'user -fill' => 'User',
							'ip' => 'IP',
							'attemtts -amt' => 'Attempts',
							'start -date -nowrap' => 'Start date',
							'until -date -nowrap' => 'Block until',
							''
						],
						children: array_map(function ($rate) {
							static $no = 0;
							return [
								++$no,
								new \Icon($rate->blockedUntil ? 'block' : 'check'),
								$rate->username
									? new \ProfilePhoto($rate->username, size: 'sm')
									: null,
								$rate->userId
									? $rate->name
										. '<br><small>(ID: '
										. $rate->userId
										. ' '
										. $rate->username
										. ')</small>'
									: $rate->ip,
								$rate->ip,
								$rate->attempts,
								date('Y-m-d H:i:s', $rate->firstAt),
								$rate->blockedUntil
									? date('Y-m-d H:i:s', $rate->blockedUntil)
									: '-',
								new \Nav(
									children: [
										new \Button(
											type: 'link',
											class: 'sg-action',
											href: \Url::link('system/ip..location', [
												'ip' => $rate->ip
											]),
											rel: 'box',
											icon: new \Icon('place'),
											title: 'ตำแหน่งของ IP',
											boxWidth: 480
										),
										new \Button(
											type: 'link',
											class: 'sg-action',
											href: \Url::link('api/admin/rate/limit/signin.delete', [
												'ip' => $rate->ip,
												'user' => $rate->userId
											]),
											icon: new \Icon('cancel'),
											rel: 'none',
											done: 'remove:parent tr',
											confirmTitle: 'ลบรายการ',
											confirmText: 'ต้องการลบรายการนี้ กรุณายืนยัน?'
										)
									]
								)
							];
						}, (array) $signinData->items)
					)
				)
			]
		);
	}

	/**
	 * List of rate limits
	 */
	public function access(): object {
		$accessData = self::getAccessData();

		return new \Widget(
			children: [
				new \Header(
					title: 'Access rate limit logs ' . $accessData->count . ' items.',
					leading: new \Icon('public_off')
				),
				new \ScrollView(
					child: new \Table(
						class: '-center',
						header: [
							'no' => '',
							'',
							'ip' => 'IP',
							'curr-count' => 'Current Count',
							'prev-count' => 'Prev Count',
							'start -date -nowrap' => 'Start date',
							'until -date -nowrap' => 'Block until',
							''
						],
						children: array_map(function ($rate) {
							static $no = 0;
							return [
								++$no,
								new \Icon($rate->blockedUntil ? 'block' : 'check'),
								$rate->ip,
								$rate->currCount,
								$rate->prevCount,
								date('Y-m-d H:i:s', $rate->windowStart),
								$rate->blockedUntil
									? date('Y-m-d H:i:s', $rate->blockedUntil)
									: '-',
								new \Nav(
									children: [
										new \Button(
											type: 'link',
											class: 'sg-action',
											href: \Url::link('system/ip..location', [
												'ip' => $rate->ip
											]),
											rel: 'box',
											icon: new \Icon('place'),
											title: 'ตำแหน่งของ IP',
											boxWidth: 480
										),

										new \Button(
											type: 'link',
											class: 'sg-action',
											href: \Url::link('api/admin/rate/limit/access.delete', [
												'ip' => $rate->ip
											]),
											icon: new \Icon('cancel'),
											rel: 'none',
											done: 'remove:parent tr',
											confirmTitle: 'ลบรายการ',
											confirmText: 'ต้องการลบรายการนี้ กรุณายืนยัน?'
										)
									]
								)
							];
						}, (array) $accessData->items)
					)
				)
			]
		);
	}

	private function getSigninData() {
		return \DB::select(
			'SELECT
			`rate`.`ip`
			, `rate`.`uid` AS `userId`
			, `rate`.`attempts`
			, `rate`.`firstAt`
			, `rate`.`blockedUntil`
			, `user`.`username`
			, `user`.`name`
			FROM %user_attempts% AS `rate`
				LEFT JOIN %users% AS `user` ON `rate`.`uid` = `user`.`uid`
			ORDER BY (`rate`.`uid` = 0) ASC, `rate`.`blockedUntil` DESC, `rate`.`firstAt` ASC'
			// ORDER BY `rate`.`firstAt` ASC'
		);
	}

	private function getAccessData() {
		return \DB::select(
			'SELECT
			`rate`.`windowStart`
			, `rate`.`ip`
			, `rate`.`currCount`
			, `rate`.`prevCount`
			, `rate`.`blockedUntil`
			FROM %system_ratelimit% AS `rate`
			ORDER BY `rate`.`windowStart` ASC'
		);
	}
}
?>
