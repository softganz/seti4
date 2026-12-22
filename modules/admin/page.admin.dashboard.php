<?php
/**
 * iBuy     :: Admin Dashboard Page
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2026-12-21
 * Modified :: 2026-12-21
 * Version  :: 2
 *
 * @uses ibuy/admin/dashboard
 * @uses ibuy/admin/dashboard..content (AJAX fragment for PageLoader / Refresh)
 */

declare(strict_types=1);

namespace Admin;

// use Ibuy\Widgets\IbuyAdminDashboardSidebarWidget;

class AdminDashboard extends \Page {
	protected object $right;

	/** Pastel palette shared by member level cards and the donut chart, in price->sale key order. */
	private const LEVEL_COLORS = [
		'#7aa5d2',
		'#8fc1a9',
		'#e3b505',
		'#d98cb3',
		'#9b8cd9',
		'#6bb8b0',
		'#e08a5a',
		'#a3b18a'
	];

	private const YEAR_COLORS = ['#1976d2', '#9e9e9e', '#cfcfcf'];

	function __construct() {
		parent::__construct([
			'right' => (object) [
				'admin' => is_admin()
			]
		]);
	}

	/**
	 * Right to build
	 *
	 * @return object|boolean
	 */
	function rightToBuild(): object|bool {
		if (!$this->right->admin) {
			return error(_HTTP_ERROR_FORBIDDEN, _ERROR_MSG_ACCESS_DENIED);
		}

		return true;
	}

	/**
	 * Build page
	 *
	 * return object
	 */
	#[\Override]
	function build(): object {
		return new \Scaffold(
			appBar: new \AppBar(
				title: 'Dashboard Administrator',
				leading: new \Icon('admin_panel_settings')
			),
			// sideBar: new IbuyAdminDashboardSidebarWidget(active: 'dashboard'),
			body: new \Widget(children: [$this->content()])
		);
	}

	/**
	 * Dashboard content fragment.
	 *
	 * Loaded directly as a full page via build(), or via AJAX
	 * (ibuy/admin/dashboard..content) when embedded in the admin home
	 * page through PageLoader. The Refresh button reloads only this
	 * fragment.
	 *
	 * @return object
	 */
	function content(): object {
		$data = $this->getData();

		return new \Container(
			id: 'admin-dashboard',
			class: 'admin-dashboard',
			children: [
				$this->headerRow(),
				// $this->pendingCards($data),
				// $this->todayCards($data),
				// $this->memberLevelCards($data),
				// $this->salesChartCard($data),
				$this->passwordChart($data),
				$this->cacheChart($data),
				'<style>
				.admin-dashboard {
					display: flex; flex-wrap: wrap; gap: 16px;
					>.widget-header {flex: 0 0 100%;}
					>.-donut-chart {
						flex: 0 0 300px; border-radius: 16px;
					}
				}
				</style>'
			]
		);
	}

	private function headerRow(): object {
		return new \Header(
			title: 'Dashboard',
			leading: new \Icon('insights'),
			subTitle: 'อัปเดตล่าสุด ' . sg_date(time(), 'd-m-ปปปป H:i:s'),
			trailing: new \Button(
				type: 'secondary',
				class: 'sg-action dashboard-refresh',
				href: \Url::link('admin/dashboard..content'),
				icon: new \Icon('refresh'),
				text: 'Refresh',
				rel: 'replace:#admin-dashboard'
			)
		);
	}

