<?php
/**
 * System   :: Issue Home Page
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2022-10-14
 * Modified :: 2026-12-08
 * Version  :: 28
 *
 * @uses system/issue
 */

declare(strict_types=1);

namespace System;

class SystemIssueHome extends \Page {
	public ?string $issueType = null;
	public ?int $status = null;
	public ?string $host = null;
	public int $items = 1000;
	public object $right;

	function __construct() {
		parent::__construct([
			'issueType' => \Request::all('type'),
			'status' => \Request::all('status'),
			'host' => \Request::all('host'),
			'items' => \Request::all('items', 'int', $this->items),
			'right' => (object) [
				'access' => is_admin()
			]
		]);
	}

	/**
	 * Right to build
	 *
	 * @return object|boolean
	 */
	function rightToBuild(): object|bool {
		return match (true) {
			!$this->right->access => error(_HTTP_ERROR_FORBIDDEN, 'Access Denied'),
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
		head('googlead', '<script></script>');

		$dbs = $this->getData();

		return new \Scaffold(
			appBar: new \AppBar(
				title: '<span id="issue-count">'
					. $dbs->count
					. '</span>'
					. ' Issues Report @<span id="load-time">'
					. date('H:i:s')
					. '</span>',
				trailing: $this->trailing()
			), // AppBar
			script: $this->script(),
			body: new \Container(
				id: 'system-issue-list',
				class: 'system-issue-list',
				children: [
					empty($this->host) ? $this->domainCount() : null,
					new \Widget(
						children: array_map(function ($item) {
							// Convert description
							if (preg_match('/^[\[\{]/', $item->description)) {
								$descriptionList = json_decode($item->description);
								$description =
									'<details class="-description"><summary>Description: '
									. array_values((array) $descriptionList)[0]
									. '</summary>Message: <ul>' // . '<li>' . implode('</li><li>',  array_values((Array) $descriptionList)) . '</li>'
									. implode(
										'',
										array_map(
											function ($desc, $key) {
												return '<li>' . $key . ': ' . $desc . '</li>';
											},
											array_values((array) $descriptionList),
											array_keys((array) $descriptionList)
										)
									)
									. '</ul>'
									. '</details>';
							} elseif ($item->description) {
								$description =
									'<details class="-description"><summary>Description: '
									. preg_replace('/(<\/li>.*)/', '', $item->description)
									. '</li></ul></summary>Message : '
									. $item->description
									. '</details>';
							} else {
								$description = '';
							}

							$link =
								$item->host
								. $item->path
								. ($item->query ? '?' . $item->query : '');

							return new \Card(
								class: '-error-'
									. str_replace(' ', '-', strtolower($item->issueType ?? '')),
								children: [
									new \Header(
										title: $item->issueType,
										leading: new \Icon($this->issueIcon($item->issueType)),
										subTitle: '@' . $item->reportDate,
										trailing: new \Nav(
											children: [
												$item->status == _COMPLETE
													? null
													: new \Button(
														type: 'link',
														href: \Url::link(
															'api/system/issue/close/' . $item->issueId
														),
														icon: new \Icon('done'),
														class: 'sg-action',
														rel: 'none',
														done: 'remove:parent .widget-card',
														confirmTitle: 'Close Issue',
														confirmText: 'ได้ดำเนินการแก้ไขปัญหานี้เรียบร้อยแล้ว กรุณายืนยัน?'
													), // Button
												new \Button(
													type: 'link',
													href: \Url::link('system/issue/' . $item->issueId),
													icon: new \Icon('find_in_page'),
													class: 'sg-action',
													rel: 'box',
													boxWidth: 'full'
												), // Button
												new \Button(
													type: 'link',
													href: $this->createTargetUrl($item),
													icon: new \Icon('public'),
													target: '_blank'
												), // Button
												new \Button(
													type: 'link',
													class: 'sg-action',
													href: \Url::link(
														'api/system/issue/delete/' . $item->issueId
													),
													icon: new \Icon('delete'),
													rel: 'none',
													done: 'remove:parent .widget-card',
													confirmTitle: 'Delete Issue',
													confirmText: 'ต้องการลบรายการนี้ออกจากระบบ กรุณายืนยัน?'
												)
											]
										)
									),
									new \ScrollView([
										'child' => new \Column(
											class: '-sg-paddingnorm -nowrap',
											children: [
												'<b>Host: '
												. '<a href="'
												. $item->host
												. '" target="_blank">'
												. $item->host
												. '</a></b>',
												'<b>Link : </b><a href="'
												. $link
												. '" target="_blank">'
												. $link
												. '</a>',
												$item->reportBy ? 'By : ' . $item->reportBy : null,
												'Referer : <a href="'
												. $item->referer
												. '" target="_blank">'
												. $item->referer
												. '</a>',
												'Agent : ' . $item->agent,
												$description,
												$item->data
													? '<details class="-descdataription"><summary>Data: '
														. number_format(strlen($item->data))
														. ' chars.</summary><div class="widget-scrollview"><pre style="white-space: pre-wrap">'
														. $item->data
														. '</pre></div></details>'
													: ''
											]
										) // Column
									]) // ScrollView
								] // children
							);
						}, $dbs->items)
					)
				]
			)
		);
	}

	/**
	 * Render domain count
	 *
	 * @return object
	 */
	function domainCount(): object {
		return new \Table(
			header: ['Domain', 'error-count -amt' => 'Error Count'],
			children: array_map(
				function ($domain) {
					return [
						new \Button([
							'href' => \Url::link('system/issue', [
								'type' => $this->issueType,
								'host' => $domain->host
							]),
							'text' => $domain->host
						]),
						number_format($domain->amt)
					];
				},
				(array) \DB::select(
					'SELECT `issue`.`host`, COUNT(*) `amt`
					FROM %system_issue% `issue`
					%WHERE%
					GROUP BY `issue`.`host`',
					where: [
						['`issue`.`status` != :status', ':status' => _COMPLETE],
						$this->issueType
							? [
								'`issue`.`issueType` = :issueType',
								':issueType' => $this->issueType
							]
							: null
					]
				)->items
			)
		);
	}

	/**
	 * Get all data
	 *
	 * @return object
	 */
	private function getData(): object {
		return \DB::select(
			'SELECT *
			FROM %system_issue% `issue`
			%WHERE%
			ORDER BY `issueId` DESC
			LIMIT $ITEMS$',
			where: [
				$this->status === 'all'
					? null
					: ['`issue`.`status` != :complete', ':complete' => _COMPLETE],
				$this->issueType
					? [
						'`issue`.`issueType` = :issueType',
						':issueType' => $this->issueType
					]
					: null,
				$this->host ? ['`issue`.`host` = :host', ':host' => $this->host] : null
			],
			var: [
				'$ITEMS$' => $this->items
			]
		);
	}

	/**
	 * Render appbar trailing
	 *
	 * @return object
	 */
	private function trailing(): object {
		return new \Row([
			'crossAxisAlignment' => 'center',
			'children' => [
				new \Form(
					class: 'form-report',
					action: \Url::link('system/issue'),
					method: 'GET',
					children: [
						'status' => [
							'type' => 'checkbox',
							'onChange' => 'submit',
							'value' => $this->status,
							'choices' => ['all' => 'All']
						],
						'type' => [
							'type' => 'select',
							'onChange' => 'submit',
							'value' => $this->issueType,
							'choices' => array_merge(
								['' => 'All'],
								(array) \DB::select(
									'SELECT `issueType`
									FROM %system_issue%
									WHERE `issueType` IS NOT NULL
									GROUP BY `issueType`
									ORDER BY `issueType` ASC',
									key: 'issueType',
									value: 'issueType'
								)->items
							)
						],
						'host' => $this->host
							? ['type' => 'hidden', 'value' => $this->host]
							: null
					] // children
				),
				new \Button(
					type: 'secondary',
					class: 'sg-action',
					href: \Url::link('api/system/issue/close/*', [
						'type' => $this->issueType,
						'host' => $this->host,
						'status' => $this->status
					]),
					rel: 'notify',
					done: 'reload',
					icon: new \Icon('done_all'),
					confirmTitle: 'ล้างรายการ',
					confirmText: 'ต้องการเปลี่ยนสถานะทุกรายการให้เป็นเรียบร้อย กรุณายืนยัน?'
				), // Button
				new \Button(
					type: 'secondary',
					id: 'auto-refresh-toggle',
					title: 'Auto refresh: Off',
					icon: new \Icon('autorenew')
				), // Button
				new \Button(
					type: 'secondary',
					// class: 'sg-action',
					href: \Url::link('system/issue', [
						'type' => $this->issueType,
						'host' => $this->host,
						'status' => $this->status
					]),
					// rel: '#main',
					icon: new \Icon('refresh')
				) // Button
			] // children
		]);
	}

	/**
	 * Get issue icon
	 *
	 * @param string|null $issueType
	 * @return string
	 */
	private function issueIcon(?string $issueType): string {
		$icons = [
			'Fatal Error' => 'dangerous',
			'Create user' => 'person_add',
			'Password request' => 'passkey',
			'Database Connection' => 'dangerous',
			'Other' => 'priority_high'
		];

		return array_key_exists($issueType, $icons)
			? $icons[$issueType]
			: $icons['Other'];
	}

	private function showCreateUserInfo(object $item) {
		return $item->description;
	}

	/**
	 * Create target url
	 *
	 * @param object $item
	 * @return string
	 */
	private function createTargetUrl(object $item): string {
		$url = '';
		switch ($item->issueType) {
			case 'Create user':
			case 'Create user - waiting':
				$userInfo = json_decode($item->description);
				$url = $item->host . '/profile/' . $userInfo->id;
				break;

			case 'Add students':
				$projectInfo = json_decode($item->description);
				$url =
					$item->host
					. '/project/'
					. $projectInfo->projectId
					. '/info.student/'
					. $projectInfo->serieNo;
				break;

			default:
				$url =
					$item->host . $item->path . ($item->query ? '?' . $item->query : '');
				break;
		}
		return $url;
	}

	/**
	 * Main script
	 *
	 * @return string
	 */
	private function script(): string {
		return '<script>
			(function() {
				let loading = false;
				let timer = null;

				function updateIssueCount() {
					$("#issue-count").text($("#system-issue-list .widget-card").length);
				}

				function refreshMain() {
					if (loading) return;
					loading = true;
					$.ajax({url: window.location.href, dataType: "html"})
						.done(function(html) {
							let $page = $("<div>").append($.parseHTML(html, document, false));
							let $main = $page.find("#main");
							$("#main").html($main.length ? $main.html() : html);
							$("#load-time").text(new Date().toTimeString().slice(0, 8));
							updateIssueCount();
						})
						.always(function() { loading = false; });
				}

				function setAutoRefresh(on) {
					if (on && !timer) timer = setInterval(refreshMain, 5000);
					if (!on && timer) { clearInterval(timer); timer = null; }
					$("#auto-refresh-toggle")
						.attr("title", on ? "Auto refresh: On" : "Auto refresh: Off")
						.css("opacity", on ? 1 : 0.4);
				}

				$(document).off("click.autoRefresh").on("click.autoRefresh", "#auto-refresh-toggle", function(e) {
					e.preventDefault();
					setAutoRefresh(!timer);
				});

				updateIssueCount();
				setAutoRefresh(false);
			})();
		</script>';
	}
}
?>
