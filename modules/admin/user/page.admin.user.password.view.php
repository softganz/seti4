<?php
/**
 * Admin    :: View Old User Password
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 20xx-xx-xx
 * Modified :: 2026-12-27
 * Version  :: 4
 *
 * @uses admin/user/password/view
 */

declare(strict_types=1);

namespace Admin;

class AdminUserPasswordView extends \Page {
	public int|string|null $userId = null;

	function __construct($args = null) {
		parent::__construct([
			'userId' => \Request::all('user')
		]);
	}

	/**
	 * Right to build page
	 * right for root only
	 *
	 * return object|bool
	 */
	function rightToBuild(): object|bool {
		return match (true) {
			!(
				i()->uid === 1 || in_array(i()->username, explode(',', _USER_CAN_LOGAS))
			)
				=> error(_HTTP_ERROR_FORBIDDEN, _ERROR_MSG_ACCESS_DENIED),
			default => true
		};
	}

	/**
	 * Build page
	 *
	 * return object
	 */
	#[\Override]
	function build(): object {
		return new \Scaffold(
			appBar: new \AppBar(
				title: 'View password',
				leading: new \Icon('password')
			), // AppBar
			body: new \Widget(
				children: [
					new \Form(
						method: 'post',
						action: \Url::link('admin/user/password/view'),
						children: [
							'user' => \Form::text(
								label: 'Enter user id or user name',
								class: '-fill',
								value: $this->userId,
								placeholder: 'Enter id or username'
							),
							'go' => \Form::button(
								class: '-primary -fill',
								icon: new \Icon('search'),
								text: 'View Password'
							)
							// 		label:
							// . '">Enter user id or user name : <input class="form-text" type="text" name="uid" value="'
							// . htmlspecialchars($this->userId ?? '')
							// . '" placeholder="UserId or Username" > <button class="btn -primary" type="submit"><i class="icon -material">search</i><span>View Password</span></button></form>'
						]
					),
					self::show($this->userId)
				] // children
			) // Widget
		);
	}
	private static function show(int|string|null $userId = null): ?object {
		if (
			empty($userId) ||
			$userId == 1 ||
			in_array($userId, ['root', 'softganz'])
		) {
			return null;
		}

		$rs = self::getUser($userId);

		if (empty($rs->uid)) {
			return error(_HTTP_ERROR_BAD_REQUEST, 'Data not found');
		}

		$de_password = \UserAuthModel::isPasswordHash($rs->password)
			? 'ไม่สามารถแสดงได้ (เก็บเป็น hash)'
			: \UserAuthModel::decrypt_v1($rs->password, cfg('encrypt_key'));

		return new \Card(
			class: '-p-16',
			child: new \Column(
				children: [
					'UserId: <b>' . $rs->uid . '</b>',
					'Name : <b>' . $rs->name . '</b>',
					'Username : <b>' . $rs->username . '</b>',
					'E-Mail : <b>' . $rs->email . '</b>',
					'Password : <b>' . $de_password . '</b>'
				]
			)
		);
	}

	private static function getUser(int|string|null $userId): ?object {
		return \DB::select(
			'SELECT `uid`, `name`, `username`, `email`, `password` FROM %users% %WHERE% LIMIT 1',
			where: [
				match (true) {
					is_numeric($userId) => ['`uid` = :userId'],
					is_string($userId) => ['`username` = :userId'],
					default => null
				}
			],
			var: [':userId' => $userId]
		);
	}
}
?>
