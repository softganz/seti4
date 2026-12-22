<?php
/**
 * My       :: Cache API
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2026-12-22
 * Modified :: 2026-12-22
 * Version  :: 1
 *
 * @param string $action
 *
 * @uses api/my/cache
 */

declare(strict_types=1);

namespace My\Apis;

class MyCacheApi extends \PageApi {
	function __construct($action = null) {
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

	/**
	 * Remove my cache
	 *
	 * @return object
	 * @uses api/my/cache/remove?cache={cacheId}&confirm=yes
	 */
	function remove(): object {
		$cacheId = \Request::get('cache');

		if (empty($cacheId)) {
			return apiError(_HTTP_ERROR_BAD_REQUEST, 'ไม่ระบุรายการ');
		}
		if (!\SG\confirm()) {
			return apiError(_HTTP_ERROR_BAD_REQUEST, 'ไม่ยืนยัน');
		}

		\Cache::clear(cacheId: $cacheId, username: i()->username);

		return apiSuccess('ลบรายการเรียบร้อย');
	}
}
?>
