<?php
/**
 * Admin    :: Admin User API
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2022-10-22
 * Modified :: 2026-12-23
 * Version  :: 13
 *
 * @param int $userId
 * @param string $action
 *
 * @uses api/admin/user/{userId}/{action}
 */

use Softganz\DB;

class AdminUserApi extends PageApi {
	public $userId;

	function __construct($userId, $action) {
		parent::__construct([
			'action' => $action,
			'userInfo' => SG\getFirstInt($userId) ? \UserModel::get($userId) : null
		]);
		$this->userId = $this->userInfo->uid;
	}

	/**
	 * Block/UnBlock User
	 */
	function block() {
		if (empty($this->userId)) {
			return apiError(_HTTP_ERROR_BAD_REQUEST, 'ข้อมูลไม่ครบถ้วน');
		}
		if (!SG\confirm()) {
			return apiError(_HTTP_ERROR_BAD_REQUEST, 'ข้อมูลไม่ครบถ้วน');
		}
		if ($this->userId === 1) {
			return apiError(_HTTP_ERROR_FORBIDDEN, 'Access denied');
		}

		$status = $this->userInfo->status == 'block' ? 'enable' : 'block';

		// Delete cache when block or roles change
		DB::query([
			'UPDATE %users% SET `status` = :status WHERE `uid` = :uid LIMIT 1',
			'var' => [
				':uid' => $this->userId,
				':status' => $status
			]
		]);

		DB::query([
			'DELETE FROM %cache% WHERE `headers` = :username',
			'var' => [':username' => $this->userInfo->username]
		]);

		LogModel::save([
			'module' => 'Admin',
			'keyword' => 'User ' . ($status == 'block' ? 'Block' : 'Active'),
			'message' =>
				'User '
				. $this->userId
				. ' ('
				. $this->userInfo->username
				. ') was '
				. ($status == 'block' ? 'blocked' : 'active')
				. '.',
			'keyId' => $this->userId
		]);

		return apiSuccess(
			'User '
				. $this->userInfo->username
				. ' was '
				. ($status == 'block' ? 'blocked' : 'active')
				. '.'
		);
	}

	/**
	 * Block user and delete all topic
	 */
	public function blockAndDelete() {
		if (empty($this->userId)) {
			return apiError(_HTTP_ERROR_BAD_REQUEST, 'ไม่มีข้อมูลสมาชิก');
		}
		if (!SG\confirm()) {
			return apiError(_HTTP_ERROR_BAD_REQUEST, 'กรุณายืนยัน');
		}
		if ($this->userId === 1) {
			return apiError(_HTTP_ERROR_FORBIDDEN, 'Access denied');
		}

		// Block user
		DB::query([
			'UPDATE %users% SET `status` = "block" WHERE `uid` = :userId LIMIT 1',
			'var' => [':userId' => $this->userId]
		]);

		// Delete user cache
		DB::query([
			'DELETE FROM %cache% WHERE `headers` = :username',
			'var' => [':username' => $this->userInfo->username]
		]);

		NodeModel::deleteAllUserNode($this->userId);
		NodeModel::deleteAllUserComment($this->userId);

		LogModel::save([
			'module' => 'admin',
			'keyword' => 'User Block',
			'message' => 'User ' . $this->userId . ' was blocked and delete topics.',
			'keyId' => $this->userId
		]);

		return apiSuccess('Blocked and delete topics');
	}

	public function edit() {
		if ($this->userId === 1) {
			return apiError(_HTTP_ERROR_FORBIDDEN, 'Access denied');
		}

		$data = (object) post('profile');
		// debugMsg($data, '$data');
		// debugMsg($this, '$this');

		// Check duplicate username
		if ($data->username != $this->userInfo->username) {
			$newUser = \UserModel::get(username: $data->username);
			if ($newUser->userId) {
				return apiError(
					_HTTP_ERROR_NOT_ACCEPTABLE,
					'Username ' . $data->username . ' มีผู้อื่นใช้งานแล้ว'
				);
			}
		}

		if ($data->email && !sg_is_email($data->email)) {
			return apiError(
				_HTTP_ERROR_NOT_ACCEPTABLE,
				'กรุณาป้อนอีเมล์ให้ถูกต้องตามรูปแบบ คือ yourname@domain.com'
			);
		}

		if ($data->password) {
			// Check password length
			if (strlen($data->password) < 6) {
				return apiError(
					_HTTP_ERROR_NOT_ACCEPTABLE,
					'รหัสผ่านใหม่ต้องตัวอักษรอย่างน้อย 6 อักษร'
				);
			}
			// Check password same
			if ($data->password != $data->repassword) {
				return apiError(
					_HTTP_ERROR_NOT_ACCEPTABLE,
					'การป้อนรหัสผ่านใหม่ทั้งสองครั้งไม่ตรงกัน'
				);
			}
		}

		if ($data->password) {
			try {
				$data->password = \UserAuthModel::hashPassword($data->password);
			} catch (\RuntimeException $exception) {
				return apiError(_HTTP_ERROR_SERVER_ERROR, $exception->getMessage());
			}
			unset($data->repassword);

			LogModel::save([
				'module' => 'user',
				'keyword' => 'Password change by admin',
				'message' =>
					'User '
					. $this->userInfo->username
					. ' ('
					. $this->userId
					. ') was change password by admin'
			]);
		} else {
			unset($data->password, $data->repassword);
		}

		if ($data->foreceChangePassword) {
			\UserModel::setForceChangePassword($this->userId);
		}

		$data->roles = implode(',', $data->roles ? $data->roles : []);
		$oldRoles = mydb::select(
			'SELECT `roles` FROM %users% WHERE `uid` = :uid LIMIT 1',
			[':uid' => $this->userId]
		)->roles;
		// Delete cache when block or roles change
		if ($data->status == 'block' || $data->roles != $oldRoles) {
			mydb::query('DELETE FROM %cache% WHERE `headers` = :username', [
				':username' => $this->userInfo->username
			]);
		}

		// Change username
		if ($data->username != $this->userInfo->username) {
			UserModel::changeUserName($this->userInfo->username, $data->username);
		}

		mydb::query(
			mydb::create_update_cmd(
				'%users%',
				(array) $data,
				' uid = ' . $this->userId . ' LIMIT 1'
			)
		);

		return apiSuccess('บันทึกเรียบร้อย');
	}
}
?>
