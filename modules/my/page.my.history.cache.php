<?php
/**
 * My       :: Current Cache
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2026-12-22
 * Modified :: 2026-12-26
 * Version  :: 5
 *
 * @uses my/history/cache
 */

declare(strict_types=1);

namespace My;

use My\Widgets\MySidebarWidget;

class MyHistoryCache extends \Page {
	/**
	 * Right to build
	 *
	 * @return object|true
	 */
	function rightToBuild(): object|true {
		return match (true) {
			!i()->ok => new \SignForm(),
			default => true
		};
	}

	/**
	 * Undocumented function
	 *
	 * @return object
	 */
	function build(): object {
		return new \Scaffold(
			appBar: new \AppBar(
				title: 'My Current Login @' . i()->name,
				leading: new \Icon('tv_signin')
			),
			sideBar: new MySidebarWidget(),
			body: new \Widget(
				children: [
					new \Header(
						title: 'My Current Login',
						leading: new \Icon('tv_signin')
					),
					new \Table(
						header: [
							'no' => '',
							'current -center' => '',
							'ip -center' => 'IP',
							'created -date' => 'เมื่อ',
							'lastest -date' => 'หมดอายุ',
							'days -center' => 'คงเหลือ',
							''
						],
						children: array_map(function ($cache) {
							static $no = 0;
							return [
								++$no,
								$cache->ip === i()->ip ? new \Icon('run_circle') : null,
								$cache->ip,
								sg_date($cache->created, 'ว ดด ปปปป H:i:s'),
								sg_date($cache->expire, 'ว ดด ปปปป H:i:s'),
								sg_remain2day($cache->expire - time()),
								new \Nav(
									children: [
										new \Button(
											type: 'link',
											class: 'sg-action',
											href: \Url::link('system/ip..location', [
												'ip' => $cache->ip
											]),
											rel: 'box',
											icon: new \Icon('place'),
											title: 'ตำแหน่งของ IP',
											boxWidth: 480
										),
										new \Button(
											type: 'link',
											class: 'sg-action',
											href: \Url::link('api/my/cache/remove', [
												'cache' => $cache->token
											]),
											icon: new \Icon('cancel'),
											rel: 'none',
											done: 'remove:parent tr',
											confirmTitle: 'ลบการเข้าใช้งาน',
											confirmText: 'การลบการใช้งานรายการนี้ จะทำการ logout ออกจากเครื่องปลายทางทันที<br><br>ต้องการลบรายการนี้หรือไม่ กรุณายืนยัน?'
										)
									]
								)
							];
						}, \Cache::getByCondition(
							username: i()->username,
							sortDirection: 'ASC'
						)->items) // children
					) // Table
				]
			)
		);
	}
}
?>
