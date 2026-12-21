<?php
/**
 * Admin    :: Log As User
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2018-09-27
 * Modified :: 2026-12-21
 * Version  :: 4
 *
 * @param string $username
 *
 * @uses admin/user/logas/{username}
 */

class AdminUserLogasName extends Page {
	public string $username;

	function __construct(string $username = null) {
		$this->username = \SG\getFirst(post('logasusername'), $username);
	}

	function build() {
		if (!is_admin() || in_array($this->username, ['root', 'softganz'])) {
			return message('error', 'access denied');
		}

		if ($this->username) {
			$rs = \UserModel::get(username: $this->username);

			if ($rs->_empty) {
				return message('error', 'Username ' . $this->username . ' not found.');
			} elseif ($rs->uid <= 1) {
				return message('error', 'Access denied:Cannot log as this username.');
			}

			// Start login as username
			$remember_time = time() + 60 * 60;
			$session_id = i()->session;

			setcookie(
				cfg('cookie.u'),
				$rs->username,
				$remember_time,
				cfg('cookie.path'),
				cfg('cookie.domain')
			);

			cache::clear(\UserAuthModel::sessionCacheId((string) $session_id));

			// add session into cache
			$user = (object) [
				'ok' => true,
				'uid' => intval($rs->uid),
				'username' => $rs->username,
				'name' => $rs->name,
				'roles' => $rs->roles,
				'session' => $session_id,
				'remember' => 60 * 60,
				'ip' => GetEnv('REMOTE_ADDR')
			];
			cache::add(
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

			location();
		}

		return new Scaffold([
			'appBar' => new AppBar([
				'title' => 'Login AS User'
			]),
			'body' => new Form([
				'action' => url(q()),
				'children' => [
					'logasusername' => [
						'type' => 'text',
						'name' => 'logasusername',
						'label' => 'LOG AS Username',
						'class' => '-fill',
						'require' => true,
						'placeholder' => 'username',
						'description' => 'Enter username that you want to log as.'
					],
					'submit' => [
						'type' => 'button',
						'value' =>
							'<i class="icon -material">vpn_key</i><span>LOG AS</span>',
						'container' => '{class: "-sg-text-right"}'
					]
				]
			])
		]);
	}
}
?>
