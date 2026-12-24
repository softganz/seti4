<?php
/**
 * Model    :: User Information
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2021-07-22
 * Modified :: 2026-12-24
 * Version  :: 54
 *
 * @param int $userId
 *
 * @uses new UserModel($userId)
 * @uses UserModel::function($conditions, $options)
 */

class UserModel {
	public ?int $userId = null;
	public ?string $fullName = null;
	public ?array $roles = [];

	function __construct($userId = null) {
		$this->userId = empty($userId) ? i()->uid : $userId;
		if ($this->userId) {
			$this->getUserInfo();
		}
	}

	/**
	 * Check right to logas
	 *
	 * @param integer $userId
	 * @param string $username
	 * @return boolean
	 */
	public static function rightToLogAs(int $userId, string $username): bool {
		return $userId === 1 || in_array($username, explode(',', _USER_CAN_LOGAS));
	}

	/**
	 * Get user information
	 *
	 * @param integer|null $userId
	 * @param string|null $username
	 * @param string|null $email
	 * @return object|null
	 */
	public static function get(
		?int $userId = null,
		?string $username = null,
		?string $email = null
	): ?object {
		if (empty($userId) && empty($username) && empty($email)) {
			return null;
		}
		$result = \DB::select(
			'SELECT u.`uid` `userId`, u.* FROM %users% u %WHERE% LIMIT 1',
			where: [
				$userId ? ['`uid` = :userId', ':userId' => $userId] : null,
				$username ? ['`username` = :username', ':username' => $username] : null,
				$email ? ['`email` = :email', ':email' => $email] : null
			]
		);

		if (!$result->userId) {
			return null;
		}

		$result->roles = empty($result->roles)
			? ['member']
			: explode(',', 'member,' . $result->roles);

		return $result;
	}

	/**
	 * Create new user
	 *
	 * @param mixed $user
	 * @param mixed $options
	 * @return object
	 */
	public static function create(mixed $user, mixed $options = '{}'): object {
		$defaults = '{debug: false}';
		$options = \SG\json_decode($options, $defaults);
		$debug = $options->debug;

		if (is_object($user)) {
			// Do nothing
		} elseif (is_string($user) && preg_match('/^{/', $user)) {
			$user = \SG\json_decode($user);
		} elseif (is_array($user)) {
			$user = (object) $user;
		} else {
			$user = (object) [];
		}

		if (empty($user->username)) {
			return (object) [
				'uid' => null,
				'complete' => false,
				'error' => true,
				'text' => 'Username not specify'
			];
		} elseif (\UserModel::get(username: $user->username)) {
			return (object) [
				'uid' => null,
				'complete' => false,
				'error' => true,
				'text' => 'Username was duplicate'
			];
		}

		$result = (object) [
			'userId' => null,
			'uid' => null,
			'complete' => false,
			'error' => false,
			'password' => null,
			'username' => $user->username,
			'name' => $user->name,
			'email' => $user->email,
			'auth' => 'user',
			'process' => ['UserModel::create() => request']
		];

		$user->code = null;
		if (isset($user->status)) {
			// Set status from caller
		} elseif (in_array(cfg('user')->registrationConfirmMethod, ['email'])) {
			$user->status = 'waiting';
			$user->code = bin2hex(random_bytes(16));
			$result->process[] = 'create user with email registration method';
		} elseif (
			in_array(cfg('user')->registrationConfirmMethod, [
				'waiting',
				'waiting,email'
			])
		) {
			$user->status = 'waiting';
			$result->process[] = 'create user with admin check registration method';
		} else {
			$user->status = 'enable';
			$result->process[] = 'create user and ready to used';
		}

		try {
			$user->encryptPassword = $user->password
				? UserAuthModel::hashPassword($user->password)
				: null;
		} catch (\RuntimeException $exception) {
			return (object) [
				'uid' => null,
				'complete' => false,
				'error' => true,
				'text' => $exception->getMessage()
			];
		}
		$user->datein = 'func.NOW()';
		if (empty($user->about)) {
			$user->about = '';
		}
		if (empty($user->phone)) {
			$user->phone = '';
		}
		if (empty($user->email)) {
			$user->email = '';
		}
		if (empty($user->organization)) {
			$user->organization = '';
		}
		$user->realName = \SG\getFirst($user->name, $user->realName);
		$user->lastName = \SG\getFirst($user->lastName);
		$user->admin_remark = \SG\getFirst($user->admin_remark);

		$user->userRoles = '';
		if ($user->roles && is_string($user->roles)) {
			$user->userRoles = $user->roles;
		} elseif (is_object($user->roles)) {
			$user->userRoles = $user->roles->role;
		}

		try {
			$userId = \DB::query(
				'INSERT INTO %users%
				( `username` , `password` , `name` , `roles`, `phone` , `email` , `real_name`, `last_name`, `status` , `code`, `datein` , `about`, `organization`, `admin_remark` )
				VALUES
				( :username , :encryptPassword , :name , :userRoles, :phone , :email , :realName, :lastName, :status , :code, :datein , "", :organization, :admin_remark )',
				var: $user
			)->insertId();
			if ($debug) {
				$result->process[] = R('query');
			}
		} catch (Exception $exception) {
			$result->complete = false;
			$result->process[] = 'UserModel::create() => create error';
			return $result;
		}

		$result->complete = true;
		$result->userId = $result->uid = $user->uid = $userId;
		$result->password = $user->encryptPassword;
		$result->status = $user->status;

		sgSendLog([
			'file' => __FILE__,
			'line' => __LINE__,
			'type' =>
				'Create user'
				. ($result->status === 'enable' ? '' : ' - ' . $result->status),
			'user' => SG\getFirst(i()->uid, $result->userId),
			'name' => SG\getFirst(i()->name, $user->name),
			'description' => (object) [
				'username' => $user->username,
				'name' => $user->name,
				'id' => $result->userId,
				'email' => $user->email,
				'status' => $result->status
			]
		]);

		if ($user->roles) {
			\DB::query(
				'INSERT INTO %users_role%
				(`uid`, `role`, `status`, `approved`, `created`)
				VALUES
				(:userId, :role, :status, :approved, :created)
				ON DUPLICATE KEY UPDATE
				`uid` = :userId',
				var: [
					':userId' => $result->uid,
					':role' => $user->roles->role,
					':status' => $user->roles->status,
					':approved' => $user->roles->approved,
					':created' => date('U')
				]
			);
			if ($debug) {
				$result->process[] = R('query');
			}
		}

		event_tricker('user.create_user', $self, $user, $form, $result);

		$result->process[] = 'UserModel::create() => create complete';

		return $result;
	}