	/**
	 * Pending work cards (4).
	 */
	private function pendingCards(object $data): object {
		$cards = [
			[
				'title' => 'แจ้งชำระเงินรอยืนยัน',
				'value' => $data->pendingPayment,
				'icon' => 'attach_money',
				'activeClass' => '-alert-red',
				'href' => \Url::link('ibuy/admin/order')
			],
			[
				'title' => 'Order รอยืนยัน',
				'value' => $data->pendingOrder,
				'icon' => 'order_approve',
				'activeClass' => '-alert-orange',
				'href' => \Url::link('ibuy/admin/order')
			],
			[
				'title' => 'Order ค้างส่ง',
				'value' => $data->pendingShip,
				'icon' => 'local_shipping',
				'activeClass' => '-alert-yellow',
				'href' => \Url::link('ibuy/admin/order')
			],
			[
				'title' => 'สมาชิกยังไม่กำหนดราคา',
				'value' => $data->memberNotSet,
				'unit' => 'คน',
				'icon' => 'person_add',
				'activeClass' => '-alert-gray',
				'href' => \Url::link('ibuy/admin/member', ['role' => 'notSet'])
			]
		];

		return new \Row(
			class: '-gap-8 dashboard-cards -pending',
			children: array_map(
				fn(array $card): object => $this->statCard(
					title: $card['title'],
					value: number_format((int) $card['value']),
					unit: $card['unit'] ?? null,
					icon: $card['icon'],
					href: $card['href'],
					class: ((int) $card['value'] > 0 ? $card['activeClass'] : '-ok')
						. ' dashboard-card'
				),
				$cards
			)
		);
	}

	/**
	 * Today / totals cards (3).
	 */
	private function todayCards(object $data): object {
		$cards = [
			[
				'title' => 'Order วันนี้',
				'value' => number_format((int) $data->todayOrders),
				'icon' => 'shopping_cart',
				'href' => \Url::link('ibuy/admin/order')
			],
			[
				'title' => 'ยอดขายวันนี้',
				'value' => number_format((float) $data->todaySales, 2),
				'icon' => 'attach_money',
				'href' => \Url::link('ibuy/admin/order')
			],
			[
				'title' => 'สมาชิกทั้งหมด',
				'value' => number_format((int) $data->totalMembers),
				'unit' => 'คน',
				'icon' => 'people',
				'href' => \Url::link('ibuy/admin/member')
			]
		];

		return new \Row(
			class: '-gap-8 dashboard-cards -today',
			children: array_map(
				fn(array $card): object => $this->statCard(
					title: $card['title'],
					value: $card['value'],
					unit: $card['unit'] ?? null,
					icon: $card['icon'],
					href: $card['href'],
					class: 'dashboard-card'
				),
				$cards
			)
		);
	}

	/**
	 * Member level cards (8), one per price->sale key.
	 */
	private function memberLevelCards(object $data): object {
		$cards = [];
		foreach ($data->levels as $index => $level) {
			$cards[] = new \Button(
				type: 'link',
				class: 'dashboard-level-card',
				href: \Url::link('ibuy/admin/member', ['role' => $level->key]),
				style: '--level-color: '
					. self::LEVEL_COLORS[$index % count(self::LEVEL_COLORS)],
				text: new \Widget(
					children: [
						new \Container(class: '-level-bar', child: ''),
						new \Container(class: '-level-label', child: $level->label),
						new \Container(
							class: '-level-value',
							children: [
								number_format((int) $level->count),
								new \Container(
									class: '-level-unit',
									tagName: 'span',
									child: 'คน'
								)
							]
						)
					]
				)
			);
		}

		return new \Row(class: '-gap-8 dashboard-cards -levels', children: $cards);
	}

