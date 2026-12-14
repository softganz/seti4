<?php
/**
 * User     :: Check User Valid
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2024-02-27
 * Modified :: 2026-12-14
 * Version  :: 4
 *
 * @uses UserValidModel::function($conditions)
 */

class UserValidModel {
	public static function checkPasswordValid($password, &$errors) {
		$errors_init = $errors;
		$cfgUserRegister = cfg('user')->register;
		$validCheck = explode(',', $cfgUserRegister->valid);

		// passwordMinLength,passwordMaxLength,passwordContainNumeric
		// $errors[] = 'password = '.$password;
		// $errors[] = 'passwordMinLength = '.$cfgUserRegister->passwordMinLength;
		if (
			in_array('passwordMinLength', $validCheck) &&
			strlen($password) < $cfgUserRegister->passwordMinLength
		) {
			$errors[] =
				'รหัสผ่านต้องมีความยาวอย่างน้อย '
				. $cfgUserRegister->passwordMinLength
				. ' ตัวอักษร'; //"Password too short!";
		}

		if (
			in_array('passwordMaxLength', $validCheck) &&
			strlen($password) > $cfgUserRegister->passwordMaxLength
		) {
			$errors[] =
				'รหัสผ่านต้องมีความยาวไม่เกิน '
				. $cfgUserRegister->passwordMaxLength
				. ' ตัวอักษร'; //"Password too long!";
		}

		if (
			in_array('passwordContainNumeric', $validCheck) &&
			!preg_match('/[0-9]+/', $password)
		) {
			$errors[] = tr('Password must include at least one number') . '!';
		}

		$containChar =
			'a-zA-Zก-ฮ\!\@\#\$\%\^\&\*\(\)\_\+\-\=\{\}\[\]\|\:\"\;\\\'\<\>\?\,\.\\/';
		if (
			in_array('passwordContainLetter', $validCheck) &&
			!preg_match('/[' . $containChar . ']/', $password)
		) {
			$errors[] = tr('Password must include at least one letter') . '!';
		}

		if (
			in_array('passwordContainUpperCase', $validCheck) &&
			!preg_match('/[A-Z]+/', $password)
		) {
			$errors[] =
				tr('Password must include at least one upper case letter') . '!';
		}

		// if (in_array('passwordContainNoneLetter', $validCheck) && !preg_match('/[A-Z]+/', $password)) {
		// 	$errors[] = tr('Password must include at least one upper case letter').'!';
		// }

		return $errors == $errors_init;
	}

	public static function validUsername($username, $pattern = null) {
		if (is_null($pattern)) {
			$pattern = cfg('user')->register->usernameMatch;
		}

		$result = true;

		if (strlen($username) < 4) {
			//-- username length
			$result = 'ชื่อสมาชิก (Username) อย่างน้อย 4 อักษร';
		} elseif (!preg_match($pattern, $username)) {
			//-- check valid char
			$result =
				'ชื่อสมาชิก (Username) <strong><em>'
				. $username
				. '</em></strong> มีอักษรหรือความยาวไม่ตรงตามเงื่อนไข';
		} elseif (
			\DB::select(
				'SELECT `username` FROM %users% WHERE `username` = :username LIMIT 1',
				var: [':username' => $username]
			)->username
		) {
			//-- duplicate username
			$result =
				'ชื่อสมาชิก (Username) <strong><em>'
				. $username
				. '</em></strong> มีผู้อื่นใช้ไปแล้ว กรุณาใช้ชื่อใหม่';
		}
		return $result;
	}

	public static function checkRePasswordValid(
		$password,
		$rePassword,
		&$errors
	) {
		$errors_init = $errors;

		if ($password && $password != $rePassword) {
			$errors[] =
				'กรุณายืนยันรหัสผ่าน (Re-enter password) ให้เหมือนกันรหัสที่ป้อน';
		} //-- password <> retype
		return $errors == $errors_init;
	}
}
?>
