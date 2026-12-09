<?php
/**
 * System   :: System API
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2025-02-25
 * Modified :: 2026-12-09
 * Version  :: 5
 *
 * @param ?string $action
 * @param int|string|null $tranId
 *
 * @uses api/system/issue/{action}[/{tranId}]
 */

declare(strict_types=1);

namespace System\Apis;

class SystemIssueApi extends \PageApi {
	public int|string|null $tranId;
	public object $right;

	function __construct(?string $action = null, ?string $tranId = null) {
		parent::__construct([
			'action' => $action,
			'tranId' => $tranId, // int,*
			'right' => (object) [
				'admin' => is_admin()
			]
		]);
	}

	private function _accessDenied() {
		return apiError(_HTTP_ERROR_FORBIDDEN, 'Access Denied');
	}

	public function close(): object {
		if (!$this->right->admin) {
			return $this->_accessDenied();
		}

		$issueId = $this->tranId;
		$issueType = \Request::all('type');
		$host = \Request::all('host');

		if (empty($issueId)) {
			return apiError(_HTTP_ERROR_BAD_REQUEST, 'ไม่มีหมายเลข issue');
		}

		\DB::query(
			'UPDATE %system_issue%
			SET `status` = :status
			%WHERE%',
			where: [
				$issueId === '*'
					? ['`status` = :draft', ':draft' => _START]
					: ['`issueId` = :issueId', ':issueId' => $issueId],
				$issueType
					? ['`issueType` = :issueType', ':issueType' => $issueType]
					: null,
				$host ? ['`host` = :host', ':host' => $host] : null
			], // where
			var: [':status' => _COMPLETE]
		);

		return apiSuccess('Issue was closed.');
	}

	public function delete(): object {
		if (!$this->right->admin) {
			return $this->_accessDenied();
		}

		$issueId = $this->tranId;

		if (empty($issueId)) {
			return apiError(_HTTP_ERROR_BAD_REQUEST, 'ไม่มีหมายเลข issue');
		}

		\DB::query(
			'DELETE FROM %system_issue%
			WHERE `issueId` = :issueId
			LIMIT 1',
			var: [':issueId' => $issueId]
		);

		return apiSuccess('Issue was deleted.');
	}
}
?>