	/**
	 * Get users by condition
	 *
	 * @param array $condition
	 * @return void
	 */
	public static function getUsers($condition = []) {
		$condition = (object) array_replace(
			[
				'query' => null,
				'username' => null,
				'email' => null,
				'status' => 'all', // all,enable,disable,block,waiting,locked
				'option' => [
					'item' => null
				]
			],
			(array) $condition
		);

		$condition->option = (object) $condition->option;

		return \DB::select(
			'SELECT `user`.`uid` AS `userId`, `user`.`username`, `user`.`name`, `user`.`email`, `user`.`status`
			FROM %users% `user`
			%WHERE%
			ORDER BY CONVERT(`user`.`name` USING tis620) ASC
			$LIMIT$',
			where: [
				$condition->status && $condition->status != 'all'
					? ['`user`.`status` = :status', ':status' => $condition->status]
					: null,
				$condition->queryText
					? [
						'(`user`.`username` LIKE :queryText OR `user`.`name` LIKE :queryText  OR `user`.`email` LIKE :queryText)',
						':queryText' => '%' . $condition->queryText . '%'
					]
					: null,
				$condition->username
					? [
						'`user`.`username` LIKE :username',
						':username' => $condition->username . '%'
					]
					: null,
				$condition->email
					? ['`user`.`email` LIKE :email', ':email' => $condition->email . '%']
					: null
			],
			var: [
				'$LIMIT$' => $condition->option->item
					? 'LIMIT ' . $condition->option->item
					: ''
			]
		);
	}

	//TODO: Change value in table cache/session
	/**
	 * Change username
	 *
	 * @param string $oldUsername
	 * @param string $newUsername
	 * @return boolean
	 */
	public static function changeUserName(
		string $oldUsername,
		string $newUsername
	): bool {
		if (empty($oldUsername) || empty($newUsername)) {
			return false;
		}
		if ($oldUsername === $newUsername) {
			return false;
		}
		if (file_exists('file/' . $newUsername)) {
			return false;
		}

		$newUserInfo = \UserModel::get(username: $newUsername);
		if ($newUserInfo->userId) {
			return false;
		}

		try {
			\DB::query(
				'UPDATE %users% SET `username` = :newUsername WHERE `username` = :oldUsername',
				var: [
					':oldUsername' => $oldUsername,
					':newUsername' => $newUsername
				]
			);
		} catch (Exception $exception) {
			throw new Exception('เปลี่ยนชื่อไม่สำเร็จ', _HTTP_ERROR_NOT_ACCEPTABLE);
		}

		$oldFolder = 'file/' . $oldUsername;
		$newFolder = 'file/' . $newUsername;

		if (file_exists('file/' . $oldUsername)) {
			rename($oldFolder, $newFolder);
		}

		// Rename cache
		\DB::query(
			'UPDATE %cache% SET `headers` = :newUsername WHERE `headers` = :oldUsername',
			var: [
				':oldUsername' => $oldUsername,
				':newUsername' => $newUsername
			]
		);

		return true;
	}

	/**
	 * Update user password
	 *
	 * @param integer $userId
	 * @param string $password
	 * @return bool
	 */
	public static function updatePassword(int $userId, string $password): bool {
		$newPassword = UserAuthModel::hashPassword($password);
		\DB::query(
			'UPDATE %users%
			SET `password` = :newPassword
			WHERE `uid` = :userId
			LIMIT 1',
			var: [
				':userId' => $userId,
				':newPassword' => $newPassword
			]
		);

		$userName = \DB::select(
			'SELECT `username` FROM %users% WHERE `uid` = :userId LIMIT 1',
			var: [':userId' => $userId]
		)->valueOf('username');

		LogModel::save([
			'module' => 'user',
			'keyword' => 'Password change',
			'message' =>
				'User ' . $userName . ' (' . $userId . ') was change password'
		]);

		return true;
	}

