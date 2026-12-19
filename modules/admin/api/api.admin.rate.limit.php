<?php
/**
 * Admin    :: Rate Limit API
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2026-12-19
 * Modified :: 2026-12-19
 * Version  :: 1
 *
 * @param string $action
 *
 * @uses api/admin/rate/limit
 */

declare(strict_types=1);

namespace Admin\Apis;

use Admin\Models\AdminRateLimitModel;

class AdminRateLimitApi extends \PageApi {
	function __construct(?string $action = null) {
		parent::__construct([
			'action' => $action
		]);
	}

	/**
	 * Right to build page
	 *
	 * return object|bool
	 */
	function rightToBuild(): object|bool {
		return match (true) {
			!i()->ok => error(_HTTP_ERROR_FORBIDDEN, _ERROR_MSG_ACCESS_DENIED),
			default => true
		};
	}

	public function accessDelete() {
		$ip = \Request::all('ip');

		AdminRateLimitModel::deleteAccess(ip: $ip);

		return apiSuccess('ลบรายการเรียบร้อย');
	}

	public function signinDelete() {
		$ip = \Request::all('ip');
		$userId = \Request::all('user', 'int');

		AdminRateLimitModel::deleteSignin(ip: $ip, userId: $userId);

		return apiSuccess('ลบรายการเรียบร้อย');
	}
}
?>
