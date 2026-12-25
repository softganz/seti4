<?php
/**
 * System  :: Show IP Page
 * Author  :: Little Bear<softganz@gmail.com>
 * Created :: 2026-03-04
 * Modify  :: 2026-12-24
 * Version :: 4
 *
 * @uses system/ip
 */

class SystemIp extends Page {
	/**
	 * Right to build page
	 *
	 * return object|bool
	 */
	function rightToBuild(): object|bool {
		return true;
	}

	/**
	 * Build page
	 *
	 * @return string
	 */
	#[\Override]
	function build(): string {
		// Check for shared internet/proxy headers first
		$ip = @$_SERVER['HTTP_CLIENT_IP'];
		if (filter_var($ip, FILTER_VALIDATE_IP)) {
			return $ip;
		}

		// Check for IP addresses from a chain of proxies
		$forward = @$_SERVER['HTTP_X_FORWARDED_FOR'];
		if (filter_var($forward, FILTER_VALIDATE_IP)) {
			return $forward;
		}

		// Fallback to the immediate remote address
		return $_SERVER['REMOTE_ADDR'];
	}

	/**
	 * Show IP location and map
	 *
	 * @return object
	 * @uses system/ip..location?ip=7.00,100.00
	 */
	function location(): object {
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

			// Validated coordinates for the free Google Maps embed (fixed pin, no API key)
			$mapLat = is_numeric($lat) ? (float) $lat : 0.0;
			$mapLon = is_numeric($lon) ? (float) $lon : 0.0;
			$hasMap = $mapLat !== 0.0 || $mapLon !== 0.0;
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
								[
									'ภูมิภาค/เมือง',
									htmlspecialchars($data['region'] ?? '-')
									. ' / '
									. htmlspecialchars($data['city'] ?? '-')
								],
								['ISP/องค์กร', htmlspecialchars($data['org'] ?? '-')],
								[
									'พิกัด',
									htmlspecialchars($lat) . ',' . htmlspecialchars($lon)
								],
								['เขตเวลา', htmlspecialchars($data['timezone'] ?? '-')]
							]
						),
					$data['bogon'] || !$hasMap
						? null
						: new \Container(
							class: '-p-16',
							children: [
								new \DOM([
									'iframe',
									'class' => '',
									'children' => [],
									'src' =>
										'https://www.google.com/maps?q='
										. $mapLat
										. ','
										. $mapLon
										. '&z=12&output=embed',
									'width' => '100%',
									'height' => 350,
									'style' => 'border:0;width:100%;max-width:100%',
									'loading' => 'lazy',
									'referrerpolicy' => 'no-referrer-when-downgrade',
									'allowfullscreen' => '',
									'title' => 'แผนที่ตำแหน่ง IP: ' . $ip
								]),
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