	/**
	 * Delete user information
	 *
	 * @param integer $userId
	 * @return object
	 */
	public static function delete(int $userId): object {
		$rs = \UserModel::get($userId);
		$result = (object) [
			'code' => null,
			'message' => null
		];

		$userId = $rs->uid;

		if (empty($userId)) {
			$result->code = _HTTP_ERROR_NOT_ALLOWED;
			$result->message = 'User <em>' . $userId . '</em> not exists.';
		} elseif ($userId == 1) {
			$result->code = _HTTP_ERROR_NOT_ALLOWED;
			$result->message = 'User was lock.';
		} elseif ($rs->status == 'enable') {
			$result->code = _HTTP_ERROR_NOT_ALLOWED;
			$result->message = 'User was active.';
		} else {
			unset($result->code);
			$result->message = 'User deleted.';
			\DB::query(
				'DELETE FROM %users% WHERE `uid` = :uid LIMIT 1',
				var: [':uid' => $userId]
			);

			\DB::query(
				'DELETE FROM %topic_user% WHERE `uid` = :uid',
				var: [':uid' => $userId]
			);

			if (\DB::tableExists('%org_officer%')) {
				\DB::query(
					'DELETE FROM %org_officer% WHERE `uid` = :uid',
					var: [':uid' => $userId]
				);
			}
		}
		return $result;
	}

	/**
	 * Clear user login
	 *
	 * @return void
	 */
	public static function clearLogin() {
		$user = (object) [
			'ok' => false,
			'group' => []
		];
		self::clearUserCookie();
		$_SESSION['user'] = null;
	}

	/**
	 * Sign out process
	 *
	 * @return object
	 */
	public static function signOutProcess(): object {
		$result = (object) [
			'signed' => false
		];

		if (!i()->ok) {
			return $result;
		}

		self::clearUserCookie();

		$_SESSION['user'] = null;
		$_SESSION['logas'] = null;

		Cache::clear(UserAuthModel::sessionCacheId((string) i()->token));

		// session_unset();
		// session_destroy();

		return $result;
	}

	/**
	 * Signed-in state from Authorization header or cookie without side effects
	 */
	public static function isSignedIn(): bool {
		$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
		$cookieId = $_COOKIE[cfg('cookie.id')] ?? null;
		$cookieUser = $_COOKIE[cfg('cookie.u')] ?? null;

		$isCookie = false;
		if ($authHeader) {
			$sessionToken = explode(' ', $authHeader, 2)[1] ?? null;
		} elseif ($cookieId && $cookieUser) {
			$sessionToken = $cookieId;
			$isCookie = true;
		} else {
			return false;
		}

		$cache = self::sessionCache($sessionToken);
		if (!$cache || $cache->remain <= 0) {
			return false;
		}
		if (!$isCookie) {
			return true;
		}

		return $cache->data->username == $cookieUser &&
			(!cfg('member.signin.checkip') ||
				$cache->data->ip == $_SERVER['REMOTE_ADDR']);
	}