	/**
	 * Monthly sales: 3 year total cards above the line chart.
	 */
	private function salesChartCard(object $data): object {
		$totalCards = [];
		foreach ($data->years as $index => $year) {
			$change = $year->change;
			$totalCards[] = $this->statCard(
				title: 'ยอดรวมปี ' . $year->year,
				value: number_format((float) $year->total, 2),
				icon: 'attach_money',
				href: \Url::link('ibuy/admin/order'),
				class: 'dashboard-card -year-'
					. $index
					. ($change === null
						? ''
						: ($change >= 0
							? ' -change-up'
							: ' -change-down')),
				subValue: $change === null
					? '-'
					: ($change >= 0 ? '+' : '') . number_format((float) $change, 1) . '%'
			);
		}

		return new \Card(
			class: 'dashboard-chart-card',
			children: [
				new \Header(title: 'ยอดขายรายเดือน', leading: new \Icon('show_chart')),
				new \Row(
					class: '-gap-8 dashboard-cards -year-totals',
					children: $totalCards
				),
				new \Container(
					id: 'dashboard-sales-chart',
					class: 'dashboard-chart',
					attributes: [
						'data-chart' => 'line',
						'data-chart-data' => base64_encode(
							json_encode($this->salesChartData($data), JSON_UNESCAPED_UNICODE)
						)
					],
					child: ''
				)
			]
		);
	}

	/**
	 * Donut chart: member share per price level.
	 */
	private function passwordChart(object $data): object {
		return new \Card(
			class: 'dashboard-chart-card -donut-chart',
			children: [
				new \Header(title: 'Password Type', leading: new \Icon('pie_chart')),
				new \Container(
					id: 'dashboard-member-chart',
					class: 'dashboard-chart',
					attributes: [
						'data-chart' => 'donut',
						'data-chart-data' => base64_encode(
							json_encode(
								$this->passwordChartData($data),
								JSON_UNESCAPED_UNICODE
							)
						)
					],
					child: ''
				)
			]
		);
	}

	/**
	 * Donut chart: member share per price level.
	 */
	private function cacheChart(object $data): object {
		return new \Card(
			class: 'dashboard-chart-card -donut-chart',
			children: [
				new \Header(title: 'Cache Type', leading: new \Icon('pie_chart')),
				new \Container(
					id: 'dashboard-member-chart',
					class: 'dashboard-chart',
					attributes: [
						'data-chart' => 'donut',
						'data-chart-data' => base64_encode(
							json_encode($this->cacheChartData($data), JSON_UNESCAPED_UNICODE)
						)
					],
					child: ''
				)
			]
		);
	}

	private function statCard(
		string $title,
		string $value,
		string $icon,
		string $href,
		string $class = 'dashboard-card',
		?string $subValue = null,
		?string $unit = null
	): object {
		return new \Button(
			type: 'link',
			class: $class,
			href: $href,
			text: new \Widget(
				children: [
					new \Container(
						class: '-card-head',
						children: [
							new \Icon($icon),
							new \Container(class: '-card-title', child: $title)
						]
					),
					new \Container(
						class: '-card-value',
						children: [
							$value,
							$unit !== null
								? new \Container(
									class: '-card-unit',
									tagName: 'span',
									child: $unit
								)
								: null
						]
					),
					$subValue !== null
						? new \Container(class: '-card-sub', child: $subValue)
						: null
				]
			)
		);
	}

	/**
	 * Line chart payload: months Jan-Dec, one series per year.
	 */
	private function salesChartData(object $data): array {
		$months = [
			'ม.ค.',
			'ก.พ.',
			'มี.ค.',
			'เม.ย.',
			'พ.ค.',
			'มิ.ย.',
			'ก.ค.',
			'ส.ค.',
			'ก.ย.',
			'ต.ค.',
			'พ.ย.',
			'ธ.ค.'
		];
		$rows = [];
		foreach ($months as $index => $month) {
			$row = [$month];
			foreach ($data->years as $year) {
				$row[] = (float) ($year->monthly[$index] ?? 0);
			}
			$rows[] = $row;
		}

		return [
			'columns' => array_merge(
				['เดือน'],
				array_map(
					fn(object $year): string => (string) $year->year,
					$data->years
				)
			),
			'rows' => $rows,
			'colors' => self::YEAR_COLORS
		];
	}

