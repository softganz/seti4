<?php
/**
 * Admin    :: List of Rate Limit for Signin
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2026-12-14
 * Modified :: 2026-12-14
 * Version  :: 1
 *
 * @uses admin/log/rate/access
 */

declare(strict_types=1);

namespace Admin;

class AdminLogRateSignin extends \Page {
	function __construct() {
		parent::__construct();
	}

	/**
	 * Build page
	 *
	 * @return object
	 */
	#[\Override]
	function build(): object {
		$data = $this->data();

		return new \Scaffold(
			appBar: new \AppBar(title: 'Sign In Rate Limit'),
			body: $this->list($data->items)
		);
	}

	private function data() {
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
			ORDER BY `rate`.`firstAt` ASC'
		);
	}

	/**
	 * List of rate limits
	 */
	private function list(array $data): object {
		return new \ScrollView(
			child: new \Table(
				class: '-center',
				header: [
					'no' => '',
					'',
					'start' => 'Start date',
					'ip' => 'IP',
					'',
					'curr-count' => 'User',
					'Attempts',
					'until -date' => 'Block until',
					''
				],
				children: array_map(function ($rate) {
					static $no = 0;
					return [
						++$no,
						new \Icon($rate->blockedUntil ? 'block' : 'check'),
						date('Y-m-d H:i:s', $rate->firstAt),
						$rate->ip,
						$rate->username ? new \ProfilePhoto($rate->username) : null,
						$rate->userId ? $rate->name : 'ALL',
						$rate->attempts,
						$rate->blockedUntil
							? date('Y-m-d H:i:s', $rate->blockedUntil)
							: '-',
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
					];
				}, (array) $data)
			)
		);
	}
}
?>