	/**
	 * Check user is still login
	 *
	 * @return object
	 */
	public static function checkLogin(): object {
		$user = (object) [
			'ok' => false,
			'signInResult' => null,
			'roles' => []
		];

		// TODO: PHP Authen
		// "PHP_AUTH_USER": "aaaa",
		// "PHP_AUTH_PW": "sssss",

		// Check Bearer Token
		if (
			isset($_SERVER['HTTP_AUTHORIZATION']) &&
			!empty($_SERVER['HTTP_AUTHORIZATION'])
		) {
			$authHeader = $_SERVER['HTTP_AUTHORIZATION'];
		} elseif (function_exists('apache_request_headers')) {
			$headers = apache_request_headers();
			$authHeader = isset($headers['Authorization'])
				? $headers['Authorization']
				: '';
		}

		$username = \Request::post('username');
		$password = \Request::post('password');
		$credential = \Request::all('credential');
		$signMethod = \Request::all('signMethod');
		$remember = \Request::post('remember');

		// User sign in from any page using POST method only
		if ($username && is_string($username) && $password) {
			cache::clear_expire();
			$cookielength = SG\getFirstInt(\Request::post('cookielength'));
			// echo '$username = '.$username.' $password = '.$password;
			// print_r($_POST);
			// if ($username=='softganz') die($username);

			if (!is_numeric($cookielength)) {
				return $user;
			}

			// check for email signin
			if (preg_match('/@/', $username)) {
				$user_email = \DB::select(
					'SELECT `username` FROM %users% WHERE `email` = :email',
					var: [':email' => $username]
				);

				if ($user_email->count === 1) {
					$username = $user_email->items[0]->username;
				} else {
					$user->signInResult = tr('Invalid email or too many email');
					return $user;
				}
			}

			// No username match in database
			if (empty($username) || empty($password)) {
				$user->signInResult = tr('Incorrect username or password.');
				return $user;
			}

			$result = UserModel::signInProcess($username, $password, $cookielength);

			if (isset($result->errorMessage)) {
				$user->signInResult = $result->errorMessage;
				return $user;
			}

			if ($result === false) {
				$user->signInResult = tr('Incorrect username or password.');
				return $user;
			}

			// Sign in complete
			$user = $result;
			$user->signInResult = tr('Sign in complete');

			return $user;
		} elseif ($credential && $signMethod === 'google') {
			// Google Sign In
			$jwt = (object) [
				'payload' => UserAuthModel::googleIdTokenClaims($credential)
			];

			// Check value different between email
			// $jwt->payload->nbf (running)
			// $jwt->payload->jti
			// $jwt->payload->sub (same on email, diff on other email)
			// $jwt->signature
			// $jwt->signatureProvided
			// print_o($jwt, '$jwt',1);
			// SignIn complete
			if ($jwt->payload->email) {
				$result = UserModel::externalSignIn([
					'provider' => 'google',
					'email' => $jwt->payload->email,
					'token' => $jwt->payload->jti,
					'credential' => $credential
				]);
				if (!$result->uid) {
					LogModel::save([
						'module' => 'user',
						'keyword' => 'Invalid signin',
						'message' =>
							'Email '
							. $result->email
							. ' ('
							. $result->username
							. ') signin with Google error',
						'userId' => $result->uid
					]);
				}

				return $result->uid
					? $result
					: (object) [
						'signInErrorMessage' =>
							'Google account '
							. $jwt->payload->email
							. ' is not recognized for Google Sign-In on this site. Please make sure you are using the same account that you have previously linked.'
					];
			} else {
				LogModel::save([
					'module' => 'user',
					'keyword' => 'Invalid signin',
					'message' => 'Invalid credential => ' . $credential
				]);
				return (object) [
					'signInResult' => tr('Incorrect username or password.')
				];
			}
		} elseif (isset($authHeader) && $authHeader) {
			$cache = self::sessionCache(explode(' ', $authHeader, 2)[1] ?? null);
			return $cache->data ?? $user;
		} elseif (
			isset($_COOKIE[cfg('cookie.id')]) &&
			isset($_COOKIE[cfg('cookie.u')])
		) {
			$cache = self::sessionCache($_COOKIE[cfg('cookie.id')]);
			$data = $cache->data ?? null;
			if (empty($data)) {
				return $user;
			}
			if ($data->username != $_COOKIE[cfg('cookie.u')]) {
				return $user;
			}
			if (
				cfg('member.signin.checkip') &&
				$data->ip != $_SERVER['REMOTE_ADDR']
			) {
				return $user;
			}
			if ($cache->remain <= 0) {
				UserModel::clearLogin();
				cache::clear($cache->cid);
				return $user;
			} else {
				// set new expire time to current time + session time
				$rememberTime = time() + $data->remember;

				if (!isset(UserAuthModel::verifySessionToken($data->session)->jti)) {
					UserFallbackModel::rotateSessionToken($cache, $rememberTime);
				}

				self::setUserCookie($data->session, $data->username, $rememberTime);

				// Extend cache expire time
				\DB::query(
					'UPDATE %cache% SET `expire` = :expire WHERE `cid` = :cid LIMIT 1',
					var: [
						':cid' => UserAuthModel::sessionCacheId($data->session),
						':expire' => $rememberTime
					]
				);

				// Check force change password
				if (
					self::isForceChangePassword($data->uid) &&
					!in_array(q(), [
						'my/force/change/password',
						'api/my/password.change',
						'signout'
					])
				) {
					location('my/force/change/password');
				}
			}
			return $data;
		} else {
			return $user;
		}
	}