	/**
	 * Donut chart payload: member count per price level.
	 */
	private function passwordChartData(object $data): array {
		$rows = [];
		$colors = [];
		foreach ($data->passwordType as $index => $level) {
			$rows[] = [$level->passwordType, (int) $level->count];
			$colors[] = self::LEVEL_COLORS[$index % count(self::LEVEL_COLORS)];
		}

		return [
			'columns' => ['ระดับราคา', 'จำนวนสมาชิก'],
			'rows' => $rows,
			'colors' => $colors
		];
	}

	/**
	 * Donut chart payload: member count per price level.
	 */
	private function cacheChartData(object $data): array {
		$rows = [];
		$colors = [];
		foreach ($data->cacheType as $index => $level) {
			$rows[] = [$level->cacheType, (int) $level->count];
			$colors[] = self::LEVEL_COLORS[$index % count(self::LEVEL_COLORS)];
		}

		return [
			'columns' => ['ระดับราคา', 'จำนวนสมาชิก'],
			'rows' => $rows,
			'colors' => $colors
		];
	}

	/**
	 * All dashboard figures in a handful of queries.
	 *
	 * Sales = SUM(subtotal) from %ibuy_order% excluding cancelled
	 * orders (status != -1), grouped by FROM_UNIXTIME(orderdate).
	 */
	private function getData(): object {
		$now = time();
		$currentYear = (int) date('Y', $now);
		$currentMonth = (int) date('n', $now);
		$todayStart = strtotime(date('Y-m-d', $now));
		$todayEnd = $todayStart + 86400;

		// $pendingPayment =
		// 	(int) (\DB::select(
		// 		'SELECT COUNT(*) AS `total` FROM %ibuy_log%
		// 	WHERE `keyword` = :keyword AND `status` = 20 AND `process` = -1
		// 	LIMIT 1',
		// 		var: [':keyword' => 'order']
		// 	)->total ?? 0);

		// $pendingOrder =
		// 	(int) (\DB::select(
		// 		'SELECT COUNT(*) AS `total` FROM %ibuy_order%
		// 	WHERE `status` = 0 LIMIT 1'
		// 	)->total ?? 0);

		// $pendingShip =
		// 	(int) (\DB::select(
		// 		'SELECT COUNT(*) AS `total` FROM %ibuy_order%
		// 	WHERE `status` IN (0, 10, 30) LIMIT 1'
		// 	)->total ?? 0);

		// $memberNotSet =
		// 	(int) (\DB::select(
		// 		'SELECT COUNT(*) AS `total` FROM %ibuy_customer%
		// 	WHERE `priceType` IS NULL OR `priceType` = :empty LIMIT 1',
		// 		var: [':empty' => '']
		// 	)->total ?? 0);

		// $totalMembers =
		// 	(int) (\DB::select(
		// 		'SELECT COUNT(*) AS `total` FROM %ibuy_customer% LIMIT 1'
		// 	)->total ?? 0);

		// $today = \DB::select(
		// 	'SELECT COUNT(*) AS `orders`, COALESCE(SUM(`subtotal`), 0) AS `sales`
		// 	FROM %ibuy_order%
		// 	WHERE `status` != -1 AND `orderdate` >= :start AND `orderdate` < :end
		// 	LIMIT 1',
		// 	var: [':start' => $todayStart, ':end' => $todayEnd]
		// );

		// $levelCounts = [];
		// foreach (
		// 	\DB::select(
		// 		'SELECT `priceType`, COUNT(*) AS `total` FROM %ibuy_customer%
		// 	WHERE `priceType` IS NOT NULL AND `priceType` != :empty
		// 	GROUP BY `priceType`',
		// 		var: [':empty' => '']
		// 	)->items
		// 	as $row
		// ) {
		// 	$levelCounts[(string) $row->priceType] = (int) $row->total;
		// }

		// $levels = [];
		// foreach ((array) cfg('ibuy')->price->sale as $key => $value) {
		// 	$levels[] = (object) [
		// 		'key' => (string) $key,
		// 		'label' => (string) ($value->label ?? $key),
		// 		'count' => $levelCounts[(string) $key] ?? 0
		// 	];
		// }

		$passwordType = \DB::select(
			'SELECT
				CASE
					WHEN `password` LIKE :argon2id THEN "argon2id"
					WHEN `password` LIKE :pv1 THEN "pv1$$argon2id$"
					ELSE "Legacy"
				END AS `passwordType`,
				COUNT(*) AS `count`
			FROM %users%
			WHERE `password` IS NOT NULL AND `password` != :empty
			GROUP BY `passwordType`',
			var: [
				':argon2id' => '$argon2id$%',
				':pv1' => '$pv1$$argon2id$%',
				':empty' => ''
			]
		)->items;
		// debugMsg($passwordType, 'passwordType');

		$cacheType = \DB::select(
			'SELECT
				CASE
					WHEN `cid` LIKE :jwt THEN "jwt"
					ELSE "token"
				END AS `cacheType`,
				COUNT(*) AS `count`
			FROM %cache%
			GROUP BY `cacheType`',
			var: [
				':jwt' => 'user:eyJ0e%'
			]
		)->items;

		// foreach ((array) cfg('ibuy')->price->sale as $key => $value) {
		// 	$levels[] = (object) [
		// 		'key' => (string) $key,
		// 		'label' => (string) ($value->label ?? $key),
		// 		'count' => $levelCounts[(string) $key] ?? 0
		// 	];
		// }
		// $years = [$currentYear, $currentYear - 1, $currentYear - 2];
		// $monthly = [];
		// foreach (
		// 	\DB::select(
		// 		'SELECT FROM_UNIXTIME(`orderdate`, "%Y") AS `year`
		// 		, FROM_UNIXTIME(`orderdate`, "%m") AS `month`
		// 		, COALESCE(SUM(`subtotal`), 0) AS `sales`
		// 	FROM %ibuy_order%
		// 	WHERE `status` != -1
		// 		AND `orderdate` >= :start AND `orderdate` < :end
		// 	GROUP BY `year`, `month`',
		// 		var: [
		// 			':start' => strtotime($years[2] . '-01-01'),
		// 			':end' => strtotime($currentYear + 1 . '-01-01')
		// 		]
		// 	)->items
		// 	as $row
		// ) {
		// 	$monthly[(int) $row->year][(int) $row->month] = (float) $row->sales;
		// }

		// $yearData = [];
		// $previousTotal = null;
		// foreach ($years as $year) {
		// 	$months = [];
		// 	$total = 0.0;
		// 	for ($month = 1; $month <= 12; $month++) {
		// 		$value = $monthly[$year][$month] ?? 0.0;
		// 		$months[] = $value;
		// 		if ($month <= $currentMonth) {
		// 			$total += $value;
		// 		}
		// 	}
		// 	// % change vs the same Jan..current-month period of the previous year.
		// 	$change = null;
		// 	if ($previousTotal !== null) {
		// 		$change =
		// 			$previousTotal > 0
		// 				? round((($total - $previousTotal) / $previousTotal) * 100, 1)
		// 				: null;
		// 	}
		// 	$yearData[] = (object) [
		// 		'year' => $year,
		// 		'monthly' => $months,
		// 		'total' => $total,
		// 		'change' => $change
		// 	];
		// 	$previousTotal = $total;
		// }

		return (object) [
			'passwordType' => $passwordType,
			'cacheType' => $cacheType
			// 'pendingPayment' => $pendingPayment,
			// 'pendingOrder' => $pendingOrder,
			// 'pendingShip' => $pendingShip,
			// 'memberNotSet' => $memberNotSet,
			// 'totalMembers' => $totalMembers,
			// 'todayOrders' => (int) ($today->orders ?? 0),
			// 'todaySales' => (float) ($today->sales ?? 0),
			// 'levels' => $levels,
			// 'years' => $yearData
		];
	}
}
?>
