<?php
/**
 * User     :: Session Fallback Model (rotate legacy sign-in token)
 * Author   :: Little Bear<softganz@gmail.com> + AI Agent
 * Created  :: 2026-12-21
 * Modified :: 2026-12-26
 * Version  :: 2
 */

declare(strict_types=1);

class UserFallbackModel {
	/**
	 * Replace a legacy session token with a token in the current format and move its row, returns the new token
	 */
	public static function rotateSessionToken(
		object $cache,
		int $expire
	): ?string {
		$secret = UserAuthModel::sessionSecret();
		if ($secret === null) {
			return null;
		}
		$data = $cache->data;
		$oldToken = $data->session;
		$newToken = UserAuthModel::issueSessionToken(
			(int) $data->uid,
			$expire,
			$secret
		);

		$data->session = $newToken;
		$data->token = $newToken;
		Cache::add(
			UserAuthModel::sessionCacheId($newToken),
			$data,
			$expire,
			$cache->headers
		);
		Cache::clear(UserAuthModel::sessionCacheId($oldToken));
		return $newToken;
	}
}