	/**
	 * Sign in process
	 *
	 * @param string $username
	 * @param string $password
	 * @param int $cookielength
	 * @return object|boolean
	 */
	public static function signInProcess(
		?string $username = null,
		?string $password = null,
		?int $cookielength = null
	): object|bool {
		$debug = false; //$username=='softganz';
		$debug_str = '';

		if (empty($username) || empty($password)) {
			return false;
		}

		if (!UserAuthModel::isPasswordEnabled()) {
			LogModel::save([
				'module' => 'user',
				'keyword' => 'Sign in disabled',
				'message' => 'system.passwordPeppers is not configured'
			]);
			return apiError(
				_HTTP_ERROR_SERVER_ERROR,
				'Password sign-in is unavailable.'
			);
		}

		$ip = (string) GetEnv('REMOTE_ADDR');
		$blockedSeconds = self::attemptBlockedSeconds($ip, 0);
		if ($blockedSeconds > 0) {
			LogModel::save([
				'module' => 'user',
				'keyword' => 'Sign in blocked',
				'message' =>
					'IP ' . $ip . ' blocked for ' . $blockedSeconds . ' seconds'
			]);
			return apiError(
				_HTTP_ERROR_TOO_MANY_REQUESTS,
				'Too many failed sign-in attempts. Try again in '
					. $blockedSeconds
					. ' seconds.'
			);
		}

		// Check username is email
		if (preg_match('/\@/', $username)) {
			$username = \DB::select(
				'SELECT `username` FROM %users% WHERE `email` = :email LIMIT 1',
				var: [':email' => $username]
			)->valueOf('username');
		}

		$rs = \DB::select(
			'SELECT * FROM %users% u WHERE `username` = :username LIMIT 1',
			var: [':username' => $username]
		);

		//TODO: Bug ตอนลงทะเบียนสมาชิกใหม่ จะไม่สามารถดึงค่าจากฐานข้อมูลผ่าน function ได้

		if (!in_array($rs->status, ['enable', 1])) {
			self::recordAttempt($ip, 0);
			LogModel::save([
				'module' => 'user',
				'keyword' => 'Invalid signin',
				'message' => 'user ' . $username . ' not exists or disabled'
			]);
			return apiError(
				_HTTP_ERROR_FORBIDDEN,
				tr('Incorrect username or password.')
			);
		}

		$userId = intval($rs->uid);
		$blockedSeconds = self::attemptBlockedSeconds($ip, $userId);
		if ($blockedSeconds > 0) {
			LogModel::save([
				'module' => 'user',
				'keyword' => 'Sign in blocked',
				'message' =>
					'user '
					. $username
					. ' from IP '
					. $ip
					. ' blocked for '
					. $blockedSeconds
					. ' seconds'
			]);
			return apiError(
				_HTTP_ERROR_TOO_MANY_REQUESTS,
				'Too many failed sign-in attempts. Try again in '
					. $blockedSeconds
					. ' seconds.'
			);
		}

		// sign in password error -> log
		if (!UserAuthModel::verifyPassword($password, $rs->password)) {
			\DB::query(
				'UPDATE %users% SET tries = tries+1, remote_ip = :ip , date_tries = NOW() WHERE username = :username LIMIT 1',
				var: [
					':ip' => $ip,
					':username' => $username
				]
			);
			LogModel::save([
				'module' => 'user',
				'keyword' => 'Invalid signin',
				'message' => $username . ' incorrect password'
			]);
			self::recordAttempt($ip, 0);
			self::recordAttempt($ip, $userId);
			return false;
		}

		self::clearAttempt($ip, $userId);

		$sessionSecret = UserAuthModel::sessionSecret();
		if ($sessionSecret === null) {
			LogModel::save([
				'module' => 'user',
				'keyword' => 'Signin',
				'message' => 'system.loginToken.jwtSecret is not configured'
			]);
			return (object) ['errorMessage' => tr('Sign in is unavailable')];
		}

		// Migrate legacy password or hash of a previous algorithm
		try {
			if (UserAuthModel::passwordNeedsRehash($rs->password)) {
				\DB::query(
					'UPDATE %users% SET `password` = :password WHERE `uid` = :uid LIMIT 1',
					var: [
						':password' => UserAuthModel::hashPassword($password),
						':uid' => $rs->uid
					]
				);
			}
		} catch (\RuntimeException $exception) {
			// Configured algorithm is unavailable, keep current value so sign in still works
		}

		// Sign in ok :: Set session id to cookie
		if ($cookielength == -1) {
			$cookielength = 10 * 365 * 24 * 60;
		}
		if (empty($cookielength)) {
			$cookielength = cfg('member.signin.remembertime');
		}
		$rememberTime = time() + $cookielength * 60;

		$sessionId = UserAuthModel::issueSessionToken(
			intval($rs->uid),
			$rememberTime,
			$sessionSecret
		);

		self::setUserCookie($sessionId, $rs->username, $rememberTime);

		$debug_str .= '<p>cookie.id : ' . cfg('cookie.id') . '</p>';
		$debug_str .= '<p>cookie.u : ' . cfg('cookie.u') . '</p>';
		$debug_str .= '<p>cookie.path : ' . cfg('cookie.path') . '</p>';
		$debug_str .= '<p>cookie.domain : ' . cfg('cookie.domain') . '</p>';
		$debug_str .= '<p>remember time : ' . $rememberTime . ' second.</p>';

		// add session into cache
		$user = (object) [
			'ok' => true,
			'uid' => intval($rs->uid),
			'username' => $rs->username,
			'name' => $rs->name,
			'email' => $rs->email,
			'remember' => $cookielength * 60,
			'ip' => GetEnv('REMOTE_ADDR'),
			'admin' => false,
			'session' => $sessionId,
			'token' => $sessionId,
			'roles' => $rs->roles ? explode(',', $rs->roles) : []
		];

		if (session_status() === PHP_SESSION_ACTIVE) {
			session_regenerate_id(true);
		}
		$_SESSION['user'] = $user;

		cache::add(
			UserAuthModel::sessionCacheId($sessionId),
			$user,
			$rememberTime,
			$username
		);

		\DB::query(
			'UPDATE %users% SET
			`last_login` = `login_time` ,
			`last_login_ip` = `login_ip` ,
			`login_time` = :login_time,
			`login_ip` = :ip
			WHERE uid = :uid LIMIT 1',
			var: [
				':login_time' => date('Y-m-d H:i:s'),
				':ip' => ip2long($user->ip),
				':uid' => $user->uid
			]
		);

		$debug_str .= '<p>query=' . R('query') . '</p>';

		LogModel::save([
			'module' => 'user',
			'keyword' => 'Signin',
			'message' => 'user ' . $username . ' was signin',
			'userId' => $user->uid
		]);

		$debug_str .= print_o($_COOKIE, '$COOKIE');
		$debug_str .= print_o($user, '$user');
		if ($debug) {
			echo $debug_str;
		}

		return $user;
	}

	/**
	 * {name: "Real name", email: "E-mail", }
	 */
	public static function externalUserCreate(
		$user = [
			'email' => null,
			'name' => null,
			'prefix' => null,
			'signin' => true,
			'token' => null
		]
	) {
		$user = (object) $user;
		if (empty($user->email) || empty($user->name)) {
			return false;
		}

		do {
			$username = $user->prefix . \SG\uniqid(20);
		} while (\UserModel::get(username: $username));

		$createUserResult = UserModel::create([
			'username' => $username,
			'password' => null,
			'name' => $user->name,
			'email' => $user->email
		]);

		if (!$createUserResult->uid) {
			return (object) [
				'responseCode' => _HTTP_ERROR_NOT_ACCEPTABLE,
				'text' => 'ไม่สามารถสร้างสมาชิกตามข้อมูลที่ระบุได้'
			];
		}

		$result = (object) [
			'userId' => $createUserResult->uid,
			'username' => $createUserResult->username,
			'name' => $createUserResult->name,
			'email' => $createUserResult->email
		];

		// print_o($user, '$user', 1);
		// Process User Sign In
		if ($result->userId && $user->signin) {
			// echo '<br /><br /><br /><br /><br />SIGN IN';
			$result->signin = UserModel::externalSignIn([
				'provider' => $user->provider ?? null,
				'email' => $user->email,
				'token' => $user->token,
				'credential' => $user->credential ?? null
			]);
		}
		return $result;
	}

