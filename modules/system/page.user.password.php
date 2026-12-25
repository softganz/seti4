<?php
/**
 * User     :: Reset Passsword Request Form
 * Author   :: Little Bear<softganz@gmail.com>
 * Created  :: 2021-11-26
 * Modified :: 2026-12-25
 * Version  :: 11
 *
 * @uses user/password
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

import('package:external/PHPMailer/src/PHPMailer.php');
import('package:external/PHPMailer/src/SMTP.php');
import('package:external/PHPMailer/src/Exception.php');

class UserPassword extends Page {
	public ?string $username = null;

	function __construct() {
		parent::__construct([
			'username' => \Request::all('user', 'en')
		]);
	}

	function build() {
		return new Scaffold(
			appBar: new AppBar(title: 'Forgot Password!!!'),
			body: new Widget(
				children: [
					new Form(
						action: \Url::link('user/password..send'),
						id: 'password-request',
						class: 'sg-form',
						checkValid: true,
						rel: '#result',
						children: [
							'user' => \Form::text(
								label: 'โปรดระบุ username หรือ email address ของท่าน',
								maxLength: 50,
								class: '-fill',
								require: true,
								value: $this->username ?? null,
								placeholder: 'ระบุ username หรือ email'
							),
							'send' => \Form::button(
								icon: new \Icon('email'),
								text: 'Send reset password',
								container: ['class' => '-sg-text-right']
							),
							'ให้ท่านป้อน username หรือ email address ที่ท่านลงทะเบียนไว้กับเว็บไซท์ แล้วระบบจะส่งรหัสผ่านไปให้ท่านยัง email ที่ท่านได้ทำการลงทะเบียนไว้ (อีเมล์อาจจะถูกย้ายไปอยู่ใน Spam mail - เมล์ขยะ กรุณาตรวจสอบด้วย)'
						] // children
					),
					new \Container(id: 'result')
				] // children
			) // Widget
		);
	}

	// Generate uniq token
	private static function token() {
		do {
			$token = bin2hex(random_bytes(32));
			$tokenrs = \DB::select(
				'SELECT `code` FROM %users% WHERE `code` = :token LIMIT 1',
				var: [':token' => $token]
			);
		} while (!empty($tokenrs->code));

		return $token;
	}

	// Generate mail message
	private static function mailMessage(
		string $username,
		string $name,
		string $email,
		string $token
	) {
		$resetUrl = _DOMAIN . url('user/resetpassword', ['sgpwcd' => $token]);

		$message =
			'สวัสดี คุณ '
			. $name
			. '<p>คุณได้ร้องขอการยกเลิกรหัสผ่านของเว็บไซต์ '
			. _DOMAIN
			. ' โดยมีรายละเอียดผู้ใช้งานดังนี้<p>'
			. '<p>user name : '
			. $username
			. '<br />'
			. 'email address : '
			. $email
			. '</p>'
			. '<p>กรุณา <a href="'
			. $resetUrl
			. '" target="_blank">คลิกลิงนี้</a> หรือ สำเนาที่อยู่ด้านล่างแล้วนำไปวางในช่อง address bar ของ browser และดำเนินการตามขั้นตอนด่อไป ลิงก์นี้จะสามารถใช้งานได้ภายใน 60 นาที<br><br>'
			. $resetUrl
			. '<br><br>กรุณาไม่ตอบกลับอีเมล์ฉบับนี้</p>'
			. '<hr>'
			. '<p>Password request from <strong>'
			. _DOMAIN
			. '</strong> with detail below</p>'
			. '<p>user name : '
			. $username
			. '<br />'
			. 'email address : '
			. $email
			. '</p>'
			. '<p>Please <a href="'
			. $resetUrl
			. '">click this link</a> or copy url below and paste into browser address bar</p> and following process. This link will expire within 60 minutes.<br /><br />'
			. $resetUrl
			. '</p>'
			. '<p>Please do not reply this mail</p>';

		return $message;
	}

	// Send email
	public function send(): object {
		if (empty($this->username)) {
			return new \Notify(child: 'ไม่ระบุ username หรือ email');
		}

		if (!load_lib('class.mail.php', 'lib')) {
			return new \Notify(child: 'Mail module error');
		}
		$mail = new Mail();
		if ($mail->IsValidEmail($this->username)) {
			// input email
			$get_by_email = $this->username;
		} else {
			// input username
			$get_by_email = 'ตามที่ท่านได้ลงทะเบียนไว้ในชื่อ ' . $this->username;
		}

		$users = \DB::select(
			'SELECT `uid`, `username`, `name`, `email` FROM %users% %WHERE%',
			where: [
				$mail->IsValidEmail($this->username)
					? ['`email` = :email', ':email' => $this->username]
					: ['`username` = :username', ':username' => $this->username],
				['`status` = "enable"']
			]
		);

		if (empty($users->items)) {
			return new \Notify(child: 'ไม่มีข้อมูลสมาชิกตามรายละเอียดที่ท่านระบุ');
		}

		// debugMsg($users, '$users');
		$logMsg = '';
		$message = '';
		$cfgMail = cfg('mail');

		[, $mailDomain] = explode('@', $cfgMail->username);

		foreach ($users->items as $user) {
			$token = self::token();
			$logMsg = $this->username . ' request new password.';

			try {
				//Server settings
				$mail = new PHPMailer(true);
				$mail->CharSet = 'UTF-8';
				$mail->isSMTP();
				$mail->Host = $cfgMail->host; // Set your SMTP server
				$mail->SMTPAuth = true;
				$mail->Username = $cfgMail->username; // SMTP username
				$mail->Password = $cfgMail->password; // SMTP password
				$mail->SMTPSecure = $cfgMail->SMTPSecure;
				$mail->Port = $cfgMail->port;

				//Recipients
				$mail->setFrom('noreply@' . $mailDomain, 'noreply@' . _DOMAIN_SHORT);
				$mail->addAddress($user->email, $user->name);

				// Content
				$mail->isHTML(true);
				$mail->Subject =
					'ท่านร้องขอรหัสผ่านจาก '
					. _DOMAIN_SHORT
					. ' : Password request from '
					. _DOMAIN_SHORT;
				$mail->Body = self::mailMessage(
					$user->username,
					$user->name,
					$user->email,
					$token
				);
				$mail->AltBody = 'This is the plain text body';

				$mail->send();

				$message .=
					'ได้ส่งข้อมูลไปให้ท่านที่อีเมล์ <strong>'
					. $get_by_email
					. '</strong> เรียบร้อยแล้ว<br/><br />กรุณาตรวจสอบอีเมล์ตามที่ท่านระบุไว้ในทะเบียนสมาชิก และคลิกลิงก์เพื่อเปลี่ยนรหัสผ่าน<br />หากยังไม่ได้รับอีเมล์ ให้ลองตรวจสอบใน <b>เมล์ขยะ (Spam mail)</b> ด้วยเพราะอาจจะถูกนำไปเก็บไว้ในนั้น';
				$logMsg .= ' And password is send to email complete.';

				\DB::query(
					'UPDATE %users% SET `code` = :token, `pwresettime` = :now WHERE `uid` = :uid LIMIT 1',
					var: [
						':token' => $token,
						':now' => date('U'),
						':uid' => $user->uid
					]
				);

				sgSendLog([
					'file' => __FILE__,
					'line' => __LINE__,
					'type' => 'Password request',
					'user' => i()->uid ?? null,
					'name' => $this->username,
					'description' => null
				]);
			} catch (Exception $e) {
				// $message = "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
				$message .=
					'ท่านได้ร้องขอรหัสผ่านจากเว็บ แต่ท่านไม่ได้ระบุอีเมล์ไว้ในข้อมูลของสมาชิก จึงไม่สามารถส่งข้อมูลให้ท่านทางอีเมล์ได้.';
				// $mail->ErrorInfo;
				$logMsg .= ' But email is invalid.';
			}
			// debugMsg($user, '$user');
			// debugMsg($mail, '$mail');
		}

		LogModel::save([
			'module' => 'user',
			'keyword' => 'Password request',
			'message' => $logMsg
		]);

		return new \Notify(child: $message);
	}
}
?>
