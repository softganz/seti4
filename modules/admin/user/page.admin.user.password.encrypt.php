<?php
/**
 * Admin    ::Convert All User Password Encrypt Type Page
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2026-12-18
 * Modified :: 2026-12-21
 * Version  :: 3
 *
 * @uses admin/user/password/encrypt
 */

declare(strict_types=1);

namespace Admin;

class AdminUserPasswordEncrypt extends \Page {
	function __construct() {
		parent::__construct();
	}

	/**
	 * Right to build page
	 *
	 * return object|bool
	 */
	function rightToBuild(): object|bool {
		return match (true) {
			i()->uid != 1 => error(_HTTP_ERROR_FORBIDDEN, _ERROR_MSG_ACCESS_DENIED),
			default => true
		};
	}

	/**
	 * Build page
	 *
	 * return object
	 */
	/**
	 * Users whose password is still encrypt_v1() value
	 *
	 * return array
	 */
	private function legacyUsers(): array {
		$rows =
			\DB::select(
				"SELECT `uid`, `password` FROM %users% WHERE `password` IS NOT NULL AND `password` <> ''"
			)->items ?? [];
		return array_values(
			array_filter(
				$rows,
				fn($row) => !\UserAuthModel::isPasswordHash($row->password)
			)
		);
	}

	/**
	 * Convert legacy passwords to password hash, safe to run again
	 *
	 * return object
	 */
	private function convertLegacyPasswords(): object {
		set_time_limit(0);
		$result = (object) ['converted' => 0, 'skipped' => 0, 'failed' => 0];

		foreach ($this->legacyUsers() as $user) {
			$plain = \UserAuthModel::decrypt_v1($user->password, cfg('encrypt_key'));
			if ($plain === '') {
				$result->failed++;
				continue;
			}

			// Only update if the value is unchanged, so a password changed meanwhile is kept
			$updated = \DB::query(
				'UPDATE %users% SET `password` = :newPassword WHERE `uid` = :uid AND `password` = :oldPassword LIMIT 1',
				var: [
					':newPassword' => \UserAuthModel::hashPassword($plain),
					':uid' => $user->uid,
					':oldPassword' => $user->password
				]
			)->rowCount();

			if ($updated) {
				$result->converted++;
			} else {
				$result->skipped++;
			}
		}

		\LogModel::save([
			'module' => 'user',
			'keyword' => 'Password encrypt',
			'message' =>
				'Converted '
				. $result->converted
				. ', skipped '
				. $result->skipped
				. ', failed '
				. $result->failed
				. ' legacy password(s)'
		]);

		return $result;
	}

	#[\Override]
	function build(): object {
		$algorithmError = null;
		try {
			\UserAuthModel::passwordAlgorithm();
		} catch (\RuntimeException $exception) {
			$algorithmError = $exception->getMessage();
		}

		$html = '';
		if (!$algorithmError && post('confirm') === 'yes') {
			$result = $this->convertLegacyPasswords();
			$html .= message(
				'notify',
				'Converted '
					. $result->converted
					. ', skipped '
					. $result->skipped
					. ', failed '
					. $result->failed
					. '.'
			);
		}

		$legacyCount = count($this->legacyUsers());
		$html .= '<p>Legacy passwords remaining : <b>' . $legacyCount . '</b></p>';

		if ($algorithmError) {
			$html .= message('error', $algorithmError);
		} elseif ($legacyCount > 0 && post('confirm') !== 'yes') {
			$html .=
				'<form method="post" action="'
				. url('admin/user/password/encrypt')
				. '"><input type="hidden" name="confirm" value="yes"><button class="btn -primary" type="submit"><span>Convert all legacy passwords</span></button></form>';
		}

		return new \Scaffold(
			appBar: new \AppBar(title: 'Change Password Encrypt Type'), // AppBar
			body: new \Widget(
				children: [$html] // children
			) // Widget
		);
	}
}