	/**
	 * External Sign In
	 *
	 * @param array|null $args
	 * @return object
	 */
	public static function externalSignIn(?array $args = []): object {
		$result = (object) [];
		$providerToken = $args['token'];
		$cookielength = 10 * 365 * 24 * 60;
		$rememberTime = time() + $cookielength * 60;
		// if ($cookielength == -1) $cookielength = 10*365*24*60;

		if ($args['email'] && $providerToken) {
			$idToken = $args['credential'] ?? $providerToken;
			$isVerified = match ($args['provider'] ?? null) {
				'firebase' => UserAuthModel::verifyFirebaseIdToken(
					$idToken,
					$args['email']
				),
				'google' => UserAuthModel::verifyGoogleIdToken(
					$idToken,
					$args['email']
				),
				'psu' => UserAuthModel::verifyPsuAccessToken($idToken, $args['email']),
				default => true
			};
			if (!$isVerified) {
				LogModel::save([
					'module' => 'user',
					'keyword' => 'Invalid signin',
					'message' =>
						'ID token verification failed ('
						. $args['provider']
						. ') for '
						. $args['email']
				]);
				return (object) [
					'uid' => null,
					'username' => null,
					'email' => $args['email'],
					'code' => _HTTP_ERROR_UNAUTHORIZED,
					'text' => 'Invalid external ID token'
				];
			}

			$user = \DB::select(
				'SELECT * FROM %users% WHERE `email` = :email LIMIT 1',
				var: [':email' => $args['email']]
			);
			$result->query = R('query');
			// debugMsg($user, '$user');
			if (!$user->uid) {
				return (object) [
					'code' => _HTTP_ERROR_BAD_REQUEST,
					'text' => 'Invalid email'
				];
			}

			$sessionSecret = UserAuthModel::sessionSecret();
			if ($sessionSecret === null) {
				return (object) [
					'uid' => null,
					'code' => _HTTP_ERROR_SERVER_ERROR,
					'text' => 'Sign in is unavailable'
				];
			}
			$sessionId = UserAuthModel::issueSessionToken(
				intval($user->uid),
				$rememberTime,
				$sessionSecret
			);

			$result = (object) [
				'ok' => true,
				'uid' => intval($user->uid),
				'username' => $user->username,
				'name' => $user->name,
				'email' => $user->email,
				'session' => $sessionId,
				'token' => $sessionId,
				'remember' => $cookielength * 60,
				'ip' => GetEnv('REMOTE_ADDR'),
				'admin' => false,
				'roles' => $user->roles ? explode(',', $user->roles) : []
			];

			if (session_status() === PHP_SESSION_ACTIVE) {
				session_regenerate_id(true);
			}
			$_SESSION['user'] = $result;
			cache::add(
				UserAuthModel::sessionCacheId($sessionId),
				$result,
				$rememberTime,
				$result->username
			);

			if ($cookielength == -1) {
				$cookielength = 10 * 365 * 24 * 60;
			}
			if (empty($cookielength)) {
				$cookielength = cfg('member.signin.remembertime');
			}
			$rememberTime = time() + $cookielength * 60;

			self::setUserCookie($sessionId, $result->username, $rememberTime);

			\DB::query(
				'UPDATE %users% SET
				`last_login` = `login_time` ,
				`last_login_ip` = `login_ip` ,
				`login_time` = :login_time,
				`login_ip` = :ip
				WHERE uid = :uid LIMIT 1',
				var: [
					':login_time' => date('Y-m-d H:i:s'),
					':ip' => ip2long($result->ip),
					':uid' => $result->uid
				]
			);
			LogModel::save([
				'module' => 'user',
				'keyword' => 'Signin by Google',
				'message' =>
					'Email '
					. $result->email
					. ' ('
					. $result->username
					. ') was signin with Google',
				'userId' => $result->uid
			]);
		}
		return $result;
	}

	/**
	 * Email confirm
	 *
	 * @param string $code
	 * @return object
	 */
	public static function emailConfirm(string $code): object {
		$result = (object) [
			'complete' => false,
			'error' => [],
			'process' => ['user.email.confirm request']
		];

		if (empty($code)) {
			$result->error[] = 'Empty registration code';
			return $result;
		}

		$result->user = $user = \DB::select(
			'SELECT `uid`, `username`, `name` FROM %users% WHERE `status` IN ("","waiting") AND code = :code LIMIT 1',
			var: [':code' => $code]
		);
		$result->process[] = R('query');

		if (!empty($user->uid)) {
			\DB::query(
				'UPDATE %users% SET `status` = "enable", `code` = NULL WHERE `uid` = :userId LIMIT 1',
				var: [':userId' => $user->uid]
			);
			$result->process[] = R('query');
			$result->process[] = 'Email registration confirm complete';
		} else {
			$result->error[] = 'No user for registration code';
		}

		$result->process[] = 'user.email.confirm request complete';

		$result->complete = empty($result->error);

		return $result;
	}

