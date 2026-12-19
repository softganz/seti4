<?php
/**
 * Admin    :: Rete Limit Model
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2026-12-19
 * Modified :: 2026-12-19
 * Version  :: 1
 *
 * @uses import('model:admin.rate.limit.php')
 * @uses new AdminRateLimitModel([])
 * @uses AdminRateLimitModel::function($conditions)
 */

declare(strict_types=1);

namespace Admin\Models;

class AdminRateLimitModel {
	/**
	 * Delete access limit
	 *
	 * @param string $ip
	 * @return boolean
	 */
	public static function deleteAccess(string $ip): bool {
		try {
			\DB::query(
				'DELETE FROM %system_ratelimit% WHERE `ip` = :ip LIMIT 1',
				var: [':ip' => $ip]
			);
		} catch (\Exception $exception) {
			throw new \Exception($exception->getMessage(), $exception->getCode());
		}

		return true;
	}

	/**
	 * Delete signin limit
	 *
	 * @param string $ip
	 * @param int $userId
	 * @return boolean
	 */
	public static function deleteSignin(string $ip, int $userId): bool {
		try {
			\DB::query(0
				'DELETE FROM %user_attempts% WHERE `ip` = :ip AND `uid` = :userId LIMIT 1',
				var: [':ip' => $ip, ':userId' => $userId]
			);
		} catch (\Exception $exception) {
			throw new \Exception($exception->getMessage(), $exception->getCode());
		}

		return true;
	}
}
?>
