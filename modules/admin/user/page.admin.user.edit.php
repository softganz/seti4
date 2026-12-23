<?php
/**
 * Admin    :: Edit User Information
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2023-03-31
 * Modified :: 2026-12-23
 * Version  :: 8
 *
 * @param string $userId
 *
 * @uses admin/user/{id}/edit
 */

declare(strict_types=1);

namespace Admin;

class AdminUserEdit extends \Page {
	public int $userId;
	public object $userInfo;

	function __construct($userId = null) {
		parent::__construct([
			'userInfo' => ($userInfo = is_numeric($userId)
				? \UserModel::get((int) $userId)
				: null),
			'userId' => $userInfo->userId
		]);
	}

	function rightToBuild() {
		if (empty($this->userId)) {
			return error(
				_HTTP_ERROR_BAD_REQUEST,
				'User <em>' . $this->userId . '</em> not exists.'
			);
		}
		if ($this->userId === 1) {
			return error(_HTTP_ERROR_FORBIDDEN, 'Access denied');
		}
		return true;
	}

	function build() {
		return new \Scaffold(
			appBar: new \AppBar(
				title: 'Edit User Information',
				leading: _HEADER_BACK,
				boxHeader: true
			), // AppBar
			body: new \Card(
				child: new \Form(
					variable: 'profile',
					action: \Url::link('api/admin/user/' . $this->userId . '/edit'),
					id: 'edit-account',
					class: 'sg-form',
					checkValid: true,
					rel: 'notify',
					done: 'close | load',
					children: [
						'username' => \Form::text(
							label: 'Username',
							class: '-fill',
							maxLength: 30,
							require: true,
							value: $this->userInfo->username,
							description: 'Your preferred username; punctuation is not allowed except for periods, hyphens, and underscores.'
						),
						'email' => \Form::text(
							label: 'E-mail address',
							class: '-fill',
							maxLength: 50,
							value: $this->userInfo->email,
							placeholder: 'Enter e-mail address eg. name@example.com',
							description: 'A valid e-mail address. All e-mails from the system will be sent to this address. The e-mail address is not made public and will only be used if you wish to receive a new password or wish to receive certain news or notifications by e-mail.'
						),
						'password' => \Form::text(
							label: 'Password',
							class: '-fill',
							maxLength: 20,
							placeholder: 'Enter new password, blank for no change'
						),
						'repassword' => \Form::text(
							label: 'Confirm password',
							class: '-fill',
							maxLength: 20,
							placeholder: 'Re-enter new password, blank for no change',
							description: 'To change the current user password, enter the new password in both fields.'
						),
						new \Nav(
							mainAxisAlignment: 'end',
							child: new \Button(
								type: 'secondary',
								onClick: '$("#edit-profile-password").val($(this).data("gen"));$("#edit-profile-repassword").val($(this).data("gen"));\'',
								attributes: ['data-gen' => \SG\uniqid()],
								text: 'Generate password',
								icon: new \Icon('shuffle')
							)
						),
						'foreceChangePassword' => \Form::checkbox(
							choices: [1 => 'บังคับเปลี่ยนรหัสผ่าน']
						),
						'status' => \Form::radio(
							label: 'Status :',
							choices: [
								'disable' => 'Disabled',
								'block' => 'Blocked',
								'enable' => 'Active',
								'locked' => 'Locked'
							],
							value: $this->userInfo->status,
							description: 'To change the user status.'
						),
						'roles' => \Form::checkbox(
							label: 'Roles :',
							choices: (function () {
								$roles = cfg('roles');
								unset($roles->member, $roles->anonymous);
								$options = [];
								foreach (array_keys((array) $roles) as $role) {
									if (
										$role == 'admin' &&
										!(in_array('admin', i()->roles) || i()->uid == 1)
									) {
										continue;
									}
									$options[$role] = $role;
								}
								return $options;
							})(),
							value: $this->userInfo->roles,
							multiple: true,
							description: 'The user receives the combined permissions of the <em>authenticated user</em> role, and all roles selected here. For <a href="'
								. \Url::link('admin/user/access/uid/' . $this->userId)
								. '">additional authenticated for this user only</a>.'
						),
						'admin_remark' => \Form::textarea(
							label: 'Admin Remark',
							class: '-fill',
							rows: 2,
							value: $this->userInfo->admin_remark,
							placeholder: 'Enter admin remark'
						),
						'submit' => \Form::button(
							items: [
								'remove' => [
									'type' => 'text',
									'value' =>
										'<a class="sg-action btn -link" href="'
										. \Url::link('admin/user/delete/' . $this->userId)
										. '" data-rel="#main" data-confirm="Delete this user, Are you sure?"><i class="icon -material">delete</i><span>Remove this user</span></a> Or '
								],
								'cancel' => [
									'type' => 'cancel',
									'value' =>
										'<i class="icon -material">cancel</i><span>Cancel</span>'
								],
								'save' => [
									'type' => 'submit',
									'class' => '-primary',
									'value' =>
										'<i class="icon -material">done_all</i><span>Save User Information</span>'
								]
							],
							container: ['class' => '-sg-text-right']
						)
					] // children
				) // Form
			) // Card
		);
	}
}
?>