	/**
	 * Get next username
	 *
	 * @param string $prefixUsername
	 * @param string $sep
	 * @param integer $length
	 * @return string|null
	 */
	public static function getNextUsername(
		string $prefixUsername,
		string $sep = '-',
		int $length = 4
	): ?string {
		if (empty($prefixUsername)) {
			return null;
		}

		$prefixUsername = strtolower($prefixUsername);
		$lastUsername = \DB::select(
			'SELECT MAX(`username`) `username` FROM %users% WHERE `username` LIKE :prefixUsername LIMIT 1',
			var: [':prefixUsername' => $prefixUsername . $sep . '%']
		)->valueOf('username');

		[$username, $lastid] = explode($sep, $lastUsername);
		if (empty($username)) {
			$username = $prefixUsername;
		}
		$nextUsername =
			$prefixUsername . $sep . sprintf('%0' . $length . 'd', $lastid + 1);
		return $nextUsername;
	}

	/**
	 * User Profile Photo
	 *
	 * @param string $username
	 * @param boolean $fullSize
	 * @return string
	 */
	public static function profilePhoto(
		string $username,
		bool $fullSize = true
	): string {
		$filename = $fullSize ? 'profile.photo.jpg' : 'small.avatar.jpg';
		$photo_file = cfg('upload.folder') . '/' . $username . '/' . $filename;
		$photo_url = cfg('upload.url') . $username . '/' . $filename;
		if ($username && file_exists($photo_file)) {
			$time = filemtime($photo_file);
			return $photo_url . '?t=' . $time;
		} else {
			return '/css/img/photography.png';
		}
	}

	/**
	 * Delete users by disable account
	 *
	 * @param integer $userId
	 * @return void
	 */
	public static function deleteAccount(int $userId) {
		\DB::query(
			'UPDATE %users% SET `status` = "disable", `admin_remark` = CONCAT(IFNULL(`admin_remark`, ""), "@'
				. date('Y-m-d H:i:s')
				. ' ลบบัญชีโดยเจ้าของ") WHERE `uid` = :userId LIMIT 1',
			var: [':userId' => $userId]
		);
	}

	/**
	 * Get member of group
	 *
	 * @param integer $userId
	 * @return array
	 */
	public static function getMemberOfGroup(int $userId): array {
		try {
			return \DB::select(
				'SELECT `officer`.`orgId`, `officer`.`membership`, `org`.`name` `orgName` 
				FROM %org_officer% `officer`
					LEFT JOIN %db_org% `org` ON `officer`.`orgId` = `org`.`orgId`
				WHERE `officer`.`uid` = :userId',
				var: [
					':userId' => $userId
				]
			)->items;
		} catch (Exception $exception) {
			return [];
		}
	}

	/**
	 * Count group of member
	 *
	 * @param integer $userId
	 * @return integer
	 */
	public static function countGroupByUserId(int $userId): int {
		if (!\DB::tableExists('org_officer')) {
			return 0;
		}

		try {
			return (int) \DB::select(
				'SELECT COUNT(*) `amt` FROM %org_officer% WHERE `uid` = :userId LIMIT 1',
				var: [
					':userId' => $userId
				]
			)->valueOf('amt');
		} catch (Exception $exception) {
			return 0;
		}
	}

	/**
	 * Set user to force change password
	 *
	 * @param integer $userId
	 * @return boolean
	 */
	public static function setForceChangePassword(int $userId): bool {
		try {
			\DB::query(
				'UPDATE %users% SET `code` = NULL, `pwResetTime` = -1 WHERE `uid` = :userId LIMIT 1',
				var: [':userId' => $userId]
			);
		} catch (\Exception $exception) {
			return false;
		}

		return true;
	}

	/**
	 * Reset force change password
	 *
	 * @param integer $userId
	 * @return boolean
	 */
	public static function resetForceChangePassword(int $userId): bool {
		try {
			\DB::query(
				'UPDATE %users% SET `code` = NULL, `pwResetTime` = NULL WHERE `uid` = :userId LIMIT 1',
				var: [':userId' => $userId]
			);
		} catch (\Exception $exception) {
			return false;
		}

		return true;
	}

	/**
	 * Check user was set to force change password
	 *
	 * @param integer $userId
	 * @return boolean
	 */
	public static function isForceChangePassword(int $userId): bool {
		return \DB::select(
			'SELECT `pwResetTime` FROM %users% WHERE `uid` = :userId LIMIT 1',
			var: [':userId' => $userId]
		)->valueOf('pwResetTime') === -1;
	}

	/**
	 * Set user information to property
	 *
	 * @return void
	 */
	private function getUserInfo() {
		$result = \DB::select(
			'SELECT * FROM %users% u WHERE `uid` = :userId LIMIT 1',
			var: [':userId' => $this->userId]
		);

		if (empty($result->uid)) {
			return;
		}

		// foreach ($result as $key => $value) $this->{$key} = $value;
		$this->fullName = trim($result->real_name . ' ' . $result->last_name);

		$this->roles = empty($result->roles)
			? ['member']
			: explode(',', 'member,' . $result->roles);

		import('model:bigdata.php');

		foreach (
			BigDataModel::getJson('user/profile/' . $this->userId)
			as $key => $value
		) {
			$this->{$key} = $value;
		}

		foreach (
			$dbs = BigDataModel::items('user/profile.*/' . $this->userId)->items
			as $value
		) {
			$key = preg_replace('/profile\./', '', $value->name);
			$this->{$key} = $value->value;
			// $this->bigData[] = $value;
		}
		// debugMsg($dbs,'$dbs');
		// debugMsg($this, '$this');
	}

