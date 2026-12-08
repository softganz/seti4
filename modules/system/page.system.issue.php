<?php
/**
 * System   :: Sysem Issue Page Controller
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2022-10-20
 * Modified :: 2026-12-08
 * Version  :: 4
 *
 * @param int $issueId
 * @param string $action
 *
 * @uses module[/{id}/{action}/{tranId}]
 */

declare(strict_types=1);

namespace System;

class SystemIssue extends \PageController {
	public ?int $issueId;

	function __construct($issueId = null, $action = null) {
		if (empty($issueId) && empty($action)) {
			$action = 'home';
		} elseif ($issueId && empty($action)) {
			$action = 'view';
		}
		parent::__construct([
			'issueId' => $issueId,
			'action' => 'system.issue.' . $action,
			'args' => func_get_args(),
			'info' => is_numeric($issueId) ? $this->getIssue((int) $issueId) : null
		]);
	}

	public function getIssue(int $issueId) {
		return \DB::select(
			'SELECT *
			FROM %system_issue%
			WHERE `issueId` = :issueId
			LIMIT 1',
			var: [':issueId' => $issueId]
		);
	}
}
?>
