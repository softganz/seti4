<?php
/**
 * Admin    :: Create New User Page
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2016-11-08
 * Modified :: 2026-12-19
 * Version  :: 3
 *
 * @return Widget
 *
 * @use admin/user/create
 */

class AdminUserCreate extends Page {
	protected ?string $users;
	private $fields = 'uid,username,password,name,email,roles,phone,address,orgId,membership,admin_remark';

	function __construct() {
		parent::__construct([
			'users' => Request::post('users')
		]);
	}

	#[\Override]
	function build() {
		if ($this->users) {
			$result = $this->create($this->users);
		}

		return new Scaffold([
			'appBar' => new AppBar([
				'title' => 'Create many users',
				'leading' => new Icon('group_add')
			]), // AppBar
			'body' => new Widget([
				'children' => [
					$this->form(implode(',', (array) ($result->remains ?? []))),
					$this->showResult($result ?? [])
					// new DebugMsg($result, '$result'),
				] // children
			]) // Widget
		]);
	}

	private function form($users = null) {
		return new Form(
			action: Url::link('admin/user/create'),
			id: 'admin-user-create',
			children: [
				'users' => [
					'type' => 'textarea',
					'label' => 'Users',
					'class' => '-fill',
					'rows' => 20,
					'cols' => 60,
					'value' => $users,
					'placeholder' => $this->fields,
					'description' =>
						'Description:<ul><li>Each user per line.</li><li>Seperate each field with ,</li><li>Field list: '
						. $this->fields
						. '</li></ul>'
				],
				'submit' => [
					'type' => 'button',
					'items' => [
						'reset' => [
							'type' => 'reset',
							'value' =>
								'<i class="icon -material -gray">restart_alt</i><span>Reset</span>'
						],
						'cancel' => [
							'type' => 'cancel',
							'value' =>
								'<i class="icon -material -gray">cancel</i><span>Cancel</span>'
						],
						'save' => [
							'type' => 'submit',
							'class' => '-primary',
							'value' =>
								'<i class="icon -material">done_all</i><span>Create users</span>'
						]
					],
					'container' => ['class' => '-sg-text-right']
				]
			]
		);
	}

	private function showResult($result = null) {
		return new Widget([
			'children' => [
				new Header([
					'title' => 'Create complete'
				]),
				new Table([
					'thead' => explode(',', $this->fields),
					'children' => (array) ($result->complete ?? [])
				]),
				new Header([
					'title' => 'Create error'
				]),
				new Table([
					'thead' => explode(',', $this->fields),
					'children' => array_map(function ($remain) {
						return explode(',', $remain);
					}, (array) ($result->remains ?? []))
				]),
				new Header([
					'title' => 'Query'
				]),
				new ListOrder([
					'children' => (array) ($result->query ?? [])
				])
			]
		]);
	}

	private function create($users = '') {
		if (empty($users)) {
			return;
		}

		$result = (object) [
			'complete' => [],
			'remains' => [],
			'query' => []
		];

		$lines = explode("\n", $users);

		foreach ($lines as $key => $line) {
			$data = [
				$uid,
				$username,
				$password,
				$name,
				$email,
				$roles,
				$phone,
				$address,
				$orgId,
				$membership,
				$admin_remark
			] = explode(',', trim($line));

			if (empty($uid)) {
				$uid = null;
			}

			$username = trim($username);
			$password = trim($password);
			if (empty($password)) {
				$password = substr(md5(uniqid()), 0, 8);
			}
			$name = trim($name);
			$email = trim($email);
			$roles = str_replace('+', ',', trim($roles));
			$phone = trim($phone);
			$datein = date('Y-m-d H:i:s');
			$status = 'enable';
			$admin_remark = trim($admin_remark);
			$data[2] = $password;
			if (empty($username) || empty($password)) {
				continue;
			}
			if (empty($name)) {
				$name = $username;
			}

			try {
				$userId = \DB::query(
					'INSERT INTO %users%
					(`uid`, `username`, `password`, `name`, `status`, `roles`, `email`, `phone`, `address`, `admin_remark`, `datein`)
					VALUES
					(:uid, :username, :password, :name, :status, :roles, :email, :phone, :address, :admin_remark, :datein)',
					var: [
						':uid' => $uid,
						':username' => $username,
						':password' => \UserModel::hashPassword($password),
						':name' => $name,
						':status' => $status,
						':roles' => $roles,
						':email' => $email,
						':phone' => $phone,
						':address' => $address,
						':admin_remark' => $admin_remark,
						':datein' => $datein
					]
				)->insertId();
				$data[0] = $userId;
				$result->complete[] = $data;
				$result->query[] = R('query');
			} catch (\Exception $exception) {
				$result->query[] = R('query');
				$result->remains[] = $line;
			}

			if ($orgId && $userId) {
				try {
					\DB::query(
						'INSERT INTO %org_officer%
						(`uid`, `orgId`, `membership`)
						VALUES
						(:uid, :orgId, :membership)
						ON DUPLICATE KEY UPDATE
						`membership` = :membership',
						var: [
							':uid' => $userId,
							':orgId' => $orgId,
							':membership' => $membership ?? 'ADMIN'
						]
						// 'options' => ['debug' => true]
					);
				} catch (\Exception $exception) {
				}
			}
			// if (!mydb()->_error) {
			// 	$data[0] = mydb()->insert_id;
			// 	$complete[] = implode(',', $data);
			// 	unset($lines[$key]);
			// } else {
			// 	$ret .= '<p>'.R('query').'</p>';
			// }
		}
		// $post->users = implode("\n",$lines);
		return $result;
	}
}
?>