	/**
	 * Server-side session row for a token, only when the token itself is valid.
	 * A legacy token (JWT without jti) still has its row under the raw token key, which is moved to the hashed key on first use
	 */
	private static function sessionCache(?string $token): ?object {
		$claims = UserAuthModel::verifySessionToken($token);
		if ($claims === null) {
			return null;
		}

		$cache = Cache::get(UserAuthModel::sessionCacheId($token));
		if ($cache === null && !isset($claims->jti)) {
			$legacy = Cache::get('user:' . $token);
			if ($legacy === null) {
				return null;
			}
			Cache::add(
				UserAuthModel::sessionCacheId($token),
				(object) $legacy->data,
				(int) $legacy->expire,
				(string) $legacy->headers
			);
			Cache::clear('user:' . $token);
			$cache = Cache::get(UserAuthModel::sessionCacheId($token));
		}
		return $cache;
	}

	/**
	 * Remaining seconds of the sign-in block: uid 0 is the IP tier, other uid is the (IP, user) tier
	 */
	private static function attemptBlockedSeconds(string $ip, int $userId): int {
		if (!cfg('system')->rateLoginLimit->enable) {
			return 0;
		}
		try {
			$row = \DB::select(
				'SELECT `blockedUntil` FROM %user_attempts% WHERE `ip` = :ip AND `uid` = :uid LIMIT 1',
				var: [':ip' => $ip, ':uid' => $userId]
			);
		} catch (\Exception $exception) {
			// Pass error
		}
		return max(0, intval($row->blockedUntil ?? 0) - time());
	}

	/**
	 * Count a failed sign-in for the IP tier (uid 0) or the (IP, user) tier, block when maxTimes is reached within wait
	 */
	private static function recordAttempt(string $ip, int $userId): void {
		$limit = cfg('system')->rateLoginLimit;
		if (!$limit->enable) {
			return;
		}
		$isIpTier = $userId === 0;
		$maxTimes = $isIpTier ? $limit->maxIpTimes : $limit->maxLoginTimes;
		$waitSeconds = $isIpTier ? $limit->waitIpSeconds : $limit->waitSeconds;
		$now = time();
		$row = \DB::select(
			'SELECT `attempts`, `firstAt` FROM %user_attempts% WHERE `ip` = :ip AND `uid` = :uid LIMIT 1',
			var: [':ip' => $ip, ':uid' => $userId]
		);
		$firstAt = intval($row->firstAt ?? 0);
		$inWindow = $now - $firstAt < $waitSeconds;
		$attempts = $inWindow ? intval($row->attempts ?? 0) + 1 : 1;

		\DB::query(
			'REPLACE INTO %user_attempts% (`ip`, `uid`, `attempts`, `firstAt`, `blockedUntil`) VALUES (:ip, :uid, :attempts, :firstAt, :blockedUntil)',
			var: [
				':ip' => $ip,
				':uid' => $userId,
				':attempts' => $attempts,
				':firstAt' => $inWindow ? $firstAt : $now,
				':blockedUntil' => $attempts >= $maxTimes ? $now + $waitSeconds : 0
			]
		);
	}

	/**
	 * Clear user attempt
	 *
	 * @param string $ip
	 * @param integer $userId
	 * @return void
	 */
	private static function clearAttempt(string $ip, int $userId): void {
		if (!cfg('system')->rateLoginLimit->enable) {
			return;
		}
		\DB::query(
			'DELETE FROM %user_attempts% WHERE `ip` = :ip AND `uid` = :uid',
			var: [':ip' => $ip, ':uid' => $userId]
		);
	}

	/**
	 * Set user cookie
	 *
	 * @param string $sessionId
	 * @param string $username
	 * @param integer $rememberTime
	 * @return void
	 */
	private static function setUserCookie(
		string $sessionId,
		string $username,
		int $rememberTime
	) {
		// Set session id
		setcookie(cfg('cookie.id'), $sessionId, [
			'expires' => $rememberTime, // Expires in minute
			'path' => cfg('cookie.path'),
			'domain' => cfg('cookie.domain'),
			'secure' => true, // Highly recommended (HTTPS only)
			'httponly' => true, // Prevents JavaScript access
			'samesite' => 'Lax' // Restricts cross-site requests
		]);

		// Set user name
		setcookie(cfg('cookie.u'), $username, [
			'expires' => $rememberTime, // Expires in minute
			'path' => cfg('cookie.path'),
			'domain' => cfg('cookie.domain'),
			'secure' => true, // Highly recommended (HTTPS only)
			'httponly' => true, // Prevents JavaScript access
			'samesite' => 'Lax' // Restricts cross-site requests
		]);
	}

	/**
	 * Clear user cookie
	 *
	 * @return void
	 */
	private static function clearUserCookie() {
		setcookie(
			cfg('cookie.id'),
			'',
			time() - 3600,
			cfg('cookie.path'),
			cfg('cookie.domain')
		);
		setcookie(
			cfg('cookie.u'),
			'',
			time() - 3600,
			cfg('cookie.path'),
			cfg('cookie.domain')
		);
	}
}
?>
