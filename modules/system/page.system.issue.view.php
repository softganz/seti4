<?php
/**
 * Sysgtem  :: Issue View
 * Created  :: 2022-10-20
 * Modified :: 2025-12-08
 * Version  :: 4
 *
 * @param object $issueInfo
 *
 * @uses system/issue/{issueId}
 */

declare(strict_types=1);

namespace System;

class SystemIssueView extends \Page {
	public ?int $issueId;
	public object $issueInfo;
	public object $right;

	function __construct($issueInfo = null) {
		parent::__construct([
			'issueId' => $issueInfo->issueId,
			'issueInfo' => $issueInfo,
			'right' => (object) [
				'access' => is_admin()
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
			!$this->right->access => error(
				_HTTP_ERROR_FORBIDDEN,
				_ERROR_MSG_ACCESS_DENIED
			),
			default => true
		};
	}

	function build() {
		return new \Scaffold(
			appBar: new \AppBar(
				title: 'Issue Information',
				leading: _HEADER_BACK,
				boxHeader: true,
				trailing: new \Row(
					style: 'padding: 0 16px 0 0;',
					child: new \Button(
						type: 'link',
						href: url('api/system/issue/close/' . $this->issueId),
						icon: new \Icon('done'),
						class: 'sg-action',
						rel: 'none',
						done: 'close | load',
						confirmTitle: 'Close Issue',
						confirmText: 'ได้ดำเนินการแก้ไขปัญหานี้เรียบร้อยแล้ว กรุณายืนยัน?'
					) // Button,
				) // Row
			), // AppBar
			body: new \ScrollView(
				child: new \Table(
					children: array_map(
						function ($item, $key) {
							if ($key === 'host') {
								$item =
									'<a href="' . $item . '" target="_blank">' . $item . '</a>';
							}
							return [
								$key,
								new \ScrollView(
									// style: 'width: 100%;',
									child: is_string($item)
										? '<pre style="white-space: pre-wrap;">' . $item . '</pre>'
										: $item
								)
							];
						},
						(array) $this->issueInfo,
						array_keys((array) $this->issueInfo)
					)
				) // Table
			) // Widget
		);
	}
}
?>
