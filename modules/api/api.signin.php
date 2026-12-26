<?php
/**
 * User     :: User Sign In API
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2021-06-21
 * Modified :: 2026-12-26
 * Version  :: 6
 *
 * @uses api/signin
 */

declare(strict_types=1);

namespace System;

class SigninApi extends \PageApi {
	public ?string $username = null;
	public ?string $password = null;
	public ?string $appId = null;
	public ?string $appToken = null;
	public ?string $token = null;
	public ?string $email = null;
	public int $time = -1;

	function __construct() {
		parent::__construct([
			'username' => $_SERVER['HTTP_USERNAME'],
			'password' => $_SERVER['HTTP_PASSWORD'],
			'time' => \Request::all(
				['time', 'cookieLength', 'cookielength'],
				'int',
				$_SERVER['HTTP_TIME'] ?? $this->time
			),
			'appId' => $_SERVER['HTTP_APPID'],
			'appToken' => $_SERVER['HTTP_APPTOKEN'],
			'token' => $_SERVER['HTTP_SIGNINTOKEN'],
			'email' => $_SERVER['HTTP_SIGNINEMAIL']
		]);
	}

	/**
	 * Build page
	 *
	 * @return object
	 */
	function build(): object {
		// if (function_exists("apache_request_headers")) {
		// 	$headers = apache_request_headers();
		// 	$authHeader = isset($headers['Authorization']) ? $headers['Authorization'] : '';
		// }
		\Cache::clear_expire();

		// Clear login attempt expire
		$limit = cfg('system')->rateLoginLimit;
		$cleanupDivisor = (int) ($limit->cleanupDivisor ?? 0);
		if (
			$limit->enable &&
			($cleanupDivisor === 0 || random_int(1, $cleanupDivisor) === 1)
		) {
			$now = time();
			\DB::query(
				'DELETE FROM %user_attempts% WHERE
					(`blockedUntil` > 0 AND `blockedUntil` < :now)
					OR (`blockedUntil` = 0 AND (
						(`uid` = 0 AND `firstAt` <= :ipExpire)
						OR (`uid` > 0 AND `firstAt` <= :userExpire)
					))',
				var: [
					':now' => $now,
					':ipExpire' => $now - max(1, (int) $limit->waitIpSeconds),
					':userExpire' => $now - max(1, (int) $limit->waitSeconds)
				]
			);
		}

		// Start sign in process
		$user =
			$this->username && $this->password
				? \UserModel::signInProcess(
					$this->username,
					$this->password,
					$this->time
				)
				: null;

		// signInProcess returns false on wrong password / empty credential
		$ok = is_object($user) && !empty($user->ok);

		return apiSuccess([
			'code' => $ok ? _HTTP_OK : $user->code ?? _HTTP_ERROR_UNAUTHORIZED,
			'status' => $ok ? 'complete' : 'fail',
			'name' => $user->name ?? null,
			'error' => $ok
				? null
				: $user->message ?? tr('Incorrect username or password.'),
			'token' => $user->token ?? null,
			'roles' => $user->roles ?? []
		]);
	}
}
?>
