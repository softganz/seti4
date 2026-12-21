<?php
/**
 * Admin    :: Log As User
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2018-09-27
 * Modified :: 2026-12-21
 * Version  :: 5
 *
 * @param string $username
 *
 * @uses api/admin/user/logas/{username}
 */

namespace Admin\Apis;

class AdminUserLogasApi extends \PageApi {
	public string $username;

	function __construct(string $username) {
		$this->username = \Request::all('logasusername', 'en', $username);
	}

	/**
	 * Right to build page
	 *
	 * return object|bool
	 */
	function rightToBuild(): object|bool {
		return match (true) {
			empty($this->username) => apiError(_HTTP_ERROR_BAD_REQUEST, 'No user'),
			!\UserModel::rightToLogAs(userId: i()->uid, username: i()->username)
				=> apiError(_HTTP_ERROR_FORBIDDEN, _ERROR_MSG_ACCESS_DENIED),
			in_array($this->username, ['root', 'admin', 'softganz']) => apiError(
				_HTTP_ERROR_BAD_REQUEST,
				_ERROR_MSG_ACCESS_DENIED
			),
			default => true
		};
	}

	#[\Override]
	function build(): object {
		$user = \UserModel::get(username: $this->username);
		// debugMsg($user, '$user');
		// return (object) [];
		if (empty($user->userId)) {
			return apiError(
				_HTTP_ERROR_BAD_REQUEST,
				'Username ' . $this->username . ' not found.'
			);
		}

		// Start login as username
		$remember_time = time() + 60 * 60;
		$session_id = i()->session;

		setcookie(
			cfg('cookie.u'),
			$user->username,
			$remember_time,
			cfg('cookie.path'),
			cfg('cookie.domain')
		);

		\Cache::clear(\UserAuthModel::sessionCacheId((string) $session_id));

		// add session into cache
		$user = (object) [
			'ok' => true,
			'uid' => intval($user->userId),
			'username' => $user->username,
			'name' => $user->name,
			'roles' => $user->roles,
			'session' => $session_id,
			'remember' => 60 * 60,
			'ip' => GetEnv('REMOTE_ADDR')
		];
		\Cache::add(
			\UserAuthModel::sessionCacheId((string) $session_id),
			$user,
			$remember_time,
			$this->username
		);

		$_SESSION['logas'] = i();
		$_SESSION['user'] = $user;

		// print_o($user,'$user', 1);
		// print_o($_SESSION,'$_SESSION',1);
		// print_o(i(),'$user',1);

		// location();
		return apiSuccess('Log as completed.');
	}
}
?>
