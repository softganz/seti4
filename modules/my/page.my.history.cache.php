<?php
/**
 * My       :: Current Cache
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2026-12-22
 * Modified :: 2026-12-23
 * Version  :: 3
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
								new \Nav(
									children: [
										new \Button(
											type: 'link',
											class: 'sg-action',
											href: \Url::link('my/history/cache..ip.location', [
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

	function ipLocation() {
		$ip = \Request::get('ip');

		if (empty($ip)) {
			return error(_HTTP_ERROR_BAD_REQUEST, 'ไม่ระบุ IP');
		}

		if (!filter_var($ip, FILTER_VALIDATE_IP)) {
			return error(_HTTP_ERROR_BAD_REQUEST, 'รูปแบบ IP ไม่ถูกต้อง');
		}

		try {
			$json = @file_get_contents("https://ipinfo.io/{$ip}/json");
			if ($json === false) {
				return error(
					_HTTP_ERROR_SERVER_ERROR,
					'ไม่สามารถเชื่อมต่อบริการ IP location'
				);
			}

			$data = json_decode($json, true);
			if (!$data || isset($data['error'])) {
				return error(_HTTP_ERROR_BAD_REQUEST, 'ไม่พบข้อมูลตำแหน่งของ IP นี้');
			}

			$loc = explode(',', $data['loc'] ?? '0,0');
			$lat = $loc[0] ?? '0';
			$lon = $loc[1] ?? '0';
		} catch (\Throwable $e) {
			return error(_HTTP_ERROR_SERVER_ERROR, $e->getMessage());
		}

		return new \Scaffold(
			appBar: new \AppBar(
				title: 'IP Location',
				leading: _HEADER_BACK,
				boxHeader: true
			),
			body: new \Column(
				children: [
					new \Header(
						title: 'ตำแหน่งของ IP: ' . htmlspecialchars($ip),
						leading: new \Icon('place')
					),
					$data['bogon']
						? new \Container(
							class: '-sg-text-center',
							child: 'Local IP Address'
						)
						: new \Table(
							children: [
								['ประเทศ', htmlspecialchars($data['country'] ?? '-')],
								['ภูมิภาค', htmlspecialchars($data['region'] ?? '-')],
								['เมือง', htmlspecialchars($data['city'] ?? '-')],
								['ISP / องค์กร', htmlspecialchars($data['org'] ?? '-')],
								['ละติจูด', htmlspecialchars($lat)],
								['ลองจิจูด', htmlspecialchars($lon)],
								['เขตเวลา', htmlspecialchars($data['timezone'] ?? '-')]
							]
						),
					$data['bogon']
						? null
						: new \Container(
							class: '-p-16',
							children: [
								new \Nav(
									mainAxisAlignment: 'center',
									class: '-p-16',
									children: [
										new \Button(
											type: 'primary',
											href: 'https://www.google.com/maps/place/'
												. htmlspecialchars($lat)
												. ','
												. htmlspecialchars($lon),
											target: '_blank',
											icon: new \Icon('place'),
											text: 'ดูใน Google Map'
										)
									]
								),
								'ความแม่นยำของพิกัดมักระดับเมือง ไม่ใช่ระดับบ้านหรือบุคคล และ IP บางตัวอาจเป็น VPN / Proxy / มือถือทำให้ตำแหน่งคลาดเคลื่อนได้'
							]
						)
				]
			)
		);
	}
}
?>
